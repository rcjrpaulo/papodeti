# Banco de dados

SQLite em `database/database.sqlite` por padrão; MySQL pelo `.env`. O código precisa funcionar nos dois.

```
users 1--n articles 1--n comments n--1 users
articles n--n categories              (tabela article_category)
```

- `users`, `articles` e `categories` usam `SoftDeletes`; `comments`, não.
- Quem apaga um usuário não apaga os artigos e comentários dele: o relacionamento `user` passa a devolver nulo.
- A regra de validação `exists` não ignora registros apagados logicamente. Hoje dá para ligar um artigo a uma categoria
  apagada enviando o id direto. É um limite conhecido; as telas só oferecem os registros ativos.
- `Comment::userAdmin` e `userNotAdmin` são o mesmo autor filtrado por `is_admin`: um dos dois é sempre nulo.

## Mudanças

- Migration já publicada não é editada: crie outra (exemplo: `2026_12_24_000000_add_uuid_to_failed_jobs_table.php`).
- Mudou a tabela, mude junto a factory, `#[Fillable]` e o seeder. `DatabaseSeederTest` confere o conteúdo do seed.
- `php artisan migrate:fresh --seed` apaga o banco local. Rode só quando a pessoa pedir.
