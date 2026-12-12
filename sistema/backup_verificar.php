<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/backup_integridade.php';
$id=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){fwrite(STDERR,"Informe o ID do backup.\n");exit(2);}
try{$r=backup_integridade(db(),$id);echo $r.PHP_EOL;exit($r==='sucesso'?0:1);}catch(Throwable $ex){fwrite(STDERR,"Verificação não concluída.\n");exit(1);}
