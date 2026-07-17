<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    protected $fillable = [
        'category_id', 'branch_id', 'employee_id', 'asset_code', 'qr_code',
        'brand', 'model', 'serial_number', 'purchase_date', 'warranty_start',
        'warranty_end', 'status', 'remarks',
    ];

    protected $casts = [
        'purchase_date' => 'date:Y-m-d',
        'warranty_start' => 'date:Y-m-d',
        'warranty_end' => 'date:Y-m-d',
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function employee() { return $this->belongsTo(Employee::class); }

    public function specifications()
    {
        return $this->hasMany(AssetSpecification::class)->with('type')->orderBy('specification_type_id');
    }

    public function assignmentHistory()
    {
        return $this->hasMany(AssetAssignment::class)->latest('assigned_at');
    }

    public function activeAssignment()
    {
        return $this->hasOne(AssetAssignment::class)->whereNull('returned_at')->latestOfMany('assigned_at');
    }
}
