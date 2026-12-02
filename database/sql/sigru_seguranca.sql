-- =====================================================================
-- SIGRU - Usuário restrito da aplicação (4º script)
--
-- A aplicação lê tudo, executa as procedures e grava apenas em cadastros.
-- Ela NÃO tem permissão de escrita em: carteira_digital,
-- movimento_carteira, recarga_historico, refeicao, itens_fila, estoque,
-- movimento_estoque, historico_preco e na tabela de preços. Esses dados
-- só mudam por procedures e triggers (que rodam com o usuário que os criou).
--
-- Senha de desenvolvimento: troque fora do ambiente local (e ajuste o .env).
-- Execute como root.
-- =====================================================================
SET NAMES utf8mb4;

CREATE USER IF NOT EXISTS 'sigru_app'@'%' IDENTIFIED BY 'sigru_app_local';
CREATE USER IF NOT EXISTS 'sigru_app'@'localhost' IDENTIFIED BY 'sigru_app_local';

GRANT SELECT, EXECUTE ON sigru.* TO 'sigru_app'@'%', 'sigru_app'@'localhost';

GRANT INSERT, UPDATE ON sigru.usuario
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE ON sigru.funcionario
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE ON sigru.conta_acesso
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE, DELETE ON sigru.fornecedores
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE ON sigru.produto
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE, DELETE ON sigru.cardapio
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE, DELETE ON sigru.itens_cardapio
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE ON sigru.itens_cardapio_tipo
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE, DELETE ON sigru.receita
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE, DELETE ON sigru.itens_receita_produto
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE, DELETE ON sigru.itens_cardapio_receita
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE, DELETE ON sigru.conta_pagar
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';
GRANT INSERT, UPDATE, DELETE ON sigru.conta_receber
    TO 'sigru_app'@'%', 'sigru_app'@'localhost';

FLUSH PRIVILEGES;
