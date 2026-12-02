-- =====================================================================
-- SIGRU - Script de povoamento (dados fictícios para demonstração)
--
-- Ordem de importação (sempre os quatro, nesta ordem):
--   1) sigru_create.sql      (apaga e recria o banco)
--   2) sigru_seed.sql        <-- este arquivo
--   3) sigru_avancado.sql    (índices, views, triggers, procedures)
--   4) sigru_seguranca.sql   (usuário restrito da aplicação)
--
-- Os dados são inseridos ANTES dos triggers. Não reexecute este arquivo
-- sozinho: recomece pelo sigru_create.sql.
--
-- Datas relativas à importação: há cardápios dos 3 dias anteriores até
-- 6 dias à frente.
-- =====================================================================
USE sigru;
SET NAMES utf8mb4;

-- O Workbench liga o "safe update mode", que recusa UPDATE sem WHERE por
-- chave. Desligado só durante este script e restaurado no final.
SET @safe_updates_anterior = @@SQL_SAFE_UPDATES;
SET SQL_SAFE_UPDATES = 0;

-- Desliga checagem de FK para permitir TRUNCATE em qualquer ordem
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE historico_preco;
TRUNCATE TABLE movimento_carteira;
TRUNCATE TABLE conta_acesso;
TRUNCATE TABLE recarga_historico;
TRUNCATE TABLE refeicao;
TRUNCATE TABLE itens_fila;
TRUNCATE TABLE itens_receita_produto;
TRUNCATE TABLE itens_cardapio_receita;
TRUNCATE TABLE conta_receber;
TRUNCATE TABLE receita;
TRUNCATE TABLE movimento_estoque;
TRUNCATE TABLE estoque;
TRUNCATE TABLE carteira_digital;
TRUNCATE TABLE itens_cardapio_tipo_categorias_valores;
TRUNCATE TABLE itens_cardapio;
TRUNCATE TABLE produto;
TRUNCATE TABLE usuario;
TRUNCATE TABLE conta_pagar;
TRUNCATE TABLE fornecedores;
TRUNCATE TABLE funcionario;
TRUNCATE TABLE fila;
TRUNCATE TABLE cardapio;
TRUNCATE TABLE itens_cardapio_tipo;
TRUNCATE TABLE tipo_produto;
TRUNCATE TABLE categoria_usuario;
TRUNCATE TABLE bairro;
TRUNCATE TABLE cidade;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- CIDADE
-- =====================================================================
INSERT INTO cidade (descricao, uf, codigo_ibge) VALUES
('Montes Claros', 'MG', '3143302'),
('Bocaiúva',       'MG', '3107307'),
('Janaúba',        'MG', '3136702'),
('Salinas',        'MG', '3157039'),
('Pirapora',       'MG', '3151008');

-- =====================================================================
-- BAIRRO
-- =====================================================================
INSERT INTO bairro (id_cidade, descricao) VALUES
(1, 'Centro'),
(1, 'Ibituruna'),
(1, 'Major Prates'),
(1, 'Todos os Santos'),
(1, 'Vila Atlântida'),
(1, 'Cândida Câmara'),
(1, 'São José'),
(2, 'Centro'),
(3, 'Centro'),
(4, 'Centro'),
(5, 'Centro');

-- =====================================================================
-- CATEGORIA_USUARIO
-- =====================================================================
-- Professores usam a categoria Servidor
INSERT INTO categoria_usuario (descricao, eh_visitante, paga_visitante_repeticao) VALUES
('Aluno',     0, 1),
('Bolsista',  0, 1),
('Servidor',  0, 1),
('Visitante', 1, 0);

-- =====================================================================
-- TIPO_PRODUTO
-- =====================================================================
INSERT INTO tipo_produto (descricao_tipo) VALUES
('Carnes'),
('Laticínios'),
('Hortifruti'),
('Limpeza'),
('Cereais e Grãos'),
('Temperos e Condimentos'),
('Bebidas'),
('Descartáveis');

-- =====================================================================
-- ITENS_CARDAPIO_TIPO
-- =====================================================================
INSERT INTO itens_cardapio_tipo (descricao, refeicao_principal) VALUES
('Prato Livre',          1),
('Marmitex',             1),
('Marmitex Fit',         1),
('Marmitex Vegetariano', 1),
('Sobremesa',            0);

