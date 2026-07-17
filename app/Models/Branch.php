<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'branch_name',
        'address',
    ];

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}