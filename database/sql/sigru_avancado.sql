-- =====================================================================
-- SIGRU - Recursos avançados (Banco de Dados II)
-- Índices | Função | Views | Triggers | Stored Procedures
--
-- Ordem de importação:
--   1) sigru_create.sql
--   2) sigru_seed.sql
--   3) sigru_avancado.sql   <-- este arquivo
--   4) sigru_seguranca.sql
--
-- Princípio: as regras de negócio ficam no banco. A aplicação não informa
-- preço, não altera saldo nem estoque diretamente.
-- Pode ser reexecutado sem recriar o banco.
-- =====================================================================
USE sigru;
SET NAMES utf8mb4;

-- =====================================================================
-- 1) ÍNDICES DE DESEMPENHO
-- =====================================================================
DROP PROCEDURE IF EXISTS sp_aux_indice;
DELIMITER $$
CREATE PROCEDURE sp_aux_indice(IN p_tabela VARCHAR(64), IN p_indice VARCHAR(64), IN p_colunas VARCHAR(200))
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.statistics
         WHERE table_schema = DATABASE() AND table_name = p_tabela AND index_name = p_indice
    ) THEN
        SET @sql_indice = CONCAT('CREATE INDEX ', p_indice, ' ON ', p_tabela, ' (', p_colunas, ')');
        PREPARE stmt FROM @sql_indice;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

CALL sp_aux_indice('refeicao',           'idx_refeicao_horario',        'horario_entrada');
CALL sp_aux_indice('itens_fila',         'idx_itens_fila_situacao',     'situacao, horario_inscricao');
CALL sp_aux_indice('movimento_estoque',  'idx_movimento_data',          'data_movimento');
CALL sp_aux_indice('conta_pagar',        'idx_conta_pagar_status_venc', 'status, data_vencimento');
CALL sp_aux_indice('recarga_historico',  'idx_recarga_data',            'data');
CALL sp_aux_indice('movimento_carteira', 'idx_extrato_carteira_data',   'id_carteira, data');
DROP PROCEDURE sp_aux_indice;

-- =====================================================================
-- 2) FUNÇÃO
-- =====================================================================
DROP FUNCTION IF EXISTS fn_paga_visitante;
DELIMITER $$
-- 1 = a próxima refeição principal deste usuário, nesta data e turno,
-- será cobrada pelo preço de visitante. Usada pelo trigger e pelo painel.
CREATE FUNCTION fn_paga_visitante(p_id_usuario INT UNSIGNED, p_data DATE, p_turno VARCHAR(20))
RETURNS TINYINT
READS SQL DATA
BEGIN
    RETURN EXISTS (
        SELECT 1
          FROM refeicao r
          JOIN itens_cardapio ic       ON ic.id_itens_cardapio = r.id_itens_cardapio
          JOIN itens_cardapio_tipo t   ON t.id_tipo = ic.id_tipo
          JOIN cardapio ca             ON ca.id_cardapio = ic.id_cardapio
          JOIN usuario u               ON u.id_usuario = r.id_usuario
          JOIN categoria_usuario cat   ON cat.id_categoria = u.id_categoria
         WHERE r.id_usuario = p_id_usuario
           AND r.estornada_em IS NULL
           AND t.refeicao_principal = 1
           AND ca.data_servico = p_data
           AND ca.turno = p_turno
           AND cat.paga_visitante_repeticao = 1
    );
END$$
DELIMITER ;

-- =====================================================================
-- 3) VIEWS
-- =====================================================================
CREATE OR REPLACE VIEW vw_dashboard_dia AS
SELECT
    (SELECT COUNT(*) FROM usuario WHERE ativo = 1) AS total_usuarios,
    (SELECT COUNT(*) FROM refeicao
      WHERE DATE(horario_entrada) = CURDATE() AND estornada_em IS NULL) AS refeicoes_hoje,
    (SELECT COUNT(*) FROM itens_fila
      WHERE situacao = 'em espera' AND DATE(horario_inscricao) = CURDATE()) AS fila_espera,
    (SELECT COALESCE(SUM(valor), 0) FROM refeicao
      WHERE DATE(horario_entrada) = CURDATE() AND estornada_em IS NULL) AS caixa_hoje,
    (SELECT COALESCE(SUM(valor), 0) FROM recarga_historico
      WHERE DATE(data) = CURDATE()) AS recargas_hoje;

-- Estoque com status calculado pelo mínimo de cada produto
CREATE OR REPLACE VIEW vw_estoque_status AS
SELECT
    p.id_produto,
    p.nome_produto,
    p.unidade_medida,
    tp.descricao_tipo,
    COALESCE(e.quantidade, 0) AS quantidade,
    p.estoque_minimo,
    e.data_atualizacao,
    CASE
        WHEN COALESCE(e.quantidade, 0) = 0 THEN 'Zerado'
        WHEN COALESCE(e.quantidade, 0) < p.estoque_minimo THEN 'Baixo'
        ELSE 'OK'
    END AS status_estoque
FROM produto p
JOIN tipo_produto tp ON tp.id_tipo = p.id_tipo_produto
LEFT JOIN estoque e ON e.id_produto = p.id_produto;

-- Todas as refeições de cada usuário (inclusive estornadas)
CREATE OR REPLACE VIEW vw_refeicoes_usuario AS
SELECT
    r.id_refeicao,
    r.id_usuario,
    u.nome_completo,
    u.matricula,
    ca.data_servico,
    ca.turno,
    t.descricao AS tipo_item,
    ic.descricao AS detalhe,
    r.valor,
    r.motivo_preco,
    r.horario_entrada,
    r.horario_saida,
    r.estornada_em,
    r.motivo_estorno
FROM refeicao r
JOIN usuario u             ON u.id_usuario = r.id_usuario
JOIN itens_cardapio ic     ON ic.id_itens_cardapio = r.id_itens_cardapio
JOIN itens_cardapio_tipo t ON t.id_tipo = ic.id_tipo
JOIN cardapio ca           ON ca.id_cardapio = ic.id_cardapio;

CREATE OR REPLACE VIEW vw_ultimas_refeicoes AS
SELECT * FROM vw_refeicoes_usuario WHERE estornada_em IS NULL;

CREATE OR REPLACE VIEW vw_cardapio_hoje AS
SELECT
    ca.id_cardapio,
    ca.turno,
    ict.descricao AS tipo_item,
    ic.descricao AS detalhe,
    ic.id_itens_cardapio
FROM cardapio ca
JOIN itens_cardapio ic ON ic.id_cardapio = ca.id_cardapio
JOIN itens_cardapio_tipo ict ON ict.id_tipo = ic.id_tipo
WHERE ca.data_servico = CURDATE();

-- Cardápio de hoje até 6 dias à frente, com o preço de cada categoria
CREATE OR REPLACE VIEW vw_cardapio_semana AS
SELECT
    ca.id_cardapio,
    ca.data_servico,
    ca.turno,
    ic.id_itens_cardapio,
    t.id_tipo,
    t.descricao AS tipo_item,
    t.refeicao_principal,
    ic.descricao AS detalhe,
    c.id_categoria,
    c.descricao AS categoria,
    p.valor
FROM cardapio ca
JOIN itens_cardapio ic     ON ic.id_cardapio = ca.id_cardapio
JOIN itens_cardapio_tipo t ON t.id_tipo = ic.id_tipo
CROSS JOIN categoria_usuario c
LEFT JOIN itens_cardapio_tipo_categorias_valores p
       ON p.id_tipo = t.id_tipo AND p.id_categoria = c.id_categoria
