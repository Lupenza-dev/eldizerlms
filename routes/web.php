<?php

use App\Http\Controllers\AdvertController;
use App\Http\Controllers\AssignmentQuestionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\Management\UserController;
use App\Http\Controllers\Management\RoleController;
use App\Http\Controllers\Management\UniversityController;
use App\Http\Controllers\Management\EcoCampusController;
use App\Http\Controllers\Management\AgentController;
use App\Http\Controllers\Management\CustomerController;
use App\Http\Controllers\Loan\LoanApplicationController;
use App\Http\Controllers\Loan\LoanContractController;
use App\Http\Controllers\Loan\LoanProductController;
use App\Http\Controllers\Management\AppController;
use App\Http\Controllers\Management\AssignmentController;
use App\Http\Controllers\Management\BenefeciariesController;
use App\Http\Controllers\Management\DeviceController;
use App\Http\Controllers\Management\MandatePartnerController;
use App\Http\Controllers\Management\HospitalController;
use App\Http\Controllers\Management\MenuController;
use App\Http\Controllers\Management\ProfessionalController;
use App\Http\Controllers\Payment\PaymentController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Route::get('/', function () {
//     return view('welcome');
// });

// Auth::routes();

Route::get('/', [HomeController::class, 'index'])->name('/');
Route::get('due-days', [HomeController::class, 'dueDays'])->name('due.days');
Route::get('test-api', [HomeController::class, 'testApi'])->name('test.api');
Route::post('user/authentication', [LoginController::class, 'authentication'])->name('authentication');
Route::get('fixPlan',[HomeController::class,'fixEndDate']);
Route::get('fixInitial',[HomeController::class,'contractsWithSingleInstallment']);

Route::group(['middleware' => 'auth'], function () {
    Route::get('logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('dashboard', [DashboardController::class, 'index'])->middleware('permission:view dashboard')->name('dashboard');
    Route::get('admin/dashboard', [DashboardController::class, 'adminDashboardForm'])->middleware(['permission:view dashboard', 'role:Admin|Super Admin|Internal User|Consultant'])->name('admin.dashboard');
    Route::post('dashboard/data', [DashboardController::class, 'dashboardData'])->name('dashboard.data');
    Route::get('change/password', [LoginController::class, 'changePassword'])->name('change.password');
    Route::post('password/change', [LoginController::class, 'passwordChange'])->name('password.change');
    Route::get('bar/chart', [DashboardController::class, 'barChart'])->name('admin.bar.chart');
    Route::post('bar/charts', [DashboardController::class, 'barCharts'])->name('admin.bar.charts');
    Route::get('loan/management', [LoanApplicationController::class, 'loanManagement'])->middleware('permission:view loans')->name('loan.management');
    Route::get('loan/applications', [LoanApplicationController::class, 'index'])->middleware('permission:view loans')->name('loan.applications');

    //// DIRECT LOAN APPLICATION ROUTES
    Route::post('loan/applications/store-web',     [LoanApplicationController::class, 'storeWebLoan'])->name('loan.applications.store.web');
    Route::post('loan/applications/calculate-web', [LoanApplicationController::class, 'webLoanCalculator'])->name('loan.applications.calculate.web');
    Route::get('customers/search',                 [CustomerController::class, 'searchCustomers'])->name('customers.search');
    ////END OF DIRECT LOAN APPLICATION  ROUTES
    Route::get('loan/applications/waiting/mandate', [LoanApplicationController::class, 'waitingMandateConfirmation'])->name('loan.applications.waiting.mandate');
    Route::post('loan/application/confirm/mandate', [LoanApplicationController::class, 'confirmMandate'])->name('confirm.mandate.loan.application');
    Route::get('loan/application/profile/{uuid}', [LoanApplicationController::class, 'profile'])->name('loan.profile');
    Route::post('reject/loan/application', [LoanApplicationController::class, 'rejectApplication'])->name('reject.loan.application');
    Route::post('approve/loan/application', [LoanApplicationController::class, 'approveApplication'])->name('approve.loan.application');
    Route::post('agent/approve/loan/application', [LoanApplicationController::class, 'agentApproveApplication'])->name('agent.approve.loan.application');
    Route::get('loan/contracts', [LoanContractController::class, 'index'])->name('loan.contracts');
    Route::get('loan/contract/profile/{uuid}', [LoanContractController::class, 'profile'])->name('loan.contract.profile');
    Route::get('payments/disbursed', [PaymentController::class, 'disbursments'])->name('payment.disbursed');
    Route::post('loan/repayment', [PaymentController::class, 'loanRepayment'])->name('loan.repayment');
    Route::post('loan/repayment/request', [PaymentController::class, 'loanRepaymentRequest'])->middleware('permission:add loan repayment')->name('loan.repayment.request');
    Route::get('payment/all', [PaymentController::class, 'allPayments'])->middleware('permission:view payments')->name('payment.all');
    Route::get('payment/requests', [PaymentController::class, 'paymentRequests'])->middleware('permission:view payment requests')->name('payment.requests');
    Route::post('payment/request/approve', [PaymentController::class, 'approvePaymentRequest'])->middleware('permission:approve payment requests')->name('payment.request.approve');
    Route::post('payment/request/reject', [PaymentController::class, 'rejectPaymentRequest'])->middleware('permission:reject payment requests')->name('payment.request.reject');
    Route::get('payments', [PaymentController::class, 'payments'])->name('payments');
    Route::get('nmb/subscribers', [PaymentController::class, 'nmbSubscribers'])->name('nmb.subscribers');
    Route::post('nmb/create/transaction', [PaymentController::class, 'nmbCreateTransaction'])->name('create.transaction');
    Route::post('college/update', [UniversityController::class, 'collegeUpdate'])->middleware('permission:manage universities')->name('update.college');
    Route::post('hospital/update', [HospitalController::class, 'hospitalUpdate'])->middleware('permission:manage hospitals')->name('update.hospital');
    Route::get('hospital/districts/{region_id}', [HospitalController::class, 'getDistrictsByRegion'])->middleware('permission:manage hospitals')->name('hospital.districts');
    Route::post('agent/update', [AgentController::class, 'agentUpdate'])->middleware('permission:manage agents')->name('update.agent');
    Route::get('user/edit/{uuid}', [UserController::class, 'edit'])->middleware('permission:manage users')->name('user.edit');
    Route::post('user/update', [UserController::class, 'userUpdate'])->middleware('permission:manage users')->name('update.user');
    Route::post('user/update/roles', [UserController::class, 'userUpdateRoles'])->middleware('permission:manage users')->name('update.user.roles');
    Route::post('college/status', [UniversityController::class, 'collegeStatus'])->middleware('permission:manage universities')->name('college.status');
    Route::post('hospital/status', [HospitalController::class, 'hospitalStatus'])->middleware('permission:manage hospitals')->name('hospital.status');
    Route::post('user/status', [UserController::class, 'userStatus'])->middleware('permission:manage users')->name('user.status');
    Route::post('delete/user', [UserController::class, 'destroy'])->middleware('permission:manage users')->name('user.delete');
    Route::post('college/delete', [UniversityController::class, 'destroy'])->name('college.delete');
    Route::post('hospital/delete', [HospitalController::class, 'destroy'])->name('hospital.delete');
    Route::post('update/customer', [CustomerController::class, 'update'])->middleware('permission:view customers')->name('update.customer');
    Route::post('delete/device', [DeviceController::class, 'destroyDevice'])->middleware('permission:manage devices')->name('device.delete');
    Route::get('beneficaries/data', [BenefeciariesController::class, 'getBeneficariesData'])->middleware('permission:manage beneficiaries')->name('beneficaries.data');
    Route::get('customers/data', [CustomerController::class, 'getCustomersData'])->middleware('permission:view customers')->name('customers.data');
    #### Report
    Route::get('generate/contract/report', [LoanContractController::class, 'generateExcelReport'])->name('generate.loan.contracts');
    Route::get('generate/customer/report', [CustomerController::class, 'generateExcelReport'])->name('genderate.customer.report');
    Route::get('generate/loan/application/report', [LoanApplicationController::class, 'generateExcelReport'])->name('genderate.loan.application.report');

    #### App Management
    Route::get('app/management', [AppController::class, 'index'])->middleware('permission:manage mobile app')->name('app.management');
    Route::get('questions/list/{assignment}', [AssignmentQuestionController::class, 'questionList'])->name('questions.list');
    Route::get('participant/list/{assignment}', [AssignmentQuestionController::class, 'participantList'])->name('participant.list');
    Route::get('questions/create/{assignment}', [AssignmentQuestionController::class, 'create'])->name('question.create');

    ######settings route managment
    Route::get('settings', function () {
        return view('settings.index');
    })
        ->middleware('permission:manage devices|manage universities|manage hospitals|manage beneficiaries|manage loan products|manage menus|manage mandate partners')
        ->name('settings.index');

    ######menu management routes
    Route::middleware('permission:manage menus')
        ->prefix('settings/menus')
        ->name('menus.')
        ->group(function () {
            Route::get('/',               [MenuController::class, 'index'])->name('index');
            Route::post('/',              [MenuController::class, 'store'])->name('store');
            Route::put('/{menu}',         [MenuController::class, 'update'])->name('update');
            Route::post('/{menu}/status', [MenuController::class, 'toggleStatus'])->name('status');
            Route::post('/{menu}/move',   [MenuController::class, 'move'])->name('move');
            Route::delete('/{menu}',      [MenuController::class, 'destroy'])->name('destroy');
        });

    ######role menu assignment
    Route::get('roles/{role}/menus', [RoleController::class, 'menus'])->middleware('permission:manage roles')->name('roles.menus');
    Route::put('roles/{role}/menus', [RoleController::class, 'syncMenus'])->middleware('permission:manage roles')->name('roles.menus.sync');

    ######loan product routes
    Route::middleware('permission:manage loan products')
        ->prefix('settings/loan-products')
        ->name('loan-products.')
        ->group(function () {
            Route::get('/',                     [LoanProductController::class, 'index'])->name('index');
            Route::post('/',                    [LoanProductController::class, 'store'])->name('store');
            Route::put('/{loanProduct}',        [LoanProductController::class, 'update'])->name('update');
            Route::post('/{loanProduct}/status', [LoanProductController::class, 'toggleStatus'])->name('status');
            Route::delete('/{loanProduct}',     [LoanProductController::class, 'destroy'])->name('destroy');
        });

    ######mandate partner routes
    Route::middleware('permission:manage mandate partners')
        ->prefix('settings/mandate-partners')
        ->name('mandate-partners.')
        ->group(function () {
            Route::get('/',                         [MandatePartnerController::class, 'index'])->name('index');
            Route::post('/',                        [MandatePartnerController::class, 'store'])->middleware('permission:create mandate partners')->name('store');
            Route::put('/{mandatePartner}',         [MandatePartnerController::class, 'update'])->middleware('permission:edit mandate partners')->name('update');
            Route::post('/{mandatePartner}/status', [MandatePartnerController::class, 'toggleStatus'])->middleware('permission:change mandate partners status')->name('status');
            Route::delete('/{mandatePartner}',      [MandatePartnerController::class, 'destroy'])->middleware('permission:delete mandate partners')->name('destroy');
        });


    ######professional routes
    Route::middleware('permission:manage devices|manage universities|manage hospitals|manage beneficiaries')
        ->prefix('settings/professionals')
        ->name('professionals.')
        ->group(function () {
            Route::get('/',                 [ProfessionalController::class, 'index'])->name('index');
            Route::post('/',                [ProfessionalController::class, 'store'])->name('store');
            Route::put('/{professional}',   [ProfessionalController::class, 'update'])->name('update');
            Route::delete('/{professional}', [ProfessionalController::class, 'destroy'])->name('destroy');
        });

    #### payment management
    Route::get('payment/management', [PaymentController::class, 'paymentManagement'])->middleware('permission:view payments')->name('payment.management');
    Route::get('payment/mandates', [PaymentController::class, 'paymentMandates'])->name('payment.mandates');
    Route::get('sync/mandates', [PaymentController::class, 'syncMandates'])->name('sync.mandate');
    Route::get('view/payment/mandate/{reference}', [PaymentController::class, 'viewPaymentMandate'])->name('view.payment.mandate');
    Route::post('cancel/mandate', [PaymentController::class, 'cancelMandate'])->name('cancel.mandate');
    Route::get('sync/mandate/payment/collection/{reference}', [PaymentController::class, 'syncMandatePaymentCollection'])->name('sync.mandate.payment.collection');
    Route::get('customer/loans/mandates', [PaymentController::class, 'customerLoansMandates'])->name('customer.loans.mandates');
    Route::post('mandate/resend/otp', [PaymentController::class, 'resendMandateOtp'])->name('mandate.resend.otp');
    Route::post('mandate/verify/otp', [PaymentController::class, 'verifyMandateOtp'])->name('mandate.verify.otp');
    Route::resource('roles', RoleController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middleware('permission:manage roles');
    Route::resource('users', UserController::class)->middleware('permission:manage users');
    Route::resource('colleges', UniversityController::class)->middleware('permission:manage universities');
    Route::get('campuses', [EcoCampusController::class, 'index'])->middleware('permission:manage universities')->name('campuses.index');
    Route::post('campuses/sync', [EcoCampusController::class, 'sync'])->middleware('permission:manage universities')->name('campuses.sync');
    Route::resource('hospitals', HospitalController::class)->middleware('permission:manage hospitals');
    Route::resource('agents', AgentController::class)->middleware('permission:manage agents');
    Route::resource('customers', CustomerController::class)->middleware('permission:view customers');
    Route::post('customers/get-districts', [CustomerController::class, 'getDistricts'])->name('customers.districts');
    Route::post('customers/get-wards', [CustomerController::class, 'getWards'])->name('customers.wards');
    Route::resource('devices', DeviceController::class)->middleware('permission:manage devices');
    Route::resource('beneficaries', BenefeciariesController::class)->middleware('permission:manage beneficiaries');
    Route::resources([
        'assignments'    => AssignmentController::class,
        'questions'      => AssignmentQuestionController::class,
        'groups'         => GroupController::class,
        'adverts'        => AdvertController::class,
    ]);
});
