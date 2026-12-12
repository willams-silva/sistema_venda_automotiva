<?php
function backup_diretorio():string{
 $dir=getenv('SAAS_BACKUP_DIR')?:'';$root=realpath(dirname(__DIR__));$real=realpath($dir);
 if(!$real||!is_dir($real)||!is_writable($real)||!$root||$real===$root||str_starts_with($real,$root.'/')||preg_match('~(?:^|/)(public_html|www|htdocs)(?:/|$)~i',$real)||(fileperms($real)&0077)!==0)throw new RuntimeException('Diretório privado inválido.');
 return $real;
}
function backup_gerar_banco(PDO $pdo):int{
 if(PHP_SAPI!=='cli'||getenv('SAAS_BACKUP_ENABLED')!=='1')return 0;
 require_once __DIR__.'/backup_crypto.php';backup_chave();backup_espaco(0);
 $dir=backup_diretorio();$cnf=realpath(getenv('SAAS_BACKUP_MYSQL_CNF')?:'');$bin=realpath(getenv('SAAS_BACKUP_MYSQLDUMP')?:'');
 if(!$cnf||!is_file($cnf)||!is_readable($cnf)||(fileperms($cnf)&0077)!==0||str_starts_with($cnf,realpath(dirname(__DIR__)).'/')||preg_match('~(?:^|/)(public_html|www|htdocs)(?:/|$)~i',$cnf)||!$bin||!is_executable($bin))throw new RuntimeException('Configuração CLI inválida.');
 $db=(string)$pdo->query('SELECT DATABASE()')->fetchColumn();if(!preg_match('/^[a-zA-Z0-9_]+$/D',$db))throw new RuntimeException('Banco inválido.');
 $lock='backup_'.substr(hash('sha256',$db),0,40);$q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)return 0;
 $id=0;$tmp=null;$final=null;$published=false;$proc=null;$gz=null;
 try{
 // The database advisory lock is held: no other cooperating worker is active.
 $pdo->beginTransaction();
 $stale=$pdo->query("SELECT id FROM saas_backups WHERE tipo='banco' AND status='processando' FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
 foreach($stale as $old){
 $pdo->prepare("UPDATE saas_backups SET status='falhou',erro='Execução interrompida; nova solicitação necessária',concluido_em=NOW() WHERE id=?")->execute([$old]);
 $pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'backup_interrompido','falha')")->execute([$old]);
 }
 $pdo->commit();
 foreach(glob($dir.'/banco_*.sql.gz.part')?:[] as $part){
 if(is_link($part)||!is_file($part)||!preg_match('/^banco_[0-9]{8}_[0-9]{6}_[0-9]+_[a-f0-9]{16}\.sql\.gz\.part$/D',basename($part)))continue;
 $mtime=filemtime($part);if($mtime!==false&&$mtime<time()-86400&&!unlink($part))error_log('Backup: temporário não removido');
 }
 $pdo->beginTransaction();$id=(int)$pdo->query("SELECT id FROM saas_backups WHERE tipo='banco' AND status='pendente' ORDER BY id LIMIT 1 FOR UPDATE")->fetchColumn();if(!$id){$pdo->commit();return 0;}
 $pdo->prepare("UPDATE saas_backups SET status='processando',iniciado_em=NOW() WHERE id=?")->execute([$id]);$pdo->commit();
 umask(0077);$name='banco_'.gmdate('Ymd_His').'_'.$id.'_'.bin2hex(random_bytes(8)).'.sql.gz';$final=$dir.'/'.$name;$tmp=$final.'.part';
 $gz=gzopen($tmp,'wb6');if(!$gz)throw new RuntimeException();
 $proc=proc_open([$bin,'--defaults-extra-file='.$cnf,'--single-transaction','--quick','--skip-lock-tables','--hex-blob','--databases',$db],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>['file','/dev/null','a']],$pipes,null,null,['bypass_shell'=>true]);if(!is_resource($proc))throw new RuntimeException();
 $timeout=filter_var(getenv('SAAS_BACKUP_TIMEOUT')?:'900',FILTER_VALIDATE_INT,['options'=>['min_range'=>60,'max_range'=>3600]]);if($timeout===false)throw new RuntimeException();
 $deadline=hrtime(true)+$timeout*1000000000;stream_set_blocking($pipes[1],false);
 while(!feof($pipes[1])){
 if(hrtime(true)>=$deadline)throw new RuntimeException('Tempo limite excedido.');
 $read=[$pipes[1]];$write=null;$except=null;$ready=stream_select($read,$write,$except,1);if($ready===false)throw new RuntimeException();if(!$ready)continue;
 $chunk=fread($pipes[1],65536);if($chunk===false||($chunk!==''&&gzwrite($gz,$chunk)!==strlen($chunk)))throw new RuntimeException();
 }
 do{if(hrtime(true)>=$deadline)throw new RuntimeException('Tempo limite excedido.');$state=proc_get_status($proc);if($state['running'])usleep(100000);}while($state['running']);$exitObserved=$state['exitcode'];
 fclose($pipes[1]);$code=proc_close($proc);if($exitObserved>=0)$code=$exitObserved;$proc=null;$ok=gzclose($gz);$gz=null;if($code!==0||!$ok)throw new RuntimeException();
 $encrypted=$tmp.'.enc';backup_criptografar($tmp,$encrypted);
 if(!unlink($tmp)){unlink($encrypted);throw new RuntimeException('Falha na remoção do temporário.');}
 $tmp=$encrypted;$name.='.enc';$final.='.enc';
 $size=filesize($tmp);$hash=hash_file('sha256',$tmp);if(!$size||!$hash||!rename($tmp,$final))throw new RuntimeException();$published=true;
 $pdo->beginTransaction();$pdo->prepare("UPDATE saas_backups SET status='concluido',arquivo=?,tamanho=?,sha256=?,concluido_em=NOW() WHERE id=?")->execute([$name,$size,$hash,$id]);$pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'backup_banco','sucesso')")->execute([$id]);$pdo->commit();return 1;
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();if(is_resource($proc)){proc_terminate($proc,9);if(isset($pipes[1])&&is_resource($pipes[1]))fclose($pipes[1]);proc_close($proc);}if(is_resource($gz))gzclose($gz);if($tmp&&is_file($tmp))unlink($tmp);if($published&&$final&&is_file($final))unlink($final);if($id){$pdo->prepare("UPDATE saas_backups SET status='falhou',erro='Falha na geração do backup',concluido_em=NOW() WHERE id=? AND status='processando'")->execute([$id]);$pdo->prepare("INSERT INTO saas_backup_auditoria(backup_id,acao,resultado) VALUES (?,'backup_banco','falha')")->execute([$id]);}throw new RuntimeException('Falha na geração do backup.');}
 finally{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
}
