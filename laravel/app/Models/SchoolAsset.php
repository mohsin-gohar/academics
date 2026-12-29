<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolAsset extends Model
{
    protected $fillable = ['school_id','code','name','category','location','acquired_on','status'];
    protected $casts = ['acquired_on' => 'date'];

    public function maintenance(): HasMany
    {
        return $this->hasMany(SchoolAssetMaintenance::class);
    }
}
