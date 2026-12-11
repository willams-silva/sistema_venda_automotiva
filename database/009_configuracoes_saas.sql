CREATE TABLE IF NOT EXISTS saas_configuracoes (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 nome_sistema VARCHAR(150) NOT NULL DEFAULT 'Sistema Automotivo',
 razao_social VARCHAR(200) NULL,
 nome_fantasia VARCHAR(150) NULL,
 cnpj VARCHAR(18) NULL,
 endereco VARCHAR(255) NULL,
 telefone VARCHAR(30) NULL,
 whatsapp VARCHAR(30) NULL,
 email_suporte VARCHAR(254) NULL,
 logo_url VARCHAR(2048) NULL,
 cor_primaria CHAR(7) NOT NULL DEFAULT '#795548',
 cor_secundaria CHAR(7) NOT NULL DEFAULT '#4E342E',
 mensagem_login VARCHAR(255) NULL,
 dia_vencimento TINYINT UNSIGNED NOT NULL DEFAULT 10,
 tolerancia_atraso SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 fuso_horario VARCHAR(64) NOT NULL DEFAULT 'America/Recife',
 manutencao BOOLEAN NOT NULL DEFAULT FALSE,
 mensagem_manutencao VARCHAR(255) NULL,
 smtp_host VARCHAR(255) NULL,
 smtp_porta SMALLINT UNSIGNED NOT NULL DEFAULT 587,
 smtp_usuario VARCHAR(254) NULL,
 smtp_seguranca ENUM('starttls','tls') NOT NULL DEFAULT 'starttls',
 smtp_remetente VARCHAR(254) NULL,
 smtp_nome_remetente VARCHAR(150) NULL,
 atualizado_por BIGINT UNSIGNED NULL,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO saas_configuracoes (id) VALUES (1)
ON DUPLICATE KEY UPDATE id=id;
