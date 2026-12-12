CREATE TABLE IF NOT EXISTS saas_whatsapp_contatos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 telefone VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 consentimento BOOLEAN NOT NULL DEFAULT FALSE,
 consentimento_em DATETIME NULL,
 origem_consentimento VARCHAR(255) NULL,
 revogado_em DATETIME NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_wa_contato (integracao_id,telefone),
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_whatsapp_modelos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 codigo VARCHAR(80) NOT NULL,
 nome_meta VARCHAR(150) NOT NULL,
 idioma VARCHAR(20) NOT NULL DEFAULT 'pt_BR',
 ativo BOOLEAN NOT NULL DEFAULT FALSE,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_wa_modelo (integracao_id,codigo),
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_whatsapp_envios (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 integracao_id BIGINT UNSIGNED NOT NULL,
 contato_id BIGINT UNSIGNED NOT NULL,
 modelo_id BIGINT UNSIGNED NOT NULL,
 chave_evento VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 parametros TEXT NOT NULL,
 mensagem_externa VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NULL,
 status ENUM('pendente','processando','enviado','entregue','lido','falhou','incerto','cancelado') NOT NULL DEFAULT 'pendente',
 tentativas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 proxima_tentativa DATETIME NULL,
 erro VARCHAR(255) NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_wa_evento (integracao_id,chave_evento),
 UNIQUE KEY uq_wa_externo (integracao_id,mensagem_externa),
 KEY idx_wa_fila (status,proxima_tentativa),
 FOREIGN KEY (integracao_id) REFERENCES saas_integracoes(id),
 FOREIGN KEY (contato_id) REFERENCES saas_whatsapp_contatos(id),
 FOREIGN KEY (modelo_id) REFERENCES saas_whatsapp_modelos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
