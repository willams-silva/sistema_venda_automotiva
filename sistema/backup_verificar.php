<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/backup_crypto.php';
$id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){fwrite(STDERR,"Informe o ID do backup.\n");exit(2);}
try{
 $pdo=db();$q=$pdo->prepare("SELECT arquivo,tamanho,sha256 FROM saas_backups WHERE id=? AND status='concluido'");$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
 if(!$r||!preg_match('/^(?:banco_[0-9]{8}_[0-9]{6}_[0-9]+_[a-f0-9]{16}\.sql\.gz|arquivos_[a-f0-9]{32}\.zip)\.enc$/D',$r['arquivo']))throw new RuntimeException();
 $path=backup_diretorio().'/'.$r['arquivo'];
 if(is_link($path)||!is_file($path)||filesize($path)!==(int)$r['tamanho']||!hash_equals($r['sha256'],hash_file('sha256',$path)))throw new RuntimeException();
 $bytes=backup_verificar_criptografia($path);
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'verificacao_integridade','sucesso')")->execute([$id]);
 echo "Backup autenticado. Bytes compactados: ".$bytes.PHP_EOL;
}catch(Throwable $ex){fwrite(STDERR,"Verificação não concluída.\n");exit(1);}
