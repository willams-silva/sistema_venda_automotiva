<?php
require dirname(__DIR__).'/guard.php';
require_once dirname(__DIR__).'/backup_banco.php';
$u=usuario();if($u['perfil']!=='saas'){http_response_code(403);exit;}
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals(csrf(),(string)($_POST['csrf']??''))||($_POST['confirmar']??'')!=='1'){http_response_code(403);exit;}
if(getenv('SAAS_BACKUP_DOWNLOAD_ENABLED')!=='1'){http_response_code(503);exit('Download desabilitado.');}
$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){http_response_code(400);exit;}
$pdo=db();$valid=false;$in=null;
try{
 $q=$pdo->prepare("SELECT arquivo,tamanho,sha256 FROM saas_backups WHERE id=? AND status='concluido'");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
 if(!$r){http_response_code(404);exit;}$valid=true;
 if(!preg_match('/^(?:banco_[0-9]{8}_[0-9]{6}_[0-9]+_[a-f0-9]{16}\.sql\.gz|arquivos_[a-f0-9]{32}\.zip)\.enc$/D',$r['arquivo']))throw new RuntimeException();
 $path=backup_diretorio().'/'.$r['arquivo'];
 if(is_link($path)||!is_file($path))throw new RuntimeException();
 $in=fopen($path,'rb');if(!$in||!flock($in,LOCK_SH))throw new RuntimeException();
 $stat=fstat($in);if(!$stat||$stat['size']!==(int)$r['tamanho'])throw new RuntimeException();
 $ctx=hash_init('sha256');$bytes=hash_update_stream($ctx,$in);if($bytes!==$stat['size']||!hash_equals($r['sha256'],hash_final($ctx))||!rewind($in))throw new RuntimeException();
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,usuario_id,acao,resultado) VALUES (?,?,'download_iniciado','sucesso')")->execute([$id,$u['id']]);
 session_write_close();
 header('Content-Type: application/octet-stream');header('Content-Disposition: attachment; filename="'.$r['arquivo'].'"');header('Content-Length: '.$stat['size']);
 while(!feof($in)){ $chunk=fread($in,65536);if($chunk===false)throw new RuntimeException();echo $chunk;if(connection_aborted())break; }
}catch(Throwable $ex){if($valid){try{$pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,usuario_id,acao,resultado) VALUES (?,?,'download_falha','falha')")->execute([$id,$u['id']]);}catch(Throwable $ignored){}}if(!headers_sent()){header_remove('Content-Disposition');header_remove('Content-Length');http_response_code(503);echo 'Backup indisponível ou integridade inválida.';}}
finally{if(is_resource($in))fclose($in);}
