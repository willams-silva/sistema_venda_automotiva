# Worker de eventos Asaas
Exclusivo Sandbox. Configure SAAS_ASAAS_TEST_ENABLED=1 e SAAS_ASAAS_WEBHOOK_ENABLED=1 no ambiente CLI privado, com a chave de criptografia e credenciais de teste já configuradas. Use empresas fictícias.
Execute manualmente antes de agendar:
    /CAMINHO/PHP /CAMINHO/public_html/sistema/asaas_eventos_worker.php
Cron sugerido:
    */5 * * * * /CAMINHO/PHP /CAMINHO/public_html/sistema/asaas_eventos_worker.php >> /CAMINHO/PRIVADO/asaas_eventos.log 2>&1
Confirme caminhos no hPanel e proteja/rotacione o log. Até 20 eventos por execução; falhas de consulta têm até quatro tentativas, com intervalos de 5, 15 e 60 minutos. Divergências definitivas exigem revisão. Não liquida contas a receber nem mensalidades reais. Homologar eventos repetidos, falhas HTTP, divergências, isolamento, execução simultânea e ausência de baixa real. Ativação e testes na Hostinger pendentes.
