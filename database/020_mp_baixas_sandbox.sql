CREATE TABLE IF NOT EXISTS saas_mp_baixas_sandbox (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 pagamento_id BIGINT UNSIGNED NOT NULL,
 mensalidade_id BIGINT UNSIGNED NOT NULL,
 valor_bruto DECIMAL(12,2) NOT NULL,
 taxa DECIMAL(12,2) NOT NULL,
 valor_liquido DECIMAL(12,2) NOT NULL,
 recebido_em DATETIME NOT NULL,
 registrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_mp_baixa_pagamento (pagamento_id),
 UNIQUE KEY uq_mp_baixa_mensalidade (mensalidade_id),
 CONSTRAINT fk_mp_baixa_pagamento FOREIGN KEY (pagamento_id) REFERENCES saas_mp_pagamentos(id),
 CONSTRAINT fk_mp_baixa_mensalidade FOREIGN KEY (mensalidade_id) REFERENCES saas_mensalidades(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
