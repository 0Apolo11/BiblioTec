-- =====================================================================
-- OPCIONAL — só execute quando você decidir alterar o banco.
-- Este script NÃO foi executado: o projeto entregue não altera o banco.
--
-- Por quê: a coluna cadastro.senha é VARCHAR(10), pequena demais para guardar
-- o hash seguro (bcrypt) de uma senha, que ocupa 60 caracteres. Enquanto ela
-- for VARCHAR(10), o site continua gravando senhas como antes (texto puro).
--
-- Depois de rodar o comando abaixo, NÃO é preciso mexer em mais nada:
--  * novos cadastros passam a gravar a senha criptografada (password_hash);
--  * contas antigas continuam entrando normalmente e, no primeiro login
--    bem-sucedido, têm a senha convertida automaticamente para hash;
--  * o limite de 10 caracteres para novas senhas deixa de existir (máx. 72).
-- =====================================================================

ALTER TABLE `cadastro` MODIFY `senha` VARCHAR(255) NOT NULL;
