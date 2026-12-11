<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/conexao.php';
require __DIR__.'/email_financeiro.php';
$pdo=null;$lock=false;$exit=0;$inicio=microtime(true);
function logWorker(string $msg): void {echo date('c').' '.$msg.PHP_EOL;}
try{
 $pdo=db();
 $nome='saas_email_'.substr(hash('sha256',(string)$pdo->query('SELECT DATABASE()')->fetchColumn()),0,40);
 $q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$nome]);$lock=(int)$q->fetchColumn()===1;
 if(!$lock){logWorker('Execução ignorada: bloqueio indisponível.');exit;}
 logWorker('Início do processamento.');
 try{logWorker('Notificações financeiras: '.notificar_mensalidades());}catch(Throwable $ex){logWorker('Falha na identificação de notificações financeiras.');$exit=1;}
 try{logWorker('Mensagens processadas: '.processar_fila_email(10));}catch(Throwable $ex){logWorker('Falha no processamento da fila.');$exit=1;}
}catch(Throwable $ex){logWorker('Falha na inicialização do processador.');$exit=1;}
finally{
 if($lock&&$pdo){try{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$nome]);}catch(Throwable $ex){$exit=1;}}
 logWorker('Fim. Duração: '.round(microtime(true)-$inicio,2).'s. Código: '.$exit);
}
exit($exit);
