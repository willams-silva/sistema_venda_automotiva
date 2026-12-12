CREATE TABLE IF NOT EXISTS saas_asaas_baixas_sandbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 conciliacao_id BIGINT UNSIGNED NOT NULL,
 mensalidade_id BIGINT UNSIGNED NOT NULL,
 valor_bruto DECIMAL(12,2) NOT NULL,
 valor_liquido DECIMAL(12,2) NOT NULL,
 taxa DECIMAL(12,2) NOT NULL,
 recebido_em DATETIME NOT NULL,
 registrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sandbox_conciliacao (conciliacao_id),
 UNIQUE KEY uq_sandbox_mensalidade (mensalidade_id),
 FOREIGN KEY (conciliacao_id) REFERENCES saas_asaas_conciliacoes(id),
 FOREIGN KEY (mensalidade_id) REFERENCES saas_mensalidades(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
