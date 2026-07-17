# RS8 AI Assistant V6 fixes

Fixed regressions reported from V5:

- `Ilang assets?` is now a count request, not a list request.
- `Ipakita lahat ng employees.` no longer mistakes `Sample Employee` for a name filter.
- `IT department` resolves to the best matching department and does not randomly match a position or unrelated department.
- `Ilang laptop sa Main Branch?` returns a count with both Laptop and Main Office filters.
- `unassigned` no longer contains a false `Assigned` status filter.
- If no `employee_id IS NULL` record exists but an asset is marked Available while still assigned to an employee, the assistant reports the inconsistent record instead of silently giving a misleading answer.
