ALTER TABLE saas_api_tokens ADD COLUMN ambiente ENUM('teste','producao') NOT NULL DEFAULT 'teste';
CREATE TABLE IF NOT EXISTS saas_api_limites (
 token_id BIGINT UNSIGNED NOT NULL,
 janela BIGINT UNSIGNED NOT NULL,
 total INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(token_id,janela),
 INDEX(janela),
 FOREIGN KEY(token_id) REFERENCES saas_api_tokens(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
