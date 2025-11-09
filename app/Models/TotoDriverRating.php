<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TotoDriverRating extends Model
{
    use HasFactory;

    protected $table    = 'toto_driver_ratings';
    protected $fillable = ['customer_id', 'driver_id', 'booking_request_id', 'rating', 'review', 'customer_mobile', 'driver_mobile'];
    public $timestamps  = true;

    
    public function customer() {
        return $this->belongsTo(User::class);
    }

    public function driver() {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function booking() {
        return $this->belongsTo(booking_request::class, 'booking_request_id');
    }
}
