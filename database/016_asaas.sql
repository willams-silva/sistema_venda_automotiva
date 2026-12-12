CREATE TABLE IF NOT EXISTS saas_asaas_clientes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 cliente_externo VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NULL,
 nome VARCHAR(200) NOT NULL,
 documento VARCHAR(18) NOT NULL,
 email VARCHAR(254) NULL,
 status ENUM('pendente','processando','sincronizado','falhou','incerto') NOT NULL DEFAULT 'pendente',
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_asaas_cliente_integracao (integracao_id),
 UNIQUE KEY uq_asaas_cliente_externo (integracao_id,cliente_externo),
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_asaas_cobrancas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 cliente_id BIGINT UNSIGNED NOT NULL,
 mensalidade_id BIGINT UNSIGNED NOT NULL,
 referencia CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 cobranca_externa VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NULL,
 forma ENUM('PIX','BOLETO') NOT NULL,
 valor DECIMAL(12,2) NOT NULL,
 vencimento DATE NOT NULL,
 status ENUM('pendente','processando','emitida','recebida','cancelada','falhou','incerto') NOT NULL DEFAULT 'pendente',
 status_externo VARCHAR(80) NULL,
 erro VARCHAR(255) NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_asaas_referencia (referencia),
 UNIQUE KEY uq_asaas_mensalidade (cliente_id,mensalidade_id),
 UNIQUE KEY uq_asaas_cobranca_externa (cliente_id,cobranca_externa),
 FOREIGN KEY (cliente_id) REFERENCES saas_asaas_clientes(id),
 FOREIGN KEY (mensalidade_id) REFERENCES saas_mensalidades(id),
 INDEX (status,vencimento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_asaas_conciliacoes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 cobranca_id BIGINT UNSIGNED NOT NULL,
 evento_id BIGINT UNSIGNED NULL,
 valor_recebido DECIMAL(12,2) NOT NULL,
 valor_liquido DECIMAL(12,2) NULL,
 recebido_em DATETIME NOT NULL,
 status ENUM('pendente','conciliado','divergente','estornado') NOT NULL DEFAULT 'pendente',
 conciliado_em DATETIME NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_asaas_conciliacao (cobranca_id),
 UNIQUE KEY uq_asaas_evento (evento_id),
 FOREIGN KEY (cobranca_id) REFERENCES saas_asaas_cobrancas(id),
 FOREIGN KEY (evento_id) REFERENCES saas_webhook_entradas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
