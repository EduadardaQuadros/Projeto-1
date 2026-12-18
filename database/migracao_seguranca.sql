-- Sessão invalidável após troca de senha + referência opaca de pagamento.
USE volei;

ALTER TABLE usuarios
  ADD COLUMN sessao_versao INT UNSIGNED NOT NULL DEFAULT 1 AFTER dois_fatores;

ALTER TABLE pagamentos
  ADD COLUMN referencia VARCHAR(40) NULL AFTER asaas_id,
  ADD UNIQUE KEY uq_pagamentos_referencia (referencia);
