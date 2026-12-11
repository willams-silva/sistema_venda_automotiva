<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/conexao.php';
require __DIR__.'/email_financeiro.php';
try{echo 'Notificações financeiras: '.notificar_mensalidades().PHP_EOL;echo 'Processados: '.processar_fila_email(10).PHP_EOL;}catch(Throwable $ex){fwrite(STDERR,'Falha no processamento da fila.'.PHP_EOL);exit(1);}
