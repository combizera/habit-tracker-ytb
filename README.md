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

Os e-mails vão para `storage/logs/laravel.log`: é lá que está o código para criar uma conta.

O login social pede um app no GitHub e outro no Google, com o retorno em `APP_URL/auth/github/callback` e `APP_URL/auth/google/callback`.

## Testes
`composer test` usa SQLite em memória. Para rodar no Postgres, crie um banco só para os testes, porque eles apagam as tabelas:

```sh
DB_CONNECTION=pgsql DB_DATABASE=habit_tracker_test php artisan test
```

## API

As rotas ficam em `/api/v1` e respondem em JSON. Criar conta e entrar devolvem um `token`,
que vai no cabeçalho `Authorization: Bearer <token>` das outras chamadas. Ele para de valer
depois de 90 dias sem uso.

| Método | Rota | O que faz | Resposta |
|---|---|---|---|
| `POST` | `/email-code` | envia um código para o `email` | `200` |
| `POST` | `/email-code/check` | confere `email` e `code`, e diz em `has_account` se a conta já existe | `200` |
| `POST` | `/register` | com `email`, `code`, `password` e `password_confirmation`, cria a conta (pede também `name`) ou troca a senha de quem já tem | `201` |
| `POST` | `/login` | entra com `email` e `password` | `201` |
| `POST` | `/social-login` | termina a entrada com GitHub ou Google, com `code` e `verifier` | `201` |
| `POST` | `/logout` | remove o token usado | `200` |
| `POST` | `/logout-all` | remove todos os tokens da pessoa | `200` |
| `GET` | `/account` | dados da pessoa | `200` |
| `DELETE` | `/account` | exclui a conta e tudo dela; o `email` confirma | `200` |
| `GET` | `/onboarding` | sugestões de hábitos que a pessoa ainda não tem | `200` |
| `POST` | `/onboarding` | adiciona as sugestões de `habits` e um hábito próprio em `name` | `200` |
| `POST` | `/onboarding/skip` | pula as boas-vindas | `200` |
| `GET` | `/habits` | lista os hábitos em ordem alfabética | `200` |
| `POST` | `/habits` | cria um hábito com `name` | `201` |
| `GET` | `/habits/{id}` | mostra um hábito | `200` |
| `PUT` ou `PATCH` | `/habits/{id}` | troca o `name` | `200` |
| `DELETE` | `/habits/{id}` | exclui o hábito e as marcações dele | `200` |
| `GET` | `/days/{data}` | hábitos de um dia e se foram feitos; sem data, hoje | `200` |
| `PUT` | `/habits/{id}/log` | marca ou desmarca, com `date` e `completed` | `200` |
| `GET` | `/history/{ano}` | dias feitos de cada hábito no ano; sem ano, o atual | `200` |

Toda resposta tem `success`. Criar conta e entrar respondem assim, e `/account` traz o mesmo
`data`. Com `needs_onboarding`, o app abre as boas-vindas:

```json
{
  "success": true,
  "message": "Sua conta foi criada.",
  "token": "1|abc123",
  "data": { "id": 1, "name": "Ana", "email": "ana@example.com", "needs_onboarding": true }
}
```

Para entrar com GitHub ou Google, o app:

1. Cria um `verifier` aleatório, de 43 a 128 letras e números, e guarda.
2. Abre no navegador `/auth/github/redirect?challenge=...` (ou `google`), fora de `/api/v1`. O
   `challenge` é o SHA-256 do `verifier`, em base64url e sem `=`.
3. Recebe a volta em `habittracker://auth?code=...`, ou `?error=...&message=...`.
4. Envia o `code`, que vale um minuto, e o `verifier` para `/social-login`.

Um hábito vem dentro de `data`:

```json
{ "success": true, "data": { "id": 1, "name": "Ler", "created_at": "2027-01-01T22:30:00-03:00" } }
```

O dia traz o anterior e o próximo que podem ser abertos, ou `null`:

```json
{
  "success": true,
  "data": {
    "date": "2027-01-01",
    "previous_date": "2026-12-31",
    "next_date": null,
    "habits": [{ "id": 1, "name": "Ler", "created_at": "2026-12-20T08:00:00-03:00", "completed": true }]
  }
}
```

O histórico traz só os dias feitos. Um dia antes do `created_at` ainda não existia para o
hábito:

```json
{
  "success": true,
  "data": {
    "year": 2027,
    "years": [2025, 2026, 2027],
    "habits": [{ "id": 1, "name": "Ler", "created_at": "2026-12-20T08:00:00-03:00", "completed_dates": ["2027-01-01"] }]
  }
}
```

Erros têm `success: false` e `message`: `401` sem token válido, `403` hábito de outra pessoa, `404` não
existe, `422` dados recusados (com `errors` por campo) e `429` chamadas demais.

## Produção
Sessão em cookie, cache em arquivo e fila `sync`. Assim, só as páginas que leem hábitos acordam o banco, e não é preciso worker nem agendador.

Os e-mails saem pelo Resend, com `MAIL_MAILER=resend`, `RESEND_API_KEY` e `MAIL_FROM_ADDRESS` de um domínio verificado. Sem isso ninguém consegue criar conta.

Comando de deploy: `php artisan migrate --force`.
