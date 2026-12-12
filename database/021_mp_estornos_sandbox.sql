CREATE TABLE IF NOT EXISTS saas_mp_estornos_sandbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 pagamento_id BIGINT UNSIGNED NOT NULL,
 solicitado_por BIGINT UNSIGNED NOT NULL,
 tipo ENUM('cancelamento','estorno_total','estorno_parcial') NOT NULL,
 valor DECIMAL(12,2) NOT NULL,
 motivo VARCHAR(255) NOT NULL,
 chave_idempotencia CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 operacao_externa VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NULL,
 status ENUM('pendente','processando','confirmado','falhou','incerto') NOT NULL DEFAULT 'pendente',
 erro VARCHAR(255) NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_mp_estorno_chave (chave_idempotencia),
 UNIQUE KEY uq_mp_estorno_externo (pagamento_id,operacao_externa),
 KEY idx_mp_estorno_pagamento (pagamento_id,status),
 CONSTRAINT fk_mp_estorno_pagamento FOREIGN KEY (pagamento_id) REFERENCES saas_mp_pagamentos(id),
 CONSTRAINT fk_mp_estorno_usuario FOREIGN KEY (solicitado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
