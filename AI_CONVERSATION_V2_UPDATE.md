# RS8 AI Conversational Engine V2

## New flow

User Question -> Session Conversation Context -> Gemini Query Planner -> Validated JSON Plan -> Database Query -> Response Formatter -> Context Update -> Final Answer

## Added

- Session-based multi-turn conversation context
- Pronoun and follow-up resolution through Gemini planner context
- Ordinal list references such as "yung pangalawa"
- Recent-turn memory (last 8 turns)
- Last record, last result list, filters, entity, and answer summary
- New Conversation reset endpoint and UI button
- Debug output includes the validated plan and current context when APP_DEBUG=true

## Example

1. `Sino gumagamit ng RS8-LAPTOP-001?`
2. `Anong department niya?`
3. `May iba pa ba siyang assets?`

Or:

1. `Ipakita ang available laptops.`
2. `Sino gumagamit ng pangalawa?`

## Install

Keep your existing `.env`, then run:

```bash
php artisan optimize:clear
```

Ensure:

```env
GEMINI_PLANNER_ENABLED=true
APP_TIMEZONE=Asia/Manila
```

No database migration is required.