-- =====================================================================
-- CARDAPIO (3 dias anteriores até 6 dias à frente — datas relativas)
-- UNIQUE (data_servico, turno) garantido pelo DDL
-- =====================================================================
INSERT INTO cardapio (data_servico, turno) VALUES
(CURDATE(),                          'Almoço'),  -- id 1
(CURDATE(),                          'Jantar'),  -- id 2
(DATE_ADD(CURDATE(), INTERVAL 1 DAY),'Almoço'),  -- id 3
(DATE_ADD(CURDATE(), INTERVAL 1 DAY),'Jantar'),  -- id 4
(DATE_ADD(CURDATE(), INTERVAL 2 DAY),'Almoço'),  -- id 5
(DATE_ADD(CURDATE(), INTERVAL 2 DAY),'Jantar'),  -- id 6
(DATE_ADD(CURDATE(), INTERVAL 3 DAY),'Almoço'),  -- id 7
(DATE_ADD(CURDATE(), INTERVAL 3 DAY),'Jantar'),  -- id 8
(DATE_ADD(CURDATE(), INTERVAL 4 DAY),'Almoço'),  -- id 9
(DATE_ADD(CURDATE(), INTERVAL 4 DAY),'Jantar'),  -- id 10
(DATE_ADD(CURDATE(), INTERVAL 5 DAY),'Almoço'),  -- id 11
(DATE_ADD(CURDATE(), INTERVAL 5 DAY),'Jantar'),  -- id 12
(DATE_ADD(CURDATE(), INTERVAL 6 DAY),'Almoço'),  -- id 13
(DATE_ADD(CURDATE(), INTERVAL 6 DAY),'Jantar'),  -- id 14
(DATE_SUB(CURDATE(), INTERVAL 1 DAY),'Almoço'),  -- id 15
(DATE_SUB(CURDATE(), INTERVAL 2 DAY),'Almoço'),  -- id 16
(DATE_SUB(CURDATE(), INTERVAL 3 DAY),'Almoço');  -- id 17

-- =====================================================================
-- FILA
-- =====================================================================
INSERT INTO fila (tipo_fila, prioridade) VALUES
('Preferencial', 1),
('Prato',        0),
('Marmitex',     0);

-- =====================================================================
-- FUNCIONARIO (PK = CPF)
-- =====================================================================
INSERT INTO funcionario (cpf, nome_funcionario, cargo, privilegios, id_bairro, endereco) VALUES
('11122233344', 'Carlos Eduardo Reis',      'Cozinheiro Chefe',   'ESTOQUE,CARDAPIO',    1, 'Rua das Flores, 100'),
('22233344455', 'Fernanda Lima Souza',      'Atendente',          'CAIXA,FILA',          2, 'Av. Brasil, 250'),
('33344455566', 'Roberto Almeida Costa',    'Administrador',      'TOTAL',               3, 'Rua Goiás, 45'),
('44455566677', 'Juliana Pereira Santos',   'Cozinheira',         'ESTOQUE,CARDAPIO',    4, 'Rua Minas Gerais, 12'),
('55566677788', 'Marcos Vinícius Oliveira', 'Atendente',          'CAIXA,FILA',          5, 'Rua Bahia, 88'),
('66677788899', 'Patrícia Gomes Ribeiro',   'Nutricionista',      'CARDAPIO,RELATORIOS', 6, 'Rua Pará, 33'),
('77788899900', 'Eduardo Henrique Lima',    'Auxiliar de Cozinha','ESTOQUE',             7, 'Rua Ceará, 21');

-- =====================================================================
-- FORNECEDORES (PK = CNPJ)
-- =====================================================================
INSERT INTO fornecedores (cnpj, razao_social, telefone, id_bairro, endereco) VALUES
('12345678000190', 'Distribuidora Alimentos MG Ltda', '38999991111', 8,  'Av. Industrial, 500'),
('98765432000110', 'Hortifruti Vale do Verde Ltda',    '38988882222', 9,  'Rua das Hortas, 12'),
('45612378000155', 'Laticínios Serra Azul S/A',        '38977773333', 1,  'Rua dos Laticínios, 78'),
('32165498000122', 'Frigorífico Boi Forte Ltda',       '38966664444', 10, 'Rod. MG-122, Km 5'),
('15975346000188', 'Distribuidora de Limpeza Brilho',  '38955556666', 11, 'Av. Sanitária, 200'),
('75395146000133', 'Padaria e Doceria Pão Quente',     '38944447777', 2,  'Rua do Pão, 33'),
('85274196000177', 'Embalagens Descartáveis MC',       '38933338888', 3,  'Rua Industrial, 150');

