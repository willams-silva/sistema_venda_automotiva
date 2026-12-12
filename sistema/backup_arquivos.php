<?php
require_once __DIR__.'/backup_banco.php';
function backup_criar_zip(string $destino):int{
 if(PHP_SAPI!=='cli'||getenv('SAAS_BACKUP_ENABLED')!=='1'||getenv('SAAS_BACKUP_FILES_ENABLED')!=='1')throw new RuntimeException('Backup de arquivos desabilitado.');
 $root=realpath(dirname(__DIR__));$dir=backup_diretorio();
 if(dirname($destino)!==$dir||!preg_match('/^arquivos_[a-f0-9]{32}\.zip\.part$/D',basename($destino))||file_exists($destino)||is_link($destino))throw new RuntimeException('Destino inválido.');
 // Explicitly configured, reviewed paths only. Never include the entire web root.
 $paths=json_decode(getenv('SAAS_BACKUP_FILES_ALLOWLIST')?:'[]',true,16,JSON_THROW_ON_ERROR);
 if(!is_array($paths)||!$paths||count($paths)>10000)throw new RuntimeException('Lista de arquivos inválida.');
 $zip=new ZipArchive();umask(0077);
 if($zip->open($destino,ZipArchive::CREATE|ZipArchive::EXCL)!==true)throw new RuntimeException('Falha ao criar ZIP.');
 $count=0;$bytes=0;$seen=[];
 try{
 foreach($paths as $rel){
 if(!is_string($rel)||!preg_match('~^[A-Za-z0-9_-][A-Za-z0-9_./-]*$~D',$rel)||preg_match('~(?:^|/)(?:\.{1,2}|\.[^/]+|vendor|node_modules|cache|tmp|logs?|backups?|config|credentials|secrets)(?:/|$)~i',$rel)||preg_match('~(?:conexao|config|secret|credential|password|token|private|\.env|\.pem|\.key|\.sql|\.ini|\.cnf)~i',$rel))throw new RuntimeException('Caminho não permitido.');
 if(!preg_match('/\.(php|css|js|html|png|jpe?g|webp|gif|svg|pdf|woff2?)$/iD',$rel))throw new RuntimeException('Extensão não permitida.');
 $path=$root.'/'.$rel;$real=realpath($path);
 if(!$real||$real!==$path||!is_file($real)||is_link($path)||!is_readable($real)||isset($seen[$rel]))throw new RuntimeException('Arquivo inválido.');
 $size=filesize($real);if($size===false||$size>52428800||($bytes+=$size)>536870912)throw new RuntimeException('Limite de tamanho excedido.');
 if(!$zip->addFile($real,$rel))throw new RuntimeException('Falha ao adicionar arquivo.');
 $seen[$rel]=true;$count++;
 }
 if(!$zip->close())throw new RuntimeException('Falha ao finalizar ZIP.');
 chmod($destino,0600);return $count;
 }catch(Throwable $ex){try{$zip->close();}catch(Throwable $ignored){}if(is_file($destino))unlink($destino);throw $ex;}
}

function backup_processar_arquivos(PDO $pdo):int{
 if(PHP_SAPI!=='cli'||getenv('SAAS_BACKUP_ENABLED')!=='1'||getenv('SAAS_BACKUP_FILES_ENABLED')!=='1')return 0;
 require_once __DIR__.'/backup_crypto.php';backup_chave();backup_espaco(0);
 $dir=backup_diretorio();$lock='backup_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)return 0;
 $id=0;$tmp=null;$final=null;$published=false;
 try{
 $pdo->beginTransaction();
 $old=$pdo->query("SELECT id FROM saas_backups WHERE tipo='arquivos' AND status='processando' FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
 foreach($old as $v){$pdo->prepare("UPDATE saas_backups SET status='falhou',erro='Execução interrompida',concluido_em=NOW() WHERE id=?")->execute([$v]);$pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'backup_interrompido','falha')")->execute([$v]);}
 $id=(int)$pdo->query("SELECT id FROM saas_backups WHERE tipo='arquivos' AND status='pendente' ORDER BY id LIMIT 1 FOR UPDATE")->fetchColumn();
 if(!$id){$pdo->commit();return 0;}
 $pdo->prepare("UPDATE saas_backups SET status='processando',iniciado_em=NOW() WHERE id=?")->execute([$id]);$pdo->commit();
 $name='arquivos_'.bin2hex(random_bytes(16)).'.zip';$final=$dir.'/'.$name;$tmp=$final.'.part';
 backup_criar_zip($tmp);$encrypted=$tmp.'.enc';backup_criptografar($tmp,$encrypted);
 if(!unlink($tmp)){unlink($encrypted);throw new RuntimeException('Falha na remoção do temporário.');}
 $tmp=$encrypted;$name.='.enc';$final.='.enc';
 $size=filesize($tmp);$hash=hash_file('sha256',$tmp);
 if(!$size||!$hash||!rename($tmp,$final))throw new RuntimeException();$published=true;
 $pdo->beginTransaction();$pdo->prepare("UPDATE saas_backups SET status='concluido',arquivo=?,tamanho=?,sha256=?,concluido_em=NOW() WHERE id=?")->execute([$name,$size,$hash,$id]);$pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'backup_arquivos','sucesso')")->execute([$id]);$pdo->commit();return 1;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();if($tmp&&is_file($tmp))unlink($tmp);if($published&&$final&&is_file($final))unlink($final);if($id){$pdo->prepare("UPDATE saas_backups SET status='falhou',erro='Falha na geração do ZIP',concluido_em=NOW() WHERE id=? AND status='processando'")->execute([$id]);$pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'backup_arquivos','falha')")->execute([$id]);}throw new RuntimeException('Falha no backup de arquivos.');}
 finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}
