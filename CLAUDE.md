# CLAUDE.md — Habit Tracker

## What it is

Habit tracker: a person creates habits, marks them as done each day and sees the
year in a grid. Delivery order, one phase at a time:

1. Improve the web app (MVP: the basics, done well): done
2. API, in this same project: done
3. Native iOS app, in its own repository: next

## Stack

- PHP 8.6 / Laravel 13, Blade, Tailwind v4, plain JavaScript (Vite)
- Sanctum (API tokens), Socialite (GitHub and Google login), Resend (email)
- PostgreSQL 17+; tests on SQLite in-memory
- Pest (tests) / Pint (code style, Laravel preset)
- Hosted on Laravel Cloud

Setup, tests and deploy are explained in `README.md`.

## Commands

- `composer dev` — server and Vite
- `composer test` — the whole suite
- `vendor/bin/pint <files>` — code style, only on the files you touched
- `npm run build` — production assets

Real env vars override `phpunit.xml`, and the suite wipes its database: never run
it with `DB_*` exported.

## Decisions

- **Propose before building anything structural:** a new package, a new table or
  column, a new module. Present a recommendation and wait for the answer. Small
  changes inside an agreed plan go ahead.
- **What the owner says becomes a rule.** A standard, a correction or something
  that made us redo work goes into this file in the same PR, without waiting to
  be asked. Record what holds for future work, not one-off choices.
- **Stay with Blade and small JavaScript.** No Vue, React or Livewire.
- **Keep it simple.** No layer, abstraction or setting before a real need.

## Releases

A release is one improvement, complete everywhere the person uses the product:

1. **Site on a computer**
2. **Site on a phone**
3. **API**
4. **iOS app**, in its own repository

- **Plan the four before writing code,** whichever one the request talks about. When one
  does not apply, say why in the PR. Never leave it out in silence.
- **The first three go out together.** They can be separate small PRs to `develop`, and
  `develop` only goes to `main` when all of them are there. An improvement never waits
  half done in `develop`.
- **The app comes right after the server,** never before: it needs the API in production
  and the review of the App Store. Open its issue in the same release.
- **Once the app is published, the API only grows.** Old versions stay installed: add
  fields and routes, and never rename, remove or change the meaning of one. What breaks an
  old app goes to `/api/v2`.
- **The PR to `main` has one line for each of the four,** with what changed or why nothing
  did.

## Architecture

- **Thin controllers:** validate in a Form Request, authorize with a Policy, answer.
- **Logic used by both the site and the API lives in one Action** (`app/Actions`),
  never copied between controllers. Create the folder with the first one.
- **Every query starts from the user** (`$user->habits()`), and every route that
  receives a habit authorizes it. Hiding a button is never the gate.
