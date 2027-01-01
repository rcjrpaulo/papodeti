# Database

SQLite at `database/database.sqlite` by default; MySQL through `.env`. The code has to work on both.

```
users 1--n articles 1--n comments n--1 users
articles n--n categories              (article_category table)
```

- `users`, `articles` and `categories` use `SoftDeletes`; `comments` does not.
- Deleting a user does not delete their articles and comments: the `user` relation starts to return null.
- The `exists` validation rule does not ignore soft-deleted records. Today it is possible to link an article to a deleted
  category by sending the id directly. It is a known limit; the screens only offer the active records.
- `Comment::userAdmin` and `userNotAdmin` are the same author filtered by `is_admin`: one of the two is always null.

## Changes

- A published migration is not edited: create another one (example: `2026_12_24_000000_add_uuid_to_failed_jobs_table.php`).
- When a table changes, change the factory, `#[Fillable]` and the seeder with it. `DatabaseSeederTest` checks the seeded content.
- `php artisan migrate:fresh --seed` erases the local database. Run it only when the person asks.
