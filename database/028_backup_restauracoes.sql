CREATE TABLE IF NOT EXISTS saas_backup_restauracoes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 backup_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 ambiente VARCHAR(150) NOT NULL,
 resultado ENUM('aprovado','reprovado','parcial') NOT NULL,
 observacoes TEXT NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (backup_id) REFERENCES saas_backups(id),
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
 INDEX (backup_id, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
