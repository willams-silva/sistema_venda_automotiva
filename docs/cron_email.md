# Cron de notificações

1. Instale as dependências com Composer na raiz do projeto e confirme a versão PHP compatível.
2. Configure SAAS_SMTP_PASSWORD de forma privada tanto para PHP web quanto para PHP CLI. Não inclua a senha no comando do cron ou no Git.
3. Valide conexão e envio de teste no painel SaaS.
4. Com modelos desativados e fila revisada, execute manualmente o worker pelo PHP CLI.
5. No hPanel, crie tarefa personalizada a cada cinco minutos: `*/5 * * * *`.
6. Comando de exemplo (substitua os caminhos pelos caminhos reais da hospedagem):

```sh
/caminho/php /caminho/public_html/sistema/email_worker.php >> /caminho/privado/email_worker.log 2>&1
```

O diretório do log deve existir, ser gravável e ficar fora de public_html. Configure rotação de logs. Confirme que o cron usa o mesmo banco e configuração do ambiente web. O worker usa bloqueio MySQL por banco e processa até dez mensagens por execução. O código de saída 1 indica falha de execução; falhas individuais são registradas na central de notificações. Revise a fila antes de ativar os modelos. Avisos financeiros podem incluir mensalidades pendentes anteriores à ativação; confirmações de pagamento são identificadas no dia do pagamento. Para interromper a automação, desative a tarefa no hPanel. Desativar modelos não cancela mensagens já enfileiradas.
