<?php

namespace App\Http\Controllers\API\v1;

use ClickSend;
use App\Models\City;
use App\Models\User;
use App\Models\State;
use App\Models\driver;
use App\Models\Customer;
// use GuzzleHttp\Client;
use Illuminate\Http\Request;
use App\Models\booking_request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\Booking\BookingAvailabilty;

class UserController extends Controller
{
    function random_string($length)
    {
        $key = '';
        $keys = array_merge(range(0, 9), range('a', 'z'));

        for ($i = 0; $i < $length; $i++) {
            $key .= $keys[array_rand($keys)];
        }
        return $key;
    }


    /**
    * @OA\Get(
    *      path="/api/v1/users",
    *      summary="Users List",
    *      description="Returns list of projects",
    *      @OA\Response(
    *          response=200,
    *          description="OK",
    *          @OA\JsonContent()
    *       ),
    *      @OA\Response(
    *          response=401,
    *          description="Unauthenticated",
    *      ),
    *      @OA\Response(
    *          response=403,
    *          description="Forbidden"
    *      )
    *     )
    */


    function index(Request $request)
    {
        $userdata = User::orderBy('id', 'desc')->get();
        return response()->json(['userdetails' => $userdata]);
    }


    function getStateDetails(Request $request)
    {
        // $statedata = State::orderBy('name', 'asc')->get();
        $statedata = State::where('name', 'WEST BENGAL')->get();
        return response()->json(['stateDetails' => $statedata]);
    }


    function getCityDetails(Request $request)
    {
        // Validate the request to ensure 'state_id' is provided
        $validator = Validator::make(
            $request->all(),
            [
                'state_id' => 'required|integer', // Ensures it's a valid integer in the states table
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        }

        // Fetch city data based on the validated 'state_id'
        $citydata = City::where('state_id', $request->state_id)
            ->orderBy('name', 'asc')
            ->get();

        return response()->json(['cityDetails' => $citydata]);
    }


    /**
    * @OA\Post(
    *      path="/api/v1/customer/registercustomer",
    *      summary="Customer Registration",
    *       tags={"customer"},
    *      description="Register the Customer",
    * @OA\Parameter(
    *          name="email",
    *          in="query",
    *          description="provide email address",
    *           required=false,
    *       ),
    * @OA\Parameter(
    *          name="mobile",
    *          in="query",
    *          description="provide Mobile Number",
    *           required=true,
    *       ),
    * @OA\Parameter(
    *          name="otp",
    *          in="query",
    *          description="Provide Otp",
    *           required=true,
    *       ),
    *      @OA\Response(
    *          response=401,
    *          description="Unauthenticated",
    *      ),
    *      @OA\Response(
    *          response=403,
    *          description="Forbidden"
    *      )
    *     )
    */


    function registerCustomer(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'name' => 'required|max:100',
                'mobile' => 'required|numeric|digits:10'
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        }

        $email = $request->email;
        $mobile = $request->mobile;
        // $otp = $request->otp;
        $remembertoken = time() . $this->random_string(25);
        $encryptedtoken = Hash::make($remembertoken);
        $role = 3;
        $usertype = 1;

        if (User::where('mobile', '=', $mobile)->exists()) {

            $uid = User::where('mobile', '=', $mobile)->first()->id;
            $users = User::find($uid);
            $users->customer_name = $request->name;
            $users->email = $email;
            $users->role = $role;
            $users->mobile_verify_status = '1';
            $users->status = '1';
            $users->user_type = $usertype;
            $users->remember_token = $encryptedtoken;
            $users->is_register_done = 1;

            if($email != "")
            {
                if (User::where('email', '=', $email)->exists()) {
                    return response()->json([
                        'status_code' => 409,
                        'message' => 'Email already exists'
                    ], 409);
                }
            }

            if ($users->save()) {
                // $this->sendOtp($mobile,$otp);
                return response()->json([
                    'status_code' => 200,
                    'message' => 'success',
                    'token' => $remembertoken
                ], 200);
            } else {
                return response()->json([
                    'status_code' => 500,
                    'message' => 'Failed to update customer'
                ], 500);
            }

        } else {

            $users = new User();
            $users->email = $email;
            $users->mobile = $mobile;
            // $users->otp = $otp;
            $users->role = $role;
            $users->user_type = $usertype;
            $users->mobile_verify_status = '1';
            $users->status = '1';
            $users->remember_token = $encryptedtoken;
            $users->is_register_done = 1;

            if ($users->save()) {
                // $this->sendOtp($mobile,$otp);
                return response()->json([
                    'status_code' => 201,
                    'message' => 'success',
                    'token' => $remembertoken
                ], 201);
            } else {
                return response()->json([
                    'status_code' => 500,
                    'message' => 'Failed to create customer'
                ], 500);
            }
            
        }
    }


    // function registerCustomerOLD(Request $request)
    // {
    //     $validator = Validator::make(
    //         $request->all(),
    //         [
    //             'mobile' => 'required',
    //             'otp' => 'required',
    //             'email' => 'required',
    //         ]
    //     );

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status_code' => 422,
    //             'message' => $validator->errors()
    //         ], 422);
    //     }

