# API REST v1
Endpoint: GET /api/v1/empresa.php
Use HTTPS e Authorization: Bearer TOKEN. Nunca envie tokens na URL.
Escopo: empresa:ler. Limite: 60 requisições por minuto por token.
O ambiente teste consulta somente id e nome da empresa real vinculada ao token; não é um banco de dados fictício.
Para liberar: execute a migração 014, configure SAAS_API_TEST_ENABLED=1 no PHP web, cadastre integração API REST no ambiente teste e ative-a pelo SaaS. Gere um token de teste.
Teste no Postman: GET com Bearer Token. Esperado: 200 com id e nome da própria empresa; 401 sem token, revogado, expirado ou integração desativada; 403 sem escopo; 405 para POST; 429 acima do limite; 503 se serviço indisponível.
Confirme isolamento com duas empresas. Produção permanece bloqueada. Não registre tokens nos logs.
Para desativar globalmente, remova SAAS_API_TEST_ENABLED. Agende api_limpeza.php diariamente pelo PHP CLI para excluir contadores antigos.
