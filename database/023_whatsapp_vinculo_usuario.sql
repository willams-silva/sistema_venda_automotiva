ALTER TABLE saas_whatsapp_contatos
 ADD COLUMN usuario_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_wa_contato_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
 ADD KEY idx_wa_usuario (integracao_id,usuario_id);
