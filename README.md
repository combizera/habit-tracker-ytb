# Habit Tracker
Sistema de acompanhamento de hábitos simples e eficiente para ajudar você a monitorar e melhorar seus hábitos diários.

## Requisitos
- PHP 8.6, com a extensão `pdo_pgsql`
- Node 22 ou mais novo
- PostgreSQL 17 ou mais novo

## Como rodar
1. Crie um banco `habit_tracker` no Postgres.
2. Copie o `.env.example` para `.env` e ajuste as variáveis `DB_*`.
3. Rode `composer setup`.
4. Rode `composer dev` e abra http://localhost:8000.

O login social pede um app no GitHub e outro no Google, com o retorno em `APP_URL/auth/github/callback` e `APP_URL/auth/google/callback`.

## Testes
`composer test` usa SQLite em memória. Para rodar no Postgres, crie um banco só para os testes, porque eles apagam as tabelas:

```sh
DB_CONNECTION=pgsql DB_DATABASE=habit_tracker_test php artisan test
```

## Produção
Sessão em cookie, cache em arquivo e fila `sync`. Assim, só as páginas que leem hábitos acordam o banco, e não é preciso worker nem agendador.

Comando de deploy: `php artisan migrate --force`.
