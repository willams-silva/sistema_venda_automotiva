<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/backup_crypto.php';
$id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id||($argv[2]??'')!=='--confirmar'||getenv('SAAS_BACKUP_RECOVERY_ENABLED')!=='1'){fwrite(STDERR,"Recuperação desabilitada ou argumentos inválidos.\n");exit(2);}
$pdo=db();$lock='backup_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);$locked=false;$valid=false;$zip=null;$archive=null;$dest=null;$created=[];$dirs=[];$ok=false;
try{
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);$locked=(int)$q->fetchColumn()===1;if(!$locked)throw new RuntimeException();
 $q=$pdo->prepare("SELECT arquivo,tamanho,sha256 FROM saas_backups WHERE id=? AND tipo='arquivos' AND status='concluido'");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new RuntimeException();$valid=true;
 if(!preg_match('/^arquivos_[a-f0-9]{32}\.zip\.enc$/D',$r['arquivo']))throw new RuntimeException();
 $p=backup_diretorio().'/'.$r['arquivo'];if(is_link($p)||!is_file($p)||filesize($p)!==(int)$r['tamanho'])throw new RuntimeException();
 $h=hash_file('sha256',$p);if(!$h||!hash_equals($r['sha256'],$h))throw new RuntimeException();
 $archive=backup_extrair_privado($p);$zip=new ZipArchive();if($zip->open($archive,ZipArchive::CHECKCONS)!==true)throw new RuntimeException();
 if($zip->numFiles<1||$zip->numFiles>10000)throw new RuntimeException();
 $entries=[];$total=0;
 for($i=0;$i<$zip->numFiles;$i++){
 $s=$zip->statIndex($i);if(!$s)throw new RuntimeException();$n=$s['name'];
 if(!preg_match('~^[A-Za-z0-9_-][A-Za-z0-9_.-]*(?:/[A-Za-z0-9_-][A-Za-z0-9_.-]*)*$~D',$n)||strlen($n)>240||isset($entries[strtolower($n)]))throw new RuntimeException();
 if(!preg_match('/\.(php|css|js|html|png|jpe?g|webp|gif|svg|pdf|woff2?)$/iD',$n))throw new RuntimeException();
 $os=0;$attr=0;if(!$zip->getExternalAttributesIndex($i,$os,$attr))throw new RuntimeException();
 if($os===3&&(($attr>>16)&0170000)!==0100000&&(($attr>>16)&0170000)!==0)throw new RuntimeException();
 if($s['size']<0||$s['size']>52428800||($total+=$s['size'])>536870912)throw new RuntimeException();
 $entries[strtolower($n)]=[$n,$s['size']];
 }
 foreach($entries as [$n,$size]){ $parent=dirname($n);while($parent!=='.'){if(isset($entries[strtolower($parent)]))throw new RuntimeException();$parent=dirname($parent);}}
 $root=dirname($archive);$free=disk_free_space($root);if($free===false||$free<$total+104857600)throw new RuntimeException();
 umask(0077);$dest=$root.'/extraido_'.bin2hex(random_bytes(16));if(!mkdir($dest,0700))throw new RuntimeException();$dirs[]=$dest;
 foreach($entries as [$n,$size]){
 $parent=$dest;foreach(explode('/',dirname($n)) as $part){if($part==='.')continue;$parent.='/'.$part;if(!is_dir($parent)){if(!mkdir($parent,0700))throw new RuntimeException();$dirs[]=$parent;}}
 $target=$dest.'/'.$n;$in=$zip->getStream($n);if(!$in)throw new RuntimeException();$out=null;
 try{$out=fopen($target,'xb');if(!$out)throw new RuntimeException();$created[]=$target;$written=0;
 while(!feof($in)){$chunk=fread($in,65536);if($chunk===false)throw new RuntimeException();if($chunk===''){if(!feof($in))throw new RuntimeException();break;}$written+=strlen($chunk);if($written>$size)throw new RuntimeException();backup_escrever($out,$chunk);}
 if($written!==$size||!fflush($out))throw new RuntimeException();
 }finally{fclose($in);if(is_resource($out))fclose($out);}
 }
 $zip->close();$zip=null;if(!unlink($archive))throw new RuntimeException();$archive=null;
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'restauracao_zip','sucesso')")->execute([$id]);$ok=true;
 echo 'Extração privada: '.basename($dest).'; arquivos: '.count($entries).'; bytes: '.$total.PHP_EOL;
}catch(Throwable $ex){if($valid){try{$pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'restauracao_zip','falha')")->execute([$id]);}catch(Throwable $ignored){}}fwrite(STDERR,"Extração não concluída.\n");}
finally{if($zip instanceof ZipArchive){try{$zip->close();}catch(Throwable $ignored){}}if($archive&&is_file($archive))unlink($archive);if(!$ok){foreach(array_reverse($created) as $f)unlink($f);foreach(array_reverse($dirs) as $d)rmdir($d);}if($locked){$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}}
exit($ok?0:1);
