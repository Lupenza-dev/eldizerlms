<?php

namespace App\Http\Controllers\Api\Mobile\V2;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\UserResource;
use App\Services\OtpService;
use App\Models\Management\Customer;
use App\Models\Management\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Validator;
use Hash;
use Str;
use Log;
use Auth;
use Carbon\Carbon;
use App\Http\Requests\CompleteRegRequest;
use App\Models\Management\Intern;
use Illuminate\Support\Facades\Storage;

class RegistrationController extends Controller
{
    public function registerUser(Request $request, OtpService $otpService){
        $validator = Validator::make(
            $request->all(), [
                'first_name'       =>'required',
                'middle_name'      =>'required',
                'last_name'        =>'required',
                'phone_number'     =>'required',
                'password'        =>'required',
                'reg_type'        =>'required',
                'email'           => ['required','unique:users,email']
            ]
        );

        if ($validator->fails() ) {
            return response()->json(
                [
                    'success' => false,
                    'error_message' => $validator->errors(),
                ], 500
            );
        }
        
        $valid = $validator->valid();
        $expo_push_token =$request->expo_push_token;
        try {
            $user = DB::transaction(function() use ($valid,$expo_push_token){
            $customer_obj =Customer::create([
                'first_name'   =>$valid['first_name'],
                'middle_name'  =>$valid['middle_name'],
                'last_name'    =>$valid['last_name'],
                'phone_number' =>'255'.''.substr($valid['phone_number'], -9),
                'email'        =>$valid['email'],
                'customer_type'   =>$valid['reg_type'],
                'registration_stage' =>1,
                'uuid'               =>(string)Str::orderedUuid()
            ]);

            $user =User::create([
                'name'  =>ucwords($valid['first_name'].' '.$valid['middle_name'].' '.$valid['last_name']),
                'email' =>$valid['email'],
                'phone_number' =>'255'.''.substr($valid['phone_number'], -9),
                'password'     =>Hash::make($valid['password']),
                'uuid'         =>(string)Str::orderedUuid(),
                'device_token' =>$expo_push_token,
                'customer_id'  =>$customer_obj->id,
                'is_password_changed' =>true,
                'password_change_date' =>Carbon::now()
            ]);
    
            $user->assignRole('Customer');

            return $user;
            });
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return response()->json([
                'success' => false,
                'error_message' => 'Registration failed, please try again',
            ], 500);
        }

        $otp_sent = $otpService->send($user);

        return response()->json([
            'success' =>true,
            'message' =>$otp_sent
                ? 'Registration Done Success Fully. A verification code has been sent to your email'
                : 'Registration Done Success Fully. We could not send the verification code, please request a new one',
            'requires_verification' =>true,
            'otp_sent' =>$otp_sent,
            'email'    =>$user->email,
           ],200
        );

    }

