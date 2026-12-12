<?php
require dirname(__DIR__).'/guard.php';
require dirname(__DIR__).'/mp_config.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$id=(int)($_GET['id']??0);$pid=(int)($_GET['pagamento']??0);
$q=$pdo->prepare("SELECT p.*,i.empresa_id FROM saas_mp_pagamentos p JOIN saas_integracoes i ON i.id=p.integracao_id JOIN empresas e ON e.id=i.empresa_id JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id AND a.empresa_id=e.id WHERE p.id=? AND i.id=? AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND p.forma='PIX'");$q->execute([$pid,$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);exit;}
$msg='';$pix='';$img='';$exp='';$externo=$r['status_externo']??'';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 if(time()-(int)($_SESSION['mp_pix_consulta']??0)<10){$msg='Aguarde 10 segundos.';}
 else{$_SESSION['mp_pix_consulta']=time();$http=0;$inicio=microtime(true);
 try{
 $cfg=mp_config($pdo,(int)$r['empresa_id'],$id);$ext=(string)$r['pagamento_externo'];if(!preg_match('/^[0-9]{1,100}$/D',$ext))throw new RuntimeException();
 $body='';$ch=curl_init($cfg['base_url'].'/v1/payments/'.rawurlencode($ext));if(!$ch)throw new RuntimeException();
 try{if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['access_token'],'Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 if(curl_exec($ch)===false)throw new RuntimeException();$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);if($http!==200)throw new RuntimeException();
 $p=json_decode($body,true,32,JSON_THROW_ON_ERROR);
 }finally{curl_close($ch);}
 if((string)($p['id']??'')!==$ext||($p['external_reference']??null)!==$r['referencia']||($p['payment_method_id']??null)!=='pix'||($p['currency_id']??null)!=='BRL'||!is_numeric($p['transaction_amount']??null)||round((float)$p['transaction_amount']*100)!==round((float)$r['valor']*100)||!is_string($p['status']??null)||strlen($p['status'])>80)throw new RuntimeException();
 $externo=$p['status'];$exp=is_string($p['date_of_expiration']??null)?$p['date_of_expiration']:'';
 $pdo->prepare('UPDATE saas_mp_pagamentos SET status_externo=? WHERE id=? AND integracao_id=? AND pagamento_externo=?')->execute([$externo,$pid,$id,$ext]);
 $ts=$exp!==''?strtotime($exp):false;
 if(in_array($externo,['pending','in_process'],true)&&$ts!==false&&$ts>time()){
 $t=$p['point_of_interaction']['transaction_data']??[];$v=$t['qr_code']??'';$b=$t['qr_code_base64']??'';
 if(is_string($v)&&strlen($v)<=8192)$pix=$v;
 if(is_string($b)&&strlen($b)<=700000){$raw=base64_decode($b,true);if($raw!==false&&substr($raw,0,8)==="\x89PNG\r\n\x1a\n")$img=base64_encode($raw);}
 $msg='Consulta concluída.';
 }else{$msg='PIX indisponível, expirado ou não pendente. Nenhuma baixa financeira realizada.';}
 $resultado='sucesso';
 }catch(Throwable $ex){$msg='Não foi possível confirmar os dados do PIX.';$resultado='falha';}
 $pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status,duracao_ms) VALUES(?,'saida','mp.consultar_pix',?,?,?)")->execute([$id,$resultado,$http?:null,(int)round((microtime(true)-$inicio)*1000)]);
 }}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>PIX Mercado Pago</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="mp_pagamentos.php?id=<?=$id?>">Voltar</a><h1>PIX Mercado Pago — Teste</h1><div class="card"><p>Não pague com dinheiro real.</p><p>Valor: R$ <?=e($r['valor'])?></p><p>Status externo: <?=e($externo)?></p><?php if($exp):?><p>Expiração: <?=e($exp)?></p><?php endif;?><p role="status"><?=e($msg)?></p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Consultar / atualizar PIX</button></form><?php if($img):?><img alt="QR Code PIX de teste" width="240" src="data:image/png;base64,<?=e($img)?>"><?php endif;?><?php if($pix):?><label>PIX Copia e Cola<textarea id="pix" readonly><?=e($pix)?></textarea></label><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('pix').value).then(()=>this.textContent='Copiado').catch(()=>this.textContent='Selecione e copie manualmente')">Copiar código</button><?php endif;?></div></section></main></body></html>