-- =====================================================================
-- USUARIO (matricula UNIQUE)
-- =====================================================================
INSERT INTO usuario (matricula, nome_completo, id_categoria, id_bairro, endereco) VALUES
(202310001, 'Luís Otávio de Souza e Silva', 1, 1, 'Rua A, 10'),
(202310002, 'Matheus Gonçalves Dias',       1, 2, 'Rua B, 20'),
(202310003, 'André Lucas Gomes Lima',       2, 3, 'Rua C, 30'),
(20251001,  'Leandro Clementino de Almeida',3, 1, 'Rua D, 40'),
(202410010, 'Ana Beatriz Pereira',          4, 2, 'Rua E, 50'),
(202410011, 'Carlos Eduardo Martins',       1, 3, 'Rua F, 60'),
(202410012, 'Beatriz Souza Carvalho',       2, 4, 'Rua G, 70'),
(202410013, 'Rafael Augusto Silva',         1, 5, 'Rua H, 80'),
(202410014, 'Camila Fernandes Rocha',       1, 6, 'Rua I, 90'),
(202410015, 'Gustavo Henrique Pinto',       2, 7, 'Rua J, 100'),
(20251002,  'Maria das Graças Nunes',       3, 1, 'Rua K, 110'),
(20251003,  'José Antônio Ferreira',        3, 2, 'Rua L, 120'),
(202410016, 'Larissa Mendes Castro',        1, 3, 'Rua M, 130'),
(202410017, 'Pedro Henrique Tavares',       1, 1, 'Rua N, 140'),
(202410018, 'Juliana Costa Ribeiro',        2, 2, 'Rua O, 150'),
(202410019, 'Felipe Augusto Ramos',         1, 4, 'Rua P, 160'),
(202410020, 'Vanessa Lima Souza',           4, 5, 'Rua Q, 170'),
(20251004,  'Antônio Carlos Brandão',       3, 6, 'Rua R, 180');

-- =====================================================================
-- PRODUTO
-- =====================================================================
INSERT INTO produto (nome_produto, unidade_medida, id_tipo_produto) VALUES
('Arroz Agulhinha 5KG',     'KG', 5),
('Feijão Carioca 1KG',      'KG', 5),
('Peito de Frango',         'KG', 1),
('Carne Bovina Patinho',    'KG', 1),
('Linguiça Toscana',        'KG', 1),
('Leite Integral',          'LT', 2),
('Queijo Mussarela',        'KG', 2),
('Manteiga',                'KG', 2),
('Alface Crespa',           'UN', 3),
('Tomate',                  'KG', 3),
('Cebola',                  'KG', 3),
('Cenoura',                 'KG', 3),
('Batata Inglesa',          'KG', 3),
('Detergente Neutro',       'LT', 4),
('Sabão em Pó',             'KG', 4),
('Álcool 70%',              'LT', 4),
('Sal Refinado',            'KG', 6),
('Óleo de Soja',            'LT', 6),
('Alho',                    'KG', 6),
('Suco de Laranja 1L',      'LT', 7),
('Refrigerante Lata',       'UN', 7),
('Copo Descartável 200ml',  'UN', 8),
('Embalagem Marmitex',      'UN', 8),
('Guardanapo',              'UN', 8);

-- =====================================================================
-- ITENS_CARDAPIO
-- =====================================================================
INSERT INTO itens_cardapio (id_cardapio, id_tipo, descricao) VALUES
-- Hoje - Almoço (id_cardapio 1)
(1, 1, 'Arroz, feijão, frango grelhado, salada e farofa'),
(1, 2, 'Marmitex tradicional: arroz, feijão, frango e salada'),
(1, 5, 'Pudim de leite'),
-- Hoje - Jantar (id_cardapio 2)
(2, 1, 'Arroz, feijão, carne moída e legumes refogados'),
(2, 3, 'Marmitex fit: arroz integral, frango grelhado e legumes no vapor'),
-- Amanhã - Almoço (id_cardapio 3)
(3, 1, 'Arroz, feijão tropeiro, linguiça acebolada e couve'),
(3, 2, 'Marmitex tradicional: arroz, feijão, linguiça e salada'),
(3, 4, 'Marmitex vegetariano: arroz, feijão, legumes grelhados e tofu'),
(3, 5, 'Gelatina colorida'),
-- Amanhã - Jantar (id_cardapio 4)
(4, 1, 'Arroz, feijão, carne de panela e purê de batata'),
(4, 3, 'Marmitex fit: arroz integral, peito de frango e salada verde'),
-- Depois de amanhã - Almoço (id_cardapio 5)
(5, 1, 'Arroz, feijão, frango à parmegiana e salada'),
(5, 2, 'Marmitex tradicional: arroz, feijão, frango à parmegiana');

