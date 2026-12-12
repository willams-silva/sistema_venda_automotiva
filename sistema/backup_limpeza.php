<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/backup_retencao.php';
$mode=$argv[1]??'--simular';
if(!in_array($mode,['--simular','--executar'],true)||($mode==='--executar'&&($argv[2]??'')!=='--confirmar')){fwrite(STDERR,"Modo inválido.\n");exit(2);}
try{echo 'Total: '.backup_retencao(db(),$mode==='--executar').PHP_EOL;if($mode==='--simular'||getenv('SAAS_BACKUP_TEMP_CLEANUP_ENABLED')==='1')echo 'Temporários: '.backup_limpar_temporarios(db(),$mode==='--executar').PHP_EOL;}catch(Throwable $ex){fwrite(STDERR,"Retenção não concluída.\n");exit(1);}
