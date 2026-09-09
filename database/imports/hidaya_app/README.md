# Hidaya split SQL import

The SQL files in this directory were generated from `hidaya_app.sql` by:

```powershell
C:\xampp\php\php.exe scripts\split_hidaya_dump.php
```

`manifest.json` lists every generated file, its size, and its number of source `INSERT` statements.

The splitter excludes:

- `users`
- `quizzes`
- `questions`
- `answers` and `quiz_answers`
- `notifications`
- every `telescope_*` table

## Review the import plan

The import command is preview-only unless `--execute` is explicitly supplied:

```powershell
C:\xampp\php\php.exe artisan hidaya:import-split
C:\xampp\php\php.exe artisan hidaya:import-split --table=dua_categories
```

For example, `dua_categories.sql` targets both `dua_categories` and
`dua_category_translations`. Legacy locale-prefixed fields are moved into the
current translation tables for Arabic, English, French, Urdu, Hindi,
Indonesian, Malay, and Turkish.

Tables that have `tenant_id` are inserted once for every row in `tenants`.
Parent IDs are remapped per tenant for tenant-scoped category, album, song,
radio, and banner relationships. Tables without `tenant_id` are imported once
as global data.

## Execute only after approval

```powershell
C:\xampp\php\php.exe artisan hidaya:import-split --execute
```

The importer uses strict inserts and one transaction per source table. It does
not truncate tables or silently replace existing rows. Use repeated `--table`
options to import a reviewed subset; include tenant-scoped parents and children
in the same command so their source IDs can be remapped.

If an earlier run stopped after committing some tables, resume it with:

```powershell
C:\xampp\php\php.exe artisan hidaya:import-split --resume --execute
```

Resume mode reuses matching tenant rows and existing global primary keys so it
can rebuild parent ID mappings without duplicating the completed portion.