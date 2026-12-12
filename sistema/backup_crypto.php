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

function backup_ler_exato($in,int $n):string{
 $data='';while(strlen($data)<$n){$chunk=fread($in,$n-strlen($data));if($chunk===false||$chunk==='')throw new RuntimeException('Backup truncado.');$data.=$chunk;}return $data;
}
function backup_verificar_criptografia(string $origem, $saida=null):int{
 if(PHP_SAPI!=='cli')throw new RuntimeException('Somente CLI.');
 $dir=backup_diretorio();
 if(dirname($origem)!==$dir||is_link($origem)||!is_file($origem)||!str_ends_with($origem,'.enc'))throw new RuntimeException('Arquivo inválido.');
 $key=backup_chave();$in=null;$total=0;
 try{
 $in=fopen($origem,'rb');if(!$in)throw new RuntimeException('Falha de leitura.');
 if(backup_ler_exato($in,5)!=='BCBK1')throw new RuntimeException('Formato inválido.');
 $header=backup_ler_exato($in,SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
 $state=sodium_crypto_secretstream_xchacha20poly1305_init_pull($header,$key);
 $overhead=SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
 while(true){
 $n=unpack('N',backup_ler_exato($in,4))[1];
 if($n<$overhead||$n>65536+$overhead)throw new RuntimeException('Registro inválido.');
 $result=sodium_crypto_secretstream_xchacha20poly1305_pull($state,backup_ler_exato($in,$n),'BCBK1');
 if($result===false)throw new RuntimeException('Autenticação inválida.');
 [$plain,$tag]=$result;
 if($tag===SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL){
 if($plain!==''||fread($in,1)!==''||!feof($in))throw new RuntimeException('Final inválido.');
 return $total;
 }
 if($tag!==SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE||$plain==='')throw new RuntimeException('Registro inesperado.');
 if($saida!==null)backup_escrever($saida,$plain);$total+=strlen($plain);sodium_memzero($plain);unset($result);
 }
 }finally{if(is_resource($in))fclose($in);sodium_memzero($key);if(isset($state))sodium_memzero($state);}
}

function backup_extrair_privado(string $origem):string{
 if(PHP_SAPI!=='cli'||getenv('SAAS_BACKUP_RECOVERY_ENABLED')!=='1')throw new RuntimeException('Recuperação desabilitada.');
 $dir=backup_diretorio();$recovery=realpath(getenv('SAAS_BACKUP_RECOVERY_DIR')?:'');
 if(!$recovery||!is_dir($recovery)||!is_writable($recovery)||$recovery===$dir||str_starts_with($recovery,$dir.'/')||str_starts_with($dir,$recovery.'/')||(fileperms($recovery)&0077)!==0||preg_match('~(?:^|/)(public_html|www|htdocs)(?:/|$)~i',$recovery)||str_starts_with($recovery,realpath(dirname(__DIR__)).'/')||$recovery===realpath(dirname(__DIR__)))throw new RuntimeException('Diretório de recuperação inválido.');
 $size=filesize($origem);$free=disk_free_space($recovery);if($size===false||$free===false||$free<$size+104857600)throw new RuntimeException('Espaço insuficiente.');
 $suffix=str_ends_with($origem,'.sql.gz.enc')?'.sql.gz':(str_ends_with($origem,'.zip.enc')?'.zip':'');if(!$suffix)throw new RuntimeException('Formato inválido.');
 umask(0077);$dest=$recovery.'/recuperacao_'.bin2hex(random_bytes(16)).$suffix;$tmp=$dest.'.part';$out=fopen($tmp,'xb');if(!$out)throw new RuntimeException('Falha de abertura.');
 $ok=false;
 try{backup_verificar_criptografia($origem,$out);if(!fflush($out)||(function_exists('fsync')&&!fsync($out)))throw new RuntimeException('Falha de escrita.');if(!fclose($out))throw new RuntimeException('Falha de fechamento.');$out=null;if(!rename($tmp,$dest))throw new RuntimeException('Falha de publicação.');$ok=true;return $dest;}
 finally{if(is_resource($out))fclose($out);if(!$ok&&is_file($tmp))unlink($tmp);}
}