-- Demais dias da semana (cardápios 6 a 14) e dias anteriores (15 a 17)
INSERT INTO itens_cardapio (id_cardapio, id_tipo, descricao) VALUES
(6, 1, 'Arroz, feijão, carne de panela e purê'),
(6, 2, 'Marmitex tradicional: arroz, feijão e carne de panela'),
(6, 3, 'Marmitex fit: arroz integral, carne magra e legumes'),
(7, 1, 'Arroz, feijão, carne de panela e purê'),
(7, 2, 'Marmitex tradicional: arroz, feijão e carne de panela'),
(7, 3, 'Marmitex fit: arroz integral, carne magra e legumes'),
(7, 5, 'Fruta da estação'),
(8, 1, 'Arroz, feijão, frango ensopado e salada'),
(8, 2, 'Marmitex tradicional: arroz, feijão e frango ensopado'),
(8, 4, 'Marmitex vegetariano: arroz, feijão e legumes assados'),
(9, 1, 'Arroz, feijão, frango ensopado e salada'),
(9, 2, 'Marmitex tradicional: arroz, feijão e frango ensopado'),
(9, 4, 'Marmitex vegetariano: arroz, feijão e legumes assados'),
(9, 5, 'Fruta da estação'),
(10, 1, 'Arroz, feijão, carne de panela e purê'),
(10, 2, 'Marmitex tradicional: arroz, feijão e carne de panela'),
(10, 3, 'Marmitex fit: arroz integral, carne magra e legumes'),
(11, 1, 'Arroz, feijão, carne de panela e purê'),
(11, 2, 'Marmitex tradicional: arroz, feijão e carne de panela'),
(11, 3, 'Marmitex fit: arroz integral, carne magra e legumes'),
(11, 5, 'Fruta da estação'),
(12, 1, 'Arroz, feijão, frango ensopado e salada'),
(12, 2, 'Marmitex tradicional: arroz, feijão e frango ensopado'),
(12, 4, 'Marmitex vegetariano: arroz, feijão e legumes assados'),
(13, 1, 'Arroz, feijão, frango ensopado e salada'),
(13, 2, 'Marmitex tradicional: arroz, feijão e frango ensopado'),
(13, 4, 'Marmitex vegetariano: arroz, feijão e legumes assados'),
(13, 5, 'Fruta da estação'),
(14, 1, 'Arroz, feijão, carne de panela e purê'),
(14, 2, 'Marmitex tradicional: arroz, feijão e carne de panela'),
(14, 3, 'Marmitex fit: arroz integral, carne magra e legumes'),
(15, 1, 'Arroz, feijão, frango assado e salada'),
(15, 2, 'Marmitex tradicional: arroz, feijão e frango assado'),
(16, 1, 'Arroz, feijão, frango assado e salada'),
(16, 2, 'Marmitex tradicional: arroz, feijão e frango assado'),
(17, 1, 'Arroz, feijão, frango assado e salada'),
(17, 2, 'Marmitex tradicional: arroz, feijão e frango assado');

-- =====================================================================
-- PREÇOS (tipo de item × categoria) — UNIQUE (id_tipo, id_categoria)
-- =====================================================================
INSERT INTO itens_cardapio_tipo_categorias_valores (id_tipo, id_categoria, valor) VALUES
(1, 1, 8.50),   -- Prato Livre / Aluno
(1, 2, 2.00),   -- Prato Livre / Bolsista
(1, 3, 13.00),  -- Prato Livre / Servidor
(1, 4, 17.00),  -- Prato Livre / Visitante
(2, 1, 12.00),  -- Marmitex / Aluno
(2, 2, 6.00),   -- Marmitex / Bolsista
(2, 3, 16.00),  -- Marmitex / Servidor
(2, 4, 20.00),  -- Marmitex / Visitante
(3, 1, 14.00),  -- Marmitex Fit / Aluno
(3, 3, 18.00),  -- Marmitex Fit / Servidor
(3, 4, 22.00),  -- Marmitex Fit / Visitante
(4, 1, 13.00),  -- Marmitex Vegetariano / Aluno
(4, 3, 17.00),  -- Marmitex Vegetariano / Servidor
(4, 4, 21.00),  -- Marmitex Vegetariano / Visitante
(5, 1, 3.00),   -- Sobremesa / Aluno
(5, 2, 1.00),   -- Sobremesa / Bolsista
(5, 3, 4.00),   -- Sobremesa / Servidor
(5, 4, 5.00);   -- Sobremesa / Visitante

-- =====================================================================
-- CARTEIRA_DIGITAL (1:1 com usuário; saldo DEFAULT 0.00)
-- Saldos já consideram o efeito das refeições/recargas do seed
-- =====================================================================
INSERT INTO carteira_digital (id_usuario, saldo) VALUES
(1, 50.00), (2, 20.00), (3, 35.50), (4, 100.00), (5, 40.00),
(6, 42.00), (7, 28.00), (8, 60.00), (9, 15.50), (10, 33.00),
(11, 80.00), (12, 95.00), (13, 22.00), (14, 18.00), (15, 47.00),
(16, 5.00),  (17, 25.00), (18, 60.00);

