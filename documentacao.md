# SIGRU — Roteiro de demonstração do banco

Views, função, triggers, procedures e permissões, com os casos que **devem ser recusados**.

**Antes de começar**

1. Recrie o banco, nesta ordem: `sigru_create.sql` → `sigru_seed.sql` → `sigru_avancado.sql` → `sigru_seguranca.sql`.
2. Conecte como `root` (Workbench, HeidiSQL ou terminal) e execute os blocos **na ordem**. O roteiro altera dados: para repetir, recrie o banco.
3. As linhas marcadas com `ESPERADO: ERRO` precisam falhar. No Workbench, execute-as uma a uma; no terminal, use `mysql --force` para continuar depois do erro.

```sql
USE sigru;
SET NAMES utf8mb4;

-- Identificadores usados no roteiro
SET @admin  = (SELECT id_conta FROM conta_acesso WHERE login = '33344455566');
SET @almoco = (SELECT i.id_itens_cardapio FROM itens_cardapio i
                 JOIN cardapio c ON c.id_cardapio = i.id_cardapio
                WHERE c.data_servico = CURDATE() AND c.turno = 'Almoço' AND i.id_tipo = 1);
SET @jantar = (SELECT i.id_itens_cardapio FROM itens_cardapio i
                 JOIN cardapio c ON c.id_cardapio = i.id_cardapio
                WHERE c.data_servico = CURDATE() AND c.turno = 'Jantar' AND i.id_tipo = 1);
```

---

## 0. Os objetos existem?

```sql
SELECT 'views' AS recurso, COUNT(*) AS qtd
  FROM information_schema.views WHERE table_schema = DATABASE()
UNION ALL SELECT 'triggers', COUNT(*)
  FROM information_schema.triggers WHERE trigger_schema = DATABASE()
UNION ALL SELECT 'procedures', COUNT(*)
  FROM information_schema.routines WHERE routine_schema = DATABASE() AND routine_type = 'PROCEDURE'
UNION ALL SELECT 'functions', COUNT(*)
  FROM information_schema.routines WHERE routine_schema = DATABASE() AND routine_type = 'FUNCTION';
```

Esperado: **14** views, **43** triggers, **14** procedures e **1** função.

---

## 1. Login: senha somente em hash

```sql
SELECT login, perfil, senha_hash, ativo, trocar_senha FROM conta_acesso ORDER BY perfil, login;

UPDATE conta_acesso SET senha_hash = '123456' WHERE id_conta = @admin;
-- ESPERADO: ERRO A senha precisa ser gravada como hash bcrypt.

UPDATE conta_acesso SET ativo = 0 WHERE id_conta = @admin;
-- ESPERADO: ERRO Não é possível remover o último administrador.

DELETE FROM conta_acesso WHERE id_conta = @admin;
-- ESPERADO: ERRO Contas de administrador não são excluídas; desative-as.
```

Triggers: `trg_conta_acesso_valida_insert`, `trg_conta_acesso_valida_update`, `trg_conta_acesso_protege_delete`, `trg_funcionario_protege_admin`, `trg_usuario_sincroniza_login`.

---

## 2. Refeição: o banco define o preço

O usuário 1 (aluno) já almoçou hoje.

```sql
-- 1 = a próxima refeição principal neste turno sai pelo preço de visitante
SELECT fn_paga_visitante(1, CURDATE(), 'Almoço') AS almoco,
       fn_paga_visitante(1, CURDATE(), 'Jantar') AS jantar;

SELECT saldo FROM carteira_digital WHERE id_usuario = 1;          -- 50,00

-- Segundo almoço do dia
CALL sp_entrar_fila(1, 2);
SET @fila = (SELECT id_itens_fila FROM itens_fila WHERE id_usuario = 1 AND situacao = 'em espera');
CALL sp_atender_fila(@fila);
CALL sp_registrar_refeicao(@fila, @almoco, @admin);

SET @segunda = (SELECT id_refeicao FROM refeicao WHERE id_itens_fila = @fila);
SELECT valor, motivo_preco FROM refeicao WHERE id_refeicao = @segunda;   -- 17,00 REPETICAO

-- O primeiro jantar do dia continua no preço da categoria
CALL sp_entrar_fila(1, 2);
SET @fila = (SELECT id_itens_fila FROM itens_fila WHERE id_usuario = 1 AND situacao = 'em espera');
CALL sp_atender_fila(@fila);
CALL sp_registrar_refeicao(@fila, @jantar, @admin);
SELECT valor, motivo_preco FROM refeicao WHERE id_itens_fila = @fila;    -- 8,50 CATEGORIA

SELECT saldo FROM carteira_digital WHERE id_usuario = 1;          -- 24,50
```

