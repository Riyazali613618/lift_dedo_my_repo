<?php

use App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::group(['prefix' => 'v1','namespace' => 'API\v1' ], function () {

    Route::group(['prefix' => 'customer'], function (){
        Route::post('registercustomer','UserController@registerCustomer');
        Route::post('searchdriver','SearchController@searchDriverAvailablity');
        Route::post('driversearch1','SearchController@driversearch');
        Route::post('updatelatlong','SearchController@updatelatlong');
        Route::post('bookdriver','BookingController@BookDriver');
        Route::post('book','BookingController@sendcustomerBookingNotification');
        Route::post('myinfo','UserController@mydetail'); 
        Route::post('future_booking','BookingController@booking_future_request');
        Route::post('delete_availablity','BookingController@delete_availablity');
        Route::post('myrides','RidesController@customerRides');
        Route::post('customerdetail','UserController@CustomerDetail');
        Route::post('custbooking','SearchController@custbookings');
        Route::get('paytmchecksum','PaytmController@index');
        Route::post('paytmchecksum','PaytmController@index');
        Route::get('validateChecksum','PaytmController@validateChecksum');
        Route::post('validateChecksum','PaytmController@validateChecksum');
        Route::post('get_myintrest','BookingController@get_myintrest');
        Route::post('assign_driver','BookingController@assign_driver');
        Route::post('notification','BookingController@sendDriverBookingNotification');
        Route::get('my-profile','UserController@myProfile');
        Route::post('my-profile-update','UserController@myProfileUpdate');
        Route::post('set_customer_pin','UserController@setCustomerPinNo');
        Route::post('get_customer_pin','UserController@fetchCustomerPinNo');
        Route::post('uploadprofilephoto','UserController@uploadCustomerProfilePhoto');
        Route::post('customer-login', 'UserController@customer_login');
        Route::post('toto-driver-booking', 'BookingController@BookTotoDriver');
        Route::post('get-driver-booking', 'BookingController@getDriverBooking');
        Route::post('is-tip-end', 'BookingController@isTripEnded');
        Route::post('is-pickup-done', 'BookingController@checkIsPickupDone');
    });

    Route::group(['prefix' => 'driver'], function (){
        Route::post('registerdriver','DriverController@driverRegistration');
        Route::post('registertoto','DriverController@totoDriverRegistration');
        Route::post('register_driver_pin','DriverController@registerDriverPinNo');
        Route::post('get_driver_pin','DriverController@fetchDriverPinNo');
        Route::post('myrides','RidesController@driverRideHistory');
        Route::post('deletevehicle','DriverController@deleteVehicle');
        Route::post('uploadlicense','DriverController@uploadLicense');
        Route::post('updateprofilephoto','DriverController@uploadProfilePhoto');
        Route::post('start_journey','BookingController@startjourney');
        Route::post('complete_journey','BookingController@complete_journey');
        Route::post('addvehicle','DriverController@registerVehicle');
        Route::post('updatevehicle','DriverController@updateVehicle');
        Route::post('myvehicles','DriverController@myvehicles');
        Route::post('addmyavailability','BookingController@adddriverBookingAvailability');
        Route::post('changeonlinestatus','BookingController@changeBookingAvailability'); 
        Route::post('myinfo','DriverController@mydetail'); 
        Route::get('terms-conditions','DriverController@termsAndConditions');
        Route::get('privacy-policy','DriverController@privacyPolicy');
        Route::get('getvehicletype','DriverController@vehicletype');
        Route::get('my-profile','DriverController@myProfile');
        Route::post('my-profile-update','DriverController@myProfileUpdate');
        Route::post('driverstatus','DriverController@onlinestatus'); 
        Route::post('VehicleDelete','DriverController@vehicledelete');
        Route::post('getbooking','getbookingController@index');
        Route::post('get_driver_future_request','BookingController@get_driver_future_request');
        Route::post('show_intrest','BookingController@show_intrest');
        Route::post('cancel-ride-by-driver','BookingController@cancel_ride_by_driver');
        Route::post('cancel-notification','BookingController@cancel_notification');
        Route::post('toto-driver-login', 'UserController@toto_driver_login');
        Route::post('toto-driver-online-status', 'BookingController@totoDriverOnline');  
        Route::post('toto-driver-booking-accept', 'BookingController@TotoDriverBookingAccept');
        Route::post('match-otp', 'BookingController@matchDriverOTP');
        Route::post('end-trip', 'BookingController@endTrip');
        Route::post('toto-driver-rating', 'BookingController@totoDriverRating');
        Route::post('get-customer-booking', 'BookingController@getCustomerBooking');
        Route::post('is-driver-online', 'BookingController@isDriverActive');
        Route::post('make-driver-offline', 'BookingController@makeDriverInActive');
    });

    Route::post("getuserdetail",'UserController@mydetails');
    Route::post("registerphone",'UserController@checkContact');
    Route::post("otpverification",'UserController@otpvalidation');
    Route::post('registerdevice','DeviceController@registerDevice');
    Route::get('users','UserController@index');

    // Fetch State
    Route::get("fetch-state",'UserController@getStateDetails');

    // Fetch City
    Route::post("fetch-city",'UserController@getCityDetails');
    
    Route::get("stateotp",'UserController@stateotpverification');
    Route::post("cityotp",'UserController@cityotpverification');
    // Vehicletypes
    Route::get('vehicletypes','VehicleController@vehicletypelist');
    // Customers
    Route::get('locations','SearchController@locationSearch');
    // Bookings        
    // Route::get('users',[API\v1\UserController::class,'index']);
    // Route::apiResource('projects', 'ProjectsApiController');
});
// Route::get('users',[UserController::class,'index']);