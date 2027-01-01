# Papo de TI

[![CI](https://github.com/rcjrpaulo/papodeti/actions/workflows/ci.yml/badge.svg)](https://github.com/rcjrpaulo/papodeti/actions/workflows/ci.yml)

Projeto de estudo em Laravel, criado em 2021: um painel simples, com login, para cadastrar
**artigos**, **categorias**, **comentários** e **usuários**. Serviu para praticar migrations,
factories, seeders, relacionamentos do Eloquent (um-para-muitos e muitos-para-muitos), scopes,
accessors e testes (TDD).

Em dezembro de 2026 o projeto foi atualizado do Laravel 7 para as versões atuais de tudo.

## Telas

Prints do projeto rodando localmente, com dados fictícios.

<img src="docs/screenshots/articles.png" alt="Lista de artigos com as ações de cada um" width="800">

| Novo artigo | Categorias | Comentários |
| --- | --- | --- |
| <img src="docs/screenshots/new-article.png" alt="Formulário de criação de artigo" height="300"> | <img src="docs/screenshots/categories.png" alt="Lista de categorias" height="300"> | <img src="docs/screenshots/comments.png" alt="Lista de comentários" height="300"> |

## Destaques técnicos

- **Laravel idiomático**: validação em Form Requests, "quem pode" em Policy, filtros em scopes do Eloquent e controllers
  que só coordenam.
- **Atualização de seis versões do Laravel** (7 para 13), de Laravel Mix para Vite e de Bootstrap 4 para 5.
- **Testes de comportamento**: cada rota é exercitada com sucesso, erro de validação e acesso sem login, em SQLite na
  memória. Cobertura mínima de 99%, exigida pela CI.
- **Análise estática no nível máximo** (Larastan), sem baseline, e `strict_types` em todos os arquivos.

Como as peças se encaixam e por quê: [`docs/agents/architecture.md`](docs/agents/architecture.md).

## Stack

| O quê | Versão |
| --- | --- |
| PHP | 8.6 |
| Laravel | 13 |
| laravel/ui (telas de login e cadastro) | 4 |
| PHPUnit | 13 |
| Larastan (análise estática) | 3 |
| Vite + laravel-vite-plugin | 8 / 3 |
| Bootstrap | 5.3 |
| Sass | 1.x (o Vite 8 e o Bootstrap 5 ainda não aceitam o Sass 2) |
| Node (só para compilar o front-end) | 22 ou mais novo |
| Banco de dados | SQLite (padrão) ou MySQL |

## Como rodar com Docker

Não precisa ter PHP nem Composer instalados, só o Docker. O `Dockerfile` monta uma imagem com
PHP 8.6, as extensões que o Laravel precisa e o Composer.

```bash
# 1. Imagem com PHP e Composer
docker build -t papodeti .

# 2. Dependências do PHP e configuração
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti composer install
cp .env.example .env
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti php artisan key:generate

# 3. Banco (SQLite em database/database.sqlite) com dados de exemplo
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti php artisan migrate:fresh --seed

# 4. Front-end (CSS e JS em public/build)
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app -w /app node:24-alpine sh -c "npm ci && npm run build"

# 5. Servidor em http://localhost:8000
docker run --cpus=2 --memory=2g --rm -p 8000:8000 -v "$PWD":/app papodeti
```

Login de exemplo criado pelo seed: `admin@admin.com`, senha `admin`.

## Como rodar sem Docker

Precisa de PHP 8.4 ou mais novo (com as extensões `mbstring` e `pdo_sqlite`), Composer e Node 22
ou mais novo.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm ci
npm run build
php artisan serve
```

Para mexer no front-end com recarga automática, rode `npm run dev` junto com o `php artisan serve`.

Para usar MySQL no lugar do SQLite, troque as variáveis `DB_*` no `.env` (a imagem do Docker já
tem a extensão `pdo_mysql`).

## Testes

Os testes usam SQLite em memória e não dependem do build do front-end.

```bash
# com Docker
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti php artisan test

# sem Docker
php artisan test
```

### Cobertura

`composer test:coverage` roda os testes medindo a cobertura e **falha se ela ficar abaixo de 99%**.
Entram na conta `app/`, `routes/`, `database/factories` e `database/seeders`. Ficam de fora
`config/`, `bootstrap/`, as migrations e as telas (Blade), que não têm regra do projeto em PHP.

Precisa da extensão pcov ou Xdebug. Com Docker, o `Dockerfile.coverage` já traz o pcov (em PHP 8.5,
porque o pcov ainda não tem versão estável para o PHP 8.6):

```bash
docker build -t papodeti-coverage -f Dockerfile.coverage .
docker run --cpus=2 --memory=2g --rm -v "$PWD":/app papodeti-coverage
```

Sem Docker, com pcov, aponte o `pcov.directory` do `php.ini` para a pasta do projeto (o padrão dele
olha só para `app/`) e rode `composer test:coverage`. Para ver o relatório do PHPUnit com classes,
métodos e linhas: `vendor/bin/phpunit --coverage-text`.

## Desenvolvimento

| Comando | O que faz |
| --- | --- |
| `composer lint` | Confere a formatação |
| `composer format` | Corrige a formatação |
| `composer analyse` | Análise estática com Larastan, no nível máximo |
| `composer test:coverage` | Testes com cobertura mínima de 99% |
| `npm run build` | Compila o front-end |

Ligue os hooks do Git uma vez, depois de clonar (o `.npmrc` não deixa o npm fazer isso sozinho):

```bash
npm ci && npm run prepare
```

Eles conferem a mensagem do commit (Conventional Commits), a formatação dos arquivos alterados e, no
push, lint, análise e cobertura. Sem PHP na máquina, os hooks usam a imagem Docker
`papodeti-coverage` criada acima. O mesmo vale para os comandos do Composer:
`.husky/with-php.sh composer lint`.

Arquitetura, convenções de teste e regras para quem contribui (pessoas e agentes de IA):
[`AGENTS.md`](AGENTS.md).

## Regras de negócio

Cada regra aponta para o arquivo onde ela está no código.

### Acesso

- A página inicial, o login, o cadastro e o "esqueci minha senha" são públicos. Todo o resto exige
  login; sem login, a pessoa é mandada para `/login` (`routes/web.php`).
- Qualquer pessoa pode se cadastrar. Nome obrigatório (até 255 letras), e-mail válido e que ainda não
  exista, senha com pelo menos 8 caracteres e digitada duas vezes
  (`app/Http/Controllers/Auth/RegisterController.php`).
- Quem se cadastra nunca entra como admin: o cadastro só grava nome, e-mail e senha, e `is_admin`
  nasce falso (`RegisterController::create` e a migration de `users`).
- Depois do login a pessoa vai sempre para `/home` (`LoginController::authenticated`). Depois de
  5 senhas erradas seguidas, o login fica bloqueado por 1 minuto (padrão do `laravel/ui`).
- Não existe nível de permissão. Qualquer usuário logado vê, cria, edita e apaga tudo. O campo
  `is_admin` é só uma informação do usuário e não bloqueia nada. A única Policy é a que impede apagar a
  si mesmo.
- A confirmação de e-mail não está ligada (`Auth::routes()` sem a opção `verify`).

### Usuários

- O painel não cria usuário: `/users/create` e `POST /users` só devolvem a pessoa para a tela
  anterior. Usuário novo só pelo cadastro (`UserController::create` e `store`).
- Para editar: nome obrigatório; e-mail obrigatório, válido e que não seja de outro usuário (pode
  manter o próprio); campo admin obrigatório (`app/Http/Requests/UserUpdateRequest.php`). Essa tela
  não muda a senha.
- Ninguém apaga a si mesmo (`app/Policies/UserPolicy.php`).
- Apagar usuário é exclusão lógica (`SoftDeletes` em `app/Models/User.php`): ele some das listas,
  não consegue mais entrar, e os artigos e comentários dele continuam, com o autor em branco.
- `User::admin()` e `User::notAdmin()` filtram quem é e quem não é admin.
- A senha é guardada com hash e nunca aparece quando o usuário vira array ou JSON.
- Um usuário tem muitos comentários (`User::comments`).

### Artigos

- Título e conteúdo são obrigatórios (`app/Http/Requests/ArticleStoreRequest.php`). O autor é sempre o usuário logado, mesmo que o formulário
  mande outro (`ArticleController::store`).
- Na edição, o que for enviado não pode vir vazio. Dá para trocar o autor, desde que o usuário
  exista (`app/Http/Requests/ArticleUpdateRequest.php`).
- Apagar artigo é exclusão lógica; os comentários dele continuam (`app/Models/Article.php`).
- Um artigo pertence a um usuário, tem muitos comentários e muitas categorias (tabela
  `article_category`).
- `$article->uppercase_title` devolve o título em letras maiúsculas.

### Categorias

- Nome obrigatório (`CategoryStoreRequest` e `CategoryUpdateRequest`, em `app/Http/Requests`).
- Apagar categoria é exclusão lógica; ela some das listas e das categorias dos artigos
  (`app/Models/Category.php`).
- Artigos e categorias se ligam nos dois sentidos: "categorias do artigo"
  (`ArticleCategoryController`) e "artigos da categoria" (`CategoryArticleController`). Salvar
  troca a lista inteira pelo que estiver marcado; sem nada marcado, todas as ligações saem. Só
  entram artigos e categorias que existem.

### Comentários

- Texto e artigo são obrigatórios, e o artigo precisa existir
  (`app/Http/Requests/CommentStoreRequest.php`). O autor é sempre o usuário logado
  (`CommentController::store`).
- Na edição dá para mudar o texto, o artigo e o autor, desde que existam
  (`app/Http/Requests/CommentUpdateRequest.php`).
- Apagar comentário apaga de verdade, sem exclusão lógica (`app/Models/Comment.php`).
- A lista mostra só os 30 primeiros caracteres de cada comentário
  (`resources/views/comments/index.blade.php`).
- `$comment->userAdmin` devolve o autor só se ele for admin; `$comment->userNotAdmin`, só se não for.

### Dados de exemplo

O seed (`database/seeders`) cria o admin `admin@admin.com`, mais 11 usuários (todos com a senha
`admin`), 30 categorias, 200 artigos com até duas categorias cada e 300 comentários.

## Correções feitas na revisão de dezembro de 2026

- Editar um usuário sem trocar o e-mail dava "e-mail já existe". Agora o próprio e-mail é aceito.
- Enviar formulário de artigo, categoria ou comentário com campo vazio, ou ligar um artigo a uma
  categoria que não existe, dava erro 500. Agora volta para o formulário com a mensagem do erro.
- Os formulários passaram a mostrar os erros de validação (antes a tela voltava sem dizer nada).
- As telas de detalhe e de edição do artigo mostravam o título no campo "Autor". Agora mostram o
  nome do autor.
- O login não trocava o identificador da sessão nem zerava a contagem de senhas erradas. Agora faz
  as duas coisas e continua levando para `/home`.

## Estrutura

- `app/Models`: `User`, `Article`, `Category` e `Comment`.
- `app/Http/Controllers`: um controller por recurso, mais os dois que ligam artigos e categorias.
- `app/Http/Requests`: a validação de cada formulário.
- `app/Policies`: quem pode apagar um usuário.
- `routes/web.php`: todas as rotas; fora a página inicial e o login, tudo exige usuário logado.
- `database/`: migrations, factories e seeders.
- `resources/views`: telas em Blade com Bootstrap.
- `tests/Feature`: testes de cada rota. `tests/Unit`: testes dos models.

## Licença

[MIT](LICENSE).
