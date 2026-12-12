CREATE TABLE IF NOT EXISTS saas_backup_config (
 id TINYINT UNSIGNED PRIMARY KEY,
 automatico BOOLEAN NOT NULL DEFAULT FALSE,
 frequencia ENUM('diaria','semanal') NOT NULL DEFAULT 'diaria',
 horario TIME NOT NULL DEFAULT '03:00:00',
 retencao_dias SMALLINT UNSIGNED NOT NULL DEFAULT 30,
 incluir_arquivos BOOLEAN NOT NULL DEFAULT FALSE,
 atualizado_por BIGINT UNSIGNED NULL,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO saas_backup_config(id) VALUES (1) ON DUPLICATE KEY UPDATE id=id;

CREATE TABLE IF NOT EXISTS saas_backups (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tipo ENUM('banco','arquivos') NOT NULL,
 origem ENUM('manual','automatico') NOT NULL,
 status ENUM('pendente','processando','concluido','falhou','expirado') NOT NULL DEFAULT 'pendente',
 arquivo VARCHAR(190) NULL,
 tamanho BIGINT UNSIGNED NULL,
 sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 solicitado_por BIGINT UNSIGNED NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 iniciado_em DATETIME NULL,
 concluido_em DATETIME NULL,
 erro VARCHAR(255) NULL,
 FOREIGN KEY (solicitado_por) REFERENCES usuarios(id),
 KEY idx_backup_status (status,criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_backup_auditoria (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 backup_id BIGINT UNSIGNED NULL,
 usuario_id BIGINT UNSIGNED NULL,
 acao VARCHAR(80) NOT NULL,
 resultado ENUM('sucesso','falha') NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (backup_id) REFERENCES saas_backups(id),
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
