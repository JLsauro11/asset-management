# AI PC Specifications Query Update

## Added

- `app/Services/AI/AssetSpecificationQueryService.php`
- Database-first asset specification questions in `AiRouter`
- Feature tests in `tests/Feature/AiAssetSpecificationTest.php`

## Supported questions

- `Ano ang specs ng RS8-PC-001?`
- `Ipakita ang specifications ng RS8-PC-001.`
- `Ano ang processor ng RS8-PC-001?`
- `Ilang RAM ng RS8-PC-001?`
- `May GPU ba ang RS8-PC-001?`
- `Ano ang OS ng RS8-PC-001?`
- `Ano ang PSU ng RS8-PC-001?`

The service reads specification names and values from the live database. It runs before Gemini, so these questions still work when the Gemini planner is disabled or unavailable.

## After copying the project

```bash
php artisan migrate
php artisan db:seed --class=SpecificationTypeSeeder
php artisan optimize:clear
```

Make sure the selected asset already has saved specification values through Add/Edit Asset.

## Verification

PHP syntax checks passed for all modified PHP files. The included PHPUnit tests could not be executed in the build environment because its PHP installation lacks `dom`, `mbstring`, `xml`, and `xmlwriter`. Run the following in the normal XAMPP environment:

```bash
php artisan test --filter=AiAssetSpecificationTest
```
