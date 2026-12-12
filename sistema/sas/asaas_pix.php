<?php
require dirname(__DIR__).'/guard.php';
require_once dirname(__DIR__).'/asaas_config.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');$pdo=db();$id=(int)($_GET['id']??0);$ref=(string)($_GET['ref']??'');$msg='';$pix=null;$status='';
$q=$pdo->prepare("SELECT w.cobranca_externa,w.valor,w.vencimento,c.cliente_externo,i.empresa_id,e.nome FROM saas_asaas_cobrancas w JOIN saas_asaas_clientes c ON c.id=w.cliente_id JOIN saas_integracoes i ON i.id=c.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE i.id=? AND w.referencia=? AND w.forma='PIX' AND w.status='emitida' AND i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1");
$q->execute([$id,$ref]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);exit;}
function pix_get(PDO $pdo,array $cfg,int $id,string $path):array{
 $body='';$http=0;$ok=false;$ch=curl_init($cfg['base_url'].$path);if(!$ch)throw new RuntimeException();
 try{
 if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['access_token: '.$cfg['api_key'],'Accept: application/json','User-Agent: SistemaAutomotivo/1.0'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 $res=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$data=json_decode($body,true);if($res===false||$http!==200||!is_array($data))throw new RuntimeException();$ok=true;return $data;
 }finally{curl_close($ch);$pdo->prepare("INSERT INTO saas_integracao_logs(integracao_id,direcao,operacao,resultado,http_status) VALUES(?,'saida','asaas.pix.consultar',?,?)")->execute([$id,$ok?'sucesso':'falha',$http?:null]);}
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);exit;}
 try{
 if(time()-(int)($_SESSION['asaas_pix_consulta']??0)<10)throw new RuntimeException();$_SESSION['asaas_pix_consulta']=time();
 $cfg=asaas_config($pdo,(int)$r['empresa_id'],$id);$external=$r['cobranca_externa'];if(!preg_match('/^pay_[A-Za-z0-9_]{1,95}$/D',$external))throw new RuntimeException();
 $path='/payments/'.rawurlencode($external);$d=pix_get($pdo,$cfg,$id,$path);
 if(($d['id']??null)!==$external||($d['customer']??null)!==$r['cliente_externo']||($d['externalReference']??null)!==$ref||($d['billingType']??null)!=='PIX'||!is_numeric($d['value']??null)||round((float)$d['value']*100)!==round((float)$r['valor']*100))throw new RuntimeException();
 $status=(string)($d['status']??'');if($status==='PENDING'){
 $p=pix_get($pdo,$cfg,$id,$path.'/pixQrCode');$raw=base64_decode((string)($p['encodedImage']??''),true);$payload=$p['payload']??null;$expires=$p['expirationDate']??null;
 if(!$raw||substr($raw,0,8)!==hex2bin('89504e470d0a1a0a')||strlen($raw)>500000||!is_string($payload)||strlen($payload)>4096||$payload===''||!is_string($expires)||!strtotime($expires))throw new RuntimeException();
 if(strtotime($expires)<=time()){$msg='QR Code expirado.';}else{$pix=['image'=>base64_encode($raw),'payload'=>$payload,'expires'=>$expires];}
 }
 }catch(Throwable $ex){$msg='Consulta indisponível. Confira configuração e aguarde dez segundos entre consultas.';}
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>PIX Asaas</title><link rel="stylesheet" href="tema.css?v=2"></head><body><?php $pagina='integracoes';require __DIR__.'/menu.php';?><main><header><strong><?=e($u['nome'])?></strong></header><section><a href="asaas_cobrancas.php?id=<?=$id?>">Voltar</a><h1>PIX — Sandbox</h1><div class="card"><p><?=e($r['nome'])?> — R$ <?=e(number_format((float)$r['valor'],2,',','.'))?></p><p>Somente teste. Não efetue pagamento real.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button>Consultar PIX e status</button></form><?php if($status):?><p>Status externo: <?=e($status)?></p><?php endif;?><?php if($msg):?><p role="status"><?=e($msg)?></p><?php endif;?><?php if($pix):?><img width="240" height="240" alt="QR Code PIX de teste" src="data:image/png;base64,<?=e($pix['image'])?>"><p>Validade: <?=e($pix['expires'])?></p><label>PIX Copia e Cola<textarea id="pix" readonly><?=e($pix['payload'])?></textarea></label><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('pix').value).then(()=>this.textContent='Copiado').catch(()=>document.getElementById('pix').select())">Copiar código</button><?php endif;?></div></section></main></body></html>