WHERE ca.data_servico BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 DAY);

-- Fila somente do dia; a posição considera a prioridade da fila
CREATE OR REPLACE VIEW vw_fila_atual AS
SELECT
    i.id_itens_fila,
    i.id_usuario,
    u.nome_completo,
    u.matricula,
    cat.descricao AS categoria,
    f.tipo_fila,
    f.prioridade,
    i.horario_inscricao,
    i.situacao,
    CASE WHEN i.situacao = 'em espera' THEN
        ROW_NUMBER() OVER (PARTITION BY i.situacao
                           ORDER BY f.prioridade DESC, i.horario_inscricao, i.id_itens_fila)
    END AS posicao
FROM itens_fila i
JOIN usuario u ON u.id_usuario = i.id_usuario
JOIN categoria_usuario cat ON cat.id_categoria = u.id_categoria
JOIN fila f ON f.id_fila = i.id_fila
WHERE DATE(i.horario_inscricao) = CURDATE()
  AND i.situacao <> 'cancelado';

-- Usa a categoria gravada na refeição (não muda se o usuário mudar depois)
CREATE OR REPLACE VIEW vw_refeicoes_por_categoria AS
SELECT
    c.descricao AS categoria,
    DATE(r.horario_entrada) AS data_refeicao,
    COUNT(*) AS qtd,
    SUM(r.valor) AS total
FROM refeicao r
JOIN categoria_usuario c ON c.id_categoria = r.id_categoria
WHERE r.estornada_em IS NULL
GROUP BY c.descricao, DATE(r.horario_entrada);

CREATE OR REPLACE VIEW vw_consumo_por_prato AS
SELECT
    ca.data_servico,
    ca.turno,
    t.descricao AS tipo_item,
    ic.descricao AS detalhe,
    COUNT(r.id_refeicao) AS qtd,
    SUM(r.valor) AS total,
    SUM(r.motivo_preco = 'REPETICAO') AS repeticoes
FROM refeicao r
JOIN itens_cardapio ic     ON ic.id_itens_cardapio = r.id_itens_cardapio
JOIN itens_cardapio_tipo t ON t.id_tipo = ic.id_tipo
JOIN cardapio ca           ON ca.id_cardapio = ic.id_cardapio
WHERE r.estornada_em IS NULL
GROUP BY ca.data_servico, ca.turno, ic.id_itens_cardapio, t.descricao, ic.descricao;

CREATE OR REPLACE VIEW vw_contas_pagar_pendentes AS
SELECT
    cp.id_conta_pagar,
    cp.valor,
    cp.data_vencimento,
    cp.status,
    cp.origem,
    f.razao_social
FROM conta_pagar cp
LEFT JOIN fornecedores f ON f.cnpj = cp.cnpj_fornecedor
WHERE cp.status = 'PENDENTE';

CREATE OR REPLACE VIEW vw_contas_vencidas AS
SELECT v.*, DATEDIFF(CURDATE(), v.data_vencimento) AS dias_atraso
FROM vw_contas_pagar_pendentes v
WHERE v.data_vencimento < CURDATE();

-- Fluxo de caixa por dia: recargas recebidas, contas pagas e previsões
CREATE OR REPLACE VIEW vw_fluxo_caixa AS
SELECT
    dia,
    SUM(recargas)   AS recargas,
    SUM(pagamentos) AS pagamentos,
    SUM(a_pagar)    AS a_pagar,
    SUM(a_receber)  AS a_receber
FROM (
    SELECT DATE(data) AS dia, valor AS recargas, 0 AS pagamentos, 0 AS a_pagar, 0 AS a_receber
      FROM recarga_historico
    UNION ALL
    SELECT data_pagamento, 0, valor, 0, 0 FROM conta_pagar WHERE status = 'PAGO'
    UNION ALL
    SELECT data_vencimento, 0, 0, valor, 0 FROM conta_pagar WHERE status = 'PENDENTE'
    UNION ALL
    SELECT data_prevista, 0, 0, 0, valor FROM conta_receber
) x
GROUP BY dia;

CREATE OR REPLACE VIEW vw_carteiras_saldo AS
SELECT
    cd.id_carteira,
    cd.id_usuario,
    u.matricula,
    u.nome_completo,
    u.ativo,
    c.descricao AS categoria,
    cd.saldo
FROM carteira_digital cd
JOIN usuario u ON u.id_usuario = cd.id_usuario
JOIN categoria_usuario c ON c.id_categoria = u.id_categoria;

-- Extrato por usuário (a aplicação filtra pelo usuário da sessão)
CREATE OR REPLACE VIEW vw_extrato_usuario AS
SELECT
    m.id_movimento_carteira,
    cd.id_usuario,
    m.data,
    m.tipo,
    m.valor,
    m.saldo_anterior,
    m.saldo_posterior,
    m.motivo,
    m.id_refeicao,
    f.nome_funcionario AS responsavel
FROM movimento_carteira m
JOIN carteira_digital cd ON cd.id_carteira = m.id_carteira
LEFT JOIN conta_acesso a ON a.id_conta = m.id_conta
LEFT JOIN funcionario f ON f.cpf = a.cpf;

-- =====================================================================
-- 4) TRIGGERS
-- =====================================================================
DROP TRIGGER IF EXISTS trg_movimento_atualiza_estoque;
DROP TRIGGER IF EXISTS trg_refeicao_debita_carteira;
DROP TRIGGER IF EXISTS trg_usuario_cria_carteira;
DROP TRIGGER IF EXISTS trg_usuario_sincroniza_login;
DROP TRIGGER IF EXISTS trg_usuario_bloqueia_exclusao;
DROP TRIGGER IF EXISTS trg_funcionario_protege_admin;
DROP TRIGGER IF EXISTS trg_conta_acesso_valida_insert;
DROP TRIGGER IF EXISTS trg_conta_acesso_valida_update;
DROP TRIGGER IF EXISTS trg_conta_acesso_protege_delete;
DROP TRIGGER IF EXISTS trg_refeicao_valida;
DROP TRIGGER IF EXISTS trg_refeicao_protege_update;
DROP TRIGGER IF EXISTS trg_refeicao_estorna;
DROP TRIGGER IF EXISTS trg_refeicao_bloqueia_delete;
DROP TRIGGER IF EXISTS trg_fila_valida_insert;
DROP TRIGGER IF EXISTS trg_fila_valida_update;
DROP TRIGGER IF EXISTS trg_fila_bloqueia_delete;
DROP TRIGGER IF EXISTS trg_carteira_valida_insert;
DROP TRIGGER IF EXISTS trg_carteira_protege_update;
DROP TRIGGER IF EXISTS trg_carteira_registra_extrato;
DROP TRIGGER IF EXISTS trg_carteira_protege_delete;
DROP TRIGGER IF EXISTS trg_extrato_bloqueia_update;
DROP TRIGGER IF EXISTS trg_extrato_bloqueia_delete;
DROP TRIGGER IF EXISTS trg_recarga_bloqueia_update;
DROP TRIGGER IF EXISTS trg_recarga_bloqueia_delete;
DROP TRIGGER IF EXISTS trg_produto_cria_estoque;
DROP TRIGGER IF EXISTS trg_movimento_valida;
DROP TRIGGER IF EXISTS trg_movimento_bloqueia_update;
DROP TRIGGER IF EXISTS trg_movimento_bloqueia_delete;
DROP TRIGGER IF EXISTS trg_cardapio_valida_insert;
DROP TRIGGER IF EXISTS trg_cardapio_valida_update;
DROP TRIGGER IF EXISTS trg_cardapio_valida_delete;
DROP TRIGGER IF EXISTS trg_item_cardapio_valida_insert;
DROP TRIGGER IF EXISTS trg_item_cardapio_valida_update;
DROP TRIGGER IF EXISTS trg_item_cardapio_valida_delete;
DROP TRIGGER IF EXISTS trg_preco_historico_insert;
DROP TRIGGER IF EXISTS trg_preco_protege_update;
DROP TRIGGER IF EXISTS trg_preco_historico_update;
DROP TRIGGER IF EXISTS trg_preco_historico_delete;
DROP TRIGGER IF EXISTS trg_conta_pagar_valida_insert;
DROP TRIGGER IF EXISTS trg_conta_pagar_valida_update;
DROP TRIGGER IF EXISTS trg_conta_pagar_valida_delete;
DROP TRIGGER IF EXISTS trg_conta_receber_valida_insert;
DROP TRIGGER IF EXISTS trg_conta_receber_valida_update;

