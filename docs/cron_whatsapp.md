# WhatsApp — processamento de teste

O worker CLI não envia mensagens à Meta. Executar apenas em ambiente de teste com dados fictícios.

Variáveis: SAAS_WHATSAPP_TEST_ENABLED=1, SAAS_WHATSAPP_FINANCEIRO_TEST_ENABLED=1 e SAAS_WHATSAPP_SUPORTE_TEST_ENABLED=1, conforme módulos desejados. Manter desabilitadas até configurar ambiente isolado.

Execução manual: php sistema/whatsapp_worker.php

Cron sugerido após teste manual: */5 * * * * /CAMINHO/PHP /CAMINHO/PROJETO/sistema/whatsapp_worker.php >> /CAMINHO/PRIVADO/whatsapp.log 2>&1

Ajustar caminhos e ambiente no hPanel. Logs fora de public_html, com rotação.

Antes de habilitar transporte externo: exigir vínculo financeiro explícito com usuário autorizado, número de teste da Meta e destinatário em allowlist, revalidar evento financeiro e template no envio, implementar claim transacional e tratamento de resultado incerto sem repetição automática. Não usar dados reais em testes. O worker atual apenas prepara e cancela registros pendentes.
