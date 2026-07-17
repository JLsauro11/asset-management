<?php

return [
    'filters' => [
        'employee.employee_no' => 'hawak ni {value}',
        'employee.fullname' => 'hawak ni {value}',
        'branch.branch_name' => 'sa {value}',
        'category.category_name' => 'na category ay {value}',
        'department.department_name' => 'sa {value}',
        'position.position_name' => 'na position ay {value}',
        'status' => 'na status ay {value}',
        'asset_code' => 'na asset code ay {value}',
        'employment_status' => 'na employment status ay {value}',

        'employee.is_null' => 'na walang kasalukuyang gumagamit',
        'employee.not_null' => 'na may kasalukuyang gumagamit',
        'returned_at.is_null' => 'na kasalukuyang naka-assign',
        'returned_at.not_null' => 'na naibalik na',
    ],

    'operators' => [
        'eq' => '{label} ay {value}',
        'neq' => '{label} ay hindi {value}',
        'contains' => '{label} ay may {value}',
        'starts_with' => '{label} ay nagsisimula sa {value}',
        'is_null' => 'walang {label}',
        'not_null' => 'may {label}',
        'gt' => '{label} ay higit sa {value}',
        'gte' => '{label} ay {value} pataas',
        'lt' => '{label} ay mas mababa sa {value}',
        'lte' => '{label} ay hanggang {value}',
        'in' => '{label} ay kabilang sa {value}',
    ],
];
