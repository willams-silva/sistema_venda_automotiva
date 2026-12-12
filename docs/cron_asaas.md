# Recorrência Asaas — Sandbox

Pré-requisitos: migrações 002–017 aplicáveis executadas, PHP CLI 8.1+, PDO MySQL, cURL, OpenSSL, credenciais Sandbox e chave de criptografia disponíveis no ambiente CLI. Use exclusivamente empresas, assinaturas e mensalidades fictícias: o worker cria registros locais reais de contas a receber, mesmo em Sandbox. Não habilite em empresas reais.

Configure SAAS_ASAAS_TEST_ENABLED=1 e SAAS_ASAAS_RECORRENCIA_ENABLED=1 no ambiente privado do processo CLI; a chave SAAS_INTEGRATION_KEY_V1 deve ser a mesma usada pelo painel. Não coloque segredos no repositório ou em arquivos públicos.

No painel, configure a recorrência por empresa de teste. Execute manualmente antes de agendar:

    /CAMINHO/PHP /CAMINHO/public_html/sistema/asaas_worker.php

Confirme o caminho do PHP e do site no hPanel. Cron sugerido a cada 15 minutos:

    */15 * * * * /CAMINHO/PHP /CAMINHO/public_html/sistema/asaas_worker.php >> /CAMINHO/PRIVADO/asaas_worker.log 2>&1

Se o hPanel usar campos separados para frequência, informe somente o comando no campo comando. Proteja e faça rotação do log. Não exponha credenciais na linha de comando. O worker usa bloqueio MySQL, até 50 ciclos e 10 emissões por execução. Não gera retroativos; cobranças incertas exigem recuperação manual. Desabilitar recorrência impede novas seleções, mas não cancela cobranças já emitidas ou requisições em andamento.

## Homologação
- Com flags desligadas, nenhuma alteração.
- Empresa fictícia ativa com cliente sincronizado e assinatura ativa: gerar ciclo dentro da antecedência, conferir recebível e próximo vencimento.
- Repetir execução: não duplicar mensalidade nem cobrança.
- Testar periodicidades e vencimentos no fim do mês.
- Suspender assinatura e desativar recorrência: impedir novas emissões.
- Simular falha de comunicação: conferir bloqueio de reemissão e recuperação manual.
- Confirmar isolamento entre empresas, logs e ausência de baixa financeira automática.
- Revisar registros de teste antes de qualquer uso comercial. Produção não habilitada.