-- =====================================================================
-- MOVIMENTO_ESTOQUE (histórico)
-- Em seguida o ESTOQUE é gravado com o saldo LÍQUIDO coerente
-- (entradas − saídas) para manter integridade demonstrável.
-- =====================================================================
INSERT INTO movimento_estoque (tipo_movimento, quantidade_mov, data_movimento, id_produto, cnpj_fornecedor) VALUES
('ENTRADA', 200, DATE_SUB(NOW(), INTERVAL 10 DAY), 1,  '12345678000190'),
('ENTRADA', 150, DATE_SUB(NOW(), INTERVAL 10 DAY), 2,  '12345678000190'),
('ENTRADA', 100, DATE_SUB(NOW(), INTERVAL 9 DAY),  3,  '32165498000122'),
('ENTRADA', 70,  DATE_SUB(NOW(), INTERVAL 9 DAY),  4,  '32165498000122'),
('ENTRADA', 50,  DATE_SUB(NOW(), INTERVAL 9 DAY),  5,  '32165498000122'),
('ENTRADA', 150, DATE_SUB(NOW(), INTERVAL 8 DAY),  6,  '45612378000155'),
('ENTRADA', 40,  DATE_SUB(NOW(), INTERVAL 8 DAY),  7,  '45612378000155'),
('ENTRADA', 20,  DATE_SUB(NOW(), INTERVAL 8 DAY),  8,  '45612378000155'),
('ENTRADA', 70,  DATE_SUB(NOW(), INTERVAL 7 DAY),  9,  '98765432000110'),
('ENTRADA', 100, DATE_SUB(NOW(), INTERVAL 7 DAY),  10, '98765432000110'),
('ENTRADA', 80,  DATE_SUB(NOW(), INTERVAL 7 DAY),  11, '98765432000110'),
('ENTRADA', 60,  DATE_SUB(NOW(), INTERVAL 7 DAY),  12, '98765432000110'),
('ENTRADA', 120, DATE_SUB(NOW(), INTERVAL 7 DAY),  13, '98765432000110'),
('ENTRADA', 50,  DATE_SUB(NOW(), INTERVAL 6 DAY),  14, '15975346000188'),
('ENTRADA', 35,  DATE_SUB(NOW(), INTERVAL 6 DAY),  15, '15975346000188'),
('ENTRADA', 30,  DATE_SUB(NOW(), INTERVAL 6 DAY),  16, '15975346000188'),
('ENTRADA', 60,  DATE_SUB(NOW(), INTERVAL 5 DAY),  17, '12345678000190'),
('ENTRADA', 80,  DATE_SUB(NOW(), INTERVAL 5 DAY),  18, '12345678000190'),
('ENTRADA', 25,  DATE_SUB(NOW(), INTERVAL 5 DAY),  19, '98765432000110'),
('ENTRADA', 50,  DATE_SUB(NOW(), INTERVAL 4 DAY),  20, '75395146000133'),
('ENTRADA', 100, DATE_SUB(NOW(), INTERVAL 4 DAY),  21, '75395146000133'),
('ENTRADA', 300, DATE_SUB(NOW(), INTERVAL 3 DAY),  22, '85274196000177'),
('ENTRADA', 500, DATE_SUB(NOW(), INTERVAL 3 DAY),  23, '85274196000177'),
('ENTRADA', 400, DATE_SUB(NOW(), INTERVAL 3 DAY),  24, '85274196000177'),
('SAIDA',   20,  DATE_SUB(NOW(), INTERVAL 2 DAY),  1,  NULL),
('SAIDA',   15,  DATE_SUB(NOW(), INTERVAL 2 DAY),  2,  NULL),
('SAIDA',   10,  DATE_SUB(NOW(), INTERVAL 1 DAY),  3,  NULL),
('SAIDA',   8,   DATE_SUB(NOW(), INTERVAL 1 DAY),  9,  NULL),
('SAIDA',   5,   NOW(),                            6,  NULL);

-- Saldo líquido = Σ ENTRADA − Σ SAIDA (por produto)
INSERT INTO estoque (quantidade, data_atualizacao, id_produto) VALUES
(180, NOW(), 1),  -- 200 - 20
(135, NOW(), 2),  -- 150 - 15
(90,  NOW(), 3),  -- 100 - 10
(70,  NOW(), 4),
(50,  NOW(), 5),
(145, NOW(), 6),  -- 150 - 5
(40,  NOW(), 7),
(20,  NOW(), 8),
(62,  NOW(), 9),  -- 70 - 8
(100, NOW(), 10),
(80,  NOW(), 11),
(60,  NOW(), 12),
(120, NOW(), 13),
(50,  NOW(), 14),
(35,  NOW(), 15),
(30,  NOW(), 16),
(60,  NOW(), 17),
(80,  NOW(), 18),
(25,  NOW(), 19),
(50,  NOW(), 20),
(100, NOW(), 21),
(300, NOW(), 22),
(500, NOW(), 23),
(400, NOW(), 24);

-- Estoque mínimo por produto (base do alerta "Baixo")
UPDATE produto SET estoque_minimo = CASE
    WHEN id_produto IN (1, 2)               THEN 80
    WHEN id_produto IN (3, 4, 5)            THEN 60
    WHEN id_produto IN (7, 8, 15, 16, 19)   THEN 30
    WHEN id_produto IN (22, 23, 24)         THEN 150
    ELSE 40
END;

