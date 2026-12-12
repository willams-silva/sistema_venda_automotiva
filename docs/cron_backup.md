# Agendamento de backup
Cron sugerido: */5 * * * * /CAMINHO/PHP /CAMINHO/PROJETO/sistema/backup_worker.php >> /CAMINHO/PRIVADO/backup.log 2>&1
Configurar caminhos e variáveis privadas conforme docs/backup.md. O agendador exige SAAS_BACKUP_ENABLED=1, SAAS_BACKUP_AUTO_ENABLED=1 e automatico=1 no banco. A tela ainda mantém automatico desabilitado até homologação. Não ativar manualmente no banco.
Horário America/Recife, sessão MySQL -03:00. Frequência semanal aos domingos. Uma solicitação automática por dia, sem repetição automática de falhas. Se o cron não rodar no dia previsto, não há recuperação retroativa. Backup de arquivos ainda não implementado. Timeout e recuperação de processos interrompidos permanecem pendentes.
