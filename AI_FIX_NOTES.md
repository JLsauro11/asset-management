# RS8 AI Assistant Fix

Fixed the employee-count routing bug in `TextNormalizerService`.

## Root cause
The previous normalizer used plain `str_replace()` for typo correction. The typo key `employe` also matched the beginning of the valid word `employee`, changing it into `employeee`. Entity detection then failed and the question was sent to Gemini fallback.

## Fix
- Whole-word and whole-phrase replacements using Unicode-aware regular expressions.
- Longest phrases are processed first.
- Valid `employee` and `employees` terms are no longer modified.
- Added tests for English, Filipino, and common misspellings.

After replacing the project, run:

```bash
php artisan optimize:clear
```
