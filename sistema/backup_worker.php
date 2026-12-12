<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/backup_banco.php';
try{echo date('c').' backups gerados: '.backup_gerar_banco(db()).PHP_EOL;}catch(Throwable $ex){error_log('Backup: execução não concluída');exit(1);}
