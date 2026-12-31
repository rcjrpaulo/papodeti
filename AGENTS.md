# AGENTS.md

Guia para agentes de código neste repositório. `CLAUDE.md` é um link simbólico para este arquivo.

## Contexto

Papo de TI: painel com login para cadastrar **artigos**, **categorias**, **comentários** e **usuários**. É um projeto de
estudo de 2021 (Laravel 7), hoje em Laravel 13. As telas são Blade com Bootstrap, renderizadas no servidor; não há API.

As regras de negócio estão no `README.md` (seção "Regras de negócio"), cada uma com o arquivo onde mora.

| Arquivo | Quando ler |
| --- | --- |
| `README.md` | Regras de negócio, como subir o projeto e correções já feitas |
| `docs/agents/architecture.md` | Antes de criar ou mover código em `app/`, `routes/` ou `resources/` |
| `docs/agents/testing.md` | Antes de escrever ou mudar teste |
| `docs/agents/database.md` | Antes de mexer em migration, model, factory ou seeder |
| `docs/agents/skills/*.md` | Ao planejar, implementar, revisar, testar ou simplificar a documentação |

## Restrições absolutas

1. **Validação fica em Form Request** (`app/Http/Requests`), nunca no controller. O controller grava só
   `$request->validated()`.
2. **O autor de artigo e comentário novo é sempre o usuário logado**, mesmo que o formulário mande `user_id`.
3. **Ninguém apaga a si mesmo.** A regra mora em `UserPolicy::delete`. A resposta é voltar para a lista com aviso, não 403.
4. **Quem se cadastra nunca vira admin.** `RegisterController::create` grava só nome, e-mail e senha.
5. **`is_admin` não bloqueia nada.** Não passe a usá-lo como permissão sem que isso seja pedido.
6. **Usuário, artigo e categoria são apagados com `SoftDeletes`; comentário é apagado de verdade.** Por isso o autor pode
   vir nulo na tela: use `$article->user->name ?? ''`.
7. **Sem camada extra sobre o Eloquent**: nada de Repository, nem Service que só repassa chamada.
8. **Textos das telas e das mensagens não mudam de carona.** Os testes conferem o texto exato.

## Stack

PHP 8.4 ou mais novo (Docker usa 8.6; cobertura e CI, 8.5), Laravel 13, laravel/ui 4 (telas de login), PHPUnit 13,
Pint 1, Larastan 3. Front-end: Vite 8, Bootstrap 5.3, Sass 1. Node 22 ou mais novo, só para compilar. SQLite por padrão,
MySQL opcional.

## Estrutura

```
app/Http/Controllers/        um controller por recurso, mais os dois que ligam artigo e categoria
app/Http/Controllers/Auth/   login, cadastro e senha (traits do laravel/ui)
app/Http/Requests/           validação: <Recurso><Ação>Request
app/Policies/UserPolicy.php  quem pode apagar qual usuário
app/Models/                  relacionamentos, scopes e accessors
database/                    migrations, factories e seeders
resources/views/             uma pasta por recurso; layouts/ tem o esqueleto, os avisos e os erros
resources/sass, resources/js estilos do Bootstrap e a única linha de JS (import do bootstrap)
routes/web.php               todas as rotas
tests/                       Feature (rotas) e Unit (models)
```

## Comandos

| Comando | O que faz |
| --- | --- |
| `composer lint` | Confere a formatação (Pint) |
| `composer format` | Corrige a formatação |
| `composer analyse` | Larastan no nível máximo |
| `composer test` | Todos os testes, em SQLite na memória |
| `composer test:coverage` | Testes com cobertura; falha abaixo de 99% |
| `npm run build` | Compila CSS e JS em `public/build` |

Sem PHP na máquina, ponha `.husky/com-php.sh` na frente (`.husky/com-php.sh composer lint`): ele usa a imagem Docker
`papodeti-cobertura`. A criação da imagem está no `README.md`.

## Lint, formatação e hooks

- `pint.json`: preset `laravel` mais `declare(strict_types=1)` em todo arquivo PHP.
- `phpstan.neon.dist`: nível `max`, sem baseline e sem erro ignorado. Relacionamento leva o tipo genérico no PHPDoc.
- Não há ESLint: o projeto não tem JavaScript próprio, só `import 'bootstrap'`. Se aparecer lógica em `resources/js`,
  configure o ESLint junto.
- Husky em `.husky/`. O `.npmrc` tem `ignore-scripts=true`, então os hooks só ligam com `npm run prepare`:
  - `commit-msg`: Conventional Commits;
  - `pre-commit`: Pint nos arquivos PHP do commit;
  - `pre-push`: lint, análise e cobertura.

## Git e publicação

- Branch principal: `master`. Trabalhe em branch com PR; a CI (`.github/workflows/ci.yml`) roda no PR.
- Commits em português, no formato `tipo(escopo): descrição`.
- Não há publicação automática: o projeto é executado localmente ou por Docker.
- Commit só de formatação entra em `.git-blame-ignore-revs`.

## Segurança

- Rota nova entra no grupo `auth` de `routes/web.php`. Públicas são só a página inicial e as de `Auth::routes()`.
- Todo formulário tem `@csrf`. Na Blade, saída com `{{ }}`; `{!! !!}` não é usado e não deve entrar.
- Senha sempre com hash e escondida (`#[Hidden]` em `User`). Campos graváveis são listados em `#[Fillable]`.
- `.env` não é versionado. A `APP_KEY` de `phpunit.xml` serve só para os testes.

## Definition of Done

- [ ] `composer lint`, `composer analyse` e `composer test:coverage` passam
- [ ] Mudou tela ou estilo: `npm run build` passa e a tela foi aberta no navegador
- [ ] Formulário testado com sucesso, com erro de validação e sem login
- [ ] Regra nova ou alterada descrita no `README.md`, com o arquivo onde mora
