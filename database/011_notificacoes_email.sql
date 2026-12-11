CREATE TABLE IF NOT EXISTS saas_email_modelos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 codigo VARCHAR(80) NOT NULL UNIQUE,
 assunto VARCHAR(200) NOT NULL,
 corpo TEXT NOT NULL,
 ativo BOOLEAN NOT NULL DEFAULT FALSE,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_email_envios (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NULL,
 destinatario VARCHAR(254) NOT NULL,
 assunto VARCHAR(200) NOT NULL,
 corpo TEXT NOT NULL,
 chave_evento VARCHAR(190) NULL UNIQUE,
 status ENUM('pendente','processando','enviado','falhou','cancelado') NOT NULL DEFAULT 'pendente',
 tentativas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 proxima_tentativa DATETIME NULL,
 erro VARCHAR(255) NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 iniciado_em DATETIME NULL,
 enviado_em DATETIME NULL,
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 INDEX (status,proxima_tentativa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO saas_email_modelos(codigo,assunto,corpo) VALUES
('mensalidade_gerada','Nova mensalidade','Olá, {{empresa}}. Uma mensalidade de {{valor}} foi gerada com vencimento em {{vencimento}}.'),
('mensalidade_vencida','Mensalidade em atraso','Olá, {{empresa}}. Existe uma mensalidade pendente com vencimento em {{vencimento}}.'),
('pagamento_confirmado','Pagamento confirmado','Olá, {{empresa}}. Confirmamos o recebimento de {{valor}}.'),
('chamado_resposta','Atualização de chamado','Olá, {{empresa}}. O chamado {{chamado}} recebeu uma atualização. Acesse o painel para consultar.')
ON DUPLICATE KEY UPDATE codigo=codigo;
