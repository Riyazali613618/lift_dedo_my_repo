<?php
namespace App\Http\Controllers\API\v1;

use Exception;
use ClickSend;
use Carbon\Carbon;
use App\Models\User;
use App\Models\driver;
use App\Models\vehicle;
use App\Models\TotoCarRate;
use Illuminate\Http\Request;
use App\Models\future_booking;
use App\Models\future_request;
use App\Models\booking_request;
use App\Models\TotoDriverRating;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\Booking\BookingAvailabilty;

class BookingController extends Controller
{
    public function calculateDistanceByLocation($pickuplatlng,$droplatlng) {
        $pickup = explode(",",$pickuplatlng);
        $drop   = explode(",",$droplatlng);
        $distance = DB::select("SELECT 111.111 * DEGREES(ACOS(LEAST(1.0, COS(RADIANS($pickup[0])) * COS(RADIANS($drop[0]))* COS(RADIANS($pickup[1] - $drop[1])) + SIN(RADIANS($pickup[0])) * SIN(RADIANS($drop[0]))))) as distance_km")[0]->distance_km;
        return $distance;
    }


    private function CalculateTotoDriverFareOld($kms, $dateTime) {
        $total_fare = 0;

        $rate = TotoCarRate::select('rate')
                ->where(function ($query) use ($dateTime) {
                    $query->whereBetween(DB::raw("LEAST( DATE_FORMAT( CONCAT( CURDATE(), ' ', start_time ), '%Y-%m-%d %H:%i:00' ) , DATE_FORMAT( CONCAT( CURDATE(), ' ', end_time ), '%Y-%m-%d %H:%i:00' ) )"), [$dateTime, $dateTime])
                        ->orWhereBetween(DB::raw("GREATEST( DATE_FORMAT( CONCAT( CURDATE(), ' ', start_time ), '%Y-%m-%d %H:%i:00' ) , DATE_FORMAT( CONCAT( CURDATE(), ' ', end_time ), '%Y-%m-%d %H:%i:00' ) )"), [$dateTime, $dateTime])
                        ->orWhere(function ($query) use ($dateTime) {
                            $query->where(DB::raw("LEAST( DATE_FORMAT( CONCAT( CURDATE(), ' ', start_time ), '%Y-%m-%d %H:%i:00' ) , DATE_FORMAT( CONCAT( CURDATE(), ' ', end_time ), '%Y-%m-%d %H:%i:00' ) )"), '<=', $dateTime)
                                ->where(DB::raw("GREATEST( DATE_FORMAT( CONCAT( CURDATE(), ' ', start_time ), '%Y-%m-%d %H:%i:00' ) , DATE_FORMAT( CONCAT( CURDATE(), ' ', end_time ), '%Y-%m-%d %H:%i:00' ) )"), '>=', $dateTime);
                        });
                })
                ->first();

        if(!empty($rate))
        {            
            $total_fare = $rate->rate * $kms;
        }

        return $total_fare;
    }


    private function CalculateTotoDriverFare($kms, $dateTime) {
        $total_fare = 0;

        // Convert given dateTime to Asia/Kolkata
        $uatDateTime  = Carbon::parse($dateTime)->setTimezone('Asia/Kolkata');
        $booking_time = $uatDateTime->format('H:i');
        
        // Fetch the applicable rate
        $rate = TotoCarRate::where(function ($query) use ($booking_time) {
            $query->whereRaw('? BETWEEN start_time AND end_time', [$booking_time])
                ->orWhere(function ($subQuery) use ($booking_time) {
                    // Handle overnight time range (e.g., 22:00 - 09:59)
                    $subQuery->where('start_time', '>', 'end_time')
                        ->where(function ($q) use ($booking_time) {
                            $q->where('start_time', '<=', $booking_time)
                            ->orWhere('end_time', '>=', $booking_time);
                        });
                });
        })->first();

        if (!empty($rate)) {
            $total_fare = $rate->rate * $kms;
        }

        return $total_fare;
    }


