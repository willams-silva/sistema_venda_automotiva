CREATE TABLE IF NOT EXISTS saas_whatsapp_eventos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 mensagem_externa VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 destinatario VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 evento ENUM('sent','delivered','read','failed') NOT NULL,
 ocorrido_em DATETIME NOT NULL,
 recebido_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 processado_em DATETIME NULL,
 UNIQUE KEY uq_wa_evento (integracao_id,mensagem_externa,destinatario,evento,ocorrido_em),
 KEY idx_wa_eventos_pendentes (processado_em,id),
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE saas_whatsapp_envios
 ADD COLUMN enviado_em DATETIME NULL,
 ADD COLUMN entregue_em DATETIME NULL,
 ADD COLUMN lido_em DATETIME NULL,
 ADD COLUMN falhou_em DATETIME NULL;
