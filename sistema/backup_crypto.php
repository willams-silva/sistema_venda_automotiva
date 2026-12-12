<?php
require_once __DIR__.'/backup_banco.php';
function backup_chave():string{
 if(!extension_loaded('sodium'))throw new RuntimeException('Sodium indisponível.');
 $key=base64_decode(getenv('SAAS_BACKUP_KEY_V1')?:'',true);
 if($key===false||strlen($key)!==SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES)throw new RuntimeException('Chave de backup inválida.');
 return $key;
}
function backup_espaco(int $necessario):void{
 $free=disk_free_space(backup_diretorio());
 if($free===false||$free<$necessario+104857600)throw new RuntimeException('Espaço insuficiente.');
}
function backup_escrever($out,string $data):void{
 while($data!==''){$n=fwrite($out,$data);if(!$n)throw new RuntimeException('Falha de escrita.');$data=substr($data,$n);}
}
function backup_criptografar(string $origem,string $destino):void{
 if(PHP_SAPI!=='cli')throw new RuntimeException('Somente CLI.');
 $dir=backup_diretorio();
 if(dirname($origem)!==$dir||dirname($destino)!==$dir||is_link($origem)||!is_file($origem)||file_exists($destino)||is_link($destino))throw new RuntimeException('Caminho inválido.');
 $size=filesize($origem);if($size===false)throw new RuntimeException('Tamanho inválido.');
 backup_espaco($size+(int)ceil($size/65536)*32+1024);
 $key=backup_chave();$in=null;$out=null;$created=false;$ok=false;umask(0077);
 try{
 [$state,$header]=sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
 $in=fopen($origem,'rb');if(!$in)throw new RuntimeException('Falha de leitura.');
 $out=fopen($destino,'xb');if(!$out)throw new RuntimeException('Falha de abertura.');$created=true;
 backup_escrever($out,"BCBK1".$header);
 while(!feof($in)){
 $chunk=fread($in,65536);if($chunk===false)throw new RuntimeException('Falha de leitura.');
 if($chunk==='')continue;
 $cipher=sodium_crypto_secretstream_xchacha20poly1305_push($state,$chunk,'BCBK1',SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
 backup_escrever($out,pack('N',strlen($cipher)).$cipher);
 }
 $cipher=sodium_crypto_secretstream_xchacha20poly1305_push($state,'','BCBK1',SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
 backup_escrever($out,pack('N',strlen($cipher)).$cipher);
 if(!fflush($out)||(function_exists('fsync')&&!fsync($out)))throw new RuntimeException('Falha de sincronização.');
 if(!fclose($out))throw new RuntimeException('Falha de fechamento.');$out=null;$ok=true;
 }finally{
 if(is_resource($in))fclose($in);if(is_resource($out))fclose($out);
 if($created&&!$ok)unlink($destino);
 sodium_memzero($key);if(isset($state))sodium_memzero($state);
 }
}
