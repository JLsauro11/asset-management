<?php

namespace App\Services\AI;

use App\Services\AI\Schemas\AiSchemaRegistry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ResponseFormatterService
{
    public function __construct(
        protected AiSchemaRegistry $schemaRegistry,
        protected SemanticResponseFormatter $semanticFormatter,
    ) {}

public function format(array $result): string
{
    return match ($result['type'] ?? null) {
    'generic_count' => $this->formatCount($result),
            'generic_rows' => $this->formatRows($result),
            'generic_group' => $this->formatGroup($result),
            'overview' => $this->formatOverview($result),
            default => 'Hindi ko pa ma-format nang maayos ang resultang iyon.',
        };
    }

private function formatCount(array $result): string
{
    $entity = $result['entity'] ?? 'record';
    $count = (int) ($result['count'] ?? 0);
    $noun = $count === 1 ? $this->entityLabel($entity) : $this->entityPlural($entity);
    $filterText = $this->describeFilters($result['filters'] ?? [], $entity);

    return $filterText
        ? "May total na {$count} {$noun} na {$filterText}."
        : "May total na {$count} {$noun} sa system.";
}

private function formatRows(array $result): string
{
    $rows = collect($result['rows'] ?? []);
    $entity = $result['entity'] ?? 'record';
    $mode = $result['answer_mode'] ?? 'list';
    $plan = $result['plan'] ?? [];

    if ($rows->isEmpty()) {
        return $this->formatEmptyRows($result, $entity, $plan);
    }

    if ($mode === 'direct' || ($rows->count() === 1 && $mode !== 'history')) {
        return $this->formatDirect($entity, $rows->first(), $plan);
    }

    if ($mode === 'history') {
        return $this->formatHistory($entity, $rows, $plan);
    }

    return $this->formatList($entity, $rows, $result['filters'] ?? [], $plan);
}

private function formatDirect(string $entity, array $row, array $plan): string
{
    $message = mb_strtolower((string) ($plan['message'] ?? ''));

    if ($entity === 'employee') {
        [$employeeName, $employeeNo] = $this->resolveEmployeeIdentity($row);

        $subject = $employeeName
            ? $employeeName.($employeeNo ? " ({$employeeNo})" : '')
            : ($employeeNo ?: 'ang employee');

        $department = $row['department.department_name'] ?? null;
        if ($department !== null && str_contains($message, 'department')) {
            return "Si {$subject} ay kabilang sa {$department}.";
        }

        $position = $row['position.position_name'] ?? null;
        if ($position !== null && str_contains($message, 'position')) {
            return "Ang position ni {$subject} ay {$position}.";
        }
    }

    if ($entity === 'asset_assignment') {
        $assetCode = $row['asset.asset_code'] ?? null;
        $employee = $row['employee.fullname'] ?? null;
        $employeeNo = $row['employee.employee_no'] ?? null;
        $returnedAt = $row['returned_at'] ?? null;
        $assignedAt = $row['assigned_at'] ?? null;
        $reason = $this->friendlyReason($row['return_reason'] ?? null);
        $name = $employee ? $employee.($employeeNo ? " ({$employeeNo})" : '') : 'unknown employee';

        if ($returnedAt !== null && (str_contains($message, 'dati') || str_contains($message, 'huling') || str_contains($message, 'previous'))) {
            $answer = ($assetCode ? "Ang {$assetCode}" : 'Ang asset')." ay dating naka-assign kay {$name}.";
            $answer .= ' Pinakahuli itong naibalik noong '.$this->formatDate($returnedAt, $message);
            if ($reason) $answer .= " dahil {$reason}";
            return $answer.'.';
        }

        if ($assignedAt !== null) {
            return ($assetCode ? "Ang {$assetCode}" : 'Ang asset')." ay na-assign kay {$name} noong "
                .$this->formatDate($assignedAt, $message).'.';
        }
    }

    if ($entity === 'asset') {
        $assetCode = $row['asset_code'] ?? $this->firstIdentifier($entity, $row);
        $employee = $row['employee.fullname'] ?? null;
        $employeeNo = $row['employee.employee_no'] ?? null;

        if (array_key_exists('employee.fullname', $row) || array_key_exists('employee.employee_no', $row)) {
            if (! $employee) {
                return "Ang {$assetCode} ay kasalukuyang walang naka-assign na employee.";
            }

            return "Ang {$assetCode} ay kasalukuyang naka-assign kay {$employee}"
                .($employeeNo ? " ({$employeeNo})" : '').'.';
        }
    }

    $identifier = $this->firstIdentifier($entity, $row);
    $details = $this->humanDetails($row, $entity, true);

    if ($identifier && $details) {
        return "Narito ang detalye ng {$identifier}: {$details}.";
    }

    return $details ?: 'May nahanap na record ngunit walang displayable na detalye.';
}


/**
 * Resolve the employee name and employee number even when Gemini only
 * selected the identifier plus a requested relationship field.
 *
 * This keeps follow-up answers natural, for example:
 * "Si Juan Dela Cruz (EMP-001) ay kabilang sa Finance."
 */
private function resolveEmployeeIdentity(array $row): array
{
    $employeeNo = $row['employee_no'] ?? null;
    $employeeName = $row['fullname'] ?? null;

    if ($employeeName) {
        return [$employeeName, $employeeNo];
    }

    $employeeSchema = $this->schemaRegistry->get()['employee'] ?? null;
    $modelClass = $employeeSchema['model'] ?? null;

    if (! $modelClass || ! class_exists($modelClass)) {
        return [$employeeName, $employeeNo];
    }

    $query = $modelClass::query();

    if ($employeeNo) {
        $employee = $query->where('employee_no', $employeeNo)->first();
    } elseif (isset($row['id'])) {
        $employee = $query->find($row['id']);
    } else {
        $employee = null;
    }

    if (! $employee) {
        return [$employeeName, $employeeNo];
    }

    return [
        $employee->fullname ?? $employeeName,
        $employee->employee_no ?? $employeeNo,
    ];
}

private function formatHistory(string $entity, Collection $rows, array $plan): string
{
    $message = mb_strtolower((string) ($plan['message'] ?? ''));
    $assetCode = $rows->pluck('asset.asset_code')->filter()->first();
    $intro = $assetCode
        ? "Narito ang assignment history ng {$assetCode}:"
        : 'Narito ang assignment history:';

    $lines = $rows->values()->map(function (array $row, int $index) use ($message) {
        $employee = $row['employee.fullname'] ?? 'Unknown employee';
        $employeeNo = $row['employee.employee_no'] ?? null;
        $assigned = $row['assigned_at'] ?? null;
        $returned = $row['returned_at'] ?? null;
        $reason = $this->friendlyReason($row['return_reason'] ?? null);

        $parts = [($index + 1).'. '.$employee.($employeeNo ? " ({$employeeNo})" : '')];
        if ($assigned) $parts[] = 'Na-assign: '.$this->formatDate($assigned, $message);
        $parts[] = 'Naibalik: '.($returned ? $this->formatDate($returned, $message) : 'Kasalukuyang naka-assign');
        if ($reason) $parts[] = 'Dahilan: '.ucfirst($reason);

        return implode("\n   ", $parts);
    })->implode("\n\n");

    return $intro."\n\n".$lines;
}

private function formatList(string $entity, Collection $rows, array $filters, array $plan): string
{
    $message = mb_strtolower((string) ($plan['message'] ?? ''));
    $employeeReference = $this->filterValue($filters, ['employee.employee_no', 'employee.fullname'], 'eq');
    $excludedAsset = $this->filterValue($filters, ['asset_code'], 'neq');

    if ($entity === 'asset' && $employeeReference && $excludedAsset && $this->asksForOtherRecords($message)) {
        $intro = "Oo. Bukod sa {$excludedAsset}, narito ang iba pang assets na naka-assign kay {$employeeReference}:";
    } else {
        $filterText = $this->describeFilters($filters, $entity);
        $intro = $filterText
            ? "Narito ang mga {$this->entityPlural($entity)} na {$filterText}:"
            : "Narito ang mga {$this->entityPlural($entity)}:";
    }

    $lines = $rows->map(function (array $row) use ($entity) {
        $identifier = $this->firstIdentifier($entity, $row);
        $details = $this->humanDetails($row, $entity, false);

        return $details
            ? '• '.($identifier ?: $this->entityLabel($entity)).' | '.$details
            : '• '.($identifier ?: json_encode($row, JSON_UNESCAPED_UNICODE));
    })->implode("\n");

    return $intro."\n".$lines;
}

private function formatEmptyRows(array $result, string $entity, array $plan): string
{
    $filters = $result['filters'] ?? [];
    $message = mb_strtolower((string) ($plan['message'] ?? ''));

    $employeeReference = $this->filterValue(
        $filters,
        ['employee.employee_no', 'employee.fullname'],
        'eq'
    );
    $excludedAsset = $this->filterValue($filters, ['asset_code'], 'neq');

    if ($entity === 'asset' && $employeeReference && $excludedAsset && $this->asksForOtherRecords($message)) {
        return "Wala nang ibang asset na naka-assign kay {$employeeReference} bukod sa {$excludedAsset}.";
    }

    $filterText = $this->describeFilters($filters, $entity);

    return $filterText
        ? "Wala akong nahanap na {$this->entityPlural($entity)} na {$filterText}."
        : "Wala akong nahanap na {$this->entityPlural($entity)}.";
}

private function asksForOtherRecords(string $message): bool
{
    return preg_match('/\b(iba pa|other|another|bukod|meron pa|may iba)\b/u', $message) === 1;
}

private function filterValue(array $filters, array $paths, ?string $operator = null): mixed
{
    foreach ($filters as $filter) {
        if (! in_array($filter['path'] ?? null, $paths, true)) continue;
        if ($operator !== null && ($filter['operator'] ?? 'eq') !== $operator) continue;

        return $filter['value'] ?? null;
    }

    return null;
}

private function formatGroup(array $result): string
{
    $rows = collect($result['rows'] ?? []);
    if ($rows->isEmpty()) return 'Walang data para sa breakdown na iyon.';

    $entity = $result['entity'] ?? 'record';
    $group = $this->pathLabel($entity, $result['group_by'] ?? 'group');
    $lines = $rows->map(fn ($row) => '• '.(data_get($row, 'label') ?: 'Unspecified').': '.(int) data_get($row, 'count', 0))
            ->implode("\n");

        return "Narito ang bilang ng {$this->entityPlural($entity)} per {$group}:\n{$lines}";
    }

private function formatOverview(array $result): string
{
    $lines = collect($result['counts'] ?? [])->map(function ($count, $entity) {
        return '• '.ucfirst($this->entityPlural((string) $entity)).": {$count}";
    })->implode("\n");

    return $lines ? "RS8 System Summary:\n{$lines}" : 'Walang available na summary data.';
}

private function humanDetails(array $row, string $entity, bool $includeIdentifier): string
{
    $identifierField = $this->schemaRegistry->get()[$entity]['identifier'] ?? null;
    $parts = [];

    foreach ($row as $path => $value) {
        if (! $includeIdentifier && $path === $identifierField) continue;
        if ($value === null || $value === '' || $value === []) continue;

        $display = is_array($value) ? implode(', ', array_map('strval', $value)) : $this->displayValue($value);
        $parts[] = ucfirst($this->pathLabel($entity, $path)).': '.$display;
    }

    return implode(' | ', array_slice($parts, 0, 8));
}

private function firstIdentifier(string $entity, array $row): ?string
{
    $identifier = $this->schemaRegistry->get()[$entity]['identifier'] ?? null;
    if ($identifier && isset($row[$identifier])) return (string) $row[$identifier];

    foreach ($row as $key => $value) {
        if (str_ends_with($key, '_code') || str_ends_with($key, '_no') || str_ends_with($key, '_name') || $key === 'fullname') {
            return is_scalar($value) ? (string) $value : null;
        }
    }

    return null;
}

private function describeFilters(array $filters, string $entity): ?string
{
    $parts = [];

    foreach ($filters as $filter) {
        $path = $filter['path'] ?? '';
        $operator = $filter['operator'] ?? 'eq';
        $value = $filter['value'] ?? null;
        $label = $this->pathLabel($entity, $path);

        $parts[] = $this->semanticFormatter->formatFilter(
            $path,
            $operator,
            $value,
            $label,
            );
    }

    return $parts ? implode(', ', $parts) : null;
}

private function pathLabel(string $rootEntity, string $path): string
{
    $schemas = $this->schemaRegistry->get();
    $segments = explode('.', $path);
    $entity = $rootEntity;
    $lastLabel = str_replace('_', ' ', (string) end($segments));

    foreach ($segments as $segment) {
        $schema = $schemas[$entity] ?? [];

        if (isset($schema['relationships'][$segment])) {
            $entity = $schema['relationships'][$segment]['related_entity'];
            continue;
        }

        $lastLabel = $schema['fields'][$segment]['label']
            ?? str_replace('_', ' ', $segment);
    }

    return $lastLabel;
}

private function entityLabel(string $entity): string
{
    return $this->schemaRegistry->get()[$entity]['label'] ?? str_replace('_', ' ', $entity);
}

private function entityPlural(string $entity): string
{
    return $this->schemaRegistry->get()[$entity]['plural'] ?? Str::plural(str_replace('_', ' ', $entity));
}

private function formatDate(mixed $value, string $message): string
{
    $date = Carbon::parse($value)->timezone(config('app.timezone', 'Asia/Manila'));
    $wantsTime = preg_match('/\b(oras|time|exact|eksakto|anong oras)\b/u', $message) === 1;

    return $wantsTime ? $date->format('F d, Y h:i A') : $date->format('F d, Y');
}

private function displayValue(mixed $value): string
{
    if (! is_string($value)) return (string) $value;

    if (preg_match('/^\d{4}-\d{2}-\d{2}(?:\s\d{2}:\d{2}:\d{2})?$/', $value)) {
        return Carbon::parse($value)->format('F d, Y');
    }

    return $value;
}

private function friendlyReason(?string $reason): ?string
{
    if (! $reason) return null;

    return match (mb_strtolower(trim($reason))) {
    'employee resigned' => 'nag-resign ang employee',
            'returned / unassigned' => 'ibinalik o inalis ang assignment',
            default => mb_strtolower(trim($reason)),
        };
    }
}