-- =====================================================================
-- RECEITA + FICHA TÉCNICA
-- =====================================================================
INSERT INTO receita (nome, rendimento, preparo) VALUES
('Arroz Branco',       50.00, 'Refogar o arroz com alho e cebola, adicionar água e cozinhar até secar.'),
('Feijão Tropeiro',    40.00, 'Cozinhar o feijão, refogar com bacon, linguiça, couve e farinha de mandioca.'),
('Frango Grelhado',    30.00, 'Temperar o peito de frango e grelhar em fogo médio até dourar.'),
('Linguiça Acebolada', 25.00, 'Grelhar a linguiça em rodelas e refogar com cebola até dourar.'),
('Salada de Alface',   50.00, 'Higienizar e cortar a alface, temperar com sal e azeite.'),
('Carne de Panela',    35.00, 'Cozinhar a carne em fogo baixo com temperos até ficar macia.'),
('Purê de Batata',     40.00, 'Cozinhar e amassar as batatas, adicionar leite e manteiga.'),
('Legumes Grelhados',  30.00, 'Grelhar cenoura, abobrinha e pimentão em fatias.');

INSERT INTO itens_receita_produto (qtd_produto, id_receita, id_produto) VALUES
(5.00,  1, 1),   -- Arroz Branco → Arroz
(8.00,  2, 2),   -- Feijão Tropeiro → Feijão
(15.00, 3, 3),   -- Frango Grelhado → Peito de Frango
(10.00, 4, 5),   -- Linguiça Acebolada → Linguiça
(2.00,  4, 11),  -- Linguiça Acebolada → Cebola
(10.00, 5, 9),   -- Salada → Alface
(2.00,  5, 10),  -- Salada → Tomate
(12.00, 6, 4),   -- Carne de Panela → Carne Bovina
(10.00, 7, 13),  -- Purê → Batata
(2.00,  7, 6),   -- Purê → Leite
(5.00,  8, 12),  -- Legumes → Cenoura
(3.00,  8, 10);  -- Legumes → Tomate

INSERT INTO itens_cardapio_receita (qtd_necessaria, id_itens_cardapio, id_receita) VALUES
(1.00, 1, 1),   -- Hoje Almoço Prato Livre → Arroz
(1.00, 1, 3),   -- Hoje Almoço Prato Livre → Frango Grelhado
(1.00, 1, 5),   -- Hoje Almoço Prato Livre → Salada
(1.00, 2, 1),   -- Hoje Almoço Marmitex → Arroz
(1.00, 2, 3),   -- Hoje Almoço Marmitex → Frango Grelhado
(1.00, 6, 1),   -- Amanhã Almoço Prato Livre → Arroz
(1.00, 6, 2),   -- Amanhã Almoço Prato Livre → Feijão Tropeiro
(1.00, 6, 4),   -- Amanhã Almoço Prato Livre → Linguiça Acebolada
(1.00, 7, 1),   -- Amanhã Almoço Marmitex → Arroz
(1.00, 7, 4);   -- Amanhã Almoço Marmitex → Linguiça Acebolada

-- =====================================================================
-- ITENS_FILA (situacao DEFAULT = 'em espera')
-- =====================================================================
-- Os horários de hoje nunca ficam no futuro, mesmo rodando o script de manhã
INSERT INTO itens_fila (id_usuario, id_fila, horario_inscricao, situacao) VALUES
(1, 2, LEAST(TIMESTAMP(CURDATE(), '11:25:00'), GREATEST(TIMESTAMP(CURDATE()), NOW() - INTERVAL 60 MINUTE)), 'finalizado'),
(3, 1, LEAST(TIMESTAMP(CURDATE(), '11:40:00'), GREATEST(TIMESTAMP(CURDATE()), NOW() - INTERVAL 50 MINUTE)), 'finalizado'),
(4, 1, LEAST(TIMESTAMP(CURDATE(), '11:45:00'), GREATEST(TIMESTAMP(CURDATE()), NOW() - INTERVAL 45 MINUTE)), 'finalizado'),
(2, 2, NOW(), 'em espera'),
(5, 3, NOW(), 'em espera'),
(6, 2, NOW(), 'em espera'),
(7, 1, NOW(), 'em espera');

-- =====================================================================
-- REFEICAO (hoje + 3 dias anteriores)
-- Observação: saldos de carteira acima já refletem estes débitos.
-- Cada refeição usa um item do cardápio da própria data.
-- =====================================================================
INSERT INTO refeicao (id_usuario, id_itens_cardapio, id_categoria_valores, id_categoria,
                      valor, horario_entrada, horario_saida, id_itens_fila)
SELECT x.id_usuario, ic.id_itens_cardapio, pr.id_categoria_valores, u.id_categoria,
       pr.valor,
       IF(x.dias = 0,
          LEAST(TIMESTAMP(ca.data_servico, x.entrada),
                GREATEST(TIMESTAMP(CURDATE()), NOW() - INTERVAL (55 - 5 * x.id_itens_fila) MINUTE)),
          TIMESTAMP(ca.data_servico, x.entrada)),
       IF(x.dias = 0,
          LEAST(TIMESTAMP(ca.data_servico, x.saida), NOW()),
          TIMESTAMP(ca.data_servico, x.saida)),
       x.id_itens_fila