    //     $email = $request->email;
    //     $mobile = $request->mobile;
    //     $otp = $request->otp;
    //     $remembertoken = time() . $this->random_string(25);
    //     $encryptedtoken = Hash::make($remembertoken);
    //     $role = 3;
    //     $usertype = 1;

    //     if (User::where([['mobile', '=', $mobile]])->exists()) {
    //         $uid = User::where('mobile', '=', $mobile)->first()->id;
    //         $users = User::find($uid);
    //         $users->email = $email;
    //         // $users->status = $ot1;
    //         // $users-> mobile_verify_status = $mobile = 1;
    //         $users->role = $role;
    //         $users->mobile_verify_status = '1';
    //         $users->status = '1';
    //         $users->user_type = '1';
    //         // $users->registration_status = 1;
    //         $users->remember_token = $encryptedtoken;

    //         if (User::where('email', '=', $email)->exists()) {
    //             return ["message" => "email already exists "];
    //         }
    //         if ($users->save()) {
    //             // $this->sendOtp($mobile,$otp);
    //             return ["message" => "success", "token" => $remembertoken];
    //         } else {
    //             return ["message" => 0];
    //         }
    //     } else {
    //         $users = new User();
    //         $users->email = $email;
    //         $users->mobile = $mobile;
    //         $users->otp = $otp;
    //         $users->role = $role;
    //         $users->user_type = '1';
    //         $users->mobile_verify_status = '1';
    //         $users->status = '1';
    //         // $users->registration_status = 1;
    //         $users->remember_token = $encryptedtoken;
    //         $msg = $otp;
    //         if ($users->save()) {
    //             // $this->sendOtp($mobile,$otp);
    //             return [
    //                 "message" => "success",
    //                 "token" => $remembertoken
    //             ];
    //         } else {
    //             return ["message" => 0];
    //         }
    //     }
    // }


    /**
    * @OA\Post(
    *      path="/api/v1/registerphone",
    *      summary="Register Mobile Number",
    *      description="Mobile number registration",
    *      @OA\Response(
    *          response=200,
    *          description="OK",
    *          @OA\JsonContent()
    *       ),
    * @OA\Parameter(
    *          name="mobile",
    *          in="query",
    *          description="provide Mobile Number",
    *           required=true,
    *       ),
    *      @OA\Response(
    *          response=401,
    *          description="Unauthenticated",
    *      ),
    *      @OA\Response(
    *          response=403,
    *          description="Forbidden"
    *      )
    *     )
    */


    function checkContact(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'mobile' => 'required',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        }

        //$otp = rand(100000, 999999);
        $otp = '123456';
        $mobile = $request->mobile;
        $token = $request->device_token;
        $userType = $request->user_type;

