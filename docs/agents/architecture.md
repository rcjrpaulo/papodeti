# Arquitetura

MVC do Laravel com telas no servidor. O framework já dá as camadas, e o projeto não cria outras.

```
rota (routes/web.php)
  -> middleware auth
    -> Form Request (valida; se falhar, volta para o formulário com os erros)
      -> controller (coordena; pergunta à Policy quando a ação depende de quem pede)
        -> model Eloquent (dados, relacionamentos, scopes)
      -> view Blade, ou redirecionamento com aviso
```

O model não conhece HTTP. A view recebe os dados prontos: relacionamento usado na tela é carregado no controller com
`with()` ou `load()`.

## Onde colocar cada coisa

| Preciso de | Vai em | Exemplo real |
| --- | --- | --- |
| Validar formulário | `app/Http/Requests/<Recurso><Ação>Request.php` | `ArticleStoreRequest`, `CommentUpdateRequest` |
| Regra "quem pode" | Policy | `UserPolicy::delete`, consultada por `Gate::denies` em `UserController::destroy` |
| Filtro reutilizável | Scope no model | `User::admin()`, `User::notAdmin()` |
| Valor derivado | Accessor no model | `$article->titulo_maiusculo` |
| Relacionamento | Model | `Article::categories`, `Comment::userAdmin` |
| Aviso depois de salvar | `redirect()->route(...)->with('success', '...')` | Mostrado por `layouts/message.blade.php` |
| Lista de erros do formulário | `@include('layouts.errors')` | Todas as telas de criação e edição |

Controller tem os métodos REST e poucas linhas. Classe de ação ou serviço só quando aparecer uma regra que envolva mais
de um model; hoje nenhuma pede isso.

## Decisões que valem saber

- **Validação de criação e de edição são classes separadas.** Na criação os campos são obrigatórios; na edição usam
  `sometimes`, porque o que não é enviado fica como estava.
- **Ligar artigos e categorias tem dois controllers**, um para cada lado: `ArticleCategoryController` (categorias do
  artigo) e `CategoryArticleController` (artigos da categoria). Os dois usam `sync`, que troca a lista inteira.
- **`Gate::denies` em vez de `authorize`** ao apagar usuário: `authorize` responderia 403, e a regra pede voltar para a
  lista com um aviso.
- **`Model::preventLazyLoading`** em `AppServiceProvider`: fora de produção, relacionamento carregado um a um dentro de uma
  lista vira erro. Carregue antes, no controller.
- **Controllers de `Auth/`** são os do `laravel/ui`. O comportamento vem dos traits do pacote; só mude o que for do
  projeto, como `LoginController::authenticated`, que leva sempre para `/home`.
- **`UserController::create` e `store`** só devolvem a pessoa para a tela anterior: usuário novo nasce pelo cadastro.

## Criar um recurso novo

Migration, model e factory; `<Recurso>StoreRequest` e `<Recurso>UpdateRequest`; controller de recurso; rota dentro do
grupo `auth`; pasta de views seguindo `resources/views/categories`; teste em `tests/Feature`; regras no `README.md`.

## Referências

Documentação oficial consultada para as decisões acima:

- Laravel 13: [estrutura de pastas](https://laravel.com/docs/13.x/structure),
  [validação e Form Requests](https://laravel.com/docs/13.x/validation#form-request-validation),
  [autorização](https://laravel.com/docs/13.x/authorization),
  [carregamento de relacionamentos](https://laravel.com/docs/13.x/eloquent-relationships#preventing-lazy-loading),
  [testes HTTP](https://laravel.com/docs/13.x/http-tests)
- Ferramentas: [Pint](https://laravel.com/docs/13.x/pint), [Larastan](https://github.com/larastan/larastan),
  [cobertura no PHPUnit](https://docs.phpunit.de/en/13.1/code-coverage.html)
