# Database population

From the Laravel repository root, load a fresh database in this order:

```sh
database/schema.sql
database/catalogue.sql
database/population.sql
```

Alternatively, with `DB_SEED_SCHEMA=true` in `.env`, run `php artisan db:seed`.

Accounts `ada@example.com`, `bruno@example.com`, `clara@example.com`,
`diego@example.com` and administrator `moderator@example.com` all use
password `openfloat`.
