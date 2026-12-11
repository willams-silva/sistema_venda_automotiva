CREATE TABLE IF NOT EXISTS saas_chamado_categorias (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nome VARCHAR(100) NOT NULL UNIQUE,
 ativo BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_chamados (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL,
 categoria_id BIGINT UNSIGNED NOT NULL,
 solicitante_id BIGINT UNSIGNED NOT NULL,
 responsavel_id BIGINT UNSIGNED NULL,
 assunto VARCHAR(200) NOT NULL,
 descricao TEXT NOT NULL,
 prioridade ENUM('baixa','normal','alta','urgente') NOT NULL DEFAULT 'normal',
 status ENUM('aberto','em_atendimento','aguardando_cliente','resolvido','fechado') NOT NULL DEFAULT 'aberto',
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 fechado_em DATETIME NULL,
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 FOREIGN KEY (categoria_id) REFERENCES saas_chamado_categorias(id),
 FOREIGN KEY (solicitante_id) REFERENCES usuarios(id),
 FOREIGN KEY (responsavel_id) REFERENCES usuarios(id),
 INDEX (empresa_id,status), INDEX (status,prioridade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saas_chamado_interacoes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 chamado_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 mensagem TEXT NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (chamado_id) REFERENCES saas_chamados(id),
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
 INDEX (chamado_id,criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO saas_chamado_categorias(nome) VALUES ('Dúvida'),('Erro no sistema'),('Financeiro'),('Solicitação de melhoria'),('Configuração') ON DUPLICATE KEY UPDATE nome=VALUES(nome);