FROM (
    SELECT 1 AS id_usuario, 0 AS dias, 1 AS id_tipo, '11:30:00' AS entrada, '12:05:00' AS saida, 1 AS id_itens_fila
    UNION ALL SELECT  3, 0, 1, '11:45:00', '12:10:00', 2
    UNION ALL SELECT  4, 0, 2, '11:50:00', NULL,       3
    UNION ALL SELECT  6, 1, 1, '11:40:00', '12:10:00', NULL
    UNION ALL SELECT  7, 1, 1, '11:55:00', '12:20:00', NULL
    UNION ALL SELECT  2, 1, 2, '12:05:00', '12:30:00', NULL
    UNION ALL SELECT  8, 2, 1, '11:35:00', '12:05:00', NULL
    UNION ALL SELECT  9, 2, 1, '11:45:00', '12:13:00', NULL
    UNION ALL SELECT 10, 2, 1, '12:00:00', '12:35:00', NULL
    UNION ALL SELECT 11, 3, 1, '11:30:00', '12:00:00', NULL
    UNION ALL SELECT 12, 3, 1, '11:42:00', '12:14:00', NULL
    UNION ALL SELECT 13, 3, 1, '12:10:00', '12:37:00', NULL
    UNION ALL SELECT  2, 3, 1, '12:15:00', '12:40:00', NULL
) x
JOIN usuario u ON u.id_usuario = x.id_usuario
JOIN cardapio ca ON ca.data_servico = DATE_SUB(CURDATE(), INTERVAL x.dias DAY)
                AND ca.turno = 'Almoço'
JOIN itens_cardapio ic ON ic.id_cardapio = ca.id_cardapio AND ic.id_tipo = x.id_tipo
JOIN itens_cardapio_tipo_categorias_valores pr
       ON pr.id_tipo = x.id_tipo AND pr.id_categoria = u.id_categoria
ORDER BY ca.data_servico, x.entrada;

