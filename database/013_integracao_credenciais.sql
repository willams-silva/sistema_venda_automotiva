CREATE TABLE IF NOT EXISTS saas_integracao_credenciais (
 integracao_id BIGINT UNSIGNED NOT NULL,
 nome VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 ciphertext BLOB NOT NULL,
 nonce BINARY(12) NOT NULL,
 tag BINARY(16) NOT NULL,
 versao_chave SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 atualizado_por BIGINT UNSIGNED NOT NULL,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (integracao_id,nome),
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id),
 FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
