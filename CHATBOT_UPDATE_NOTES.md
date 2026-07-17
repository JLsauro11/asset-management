# RS8 AI Assistant Update

## Main fixes

- Fixed incorrect entity routing such as `ilan ang employee natin?` returning the asset count.
- Added Filipino/Taglish normalization and common typo handling.
- Database remains the source of truth for counts, names, assignments, statuses, and record details.
- Added dynamic filtering using actual branches, categories, employees, departments, positions, brands, models, serial numbers, and statuses from the database.
- Added assigned/unassigned asset questions.
- Added active, expired, and expiring-within-30-days warranty questions.
- Added system overview and per-group breakdowns.
- Added list formatting for departments and positions.
- Restricted Gemini fallback from inventing system data.
- Removed technical exception details from chatbot responses; complete errors are logged in Laravel logs instead.
- Debug routing details are returned only when `APP_DEBUG=true`.

## Sample questions

- Ilang assets?
- Ilan ang employee natin?
- Ilan ang employees natin?
- Ilan ang empleyado?
- Ipakita lahat ng employees.
- Ilang employee sa Accounting department?
- Ilang laptop?
- Ilang assets sa Main Branch?
- Ilang available assets?
- Ipakita ang unassigned assets.
- Sino ang gumagamit ng RS8-LAPTOP-001?
- Ano ang serial number ng RS8-LAPTOP-001?
- Ano ang branch ng RS8-LAPTOP-001?
- Ipakita ang expired warranty assets.
- Ilang assets ang active pa ang warranty?
- Asset breakdown per branch.
- Asset breakdown per category.
- Employee breakdown per department.
- Ano ang meron sa system?

## After copying the project

Run these commands from the project folder:

```bash
composer install
php artisan optimize:clear
php artisan migrate
php artisan serve
```

Ensure the PHP `mbstring` extension is enabled. On XAMPP, open `php.ini`, enable `extension=mbstring`, then restart Apache.