    public function BookTotoDriver(Request $request) {
        // Log::debug(":: Driver Data :: " . print_r($request->all(), true));
        $validator = Validator::make($request->all(), 
        [
            'customer_mobile_number' => 'required',
            'distance_in_km'         => 'required',
            'start_location'         => 'required',
            'end_location'           => 'required',
            'pickup_lat'             => 'required',
            'pickup_long'            => 'required',
            'destinationLat'         => 'required',
            'destinationLog'         => 'required'
        ]);
       
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 401);
        }               

        $currentlatitude  = $request->pickup_lat;
        $currentlongitude = $request->pickup_long;
        $currentDate      = Carbon::now()->format('Y-m-d');
        $serverdatetime   = Carbon::now()->format('Y-m-d H:i:00');
        // $uatDateTime      = Carbon::parse($serverdatetime)->setTimezone('Asia/Kolkata');
        $uatDateTime      = Carbon::now()->format('Y-m-d H:i:00');

        $get_toto_driver_price = $this->CalculateTotoDriverFare($request->distance_in_km, $uatDateTime);
        // Log::debug(":: Toto Driver Rate :: " . print_r($get_toto_driver_price, true));
        $userdata = User::where('mobile','=',$request->customer_mobile_number)->select ('*')->first();

        $data = DB::table('drivers')->select(
            DB::raw('*, SQRT(POW(69.1 * (currentlatitude - '.$currentlatitude.'), 2) + POW(69.1 * ('.$currentlongitude.'-currentlongitude) * COS(currentlatitude / 57.3), 2)) AS distance'),
                'vehicles.vehicle_registration_number', 'vehicles.capacity', 'users.mobile'
            )
            ->join('vehicles', 'drivers.vehicle_id', '=', 'vehicles.id' )
            ->join('users', 'drivers.user_id', '=', 'users.id')
            // ->where(DB::raw("DATE_FORMAT(online_date_time, '%Y-%m-%d')"), '=', $currentDate)
            ->where('online_status', '=', 1)
            ->where('is_booking', '=', 0)
            ->having('distance', '<=', 35)
            ->OrderBy('distance')->first();

        if(!empty($data)) {

            $bookings = new booking_request();
            $bookings->customer_name          = $userdata->customer_name;
            $bookings->customer_email         = $userdata->email;
            $bookings->customer_mobile_number = $request->customer_mobile_number;
            $bookings->price                  = $get_toto_driver_price;
            $bookings->distance_in_km         = $request->distance_in_km;
            $bookings->start_location         = $request->start_location;
            $bookings->end_location           = $request->end_location;
            $bookings->pickup_lat             = $request->pickup_lat;
            $bookings->pickup_long            = $request->pickup_long;
            $bookings->destinationLat         = $request->destinationLat;
            $bookings->destinationLog         = $request->destinationLog;
            $bookings->driver_number          = $data->mobile;
            $bookings->is_new_booking         = 1;

            if( $bookings->save() )
            {
                $data->profile_image = !empty($data->profile_image) 
                    ? 'https://uat.liftdedoo.com/storage/Vehicle/' . $data->profile_image : null;

                return response()->json([
                    'success' => true, 
                    'data' => $data, 
                    'customer_data' => $userdata, 
                    'rate' => $get_toto_driver_price, 
                    'booking Date' => Carbon::now()->format('Y-m-d H:i:00')
                ], 200);

            }  else {
                return response()->json([
                    'success' => false, 
                    'data' => [], 
                    'customer_data' => [], 
                    'rate' => "", 
                    'booking Date' => ""
                ], 200);
            }

        } else {
            return response()->json([
                'success' => false, 
                'data' => [], 
                'customer_data' => [], 
                'rate' => "", 
                'booking Date' => ""
            ], 200);
        }
        
    }


    public function getCustomerBooking(Request $request)
    {
        $validator = Validator::make($request->all(), 
        [
            'customer_mobile_number' => 'required'            
        ]);
       
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 401);
        }

        $booking_request = booking_request::select(
            'id as booking_request_id',
            'customer_name',
            'customer_email',
            'customer_mobile_number',
            'price as toto_fare',
            'distance_in_km',
            'start_location',
            'pickup_lat',
            'pickup_long',
            'end_location',
            'destinationLat',
            'destinationLog',
            'journey_otp',
            'driver_number'
        )->where('customer_mobile_number', $request->customer_mobile_number)->where('is_new_booking', 1)->first();

        if(!empty($booking_request))
        {
            $driver_user_details = User::where('mobile' ,'=', $booking_request->driver_number)->select ('*')->first();

            if(!empty($driver_user_details))
            {
                $driver_user_details->profile_image = !empty($driver_user_details->profile_image) 
                    ? 'https://uat.liftdedoo.com/storage/Vehicle/' . $driver_user_details->profile_image : null;

                $driver_data = Driver::where('user_id', $driver_user_details->id )->first();

                $customer_data = User::where('mobile','=',$booking_request->customer_mobile_number)->select ('*')->first();

                if( !empty($driver_data) && !empty($customer_data) )
                {
                    return response()->json([
                        'success' => true, 
                        'booking_request' => $booking_request,
                        'driver_data' => $driver_data, 
                        'driver_additional_data' => $driver_user_details,
                        'customer_data' => $customer_data                        
                    ], 200);

                } else {

                    return response()->json([
                        'success' => false,
                        'booking_request' => [], 
                        'driver_data' => [], 
                        'driver_additional_data' => [],
                        'customer_data' => []                        
                    ], 200);

                }

            } else {

                return response()->json([
                    'success' => false,
                    'booking_request' => [], 
                    'driver_data' => [], 
                    'driver_additional_data' => [],
                    'customer_data' => []                        
                ], 200);

            }
            
        } else {

            return response()->json([
                'success' => false,
                'booking_request' => [], 
                'driver_data' => [], 
                'driver_additional_data' => [],
                'customer_data' => []                        
            ], 200);
        }
    }

    public function getDriverBooking(Request $request)
    {
        // Log::debug(":: Driver Data :: " . print_r($request->all(), true));
        $validator = Validator::make($request->all(), 
        [
            'driver_mobile_number' => 'required'            
        ]);
    
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 401);
        } 
        
        $booking_request = booking_request::select(
            'id as booking_request_id',
            'customer_name',
            'customer_email',
            'customer_mobile_number',
            'price as toto_fare',
            'distance_in_km',
            'start_location',
            'pickup_lat',
            'pickup_long',
            'end_location',
            'destinationLat',
            'destinationLog',
            'journey_otp',
            'driver_number'
        )->where('driver_number', $request->driver_mobile_number)->where('is_new_booking', 1)->first();

        if(!empty($booking_request))
        {
            $driver_user_details = User::where('mobile' ,'=', $request->driver_mobile_number)->select ('*')->first();

            if(!empty($driver_user_details))
            {
                $driver_user_details->profile_image = !empty($driver_user_details->profile_image) 
                    ? 'https://uat.liftdedoo.com/storage/Vehicle/' . $driver_user_details->profile_image : null;

                $driver_data = Driver::where('user_id', $driver_user_details->id )->first();

                $customer_data = User::where('mobile','=',$booking_request->customer_mobile_number)->select ('*')->first();

                if( !empty($driver_data) && !empty($customer_data) )
                {
                    return response()->json([
                        'success' => true, 
                        'booking_request' => $booking_request,
                        'driver_data' => $driver_data, 
                        'driver_additional_data' => $driver_user_details,
                        'customer_data' => $customer_data                        
                    ], 200);

                } else {

                    return response()->json([
                        'success' => false,
                        'booking_request' => [], 
                        'driver_data' => [], 
                        'driver_additional_data' => [],
                        'customer_data' => []                        
                    ], 200);

                }

            } else {

                return response()->json([
                    'success' => false,
                    'booking_request' => [], 
                    'driver_data' => [], 
                    'driver_additional_data' => [],
                    'customer_data' => []                        
                ], 200);

            }
            
        } else {

            return response()->json([
                'success' => false,
                'booking_request' => [], 
                'driver_data' => [], 
                'driver_additional_data' => [],
                'customer_data' => []                        
            ], 200);
        }
    }


    public function TotoDriverBookingAccept(Request $request) {
        $data = [];
        $validator = Validator::make($request->all(), 
        [           
            'booking_request_id'        => 'required',          
            'driver_mobile_number'      => 'required'
        ]);
       
        if ($validator->fails()) {          
            return response()->json(['error' => $validator->errors()], 401);                        
        }

        // Generate OTP
        // $randomNumber = random_int(1000, 9999);
        $randomNumber = '1234';
        
        booking_request::where('id', $request->booking_request_id)->update(['journey_otp' => $randomNumber]);

        $bookingRequest = booking_request::select(
            'id as booking_request_id',
            'customer_name',
            'customer_email',
            'customer_mobile_number',
            'price as toto_fare',
            'distance_in_km',
            'start_location',
            'pickup_lat',
            'pickup_long',
            'end_location',
            'destinationLat',
            'destinationLog',
            'journey_otp',
            'driver_number'
        )->where('id', $request->booking_request_id)->where('driver_number', $request->driver_mobile_number)->first();       

        if(!empty($bookingRequest))
        {           
            $userdata = User::where('mobile','=',$bookingRequest->customer_mobile_number)->select ('*')->first();
            $driver_user_details = User::where('mobile','=',$request->driver_mobile_number)->select ('*')->first();

            driver::where('user_id', $driver_user_details->id)->update(['is_booking' => 1]);            
        }

        if(!empty($bookingRequest)) {
            return response()->json(['success' => true, 'data' => $bookingRequest], 200);
        } else {
            return response()->json(['success' => false, 'data' => []], 200);
        }
    }
    

    public function checkIsPickupDone(Request $request)
    {
        $validator = Validator::make($request->all(), 
        [           
            'booking_request_id'     => 'required',          
            'customer_mobile_number' => 'required'
        ]);
       
        if ($validator->fails()) {          
            return response()->json(['error' => $validator->errors()], 401);                        
        }

        $ispickupdone = booking_request::where('id', $request->booking_request_id)
                        ->where('customer_mobile_number', $request->customer_mobile_number) 
                        ->where('is_pickup_done', 1)     
                        ->first();

        if(!empty($ispickupdone))
        {
            return response()->json([
                'result' => true, 
                'error' => ''
            ], 200);
        } else {
            return response()->json([
                'result' => false, 
                'error' => ''
            ], 200);
        }
    }


    public function matchDriverOTP(Request $request) {
        $validator = Validator::make($request->all(), 
        [
            'booking_request_id' => 'required|integer',
            'customer_mobile'    => 'required|digits:10|numeric',
            'driver_mobile'      => 'required|digits:10|numeric',
            'otp'                => 'required|digits:4|numeric',
        ], [
            'customer_mobile.digits' => 'Customer mobile number must be exactly 10 digits.',
            'driver_mobile.digits'   => 'Driver mobile number must be exactly 10 digits.',
            'otp.digits'             => 'OTP must be exactly 4 digits.',
        ]);
       
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 401);
        }

        // Check if the booking exists
        $chkBooking = booking_request::where('id', $request->booking_request_id)
            ->where('customer_mobile_number', $request->customer_mobile)
            ->where('driver_number', $request->driver_mobile)
            ->first();

        if ($chkBooking) {
            // Check if OTP matches
            if ($chkBooking->journey_otp == $request->otp) {
                // Update booking status
                $chkBooking->update(['status' => 1, 'is_pickup_done' => 1]);

                return response()->json([
                    'success' => true, 
                    'message' => 'OTP Matched. Ride Started.'
                ], 200);
            } else {
                return response()->json([
                    'success' => false, 
                    'message' => 'OTP Mis-Matched. Please try again.'
                ], 409);
            }
        } else {
            return response()->json([
                'success' => false, 
                'message' => 'Booking request not found.'
            ], 404);
        }
    }


    public function endTrip(Request $request) {
        $validator = Validator::make($request->all(), [
            'booking_request_id' => 'required|integer|exists:booking_requests,id',
            'customer_mobile'    => 'required|digits:10|numeric',
            'driver_mobile'      => 'required|digits:10|numeric',
            'end_location'       => 'required|string',
            'destinationLat'     => 'required|numeric',
            'destinationLng'     => 'required|numeric', // Changed from "destinationLog"
        ], [
            'customer_mobile.digits' => 'Customer mobile number must be exactly 10 digits.',
            'driver_mobile.digits'   => 'Driver mobile number must be exactly 10 digits.',
        ]);
       
        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->errors()], 422);
        }
    
        // Find the booking request
        $chkBooking = booking_request::where([
            'id'                     => $request->booking_request_id,
            'customer_mobile_number' => $request->customer_mobile,
            'driver_number'          => $request->driver_mobile
        ])->first();

        
    
        if (!$chkBooking) {
            return response()->json([
                'success' => false, 
                'message' => 'Booking request not found.'
            ], 404);
        }
    
        // Check if the journey is already ended
        if ($chkBooking->is_journey_end == 1) {
            return response()->json([
                'success' => false, 
                'message' => 'This journey has already ended.'
            ], 409);
        }
    
        // Begin transaction for safe update
        DB::beginTransaction();
        try {
            // Update booking status
            $chkBooking->update(['is_journey_end' => 1, 'is_new_booking' => 0 ]);
    
            // Find Driver ID
            $getDriverID = User::where('mobile', $request->driver_mobile)->value('id');
    
            $driverData = null;
            if ($getDriverID) {
                // Update Driver details
                driver::where('user_id', $getDriverID)->update([
                    'is_booking'       => 0,
                    'current_address'  => $request->end_location,
                    'currentlatitude'  => $request->destinationLat,
                    'currentlongitude' => $request->destinationLng,
                ]);
    
                // Fetch updated driver data
                $driverData = driver::where('user_id', $getDriverID)->first();

                // Format Profile Image URL
                if ($driverData && !empty($driverData->profile_image)) {
                    // if (Storage::disk('public')->exists("Vehicle/{$driverData->profile_image}")) {
                    //     $driverData->profile_image = Storage::url("Vehicle/{$driverData->profile_image}");
                    // } else {
                    //     $driverData->profile_image = null;
                    // }
                    $driverData->profile_image = !empty($driverData->profile_image) 
                        ? 'https://uat.liftdedoo.com/storage/Vehicle/' . $driverData->profile_image : null;
                }
            }
    
            // Commit transaction
            DB::commit();
    
            return response()->json([
                'success' => true, 
                'message' => 'Your Journey Ended Successfully. Visit Again.',
                'data'    => $driverData
            ], 200);
    
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating journey: ' . $e->getMessage()
            ], 500);
        }
    }


    public function isTripEnded(Request $request) {

        $validator = Validator::make($request->all(), [
            'booking_request_id' => 'required|numeric|exists:booking_requests,id',
            'customer_mobile'    => 'required|digits:10|numeric',
            'driver_mobile'      => 'required|digits:10|numeric',
        ], [
            'booking_request_id.numeric' => 'Booking Request ID must be a number.',
            'customer_mobile.digits'     => 'Customer mobile number must be exactly 10 digits.',
            'driver_mobile.digits'       => 'Driver mobile number must be exactly 10 digits.'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        // Find the booking request
        $chkBooking = booking_request::where([
            'id'                     => $request->booking_request_id,
            'customer_mobile_number' => $request->customer_mobile,
            'driver_number'          => $request->driver_mobile
        ])->first();
    
        if (!$chkBooking) {
            return response()->json([
                'success' => false, 
                'message' => 'Booking request not found.'
            ], 404);
        }
    
        // Check if the journey is already ended
        if ($chkBooking->is_journey_end == 1) {
            $driver = User::where('mobile', $request->driver_mobile)->first();

            if (!$driver) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid driver mobile number.'
                ], 404);
            }

            // Fetch driver details
            $driverData = Driver::where('user_id', $driver->id)->first();

            // Format Profile Image URL
            $profileImage = $driverData && !empty($driverData->profile_image)
                ? 'https://uat.liftdedoo.com/storage/Vehicle/' . $driverData->profile_image
                : null;

            return response()->json([
                'success' => true, 
                'message' => 'Your journey has already ended.',
                // 'data'    => $driverData
                'data'    => [
                    'id'               => $driverData->id,
                    'name'             => $driverData->name,
                    'profile_image'    => $profileImage ?? "",
                    'license_number'   => $driverData->license_number ?? "",
                    'license_document' => $driverData->license_doc ?? "",
                ]
            ], 200);
        }

        return response()->json([
            'success' => false, 
            'message' => 'Your journey has not been ended yet.',
            'data'    => []
        ], 200);
    }
    
    
    public function totoDriverRating(Request $request) {
        $validator = Validator::make($request->all(), [
            'booking_request_id' => 'required|numeric|exists:booking_requests,id',
            'customer_mobile'    => 'required|digits:10|numeric',
            'driver_mobile'      => 'required|digits:10|numeric',
            'rating'             => 'required|integer|min:1|max:5', // Rating is optional for updates
            'review'             => 'nullable|string', // Review is optional for updates
        ], [
            'booking_request_id.numeric' => 'Booking Request ID must be a number.',
            'customer_mobile.digits'     => 'Customer mobile number must be exactly 10 digits.',
            'driver_mobile.digits'       => 'Driver mobile number must be exactly 10 digits.',
            'rating.required'            => 'Please provide your valuable rating.',
            'rating.integer'             => 'Rating must be a whole number.',
            'rating.min'                 => 'Rating must be at least 1.',
            'rating.max'                 => 'Rating cannot be more than 5.',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        // Retrieve customer and driver IDs
        $customer = User::where('mobile', $request->customer_mobile)->first();
        $driver = User::where('mobile', $request->driver_mobile)->first();
        
        if (!$customer || !$driver) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid customer or driver mobile number.'
            ], 404);
        }

        $customer_id = $customer->id;
        $driver_id = $driver->id;

        // Check for existing rating (Prevent Duplicate Entry)
        $existingRating = TotoDriverRating::where([
            'customer_id'        => $customer_id,
            'driver_id'          => $driver_id,
            'booking_request_id' => $request->booking_request_id,
        ])->first();

        if ($existingRating) {
            if ($existingRating->rating && $existingRating->review) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have already submitted both rating and review for this booking.'
                ], 409);
            }

            // Update existing rating or review if applicable
            $existingRating->update([
                'rating' => $request->rating ?? $existingRating->rating,
                'review' => $request->review ?? $existingRating->review,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Your rating/review has been updated successfully.',
                'data'    => $existingRating
            ], 200);
        }

        // If no existing rating, create a new one
        try {
            $rating = TotoDriverRating::create([
                'customer_id'        => $customer_id,
                'driver_id'          => $driver_id,
                'customer_mobile'    => $request->customer_mobile,
                'driver_mobile'      => $request->driver_mobile,
                'booking_request_id' => $request->booking_request_id,
                'rating'             => $request->rating,
                'review'             => $request->review,
            ]);
    
            return response()->json([
                'success' => true, 
                'message' => 'Rating submitted successfully', 
                'data'    => $rating
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => ':: Error In driver rating and review submit :: ' . $e->getMessage()
            ], 500);
        }
    }


    public function BookDriver(Request $request) {
        $validator = Validator::make($request->all(), 
        [
            'booking_availability_id' => 'required',
            'customer_mobile_number'  => 'required',
            'distance_in_km'          => 'required',
            'start_location'          => 'required',
            'end_location'            => 'required',
            'payment_status'          => 'required',
            'remey_payment'           => 'required',
            'pickup_lat'              => 'required',
            'pickup_long'             => 'required',
            'destinationLat'          => 'required',
            'destinationLog'          => 'required',
            'payment_type'            => 'required',
            'wallet_balance'          => 'required',
            'paytm_money'             => 'required',
        ]);
       
        if ($validator->fails()) {          
            return response()->json(['error' => $validator->errors()], 401);                        
        }

        $payment_type = $request->payment_type;
        $payment_types = 'paytm' ;
        
        if($payment_type === $payment_types){
            $userdata  = User::where('mobile','=',$request->customer_mobile_number)->select ('*')->first();
            $pricedata = BookingAvailabilty::where('id', $request->booking_availability_id)->select ('*')->first();
            $driver_id = $pricedata->driver_id;
            $inserDrivernumber = driver::where('id','=',$driver_id)->select ('*')->first();
            $user_number = $inserDrivernumber->user_id;
            $usernum = User::where('id',$user_number)->select ('*')->first();

            $booking_availability_id = $request->booking_availability_id;
            $customer_name           = $request->customer_name;
            $customer_email          = $userdata->email;
            $customer_mobile_number  = $request->customer_mobile_number;
            $start_location_id       = $request->start_location_id;
            $end_location_id         = $request->end_location_id;
            $start_location          = $request->start_location;
            $end_location            = $request->end_location;
            $payment_option          = $request->payment_option;
            $payment_amount          = $request->payment_amount;
            $price                   = $pricedata->distance_price;
            $payment_status          = $request->payment_status;
            $remey_payment           = $request->remey_payment;
            $pickup_lat              = $request->pickup_lat;
            $pickup_long             = $request->pickup_long;
            $destinationLat          = $request->destinationLat;
            $destinationLog          = $request->destinationLog;
            $paytm_money             = $request->paytm_money;
            $wallet_balance          = $request->wallet_balance;
            
            $token = $request->token;
            $distance_in_km = $request->distance_in_km;
            $randomNumber = random_int(1000, 9999);
          
            User::where('mobile','=',$request->customer_mobile_number)->update(['paytm_money'=>$paytm_money ,'wallet_balance' =>$wallet_balance]);
        
            $uid = BookingAvailabilty::where('id','=',$booking_availability_id)->first()->user_id;

            if($uid)
            {
                $ride = BookingAvailabilty::where ('id',$booking_availability_id)->update(['ride_status'=>'1']);
            }

            $bookings = new booking_request();
            $bookings->journey_otp               =  $randomNumber; // $otp;
            $bookings->booking_availability_id   = $booking_availability_id;
            $bookings->customer_mobile_number    = $customer_mobile_number;
            $bookings->customer_email            = $customer_email;
            $bookings->booking_start_location_id = $start_location_id;
            $bookings->booking_end_location_id   = $end_location_id;
            $bookings->start_location            = $start_location;
            $bookings->end_location              = $end_location;
            $bookings->payment_option            = $payment_option;
            $bookings->payment_amount            = $payment_amount;
            $bookings->price                     = $price ;
            $bookings->payment_status            = $payment_status ;
            $bookings->remey_payment             = $remey_payment;
            $bookings->driver_number             = $usernum->mobile;
            $bookings->distance_in_km            = $distance_in_km;
            $bookings->pickup_lat                = $pickup_lat;
            $bookings->pickup_long               = $pickup_long;            
            $bookings->destinationLat            = $destinationLat;
            $bookings->destinationLog            = $destinationLog;

            if($bookings->save())
            {
                $driverData = driver::where('user_id', $uid)->first();
                $result_otp = $this->sendOtp($customer_mobile_number,$randomNumber);
                $bookings = ["booking" => [$bookings->toArray()],"driver" => [$driverData]];
                $token = $driverData->token;
                   
                $notification_title = "Booking Request";
                $notification_body = "You have Booking Request From ".$customer_mobile_number;
                $fcmresponse = $this->sendDriverBookingNotification($token, array(
                    "title" => $notification_title, 
                    "body" => $notification_body,
                    'description' => "New booking request",
                ));
       
                return ["message" => "success","response" => [$bookings]];
                $result_DriverBookingNotification = $this->sendDriverBookingNotification($token = $driverData->token);
                return ["message" => "success","response" => $fcmresponse];
            }else{
                return ["message" => "something went wrong"];
            }
        }else{
            //==================================            
            $userdata = User::where('mobile','=',$request->customer_mobile_number)->select ('*')->first();
            $rpayment = $userdata->advance_pay;
            $advpayment = $request->wallet_balance;
            $adpay = $rpayment - $advpayment;
            
            $pricedata = BookingAvailabilty::where('id', $request->booking_availability_id)->select ('*')->first();
            
            $driver_id = $pricedata->driver_id;
            
            $inserDrivernumber = driver::where('id','=',$driver_id)->select ('*')->first();
            
            $user_number = $inserDrivernumber->user_id;
        
            $usernum = User::where('id',$user_number)->select ('*')->first();
        
            $booking_availability_id = $request->booking_availability_id;
            $customer_name           = $request->customer_name;
            $customer_email          = $userdata->email;
            $customer_mobile_number  = $request->customer_mobile_number;
            $start_location_id       = $request->start_location_id;
            $end_location_id         = $request->end_location_id;
            $start_location          = $request->start_location;
            $end_location            = $request->end_location;
            $payment_option          = $request->payment_option;
            $payment_amount          = $request->payment_amount;
            $price                   = $pricedata->distance_price;
            $payment_status          = $request->payment_status;
            $remey_payment           = $request->remey_payment;
            $pickup_lat              = $request->pickup_lat;
            $pickup_long             = $request->pickup_long;
            $destinationLat          = $request->destinationLat;
            $destinationLog          = $request->destinationLog;
            $paytm_money             = $request->paytm_money;
            $wallet_balance          = $request->wallet_balance;
            $token                   = $request->token;
            $distance_in_km          = $request->distance_in_km;
            $randomNumber            = random_int(1000, 9999);
            
            User::where('mobile','=',$request->customer_mobile_number)->update(['paytm_money' => $paytm_money ,'wallet_balance' => $wallet_balance]);
            $uid = BookingAvailabilty::where('id','=',$booking_availability_id)->first()->user_id;

            if($adpay < 0){
                User::where('mobile','=',$request->customer_mobile_number)->update(['advance_pay' => '0']);
            }else{
                User::where('mobile','=',$request->customer_mobile_number)->update(['advance_pay' => $adpay]);
            }

            if($uid)
            {
                $ride = BookingAvailabilty::where ('id',$booking_availability_id)->update(['ride_status' => '1']);
            }

            $bookings = new booking_request();
            $bookings->journey_otp               = $randomNumber; // $otp;
            $bookings->booking_availability_id   = $booking_availability_id;
            $bookings->customer_mobile_number    = $customer_mobile_number;
            $bookings->customer_email            = $customer_email;
            $bookings->booking_start_location_id = $start_location_id;
            $bookings->booking_end_location_id   = $end_location_id;
            $bookings->start_location            = $start_location;
            $bookings->end_location              = $end_location;
            $bookings->payment_option            = $payment_option;
            $bookings->payment_amount            = $payment_amount;
            $bookings->price                     = $price ;
            $bookings->payment_status            = $payment_status ;
            $bookings->remey_payment             = $remey_payment;
            $bookings->driver_number             = $usernum->mobile;
            $bookings->distance_in_km            = $distance_in_km;
            $bookings->pickup_lat                = $pickup_lat;
            $bookings->pickup_long               = $pickup_long;
            $bookings->destinationLat            = $destinationLat;
            $bookings->destinationLog            = $destinationLog;

            if($bookings->save())
            {
                $driverData = driver::where('user_id', $uid)->first();
                $result_otp = $this->sendOtp($customer_mobile_number,$randomNumber);
                $bookings   = ["booking" => [$bookings->toArray()],"driver" => [$driverData]];
                $token      = $driverData->token;
                    
                $notification_title = "Booking Request";
                $notification_body = "You have Booking Request From " . $customer_mobile_number;
                $fcmresponse = $this->sendDriverBookingNotification($token, array(
                    "title" => $notification_title, 
                    "body" => $notification_body,
                    'description' => "New booking request",
                ));
        
                return ["message" => "success","response" => [$bookings]];
                $result_DriverBookingNotification = $this->sendDriverBookingNotification($token = $driverData->token);
                return ["message" => "success","response" => $fcmresponse];
            }else{
                return ["message" => "something went wrong"];
            }  
            //=============================
        }
    }


    public function booking_future_request(Request $request){
        $validator = Validator::make($request->all(),[
            'customer_mobile_number' => 'required',
            'distance_in_km'         => 'required',
            'start_location'         => 'required',
            'end_location'           => 'required',
            'date'                   => 'required',
            'time'                   => 'required',
            'currentlatitude'        =>'required',
            'currentlongitude'       =>'required',
            'destinationlatitude'    =>'required',
            'destinationlongitude'   =>'required',
        ]);

        if ($validator->fails()) {          
            return response()->json(['error' => $validator->errors()], 401);                        
        }

        $currentlatitude  = $request->currentlatitude;
        $currentlongitude = $request->currentlongitude;
        $pricedata = DB::table('drivers')->select(DB::raw('*, SQRT(POW(69.1 * (currentlatitude - '.$currentlatitude.'), 2) + POW(69.1 * ('.$currentlongitude.'-currentlongitude) * COS(currentlatitude / 57.3), 2)) AS distance'))
                    ->havingRaw('distance < 30')->OrderBy('distance')->get('*');
                    
        if(count($pricedata) > 0){ 
            foreach($pricedata as $row){
               $mobliess = user::where('id',$row->user_id)->first();
                $customer_mobile_number       = $request->customer_mobile_number;
                $start_location               = $request->start_location;
                $end_location                 = $request->end_location;
                $time                         = $request->time;
                $date                         = $request->date;
                $distance_in_km               = $request->distance_in_km;
                $customercurrentlatitude      = $request->currentlatitude;
                $customercurrentlongitude     = $request->currentlongitude;
                $customerdestinationlatitude  = $request->destinationlatitude;
                $customerdestinationlongitude = $request->destinationlongitude;
                $randomNumber                 = random_int(1000, 9999);

                $bookings = new future_booking();
                $bookings->journey_otp             = $randomNumber; // $otp;
                $bookings->customer_mobile_number  = $customer_mobile_number;
                $bookings->start_location          = $start_location;
                $bookings->end_location            = $end_location;
                $bookings->time                    = $time;
                $bookings->date                    = $date;
                $bookings->driver_mobile           = $mobliess->mobile;
                $bookings->customercurrentlat      = $customercurrentlatitude;
                $bookings->customercurrentlong     = $customercurrentlongitude;
                $bookings->customerdestinationlat  = $customerdestinationlatitude;
                $bookings->customerdestinationlong = $customerdestinationlongitude;
                $bookings->drivercurrentlat        = $row->currentlatitude;
                $bookings->drivercurrentlong       = $row->currentlongitude;
                $bookings->driverdestinationlat    = $row->destinationlatitude;
                $bookings->driverdestinationlong   = $row->destinationlongitude;
                $bookings->distance_in_km          = $distance_in_km;

                if($bookings->save())
                {
                    $f_b_s = $bookings->id;

                    $result_otp = $this->sendOtp($customer_mobile_number,$randomNumber);
                    if($validator == true){
                        $fetch_data = DB::table('drivers')->select(DB::raw('*, SQRT(POW(69.1 * (currentlatitude - '.$currentlatitude.'), 2) + POW(69.1 * ('.$currentlongitude.'-currentlongitude) * COS(currentlatitude / 57.3), 2)) AS distance'))
                                    ->havingRaw('distance < 30')->OrderBy('distance')->get();
                       
                        foreach($fetch_data as $data){
                            $moblies = user::where('id',$data->user_id)->first()->mobile;
                            $booking = new future_request();
                            $booking->driver_id       = $data->id;
                            $booking->book_id         = $f_b_s;
                            $booking->customer_number = $customer_mobile_number;
                            $bookings->driver_mobile  = $moblies;
                            $booking->save();
                        }
                        return ["message"=>"success","response"=>200];
                    }else{
                        return ["message"=>"something went wrong","response"=>201];
                    }
                }
            }
        }else{
            return ["message"=>"Driver Not found","response"=>201];
        } 
    }


    public function sendDriverBookingNotification($token) {

        $SERVER_API_KEY = 'AAAAkKGzq3U:APA91bH04YaEYEjST201bWCOi6Wkx00fjULOQ4iczoHuR4_35Z53wTHoac8xW7x8zyTjD5mwjPKNq7QwIttjDy6hlkhuYVCIT8XnlC6xON4TTqL6hqea33_SyPtYgpUA7VR1TDyM0gL4';
        $title = "Liftdedoo Driver";
        $body = "You have a new ride request";                    
            
        $notification = array('title' =>$title , 'body' => $body, 'sound' => 'default', 'badge' => '1');
        
        $extraNotificationData = ["message" => $notification];
        $arrayToSend = array('to' => $token, 'data' => $extraNotificationData,'priority'=>'high');
        $dataString = json_encode($arrayToSend);
    
        $headers = [
            'Authorization: key=' . $SERVER_API_KEY,
            'Content-Type: application/json',
        ];
    
        $ch = curl_init();
      
        curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $dataString);
               
        $response = curl_exec($ch);      
        curl_close($ch);
      
        return $response;
    }


    /**
     * Add driver my availability booking.
     *
     * @return \Illuminate\Http\Response
     */
    public function adddriverBookingAvailability(Request $request) {
        $validator = Validator::make($request->all(), 
        [
            'driver_mobile_number' => 'required',
            'pickup_location'      => 'required',         
            'drop_location'        => 'required',         
            'pickuplatlng'         => 'required',         
            'droplatlng'           => 'required',         
            'vehicle_id'           => 'required',         
        ]);
        
        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);                        
        } 
        
        $mobile          = $request->driver_mobile_number;
        $pickup_location = $request->pickup_location;
        $drop_location   = $request->drop_location;
        $pickuplatlng    = $request->pickuplatlng;
        $droplatlng      = $request->droplatlng;
        $vehicleId       = $request->vehicle_id;

        $id = User::where('mobile','=',$mobile)->first()->id;

        if(BookingAvailabilty::where('user_id', $id)->exists()){
            return["message" => "you are already online"];
        }else{
            $distance = $this->calculateDistanceByLocation($pickuplatlng,$droplatlng);

            $driver = driver::where('user_id', $id)->first();
            $drop  = explode(',',$request->droplatlng);
            $currentlatlon  = explode(',',$request->  pickuplatlng );
            driver::where('user_id',$id)->update(['vehicle_id' => $vehicleId,'currentlongitude' => $currentlatlon[1] , 'currentlatitude' => $currentlatlon[0],"destinationlongitude" => $drop[1],"destinationlatitude" => $drop[0],"destinationname" => $drop_location,"pickup_location" => $pickup_location,"online_status"=>1]);
            $vehicleRate = vehicle::where('id', $vehicleId)->first();
            $booking = new BookingAvailabilty();
            $booking->user_id         = $id;
            $booking->driver_id       = $driver->id;
            $booking->pickup_location = $pickup_location;
            $booking->drop_location   = $drop_location;
            $booking->pickup_location = $pickup_location;
            $booking->drop_location   = $drop_location;
            $booking->start_time      = date('Y-m-d H:i:s');
            $booking->end_time        = date('Y-m-d H:i:s');
            $booking->vehicle_id      = $vehicleId;
            $booking->online_status   = "1";
            $calculateDistance = $this->calculateDistanceByLocation($pickuplatlng,$droplatlng);
            $distanceKm = $calculateDistance;
            $booking->distance = $distanceKm;
            $price = round($distanceKm) * $vehicleRate->rate_per_km ;
            
            $priceCommission = $price * 35/100;
            $finalPrice = $price + round($priceCommission);
            $booking -> distance_price = $finalPrice;
            if($booking -> save()){
                return  ["message"=>"success","bookingavailability_id"=>$booking->id ,"online_status"=>$booking->online_status];
            }else{
                return   ["message"=>"something went wrong"];
            }
        }
    }


    public function isDriverActive(Request $request)
    {
        $validator = Validator::make($request->all(), 
        [
            'driver_mobile_number' => 'required'           
        ]);
        
        if ($validator->fails()) {
            return response()->json(['message' => '', 'error' => $validator->errors()], 401);                        
        }

        $mobile             = $request->driver_mobile_number; 

        $id = User::where('mobile','=',$mobile)->first()->id;

        if(Driver::where('user_id', $id)->where('online_status', 1)->exists()) {

            return response()->json(['result' => true, 'error'=>''], 200);

        } else {

            return response()->json(['result' => false, 'error'=>''], 200);

        }

    }


    public function makeDriverInActive(Request $request)
    {
        $validator = Validator::make($request->all(), 
        [
            'driver_mobile_number' => 'required'           
        ]);
        
        if ($validator->fails()) {
            return response()->json(['message' => '', 'error' => $validator->errors()], 401);                        
        }

        $mobile             = $request->driver_mobile_number; 

        $id = User::where('mobile','=',$mobile)->first()->id;

        $result = Driver::where('user_id', $id)->update(['online_status' => 0, 'is_booking' => 0]);

        if($result)
        {
            return response()->json(['message' => 'You are inactive now. You will not get any booking', 'error'=>''], 200);

        } else {

            return response()->json(['message' => '', 'error'=>'Error, while make inactive'], 400);

        }
    }


    public function totoDriverOnline(Request $request) {
        $validator = Validator::make($request->all(), 
        [
            'driver_mobile_number' => 'required',
            'current_location'     => 'required',
            'current_latitue'      => 'required',
            'current_longtitute'   => 'required',
            'vehicle_id'           => 'required'
        ]);
        
        if ($validator->fails()) {
            return response()->json(['message' => '', 'error' => $validator->errors()], 401);                        
        }

        $mobile             = $request->driver_mobile_number;        
        $current_location   = $request->current_location;    
        $current_latitue    = $request->current_latitue;        
        $current_longtitute = $request->current_longtitute;     
        $vehicleId          = $request->vehicle_id;

        $id = User::where('mobile','=',$mobile)->first()->id;

        if(Driver::where('user_id', $id)->where('online_status', 1)->exists()) {
            return response()->json(['message' => 'You are already online', 'error'=>''], 200);
        } else {
            $check_is_deriver_verified = Driver::where('user_id', $id)
                                        ->where('profile_verification_status', 1)
                                        ->where('document_verification_status', 1)
                                        ->first();

            if(empty($check_is_deriver_verified)) {
                return response()->json(['message' => 'You are not verified yet!', 'error' => ''], 200);
            } else {
                $driver = driver::where('user_id', $id)->first();                   
                $driver_online_satus = driver::where('user_id',$id)->update([
                    'vehicle_id'       => $vehicleId, 
                    'current_address'  => $current_location, 
                    'currentlongitude' => $current_longtitute,  
                    'currentlatitude'  => $current_latitue,
                    'online_date_time' => Carbon::now(),
                    "online_status"    => 1
                ]);

                if($driver_online_satus)
                {
                    return response()->json(['message'=>'You are online now', 'error' => ''], 200); 
                }
            }
        }        
    }

    
    public function changeBookingAvailability(Request $request) {
        $validator = Validator::make($request->all(), 
        [
            'driver_mobile_number'  => 'required',
            'bookingavailablity_id' => 'required',
            'status'                => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        }
        
        $mobile = $request->driver_mobile_number;
        $booking_availability_id = $request->bookingavailablity_id;
        $status = $request->status;
        
        $booking = BookingAvailabilty::find($booking_availability_id);
        
        $booking->online_status = $status;
        
        if($booking->save()){
            return ["message" => "success"];
        }else{
            return ["message" => "something went wrong"];
        }
    }


    public function changeBookingStatus(Request $request){
        
        $validator = Validator::make($request->all(), 
        [
            'status' => 'required',
            'booking_request_id' => 'required',
        ]);

        $bookingrequestid = $request->booking_request_id;
        $status = $request->status;
        
        $bookingrequest = booking_request::find($bookingrequestid);
        
        $bookingrequest->status = $status;
        
        if($bookingrequest->save()){
            return ["message"=>"success"];
        }else{
            return ["message"=>"something went wrong"];
        }
    }


    public function sendNotification($device_token, $message) {
        $SERVER_API_KEY = 'AAAAuBkmhI0:APA91bEpAtzVe8Kr1yvN8wlX6XLXbBf-BSxFXgl7uyOvGjXg9ZYFrdJ0nzlCSTCuCqwvzz3479LCpC2MF_9jwjZACc3_pv6GXZ76PU-dtyAdokOkC0bKnNBlgZ3TNqkanYewWBQ0YKHc';
  
        // payload data, it will vary according to requirement
        $data = [
            "to"   => $device_token, // for single device id
            "data" => $message
        ];
        $dataString = json_encode($data);
    
        $headers = [
            'Authorization: key=' . $SERVER_API_KEY,
            'Content-Type: application/json',
        ];
    
        $ch = curl_init();
      
        curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $dataString);
               
        $response = curl_exec($ch);
      
        curl_close($ch);
      
        return $response;
    }


    public function sendOtp($mobile, $message) {
        // require_once(__DIR__ . '/vendor/autoload.php');
                                                            
        // Configure HTTP basic authorization: BasicAuth
        // $config = ClickSend\Configuration::getDefaultConfiguration()
        //               ->setUsername('support24x7@liftdedoo.com')
        //               ->setPassword('C1C527F4-9E0C-43FD-5592-8D8D5685A069');
        
        // $apiInstance = new ClickSend\Api\SMSApi(new \GuzzleHttp\Client(),$config);
        // $msg = new \ClickSend\Model\SmsMessage();
        // $msg->setBody($message." is verification code of liftdedoo. Please dnt share this with anyone"); 
        // $msg->setTo("+91".$mobile);
        // $msg->setSource("sdk");
        
        // // \ClickSend\Model\SmsMessageCollection | SmsMessageCollection model
        // $sms_messages = new \ClickSend\Model\SmsMessageCollection(); 
        // $sms_messages->setMessages([$msg]);
        
        // try {
        //     $result = $apiInstance->smsSendPost($sms_messages);
        //     return $result;
        // } catch (Exception $e) {
        //     echo 'Exception when calling SMSApi->smsSendPost: ', $e->getMessage(), PHP_EOL;
        // }
    }

      
    public function startjourney(Request $request) {
          
        $validator = Validator::make($request->all(), 
        [
            'booking_availability_id' => 'required',
            'journey_otp' => 'required',
        ]);

        if (BookingAvailabilty::where('id', $request->booking_availability_id)->exists() && booking_request::where('journey_otp',$request->journey_otp)->exists()){
            
            $BookingAvailabilty_data = BookingAvailabilty::where('id', $request->booking_availability_id)->first();
            
            booking_request::where('booking_availability_id',$request->booking_availability_id)->update(["status"=>1,"journey_otp"=>null]);
           
            return [
                "status" => 1,
                "data" =>[ $BookingAvailabilty_data],
                "msg" => "Enjoy journey"
            ];
           
        } else {
            return [
                "status" => 0,
                "data" => null,
                "msg" => "something wrong"
            ];
        }
    }

     
    public function complete_journey(Request $request) {
     
        $validator = Validator::make($request->all(), 
        [
            'booking_availability_id' => 'required',
        ]);
       
        if (BookingAvailabilty::where('id', $request->booking_availability_id)->exists()){
             
            $id = BookingAvailabilty::where('id', $request->booking_availability_id)->first()->driver_id;
            
            $idd = driver::where('id' ,'=',$id)->update(["online_status"=>0]);
            
            booking_request::where('booking_availability_id',$request->booking_availability_id)->update(["status"=>2]);
            
            BookingAvailabilty::find($request->booking_availability_id)->delete();
         
            return [
                "code" => 200,
                "status" =>"successfull",
                "message" => "Complete journey"
            ];
           
        } else {
            return [
                "code" => 201,
                "status" =>"failed",
                "message" => "booking id not found"
            ];
        }
    }


    //--------------------- this api delete availbility of booked driver---------------\\
    public function delete_availablity(Request $request) {
       
        $validator = Validator::make($request->all(),
        [   
            'bookingavailablity_id' => 'required',
        ]);

        if ($validator->fails()) { 
            return response()->json(['error' => $validator->errors()], 401);
        } 
        
        if( booking_request::where('booking_availability_id', $request->bookingavailablity_id)->exists() ){
            return ["status" => "failed","response" => 202 , 'msg' => "You cant be offline, Because you are on Ride right now."];
        }
        
        if(BookingAvailabilty::where('id', $request->bookingavailablity_id)->exists()){
            $id = BookingAvailabilty::where('id', $request->bookingavailablity_id)->first()->driver_id;
            
            $idd = driver::where('id' ,'=',$id)->update(["online_status"=>0]);
            
            BookingAvailabilty::find($request->bookingavailablity_id)->delete();
         
            return [
                "status" => "success",
                "response" => 200,
                "msg" => 'entry delete'
            ];
        } else{
            return [
                "status" => "failed",
                "response" => 201,
                "msg" => 'availablity_id not found'
            ];    
        }
    }

             
    //*********this api show all request of driver have*************\\             
    public function get_driver_future_request(Request $request){
        
        $validator = Validator::make($request->all(),
        [   
            'mobile' => 'required',
        ]);
           
        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        }

        $mobile = $request->mobile;
        
        $data = future_booking::where('driver_mobile', $mobile)->get();
         
        if(count($data) > 0){ 
             
            foreach($data as $row){
                $frequest_id = future_request::where('book_id',$row->id)->first();
              
                $alldata[] = array(
                    'future_request_id'       => $frequest_id->id,
                    'id'                      => $row->id,
                    'customer_mobile_number'  => $row->customer_mobile_number,
                    'start_location'          => $row->start_location,
                    'end_location'            => $row->end_location,
                    'journey_datejourney'     => $row->date,
                    'journey_time'            => $row->time,
                    'journey_otp'             => $row->journey_otp,
                    'customercurrentlat'      => $row->customercurrentlat,
                    'customercurrentlong'     => $row->customercurrentlong,
                    'customerdestinationlat'  => $row->customerdestinationlat,
                    'customerdestinationlong' => $row->customerdestinationlong,
                );
            }
             
            if($alldata){
                return ["message"=>"success","response" => $alldata];
            }
             
        }else{
            return ["message"=>"no request found","response"=>[]];
        }   
    }


    //*************this api change status of future request table************\\
    public function show_intrest(Request $request){
           
        $validator = Validator::make($request->all(), 
        [   
            'id' => 'required',
        ]);
           
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 401);
        } 
            
        $id = $request->id;
    
        $future_request   = future_request::where('id', $id)->update(["status"=>'1']);
    
        return ["message"=>"success","response"=>$future_request];
    }

     
    //-----------------this api show all intrest to customer where  status is 1----------------\\
    public function get_myintrest(Request $request){
       
        $validator = Validator::make($request->all(), 
        [
            'mobile' => 'required',
        ]);
           
        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        } 
            
        $mobile = $request->mobile;
        
        $data = future_booking::where('customer_mobile_number', $mobile )->select("*")->get();
        
        $future_request = future_request::where('customer_number', $mobile )
            ->select("name","future_request.id","book_id","driver_id","customer_number","status","driver_mobile")
            ->join('drivers', 'future_request.driver_id', '=','drivers.id')
            ->get();
           
        return ["message" => "success","response" => $data, "request" => $future_request];
    }

          
    //-----------------this api store driver id to futurebooking table and delete all request from future request tabel-------\\ 
    public function assign_driver(Request $request){
                
        $validator = Validator::make($request->all(),
        [
            'id' => 'required',
            'book_id' => 'required',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        }   
            
        $id = $request->id;
        $book_id = $request->book_id;
        
        $future_request  = future_request::where('id', $id )->where("book_id",$book_id)->first()->driver_id;
        
        $update_driverId = future_booking::where ('id',$book_id)->update(['assign_driver'=>$future_request]);
        
        if($update_driverId){
            $future_request  = future_request::where('book_id', $book_id )->delete();
        }
        
        return ["message" => "success","response" => 200 ];
    }
            
            
    public function cancel_ride_by_driver(Request $request){
               
        $validator = Validator::make($request->all(), 
        [
            'driver_id' => 'required',
            'booking_availability_id' => 'required',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['error'=>$validator->errors()], 401);
        } 
            
        $driver_id = $request-> driver_id;
        $book_id = $request-> booking_availability_id;
        
        if(BookingAvailabilty::where('id', $book_id)->exists()){
             
            $id = BookingAvailabilty::where('id', $book_id)->first()->driver_id;
        
            $idd = driver::where('id' ,'=',$id)->update(["online_status"=>0]);
        
            $update_driverId = booking_request::where ('booking_availability_id',$book_id)->select("*")->first();
        
            $remay_payment = $update_driverId->price;
            $user_number = $update_driverId ->customer_mobile_number;
        
            $cancel_update = booking_request::where ('id',$update_driverId->id) ->update(['cancel_by_driver'=> '1']);
              
            $advance_money = User::where('mobile','=',$user_number)->select("*")->first();
            
            $paytm_money = $advance_money->paytm_money;
            $wallet_balance = $advance_money->wallet_balance;
            $advance = $advance_money->advance_pay;
              
            if($paytm_money > 0 && $wallet_balance > 0){
                $advanceaddition = $paytm_money + $wallet_balance;
                $userdata = User::where('mobile','=',$user_number)->update(['advance_pay'=>$advanceaddition, 'wallet_balance' =>'0','paytm_money'=>'0' ]);
            }elseif($advance > 0 &&  $wallet_balance > 0 ){
                $advanceaddition =  $advance + $wallet_balance;
                $userdata = User::where('mobile','=',$user_number)->update(['advance_pay' => $advanceaddition,  'wallet_balance' => '0','paytm_money' => '0']); 
            }elseif($paytm_money > 0){
                $advanceaddition = $paytm_money;
                $userdata = User::where('mobile','=',$user_number)->update(['advance_pay' => $advanceaddition, 'paytm_money' => '0']);
            }elseif($wallet_balance > 0 ){
                $advanceaddition = $wallet_balance;
                $userdata = User::where('mobile','=',$user_number)->update(['advance_pay' => $advanceaddition, 'wallet_balance' => '0']);
            }
           
            BookingAvailabilty::find($request->booking_availability_id)->delete();
        
            return ["status" => "success","response" => 200 , 'message' => "cancel ride"];
        }
    }

    
    public function cancel_notification(Request $request){
               
        $validator = Validator::make($request->all(), 
        [
            'available_id' => 'required',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 401);
        } 
            
        $request_id = $request-> available_id;
        
        $cancel_update = booking_request::where ('booking_availability_id',$request_id) ->update(['cancel_notification' => '1']);
        
        return ["status" => "success","response" => 200 , 'message' => "notification status change "];
    }
    
}