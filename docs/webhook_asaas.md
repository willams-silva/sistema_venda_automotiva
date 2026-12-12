# Webhook Asaas — Sandbox
Endpoint: https://SEU-DOMINIO/api/v1/asaas_webhook.php?integracao=ID
Use uma integração Asaas Sandbox de empresa fictícia. Configure no Asaas o mesmo token de webhook salvo nas credenciais criptografadas da integração (mínimo 32 caracteres). O token chega no cabeçalho asaas-access-token. Não use credenciais de produção.
Habilite SAAS_ASAAS_TEST_ENABLED=1 e SAAS_ASAAS_WEBHOOK_ENABLED=1 no ambiente PHP web. O recebimento é permitido mesmo antes da ativação geral do provedor, exclusivamente no Sandbox.
Selecione eventos PAYMENT_CREATED, PAYMENT_UPDATED, PAYMENT_CONFIRMED, PAYMENT_RECEIVED, PAYMENT_OVERDUE, PAYMENT_DELETED, PAYMENT_RESTORED, PAYMENT_REFUNDED, PAYMENT_PARTIALLY_REFUNDED e eventos de contestação disponíveis.
O endpoint armazena somente ID do evento, tipo e ID do pagamento. Não baixa mensalidades. Eventos repetidos são reconhecidos pelo ID por integração. A próxima etapa deve consultar a API autenticada e conferir a cobrança local antes de qualquer efeito financeiro.
Homologar: token incorreto (401), flags desligadas (503), evento válido (200 e registro pendente), repetição (200 sem novo registro), isolamento por integração, payload inválido e ausência de alterações financeiras. Não habilitar em produção.
