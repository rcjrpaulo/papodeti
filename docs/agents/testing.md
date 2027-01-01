# Tests

PHPUnit 13 with in-memory SQLite. No test uses the network, `.env`, the local database or the front-end build:
`tests/TestCase.php` calls `withoutVite()`.

| Level | Folder | What it covers |
| --- | --- | --- |
| HTTP | `tests/Feature` | The whole route: login, validation, database, redirect, notice and screen text |
| Unit | `tests/Unit` | Relations, scopes, accessors and casts of the models |

## Commands

```bash
composer test                                  # everything
php artisan test --filter=ArticleTest          # one class or one test
composer test:coverage                         # everything, with coverage
```

## Coverage

Minimum of 99% (`--min=99` in `composer.json`). It includes `app/`, `routes/`, `database/factories` and `database/seeders`.
pcov only looks at `app/` if `pcov.directory` does not point to the root: the `papodeti-coverage` image and CI already do that.
Do not use `@codeCoverageIgnore` or remove a folder from `phpunit.xml` to pass.

The views are not part of the number. What protects them are the `Feature` tests, with `assertSee` of the text that matters.

## Conventions

- Names in English, with `#[Test]`: `it_is_possible_to_create_an_article_and_the_author_is_the_logged_in_user`.
- The text of the screens is checked in Portuguese, as the user reads it.
- `RefreshDatabase` in every class that touches the database; data comes from the factories.
- `ArticleFactory` and `CommentFactory` pick a random existing user (and article): create them before using the factories.
- Refused form: check the fields with errors (`assertSessionHasErrors`) and that the database did not change.
- Accepted form: check the redirect, the exact notice (`assertSessionHas('success', '...')`) and the database.
- `tests/Feature/AuthTest.php` checks that the routes require a login: a new route goes in there.