Mesmo um `INSERT` direto, informando preço, é corrigido pelo trigger `trg_refeicao_valida`:

```sql
INSERT INTO refeicao (id_usuario, id_itens_cardapio, valor, id_categoria, id_categoria_valores)
VALUES (1, @almoco, 0.01, 1, 1);

SELECT valor, motivo_preco FROM refeicao WHERE id_refeicao = LAST_INSERT_ID();  -- 17,00 REPETICAO
```

Recusas:

```sql
INSERT INTO refeicao (id_usuario, id_itens_cardapio) VALUES (1, @almoco);
-- ESPERADO: ERRO Saldo insuficiente na carteira digital. Valor da refeição: R$ 17,00.

INSERT INTO refeicao (id_usuario, id_itens_cardapio)
SELECT 2, i.id_itens_cardapio FROM itens_cardapio i
  JOIN cardapio c ON c.id_cardapio = i.id_cardapio
 WHERE c.data_servico = CURDATE() + INTERVAL 1 DAY LIMIT 1;
-- ESPERADO: ERRO O item escolhido não faz parte do cardápio de hoje.

UPDATE refeicao SET valor = 0 WHERE id_refeicao = @segunda;
-- ESPERADO: ERRO Uma refeição registrada não pode ser alterada.

DELETE FROM refeicao WHERE id_refeicao = @segunda;
-- ESPERADO: ERRO Refeições não são apagadas; use o estorno.
```

Estorno (devolve o valor e registra no extrato):

```sql
CALL sp_estornar_refeicao(@segunda, '', @admin);
-- ESPERADO: ERRO Informe o motivo do estorno.

CALL sp_estornar_refeicao(@segunda, 'Cobrança de demonstração', @admin);
SELECT saldo FROM carteira_digital WHERE id_usuario = 1;          -- 24,50

CALL sp_estornar_refeicao(@segunda, 'De novo', @admin);
-- ESPERADO: ERRO Esta refeição já foi estornada.

CALL sp_registrar_saida(@segunda);
-- ESPERADO: ERRO Refeição não encontrada ou saída já registrada.
```

O saldo mostra 24,50 porque a refeição do `INSERT` direto também foi cobrada: 50 − 17 − 8,50 − 17 + 17.

---

## 3. Fila

```sql
SELECT posicao, nome_completo, tipo_fila, situacao FROM vw_fila_atual ORDER BY posicao IS NULL, posicao;

CALL sp_entrar_fila(2, 1);
-- ESPERADO: ERRO Este usuário já está na fila.

-- Chama primeiro a fila preferencial e, depois, por ordem de chegada
CALL sp_chamar_proximo(@chamado);
SELECT u.nome_completo, f.tipo_fila, i.situacao
  FROM itens_fila i
  JOIN usuario u ON u.id_usuario = i.id_usuario
  JOIN fila f ON f.id_fila = i.id_fila
 WHERE i.id_itens_fila = @chamado;

UPDATE itens_fila SET situacao = 'finalizado' WHERE id_itens_fila = @chamado;
-- ESPERADO: ERRO A fila só é finalizada com uma refeição registrada.

DELETE FROM itens_fila WHERE id_itens_fila = @chamado;
-- ESPERADO: ERRO Entradas na fila não são apagadas; use o cancelamento.

-- Um frequentador não cancela a entrada de outro
SET @outro = (SELECT id_itens_fila FROM itens_fila WHERE id_usuario = 5 AND situacao = 'em espera');
CALL sp_cancelar_fila(@outro, 2);
-- ESPERADO: ERRO Entrada na fila não encontrada.

CALL sp_cancelar_fila(@outro, 5);      -- o próprio pode
```

---

## 4. Carteira e extrato

