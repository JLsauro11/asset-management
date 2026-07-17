<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'employee_no',
        'fullname',
        'department_id',
        'position_id',
        'employment_status',
        'resignation_date',
    ];

    protected $casts = [
        'resignation_date' => 'date',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    /** Current assets only. Historical custody is stored in assetAssignments(). */
    public function assets()
    {
        return $this->hasMany(Asset::class);
    }

    public function assetAssignments()
    {
        return $this->hasMany(AssetAssignment::class);
    }

    public function scopeActive($query)
    {
        return $query->where('employment_status', 'Active');
    }
}
