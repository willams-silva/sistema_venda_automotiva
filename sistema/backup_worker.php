<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/conexao.php';
require_once __DIR__.'/backup_banco.php';
require_once __DIR__.'/backup_agendamento.php';
require_once __DIR__.'/backup_arquivos.php';
require_once __DIR__.'/backup_retencao.php';
require_once __DIR__.'/backup_integridade.php';
try{
 if(getenv('SAAS_BACKUP_ENABLED')!=='1')exit(0);
 $pdo=db();$pdo->exec("SET time_zone='-03:00'");
 $agendados=backup_agendar($pdo);
 echo date('c').' backups agendados: '.$agendados.'; gerados: '.backup_gerar_banco($pdo).'; ZIP gerados: '.backup_processar_arquivos($pdo).PHP_EOL;
 if(getenv('SAAS_BACKUP_RETENTION_ENABLED')==='1'&&getenv('SAAS_BACKUP_RETENTION_AUTO_ENABLED')==='1'){
 echo 'Retenção: '.backup_retencao($pdo,true).PHP_EOL;
 if(getenv('SAAS_BACKUP_TEMP_CLEANUP_ENABLED')==='1')echo 'Temporários: '.backup_limpar_temporarios($pdo,true).PHP_EOL;
 }
 echo 'Verificações: '.backup_integridade_periodica($pdo).PHP_EOL;
}catch(Throwable $ex){error_log('Backup: execução não concluída');exit(1);}
