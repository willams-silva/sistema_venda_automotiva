<?php
require_once __DIR__.'/webhook_seguranca.php';
function webhook_enviar(string $url,string $body,string $secret):int{
 if(strlen($body)>1048576)throw new RuntimeException('Payload excedido.');
 $d=webhook_destino_validar($url);$ts=time();
 $ch=curl_init($d['url']);if(!$ch)throw new RuntimeException('Transporte indisponível.');
 try{
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Webhook-Timestamp: '.$ts,'X-Webhook-Signature: '.webhook_assinar($body,$secret,$ts)],CURLOPT_RESOLVE=>[$d['host'].':443:'.$d['ip']],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_PROXY=>'',CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk){return strlen($chunk);}]);
 if(curl_exec($ch)===false)throw new RuntimeException('Falha no transporte HTTPS.');
 return (int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
 }finally{curl_close($ch);}
}
function webhook_enfileirar_teste(PDO $pdo,int $destino):string{
 if(getenv('SAAS_WEBHOOK_TEST_ENABLED')!=='1')throw new RuntimeException('Ambiente indisponível.');
 $pdo->beginTransaction();
 try{
 $q=$pdo->prepare("SELECT d.eventos FROM saas_webhook_destinos d JOIN saas_integracoes i ON i.id=d.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE d.id=? AND d.ativo=1 AND i.ativo=1 AND i.provedor='webhook' AND i.ambiente='teste' AND e.ativo=1 FOR UPDATE");$q->execute([$destino]);$r=$q->fetch(PDO::FETCH_ASSOC);
 if(!$r||!in_array('teste.ping',json_decode($r['eventos'],true)?:[],true))throw new RuntimeException('Destino indisponível.');
 $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);$id=vsprintf('%s%s-%s-%s-%s-%s%s%s',str_split(bin2hex($b),4));
 $body=json_encode(['id'=>$id,'tipo'=>'teste.ping','dados'=>['mensagem'=>'Teste de conectividade']],JSON_THROW_ON_ERROR);
 $q=$pdo->prepare("INSERT INTO saas_webhook_entregas(destino_id,evento_id,tipo,payload) VALUES(?,?,'teste.ping',?)");$q->execute([$destino,$id,$body]);$pdo->commit();return $id;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