DELIMITER $$

-- ---------- Usuários, funcionários e acessos --------------------------

CREATE TRIGGER trg_usuario_cria_carteira
AFTER INSERT ON usuario
FOR EACH ROW
BEGIN
    INSERT INTO carteira_digital (id_usuario, saldo) VALUES (NEW.id_usuario, 0.00);
END$$

CREATE TRIGGER trg_usuario_sincroniza_login
AFTER UPDATE ON usuario
FOR EACH ROW
BEGIN
    IF NEW.matricula <> OLD.matricula THEN
        UPDATE conta_acesso SET login = NEW.matricula WHERE id_usuario = NEW.id_usuario;
    END IF;
END$$

CREATE TRIGGER trg_usuario_bloqueia_exclusao
BEFORE DELETE ON usuario
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM refeicao WHERE id_usuario = OLD.id_usuario)
       OR EXISTS (SELECT 1 FROM itens_fila WHERE id_usuario = OLD.id_usuario)
       OR EXISTS (SELECT 1 FROM carteira_digital cd
                    JOIN movimento_carteira m ON m.id_carteira = cd.id_carteira
                   WHERE cd.id_usuario = OLD.id_usuario) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Usuário com histórico não pode ser excluído; desative-o.';
    END IF;
END$$

CREATE TRIGGER trg_funcionario_protege_admin
BEFORE UPDATE ON funcionario
FOR EACH ROW
BEGIN
    IF OLD.ativo = 1 AND NEW.ativo = 0
       AND EXISTS (SELECT 1 FROM conta_acesso
                    WHERE cpf = OLD.cpf AND perfil = 'ADMIN' AND ativo = 1)
       AND NOT EXISTS (SELECT 1 FROM conta_acesso a
                         JOIN funcionario f ON f.cpf = a.cpf
                        WHERE a.perfil = 'ADMIN' AND a.ativo = 1 AND f.ativo = 1
                          AND a.cpf <> OLD.cpf) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Não é possível desativar o último administrador.';
    END IF;
END$$

-- A senha só entra no banco como hash bcrypt; o login vem do cadastro
CREATE TRIGGER trg_conta_acesso_valida_insert
BEFORE INSERT ON conta_acesso
FOR EACH ROW
BEGIN
    IF CHAR_LENGTH(NEW.senha_hash) <> 60
       OR NEW.senha_hash NOT REGEXP '^[$]2y[$][0-9]{2}[$][./A-Za-z0-9]{53}$' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A senha precisa ser gravada como hash bcrypt.';
    END IF;

    IF (NEW.perfil = 'FREQUENTADOR' AND NEW.id_usuario IS NULL)
       OR (NEW.perfil <> 'FREQUENTADOR' AND NEW.cpf IS NULL) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Perfil incompatível com o tipo de cadastro.';
    END IF;

    IF NEW.id_usuario IS NOT NULL THEN
        SET NEW.login = (SELECT matricula FROM usuario WHERE id_usuario = NEW.id_usuario);
    ELSE
        SET NEW.login = NEW.cpf;
    END IF;
END$$

CREATE TRIGGER trg_conta_acesso_valida_update
BEFORE UPDATE ON conta_acesso
FOR EACH ROW
BEGIN
    IF CHAR_LENGTH(NEW.senha_hash) <> 60
       OR NEW.senha_hash NOT REGEXP '^[$]2y[$][0-9]{2}[$][./A-Za-z0-9]{53}$' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A senha precisa ser gravada como hash bcrypt.';
    END IF;

    IF NOT (NEW.id_usuario <=> OLD.id_usuario) OR NOT (NEW.cpf <=> OLD.cpf) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'O vínculo de uma conta de acesso não pode ser trocado.';
    END IF;

    IF (NEW.perfil = 'FREQUENTADOR' AND NEW.id_usuario IS NULL)
       OR (NEW.perfil <> 'FREQUENTADOR' AND NEW.cpf IS NULL) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Perfil incompatível com o tipo de cadastro.';
    END IF;

    IF OLD.perfil = 'ADMIN' AND OLD.ativo = 1 AND (NEW.perfil <> 'ADMIN' OR NEW.ativo = 0)
       AND NOT EXISTS (SELECT 1 FROM conta_acesso a
                         JOIN funcionario f ON f.cpf = a.cpf
                        WHERE a.perfil = 'ADMIN' AND a.ativo = 1 AND f.ativo = 1
                          AND a.id_conta <> OLD.id_conta) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Não é possível remover o último administrador.';
    END IF;

    IF NEW.id_usuario IS NOT NULL THEN
        SET NEW.login = (SELECT matricula FROM usuario WHERE id_usuario = NEW.id_usuario);
    ELSE
        SET NEW.login = NEW.cpf;
    END IF;
END$$

CREATE TRIGGER trg_conta_acesso_protege_delete
BEFORE DELETE ON conta_acesso
FOR EACH ROW
BEGIN
    IF OLD.perfil = 'ADMIN' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Contas de administrador não são excluídas; desative-as.';
    END IF;
END$$

-- ---------- Refeição ---------------------------------------------------

