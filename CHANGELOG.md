# Mudanças

## 30/11/2026 — versão para Programação II (branch `feat/programacao2`)

**O banco mudou: reimporte os scripts SQL.**

- Fila do dia com jQuery, AJAX e JSON: atualiza a cada 5 segundos; inclusão e cancelamento sem recarregar a página.
- Busca de endereço por CEP (API ViaCEP) nos cadastros de usuários, funcionários e fornecedores. Precisa de internet.
- Banco: coluna `cep` nas três tabelas, bairro com até 100 caracteres e sem repetição por cidade, procedure `sp_obter_bairro` (passam a ser 14).
- Telas com Bootstrap 5: grade, cartões, formulários, tabelas, botões, avisos e menu lateral que vira painel recolhível em telas menores. As cores do sistema foram mantidas.
- jQuery, Bootstrap e ícones incluídos em `public/lib` (as telas não dependem de CDN).
- Testes novos para a fila em JSON e para o endereço.

## 29/11/2026 — correção para o MySQL Workbench

- `sigru_seed.sql` parava com o erro 1175 quando o *safe update mode* estava ligado. O script agora desliga essa opção só durante a execução e a restaura no final.
- Único arquivo de código alterado: `database/sql/sigru_seed.sql`.

## Novembro de 2026 — login, perfis e regras no banco

Base: commit `f34f777`. Os códigos (L, P, B, C, Q) são os da lista de sugestões.

### Resumo do banco

| Objeto | Antes | Agora |
|--------|-------|-------|
| Views | 8 | 14 |
| Triggers | 2 | 43 |
| Procedures | 3 | 13 |
| Funções | 0 | 1 (`fn_paga_visitante`) |

Tabelas novas: `conta_acesso`, `movimento_carteira` e `historico_preco`.
Script novo: `sigru_seguranca.sql` (usuário restrito `sigru_app`).

### Login e segurança (L-01 a L-10)

- Tela de login por matrícula ou CPF, logout e troca de senha.
- Senha gravada somente como hash bcrypt; um trigger recusa outro formato.
- Senha temporária com troca obrigatória e bloqueio após 5 erros por minuto.
- Permissão conferida no servidor em todas as rotas.
- Aplicação conectada com usuário restrito do MySQL.
- Removidos `/health`, a tabela `users`, o model `User` e as migrations não usadas.
- `APP_DEBUG=false` no `.env.example` e no Docker.

### Perfis e telas (P-01 a P-11)

- Cinco perfis, cada um com menu e tela inicial próprios.
- Telas novas: painel do frequentador, extrato, histórico, cardápio (com cópia de semana), preços, contas, fornecedores, funcionários, acessos e receitas (com baixa de estoque).
- Telas refeitas: fila, registro de refeição, carteiras, estoque, usuários e relatórios.

### Regras no banco (B-01 a B-31)

- Preço definido pelo banco. A segunda refeição principal (prato ou marmitex) no mesmo turno e dia paga o preço de visitante, inclusive para bolsista; professor segue a categoria Servidor; sobremesa não conta.
- Carteira travada durante a cobrança; saldo nunca negativo.
- Toda mudança de saldo gera extrato; refeições, extrato, recargas e movimentos de estoque não são apagados.
- Ajuste de saldo e estorno exigem motivo e registram o responsável.
- Fila com um item ativo por pessoa, transições controladas e prioridade para a fila preferencial.
- Estoque com quantidades decimais e mínimo por produto.
- Proteções no cardápio, nos preços (com histórico) e nas contas.

### Correções (C-01 a C-11)

- Preço enviado pelo navegador não é mais aceito.
- Telas exigem login.
- Item finalizado não é cobrado de novo; cobranças simultâneas não deixam saldo negativo.
- Atendimento da fila passou de GET para POST.
- Entrada duplicada na fila é recusada.
- Fuso `America/Sao_Paulo` na aplicação e `-03:00` na conexão.
- Entradas validadas, com mensagens em português.
- Tela de cardápio, registro de saída e dados iniciais coerentes.

### Qualidade (Q-01 a Q-10)

- Consultas em models e services; validações em Form Requests nos cadastros principais.
- 62 testes em MySQL.
- `documentacao.md` refeito, com os casos recusados.
- Busca, paginação e telas adaptadas ao celular.
- Relatórios exportáveis em CSV.
- `CLAUDE.md` e `AGENTS.md` substituídos por instruções do projeto.

### Docker

- O quarto script é importado e a aplicação conecta como `sigru_app`.
- O servidor passou a rodar com `--no-reload`: sem isso, ele ignorava as variáveis do `docker-compose.yml` e usava o `.env`.

### Arquivos removidos

Se for copiar esta versão por cima de um clone antigo, apague também:

- `app/Http/Controllers/DashboardController.php`
- `app/Models/User.php`
- `database/factories`, `database/migrations` e `database/seeders` (a pasta `database` fica só com `sql`)
- `resources/views/dashboard.blade.php`, `resources/views/welcome.blade.php` e `resources/views/refeicao`
- `tests/Feature/ExampleTest.php` e `tests/Unit`

## Pendências e diferenças em relação à lista

| Item | Situação |
|------|----------|
| Q-05, script de atualização | Não foi feito. O banco precisa ser recriado (`docker compose down -v` ou reimportar os scripts) |
| Q-08, especificação e ERS IEEE 830 | Não atualizadas. A ERS não está no repositório e `legacy/spec.md` descreve a versão antiga |
| Q-10, PDF e gráficos | Só há exportação em CSV |
| Docker e MySQL 8.4 | Configuração atualizada, mas **não executada**. Os testes rodaram em MySQL 8.0.46 e PHP 8.3 |
| `legacy/` | Não é compatível com o banco novo |

## Decisões que precisam de confirmação

- **Bolsista** continua sem preço para Marmitex Fit e Marmitex Vegetariano, portanto não consegue comprá-los na primeira refeição do turno. Se não for intencional, cadastre o preço na tela **Preços**.
- Foi criado o preço de **visitante para Marmitex Vegetariano: R$ 21,00**.
- Limites adotados: recarga de até R$ 500,00, saldo de até R$ 10.000,00 e preço de até R$ 1.000,00.
- O **estorno** de uma primeira refeição não recalcula a segunda, que continua com o preço de visitante. Para corrigir, estorne as duas e registre novamente.
- A tabela `fila` ganhou a coluna `prioridade` (a fila Preferencial é chamada primeiro).
