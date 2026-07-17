<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'category_name',
        'icon',
    ];

    public function specificationTypes()
    {
        return $this->hasMany(SpecificationType::class)->orderBy('sort_order');
    }

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}