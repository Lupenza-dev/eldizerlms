<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdvertResource;
use Illuminate\Http\Request;
use App\Models\Entities\Region;
use App\Models\Entities\District;
use App\Models\Entities\Ward;
use App\Models\Management\College;
use App\Models\Management\Student;
use App\Http\Resources\AgentResource;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\DeviceCategoryResource;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\GroupResource;
use App\Http\Resources\HospitalResource;
use App\Models\Loan\LoanApplication;
use App\Http\Resources\LoanApplicationResource;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\TermResource;
use App\Models\Loan\LoanContract;
use App\Models\Management\Advert;
use App\Models\Management\Assignment;
use App\Models\Management\AssignmentParticipant;
use App\Models\Management\AssignmentQuestion;
use App\Models\Management\Device;
use App\Models\Management\DeviceCategory;
use App\Models\Management\EcoWaterCampus;
use App\Models\Management\Group;
use App\Models\Management\Hospital;
use App\Models\Management\MandatePartner;
use App\Models\Management\Term;
use App\Models\Payment\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    public function getRegions()
    {
        $regions = Region::orderBy('name', 'ASC')->get(['id', 'name']);
        return response()->json([
            'success' => true,
            'data'    => $regions
        ]);
    }

    public function getDistricts($region_id)
    {
        $districts = District::where('region_id', $region_id)->orderBy('name', 'ASC')->get(['id', 'name']);
        return response()->json([
            'success' => true,
            'data'    => $districts,
        ]);
    }

    public function getWards($district_id)
    {
        $wards = Ward::where('district_id', $district_id)->orderBy('name', 'ASC')->get(['id', 'name']);
        return response()->json([
            'success' => true,
            'data'    => $wards,
        ]);
    }

    public function getColleges()
    {
        $colleges = College::orderBy('name', 'ASC')->get(['id', 'name', 'logo']);
        return response()->json([
            'success' => true,
            'data'    => $colleges
        ]);
    }

    public function getAgents()
    {
        $student = Student::where('customer_id', Auth::user()->customer_id)->first();

        return response()->json([
            'success' => true,
            'data'    => AgentResource::collection($student->agents ?? []),
        ]);
    }

    public function getLoans()
    {
        $loans = LoanApplication::where('customer_id', Auth::user()->customer_id ?? 3)->where('level', '!=', 'Canceled')->latest()->get();
        return response()->json([
            'success' => true,
            'data'    => LoanApplicationResource::collection($loans),
        ]);
    }

    public function getPayments()
    {
        $payments = Payment::where('customer_id', Auth::user()->customer_id ?? 3)->latest()->get();
        return response()->json([
            'success' => true,
            'data'    => PaymentResource::collection($payments),
        ]);
    }

    public function getTerms()
    {
        $terms = Term::latest()->get();
        return response()->json([
            'success' => true,
            'data'    => TermResource::collection($terms),
        ]);
    }

    public function deleteUser()
    {
        return response()->json([
            'success' => false,
            'message' => "User Not Found"
        ]);
    }

    public function getDevices(Request $request)
    {
        $category = $request->category;
        $devices = Device::with('device_category')->where('device_category_id', $category)->get();
        $categories = DeviceCategory::get();
        return response()->json([
            'success' => true,
            'data'    => DeviceResource::collection($devices),
            'categories' => DeviceCategoryResource::collection($categories)
        ]);
    }

    public function getAssignments()
    {
        Log::debug(Auth::user());
        return response()->json([
            'success' => true,
            'data'    => AssignmentResource::collection(Assignment::latest()->get()),
        ]);
    }

    public function getGroups()
    {
        return response()->json([
            'success' => true,
            'groups'    => GroupResource::collection(Group::latest()->get()),
            'ads'       => AdvertResource::collection(Advert::latest()->get()),
        ]);
    }

    public function getAdverts()
    {
        return response()->json([
            'success' => true,
            'data'    => AdvertResource::collection(Advert::latest()->get()),
        ]);
    }

    public function submitAssignment(Request $request)
    {
        Log::debug($request->all());
        $requests = $request->answers;
        $collected_answers = [];
        foreach ($requests as $answer) {
            $true_answer = AssignmentQuestion::where(['id' => $answer['question_id'], 'correct_answer' => $answer['answer']])->count();
            if ($true_answer) {
                $collected_answers[] = $true_answer;
            }
        }

        //count question
        $total_question = AssignmentQuestion::where('assignment_id', $request->assignment_id)->count();

        // save result 
        $assignment = AssignmentParticipant::create([
            'assignment_id' => $request->assignment_id,
            'user_id'       => Auth::user()->id,
            'score_gained'  => count($collected_answers),
            'total_questions' => $total_question,
            'answers'         => json_encode($requests),
        ]);
        return response()->json([
            'success' => true,
            'message' => 'submitted succesfuly'
        ], 200);
    }

    public function getHospitals()
    {
        return response()->json([
            'success' => true,
            'data'    => HospitalResource::collection(Hospital::latest()->get()),
        ], 200);
    }

    public function getEcoWaterCampuses()
    {
        $data = EcoWaterCampus::latest()->get(['id', 'campus_name']);
        return response()->json([
            'success' => true,
            'data'    => $data,
        ], 200);
    }

    public function dashboard()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'pending_applications' => LoanApplication::where('customer_id', Auth::user()->customer_id)->where('level', 'Application')->count(),
                'approved_applications' => LoanContract::where('customer_id', Auth::user()->customer_id)->count(),
                'outstanding_loans' => LoanContract::where('customer_id', Auth::user()->customer_id)->sum('outstanding_amount'),
                'total_paid_amount' => LoanContract::where('customer_id', Auth::user()->customer_id)->sum('current_balance'),
            ],
        ]);
    }

    public function getMandatePartners()
    {
        $data = MandatePartner::latest()
            ->where('status', true)
            ->get()
            ->map(function ($partner) {
                return [
                    'id'                           => $partner->id,
                    'name'                         => $partner->name,
                    'abbreviation'                 => $partner->abbreviation,
                    'logo_url'                     => $partner->logo_url,
                    'student_max_cash_loan_amount' => $partner->student_max_cash_loan_amount,
                    'intern_max_cash_loan_amount'  => $partner->intern_max_cash_loan_amount,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $data,
        ], 200);
    }
}
