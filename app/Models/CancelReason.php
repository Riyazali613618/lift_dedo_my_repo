<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CancelReason extends Model
{
    use HasFactory, SoftDeletes;

    protected $table    = "cancel_reasons";
    protected $dates    = ['deleted_at'];
    protected $fillable = [
        'reason',
        'user_type',
    ];
    public $timestamps  = true;
}
