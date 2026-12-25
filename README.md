# Papo de TI

Projeto de estudo em Laravel, criado em 2021: um painel simples, com login, para cadastrar
**artigos**, **categorias**, **comentários** e **usuários**. Serviu para praticar migrations,
factories, seeders, relacionamentos do Eloquent (um-para-muitos e muitos-para-muitos), scopes,
accessors e testes (TDD).

Em dezembro de 2026 o projeto foi atualizado do Laravel 7 para as versões atuais de tudo.

## Stack

| O quê | Versão |
| --- | --- |
| PHP | 8.6 |
| Laravel | 13 |
| laravel/ui (telas de login e cadastro) | 4 |
| PHPUnit | 13 |
| Vite + laravel-vite-plugin | 8 / 3 |
| Bootstrap | 5.3 |
| Sass | 1.x (o Vite 8 e o Bootstrap 5 ainda não aceitam o Sass 2) |
| Node (só para compilar o front-end) | 24 |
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

Precisa de PHP 8.4 ou mais novo (com as extensões `mbstring` e `pdo_sqlite`), Composer e Node 24.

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

## Estrutura

- `app/Models`: `User`, `Article`, `Category` e `Comment`.
- `app/Http/Controllers`: um controller por recurso, mais os dois que ligam artigos e categorias.
- `routes/web.php`: todas as rotas; fora a página inicial e o login, tudo exige usuário logado.
- `database/`: migrations, factories e seeders.
- `resources/views`: telas em Blade com Bootstrap.
- `tests/`: testes de cada rota.
