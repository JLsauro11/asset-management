# AI Assistant Error Fix (2026-07-30)

## Fixed
- AI schema discovery now skips optional Eloquent relationships when their backing table does not exist.
- AI metadata collection now isolates field/relationship query failures instead of crashing the full assistant pipeline.
- Removed the invalid Gemini credential from `.env`; add a valid Google AI Studio Gemini API key.
- Default model set to `gemini-2.5-flash`.

## After copying the project
Run:

```bash
php artisan optimize:clear
php artisan migrate
```

Then set in `.env`:

```env
GEMINI_API_KEY=YOUR_VALID_GOOGLE_AI_STUDIO_API_KEY
GEMINI_MODEL=gemini-2.5-flash
GEMINI_PLANNER_ENABLED=true
```

The key must be a Gemini API key accepted through the `?key=` query parameter. An OAuth access token cannot be placed in `GEMINI_API_KEY`.
