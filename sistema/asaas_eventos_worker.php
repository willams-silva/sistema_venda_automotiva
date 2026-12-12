<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(getenv('SAAS_ASAAS_TEST_ENABLED')!=='1'||getenv('SAAS_ASAAS_WEBHOOK_ENABLED')!=='1'){echo "Processamento desativado.\n";exit(0);}
require __DIR__.'/conexao.php';
require __DIR__.'/asaas_processar_eventos.php';
require __DIR__.'/asaas_baixas_sandbox.php';
$pdo=null;$lock=false;$exit=0;$counts=[];
try{
 $pdo=db();$nome='asaas_eventos_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$nome]);$lock=(int)$q->fetchColumn()===1;
 if(!$lock){echo "Execução simultânea ignorada.\n";exit(0);}
 $ids=$pdo->query("SELECT w.id FROM saas_webhook_entradas w JOIN saas_integracoes i ON i.id=w.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE i.provedor='asaas' AND i.ambiente='teste' AND e.ativo=1 AND w.status='pendente' AND (w.proxima_tentativa IS NULL OR w.proxima_tentativa<=NOW()) ORDER BY w.id LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
 foreach($ids as $id){
 try{
 $q=$pdo->prepare("UPDATE saas_webhook_entradas SET tentativas=tentativas+1,iniciado_em=NOW(),proxima_tentativa=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE id=? AND status='pendente'");$q->execute([$id]);if(!$q->rowCount())continue;
 $s=asaas_processar_evento($pdo,(int)$id);$counts[$s]=($counts[$s]??0)+1;if($s==='falhou')$exit=1;
 }catch(Throwable $ex){
 if($pdo->inTransaction())$pdo->rollBack();
 $pdo->prepare("UPDATE saas_webhook_entradas SET status=IF(tentativas>=4,'falhou','pendente'),proxima_tentativa=CASE WHEN tentativas>=4 THEN NULL WHEN tentativas=1 THEN DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHEN tentativas=2 THEN DATE_ADD(NOW(),INTERVAL 15 MINUTE) ELSE DATE_ADD(NOW(),INTERVAL 60 MINUTE) END,erro='Falha na verificação do pagamento.' WHERE id=? AND status='pendente'")->execute([$id]);
 $counts['erro']=($counts['erro']??0)+1;$exit=1;
 }
 }
 $counts['baixas_sandbox']=asaas_processar_baixas_sandbox($pdo);
}catch(Throwable $ex){$exit=1;echo "Falha no worker.\n";}
finally{if($lock&&$pdo){try{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$nome]);}catch(Throwable $ex){$exit=1;}}echo date('c').' '.json_encode($counts).' código='.$exit.PHP_EOL;}
exit($exit);
