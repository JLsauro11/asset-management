# RS8 AI Assistant V4

This version replaces question-by-question keyword patches with a live metadata-driven query planner.

## Supported data questions
- Counts and lists for assets, employees, branches, categories, departments, and positions
- Combined filters using real database values
- Asset lookup by asset code
- Asset properties: serial number, brand, model, status, branch, category, assigned employee, purchase date, warranty dates, remarks
- Employee properties: department, position, employee number
- Branch address lookup
- Assigned/unassigned, available, maintenance, defective, disposed
- Expired, active, and expiring warranty
- Breakdown per branch/category/status/department/position
- Latest/oldest lists and basic highest/lowest rankings

## Supported system questions
The assistant can explain how to add/edit/delete assets, automatic asset codes, QR printing/scanning, warranty tracking, statuses, and the purpose of each management module.

## Installation
1. Back up the current project and database.
2. Replace the project files with this version.
3. Preserve your correct `.env` values.
4. Run `php artisan optimize:clear`.
5. Restart Apache or `php artisan serve`.
