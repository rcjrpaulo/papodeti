# AGENTS.md

Guide for coding agents in this repository. `CLAUDE.md` is a symbolic link to this file.

## Context

Papo de TI ("IT talk"): a panel with login to manage **articles**, **categories**, **comments** and **users**. It is a
study project from 2021 (Laravel 7), now on Laravel 13. The screens are Blade with Bootstrap, rendered on the server; there
is no API.

The business rules are in `README.md` ("Regras de negócio" section), each one with the file where it lives.

| File | When to read |
| --- | --- |
| `README.md` | Business rules, how to start the project and fixes already made |
| `docs/agents/architecture.md` | Before creating or moving code in `app/`, `routes/` or `resources/` |
| `docs/agents/testing.md` | Before writing or changing a test |
| `docs/agents/database.md` | Before touching a migration, model, factory or seeder |
| `docs/agents/skills/*.md` | When planning, implementing, reviewing, testing or simplifying the documentation |

## Language

Code, database, comments, tests, technical documentation and commits are in English; `README.md` is in Portuguese. Text that the user reads on the screens and in the
messages stays in Portuguese.

## Absolute constraints

1. **Validation lives in a Form Request** (`app/Http/Requests`), never in the controller. The controller only stores
   `$request->validated()`.
2. **The author of a new article or comment is always the logged-in user**, even if the form sends a `user_id`.
3. **Nobody deletes themselves.** The rule lives in `UserPolicy::delete`. The answer is to go back to the list with a notice,
   not a 403.
4. **Whoever registers never becomes an admin.** `RegisterController::create` only stores name, email and password.
5. **`is_admin` blocks nothing.** Do not start using it as a permission unless that is requested.
6. **Users, articles and categories are deleted with `SoftDeletes`; comments are really deleted.** That is why the author may
   come as null on the screen: use `$article->user->name ?? ''`.
7. **No extra layer on top of Eloquent**: no Repository, no Service that only forwards a call.
8. **Texts on the screens and in the messages do not change along with something else.** The tests check the exact text.

## Stack

PHP 8.4 or newer (Docker uses 8.6; coverage and CI, 8.5), Laravel 13, laravel/ui 4 (login screens), PHPUnit 13,
Pint 1, Larastan 3. Front end: Vite 8, Bootstrap 5.3, Sass 1. Node 22 or newer, only to compile. SQLite by default,
MySQL optional.

## Structure

```
app/Http/Controllers/        one controller per resource, plus the two that link article and category
app/Http/Controllers/Auth/   login, registration and password (traits from laravel/ui)
app/Http/Requests/           validation: <Resource><Action>Request
app/Policies/UserPolicy.php  who can delete which user
app/Models/                  relations, scopes and accessors
database/                    migrations, factories and seeders
resources/views/             one folder per resource; layouts/ has the skeleton, the notices and the errors
resources/sass, resources/js Bootstrap styles and the only line of JS (bootstrap import)
routes/web.php               every route
tests/                       Feature (routes) and Unit (models)
```

## Commands

| Command | What it does |
| --- | --- |
| `composer lint` | Checks the formatting (Pint) |
| `composer format` | Fixes the formatting |
| `composer analyse` | Larastan at the maximum level |
| `composer test` | All tests, on in-memory SQLite |
| `composer test:coverage` | Tests with coverage; fails below 99% |
| `npm run build` | Compiles CSS and JS into `public/build` |

Without PHP on the machine, prefix them with `.husky/with-php.sh` (`.husky/with-php.sh composer lint`): it uses the Docker
image `papodeti-coverage`. How to build the image is in `README.md`.

## Lint, formatting and hooks

- `pint.json`: `laravel` preset plus `declare(strict_types=1)` in every PHP file.
- `phpstan.neon.dist`: level `max`, no baseline and no ignored error. Relations carry the generic type in the PHPDoc.
- There is no ESLint: the project has no JavaScript of its own, only `import 'bootstrap'`. If logic shows up in
  `resources/js`, set ESLint up with it.
- Husky in `.husky/`. `.npmrc` has `ignore-scripts=true`, so the hooks are only enabled with `npm run prepare`:
  - `commit-msg`: Conventional Commits;
  - `pre-commit`: Pint on the PHP files of the commit;
  - `pre-push`: lint, analysis and coverage.

## Git and publishing

- Main branch: `master`. Work on a branch with a PR; CI (`.github/workflows/ci.yml`) runs on the PR.
- Commits in English, in the format `type(scope): description`.
- There is no automatic publishing: the project runs locally or through Docker.
- A formatting-only commit goes into `.git-blame-ignore-revs`.

## Security

- A new route goes into the `auth` group in `routes/web.php`. Only the start page and the ones from `Auth::routes()` are public.
- Every form has `@csrf`. In Blade, output uses `{{ }}`; `{!! !!}` is not used and should not be introduced.
- Passwords are always hashed and hidden (`#[Hidden]` on `User`). Writable fields are listed in `#[Fillable]`.
- `.env` is not versioned. The `APP_KEY` in `phpunit.xml` is used by the tests only.

## Definition of Done

- [ ] `composer lint`, `composer analyse` and `composer test:coverage` pass
- [ ] Screen or style changed: `npm run build` passes and the screen was opened in the browser
- [ ] Form tested with success, with a validation error and without a login
- [ ] New or changed rule described in `README.md`, with the file where it lives
