<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ZoneMaster extends Model
{
    use HasFactory, SoftDeletes;

    protected $table    = "zone_masters";
    protected $dates    = ['deleted_at'];
    protected $fillable = [
        'address',
        'lat',
        'lng',
        'user_type',
        'is_active',
    ];
    public $timestamps  = true;
}
