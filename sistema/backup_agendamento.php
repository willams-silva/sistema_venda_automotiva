<?php
function backup_agendar(PDO $pdo):int{
 if(PHP_SAPI!=='cli'||getenv('SAAS_BACKUP_ENABLED')!=='1'||getenv('SAAS_BACKUP_AUTO_ENABLED')!=='1')return 0;
 $pdo->beginTransaction();
 try{
 $c=$pdo->query("SELECT * FROM saas_backup_config WHERE id=1 FOR UPDATE")->fetch(PDO::FETCH_ASSOC);
 if(!$c||!$c['automatico']){$pdo->commit();return 0;}
 $now=new DateTimeImmutable('now',new DateTimeZone('America/Recife'));
 $day=$now->format('Y-m-d');
 if($c['frequencia']==='semanal'&&$now->format('w')!=='0'){$pdo->commit();return 0;}
 if($now->format('H:i:s')<$c['horario']){$pdo->commit();return 0;}
 // Compare creation timestamps using the database session timezone.
 $q=$pdo->query("SELECT id FROM saas_backups WHERE tipo='banco' AND (status IN ('pendente','processando') OR (origem='automatico' AND criado_em>=CURDATE())) LIMIT 1");
 if($q->fetchColumn()){$pdo->commit();return 0;}
 $pdo->exec("INSERT INTO saas_backups(tipo,origem) VALUES ('banco','automatico')");
 $id=$pdo->lastInsertId();
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'backup_agendado','sucesso')")->execute([$id]);
 $total=1;
 if($c['incluir_arquivos']&&getenv('SAAS_BACKUP_FILES_ENABLED')==='1'&&!$pdo->query("SELECT id FROM saas_backups WHERE tipo='arquivos' AND (status IN ('pendente','processando') OR (origem='automatico' AND criado_em>=CURDATE())) LIMIT 1")->fetchColumn()){
 $pdo->exec("INSERT INTO saas_backups(tipo,origem) VALUES ('arquivos','automatico')");
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'backup_agendado','sucesso')")->execute([$pdo->lastInsertId()]);$total++;
 }
 $pdo->commit();return $total;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
