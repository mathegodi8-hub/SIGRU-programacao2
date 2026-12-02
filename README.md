# SIGRU (Laravel)

Sistema Integrado de Gerenciamento do Restaurante Universitário — Unimontes.

> **Evolução** do repositório original [SIGRU-web](https://github.com/LuisSilvaDEV01/SIGRU-web) (PHP procedural), reescrita em **Laravel**.
> As regras de negócio ficam no MySQL, em **views, triggers, stored procedures** e uma função (Seminário II, BD II).
> A interface usa **Bootstrap 5, jQuery, AJAX e JSON** e consulta a API externa **ViaCEP** (Programação II).

## Como as responsabilidades se dividem

| Camada | O que garante |
|--------|---------------|
| Banco (triggers e procedures) | Preço da refeição, segunda refeição pelo preço de visitante, saldo, extrato, fila, estoque, cardápio, contas e senha somente em hash |
| Banco (views) | Painéis e relatórios |
| Banco (usuário `sigru_app`) | A aplicação não altera saldo, estoque, fila, refeições nem preços diretamente |
| Laravel | Login, permissões por perfil, validação das entradas e telas (MVC) |

## Interface e integração externa

| Recurso | Onde |
|---------|------|
| Bootstrap 5 | Layout, formulários, tabelas, botões e menu recolhível em telas menores |
| jQuery + AJAX + JSON | **Fila do dia**: atualiza a cada 5 segundos, inclui e cancela sem recarregar a página |
| API ViaCEP | Cadastros de usuários, funcionários e fornecedores: o CEP preenche bairro e endereço. **Precisa de internet**; sem ela, o endereço é preenchido à mão |

jQuery, Bootstrap e os ícones já estão em `public/lib`; não é preciso instalar nada com npm.

## Perfis de acesso

| Perfil | O que faz |
|--------|-----------|
| Frequentador | Vê saldo, extrato, refeições e cardápio com o seu preço; entra e sai da fila |
| Atendente | Gerencia a fila, registra refeições e saídas, faz recargas, consulta usuários, preços e o relatório do dia |
| Cozinha | Cardápio, receitas e estoque. Só quem tem o privilégio `CARDAPIO` edita cardápio e receitas |
| Nutricionista | Cardápio, receitas, consulta de estoque e consumo por prato |
| Administrador | Tudo: inclui ajuste de saldo, estorno, preços, contas, cadastros e acessos |

---

## Antes de rodar: se você tinha a versão anterior

O banco mudou. **Não há script de atualização**: o banco precisa ser recriado (os dados antigos são apagados).

- Docker: na pasta antiga, rode `docker compose down -v`.
- Laragon: basta importar os quatro scripts; o primeiro apaga e recria o banco `sigru`.
- Se aproveitar um `.env` antigo, troque `DB_USERNAME` e `DB_PASSWORD` pelos do `.env.example`.

---

## Como rodar com Docker

Só precisa do **Docker Desktop** ligado. Na pasta do projeto:

```bash
docker compose up --build
```

Na primeira subida o Composer instala as dependências e o MySQL importa os quatro scripts.

| Serviço | URL / conexão |
|---------|----------------|
| Aplicação | http://localhost:8000 |
| MySQL (Workbench) | `127.0.0.1:3307` · usuário `root` · senha `sigru` · banco `sigru` |

> A porta **3307** evita conflito com um MySQL local na 3306. Não rode `php artisan serve` na porta 8000 ao mesmo tempo.

```bash
docker compose up --build -d    # em segundo plano
docker compose logs -f app      # acompanhar
docker compose down             # parar
docker compose down -v          # parar e apagar o banco (reimporta na próxima subida)
```

---

## Como rodar sem Docker (Laragon, no Windows)

Requisitos: **PHP 8.3 ou superior**, Composer e **MySQL 8**. MariaDB não foi considerado nesta versão, e o PHP 8.2 do XAMPP não serve para o Laravel 13.

No terminal do Laragon, dentro da pasta do projeto, com o MySQL ligado:

```bash
composer install
copy .env.example .env
php artisan key:generate
```

Importe o banco, **nesta ordem**:

```bash
mysql -u root --default-character-set=utf8mb4 -e "source database/sql/sigru_create.sql"
mysql -u root --default-character-set=utf8mb4 -e "source database/sql/sigru_seed.sql"
mysql -u root --default-character-set=utf8mb4 -e "source database/sql/sigru_avancado.sql"
mysql -u root --default-character-set=utf8mb4 -e "source database/sql/sigru_seguranca.sql"
```

Se o seu `root` tem senha, acrescente `-p` aos comandos. Também é possível abrir e executar os arquivos no HeidiSQL ou no Workbench, como `root`.

```bash
php artisan serve
```

Acesse http://127.0.0.1:8000. O `.env.example` já vem com o usuário restrito (`sigru_app` / `sigru_app_local`).

---

## Contas de demonstração

Senha de todas: **`Sigru@2026`**

| Perfil | Login | Pessoa |
|--------|-------|--------|
| Administrador | `33344455566` | Roberto Almeida Costa |
| Atendente | `22233344455` | Fernanda Lima Souza |
| Cozinha (chefe, edita cardápio) | `11122233344` | Carlos Eduardo Reis |
| Cozinha (auxiliar, só estoque) | `77788899900` | Eduardo Henrique Lima |
| Nutricionista | `66677788899` | Patrícia Gomes Ribeiro |
| Aluno | `202310001` | Luís Otávio de Souza e Silva |
| Aluno | `202310002` | Matheus Gonçalves Dias |
| Bolsista | `202310003` | André Lucas Gomes Lima |
| Servidor | `20251001` | Leandro Clementino de Almeida |
| Visitante (pede troca de senha) | `202410010` | Ana Beatriz Pereira |

Funcionários entram com o **CPF**; frequentadores, com a **matrícula**. O administrador cria os demais acessos e o sistema gera uma senha temporária.

> **Recrie o banco no dia da apresentação.** Os dados de demonstração são relativos à data da importação: cardápios de 3 dias antes a 6 dias depois, fila e refeições "de hoje".

### Roteiro rápido pela tela

1. Entre como atendente e abra **Fila do dia**.
2. Adicione a matrícula `202310001` (ele já almoçou hoje), clique em **Atender** e escolha um prato do almoço: o sistema cobra o preço de visitante.
3. Entre como `202310001` e veja o saldo, o extrato e o histórico.
4. Entre como administrador e estorne a refeição em **Refeições**, informando o motivo.

O roteiro das regras direto no banco está em [`documentacao.md`](documentacao.md).

---

## Testes

Os testes usam MySQL e um banco separado, `sigru_test`, recriado a partir dos quatro scripts. O banco `sigru` não é alterado.

```bash
# Laragon (root sem senha)
php artisan test

# Docker
docker compose exec -e DB_ADMIN_PASSWORD=sigru app php artisan test
```

Se o `root` local tiver outra credencial, defina `DB_ADMIN_USERNAME` e `DB_ADMIN_PASSWORD`
(no PowerShell: `$env:DB_ADMIN_PASSWORD="suasenha"`).

São 69 testes: regras do banco (`tests/Banco`) e login, permissões e telas (`tests/Feature`).

---

## Estrutura

| Pasta | Conteúdo |
|-------|----------|
| `app/Http` | Controllers, Form Requests e middlewares |
| `app/Models` | Models das tabelas e das views (`Models/Visoes`) |
| `app/Services` | Chamadas às procedures e montagem dos relatórios |
| `database/sql` | `sigru_create.sql`, `sigru_seed.sql`, `sigru_avancado.sql`, `sigru_seguranca.sql` |
| `resources/views` | Telas em Blade |
| `tests` | Testes com PHPUnit |
| `legacy` | Versão antiga em PHP procedural, mantida como histórico. **Não funciona com o banco novo** |

As senhas deste repositório são apenas para desenvolvimento local. Troque-as antes de publicar o sistema em qualquer servidor.

## Autores

Luís Otávio de Souza e Silva, Matheus Gonçalves Dias — Sistemas de Informação / Unimontes.


## Créditos e histórico do projeto

O SIGRU — Sistema Integrado de Gestão de Restaurante Universitário — foi originalmente desenvolvido como trabalho acadêmico da disciplina de Banco de Dados II.

Esta versão constitui uma adaptação para a disciplina de Programação II, contemplando novas tecnologias e funcionalidades.

- **Luís Otávio, Matheus Dias:** desenvolvimento da base original do sistema.
- **Matheus Dias:** participação no projeto acadêmico, condução da adaptação para Programação II e publicação desta versão.
- **Claude (Anthropic):** ferramenta de inteligência artificial utilizada como apoio à implementação, documentação e aprimoramento do sistema.

O repositório apresenta um histórico independente, destinado à versão de Programação II.

### Principais adaptações

- Interface responsiva com Bootstrap 5.
- Utilização de AJAX, jQuery e JSON.
- Integração com a API ViaCEP.
- Aprimoramento da interface e da experiência do usuário.
- Atualização da documentação técnica.
