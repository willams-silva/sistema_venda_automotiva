<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/conexao.php';
require __DIR__.'/webhook_transporte.php';
if(getenv('SAAS_WEBHOOK_TEST_ENABLED')!=='1')exit;
$pdo=db();$lock='wh_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,48);
$q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)exit;
try{
 $pdo->exec("UPDATE saas_webhook_entregas SET status='falhou',erro='Entrega interrompida; resultado incerto' WHERE status='processando' AND iniciado_em<DATE_SUB(NOW(),INTERVAL 10 MINUTE)");
 $pdo->exec("UPDATE saas_webhook_entradas w JOIN saas_integracoes i ON i.id=w.integracao_id JOIN empresas e ON e.id=i.empresa_id SET w.status='processado',w.processado_em=NOW(),w.tentativas=w.tentativas+1 WHERE w.status='pendente' AND w.tipo='teste.ping' AND i.provedor='webhook' AND i.ambiente='teste' AND i.ativo=1 AND e.ativo=1");
 for($n=0;$n<10;$n++){
 $pdo->beginTransaction();
 $r=$pdo->query("SELECT w.*,d.url,i.id integracao_id,i.empresa_id FROM saas_webhook_entregas w JOIN saas_webhook_destinos d ON d.id=w.destino_id JOIN saas_integracoes i ON i.id=d.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE w.status='pendente' AND w.tentativas<4 AND (w.proxima_tentativa IS NULL OR w.proxima_tentativa<=NOW()) AND w.tipo='teste.ping' AND d.ativo=1 AND i.ativo=1 AND i.provedor='webhook' AND i.ambiente='teste' AND e.ativo=1 ORDER BY w.id LIMIT 1 FOR UPDATE")->fetch(PDO::FETCH_ASSOC);
 if(!$r){$pdo->commit();break;}
 $pdo->prepare("UPDATE saas_webhook_entregas SET status='processando',tentativas=tentativas+1,iniciado_em=NOW() WHERE id=?")->execute([$r['id']]);$pdo->commit();
 $http=null;$erro=null;$retry=false;$ok=false;
 try{
 $secret=webhook_segredo($pdo,(int)$r['empresa_id'],(int)$r['integracao_id']);
 $http=webhook_enviar($r['url'],$r['payload'],$secret);
 $ok=$http>=200&&$http<300;$retry=$http===429||$http>=500;
 if(!$ok)$erro='Resposta HTTP não aceita.';
 }catch(Throwable $ex){$erro='Falha de transporte ou configuração; resultado incerto.';}
 $attempt=(int)$r['tentativas']+1;
 $delay=$retry&&$attempt<4?[1=>60,2=>300,3=>900][$attempt]:null;
 $status=$ok?'entregue':($delay!==null?'pendente':'falhou');
 $pdo->prepare("UPDATE saas_webhook_entregas SET status=?,http_status=?,erro=?,proxima_tentativa=IF(? IS NULL,NULL,DATE_ADD(NOW(),INTERVAL ? SECOND)),entregue_em=IF(?='entregue',NOW(),NULL) WHERE id=? AND status='processando'")->execute([$status,$http,$erro,$delay,$delay,$status,$r['id']]);
 }
 echo "Worker webhook concluído.".PHP_EOL;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Falha no worker webhook.".PHP_EOL);exit(1);}
finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
