CREATE TABLE IF NOT EXISTS saas_webhook_destinos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(120) NOT NULL,
 url VARCHAR(2048) NOT NULL,
 eventos TEXT NOT NULL,
 ativo BOOLEAN NOT NULL DEFAULT FALSE,
 criado_por BIGINT UNSIGNED NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id),
 FOREIGN KEY (criado_por) REFERENCES usuarios(id),
 INDEX (integracao_id,ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_webhook_entradas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 evento_externo VARCHAR(190) COLLATE utf8mb4_bin NOT NULL,
 tipo VARCHAR(120) NOT NULL,
 payload MEDIUMBLOB NOT NULL,
 status ENUM('pendente','processando','processado','falhou','ignorado') NOT NULL DEFAULT 'pendente',
 tentativas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 proxima_tentativa DATETIME NULL,
 iniciado_em DATETIME NULL,
 processado_em DATETIME NULL,
 erro VARCHAR(255) NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_webhook_entrada (integracao_id,evento_externo),
 INDEX (status,proxima_tentativa),
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_webhook_entregas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 destino_id BIGINT UNSIGNED NOT NULL,
 evento_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 tipo VARCHAR(120) NOT NULL,
 payload MEDIUMBLOB NOT NULL,
 status ENUM('pendente','processando','entregue','falhou','cancelado') NOT NULL DEFAULT 'pendente',
 tentativas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 proxima_tentativa DATETIME NULL,
 iniciado_em DATETIME NULL,
 entregue_em DATETIME NULL,
 http_status SMALLINT UNSIGNED NULL,
 erro VARCHAR(255) NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_webhook_entrega (destino_id,evento_id),
 INDEX (status,proxima_tentativa),
 FOREIGN KEY (destino_id) REFERENCES saas_webhook_destinos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
