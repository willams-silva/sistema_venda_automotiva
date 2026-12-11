CREATE TABLE IF NOT EXISTS saas_assinaturas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 empresa_id BIGINT UNSIGNED NOT NULL UNIQUE,
 plano_id BIGINT UNSIGNED NOT NULL,
 inicio DATE NOT NULL,
 vencimento DATE NOT NULL,
 valor DECIMAL(10,2) NOT NULL,
 status ENUM('ativa','suspensa','cancelada') NOT NULL DEFAULT 'ativa',
 FOREIGN KEY (empresa_id) REFERENCES empresas(id),
 FOREIGN KEY (plano_id) REFERENCES saas_planos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS saas_mensalidades (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 assinatura_id BIGINT UNSIGNED NOT NULL,
 vencimento DATE NOT NULL,
 valor DECIMAL(10,2) NOT NULL,
 status ENUM('pendente','paga','cancelada') NOT NULL DEFAULT 'pendente',
 pagamento DATE NULL,
 UNIQUE (assinatura_id,vencimento),
 FOREIGN KEY (assinatura_id) REFERENCES saas_assinaturas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;