<?php
require_once __DIR__.'/backup_crypto.php';
function backup_retencao(PDO $pdo,bool $executar=false):int{
 if(PHP_SAPI!=='cli')throw new RuntimeException('Somente CLI.');
 if($executar&&(getenv('SAAS_BACKUP_ENABLED')!=='1'||getenv('SAAS_BACKUP_RETENTION_ENABLED')!=='1'))throw new RuntimeException('Limpeza desabilitada.');
 $dir=backup_diretorio();$lock='backup_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)return 0;
 $total=0;
 try{
 $dias=(int)$pdo->query("SELECT retencao_dias FROM saas_backup_config WHERE id=1")->fetchColumn();
 if($dias<7||$dias>365)throw new RuntimeException('Retenção inválida.');
 foreach(['banco','arquivos'] as $tipo){
 $q=$pdo->prepare("SELECT id,arquivo,tamanho,sha256 FROM saas_backups WHERE tipo=? AND status='concluido' ORDER BY concluido_em DESC,id DESC LIMIT 3");$q->execute([$tipo]);$keep=$q->fetchAll(PDO::FETCH_ASSOC);
 if(count($keep)<3)continue;
 // Require three surviving authenticated copies before any deletion.
 foreach($keep as $r){
 if(!backup_retencao_nome($r['arquivo']))continue 2;
 $p=$dir.'/'.$r['arquivo'];if(is_link($p)||!is_file($p)||filesize($p)!==(int)$r['tamanho'])continue 2;
 $h=hash_file('sha256',$p);if(!$h||!hash_equals($r['sha256'],$h))continue 2;
 try{backup_verificar_criptografia($p);}catch(Throwable $ex){continue 2;}
 }
 $ids=array_map(fn($r)=>(int)$r['id'],$keep);
 $q=$pdo->prepare("SELECT id,arquivo,tamanho,sha256 FROM saas_backups WHERE tipo=? AND status='concluido' AND concluido_em<DATE_SUB(NOW(),INTERVAL ".$dias." DAY) AND id NOT IN (?,?,?) ORDER BY concluido_em LIMIT 20");$q->execute(array_merge([$tipo],$ids));
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
 if(!backup_retencao_nome($r['arquivo']))continue;
 $p=$dir.'/'.$r['arquivo'];if(is_link($p)||!is_file($p))continue;
 $f=fopen($p,'rb');if(!$f)continue;
 try{
 if(!flock($f,LOCK_EX|LOCK_NB))continue;
 $s=fstat($f);if(!$s||$s['size']!==(int)$r['tamanho'])continue;
 $h=hash_init('sha256');hash_update_stream($h,$f);if(!hash_equals($r['sha256'],hash_final($h)))continue;
 if(!$executar){echo 'CANDIDATO ID '.(int)$r['id'].PHP_EOL;$total++;continue;}
 // Mark expired before unlink; on interruption the remaining encrypted file is retained for review.
 $pdo->beginTransaction();
 $u=$pdo->prepare("UPDATE saas_backups SET status='expirado' WHERE id=? AND status='concluido'");$u->execute([$r['id']]);if($u->rowCount()!==1){$pdo->rollBack();continue;}
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'retencao_expirado','sucesso')")->execute([$r['id']]);$pdo->commit();
 $ok=unlink($p);
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'retencao_exclusao',?)")->execute([$r['id'],$ok?'sucesso':'falha']);
 if($ok)$total++;
 }finally{fclose($f);}
 }
 }
 return $total;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
 finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}
function backup_retencao_nome(?string $n):bool{return is_string($n)&&preg_match('/^(?:banco_[0-9]{8}_[0-9]{6}_[0-9]+_[a-f0-9]{16}\.sql\.gz|arquivos_[a-f0-9]{32}\.zip)\.enc$/D',$n)===1;}

function backup_limpar_temporarios(PDO $pdo,bool $executar=false):int{
 if(PHP_SAPI!=='cli')throw new RuntimeException('Somente CLI.');
 if($executar&&(getenv('SAAS_BACKUP_ENABLED')!=='1'||getenv('SAAS_BACKUP_RETENTION_ENABLED')!=='1'||getenv('SAAS_BACKUP_TEMP_CLEANUP_ENABLED')!=='1'))throw new RuntimeException('Limpeza desabilitada.');
 $dir=backup_diretorio();$lock='backup_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)return 0;
 $total=0;
 try{
 if((int)$pdo->query("SELECT COUNT(*) FROM saas_backups WHERE status='processando'")->fetchColumn()>0)return 0;
 foreach(new DirectoryIterator($dir) as $f){
 if($total>=40)break;
 if($f->isDot()||$f->isLink()||!$f->isFile()||time()-$f->getMTime()<86400)continue;
 $name=$f->getFilename();
 if(!preg_match('/^(?:banco_[0-9]{8}_[0-9]{6}_[0-9]+_[a-f0-9]{16}\.sql\.gz|arquivos_[a-f0-9]{32}\.zip)\.part(?:\.enc)?$/D',$name))continue;
 $q=$pdo->prepare('SELECT COUNT(*) FROM saas_backups WHERE arquivo=?');$q->execute([$name]);if((int)$q->fetchColumn())continue;
 if(!$executar){echo 'TEMPORARIO '.$name.PHP_EOL;$total++;continue;}
 $pdo->exec("INSERT INTO saas_backup_auditoria(acao,resultado) VALUES ('temporario_limpeza_iniciada','sucesso')");
 $ok=unlink($f->getPathname());
 $pdo->prepare("INSERT INTO saas_backup_auditoria(acao,resultado) VALUES ('temporario_limpeza',?)")->execute([$ok?'sucesso':'falha']);
 if($ok)$total++;
 }
 return $total;
 }finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}
