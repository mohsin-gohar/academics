<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolAssetMaintenance extends Model
{
    protected $table = 'school_asset_maintenance';
    protected $fillable = ['school_id','school_asset_id','created_by','issue','scheduled_on','status','resolution','closed_on'];
    protected $casts = ['scheduled_on'=>'date','closed_on'=>'date'];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(SchoolAsset::class, 'school_asset_id');
    }
}
