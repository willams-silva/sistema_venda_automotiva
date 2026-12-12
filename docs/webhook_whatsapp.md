# Webhook WhatsApp (teste)
Manter desabilitado até homologação. Requer SAAS_WHATSAPP_TEST_ENABLED=1, SAAS_WHATSAPP_WEBHOOK_TEST_ENABLED=1 e SAAS_WHATSAPP_TEST_PHONE_NUMBER_ID correspondente à integração de teste.
Callback HTTPS: /api/v1/whatsapp_webhook.php?integracao=ID
Na Meta, configurar verify_token igual à credencial criptografada da integração e assinar o campo messages. O app_secret valida X-Hub-Signature-256 sobre o corpo original.
Testar GET de verificação, token incorreto, assinatura incorreta, WABA e telefone divergentes, destinatário divergente, evento repetido, delivered, read, failed e evento atrasado. Não usar dados reais.
O endpoint atual aplica transições idempotentes apenas a mensagens com identificador externo já registrado. Eventos antecipados ou desconhecidos são ignorados; persistência de eventos e reconciliação posterior ainda precisam ser implementadas. Não processa mensagens recebidas de clientes.
