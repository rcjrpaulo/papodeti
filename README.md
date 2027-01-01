# Papo de TI

[![CI](https://github.com/rcjrpaulo/papodeti/actions/workflows/ci.yml/badge.svg)](https://github.com/rcjrpaulo/papodeti/actions/workflows/ci.yml)

A Laravel study project, created in 2021: a simple panel, with login, to manage
**articles**, **categories**, **comments** and **users**. It was used to practice migrations,
factories, seeders, Eloquent relations (one-to-many and many-to-many), scopes,
accessors and tests (TDD). The name means "IT talk" and the interface is in Brazilian Portuguese.

In December 2026 the project was updated from Laravel 7 to the current versions of everything.

## Screens

Screenshots of the project running locally, with fictitious data.

<img src="docs/screenshots/articles.png" alt="List of articles with the actions of each one" width="800">

| New article | Categories | Comments |
| --- | --- | --- |
| <img src="docs/screenshots/new-article.png" alt="Form to create an article" height="300"> | <img src="docs/screenshots/categories.png" alt="List of categories" height="300"> | <img src="docs/screenshots/comments.png" alt="List of comments" height="300"> |

## Technical highlights

- **Idiomatic Laravel**: validation in Form Requests, "who can" in a Policy, filters in Eloquent scopes and controllers
  that only coordinate.
- **An upgrade across six Laravel versions** (7 to 13), from Laravel Mix to Vite and from Bootstrap 4 to 5.
- **Behavior tests**: each route is exercised with success, validation error and access without a login, on in-memory
  SQLite. Minimum coverage of 99%, required by CI.
- **Static analysis at the maximum level** (Larastan), no baseline, and `strict_types` in every file.

How the pieces fit together and why: [`docs/agents/architecture.md`](docs/agents/architecture.md).

## Stack

| What | Version |
| --- | --- |
| PHP | 8.6 |
| Laravel | 13 |
| laravel/ui (login and registration screens) | 4 |
| PHPUnit | 13 |
| Larastan (static analysis) | 3 |
| Vite + laravel-vite-plugin | 8 / 3 |
| Bootstrap | 5.3 |
| Sass | 1.x (Vite 8 and Bootstrap 5 do not accept Sass 2 yet) |
| Node (only to compile the front end) | 22 or newer |
| Database | SQLite (default) or MySQL |

## How to run with Docker

PHP and Composer do not need to be installed, only Docker. The `Dockerfile` builds an image with
PHP 8.6, the extensions Laravel needs and Composer.

```bash
# 1. Image with PHP and Composer
docker build -t papodeti .

# 2. PHP dependencies and configuration
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti composer install
cp .env.example .env
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti php artisan key:generate

# 3. Database (SQLite at database/database.sqlite) with sample data
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti php artisan migrate:fresh --seed

# 4. Front end (CSS and JS in public/build)
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app -w /app node:24-alpine sh -c "npm ci && npm run build"

# 5. Server at http://localhost:8000
docker run --cpus=2 --memory=2g --rm -p 8000:8000 -v "$PWD":/app papodeti
```

Sample login created by the seed: `admin@admin.com`, password `admin`.

## How to run without Docker

It needs PHP 8.4 or newer (with the `mbstring` and `pdo_sqlite` extensions), Composer and Node 22
or newer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm ci
npm run build
php artisan serve
```

To work on the front end with automatic reload, run `npm run dev` along with `php artisan serve`.

To use MySQL instead of SQLite, change the `DB_*` variables in `.env` (the Docker image already
has the `pdo_mysql` extension).

## Tests

The tests use in-memory SQLite and do not depend on the front-end build.

```bash
# with Docker
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti php artisan test

# without Docker
php artisan test
```

### Coverage

`composer test:coverage` runs the tests measuring coverage and **fails if it is below 99%**.
It counts `app/`, `routes/`, `database/factories` and `database/seeders`. `config/`, `bootstrap/`,
the migrations and the screens (Blade) are left out, because they have no project rules in PHP.

It needs the pcov or Xdebug extension. With Docker, `Dockerfile.coverage` already brings pcov (on PHP 8.5,
because pcov has no stable version for PHP 8.6 yet):

```bash
docker build -t papodeti-coverage -f Dockerfile.coverage .
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti-coverage
```

Without Docker, with pcov, point `pcov.directory` in `php.ini` to the project folder (by default it
only looks at `app/`) and run `composer test:coverage`. To see the PHPUnit report with classes,
methods and lines: `vendor/bin/phpunit --coverage-text`.

## Development

| Command | What it does |
| --- | --- |
| `composer lint` | Checks the formatting |
| `composer format` | Fixes the formatting |
| `composer analyse` | Static analysis with Larastan, at the maximum level |
| `composer test:coverage` | Tests with a minimum coverage of 99% |
| `npm run build` | Compiles the front end |

Enable the Git hooks once, after cloning (`.npmrc` does not let npm do it by itself):

```bash
npm ci && npm run prepare
```

They check the commit message (Conventional Commits), the formatting of the changed files and, on
push, lint, analysis and coverage. Without PHP on the machine, the hooks use the Docker image
`papodeti-coverage` built above. The same goes for the Composer commands:
`.husky/with-php.sh composer lint`.

Architecture, test conventions and rules for contributors (people and AI agents):
[`AGENTS.md`](AGENTS.md).

## Business rules

Each rule points to the file where it is in the code.

### Access

- The start page, the login, the registration and "forgot my password" are public. Everything else requires
  a login; without one, the person is sent to `/login` (`routes/web.php`).
- Anyone can register. Required name (up to 255 characters), valid email that does not exist
  yet, password with at least 8 characters and typed twice
  (`app/Http/Controllers/Auth/RegisterController.php`).
- Whoever registers never comes in as an admin: registration only stores name, email and password, and `is_admin`
  is born false (`RegisterController::create` and the `users` migration).
- After the login the person always goes to `/home` (`LoginController::authenticated`). After
  5 wrong passwords in a row, the login is blocked for 1 minute (`laravel/ui` default).
- There are no permission levels. Any logged-in user sees, creates, edits and deletes everything. The
  `is_admin` field is just a piece of information about the user and blocks nothing. The only Policy is the one that prevents
  deleting yourself.
- Email confirmation is not enabled (`Auth::routes()` without the `verify` option).

### Users

- The panel does not create users: `/users/create` and `POST /users` only send the person back to the previous
  screen. New users only come through registration (`UserController::create` and `store`).
- To edit: required name; required email, valid and not belonging to another user (they may
  keep their own); required admin field (`app/Http/Requests/UserUpdateRequest.php`). That screen
  does not change the password.
- Nobody deletes themselves (`app/Policies/UserPolicy.php`).
- Deleting a user is a soft delete (`SoftDeletes` in `app/Models/User.php`): they disappear from the lists,
  can no longer log in, and their articles and comments remain, with a blank author.
- `User::admin()` and `User::notAdmin()` filter who is and who is not an admin.
- The password is stored hashed and never appears when the user becomes an array or JSON.
- A user has many comments (`User::comments`).

### Articles

- Title and content are required (`app/Http/Requests/ArticleStoreRequest.php`). The author is always the logged-in user, even if the form
  sends another one (`ArticleController::store`).
- On update, what is sent cannot be empty. The author can be changed, as long as the user
  exists (`app/Http/Requests/ArticleUpdateRequest.php`).
- Deleting an article is a soft delete; its comments remain (`app/Models/Article.php`).
- An article belongs to a user, has many comments and many categories (`article_category`
  table).
- `$article->uppercase_title` returns the title in upper case.

### Categories

- Required name (`CategoryStoreRequest` and `CategoryUpdateRequest`, in `app/Http/Requests`).
- Deleting a category is a soft delete; it disappears from the lists and from the categories of the articles
  (`app/Models/Category.php`).
- Articles and categories are linked in both directions: "categories of the article"
  (`ArticleCategoryController`) and "articles of the category" (`CategoryArticleController`). Saving
  replaces the whole list with what is checked; with nothing checked, every link is removed. Only
  articles and categories that exist are accepted.

### Comments

- Text and article are required, and the article has to exist
  (`app/Http/Requests/CommentStoreRequest.php`). The author is always the logged-in user
  (`CommentController::store`).
- On update the text, the article and the author can be changed, as long as they exist
  (`app/Http/Requests/CommentUpdateRequest.php`).
- Deleting a comment really deletes it, with no soft delete (`app/Models/Comment.php`).
- The list shows only the first 30 characters of each comment
  (`resources/views/comments/index.blade.php`).
- `$comment->userAdmin` returns the author only if they are an admin; `$comment->userNotAdmin`, only if they are not.

### Sample data

The seed (`database/seeders`) creates the admin `admin@admin.com`, 11 more users (all with the password
`admin`), 30 categories, 200 articles with up to two categories each and 300 comments.

## Fixes made in the December 2026 review

- Editing a user without changing the email failed with "email already exists". Now their own email is accepted.
- Submitting an article, category or comment form with an empty field, or linking an article to a
  category that does not exist, gave a 500 error. Now it goes back to the form with the error message.
- The forms started to show the validation errors (before, the screen came back without saying anything).
- The article details and edit screens showed the title in the "Autor" (author) field. Now they show the
  name of the author.
- The login did not change the session identifier nor reset the count of wrong passwords. Now it does
  both and still leads to `/home`.

## Structure

- `app/Models`: `User`, `Article`, `Category` and `Comment`.
- `app/Http/Controllers`: one controller per resource, plus the two that link articles and categories.
- `app/Http/Requests`: the validation of each form.
- `app/Policies`: who can delete a user.
- `routes/web.php`: every route; apart from the start page and the login, everything requires a logged-in user.
- `database/`: migrations, factories and seeders.
- `resources/views`: Blade screens with Bootstrap.
- `tests/Feature`: tests of each route. `tests/Unit`: tests of the models.
