# Homologação — Backup e restauração
Status inicial: todos os testes abaixo pendentes. Executar em ambiente de homologação com dados fictícios. Não habilitar exclusões ou agendamento em produção antes da aprovação.
## Pré-requisitos
PHP CLI 8.1+, PDO MySQL, sodium, zlib, ZipArchive, proc_open, mysqldump compatível, espaço livre e diretórios privados fora de todos os web roots. Configurar SAAS_BACKUP_DIR, SAAS_BACKUP_MYSQL_CNF (0600), SAAS_BACKUP_MYSQLDUMP e SAAS_BACKUP_KEY_V1 (32 bytes aleatórios em base64, guardar cópia segura separada). Nunca colocar segredos no Git. Conferir migrations 027 e 028. Executar php -l em todos os PHP de backup antes dos testes. Conferir versão CLI e permissões da Hostinger.
## Testes (registrar data, responsável, evidência e resultado)
| ID | Teste | Critério | Resultado |
|---|---|---|---|
| B01 | Acesso SaaS | Usuário de empresa recebe 403 | Pendente |
| B02 | Configuração e CSRF | Campos inválidos e token incorreto rejeitados | Pendente |
| B03 | Solicitação manual | Fila e auditoria criadas, duplicidade bloqueada | Pendente |
| B04 | Dump fictício | Worker gera .enc privado e hash registrado | Pendente |
| B05 | Falha de dump | Status falhou e auditoria, sem publicação parcial | Pendente |
| B06 | ZIP allowlist | Somente arquivos permitidos | Pendente |
| B07 | Integridade | Arquivo íntegro aprovado | Pendente |
| B08 | Adulteração | Cópia de teste modificada rejeitada | Pendente |
| B09 | Arquivo ausente | Falha registrada e exibida | Pendente |
| B10 | Download | Apenas SaaS, confirmação e flag, somente .enc | Pendente |
| B11 | Retenção simulada | Nenhuma exclusão | Pendente |
| B12 | Retenção real | Preserva três cópias autenticadas por tipo | Pendente |
| B13 | Temporários | Apenas padrões previstos com mais de 24h | Pendente |
| B14 | Concorrência | Workers não processam simultaneamente | Pendente |
| B15 | Recuperação privada | Hash e autenticação antes da saída | Pendente |
| B16 | ZIP restaurado | Sem sobrescrita, traversal ou links | Pendente |
| B17 | MySQL isolado | Importação, mysqlcheck e conferência funcional | Pendente |
| B18 | Relatório | Registro manual com responsável e resultado | Pendente |
| B19 | Auditoria | Filtros, paginação, CSV e restrição SaaS | Pendente |
| B20 | Agendamento | Frequência e horário corretos sem duplicidade | Pendente |
| B21 | Recuperação após interrupção | Sem perda de backup concluído; resíduos revisados | Pendente |
| B22 | Cópia externa | Recuperação com chave guardada separadamente | Pendente |
## Ativação
Manter flags desligadas inicialmente. Em homologação habilitar SAAS_BACKUP_ENABLED=1 e testar worker manual. Habilitar individualmente SAAS_BACKUP_FILES_ENABLED, SAAS_BACKUP_DOWNLOAD_ENABLED, SAAS_BACKUP_RECOVERY_ENABLED, SAAS_BACKUP_VERIFY_AUTO_ENABLED conforme testes. Retenção: primeiro php sistema/backup_limpeza.php --simular; só depois flags SAAS_BACKUP_RETENTION_ENABLED e SAAS_BACKUP_TEMP_CLEANUP_ENABLED para teste destrutivo em dados fictícios. SAAS_BACKUP_RETENTION_AUTO_ENABLED e SAAS_BACKUP_AUTO_ENABLED permanecem desligadas até aprovação. A interface de configuração ainda força automatico=0; teste B20 exige futura liberação controlada em homologação. Cron e cópia externa não configurados. Não considerar o módulo homologado antes de evidências e aprovação.
