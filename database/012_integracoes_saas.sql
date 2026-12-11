CREATE TABLE IF NOT EXISTS saas_integracoes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 provedor ENUM('api','asaas','mercado_pago','whatsapp','webhook') NOT NULL,
 ambiente ENUM('teste','producao') NOT NULL DEFAULT 'teste',
 ativo BOOLEAN NOT NULL DEFAULT FALSE,
 atualizado_por BIGINT UNSIGNED NULL,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_integracao (empresa_id,provedor,ambiente),
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_api_tokens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(120) NOT NULL,
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 prefixo VARCHAR(20) NOT NULL,
 escopos TEXT NOT NULL,
 criado_por BIGINT UNSIGNED NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 expira_em DATETIME NOT NULL,
 ultimo_uso DATETIME NULL,
 revogado_em DATETIME NULL,
 revogado_por BIGINT UNSIGNED NULL,
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 FOREIGN KEY (criado_por) REFERENCES usuarios(id),
 FOREIGN KEY (revogado_por) REFERENCES usuarios(id),
 INDEX (empresa_id,revogado_em,expira_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_integracao_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 direcao ENUM('entrada','saida') NOT NULL,
 operacao VARCHAR(120) NOT NULL,
 resultado ENUM('sucesso','falha','ignorado') NOT NULL,
 http_status SMALLINT UNSIGNED NULL,
 referencia VARCHAR(190) NULL,
 duracao_ms INT UNSIGNED NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id),
 INDEX (integracao_id,criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
