CREATE TABLE IF NOT EXISTS saas_whatsapp_respostas_eventos (
 interacao_id BIGINT UNSIGNED PRIMARY KEY,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (interacao_id) REFERENCES saas_chamado_interacoes(id),
 KEY idx_wa_resposta_data (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
