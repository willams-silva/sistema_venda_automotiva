<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/backup_crypto.php';
$id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id||($argv[2]??'')!=='--confirmar'){fwrite(STDERR,"Uso: php backup_recuperar.php ID --confirmar\n");exit(2);}
$pdo=db();$valid=false;$locked=false;
$lock='backup_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
try{
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);$locked=(int)$q->fetchColumn()===1;if(!$locked)throw new RuntimeException();
 $q=$pdo->prepare("SELECT arquivo,tamanho,sha256 FROM saas_backups WHERE id=? AND status='concluido'");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException();$valid=true;
 if(!preg_match('/^(?:banco_[0-9]{8}_[0-9]{6}_[0-9]+_[a-f0-9]{16}\.sql\.gz|arquivos_[a-f0-9]{32}\.zip)\.enc$/D',$r['arquivo']))throw new RuntimeException();
 $path=backup_diretorio().'/'.$r['arquivo'];
 if(is_link($path)||!is_file($path)||filesize($path)!==(int)$r['tamanho'])throw new RuntimeException();
 $hash=hash_file('sha256',$path);if(!$hash||!hash_equals($r['sha256'],$hash))throw new RuntimeException();
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'recuperacao_iniciada','sucesso')")->execute([$id]);
 $dest=backup_extrair_privado($path);
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'recuperacao_extraida','sucesso')")->execute([$id]);
 echo "Arquivo privado recuperado: ".basename($dest).PHP_EOL;
}catch(Throwable $ex){if(isset($dest)&&is_file($dest))unlink($dest);if($valid){try{$pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'recuperacao_extraida','falha')")->execute([$id]);}catch(Throwable $ignored){}}fwrite(STDERR,"Recuperação não concluída.\n");exit(1);}
finally{if($locked){$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}}
