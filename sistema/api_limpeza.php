<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/conexao.php';
try{$q=db()->prepare('DELETE FROM saas_api_limites WHERE janela<? LIMIT 10000');$q->execute([(int)floor(time()/60)-2880]);echo 'Removidos: '.$q->rowCount().PHP_EOL;}catch(Throwable $ex){fwrite(STDERR,'Falha na limpeza da API.'.PHP_EOL);exit(1);}
