<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/backup_banco.php';
try{
 $pdo=db();$dir=backup_diretorio();$known=[];
 foreach($pdo->query("SELECT arquivo FROM saas_backups WHERE arquivo IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN) as $name)$known[$name]=true;
 foreach(new DirectoryIterator($dir) as $f){
 if($f->isDot()||$f->isLink()||!$f->isFile())continue;
 $name=$f->getFilename();
 if(!preg_match('/^(?:banco_[0-9]{8}_[0-9]{6}_[0-9]+_[a-f0-9]{16}\.sql\.gz|arquivos_[a-f0-9]{32}\.zip)(?:\.enc|\.part(?:\.enc)?)?$/D',$name))continue;
 if(isset($known[$name]))continue;
 $age=time()-$f->getMTime();
 echo ($age<86400?'RECENTE':'REVISAR').' '.$name.' '.$f->getSize().' bytes'.PHP_EOL;
 }
}catch(Throwable $ex){fwrite(STDERR,"Inspeção não concluída.\n");exit(1);}
