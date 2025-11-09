<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class booking_request extends Model
{
    use HasFactory;

    protected $table = 'booking_requests';
    protected $fillable = [
        'booking_availability_id',
        'customer_name',
        'customer_email',
        'customer_address',
        'customer_mobile_number',
        'customer_mobile_verified',
        'booking_start_location_id',
        'booking_end_location_id',
        'payment_option',
        'payment_amount',
        'price',
        'distance_in_km',
        'booking_cab',
        'status',
        'is_journey_end',
        'cancel_time',
        'order_id',
        'transaction_id',
        'paytm_payment_status',
        'start_location',
        'end_location',
        'pickup_lat',
        'pickup_long',
        'destinationLat',
        'destinationLog',
        'journey_otp',
        'payment_status',
        'remey_payment',
        'driver_number',
        'cancel_by_driver',
        'cancel_notification',
        'booking_start_location_latlng',
        'booking_end_location_latlng',
        'is_new_booking',
        'is_pickup_done'


    ];
    public $timestamps  = true;


    public static function addFiveDigitNo($id)
    {
        $idLength = strlen($id);
        if($idLength == "1")
        {
            return "0000".$id;
        }
        elseif($idLength == "2")
        {
            return "000".$id;
        }
        elseif($idLength == "3")
        {
            return "00".$id;
        }
        elseif($idLength == "4")
        {
            return "0".$id;
        }
        else
        {
            return $id;
        }
    }
    
    public static function FetchOrignalDigitNo($id)
    {
        $originalId = ltrim($id, '0');
        return $originalId;
    }
}
