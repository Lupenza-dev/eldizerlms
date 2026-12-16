<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Mobile\V1\CustomerController;
use App\Http\Controllers\Api\Mobile\V1\LoanApplicationController;
use App\Http\Controllers\Api\Mobile\V1\AuthController;
use App\Http\Controllers\Api\Mobile\V1\HomeController;
use App\Http\Controllers\Api\Mobile\V2\AppVersionController;
use App\Http\Controllers\Api\Mobile\V2\NmbController;
use App\Http\Controllers\Api\Mobile\V2\ProfessionalController;
use App\Http\Controllers\Api\Mobile\V2\RegistrationController;
use App\Http\Controllers\HomeController as TestController;
use App\Http\Controllers\Payment\PaymentController;
use App\Http\Controllers\Loan\LoanApplicationController as WebLoanApplicationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

Route::post('call-back', [LoanApplicationController::class, 'eMakatocallBack']);
Route::post('confirm-mandate', [WebLoanApplicationController::class, 'confirmMandate']);
Route::post('upload-loans', [TestController::class, 'uploadLoans']);
Route::get('verify-vrp', [NmbController::class, 'verifyVrp']);
Route::get('get-assignments', [HomeController::class, 'getAssignments']);

// V1 Routes
Route::post('V1/user-authentication', [AuthController::class, 'userLogin']);
Route::post('V1/recover-password', [AuthController::class, 'recoverPassword']);
Route::post('V1/reset-password', [AuthController::class, 'resetPassword']);
Route::post('V1/customer-registration', [CustomerController::class, 'store']);
Route::post('V1/loan-calculator', [LoanApplicationController::class, 'loanCalculator']);
Route::get('V1/get-colleges', [HomeController::class, 'getColleges']);
Route::get('V1/get-regions', [HomeController::class, 'getRegions']);
Route::get('V1/get-districts/{region_id}', [HomeController::class, 'getDistricts']);
Route::get('V1/get-wards/{district_id}', [HomeController::class, 'getWards']);
Route::get('V1/get-terms', [HomeController::class, 'getTerms']);
Route::get('V1/delete-user', [HomeController::class, 'deleteUser']);

Route::group(['prefix' => 'V1', 'middleware' => 'auth:api'], function () {
    Route::get('get-devices', [HomeController::class, 'getDevices']);
    Route::post('student-registration', [CustomerController::class, 'storeStudent']);
    Route::post('loan-application', [LoanApplicationController::class, 'loanApplication']);
    Route::post('loan-calculator', [LoanApplicationController::class, 'loanCalculator']);
    Route::get('loan-products', [LoanApplicationController::class, 'loanProducts']);
    Route::post('get-loans', [HomeController::class, 'getLoans']);
    Route::post('get-payments', [HomeController::class, 'getPayments']);
    Route::get('get-agents', [HomeController::class, 'getAgents']);
    Route::post('change-password', [AuthController::class, 'changePassword']);
});

// V2 Routes
Route::group(['prefix' => 'V2'], function () {
    // Public routes
    Route::get('app-version', [AppVersionController::class, 'check'])->middleware('throttle:60,1');
    Route::post('user-authentication', [AuthController::class, 'userLogin']);
    Route::post('user-registration', [RegistrationController::class, 'registerUser']);
    Route::post('verify-registration-otp', [RegistrationController::class, 'verifyRegistrationOtp'])->middleware('throttle:10,1');
    Route::post('resend-registration-otp', [RegistrationController::class, 'resendRegistrationOtp'])->middleware('throttle:5,1');
    Route::post('user-registration-address', [RegistrationController::class, 'registerUserAddress']);
    Route::post('user-registration-college', [RegistrationController::class, 'registerUserCollege']);
    Route::post('user-registration-image', [RegistrationController::class, 'registerUserImage']);
    Route::post('subscribe', [NmbController::class, 'subscribe']);
    Route::get('get-colleges', [HomeController::class, 'getColleges']);
    Route::get('get-regions', [HomeController::class, 'getRegions']);
    Route::get('get-groups-ads', [HomeController::class, 'getGroups']);
    Route::get('get-hospitals', [HomeController::class, 'getHospitals']);
    Route::get('get-adverts', [HomeController::class, 'getAdverts']);
    Route::get('get-districts/{region_id}', [HomeController::class, 'getDistricts']);
    Route::get('get-wards/{district_id}', [HomeController::class, 'getWards']);
    Route::post('recover-password', [AuthController::class, 'recoverPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('customer-registration', [CustomerController::class, 'store']);
    Route::get('get-terms', [HomeController::class, 'getTerms']);
    Route::get('delete-user', [HomeController::class, 'deleteUser']);

    // Protected routes
    Route::group(['middleware' => 'auth:api'], function () {
        Route::get('dashboard', [HomeController::class, 'dashboard']);
        Route::get('get-devices', [HomeController::class, 'getDevices']);
        Route::get('professionals', [ProfessionalController::class, 'index']);
        Route::post('student-registration', [CustomerController::class, 'storeStudent']);
        Route::post('loan-application', [LoanApplicationController::class, 'loanApplication']);
        Route::post('loan-calculator', [LoanApplicationController::class, 'loanCalculator']);
        Route::get('loan-products', [LoanApplicationController::class, 'loanProducts']);
        Route::post('get-loans', [HomeController::class, 'getLoans']);
        Route::post('get-payments', [HomeController::class, 'getPayments']);
        Route::get('get-agents', [HomeController::class, 'getAgents']);
        Route::post('change-password', [AuthController::class, 'changePassword']);
        Route::post('complete-registration', [RegistrationController::class, 'completeRegistration']);
        Route::post('submit-assignment', [HomeController::class, 'submitAssignment']);
        Route::get('get-assignments', [HomeController::class, 'getAssignments']);
        Route::post('complete-intern-registration', [RegistrationController::class, 'completeInternRegistration']);
        Route::get('get-eco-water-campuses', [HomeController::class, 'getEcoWaterCampuses']);
        Route::post('verify-mandate-otp', [PaymentController::class, 'verifyMandateOtp']);
        Route::post('resend-mandate-otp', [PaymentController::class, 'resendMandateOtp']);
        Route::get('get-mandate-partners',[HomeController::class, 'getMandatePartners']);
    });
});