-- =====================================================================
-- RECARGA_HISTORICO
-- =====================================================================
INSERT INTO recarga_historico (id_carteira, valor, data) VALUES
(1,  30.00, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1,  20.00, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 100.00, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(6,  42.00, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(7,  28.00, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(8,  60.00, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(11, 80.00, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(12, 95.00, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2,  20.00, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(15, 47.00, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- =====================================================================
-- CONTA_PAGAR (status DEFAULT = 'PENDENTE')
-- =====================================================================
INSERT INTO conta_pagar (valor, data_vencimento, status, origem, cnpj_fornecedor) VALUES
(1500.00, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  'PENDENTE', 'FORNECEDOR', '12345678000190'),
(450.00,  DATE_ADD(CURDATE(), INTERVAL 8 DAY),  'PENDENTE', 'FORNECEDOR', '98765432000110'),
(890.00,  DATE_ADD(CURDATE(), INTERVAL 3 DAY),  'PENDENTE', 'FORNECEDOR', '32165498000122'),
(320.00,  DATE_SUB(CURDATE(), INTERVAL 2 DAY),  'PAGO',     'CEMIG',      NULL),
(180.00,  DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'PAGO',     'COPASA',     NULL),
(610.00,  DATE_ADD(CURDATE(), INTERVAL 1 DAY),  'PENDENTE', 'FORNECEDOR', '45612378000155'),
(250.00,  DATE_SUB(CURDATE(), INTERVAL 5 DAY),  'PAGO',     'FORNECEDOR', '15975346000188'),
(95.00,   DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'PENDENTE', 'MANUTENCAO', NULL);

UPDATE conta_pagar SET data_pagamento = data_vencimento WHERE status = 'PAGO';
-- Uma conta vencida, para o painel do administrador
INSERT INTO conta_pagar (valor, data_vencimento, status, origem, cnpj_fornecedor) VALUES
(210.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'PENDENTE', 'MANUTENCAO', NULL);

-- =====================================================================
-- CONTA_RECEBER
-- =====================================================================
INSERT INTO conta_receber (valor, data_prevista, origem) VALUES
(15000.00, DATE_ADD(CURDATE(), INTERVAL 9 DAY),  'Subsídio Universidade'),
(850.00,   CURDATE(),                            'Recargas Consolidadas'),
(620.00,   DATE_ADD(CURDATE(), INTERVAL 1 DAY),  'Recargas Consolidadas'),
(12000.00, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Subsídio Universidade');

-- =====================================================================
-- EXTRATO DAS CARTEIRAS
-- Reconstrói o extrato a partir das recargas e refeições acima, de modo
-- que o último saldo do extrato seja igual ao saldo da carteira.
-- =====================================================================
INSERT INTO movimento_carteira
    (id_carteira, tipo, valor, saldo_anterior, saldo_posterior, id_refeicao, motivo, data)
WITH ev AS (
    SELECT rh.id_carteira, 'RECARGA' AS tipo, rh.valor AS valor, NULL AS id_refeicao, rh.data AS data
    FROM recarga_historico rh
    UNION ALL
    SELECT cd.id_carteira, 'REFEICAO', -r.valor, r.id_refeicao, r.horario_entrada
    FROM refeicao r
    JOIN carteira_digital cd ON cd.id_usuario = r.id_usuario
),
inicial AS (
    -- saldo de partida = saldo atual - soma de tudo que aconteceu depois
    SELECT cd.id_carteira, 'SALDO_INICIAL' AS tipo,
           cd.saldo - COALESCE(SUM(ev.valor), 0) AS valor,
           NULL AS id_refeicao,
           DATE_SUB(NOW(), INTERVAL 30 DAY) AS data
    FROM carteira_digital cd
    LEFT JOIN ev ON ev.id_carteira = cd.id_carteira
    GROUP BY cd.id_carteira, cd.saldo
),
tudo AS (
    SELECT * FROM inicial
    UNION ALL
    SELECT * FROM ev
),
acumulado AS (
    SELECT tudo.*,
           SUM(valor) OVER (PARTITION BY id_carteira ORDER BY data, id_refeicao
                            ROWS UNBOUNDED PRECEDING) AS saldo
    FROM tudo
)
SELECT id_carteira, tipo, valor, saldo - valor, saldo, id_refeicao,
       IF(tipo = 'SALDO_INICIAL', 'Carga inicial dos dados de demonstração', NULL),
       data
FROM acumulado
ORDER BY data, id_carteira;

-- =====================================================================
-- CONTAS DE ACESSO (demonstração)
-- Senha de todas: Sigru@2026   (gravada apenas como hash bcrypt)
-- A conta da visitante (202410010) exige troca no primeiro acesso.
-- =====================================================================
SET @hash = '$2y$12$Bn5PNM1nepfjxt8mv2DiD.Fy76N59.SuV8TDYcd0bEac1lF0gYjXW';

INSERT INTO conta_acesso (login, senha_hash, perfil, id_usuario, cpf, trocar_senha) VALUES
('33344455566', @hash, 'ADMIN',         NULL, '33344455566', 0),
('22233344455', @hash, 'ATENDENTE',     NULL, '22233344455', 0),
('11122233344', @hash, 'COZINHA',       NULL, '11122233344', 0),
('77788899900', @hash, 'COZINHA',       NULL, '77788899900', 0),
('66677788899', @hash, 'NUTRICIONISTA', NULL, '66677788899', 0),
('202310001',   @hash, 'FREQUENTADOR',  1,    NULL, 0),
('202310002',   @hash, 'FREQUENTADOR',  2,    NULL, 0),
('202310003',   @hash, 'FREQUENTADOR',  3,    NULL, 0),
('20251001',    @hash, 'FREQUENTADOR',  4,    NULL, 0),
('202410010',   @hash, 'FREQUENTADOR',  5,    NULL, 1);

-- =====================================================================
-- CHECAGEM RÁPIDA (útil no Workbench / mysql client)
-- =====================================================================
SELECT 'cidade' AS tabela, COUNT(*) AS qtd FROM cidade
UNION ALL SELECT 'usuario', COUNT(*) FROM usuario
UNION ALL SELECT 'produto', COUNT(*) FROM produto
UNION ALL SELECT 'estoque', COUNT(*) FROM estoque
UNION ALL SELECT 'movimento_estoque', COUNT(*) FROM movimento_estoque
UNION ALL SELECT 'cardapio', COUNT(*) FROM cardapio
UNION ALL SELECT 'refeicao', COUNT(*) FROM refeicao
UNION ALL SELECT 'carteira_digital', COUNT(*) FROM carteira_digital
UNION ALL SELECT 'conta_pagar', COUNT(*) FROM conta_pagar
UNION ALL SELECT 'conta_receber', COUNT(*) FROM conta_receber;

-- Conferência de integridade: estoque = líquido dos movimentos
SELECT
    e.id_produto,
    e.quantidade AS estoque_atual,
    COALESCE(SUM(CASE WHEN m.tipo_movimento = 'ENTRADA' THEN m.quantidade_mov ELSE 0 END), 0)
  - COALESCE(SUM(CASE WHEN m.tipo_movimento = 'SAIDA'   THEN m.quantidade_mov ELSE 0 END), 0) AS liquido_movimentos
FROM estoque e
LEFT JOIN movimento_estoque m ON m.id_produto = e.id_produto
GROUP BY e.id_produto, e.quantidade
HAVING estoque_atual <> liquido_movimentos;

SET SQL_SAFE_UPDATES = @safe_updates_anterior;

-- =====================================================================
-- FIM DO SEED
-- Em seguida execute sigru_avancado.sql e sigru_seguranca.sql
-- =====================================================================
