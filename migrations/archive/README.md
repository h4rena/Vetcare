# Archived SQL files

These files are kept for history only. They are **not** applied by `php runway migrate`
because the migrator only scans `migrations/*.sql` (this subdirectory is ignored).

They were replaced by timestamped, driver-aware migrations:

| Archived file | Replacement |
|---------------|-------------|
| `table-07-12-26.sql` | `20261201000000_create_core_tables.sql` / `.mysql.sql` |
| `data-07-12-26.sql` | `20261208230200_seed_roles_catalog.sql` / `.mysql.sql` |
| `data-08-12-26.sql` | `20261208230200_seed_roles_catalog.sql` / `.mysql.sql` |
| `ajout-image-08-12-28.sql` | `image` column now lives in `20261201000000_create_core_tables.sql` |
| `password_reset-08-12-26.sql` | `password_reset` table now lives in `20261201000000_create_core_tables.sql` |

The old files were not timestamped and were applied alphabetically by the migrator,
which made a fresh `php runway migrate` fail (tables created after their seeders,
duplicate `image` column, etc.).
