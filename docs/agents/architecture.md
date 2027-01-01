# Architecture

Laravel MVC with server-side screens. The framework already provides the layers, and the project does not create others.

```
route (routes/web.php)
  -> auth middleware
    -> Form Request (validates; on failure, goes back to the form with the errors)
      -> controller (coordinates; asks the Policy when the action depends on who is asking)
        -> Eloquent model (data, relations, scopes)
      -> Blade view, or redirect with a notice
```

The model knows nothing about HTTP. The view receives the data ready: a relation used on the screen is loaded in the
controller with `with()` or `load()`.

## Where each thing goes

| I need | Goes in | Real example |
| --- | --- | --- |
| To validate a form | `app/Http/Requests/<Resource><Action>Request.php` | `ArticleStoreRequest`, `CommentUpdateRequest` |
| A "who can" rule | Policy | `UserPolicy::delete`, queried through `Gate::denies` in `UserController::destroy` |
| A reusable filter | Model scope | `User::admin()`, `User::notAdmin()` |
| A derived value | Model accessor | `$article->uppercase_title` |
| A relation | Model | `Article::categories`, `Comment::userAdmin` |
| A notice after saving | `redirect()->route(...)->with('success', '...')` | Shown by `layouts/message.blade.php` |
| The list of form errors | `@include('layouts.errors')` | Every create and edit screen |

Controllers have the REST methods and few lines. An action or service class only when a rule involving more than one model
shows up; no rule needs it today.

## Decisions worth knowing

- **Create and update validation are separate classes.** On create the fields are required; on update they use
  `sometimes`, because what is not sent stays as it was.
- **Linking articles and categories has two controllers**, one for each side: `ArticleCategoryController` (categories of the
  article) and `CategoryArticleController` (articles of the category). Both use `sync`, which replaces the whole list.
- **`Gate::denies` instead of `authorize`** when deleting a user: `authorize` would answer 403, and the rule asks to go back to
  the list with a notice.
- **`Model::preventLazyLoading`** in `AppServiceProvider`: outside production, loading a relation one by one inside a list
  raises an error. Load it beforehand, in the controller.
- **The `Auth/` controllers** are the ones from `laravel/ui`. The behavior comes from the package traits; change only what
  belongs to the project, such as `LoginController::authenticated`, which always leads to `/home`.
- **`UserController::create` and `store`** only send the person back to the previous screen: a new user is born through
  registration.

## Creating a new resource

Migration, model and factory; `<Resource>StoreRequest` and `<Resource>UpdateRequest`; resource controller; route inside the
`auth` group; views folder following `resources/views/categories`; test in `tests/Feature`; rules in `README.md`.

## References

Official documentation consulted for the decisions above:

- Laravel 13: [directory structure](https://laravel.com/docs/13.x/structure),
  [validation and Form Requests](https://laravel.com/docs/13.x/validation#form-request-validation),
  [authorization](https://laravel.com/docs/13.x/authorization),
  [loading relations](https://laravel.com/docs/13.x/eloquent-relationships#preventing-lazy-loading),
  [HTTP tests](https://laravel.com/docs/13.x/http-tests)
- Tools: [Pint](https://laravel.com/docs/13.x/pint), [Larastan](https://github.com/larastan/larastan),
  [PHPUnit coverage](https://docs.phpunit.de/en/13.1/code-coverage.html)
