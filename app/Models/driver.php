<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class driver extends Model
{
    use HasFactory;
    
    protected $table = 'drivers';

    // ✅ Allow mass assignment for specific columns
    protected $fillable = [
        'user_id',
        'travel_agent_id',
        'gender',
        'dob',
        'name',
        'age',
        'state',
        'city',
        'license_number',
        'license_doc',
        'profile_image',
        'profile_photo',
        'is_profile_image_uploaded',
        'profile_verification_status',
        'document_verification_status',  
        'online_status',
        'current_address',
        'currentlatitude',
        'currentlongitude',
        'online_date_time',
        'is_booking',
        'vehicle_id',
        'destinationlatitude',
        'destinationlongitude',
        'distance',
        'destinationname',
        'pickup_location',
        'token',
        'is_driver_register',
        'is_pin_set',
        'is_license_uploaded',
        'is_profile_image_uploaded',
        'state_id',
        'city_id'
    ];
    
    public function users()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

}