-- Valida a refeição e define preço, categoria e motivo (ignora o que
-- tiver sido enviado). Trava a carteira para evitar cobranças simultâneas.
CREATE TRIGGER trg_refeicao_valida
BEFORE INSERT ON refeicao
FOR EACH ROW
BEGIN
    DECLARE v_saldo       DECIMAL(8,2) DEFAULT NULL;
    DECLARE v_ativo       TINYINT      DEFAULT NULL;
    DECLARE v_categoria   INT UNSIGNED DEFAULT NULL;
    DECLARE v_cat_preco   INT UNSIGNED DEFAULT NULL;
    DECLARE v_data        DATE         DEFAULT NULL;
    DECLARE v_turno       VARCHAR(20)  DEFAULT NULL;
    DECLARE v_tipo        INT UNSIGNED DEFAULT NULL;
    DECLARE v_principal   TINYINT      DEFAULT 0;
    DECLARE v_id_preco    INT UNSIGNED DEFAULT NULL;
    DECLARE v_preco       DECIMAL(8,2) DEFAULT NULL;
    DECLARE v_motivo      VARCHAR(20)  DEFAULT 'CATEGORIA';
    DECLARE v_msg         VARCHAR(128);

    -- Precisa ser a primeira leitura: serializa as cobranças do usuário
    SELECT saldo INTO v_saldo
      FROM carteira_digital WHERE id_usuario = NEW.id_usuario
       FOR UPDATE;

    SELECT ativo, id_categoria INTO v_ativo, v_categoria
      FROM usuario WHERE id_usuario = NEW.id_usuario;

    IF v_ativo IS NULL OR v_ativo = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Usuário inexistente ou inativo.';
    END IF;

    IF v_saldo IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Usuário sem carteira digital cadastrada.';
    END IF;

    SELECT ca.data_servico, ca.turno, ic.id_tipo, t.refeicao_principal
      INTO v_data, v_turno, v_tipo, v_principal
      FROM itens_cardapio ic
      JOIN cardapio ca           ON ca.id_cardapio = ic.id_cardapio
      JOIN itens_cardapio_tipo t ON t.id_tipo = ic.id_tipo
     WHERE ic.id_itens_cardapio = NEW.id_itens_cardapio;

    IF v_data IS NULL OR v_data <> CURDATE() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'O item escolhido não faz parte do cardápio de hoje.';
    END IF;

    SET v_cat_preco = v_categoria;

    -- Segundo prato/marmitex no mesmo turno e dia: preço de visitante
    IF v_principal = 1 AND fn_paga_visitante(NEW.id_usuario, v_data, v_turno) = 1 THEN
        SET v_motivo = 'REPETICAO';
        SET v_cat_preco = (SELECT id_categoria FROM categoria_usuario WHERE eh_visitante = 1);
    END IF;

    SELECT id_categoria_valores, valor INTO v_id_preco, v_preco
      FROM itens_cardapio_tipo_categorias_valores
     WHERE id_tipo = v_tipo AND id_categoria = v_cat_preco;

    IF v_preco IS NULL THEN
        SET v_msg = IF(v_motivo = 'REPETICAO',
                       'Item sem preço de visitante cadastrado.',
                       'Item sem preço para a categoria do usuário.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF v_saldo < v_preco THEN
        SET v_msg = CONCAT('Saldo insuficiente na carteira digital. Valor da refeição: R$ ',
                           REPLACE(v_preco, '.', ','), '.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    SET NEW.id_categoria         = v_categoria;
    SET NEW.id_categoria_valores = v_id_preco;
    SET NEW.valor                = v_preco;
    SET NEW.motivo_preco         = v_motivo;
    SET NEW.horario_entrada      = NOW();
    SET NEW.horario_saida        = NULL;
    SET NEW.estornada_em         = NULL;
    SET NEW.motivo_estorno       = NULL;
    SET NEW.id_conta_estorno     = NULL;
END$$

-- Debita a carteira (o trigger da carteira grava o extrato)
CREATE TRIGGER trg_refeicao_debita_carteira
AFTER INSERT ON refeicao
FOR EACH ROW
BEGIN
    SET @sigru_tipo     = 'REFEICAO';
    SET @sigru_refeicao = NEW.id_refeicao;
    SET @sigru_conta    = NEW.id_conta_registro;
    SET @sigru_motivo   = IF(NEW.motivo_preco = 'REPETICAO',
                             'Segunda refeição do turno: preço de visitante', NULL);

    UPDATE carteira_digital
       SET saldo = saldo - NEW.valor
     WHERE id_usuario = NEW.id_usuario;
END$$

-- Só é permitido registrar a saída e estornar (uma vez cada)
CREATE TRIGGER trg_refeicao_protege_update
BEFORE UPDATE ON refeicao
FOR EACH ROW
BEGIN
    IF NEW.id_refeicao <> OLD.id_refeicao
       OR NEW.id_usuario <> OLD.id_usuario
       OR NEW.id_itens_cardapio <> OLD.id_itens_cardapio
       OR NEW.id_categoria_valores <> OLD.id_categoria_valores
       OR NEW.id_categoria <> OLD.id_categoria
       OR NEW.valor <> OLD.valor
       OR NEW.motivo_preco <> OLD.motivo_preco
       OR NEW.horario_entrada <> OLD.horario_entrada
       OR NOT (NEW.id_itens_fila <=> OLD.id_itens_fila)
       OR NOT (NEW.id_conta_registro <=> OLD.id_conta_registro) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Uma refeição registrada não pode ser alterada.';
    END IF;

    IF NOT (NEW.horario_saida <=> OLD.horario_saida) THEN
        IF OLD.horario_saida IS NOT NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A saída já foi registrada.';
        END IF;
        IF NEW.horario_saida < OLD.horario_entrada THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'A saída não pode ser anterior à entrada.';
        END IF;
    END IF;

    IF OLD.estornada_em IS NOT NULL
       AND (NOT (NEW.estornada_em <=> OLD.estornada_em)
            OR NOT (NEW.motivo_estorno <=> OLD.motivo_estorno)
            OR NOT (NEW.id_conta_estorno <=> OLD.id_conta_estorno)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esta refeição já foi estornada.';
    END IF;

    IF OLD.estornada_em IS NULL THEN
        IF NEW.estornada_em IS NOT NULL AND TRIM(COALESCE(NEW.motivo_estorno, '')) = '' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe o motivo do estorno.';
        END IF;
        IF NEW.estornada_em IS NULL
           AND (NEW.motivo_estorno IS NOT NULL OR NEW.id_conta_estorno IS NOT NULL) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dados de estorno incompletos.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_refeicao_estorna
AFTER UPDATE ON refeicao
FOR EACH ROW
BEGIN
    IF OLD.estornada_em IS NULL AND NEW.estornada_em IS NOT NULL THEN
        SET @sigru_tipo     = 'ESTORNO';
        SET @sigru_refeicao = NEW.id_refeicao;
        SET @sigru_conta    = NEW.id_conta_estorno;
        SET @sigru_motivo   = NEW.motivo_estorno;

        UPDATE carteira_digital
           SET saldo = saldo + NEW.valor
         WHERE id_usuario = NEW.id_usuario;
    END IF;
END$$

CREATE TRIGGER trg_refeicao_bloqueia_delete
BEFORE DELETE ON refeicao
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Refeições não são apagadas; use o estorno.';
END$$

-- ---------- Fila -------------------------------------------------------

CREATE TRIGGER trg_fila_valida_insert
BEFORE INSERT ON itens_fila
FOR EACH ROW
BEGIN
    IF NOT EXISTS (SELECT 1 FROM usuario WHERE id_usuario = NEW.id_usuario AND ativo = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Usuário inexistente ou inativo.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM cardapio ca
                     JOIN itens_cardapio ic ON ic.id_cardapio = ca.id_cardapio
                    WHERE ca.data_servico = CURDATE()) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Não há cardápio hoje; a fila está fechada.';
    END IF;

    IF EXISTS (SELECT 1 FROM itens_fila
                WHERE id_usuario = NEW.id_usuario
                  AND situacao IN ('em espera', 'atendendo')) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este usuário já está na fila.';
    END IF;

    SET NEW.situacao = 'em espera';
    SET NEW.horario_inscricao = NOW();
END$$

-- Transições: em espera -> atendendo -> finalizado, ou cancelado
CREATE TRIGGER trg_fila_valida_update
BEFORE UPDATE ON itens_fila
FOR EACH ROW
BEGIN
    IF NEW.id_usuario <> OLD.id_usuario
       OR NEW.id_fila <> OLD.id_fila
       OR NEW.horario_inscricao <> OLD.horario_inscricao THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Os dados da entrada na fila não mudam.';
    END IF;

    IF NEW.situacao <> OLD.situacao THEN
        IF NOT (
               (OLD.situacao = 'em espera' AND NEW.situacao IN ('atendendo', 'cancelado'))
            OR (OLD.situacao = 'atendendo' AND NEW.situacao IN ('finalizado', 'cancelado'))
        ) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Mudança de situação não permitida na fila.';
        END IF;

        IF NEW.situacao = 'atendendo' AND DATE(OLD.horario_inscricao) <> CURDATE() THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Entrada de outro dia não pode ser atendida.';
        END IF;

        IF NEW.situacao = 'finalizado'
           AND NOT EXISTS (SELECT 1 FROM refeicao WHERE id_itens_fila = OLD.id_itens_fila) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'A fila só é finalizada com uma refeição registrada.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_fila_bloqueia_delete
BEFORE DELETE ON itens_fila
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Entradas na fila não são apagadas; use o cancelamento.';
END$$

-- ---------- Carteira e extrato -----------------------------------------

CREATE TRIGGER trg_carteira_valida_insert
BEFORE INSERT ON carteira_digital
FOR EACH ROW
BEGIN
    IF NEW.saldo <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Uma carteira nova começa com saldo zero.';
    END IF;
END$$

-- Saldo só muda quando uma procedure/trigger identifica a operação
CREATE TRIGGER trg_carteira_protege_update
BEFORE UPDATE ON carteira_digital
FOR EACH ROW
BEGIN
    IF NEW.id_usuario <> OLD.id_usuario THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A carteira não muda de dono.';
    END IF;

    IF NEW.saldo < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Saldo insuficiente na carteira digital.';
    END IF;

    IF NEW.saldo <> OLD.saldo AND @sigru_tipo IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Saldo só muda por refeição, recarga, ajuste ou estorno.';
    END IF;
END$$

CREATE TRIGGER trg_carteira_registra_extrato
AFTER UPDATE ON carteira_digital
FOR EACH ROW
BEGIN
    IF NEW.saldo <> OLD.saldo THEN
        INSERT INTO movimento_carteira
            (id_carteira, tipo, valor, saldo_anterior, saldo_posterior,
             id_refeicao, id_conta, motivo, data)
        VALUES
            (NEW.id_carteira, @sigru_tipo, NEW.saldo - OLD.saldo, OLD.saldo, NEW.saldo,
             @sigru_refeicao, @sigru_conta, @sigru_motivo, NOW());
    END IF;

    -- A identificação vale para uma única alteração
    SET @sigru_tipo = NULL, @sigru_refeicao = NULL, @sigru_conta = NULL, @sigru_motivo = NULL;
END$$

CREATE TRIGGER trg_carteira_protege_delete
BEFORE DELETE ON carteira_digital
FOR EACH ROW
BEGIN
    IF OLD.saldo <> 0
       OR EXISTS (SELECT 1 FROM movimento_carteira WHERE id_carteira = OLD.id_carteira) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Carteira com histórico não é excluída.';
    END IF;
END$$

CREATE TRIGGER trg_extrato_bloqueia_update
BEFORE UPDATE ON movimento_carteira
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'O extrato não pode ser alterado.';
END$$

CREATE TRIGGER trg_extrato_bloqueia_delete
BEFORE DELETE ON movimento_carteira
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'O extrato não pode ser apagado.';
END$$

CREATE TRIGGER trg_recarga_bloqueia_update
BEFORE UPDATE ON recarga_historico
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'O histórico de recargas não pode ser alterado.';
END$$

CREATE TRIGGER trg_recarga_bloqueia_delete
BEFORE DELETE ON recarga_historico
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'O histórico de recargas não pode ser apagado.';
END$$

-- ---------- Estoque ----------------------------------------------------

CREATE TRIGGER trg_produto_cria_estoque
AFTER INSERT ON produto
FOR EACH ROW
BEGIN
    INSERT INTO estoque (quantidade, data_atualizacao, id_produto)
    VALUES (0, NOW(), NEW.id_produto);
END$$

CREATE TRIGGER trg_movimento_valida
BEFORE INSERT ON movimento_estoque
FOR EACH ROW
BEGIN
    IF NEW.tipo_movimento NOT IN ('ENTRADA', 'SAIDA') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tipo de movimentação inválido.';
    END IF;
    IF NEW.quantidade_mov <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A quantidade deve ser maior que zero.';
    END IF;
    SET NEW.data_movimento = NOW();
END$$

-- Movimento atualiza o saldo; a linha fica travada durante a conferência
CREATE TRIGGER trg_movimento_atualiza_estoque
AFTER INSERT ON movimento_estoque
FOR EACH ROW
BEGIN
    DECLARE v_id_estoque INT UNSIGNED DEFAULT NULL;
    DECLARE v_qtd DECIMAL(10,3) DEFAULT 0;
    DECLARE v_msg VARCHAR(128);

    SELECT id_estoque, quantidade INTO v_id_estoque, v_qtd
      FROM estoque WHERE id_produto = NEW.id_produto
       FOR UPDATE;

    IF NEW.tipo_movimento = 'SAIDA'
       AND (v_id_estoque IS NULL OR v_qtd < NEW.quantidade_mov) THEN
        SET v_msg = CONCAT('Quantidade insuficiente em estoque: ',
            LEFT((SELECT nome_produto FROM produto WHERE id_produto = NEW.id_produto), 60), '.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF v_id_estoque IS NULL THEN
        INSERT INTO estoque (quantidade, data_atualizacao, id_produto)
        VALUES (NEW.quantidade_mov, NOW(), NEW.id_produto);
    ELSE
        UPDATE estoque
           SET quantidade = quantidade
                 + IF(NEW.tipo_movimento = 'ENTRADA', NEW.quantidade_mov, -NEW.quantidade_mov),
               data_atualizacao = NOW()
         WHERE id_estoque = v_id_estoque;
    END IF;
END$$

CREATE TRIGGER trg_movimento_bloqueia_update
BEFORE UPDATE ON movimento_estoque
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Movimentos não são alterados; registre um novo para corrigir.';
END$$

CREATE TRIGGER trg_movimento_bloqueia_delete
BEFORE DELETE ON movimento_estoque
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Movimentos não são apagados; registre um novo para corrigir.';
END$$

-- ---------- Cardápio ---------------------------------------------------

CREATE TRIGGER trg_cardapio_valida_insert
BEFORE INSERT ON cardapio
FOR EACH ROW
BEGIN
    IF NEW.data_servico < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Não é possível criar cardápio no passado.';
    END IF;
END$$

CREATE TRIGGER trg_cardapio_valida_update
BEFORE UPDATE ON cardapio
FOR EACH ROW
BEGIN
    IF OLD.data_servico < CURDATE() OR NEW.data_servico < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cardápios passados não são alterados.';
    END IF;
    IF EXISTS (SELECT 1 FROM refeicao r
                 JOIN itens_cardapio ic ON ic.id_itens_cardapio = r.id_itens_cardapio
                WHERE ic.id_cardapio = OLD.id_cardapio) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este cardápio já tem refeições registradas.';
    END IF;
END$$

CREATE TRIGGER trg_cardapio_valida_delete
BEFORE DELETE ON cardapio
FOR EACH ROW
BEGIN
    IF OLD.data_servico < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cardápios passados não são excluídos.';
    END IF;
END$$

CREATE TRIGGER trg_item_cardapio_valida_insert
BEFORE INSERT ON itens_cardapio
FOR EACH ROW
BEGIN
    IF (SELECT data_servico FROM cardapio WHERE id_cardapio = NEW.id_cardapio) < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cardápios passados não são alterados.';
    END IF;
END$$

CREATE TRIGGER trg_item_cardapio_valida_update
BEFORE UPDATE ON itens_cardapio
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM cardapio
                WHERE id_cardapio IN (OLD.id_cardapio, NEW.id_cardapio)
                  AND data_servico < CURDATE()) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cardápios passados não são alterados.';
    END IF;
    IF EXISTS (SELECT 1 FROM refeicao WHERE id_itens_cardapio = OLD.id_itens_cardapio) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este item já foi consumido e não muda.';
    END IF;
END$$

CREATE TRIGGER trg_item_cardapio_valida_delete
BEFORE DELETE ON itens_cardapio
FOR EACH ROW
BEGIN
    IF (SELECT data_servico FROM cardapio WHERE id_cardapio = OLD.id_cardapio) < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cardápios passados não são alterados.';
    END IF;
    IF EXISTS (SELECT 1 FROM refeicao WHERE id_itens_cardapio = OLD.id_itens_cardapio) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este item já foi consumido e não pode sair.';
    END IF;
END$$

-- ---------- Preços -----------------------------------------------------

CREATE TRIGGER trg_preco_historico_insert
AFTER INSERT ON itens_cardapio_tipo_categorias_valores
FOR EACH ROW
BEGIN
    INSERT INTO historico_preco (id_tipo, id_categoria, valor_anterior, valor_novo, id_conta)
    VALUES (NEW.id_tipo, NEW.id_categoria, NULL, NEW.valor, @sigru_conta_preco);
END$$

CREATE TRIGGER trg_preco_protege_update
BEFORE UPDATE ON itens_cardapio_tipo_categorias_valores
FOR EACH ROW
BEGIN
    IF NEW.id_tipo <> OLD.id_tipo OR NEW.id_categoria <> OLD.id_categoria THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Só o valor de um preço pode mudar.';
    END IF;
END$$

CREATE TRIGGER trg_preco_historico_update
AFTER UPDATE ON itens_cardapio_tipo_categorias_valores
FOR EACH ROW
BEGIN
    IF NEW.valor <> OLD.valor THEN
        INSERT INTO historico_preco (id_tipo, id_categoria, valor_anterior, valor_novo, id_conta)
        VALUES (NEW.id_tipo, NEW.id_categoria, OLD.valor, NEW.valor, @sigru_conta_preco);
    END IF;
END$$

CREATE TRIGGER trg_preco_historico_delete
AFTER DELETE ON itens_cardapio_tipo_categorias_valores
FOR EACH ROW
BEGIN
    INSERT INTO historico_preco (id_tipo, id_categoria, valor_anterior, valor_novo, id_conta)
    VALUES (OLD.id_tipo, OLD.id_categoria, OLD.valor, NULL, @sigru_conta_preco);
END$$

-- ---------- Contas a pagar e a receber ---------------------------------

CREATE TRIGGER trg_conta_pagar_valida_insert
BEFORE INSERT ON conta_pagar
FOR EACH ROW
BEGIN
    IF TRIM(NEW.origem) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe a origem da conta.';
    END IF;
    IF NEW.origem = 'FORNECEDOR' AND NEW.cnpj_fornecedor IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe o fornecedor da conta.';
    END IF;
    SET NEW.status = 'PENDENTE';
    SET NEW.data_pagamento = NULL;
END$$

CREATE TRIGGER trg_conta_pagar_valida_update
BEFORE UPDATE ON conta_pagar
FOR EACH ROW
BEGIN
    IF OLD.status = 'PAGO' AND NEW.status = 'PAGO'
       AND (NEW.valor <> OLD.valor
            OR NEW.data_vencimento <> OLD.data_vencimento
            OR NEW.origem <> OLD.origem
            OR NOT (NEW.cnpj_fornecedor <=> OLD.cnpj_fornecedor)
            OR NOT (NEW.data_pagamento <=> OLD.data_pagamento)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Conta paga: reabra antes de alterar.';
    END IF;

    IF OLD.status <> 'PAGO' AND NEW.status = 'PAGO' THEN
        SET NEW.data_pagamento = CURDATE();
    ELSEIF NEW.status = 'PENDENTE' THEN
        SET NEW.data_pagamento = NULL;
    END IF;
END$$

CREATE TRIGGER trg_conta_pagar_valida_delete
BEFORE DELETE ON conta_pagar
FOR EACH ROW
BEGIN
    IF OLD.status = 'PAGO' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Conta paga não pode ser excluída.';
    END IF;
END$$

CREATE TRIGGER trg_conta_receber_valida_insert
BEFORE INSERT ON conta_receber
FOR EACH ROW
BEGIN
    IF TRIM(NEW.origem) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe a origem da conta.';
    END IF;
END$$

CREATE TRIGGER trg_conta_receber_valida_update
BEFORE UPDATE ON conta_receber
FOR EACH ROW
BEGIN
    IF TRIM(NEW.origem) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe a origem da conta.';
    END IF;
END$$

DELIMITER ;

-- =====================================================================
-- 5) STORED PROCEDURES
-- Cada procedure controla a própria transação: não a chame dentro de
-- outra transação aberta.
-- =====================================================================
DROP PROCEDURE IF EXISTS sp_entrar_fila;
DROP PROCEDURE IF EXISTS sp_chamar_proximo;
DROP PROCEDURE IF EXISTS sp_atender_fila;
DROP PROCEDURE IF EXISTS sp_cancelar_fila;
DROP PROCEDURE IF EXISTS sp_registrar_refeicao;
DROP PROCEDURE IF EXISTS sp_registrar_saida;
DROP PROCEDURE IF EXISTS sp_estornar_refeicao;
DROP PROCEDURE IF EXISTS sp_recarregar_carteira;
DROP PROCEDURE IF EXISTS sp_ajustar_carteira;
DROP PROCEDURE IF EXISTS sp_movimentar_estoque;
DROP PROCEDURE IF EXISTS sp_produzir_receita;
DROP PROCEDURE IF EXISTS sp_salvar_preco;
DROP PROCEDURE IF EXISTS sp_excluir_usuario;

DELIMITER $$

CREATE PROCEDURE sp_entrar_fila(IN p_id_usuario INT UNSIGNED, IN p_id_fila INT UNSIGNED)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Entradas esquecidas de dias anteriores deixam de bloquear o usuário
    UPDATE itens_fila SET situacao = 'cancelado'
     WHERE id_usuario = p_id_usuario
       AND situacao IN ('em espera', 'atendendo')
       AND horario_inscricao < CURDATE();

    INSERT INTO itens_fila (id_usuario, id_fila) VALUES (p_id_usuario, p_id_fila);

    COMMIT;
END$$

-- Chama o próximo: fila de maior prioridade e, nela, quem chegou antes
CREATE PROCEDURE sp_chamar_proximo(OUT p_id_itens_fila INT UNSIGNED)
BEGIN
    DECLARE v_id INT UNSIGNED DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT i.id_itens_fila INTO v_id
      FROM itens_fila i
      JOIN fila f ON f.id_fila = i.id_fila
     WHERE i.situacao = 'em espera'
       AND i.horario_inscricao >= CURDATE()
     ORDER BY f.prioridade DESC, i.horario_inscricao, i.id_itens_fila
     LIMIT 1
       FOR UPDATE;

    IF v_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Não há ninguém esperando na fila.';
    END IF;

    UPDATE itens_fila SET situacao = 'atendendo' WHERE id_itens_fila = v_id;
    SET p_id_itens_fila = v_id;

    COMMIT;
END$$

CREATE PROCEDURE sp_atender_fila(IN p_id_itens_fila INT UNSIGNED)
BEGIN
    DECLARE v_situacao VARCHAR(20) DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT situacao INTO v_situacao
      FROM itens_fila WHERE id_itens_fila = p_id_itens_fila FOR UPDATE;

    IF v_situacao IS NULL OR v_situacao <> 'em espera' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esta entrada não está mais em espera.';
    END IF;

    UPDATE itens_fila SET situacao = 'atendendo' WHERE id_itens_fila = p_id_itens_fila;

    COMMIT;
END$$

-- p_id_usuario preenchido = o próprio frequentador cancelando (só o dele,
-- e apenas enquanto estiver em espera). NULL = atendente.
CREATE PROCEDURE sp_cancelar_fila(IN p_id_itens_fila INT UNSIGNED, IN p_id_usuario INT UNSIGNED)
BEGIN
    DECLARE v_situacao VARCHAR(20) DEFAULT NULL;
    DECLARE v_dono INT UNSIGNED DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT situacao, id_usuario INTO v_situacao, v_dono
      FROM itens_fila WHERE id_itens_fila = p_id_itens_fila FOR UPDATE;

    IF v_situacao IS NULL OR (p_id_usuario IS NOT NULL AND v_dono <> p_id_usuario) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Entrada na fila não encontrada.';
    END IF;

    IF v_situacao NOT IN ('em espera', 'atendendo')
       OR (p_id_usuario IS NOT NULL AND v_situacao <> 'em espera') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esta entrada não pode mais ser cancelada.';
    END IF;

    UPDATE itens_fila SET situacao = 'cancelado' WHERE id_itens_fila = p_id_itens_fila;

    COMMIT;
END$$

-- A aplicação informa só a entrada da fila e o item: preço e débito
-- são definidos pelos triggers.
CREATE PROCEDURE sp_registrar_refeicao(
    IN p_id_itens_fila INT UNSIGNED,
    IN p_id_itens_cardapio INT UNSIGNED,
    IN p_id_conta INT UNSIGNED
)
BEGIN
    DECLARE v_usuario INT UNSIGNED DEFAULT NULL;
    DECLARE v_situacao VARCHAR(20) DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET @sigru_tipo = NULL, @sigru_refeicao = NULL, @sigru_conta = NULL, @sigru_motivo = NULL;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT id_usuario, situacao INTO v_usuario, v_situacao
      FROM itens_fila WHERE id_itens_fila = p_id_itens_fila FOR UPDATE;

    IF v_usuario IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Entrada na fila não encontrada.';
    END IF;

    IF v_situacao <> 'atendendo' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Esta entrada na fila não está em atendimento.';
    END IF;

    INSERT INTO refeicao (id_usuario, id_itens_cardapio, id_itens_fila, id_conta_registro)
    VALUES (v_usuario, p_id_itens_cardapio, p_id_itens_fila, p_id_conta);

    UPDATE itens_fila SET situacao = 'finalizado' WHERE id_itens_fila = p_id_itens_fila;

    COMMIT;
END$$

CREATE PROCEDURE sp_registrar_saida(IN p_id_refeicao INT UNSIGNED)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM refeicao
                    WHERE id_refeicao = p_id_refeicao
                      AND horario_saida IS NULL AND estornada_em IS NULL) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Refeição não encontrada ou saída já registrada.';
    END IF;

    UPDATE refeicao SET horario_saida = NOW() WHERE id_refeicao = p_id_refeicao;
END$$

-- Marca o estorno; o trigger devolve o valor e grava o extrato
CREATE PROCEDURE sp_estornar_refeicao(
    IN p_id_refeicao INT UNSIGNED,
    IN p_motivo VARCHAR(200),
    IN p_id_conta INT UNSIGNED
)
BEGIN
    DECLARE v_id INT UNSIGNED DEFAULT NULL;
    DECLARE v_estorno DATETIME DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET @sigru_tipo = NULL, @sigru_refeicao = NULL, @sigru_conta = NULL, @sigru_motivo = NULL;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT id_refeicao, estornada_em INTO v_id, v_estorno
      FROM refeicao WHERE id_refeicao = p_id_refeicao FOR UPDATE;

    IF v_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refeição não encontrada.';
    END IF;
    IF v_estorno IS NOT NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esta refeição já foi estornada.';
    END IF;
    IF TRIM(COALESCE(p_motivo, '')) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe o motivo do estorno.';
    END IF;

    UPDATE refeicao
       SET estornada_em = NOW(), motivo_estorno = TRIM(p_motivo), id_conta_estorno = p_id_conta
     WHERE id_refeicao = p_id_refeicao;

    COMMIT;
END$$

CREATE PROCEDURE sp_recarregar_carteira(
    IN p_id_usuario INT UNSIGNED,
    IN p_valor DECIMAL(10,2),
    IN p_id_conta INT UNSIGNED
)
BEGIN
    DECLARE v_id_carteira INT UNSIGNED DEFAULT NULL;
    DECLARE v_saldo DECIMAL(8,2) DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET @sigru_tipo = NULL, @sigru_refeicao = NULL, @sigru_conta = NULL, @sigru_motivo = NULL;
        RESIGNAL;
    END;

    IF p_valor IS NULL OR p_valor <= 0 OR p_valor > 500 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A recarga deve ser maior que zero e de no máximo R$ 500,00.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM usuario WHERE id_usuario = p_id_usuario AND ativo = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Usuário inexistente ou inativo.';
    END IF;

    START TRANSACTION;

    SELECT id_carteira, saldo INTO v_id_carteira, v_saldo
      FROM carteira_digital WHERE id_usuario = p_id_usuario FOR UPDATE;

    IF v_id_carteira IS NULL THEN
        INSERT INTO carteira_digital (id_usuario, saldo) VALUES (p_id_usuario, 0.00);
        SET v_id_carteira = LAST_INSERT_ID();
    END IF;

    IF v_saldo + p_valor > 10000 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'O saldo máximo da carteira é R$ 10.000,00.';
    END IF;

    SET @sigru_tipo = 'RECARGA', @sigru_conta = p_id_conta;
    UPDATE carteira_digital SET saldo = saldo + p_valor WHERE id_carteira = v_id_carteira;

    INSERT INTO recarga_historico (id_carteira, valor, data, id_conta)
    VALUES (v_id_carteira, p_valor, NOW(), p_id_conta);

    COMMIT;
END$$

CREATE PROCEDURE sp_ajustar_carteira(
    IN p_id_carteira INT UNSIGNED,
    IN p_novo_saldo DECIMAL(10,2),
    IN p_motivo VARCHAR(200),
    IN p_id_conta INT UNSIGNED
)
BEGIN
    DECLARE v_saldo DECIMAL(8,2) DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET @sigru_tipo = NULL, @sigru_refeicao = NULL, @sigru_conta = NULL, @sigru_motivo = NULL;
        RESIGNAL;
    END;

    IF TRIM(COALESCE(p_motivo, '')) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe o motivo do ajuste.';
    END IF;
    IF p_id_conta IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ajuste sem responsável identificado.';
    END IF;
    IF p_novo_saldo IS NULL OR p_novo_saldo < 0 OR p_novo_saldo > 10000 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'O saldo deve ficar entre R$ 0,00 e R$ 10.000,00.';
    END IF;

    START TRANSACTION;

    SELECT saldo INTO v_saldo
      FROM carteira_digital WHERE id_carteira = p_id_carteira FOR UPDATE;

    IF v_saldo IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Carteira não encontrada.';
    END IF;
    IF v_saldo = p_novo_saldo THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'O novo saldo é igual ao atual.';
    END IF;

    SET @sigru_tipo = 'AJUSTE', @sigru_conta = p_id_conta, @sigru_motivo = TRIM(p_motivo);
    UPDATE carteira_digital SET saldo = p_novo_saldo WHERE id_carteira = p_id_carteira;

    COMMIT;
END$$

CREATE PROCEDURE sp_movimentar_estoque(
    IN p_tipo_movimento VARCHAR(10),
    IN p_quantidade DECIMAL(10,3),
    IN p_id_produto INT UNSIGNED,
    IN p_cnpj_fornecedor VARCHAR(14),
    IN p_id_conta INT UNSIGNED
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF NOT EXISTS (SELECT 1 FROM produto WHERE id_produto = p_id_produto) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Produto informado não existe.';
    END IF;

    START TRANSACTION;

    INSERT INTO movimento_estoque
        (tipo_movimento, quantidade_mov, id_produto, cnpj_fornecedor, id_conta)
    VALUES
        (p_tipo_movimento, p_quantidade, p_id_produto, p_cnpj_fornecedor, p_id_conta);

    COMMIT;
END$$

-- Baixa os ingredientes pela ficha técnica. Se faltar um, nada é baixado.
CREATE PROCEDURE sp_produzir_receita(
    IN p_id_receita INT UNSIGNED,
    IN p_porcoes DECIMAL(10,2),
    IN p_id_conta INT UNSIGNED
)
BEGIN
    DECLARE v_rendimento DECIMAL(8,2) DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_porcoes IS NULL OR p_porcoes <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe quantas porções serão produzidas.';
    END IF;

    SELECT rendimento INTO v_rendimento FROM receita WHERE id_receita = p_id_receita;

    IF v_rendimento IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Receita não encontrada.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM itens_receita_produto WHERE id_receita = p_id_receita) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A receita não tem ingredientes cadastrados.';
    END IF;

    START TRANSACTION;

    INSERT INTO movimento_estoque (tipo_movimento, quantidade_mov, id_produto, id_conta)
    SELECT 'SAIDA', ROUND(qtd_produto * p_porcoes / v_rendimento, 3), id_produto, p_id_conta
      FROM itens_receita_produto
     WHERE id_receita = p_id_receita
     ORDER BY id_produto;

    COMMIT;
END$$

CREATE PROCEDURE sp_salvar_preco(
    IN p_id_tipo INT UNSIGNED,
    IN p_id_categoria INT UNSIGNED,
    IN p_valor DECIMAL(10,2),
    IN p_id_conta INT UNSIGNED
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET @sigru_conta_preco = NULL;
        RESIGNAL;
    END;

    IF p_valor IS NULL OR p_valor <= 0 OR p_valor > 1000 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'O preço deve ser maior que zero e de no máximo R$ 1.000,00.';
    END IF;

    START TRANSACTION;

    SET @sigru_conta_preco = p_id_conta;
    INSERT INTO itens_cardapio_tipo_categorias_valores (id_tipo, id_categoria, valor)
    VALUES (p_id_tipo, p_id_categoria, p_valor)
    ON DUPLICATE KEY UPDATE valor = p_valor;
    SET @sigru_conta_preco = NULL;

    COMMIT;
END$$

-- Sem histórico: exclui. Com histórico: desativa o usuário e o acesso.
CREATE PROCEDURE sp_excluir_usuario(IN p_id_usuario INT UNSIGNED, OUT p_resultado VARCHAR(20))
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF NOT EXISTS (SELECT 1 FROM usuario WHERE id_usuario = p_id_usuario) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Usuário não encontrado.';
    END IF;

    START TRANSACTION;

    IF EXISTS (SELECT 1 FROM refeicao WHERE id_usuario = p_id_usuario)
       OR EXISTS (SELECT 1 FROM itens_fila WHERE id_usuario = p_id_usuario)
       OR EXISTS (SELECT 1 FROM carteira_digital cd
                    LEFT JOIN movimento_carteira m ON m.id_carteira = cd.id_carteira
                   WHERE cd.id_usuario = p_id_usuario
                     AND (cd.saldo <> 0 OR m.id_movimento_carteira IS NOT NULL)) THEN
        UPDATE itens_fila SET situacao = 'cancelado'
         WHERE id_usuario = p_id_usuario AND situacao IN ('em espera', 'atendendo');
        UPDATE conta_acesso SET ativo = 0 WHERE id_usuario = p_id_usuario;
        UPDATE usuario SET ativo = 0 WHERE id_usuario = p_id_usuario;
        SET p_resultado = 'DESATIVADO';
    ELSE
        DELETE FROM conta_acesso WHERE id_usuario = p_id_usuario;
        DELETE FROM carteira_digital WHERE id_usuario = p_id_usuario;
        DELETE FROM usuario WHERE id_usuario = p_id_usuario;
        SET p_resultado = 'EXCLUIDO';
    END IF;

    COMMIT;
END$$

-- Cadastra (se ainda não existir) a cidade e o bairro devolvidos pela
-- consulta de CEP e informa o id do bairro
DROP PROCEDURE IF EXISTS sp_obter_bairro$$
CREATE PROCEDURE sp_obter_bairro(
    IN p_cidade VARCHAR(100),
    IN p_uf VARCHAR(2),
    IN p_codigo_ibge VARCHAR(7),
    IN p_bairro VARCHAR(100),
    OUT p_id_bairro INT UNSIGNED
)
BEGIN
    DECLARE v_cidade INT UNSIGNED DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF TRIM(COALESCE(p_cidade, '')) = '' OR TRIM(COALESCE(p_bairro, '')) = ''
       OR CHAR_LENGTH(COALESCE(p_uf, '')) <> 2
       OR COALESCE(p_codigo_ibge, '') NOT REGEXP '^[0-9]{7}$' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dados de endereço incompletos.';
    END IF;

    START TRANSACTION;

    INSERT INTO cidade (descricao, uf, codigo_ibge)
    VALUES (TRIM(p_cidade), UPPER(p_uf), p_codigo_ibge)
    ON DUPLICATE KEY UPDATE codigo_ibge = codigo_ibge;

    SELECT id_cidade INTO v_cidade FROM cidade WHERE codigo_ibge = p_codigo_ibge;

    INSERT INTO bairro (id_cidade, descricao)
    VALUES (v_cidade, TRIM(p_bairro))
    ON DUPLICATE KEY UPDATE descricao = descricao;

    SELECT id_bairro INTO p_id_bairro
      FROM bairro WHERE id_cidade = v_cidade AND descricao = TRIM(p_bairro);

    COMMIT;
END$$

DELIMITER ;

-- =====================================================================
-- 6) VERIFICAÇÃO RÁPIDA (não altera dados)
-- =====================================================================
SELECT 'views' AS recurso, COUNT(*) AS qtd
  FROM information_schema.views WHERE table_schema = DATABASE()
UNION ALL
SELECT 'triggers', COUNT(*)
  FROM information_schema.triggers WHERE trigger_schema = DATABASE()
UNION ALL
SELECT 'procedures', COUNT(*)
  FROM information_schema.routines
 WHERE routine_schema = DATABASE() AND routine_type = 'PROCEDURE'
UNION ALL
SELECT 'functions', COUNT(*)
  FROM information_schema.routines
 WHERE routine_schema = DATABASE() AND routine_type = 'FUNCTION'
UNION ALL
SELECT 'indexes_custom', COUNT(DISTINCT index_name)
  FROM information_schema.statistics
 WHERE table_schema = DATABASE()
   AND index_name IN ('idx_refeicao_horario', 'idx_itens_fila_situacao', 'idx_movimento_data',
                      'idx_conta_pagar_status_venc', 'idx_recarga_data', 'idx_extrato_carteira_data');

-- =====================================================================
-- FIM — sigru_avancado.sql
-- =====================================================================
