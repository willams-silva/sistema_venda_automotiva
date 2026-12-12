<?php
require_once __DIR__.'/mp_config.php';
function mp_consultar_pagamento(PDO $pdo,int $empresa,int $integracao,string $id):array{
 if(!preg_match('/^[0-9]{1,100}$/D',$id))throw new InvalidArgumentException();
 $cfg=mp_config($pdo,$empresa,$integracao);$body='';$ch=curl_init($cfg['base_url'].'/v1/payments/'.rawurlencode($id));if(!$ch)throw new RuntimeException();
 try{
 if(!curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$cfg['access_token'],'Accept: application/json'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>1048576)return 0;$body.=$chunk;return strlen($chunk);}]))throw new RuntimeException();
 if(curl_exec($ch)===false||(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE)!==200)throw new RuntimeException('Consulta indisponível.');
 $p=json_decode($body,true,32,JSON_THROW_ON_ERROR);
 if((string)($p['id']??'')!==$id||($p['live_mode']??null)!==false)throw new RuntimeException('Pagamento de teste não confirmado.');
 return $p;
 }finally{curl_close($ch);}
}
function mp_processar_evento(PDO $pdo,int $evento):string{
 if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_WEBHOOK_ENABLED')!=='1')throw new RuntimeException();
 $sql="SELECT w.*,i.empresa_id FROM saas_webhook_entradas w JOIN saas_integracoes i ON i.id=w.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE w.id=? AND w.status='pendente' AND w.tipo='mp.payment' AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1";
 $q=$pdo->prepare($sql);$q->execute([$evento]);$w=$q->fetch(PDO::FETCH_ASSOC);if(!$w)return 'ignorado';
 $d=json_decode($w['payload'],true,16,JSON_THROW_ON_ERROR);$id=(string)($d['payment_id']??'');
 $p=mp_consultar_pagamento($pdo,(int)$w['empresa_id'],(int)$w['integracao_id'],$id);
 $pdo->beginTransaction();try{
 $q=$pdo->prepare($sql.' FOR UPDATE');$q->execute([$evento]);if(!$q->fetch()){$pdo->rollBack();return 'ignorado';}
 $q=$pdo->prepare("SELECT p.*,m.valor valor_mensalidade FROM saas_mp_pagamentos p JOIN saas_mensalidades m ON m.id=p.mensalidade_id JOIN saas_assinaturas a ON a.id=m.assinatura_id WHERE p.integracao_id=? AND a.empresa_id=? AND p.referencia=? FOR UPDATE");$q->execute([$w['integracao_id'],$w['empresa_id'],$p['external_reference']??'']);$r=$q->fetch(PDO::FETCH_ASSOC);
 $status='processado';$erro=null;$s=$p['status']??null;
 if(!$r){throw new RuntimeException('Reserva ainda não localizada.');}
 $tipoOk=match($r['forma']){'PIX'=>($p['payment_method_id']??null)==='pix','CARTAO'=>($p['payment_type_id']??null)==='credit_card','CHECKOUT'=>true,default=>false};
 if(!$tipoOk||($p['currency_id']??null)!=='BRL'||!is_numeric($p['transaction_amount']??null)||round((float)$p['transaction_amount']*100)!==round((float)$r['valor']*100)||round((float)$r['valor_mensalidade']*100)!==round((float)$r['valor']*100)||!is_string($s)||strlen($s)>80||($r['pagamento_externo']!==null&&(string)$r['pagamento_externo']!==$id)){
 $status='falhou';$erro='Divergência de pagamento; revisão manual obrigatória.';
 }elseif($r['forma']==='CHECKOUT'&&$r['pagamento_externo']===null){
 $status='falhou';$erro='Checkout sem pagamento único confirmado; verificar referência manualmente.';
 }else{
 $local=match($s){'approved'=>'aprovado','rejected'=>'falhou','cancelled'=>'cancelado','refunded'=>'estornado','pending','in_process','authorized','in_mediation'=>'emitido',default=>null};
 if($local===null||$s==='charged_back'){$status='falhou';$erro='Status externo exige revisão manual.';}
 else{$pdo->prepare("UPDATE saas_mp_pagamentos SET pagamento_externo=?,status_externo=?,status=?,erro=NULL WHERE id=?")->execute([$id,$s,$local,$r['id']]);}
 }
 $pdo->prepare("UPDATE saas_webhook_entradas SET status=?,erro=?,processado_em=NOW(),proxima_tentativa=NULL WHERE id=?")->execute([$status,$erro,$evento]);$pdo->commit();return $status;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
