# Employee resignation and asset return workflow

This update separates **current custody** from **historical custody**.

## Business rules

- Only employees with `employment_status = Active` can receive a new asset.
- When an employee is changed to `Resigned`:
  - all current asset assignments are closed in `asset_assignments`;
  - the return reason is saved as `Employee resigned`;
  - `assets.employee_id` is cleared;
  - normal `Assigned` assets become `Available`;
  - operational statuses such as `Under Maintenance`, `Defective`, and `Disposed` are preserved.
- A resigned employee is kept in the database for audit history.
- Employees with current or historical assignments cannot be deleted.
- Reassigning or unassigning an asset automatically closes the previous history entry and creates a new one where applicable.

## Install

Run:

```bash
php artisan migrate
php artisan optimize:clear
```

Then restart Apache or the Laravel development server.
