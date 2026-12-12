# Mercado Pago — Webhooks de teste

Use somente empresa fictícia e credenciais de teste. Não habilite produção.
Configure SAAS_INTEGRATION_KEY_V1, SAAS_MP_TEST_ENABLED=1 e SAAS_MP_WEBHOOK_ENABLED=1 no ambiente PHP web e CLI. Não coloque segredos em arquivos públicos ou no comando cron.
Cadastre access_token e webhook_secret na integração de teste.
No painel do Mercado Pago configure notificações de pagamentos para:
https://detailed-tan-moose-07.hostingersite.com/api/v1/mp_webhook.php?integracao=ID
Substitua ID pelo identificador real. Confirme assinatura x-signature, x-request-id, parâmetro data.id e live_mode=false com uma notificação real de teste. PHP normalmente converte data.id em data_id; confirme no servidor. A janela de assinatura é cinco minutos.
Execute manualmente no terminal:
php /CAMINHO/public_html/sistema/mp_eventos_worker.php
No hPanel configure cron a cada cinco minutos (*/5 * * * *), usando o executável PHP CLI e caminho absoluto reais. Redirecione saída para arquivo privado com rotação. Confirme que o ambiente CLI recebe as variáveis.
Histórico: /sistema/sas/mp_eventos.php
Testes: assinatura válida, inválida, expirada, repetição idêntica, empresa errada, valor divergente, pagamento real rejeitado, falha temporária, reprocessamento, isolamento Asaas/webhook genérico, ausência de baixa financeira real. Checkout sem pagamento único previamente identificado exige revisão manual.
A configuração e execução na hospedagem não foram realizadas por este commit.