- Use `$request->validated()`, never `$request->all()`.
- **API:** routes under `/api/v1`, answers through API Resources, lists with an
  explicit order. Writes are safe to repeat: send the wanted state ("done on this
  date"), not "toggle". Authorize in the route (`->can()`), so it comes before the
  validation. Route names start with `api.`, or they replace the ones of the site.
  Every answer has `success`, added by `AddSuccessToApi` and never by hand, so no empty
  `204`. Every signed-in route has `throttle:api`.
  A token ends after 90 days without use, never while the person uses the app. The README lists the routes.
- **Dates:** `completed_at` is a date without time, one row per habit and day. The
  app timezone is `America/Sao_Paulo`.
- **A habit exists from the day it was created** (`Habit::isOpenOn`): it does not appear
  and cannot be marked before that. Days up to `Habit::DAYS_BACK` can be marked; older
  ones belong to the future calendar.

- **Nobody gets an account without proving the email.** Email, code, password: the same steps
  (`SendEmailCode`, `CheckEmailCode`, `SavePassword`) create an account and change a
  forgotten password. The social login also proves it. An account from before, with an empty
  `email_verified_at`, loses the old password and tokens when its owner proves the email
  (`User::takeOver`).
- **The social login of the app** starts in the browser and comes back to
  `habittracker://auth` with a code that needs the verifier of the phone (`AppLoginCode`).
  Never put a token in an address.
- **Before the right code, never say if an email has an account.**
- **The codes live in the database,** not in the cache: in production it is a file, and a
  deploy erases it.

- **The onboarding** opens from "Hoje" while `User::needsOnboarding()`. It can be done
  again from the account: it only adds habits, never removes. No tour library.

## Conventions

### Language

- Code, comments, test names and commits in English
- Everything the user reads in Brazilian Portuguese, with simple words

### Code style

- `declare(strict_types=1)` in new PHP files
- Type declarations on parameters, return types and properties
- Strict comparison only (`===`, `!==`)
- Import classes with `use`, never inline full names
- Comments explain why, not what

### Migrations

- Create them with `php artisan make:migration`; never edit or rename one that
  already ran
- They must work on Postgres and on SQLite

### Frontend

- Pieces used more than once become a Blade component in `resources/views/components`
- Tailwind first; plain CSS only for what utilities cannot express
- One small file per behavior in `resources/js`, connected by `data-*` attributes
- Prefer the native element (`<dialog>`, `<details>`) to a library
- In a component attribute, pass user text with `:title="$name"`: `title="{{ $name }}"`
  escapes it twice

## UX

Every interaction must feel right, even when the task does not ask for it. Before
delivering, use the screen as a person would, on desktop and on a phone.

**Think critically before delivering.** Look for what the request did not say: a new
account, something created today, old or incomplete data, an empty list, the turn of
the day, a slow connection, two clicks. Handle the case or raise it, never wait for the
owner to find it.

- **Dialogs** use `confirm-dialog`. They close with "Cancelar", with Esc and with a
  click outside. They open with no button highlighted, and give the focus back to
  what opened them.
- **The header has one style:** same height (44px), same borders and outline icons of
  the same family. Only the main action of the page stays on it; the account, GitHub
  and sign out live in `account-menu`. The logo is the flame of the
  favicon with smooth lines (`icons.flame`): the pixel one looks jagged at this size.
- **Menus** use `<details data-menu>`. They close with Esc, with a click outside and
  when the focus leaves.
- **Destructive actions always ask first** and say what will be lost. Deleting the
  account also asks for the email, never the password: accounts from the social login
  do not know theirs.
- **Frequent actions answer at once,** without reloading the page. When the server
  refuses, the screen goes back and says why.
- **A saved action confirms with a toast** (`showToast`), one at a time, never over
  the menu.
- **What is clicked many times in a row never moves:** arrows and lists keep their
  place when the text beside them changes.
- **The whole item is clickable,** not only its checkbox or icon.
- **Interactive elements show it:** `cursor-pointer` and a hover state.
- **Everything works with the keyboard.** A button with only an icon has an
  `aria-label`.
- **The focus outline is only for the keyboard** (`:focus-visible`). A mouse click
  never leaves an item highlighted.
- **On a phone the menu is the `tab-bar`,** always at the bottom; on larger screens, the
  `navbar`. Everything to touch is at least 44px high, except links inside a sentence.
- **Every form screen has a way back** ("Cancelar"), keeps what was typed after an error
  and goes back to the list the person came from.
- **Text fields use `x-field`** (label, error and `id` together), with `autocomplete`, so
  the phone can fill them in.
- **No hover on a touch screen:** in plain CSS, put it inside `@media (hover: hover)`.
- **Long text never breaks the layout.** Check at 375px.
- **Empty screens say what to do next.**
- **Done looks like a win, never like something disabled:** filled with orange, the
  color of a done day in the history, with a black line over the name. No faded text.
- **Not done is only for a day that could have been done.** In the history, a day before
  the habit existed is striped and a future day is an empty outline. Every state has its
  own shape, not only a color, and is named in the legend and in the `title`.
- **A wide grid opens on the most recent day** on a phone, not on January.
- **The emails do not copy the site:** white card, system font and a little orange, with the
  flame always beside the name. Images go inside the email, as PNG.
- **When a new visual is uncertain, show three options** before choosing one.
- **Keep the visual identity:** orange, black borders and hard shadows
  (`habit-shadow-lg`, `habit-btn`).

## Security

The repository is public: no secret, real user data or internal address in code,
tests, issues or PRs.

- Every form that authenticates, creates an account or sends an e-mail has a named
  rate limiter in `AppServiceProvider`
- Errors never show how the system works
- Secrets live only in `.env`; `.env.example` has names and safe defaults

## Tests

- Every feature and every fix comes with a test, in Pest with `test()`
- Cover the access to another person's habit on every new route
- No Postgres-only SQL: the suite runs on SQLite
- What only the browser shows (focus, dialogs, layout) is checked in the browser
  before the PR

## Git workflow

- `main` is production. Branch from `develop`, and PRs target `develop`
- Improvements go to `main` together, in one PR from `develop`, to spend fewer deploys
- GitHub closes issues only from PRs to `main`: list every `Closes #n` there
- Small PRs, one subject each

### Commits

- Conventional Commits in English: `type(scope): description`
- Subject line only: no body and no `Co-Authored-By`

### Pull requests

- Title `[FEAT] ...` or `[FIX] ...` in English; description in Portuguese, with
  `## Resumo`: what changed for who uses the product, and the tests
- **Nothing about our own production:** no hosting setup, variables already configured,
  pending steps or state of the server. Tell the owner in the conversation instead
- No "Generated with" footer
- After opening one, run the branch locally on a disposable database with
  `migrate:fresh --seed`, and open the changed screen in the browser, signed in
  with the user of `UserSeeder`
