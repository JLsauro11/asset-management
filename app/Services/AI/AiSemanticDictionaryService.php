<?php

namespace App\Services\AI;

class AiSemanticDictionaryService
{
    public function definitions(): array
    {
        return [
            'business_rules' => [
                'assigned_asset' => 'An assigned asset means assets.status = Assigned. Do not replace this with employee IS NOT NULL unless the user specifically asks for assets that have a current employee.',
                'available_asset' => 'An available asset means assets.status = Available.',
                'unassigned_asset' => 'An unassigned asset means assets.employee relation is null, regardless of status.',
                'current_assignee' => 'Use asset.employee for the current employee.',
                'previous_assignee' => 'Use asset_assignment with returned_at not null, newest returned_at first, limit 1.',
                'assignment_history' => 'Use asset_assignment records ordered by assigned_at descending.',
                'active_employee' => 'An active employee has employment_status = Active.',
                'resigned_employee' => 'A resigned employee has employment_status = Resigned.',
            ],
            'entity_aliases' => [
                'asset' => ['asset', 'assets', 'device', 'devices', 'equipment', 'gamit', 'laptop', 'pc', 'computer', 'monitor', 'printer', 'cellphone', 'cctv', 'router', 'ups'],
                'employee' => ['employee', 'employees', 'empleyado', 'empleyados', 'staff', 'tauhan', 'personnel'],
                'branch' => ['branch', 'branches', 'sangay', 'location'],
                'category' => ['category', 'categories', 'kategorya', 'asset type'],
                'department' => ['department', 'departments', 'dept'],
                'position' => ['position', 'positions', 'job title'],
                'asset_assignment' => ['asset assignment', 'assignment history', 'custody history', 'dating naka assign', 'dating naka-assign', 'huling gumamit'],
            ],
            'status_aliases' => [
                'Assigned' => ['assigned', 'naka assign', 'naka-assign', 'currently assigned'],
                'Available' => ['available', 'ready for use', 'puwedeng gamitin'],
                'Under Maintenance' => ['under maintenance', 'maintenance', 'for repair', 'inaayos'],
                'Defective' => ['defective', 'sira', 'damaged'],
                'Disposed' => ['disposed', 'retired', 'scrapped'],
            ],
            'employment_status_aliases' => [
                'Active' => ['active', 'currently employed', 'kasalukuyang empleyado'],
                'Resigned' => ['resigned', 'nag resign', 'nag-resign', 'former employee'],
            ],
            'question_examples' => [
                'Ilan ang assigned na assets?' => [
                    'operation' => 'count',
                    'root_entity' => 'asset',
                    'filters' => [['path' => 'status', 'operator' => 'eq', 'value' => 'Assigned']],
                ],
                'Ilang assets ang may employee?' => [
                    'operation' => 'count',
                    'root_entity' => 'asset',
                    'filters' => [['path' => 'employee', 'operator' => 'not_null', 'value' => null]],
                ],
                'Aling assets ang walang gumagamit?' => [
                    'operation' => 'select',
                    'root_entity' => 'asset',
                    'filters' => [['path' => 'employee', 'operator' => 'is_null', 'value' => null]],
                ],
                'Kanino naka-assign ang RS8-LAPTOP-001?' => [
                    'operation' => 'select',
                    'root_entity' => 'asset',
                    'select' => ['asset_code', 'employee.fullname', 'employee.employee_no'],
                    'filters' => [['path' => 'asset_code', 'operator' => 'eq', 'value' => 'RS8-LAPTOP-001']],
                    'limit' => 1,
                    'answer_mode' => 'direct',
                ],
                'Kanino naka-assign dati ang RS8-LAPTOP-001?' => [
                    'operation' => 'select',
                    'root_entity' => 'asset_assignment',
                    'select' => ['asset.asset_code', 'employee.fullname', 'employee.employee_no', 'returned_at', 'return_reason'],
                    'filters' => [
                        ['path' => 'asset.asset_code', 'operator' => 'eq', 'value' => 'RS8-LAPTOP-001'],
                        ['path' => 'returned_at', 'operator' => 'not_null', 'value' => null],
                    ],
                    'sort' => [['path' => 'returned_at', 'direction' => 'desc']],
                    'limit' => 1,
                    'answer_mode' => 'direct',
                ],
            ],
        ];
    }
}
