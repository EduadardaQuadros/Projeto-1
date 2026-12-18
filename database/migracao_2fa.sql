-- Autenticação em 2 fatores por e-mail (opcional, desativada por padrão).
USE volei;

ALTER TABLE usuarios
  ADD COLUMN dois_fatores TINYINT(1) NOT NULL DEFAULT 0 AFTER ativo;
