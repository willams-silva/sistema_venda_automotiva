CREATE TABLE IF NOT EXISTS saas_mp_pagamentos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 mensalidade_id BIGINT UNSIGNED NOT NULL,
 referencia CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 chave_idempotencia CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 pagamento_externo VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NULL,
 forma ENUM('PIX','CARTAO','CHECKOUT') NOT NULL,
 valor DECIMAL(12,2) NOT NULL,
 status ENUM('pendente','processando','emitido','aprovado','cancelado','falhou','incerto','estornado') NOT NULL DEFAULT 'pendente',
 status_externo VARCHAR(80) NULL,
 erro VARCHAR(255) NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_mp_referencia (referencia),
 UNIQUE KEY uq_mp_idempotencia (chave_idempotencia),
 UNIQUE KEY uq_mp_mensalidade (integracao_id,mensalidade_id),
 UNIQUE KEY uq_mp_externo (integracao_id,pagamento_externo),
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id),
 FOREIGN KEY (mensalidade_id) REFERENCES saas_mensalidades(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_mp_checkout (
 pagamento_id BIGINT UNSIGNED PRIMARY KEY,
 preferencia_externa VARCHAR(150) CHARACTER SET ascii COLLATE ascii_bin NULL,
 url_teste VARCHAR(2048) NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (pagamento_id) REFERENCES saas_mp_pagamentos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_mp_conciliacoes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 pagamento_id BIGINT UNSIGNED NOT NULL,
 evento_id BIGINT UNSIGNED NULL,
 valor_bruto DECIMAL(12,2) NOT NULL,
 valor_liquido DECIMAL(12,2) NULL,
 taxa DECIMAL(12,2) NULL,
 recebido_em DATETIME NOT NULL,
 status ENUM('pendente','conciliado','divergente','estornado') NOT NULL DEFAULT 'pendente',
 conciliado_em DATETIME NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_mp_conc_pagamento (pagamento_id),
 UNIQUE KEY uq_mp_conc_evento (evento_id),
 FOREIGN KEY (pagamento_id) REFERENCES saas_mp_pagamentos(id),
 FOREIGN KEY (evento_id) REFERENCES saas_webhook_entradas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
