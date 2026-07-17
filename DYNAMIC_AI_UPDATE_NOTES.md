# RS8 Dynamic AI Update v7

## Removed fixed business mappings

- Fixed entity enum (`asset`, `employee`, `branch`, etc.)
- Fixed category fallback (`laptop`, `printer`, `monitor`, etc.)
- Fixed group-by enum
- Fixed overview module counts
- Fixed ranking relationship mappings
- Fixed metadata service model/value lists

## New runtime-driven components

- `AiSchemaRegistry`: discovers Eloquent models, tables, columns, identifiers, and singular relationships.
- `AiMetadataService`: reads live distinct values for all discovered filterable fields and relationships.
- `GeminiQueryPlanner`: receives the runtime schema instead of a manually maintained module list.
- `QueryValidationService`: validates entities, fields, relationships, and groupings against runtime discovery.
- `DynamicQueryService`: generic count, list, property, breakdown, overview, sorting, and relationship ranking.
- `UniversalQueryPlanner`: database/schema-driven local fallback with no fixed category or entity list.
- `ResponseFormatterService`: generic list, overview, and ranking output based on discovered schema.

## Important boundary

Natural-language control words such as `ilang`, `list`, `paano`, `latest`, and the supported safe query actions remain part of the query protocol. These are language/parser rules, not hardcoded company records or business data.
