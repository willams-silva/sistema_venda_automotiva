<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/conexao.php';require __DIR__.'/mp_processar_eventos.php';
if(getenv('SAAS_MP_TEST_ENABLED')!=='1'||getenv('SAAS_MP_WEBHOOK_ENABLED')!=='1')exit;
$pdo=db();$lock='mp_evt_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,48);
$q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)exit;
$counts=['processado'=>0,'falhou'=>0,'ignorado'=>0,'retry'=>0];$exit=0;
try{
 $rows=$pdo->query("SELECT w.id,w.tentativas FROM saas_webhook_entradas w JOIN saas_integracoes i ON i.id=w.integracao_id JOIN empresas e ON e.id=i.empresa_id WHERE w.status='pendente' AND w.tipo='mp.payment' AND i.provedor='mercado_pago' AND i.ambiente='teste' AND e.ativo=1 AND (w.proxima_tentativa IS NULL OR w.proxima_tentativa<=NOW()) ORDER BY w.id LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
 foreach($rows as $r){$id=(int)$r['id'];$n=(int)$r['tentativas']+1;
 $pdo->prepare("UPDATE saas_webhook_entradas SET tentativas=tentativas+1,proxima_tentativa=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE id=? AND status='pendente'")->execute([$id]);
 try{$s=mp_processar_evento($pdo,$id);$counts[$s]++;}
 catch(Throwable $ex){$delay=[1=>5,2=>15,3=>60][$n]??null;$status=$delay===null?'falhou':'pendente';$pdo->prepare("UPDATE saas_webhook_entradas SET status=?,erro='Falha na verificação do pagamento.',proxima_tentativa=IF(? IS NULL,NULL,DATE_ADD(NOW(),INTERVAL ? MINUTE)) WHERE id=? AND status='pendente'")->execute([$status,$delay,$delay,$id]);$counts[$delay===null?'falhou':'retry']++;}
 }
 echo date(DATE_ATOM).' '.json_encode($counts).PHP_EOL;
}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,"Falha no worker Mercado Pago.".PHP_EOL);$exit=1;}
finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}exit($exit);