```sql
UPDATE carteira_digital SET saldo = 999 WHERE id_usuario = 2;
-- ESPERADO: ERRO Saldo só muda por refeição, recarga, ajuste ou estorno.

CALL sp_recarregar_carteira(2, -10, @admin);
-- ESPERADO: ERRO A recarga deve ser maior que zero e de no máximo R$ 500,00.

CALL sp_recarregar_carteira(2, 10, @admin);

SET @carteira = (SELECT id_carteira FROM carteira_digital WHERE id_usuario = 2);
CALL sp_ajustar_carteira(@carteira, 40, '', @admin);
-- ESPERADO: ERRO Informe o motivo do ajuste.

CALL sp_ajustar_carteira(@carteira, 40, 'Conferência de caixa', @admin);

SELECT data, tipo, valor, saldo_anterior, saldo_posterior, motivo, responsavel
  FROM vw_extrato_usuario WHERE id_usuario = 2 ORDER BY id_movimento_carteira;

UPDATE movimento_carteira SET valor = 0 WHERE id_carteira = @carteira;
-- ESPERADO: ERRO O extrato não pode ser alterado.

DELETE FROM recarga_historico WHERE id_carteira = @carteira;
-- ESPERADO: ERRO O histórico de recargas não pode ser apagado.
```

---

## 5. Estoque e produção

```sql
SELECT quantidade FROM estoque WHERE id_produto = 1;
CALL sp_movimentar_estoque('ENTRADA', 5, 1, '12345678000190', @admin);
SELECT quantidade FROM estoque WHERE id_produto = 1;      -- subiu 5 (trigger)

CALL sp_movimentar_estoque('SAIDA', 999999, 1, NULL, @admin);
-- ESPERADO: ERRO Quantidade insuficiente em estoque: Arroz Agulhinha 5KG.

UPDATE movimento_estoque SET quantidade_mov = 1 WHERE id_produto = 1;
-- ESPERADO: ERRO Movimentos não são alterados; registre um novo para corrigir.

-- Produção pela ficha técnica (receita 4 usa dois ingredientes)
SELECT p.nome_produto, i.qtd_produto, e.quantidade
  FROM itens_receita_produto i
  JOIN produto p ON p.id_produto = i.id_produto
  JOIN estoque e ON e.id_produto = i.id_produto
 WHERE i.id_receita = 4;

CALL sp_produzir_receita(4, 25, @admin);

CALL sp_produzir_receita(4, 100000, @admin);
-- ESPERADO: ERRO Quantidade insuficiente em estoque
-- Nada é baixado: ou saem todos os ingredientes, ou nenhum.

SELECT nome_produto, quantidade, estoque_minimo, status_estoque
  FROM vw_estoque_status WHERE status_estoque <> 'OK';
```

---

## 6. Cardápio e preços

```sql
INSERT INTO cardapio (data_servico, turno) VALUES (CURDATE() - INTERVAL 30 DAY, 'Almoço');
-- ESPERADO: ERRO Não é possível criar cardápio no passado.

UPDATE itens_cardapio SET descricao = 'Outro prato' WHERE id_itens_cardapio = @almoco;
-- ESPERADO: ERRO Este item já foi consumido e não muda.

CALL sp_salvar_preco(1, 1, 9.00, @admin);
SELECT id_tipo, id_categoria, valor_anterior, valor_novo FROM historico_preco ORDER BY id_historico DESC LIMIT 1;

CALL sp_salvar_preco(1, 1, -1, @admin);
-- ESPERADO: ERRO O preço deve ser maior que zero e de no máximo R$ 1.000,00.
```

---

## 7. Contas a pagar e a receber

```sql
INSERT INTO conta_pagar (valor, data_vencimento, origem) VALUES (100, CURDATE(), 'FORNECEDOR');
-- ESPERADO: ERRO Informe o fornecedor da conta.

INSERT INTO conta_pagar (valor, data_vencimento, origem) VALUES (100, CURDATE(), 'CEMIG');
SET @conta = LAST_INSERT_ID();
UPDATE conta_pagar SET status = 'PAGO' WHERE id_conta_pagar = @conta;
SELECT status, data_pagamento FROM conta_pagar WHERE id_conta_pagar = @conta;  -- data preenchida

DELETE FROM conta_pagar WHERE id_conta_pagar = @conta;
-- ESPERADO: ERRO Conta paga não pode ser excluída.
```

---