    public function verifyRegistrationOtp(Request $request, OtpService $otpService){
        $validator = Validator::make(
            $request->all(), [
                'email' =>'required|email',
                'otp'   =>'required|digits:'.OtpService::LENGTH,
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error_message' => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if ($user && $user->email_verified_at) {
            return response()->json([
                'success' => false,
                'error_message' => 'Account already verified, please login',
            ], 422);
        }

        if (!$user || !$otpService->verify($user, (string) $request->otp)) {
            return response()->json([
                'success' => false,
                'error_message' => 'Invalid or expired verification code',
            ], 422);
        }

        $user->email_verified_at = Carbon::now();
        if ($request->expo_push_token) {
            $user->device_token = $request->expo_push_token;
        }
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Account verified successfully',
            'data'    => new UserResource($user),
            'token'   => $user->createToken($user->email)->accessToken,
        ], 200);
    }

    public function resendRegistrationOtp(Request $request, OtpService $otpService){
        $validator = Validator::make(
            $request->all(), [
                'email' =>'required|email',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error_message' => $validator->errors(),
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if ($user && $user->email_verified_at) {
            return response()->json([
                'success' => false,
                'error_message' => 'Account already verified, please login',
            ], 422);
        }

        if ($user) {
            $wait = $otpService->cooldownRemaining($user);
            if ($wait > 0) {
                return response()->json([
                    'success' => false,
                    'error_message' => 'Please wait '.$wait.' seconds before requesting a new code',
                    'retry_after' => $wait,
                ], 429);
            }

            $otpService->send($user);
        }

        // Same response whether or not the email exists, to avoid account enumeration.
        return response()->json([
            'success' => true,
            'message' => 'If the account exists, a new verification code has been sent to your email',
        ], 200);
    }

    public function registerUserAddress(Request $request){
        $validator = Validator::make(
            $request->all(), [
                'id_number'      =>'required',
                'region_id'      =>'required',
                'district_id'    =>'required',
                'ward_id'        =>'required',
                'street'         =>'required',
                'resident_since' =>'required',
            ]
        );

        if ($validator->fails() ) {
            return response()->json(
                [
                    'success' => false,
                    'error_message' => $validator->errors(),
                ], 500
            );
        }
        
        $valid = $validator->valid();
        $other_name =$request->other_name;
        $customer_obj =null;
        try {
            DB::transaction(function() use ($valid,$other_name,$customer_obj){
            
            $customer_obj =Customer::where('id',Auth::user()->customer_id)->update([
                'id_number'         =>$valid['id_number'],
                'region_id'         =>$valid['region_id'],
                'district_id'       =>$valid['district_id'],
                'ward_id'           =>$valid['ward_id'],
                'street'            =>$valid['street'],
                'resident_since'    =>$valid['resident_since'],
                'other_name'        =>$other_name ?? null,
                'registration_stage' =>2,
            ]);
           
            });
        } catch (\Exception $e) {
            Log::debug($e->getMessage());
            return $e->getMessage();
        }
        return response()->json([
            'success' =>true,
            'message' =>'Registration Done Success Fully',
            'data'    =>new CustomerResource($customer_obj),
           ],200
        );
    }

    public function registerUserCollege(Request $request){
        $validator = Validator::make(
            $request->all(), [
                'college_id'      =>'required',
                'form_four_index_no'      =>'required',
                'study_year'    =>'required',
                'student_reg_id'        =>'required',
                'heslb_status'         =>'required',
                'course' =>'required',
                'course' =>'required',
            ]
        );

        

        if ($validator->fails() ) {
            return response()->json(
                [
                    'success' => false,
                    'error_message' => $validator->errors(),
                ], 500
            );
        }
        
        $valid_data = $validator->valid();
        $student_obj =null;
        try {
            DB::transaction(function() use ($valid_data,$student_obj){
            
            $student_obj =Student::updateOrCreate([
                'customer_id'  =>Auth::user()->customer_id],
                [
                'college_id'   =>$valid_data['college_id'],
               'form_four_index_no' =>$valid_data['index_no'],
                'study_year'      =>$valid_data['study_year'],
                'student_reg_id'  =>$valid_data['student_reg_id'],
                'heslb_status'    =>$valid_data['heslb_status'],
                'course'          =>$valid_data['course'],
                'uuid'            =>(string)Str::orderedUuid(),
            ]);

            $customer_obj =Customer::where('id',Auth::user()->customer_id)->update([
                'registration_stage' =>3,
            ]);
           
            });
        } catch (\Exception $e) {
            Log::debug($e->getMessage());
            return $e->getMessage();
        }
        return response()->json([
            'success' =>true,
            'message' =>'Registration Done Success Fully',
            'data'    =>new CustomerResource($student_obj->customer),
           ],200
        );
    }

    public function registerUserImage(Request $request){
        $validator = Validator::make(
            $request->all(), [
                'image'      =>'required',
            ]
        );

        if ($validator->fails() ) {
            return response()->json(
                [
                    'success' => false,
                    'error_message' => $validator->errors(),
                ], 500
            );
        }

        $customer_obj =Customer::where('id',Auth::user()->customer_id)->first();
        Log::debug('step 1');
        if ($request->hasfile('image')) {
            Log::debug('step 2');
            $file = $request->file('image');
            $filename =time().$file->getClientOriginalName();
            $path     =Storage::disk('local')->putFileAs('',$file,$filename);

            $imageName = $request->file('image')->store('images', 'public');
        }
        Log::debug($imageName);
        $customer_obj->image =$imageName ?? null;
        $customer_obj->registration_stage =4;
        $customer_obj->save();

        return response()->json([
            'success' =>true,
            'message' =>'Registration Done Success Fully',
            'data'    =>new CustomerResource($customer_obj),
           ],200
        );
        
    }

    public function completeRegistration(CompleteRegRequest $request){
        $valid_data =$request->validated();
        $other_name =$request->other_name;
       
        $customer_obj =null;

        Log::debug($request->all());

       try {
           DB::transaction(function() use ($valid_data,$other_name,&$customer_obj,$request){
           $expo_push_token =$request->expo_push_token;
          // $customer_obj =Customer::StoreCustomer($valid_data,$other_name);

           $customer_obj =Customer::where('id',Auth::user()->customer_id)->first();
               Log::debug('step 1');
           if ($request->hasfile('image')) {
               Log::debug('step 2');
               $file = $request->file('image');
               $filename =time().$file->getClientOriginalName();
               $path     =Storage::disk('local')->putFileAs('',$file,$filename);

               $imageName = $request->file('image')->store('images', 'public');
           }
        //    Log::debug($imageName);
            $id_number =$valid_data['id_number'];
            $year = substr($id_number, 0, 4);
            $month = substr($id_number, 4, 2);
            $day = substr($id_number, 6, 2);
            $code =255;
            $formattedDate = "$year-$month-$day";

           $customer_obj->image =$imageName ?? null;
           $customer_obj->id_number =$valid_data['id_number'];
           $customer_obj->region_id =$valid_data['region_id'];
           $customer_obj->district_id =$valid_data['district_id'];
           $customer_obj->ward_id  =$valid_data['ward_id'];
           $customer_obj->street   =$valid_data['street'];
           $customer_obj->gender_id   =$valid_data['gender_id'] ?? null;
           $customer_obj->dob   =date('Y-m-d',strtotime($formattedDate));
           $customer_obj->registration_stage   =4;
           $customer_obj->save();

           $student =Student::create([
               'customer_id'  =>$customer_obj->id,
               'college_id'   =>$valid_data['college_id'],
              'form_four_index_no' =>$valid_data['index_no'],
               'study_year'      =>$valid_data['study_year'],
               'student_reg_id'  =>$valid_data['student_reg_id'],
               'heslb_status'    =>$valid_data['heslb_status'],
               'course'          =>$valid_data['course'],
               'uuid'            =>(string)Str::orderedUuid(),
           ]);
          
           });
       } catch (\Exception $e) {
           Log::debug($e->getMessage());
           return $e->getMessage();
       }


       return response()->json([
           'success' =>true,
           'message' =>'Registration Done Success Fully',
           'data'    =>new CustomerResource($customer_obj),
          ],200
       );
      
     

   }

   public function completeInternRegistration(Request $request){
    $validator = Validator::make(
        $request->all(), [
            'hospital_id'      =>'required',
            'start_date'      =>'required',
            'end_date'      =>'required',
            'professional'      =>'required',
            'nida_number'         =>'required',
            'letter'      =>'required',
            'gender_id'      =>'nullable',
        ]
    );

    if ($validator->fails() ) {
        return response()->json(
            [
                'success' => false,
                'error_message' => $validator->errors(),
            ], 500
        );
    }

    $valid_data = $validator->valid();
    Log::info(json_encode($valid_data));
    if ($request->hasfile('letter')) {
        Log::debug('step 2');
        $file = $request->file('letter');
        $filename =time().$file->getClientOriginalName();
        $path     =Storage::disk('local')->putFileAs('',$file,$filename);

        $letterName = $request->file('letter')->store('letters', 'public');
    }

    Intern::create([
        'hospital_id' =>$valid_data['hospital_id'],
        'start_date' =>$valid_data['start_date'],
        'end_date' =>$valid_data['end_date'],
        'professional' =>$valid_data['professional'],
        'customer_id'  =>Auth::user()->customer_id,
        'letter'       =>$letterName,
        'uuid'            =>(string)Str::orderedUuid(),
    ]);

    $customer_obj =Customer::where('id',Auth::user()->customer_id)->first();
    $customer_obj->registration_stage =4;
    $customer_obj->id_number =$valid_data['nida_number'];
    $customer_obj->gender_id =$valid_data['gender_id'] ?? null;
    $customer_obj->save();

    return response()->json([
        'success' =>true,
        'message' =>'Registration Done Success Fully',
        'data'    =>new CustomerResource($customer_obj),
       ],200
    );

   }
}
