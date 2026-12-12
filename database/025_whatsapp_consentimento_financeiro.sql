ALTER TABLE saas_whatsapp_contatos
 ADD COLUMN financeiro_autorizado BOOLEAN NOT NULL DEFAULT FALSE,
 ADD COLUMN financeiro_autorizado_em DATETIME NULL,
 ADD COLUMN financeiro_origem VARCHAR(255) NULL;
