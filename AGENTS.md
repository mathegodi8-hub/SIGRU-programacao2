# SIGRU

Sistema do Restaurante Universitário da Unimontes (trabalho acadêmico de Banco de Dados II).
Laravel 13, PHP 8.3, Blade e MySQL 8. Instalação e testes: ver `README.md`.

## Regras do projeto

- Regras de negócio ficam no banco (`database/sql`): triggers, procedures, views e função.
- A aplicação usa o usuário restrito `sigru_app`. Preço, saldo, estoque, fila e refeições
  mudam somente por procedures (`app/Services/Procedimentos.php`).
- Não há migrations. Alterações de estrutura vão nos scripts SQL; novas permissões, em
  `sigru_seguranca.sql`.
- Senhas somente em bcrypt.
- Toda rota tem permissão definida em `AppServiceProvider` e conferida no servidor.
- Interface e mensagens em português.
- Ao mudar regras ou telas, rode `php artisan test` e atualize `documentacao.md` e `CHANGELOG.md`.
