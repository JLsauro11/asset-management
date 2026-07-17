<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetSpecification extends Model
{
    protected $fillable = [
        'asset_id',
        'specification_type_id',
        'value',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function type()
    {
        return $this->belongsTo(SpecificationType::class, 'specification_type_id');
    }
}
