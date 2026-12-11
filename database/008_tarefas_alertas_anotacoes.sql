CREATE TABLE IF NOT EXISTS saas_tarefas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 titulo VARCHAR(200) NOT NULL,
 descricao TEXT NOT NULL,
 criado_por BIGINT UNSIGNED NOT NULL,
 responsavel_id BIGINT UNSIGNED NULL,
 empresa_id BIGINT UNSIGNED NULL,
 prioridade ENUM('baixa','normal','alta','urgente') NOT NULL DEFAULT 'normal',
 status ENUM('pendente','em_andamento','concluida','cancelada') NOT NULL DEFAULT 'pendente',
 prazo DATETIME NULL,
 concluida_em DATETIME NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (criado_por) REFERENCES usuarios(id),
 FOREIGN KEY (responsavel_id) REFERENCES usuarios(id),
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 INDEX (responsavel_id,status,prazo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_alertas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 titulo VARCHAR(200) NOT NULL,
 mensagem TEXT NOT NULL,
 criado_por BIGINT UNSIGNED NOT NULL,
 publico ENUM('interno','todas_empresas','empresa') NOT NULL DEFAULT 'interno',
 empresa_id BIGINT UNSIGNED NULL,
 tipo ENUM('informativo','aviso','urgente') NOT NULL DEFAULT 'informativo',
 ativo BOOLEAN NOT NULL DEFAULT FALSE,
 inicio DATETIME NULL,
 fim DATETIME NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (criado_por) REFERENCES usuarios(id),
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 INDEX (ativo,publico,empresa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_alerta_leituras (
 alerta_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 lido_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (alerta_id,usuario_id),
 FOREIGN KEY (alerta_id) REFERENCES saas_alertas(id) ON DELETE CASCADE,
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_anotacoes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 autor_id BIGINT UNSIGNED NOT NULL,
 empresa_id BIGINT UNSIGNED NULL,
 titulo VARCHAR(200) NOT NULL,
 conteudo TEXT NOT NULL,
 arquivada BOOLEAN NOT NULL DEFAULT FALSE,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (autor_id) REFERENCES usuarios(id),
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 INDEX (empresa_id,arquivada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