## 8. Usuários

```sql
INSERT INTO usuario (matricula, nome_completo, id_categoria, id_bairro, endereco)
VALUES (202699001, 'Pessoa de Teste', 1, 1, 'Rua Nova, 99');
SET @novo = LAST_INSERT_ID();
SELECT saldo FROM carteira_digital WHERE id_usuario = @novo;   -- carteira criada pelo trigger

CALL sp_excluir_usuario(@novo, @resultado);
SELECT @resultado;                                             -- EXCLUIDO (sem histórico)

DELETE FROM usuario WHERE id_usuario = 1;
-- ESPERADO: ERRO Usuário com histórico não pode ser excluído; desative-o.

CALL sp_excluir_usuario(8, @resultado);
SELECT @resultado;                                             -- DESATIVADO
```

Endereço pelo CEP: a tela consulta o ViaCEP e a procedure grava a cidade e o bairro sem repetir.

```sql
CALL sp_obter_bairro('Montes Claros', 'MG', '3143302', 'Bairro de Exemplo', @bairro);
CALL sp_obter_bairro('Montes Claros', 'MG', '3143302', 'Bairro de Exemplo', @repetido);
SELECT @bairro, @repetido;                                     -- o mesmo identificador
```

---

## 9. Views

```sql
SELECT * FROM vw_dashboard_dia;
SELECT * FROM vw_cardapio_hoje ORDER BY turno, tipo_item;
SELECT * FROM vw_cardapio_semana LIMIT 10;
SELECT * FROM vw_fila_atual;
SELECT * FROM vw_ultimas_refeicoes ORDER BY horario_entrada DESC LIMIT 10;
SELECT * FROM vw_refeicoes_usuario WHERE id_usuario = 1 ORDER BY horario_entrada DESC;
SELECT * FROM vw_refeicoes_por_categoria ORDER BY data_refeicao DESC, categoria;
SELECT * FROM vw_consumo_por_prato ORDER BY data_servico DESC LIMIT 10;
SELECT * FROM vw_estoque_status ORDER BY nome_produto;
SELECT * FROM vw_contas_pagar_pendentes ORDER BY data_vencimento;
SELECT * FROM vw_contas_vencidas;
SELECT * FROM vw_fluxo_caixa ORDER BY dia DESC LIMIT 10;
SELECT * FROM vw_carteiras_saldo ORDER BY saldo DESC;
SELECT * FROM vw_extrato_usuario WHERE id_usuario = 1 ORDER BY id_movimento_carteira;
```

---

## 10. Permissões: o usuário da aplicação

Abra **outra conexão** com o usuário `sigru_app` (senha `sigru_app_local`):

```text
mysql -u sigru_app -p sigru
```

```text
SELECT saldo FROM carteira_digital WHERE id_usuario = 2;        -- permitido
UPDATE carteira_digital SET saldo = 999 WHERE id_usuario = 2;   -- ERRO 1142: UPDATE command denied
UPDATE estoque SET quantidade = 999 WHERE id_produto = 1;       -- ERRO 1142: UPDATE command denied
CALL sp_recarregar_carteira(2, 10, NULL);                       -- permitido: procedure
```

A aplicação só consegue mexer em saldo, estoque, fila, refeições e preços pelas procedures.

---

## 11. Índices e inspeção

```sql
SELECT table_name, index_name, GROUP_CONCAT(column_name ORDER BY seq_in_index) AS colunas
  FROM information_schema.statistics
 WHERE table_schema = DATABASE() AND index_name LIKE 'idx\_%'
 GROUP BY table_name, index_name;

SHOW TRIGGERS;
SHOW PROCEDURE STATUS WHERE Db = 'sigru';
SHOW CREATE VIEW vw_fila_atual;
SHOW CREATE TRIGGER trg_refeicao_valida;
SHOW CREATE PROCEDURE sp_registrar_refeicao;
```

---

## Roteiro curto para a apresentação

1. Seção **0**: contagem dos objetos.
2. Seção **1**: senha em hash.
3. Seção **2**: segunda refeição pelo preço de visitante, recusas e estorno.
4. Seção **4**: saldo protegido e extrato.
5. Seção **5**: estoque atualizado por trigger e produção atômica.
6. Seção **9**: views.
7. Seção **10**: usuário restrito.
