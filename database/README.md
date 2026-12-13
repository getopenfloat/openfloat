# Database population

From the Laravel repository root, load a fresh database in this order:

```sh
database/schema.sql
database/catalogue.sql
database/population.sql
```

Alternatively, with `DB_SEED_SCHEMA=true` in `.env`, run `php artisan db:seed`.

All seeded accounts use password `openfloat`:

| Person           | User                               | Administrator                            |
| ---------------- | ---------------------------------- | ---------------------------------------- |
| Rodrigo Dias     | `rodrigo.dias@openfloat.rocks`     | `rodrigo.dias+admin@openfloat.rocks`     |
| Slavik           | `slavik@openfloat.rocks`           | `slavik+admin@openfloat.rocks`           |
| Rodrigo Teixeira | `rodrigo.teixeira@openfloat.rocks` | `rodrigo.teixeira+admin@openfloat.rocks` |
| Pedro Meireles   | `pedro.meireles@openfloat.rocks`   | `pedro.meireles+admin@openfloat.rocks`   |
