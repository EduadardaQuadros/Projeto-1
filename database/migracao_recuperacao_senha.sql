-- Recuperação de senha por e-mail.
USE volei;

CREATE TABLE IF NOT EXISTS recuperacao_senha (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expira_em DATETIME NOT NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_recuperacao_token (token_hash),
  KEY idx_recuperacao_usuario (usuario_id),
  KEY idx_recuperacao_expira (expira_em),
  CONSTRAINT fk_recuperacao_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;