        if (User::where('mobile', '=', $mobile)
                ->where(function ($query) {
                    $query->where('user_type', '0')
                        ->orWhere('user_type', '2');
                })
                ->exists()) {

            // Retrieve the user record matching the mobile number
            $number = User::where('mobile', '=', $mobile)->first();

            // Update the token for the driver if the user is found
            if ($number) {
                Driver::where('user_id', $number->id)->update(['token' => $token]);
                $driver_steps = Driver::select('is_driver_register', 'is_pin_set', 'is_license_uploaded', 'is_profile_image_uploaded')
                ->where('user_id', $number->id)->first();

                $user_details = User::where('mobile', $mobile)->first();
                $driver_details = Driver::where('user_id', $number->id)->first();
            }

            // Return the response for already registered number
            return response()->json([
                "status_code" => 409,
                "uid" => $number->id,
                'driver_steps' => $driver_steps,
                "mobile" => $number->mobile,
                'user_details' => $user_details,
                'driver_details' => $driver_details,
                "message" => "This number is already registered as a driver"
            ], 409);
        } else {
            $userdetail = User::where('mobile', '=', $mobile)->first();
            $role = 3;

            if ($userdetail) {
                $uid = $userdetail->id;
                $mobile_verify_status = $userdetail->mobile_verify_status;
                $otpverificationstatus = $mobile_verify_status;

                if (User::where([['mobile', '=', $mobile]])->exists() && $otpverificationstatus == 0) {
                    $otpcount = $userdetail->otp_count;
                    $counter = $otpcount + 1;
                    /* if ($counter < 3) { */
                        if ($otpverificationstatus != 1) {
                            $users = User::find($uid);
                            $users->mobile = $mobile;
                            $users->otp = $otp;
                            $users->otp_count = $counter;
                            $users->role = $role;
                            
                            if ($users->save()) {
                                //$result = $this->sendOtp($mobile, $otp);
                                return response()->json([
                                    "status_code" => 200,
                                    "message" => "success",
                                    "isotpverified" => $otpverificationstatus,
                                    "otp" => $otp,
                                    /* "results" => $result, */
                                    "uid" => $uid
                                ], 200);
                            } else {
                                return response()->json([
                                    "status_code" => 500,
                                    "message" => "Failed to update user"
                                ], 500);
                            }
                        } else {
                            return response()->json([
                                "status_code" => 200,
                                "message" => "success",
                                "isotpverified" => $otpverificationstatus,
                                "uid" => $uid,
                                "mobile" => $userdetail->mobile
                            ], 200);
                        }
                    /* } else {
                        return response()->json([
                            "status_code" => 403,
                            "message" => "Your account has been blocked. Please contact the administrator.",
                            "uid" => $uid
                        ], 403);
                    } */
                } else if (User::where([['mobile', '=', $mobile]])->exists() && $otpverificationstatus == 1) {

                    if(User::where([['mobile', '=', $mobile]])->where('user_type', 1)->exists())
                    {
                        $customer_steps = User::select('is_register_done', 'is_pin_set', 'is_profile_picture_uploaded')
                                        ->where('id', $uid)->first();

                        return response()->json([
                            "status_code" => 409,
                            "message" => "Already registered",
                            "uid" => $uid,
                            'customer_steps' => $customer_steps,
                            "mobile" => $userdetail->mobile
                        ], 409);

                    } else if( User::where([['mobile', '=', $mobile]])->Where('user_type', '2')->exists() )
                    {
                        Driver::where('user_id', $uid)->update(['token' => $token]);

                        $driver_steps = Driver::select('is_driver_register', 'is_pin_set', 'is_license_uploaded', 'is_profile_image_uploaded')
                                        ->where('user_id', $uid)->first();
                        
                        $user_details = User::where('mobile', $mobile)->first();
                        $driver_details = Driver::where('user_id', $uid)->first();

                        return response()->json([
                            "status_code" => 409,
                            "message" => "Already registered",
                            "uid" => $uid,
                            'driver_steps' => $driver_steps,
                            'user_details' => $user_details,
                            'driver_details' => $driver_details,
                            "mobile" => $userdetail->mobile
                        ], 409);

                    } else {

                        return response()->json([
                            "status_code" => 409,
                            "message" => "Already registered",
                            "uid" => $uid,                            
                            "mobile" => $userdetail->mobile
                        ], 409);

                    }                   
                    
                } else {
                    $users = new User();
                    $users->mobile = $mobile;
                    $users->otp = $otp;
                    $users->role = $role;
                    $users->otp_count = 1;
                    $users->user_type = $userType;
                    if ($users->save()) {
                        //$result = $this->sendMockupOtp($mobile, $otp);
                        return response()->json([
                            "status_code" => 200,
                            "message" => "success",
                            "isotpverified" => 0,
                            /* "results" => $result, */
                            "uid" => $users->id,                            
                            "mobile" => $users->mobile
                        ], 200);
                    } else {
                        return response()->json([
                            "status_code" => 500,
                            "message" => "Failed to register user"
                        ], 500);
                    }
                }
            } else {
                $users = new User();
                $users->mobile = $mobile;
                $users->otp = '123456';
                $users->role = $role;
                $users->otp_count = 1;
                $users->user_type = $userType;
                if ($users->save()) {
                    $result = [
                        'mobile' => $mobile,
                        'otp' => '123456',
                        'otp_count' => 1
                    ];
                    return response()->json([
                        "status_code" => 200,
                        "message" => "success",
                        "isotpverified" => 0,
                        "results" => $result
                    ], 200);
                } else {
                    return response()->json([
                        "status_code" => 500,
                        "message" => "Failed to register user"
                    ], 500);
                }
            }
        }
    }


    function checkContact11(Request $request)
    {
        $mobile = $request->mobile;
        $usertype = $request->user_type;
        if (User::where('user_type', $usertype)->exists()) {
            $userexits = User::where('user_type', $usertype)->select('user_type')->first();

            if ($userexits->user_type == 0) {
                try {
                    $userid = User::where('mobile', $mobile)->first()->id;
                } catch (\Exception $e) {
                    $otp = rand(100000, 999999);
                    $mobile = $request->mobile;
                    $role = 3;
                    if ($mobile == "999999999999") {
                        return ["message" => "success", "isotpverified" => 0];
                    }
                    $users = new User();
                    $users->mobile = $mobile;
                    $users->otp = $otp;
                    $users->role = $role;
                    $users->otp_count = 1;
                    $users->user_type = $usertype;
                    $users->password = Hash::make($otp);
                    $msg = $otp;
                    if ($users->save()) {
                        $result = $this->sendOtp($mobile, $otp);
                        return ["message" => "success", "isotpverified" => 0, "status" => 'null', "otp" => $otp, "results" => $result];
                    } else {
                        return ["message" => 0];
                    }
                }
                if (User::where('mobile', $mobile)->exists()) {
                    $exits = driver::where('user_id', '=', $userid)->select('id', 'name')->get();

                    if (driver::where('user_id', '=', $userid)->select('id')->exists()) {
                        return [
                            "status" => $exits,
                            "message" => 'already exits'
                        ];

                    } else {
                        $otp = rand(100000, 999999);
                        $mobile = $request->mobile;
                        $role = 3;
                        if ($mobile == "999999999999") {
                            return ["message" => "success", "isotpverified" => 0];
                        }
                        if (User::where([['mobile', '=', $mobile]])->exists()) {

                            $userdetail = User::where('mobile', '=', $mobile)->first();
                            // print_r($userdetail);die();
                            $otpverificationstatus = $userdetail->otp_verification_status;
                            $uid = $userdetail->id;
                            $otpcount = $userdetail->otp_count;
                            $counter = $otpcount + 1;
                            if ($counter != 3) {
                                if ($otpverificationstatus != 1) {
                                    $users = User::find($uid);
                                    $users->mobile = $mobile;
                                    $users->otp = $otp;
                                    $users->otp_count = $counter;
                                    $users->user_type = $usertype;
                                    $users->role = $role;
                                    if ($users->save()) {
                                        $result = "";
                                        if ($otpverificationstatus != 1) {

                                            $result = $this->sendOtp($mobile, $otp);
                                        }
                                        return ["message" => "success", "isotpverified" => $otpverificationstatus, "otp" => $otp, "results" => $result];
                                    } else {
                                        return ["message" => 0];
                                    }
                                } else {
                                    return ["message" => "success", "mobile" => "all ready send otp", "isotpverified" => $otpverificationstatus];
                                }
                            } else {
                                return ["message" => "Your account has been blocked. Please contact to administer."];
                            }
                        } else {
                            $users = new User();
                            $users->mobile = $mobile;
                            $users->otp = $otp;
                            $users->role = $role;
                            $users->otp_count = 1;
                            $users->password = Hash::make($otp);
                            $msg = $otp;
                            if ($users->save()) {
                                $result = $this->sendOtp($mobile, $otp);
                                return ["message" => "success", "isotpverified" => 0, "status" => 'null', "otp" => $otp, "results" => $result];
                            } else {
                                return ["message" => 0];
                            }
                        }
                    }
                }
            } elseif ($userexits->user_type == 1) {
                try {
                    $userid = User::where('mobile', $mobile)->first()->id;
                } catch (\Exception $e) {
                    $otp = rand(100000, 999999);
                    $mobile = $request->mobile;
                    $role = 3;
                    if ($mobile == "999999999999") {
                        return ["message" => "success", "isotpverified" => 0];
                    }
                    $users = new User();
                    $users->mobile = $mobile;
                    $users->otp = $otp;
                    $users->role = $role;
                    $users->otp_count = 1;
                    $users->user_type = $usertype;
                    $users->password = Hash::make($otp);
                    $msg = $otp;
                    if ($users->save()) {
                        $result = $this->sendOtp($mobile, $otp);
                        return ["message" => "success", "isotpverified" => 0, "status" => 'null', "otp" => $otp, "results" => $result];
                    } else {
                        return ["message" => 0];
                    }
                }
                if (User::where('mobile', $mobile)->exists()) {
                    $exits = Customer::where('user_id', '=', $userid)->select('id', 'email')->get();

                    if (Customer::where('user_id', '=', $userid)->select('id')->exists()) {
                        return [
                            "status" => $exits,
                            "message" => 'already exits'
                        ];
                    } else {
                        $otp = rand(100000, 999999);
                        $mobile = $request->mobile;
                        $role = 3;
                        if ($mobile == "999999999999") {
                            return ["message" => "success", "isotpverified" => 0];
                        }
                        if (User::where([['mobile', '=', $mobile]])->exists()) {

                            $userdetail = User::where('mobile', '=', $mobile)->first();
                            // print_r($userdetail);die();
                            $otpverificationstatus = $userdetail->otp_verification_status;
                            $uid = $userdetail->id;
                            $otpcount = $userdetail->otp_count;
                            $counter = $otpcount + 1;
                            if ($counter != 3) {
                                if ($otpverificationstatus != 1) {
                                    $users = User::find($uid);
                                    $users->mobile = $mobile;
                                    $users->otp = $otp;
                                    $users->otp_count = $counter;
                                    $users->user_type = $usertype;
                                    $users->role = $role;
                                    if ($users->save()) {
                                        $result = "";
                                        if ($otpverificationstatus != 1) {
                                            $result = $this->sendOtp($mobile, $otp);
                                        }
                                        return ["message" => "success", "isotpverified" => $otpverificationstatus, "otp" => $otp, "results" => $result];
                                    } else {
                                        return ["message" => 0];
                                    }
                                } else {
                                    return ["message" => "success", "mobile" => "all ready send otp", "isotpverified" => $otpverificationstatus];
                                }
                            } else {
                                return ["message" => "Your account has been blocked. Please contact to administer."];
                            }
                        } else {
                            $users = new User();
                            $users->mobile = $mobile;
                            $users->otp = $otp;
                            $users->role = $role;
                            $users->otp_count = 1;
                            $users->password = Hash::make($otp);
                            $msg = $otp;
                            if ($users->save()) {
                                $result = $this->sendOtp($mobile, $otp);
                                return ["message" => "success", "isotpverified" => 0, "status" => 'null', "otp" => $otp, "results" => $result];
                            } else {
                                return ["message" => 0];
                            }
                        }
                    }
                }
            }
        }
        // try {
            // $userid = User::where('mobile', $mobile)->first()->id;
        // } 
        // catch (\Exception $e) {
        //         $otp =  rand(100000,999999);
        //               $mobile = $request->mobile;
        //               $role = 3;
        //               if($mobile=="999999999999")
        //         {
        //             return ["message"=>"success","isotpverified"=>0];
        //         }
        //           $users = new User();
        //             $users->mobile = $mobile;
        //             $users->otp = $otp;
        //             $users->role = $role;
        //             $users->otp_count =1;
        //             $users->user_type = $usertype;
        //             $users->password = Hash::make($otp);
        //             $msg = $otp;
        //              if($users->save()){
        //                 $result =   $this->sendOtp($mobile,$otp);
        //                 return ["message"=>"success","isotpverified"=>0,"status"=>'null',"otp"=>$otp,"results"=>$result];
        //             }else{
        //                 return ["message"=>0];
        //             }

        // }

        //          if(User::where('mobile',$mobile)->exists())
        //          { 
        //              $exits = driver::where('user_id','=',$userid)->select('id','name')->get();

        //               if(driver::where('user_id','=',$userid)->select('id')->exists()){
        //                   return [
        //                       "status" =>$exits,
        //                       "message"=>'already exits'];

        //               }
        //           else{   
        //               $otp =  rand(100000,999999);
        //               $mobile = $request->mobile;
        //               $role = 3;
        //               if($mobile=="999999999999")
        //         {
        //             return ["message"=>"success","isotpverified"=>0];
        //         }
        //           if(User::where([['mobile','=',$mobile]])->exists()){

        //             $userdetail =User::where('mobile','=',$mobile)->first();
        //             // print_r($userdetail);die();
        //             $otpverificationstatus = $userdetail->otp_verification_status;
        //             $uid = $userdetail->id;
        //             $otpcount = $userdetail->otp_count;
        //             $counter = $otpcount+1;
        //             if($counter!=3){
        //                 if($otpverificationstatus!=1){
        //                      $users = User::find($uid);
        //                     $users->mobile = $mobile;
        //                     $users->otp = $otp;
        //                     $users->otp_count =$counter;
        //                      $users->user_type = $usertype;
        //                     $users->role = $role;
        //                     if($users->save()){
        //                          $result="";
        //                           if($otpverificationstatus!=1)
        //                         {
        //                             $result =   $this->sendOtp($mobile,$otp);
        //                         } return ["message"=>"success","isotpverified"=>$otpverificationstatus,"otp"=>$otp,"results"=>$result];
        //                     }else{
        //                         return ["message"=>0];
        //                     }
        //                     }else{
        //                     return ["message"=>"success","mobile"=>"all ready send otp","isotpverified"=>$otpverificationstatus];
        //                   }
        //                 }
        //                 else {
        //                      return ["message"=>"Your account has been blocked. Please contact to administer."];
        //                 }
        //             }
        //             else{
        //                   $users = new User();
        //             $users->mobile = $mobile;
        //             $users->otp = $otp;
        //             $users->role = $role;
        //             $users->otp_count =1;
        //             $users->password = Hash::make($otp);
        //             $msg = $otp;
        //              if($users->save()){
        //                 $result =   $this->sendOtp($mobile,$otp);
        //                 return ["message"=>"success","isotpverified"=>0,"status"=>'null',"otp"=>$otp,"results"=>$result];
        //             }else{
        //                 return ["message"=>0];
        //             }

        //             }
        // } 

        //       }  

    }


    /**
    * @OA\Post(
    *      path="/api/v1/otpverification",
    *      summary="Verify Otp Code",
    *      description="Verify Otp Code",
    *      @OA\Response(
    *          response=200,
    *          description="OK",
    *          @OA\JsonContent()
    *       ),
    * @OA\Parameter(
    *          name="mobile",
    *          in="query",
    *          description="provide Mobile Number",
    *           required=true,
    *       ),
    * @OA\Parameter(
    *          name="otp_code",
    *          in="query",
    *          description="provide otp Code",
    *           required=true,
    *       ),
    *      @OA\Response(
    *          response=401,
    *          description="Unauthenticated",
    *      ),
    *      @OA\Response(
    *          response=403,
    *          description="Forbidden"
    *      )
    *     )
    */


    function otpvalidation(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'mobile' => 'required|numeric|digits:10',
                'otp_code' => 'required|numeric|digits:6',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        }

        $phonenumber = $request->mobile;
        $otpcode = $request->otp_code;

        // Check if the OTP and mobile match an existing user
        $user = User::where([
            ['mobile', '=', $phonenumber],
            ['otp', '=', $otpcode]
        ])->first();

        if ($user) {
            $uid = $user->id;
            $activetoken = time() . $this->random_string(25);
            $encryptedtoken = Hash::make($activetoken);

            // Update user details
            $user->otp_count = 0;
            $user->remember_token = $encryptedtoken;
            $user->mobile_verify_status = '1';
            $user->status = '1';
            $user->save();

            return response()->json([
                "status_code" => 200,
                "message" => "success",
                "userid" => $uid,
                "status" => $user->status,
                "token" => $activetoken
            ], 200);
        } else {
            // Check if the user exists by mobile
            $user = User::where('mobile', '=', $phonenumber)->first();

            if ($user) {
                $uid = $user->id;
                $otpcount = $user->otp_count;
                $counter = $otpcount + 1;

               /*  if ($counter < 3) { */
                    // Increment OTP attempt count
                    $user->otp_count = $counter;
                    $user->save();

                    return response()->json([
                        "status_code" => 401,
                        "message" => "Incorrect OTP. Attempts remaining: " . (3 - $counter),
                        "userid" => $uid
                    ], 401);
               /*  } else {
                    // Block the account after 3 failed attempts
                    $user->status = '0'; // Block user
                    $user->save();

                    return response()->json([
                        "status_code" => 403,
                        "message" => "Your account has been blocked. Please contact the administrator.",
                        "userid" => $uid
                    ], 403);
                } */
            } else {
                return response()->json([
                    "status_code" => 404,
                    "message" => "User not found"
                ], 404);
            }
        }
    }


    function sendOtp($mobile, $message)
    {
        // require_once(__DIR__ . '/vendor/autoload.php');
        // Configure HTTP basic authorization: BasicAuth
        $config = ClickSend\Configuration::getDefaultConfiguration()
            ->setUsername('support24x7@liftdedoo.com')
            ->setPassword('C1C527F4-9E0C-43FD-5592-8D8D5685A069');

        $apiInstance = new ClickSend\Api\SMSApi(new \GuzzleHttp\Client(), $config);
        $msg = new \ClickSend\Model\SmsMessage();
        $msg->setBody($message . " is verification code of liftdedoo. Please dnt share this with anyone");
        $msg->setTo("+91" . $mobile);
        $msg->setSource("sdk");

        // \ClickSend\Model\SmsMessageCollection | SmsMessageCollection model
        $sms_messages = new \ClickSend\Model\SmsMessageCollection();
        $sms_messages->setMessages([$msg]);

        try {
            $result = $apiInstance->smsSendPost($sms_messages);
            return $result;
        } catch (Exception $e) {
            echo 'Exception when calling SMSApi->smsSendPost: ', $e->getMessage(), PHP_EOL;
        }
    }


    /**
    * @OA\Post(
    *      path="/api/v1/getuserdetail",
    *      summary="Get details",
    *      description="get user detail",
    *      @OA\Response(
    *          response=200,
    *          description="OK",
    *          @OA\JsonContent()
    *       ),
    * @OA\Parameter(
    *          name="mobile",
    *          in="query",
    *          description="provide Mobile Number",
    *           required=true,
    *       ),
    *      @OA\Response(
    *          response=401,
    *          description="Unauthenticated",
    *      ),
    *      @OA\Response(
    *          response=403,
    *          description="Forbidden"
    *      )
    *     )
    */
    
    
    function mydetails(Request $request)
    {
        $mobilenumber = $request->mobile;
        $details = User::where('mobile', '=', $mobilenumber)->first();

        return ["details" => $details];
    }

    public function stateotpverification(Request $request)
    {
        $all_state = State::orderBy('name')->get();

        if ($all_state) {
            return [
                "code" => 201,
                "status" => "success",
                "state" => $all_state,
                "message" => "state"
            ];
        } else {
            return [
                "code" => 200,
                "status" => "failed",
                "message" => "Not found"
            ];
        }
    }

    // get city name with alphabetical 
    public function cityotpverification(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'state_id' => 'required',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()]);
        }

        $select = City::where('state_id', $request->state_id)->select('id', 'name')->orderBy('name')->get();

        if ($select) {
            return [
                "code" => 201,
                "status" => "success",
                "city" => $select,
                "message" => "city"
            ];
        } else {
            return [
                "code" => 200,
                "status" => "failed",
                "message" => "Not found"
            ];
        }
    }

    

    public function CustomerDetail(Request $request)
    {
        $mobile = $request->customer_mobile_number;

        if (User::where('mobile', '=', $mobile)->first()) {
            $userid = User::where('mobile', '=', $mobile)->first()->id;

            if (booking_request::where('customer_mobile_number', '=', $mobile)->where('status', '!=', 2)->where('cancel_by_driver', '!=', '1')->select('booking_availability_id')->exists()) {

                $avai_id = booking_request::where('customer_mobile_number', '=', $mobile)->where('status', '!=', 2)->where('cancel_by_driver', '!=', '1')->first();

                if (BookingAvailabilty::where('id', '=', $avai_id->booking_availability_id)->select('id')->exists()) {
                    $customer_req_data = booking_request::where('customer_mobile_number', $mobile)
                        ->where('booking_requests.status', '!=', 2)->where('booking_requests.cancel_by_driver', '!=', '1')
                        ->leftJoin('booking_availabilties', 'booking_requests.booking_availability_id', '=', 'booking_availabilties.id')
                        ->leftjoin('drivers', 'booking_availabilties.driver_id', '=', 'drivers.id')
                        ->leftjoin('users', 'drivers.user_id', '=', 'users.id')
                        ->leftjoin('vehicles', 'booking_availabilties.vehicle_id', '=', 'vehicles.id')
                        ->leftjoin('vehicle_types', 'vehicles.vehicle_type_id', '=', 'vehicle_types.id')
                        ->select('booking_requests.*', 'booking_availabilties.*', 'drivers.*', 'users.*', 'vehicles.*', 'vehicle_types.*')->get();
                } else {
                    $customer_req_data = [];
                }
            } else {
                $customer_req_data = [];
            }

            $pickuplatlng = "";
            $droplatlng = "";
            $pickup_location = "";
            $locationsData = [];
            $arrLatLon = [];
            $current_customer_data = [];
            $customer_cancelride = [];

            $current_lat = $request->current_lat;
            $current_long = $request->current_long;            

            if( $current_lat != "" && $current_long != "" )
            {                
                $locationsData = driver::select(DB::raw('*, SQRT(POW(69.1 * (currentlatitude - ' . $current_lat . '), 2) + POW(69.1 * (' .$current_long . '-currentlongitude) * COS(currentlatitude / 57.3), 2)) AS distance'))
                    ->havingRaw('distance < 31')->OrderBy('distance')->get();
    
                $arrLatLon = $locationsData->toArray();
    
                $current_customer_data = User::select(
                    'customer_name',
                    'mobile',
                    'email',
                    DB::raw('CASE WHEN customer_profile_image IS NULL THEN "https://uat.liftdedoo.com/public/storage/customer_profile/no_image.jpg" ELSE CONCAT("https://uat.liftdedoo.com/public/storage/customer_profile/", customer_profile_image) END AS customer_profile_image')
                    )->where('mobile', '=', $mobile)->get();
    
                $customer_cancelride = booking_request::where('customer_mobile_number', $mobile)->where('cancel_by_driver', '!=', '0')->select('booking_availability_id', 'cancel_by_driver', 'cancel_notification', 'price', 'pickup_lat', 'pickup_long', 'destinationLat', 'destinationLog')->get();
    
                if (isset($customer_cancelride)) {
                    //         foreach($customer_cancelride as $customer_cancel){
                    //             $customer_cancelride[]= array(
                    //                 "booking_request_id" =>$customer_cancel->id,
                    //                 'cancel_by_driver'   =>$customer_cancel->cancel_by_driver,
                    //                 'cancel_notification' =>$customer_cancel->cancel_notification,
                    //                 'price'              =>$customer_cancel->price,
                    //                 'start_location'     =>$customer_cancel->start_location,
                    //                 'end_location'       =>$customer_cancel->end_location,
    
                    //                 );
                    //   }
                } else {
                    $customer_cancelride = [];
                }
            }

            return [
                "code" => 201,
                "status" => 'success',
                "req_data" => $customer_req_data,
                "cancel_by_driver" => $customer_cancelride,
                "current_customer" => $current_customer_data,
                "drivers" => $arrLatLon
            ];

        } else {
            return [
                "code" => 200,
                "status" => 'failed',
            ];
        }
    }


    /* Customer Pin */
    public function setCustomerPinNo(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'mobile' => 'required|digits:10', // Ensuring valid 10-digit mobile number
                'pin_no' => 'required|max:6' // Assuming PIN has a valid length
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        }

        $mobile = $request->mobile;
        $pin = $request->pin_no;

        $user = User::where('mobile', $mobile)->first();
        

        if (!$user) {
            return response()->json([
                "status_code" => 404,
                "message" => "User not found"
            ], 404);
        }

        DB::beginTransaction(); // Start the transaction

        try {
            // Update user details
            $user->customer_pin = $pin;
            $user->is_pin_set = 1;
            $user->save();

          

            DB::commit(); // Commit the transaction

            return response()->json([
                "status_code" => 200,
                "message" => "Customer Pin added successfully!",
                'userDetails' => $user,
                
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack(); // Rollback on failure

            return response()->json([
                "status_code" => 500,
                "message" => "Failed to set customer pin. Error: " . $e->getMessage()
            ], 500);
        }
    }

    public function fetchCustomerPinNo(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'mobile' => 'required|digits:10', // Ensure valid 10-digit mobile number
                'pin_no' => 'required|max:6' // Validate PIN length
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        }

        $mobile = $request->mobile;
        $pin = $request->pin_no;

        $user = User::where('mobile', $mobile)->where('customer_pin', $pin)->first();
       
        if (!$user) {
            return response()->json([
                "status_code" => 404,
                "message" => "User not found or PIN does not match"
            ], 404);
        }

        // Hide the 'otp', 'otp_verification_status', 'otp_count' and 'role' field
        $user->makeHidden(['otp','otp_verification_status','otp_count','role']);

        return response()->json([
            "status_code" => 200,
            'userDetails' => $user,            
            "message" => "Customer details fetched successfully!"
        ], 200);
    }

    function uploadCustomerProfilePhoto(Request $request)
    {     
        $mobile = $request->mobile_number;
        $userid = User::where('mobile','=',$mobile)->first()->id;
        $user = User::find($userid);
        // dd($userid);
        if($user){

            if($request->file('profile_image')) 
            {
                $file = $request->file('profile_image');
                $filename = time().'_'.$file->getClientOriginalName();
                $filePath = public_path() . '/storage/customer_profile/';
                $file->move($filePath, $filename);
            }
            
            $user->customer_profile_image = $filename;
            $user->is_profile_picture_uploaded = 1;
            
            if($user->save())
            {       
                return [
                    "code" => 200,
                    "message" => "success",
                    "image_url" => "https://uat.liftdedoo.com/public/storage/customer_profile/$filename"
                ];
            }
           
        }else{
            return [
                "code" => 401,
                "message" => "failed"
            ];
        }
    }

    public function toto_driver_login(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'mobile' => 'required|digits:10', // Ensure valid 10-digit mobile number
                'pin_no' => 'required|max:4' // Validate PIN length
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        }

        $mobile = $request->mobile;
        $pin = $request->pin_no;

        $user = User::where('mobile', $mobile)->where('driver_pin', $pin)->first();
        

        if (!$user) {
            return response()->json([
                "status_code" => 404,
                "message" => "User not found or PIN does not match"
            ], 404);

        } 

        $driver_details = Driver::where('user_id', $user->id)->first();

        // Hide the 'otp', 'otp_verification_status', 'otp_count' and 'role' field
        $user->makeHidden(['otp','otp_verification_status','otp_count','role']);

        return response()->json([
            "status_code" => 200,
            'userDetails' => $user,
            'driverDetails' => $driver_details,
            "message" => "Driver details fetched successfully!"
        ], 200);
    }

    public function customer_login(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'mobile' => 'required|digits:10', // Ensure valid 10-digit mobile number
                'pin_no' => 'required|max:4' // Validate PIN length
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status_code' => 422,
                'message' => $validator->errors()
            ], 422);
        }

        $mobile = $request->mobile;
        $pin = $request->pin_no;

        $user = User::where('mobile', $mobile)->where('customer_pin', $pin)->first();
        

        if (!$user) {
            return response()->json([
                "status_code" => 404,
                "message" => "User not found or PIN does not match"
            ], 404);
        }

        // Hide the 'otp', 'otp_verification_status', 'otp_count' and 'role' field
        $user->makeHidden(['otp','otp_verification_status','otp_count','role']);

        return response()->json([
            "status_code" => 200,
            'userDetails' => $user,            
            "message" => "Customer details fetched successfully!"
        ], 200);
    }



    public function myProfile(Request $request) {
        // Validate the request
        $validator = Validator::make(
            $request->all(),
            [
                'mobile' => 'required|digits:10', // Ensuring valid 10-digit mobile number
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'message' => $validator->errors()
            ], 422);
        }
    
        // Find the user ID based on the mobile number
        $user = User::where('mobile', $request->mobile)->first();
    
        if (!$user) {
            return response()->json([
                "code" => 400,
                "status" => "failed",
                "message" => "No Customer Found"
            ]);
        } else {
            return response()->json([
                "code" => 200,
                "status" => "success",
                "message" => "Record Found",
                "data" => $user,
            ]);
        }
    }



    public function myProfileUpdate(Request $request) {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'mobile' => 'required|digits:10|exists:users,mobile', // Ensure mobile exists but cannot be changed
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Profile image validation
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'message' => $validator->errors()
            ], 422);
        }
    
        // Find the user based on the mobile number (cannot be changed)
        $user = User::where('mobile', $request->mobile)->first();
    
        if (!$user) {
            return response()->json([
                "code" => 400,
                "status" => "failed",
                "message" => "No Customer Found"
            ]);
        }

        // Handle profile image update based on is_profile_picture_uploaded
        $filename = $user->profile_image; // Keep old profile image by default

        if ($request->hasFile('profile_image') && $user->is_profile_picture_uploaded == 0) {
            // Delete old image if exists
            if (!empty($user->profile_image) && file_exists(public_path('storage/Vehicle/' . $user->profile_image))) {
                unlink(public_path('storage/Vehicle/' . $user->profile_image));
            }

            // Upload new image
            $file = $request->file('profile_image');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('storage/Vehicle/'), $filename);

            // Mark profile image as uploaded
            $user->is_profile_picture_uploaded = 1;
        }

        // Update user details (excluding mobile)
        $user->update([
            'customer_name' => $request->name,
            'customer_profile_image' => $filename
        ]);
    
        return response()->json([
            "code" => 200,
            "status" => "success",
            "message" => "Your Profile updated successfully",
            // "profile_image_url" => "https://uat.liftdedoo.com/public/storage/Vehicle/$filename",
        ]);
    }
}