# Testes

PHPUnit 13 com SQLite em memória. Nenhum teste usa rede, `.env`, o banco local ou o build do front-end: `tests/TestCase.php`
chama `withoutVite()`.

| Nível | Pasta | O que cobre |
| --- | --- | --- |
| HTTP | `tests/Feature` | Rota inteira: login, validação, banco, redirecionamento, aviso e texto da tela |
| Unidade | `tests/Unit` | Relacionamentos, scopes, accessors e casts dos models |

## Comandos

```bash
composer test                                  # tudo
php artisan test --filter=ArticleTest          # uma classe ou um teste
composer test:coverage                         # tudo, com cobertura
```

## Cobertura

Mínimo de 99% (`--min=99` em `composer.json`). Entram `app/`, `routes/`, `database/factories` e `database/seeders`. O pcov
olha só para `app/` se `pcov.directory` não apontar para a raiz: a imagem `papodeti-cobertura` e a CI já fazem isso. Não
use `@codeCoverageIgnore` nem tire pasta do `phpunit.xml` para passar.

As views não entram no número. Quem as protege são os testes de `Feature`, com `assertSee` do texto que importa.

## Convenções

- Nome em português, com `#[Test]`: `deve_ser_possivel_criar_artigo_e_o_autor_e_o_usuario_logado`.
- `RefreshDatabase` em toda classe que toca o banco; dados pelas factories.
- `ArticleFactory` e `CommentFactory` sorteiam um usuário (e um artigo) que já exista: crie antes de usá-las.
- Formulário recusado: confira os campos com erro (`assertSessionHasErrors`) e que o banco não mudou.
- Formulário aceito: confira o redirecionamento, o aviso exato (`assertSessionHas('success', '...')`) e o banco.
- `tests/Feature/AuthTest.php` confere que as rotas exigem login: rota nova entra lá.
