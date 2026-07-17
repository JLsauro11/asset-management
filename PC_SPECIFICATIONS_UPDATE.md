# Dynamic PC Specifications Update

## Included
- Dynamic specification templates per asset category
- PC fields: Monitor, Processor, Motherboard, RAM, GPU, HDD, SSD, Power Supply, Operating System, Keyboard, Mouse
- Processor and RAM are required for PC; GPU and the other fields are optional
- Specifications work in Add Asset, Edit Asset, and View Asset
- Existing specifications that no longer belong to the selected category are removed automatically
- Database-driven design, so more specification fields/categories can be added later

## Run after replacing/updating the project

```bash
php artisan migrate
php artisan db:seed --class=SpecificationTypeSeeder
php artisan optimize:clear
```

For a fresh database, this is enough:

```bash
php artisan migrate:fresh --seed
```

## New database tables
- `specification_types`: defines fields belonging to each category
- `asset_specifications`: stores the actual values for each asset
