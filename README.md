# Sistema de venda automotiva

Base inicial PHP/MySQL, independente do Bora Comanda. Modelo multiempresa com empresas e usuários. Não importar dados ou credenciais do delivery.

Configuração: criar banco exclusivo, importar database/schema.sql pelo phpMyAdmin, copiar config/local.example.php para config/local.php no servidor e preencher credenciais. Manter arquivos de configuração fora do acesso HTTP; validar bloqueio Apache antes de usar dados reais. Não enviar local.php ao GitHub.

Próximas etapas: autenticação segura, painel SaaS, isolamento por empresa, cadastro de veículos e pessoas. Não existe usuário ou senha padrão.
