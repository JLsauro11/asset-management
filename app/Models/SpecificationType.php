<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecificationType extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'input_type',
        'placeholder',
        'is_required',
        'sort_order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function assetSpecifications()
    {
        return $this->hasMany(AssetSpecification::class);
    }
}
