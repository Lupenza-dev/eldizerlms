<?php

namespace App\Models\Loan;

use App\Models\Management\College;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Management\Customer;
use App\Models\Management\CustomerBankDetail;
use App\Models\Management\CustomerMandate;
use Illuminate\Database\Eloquent\SoftDeletes;
use  App\Models\Management\Device;

class LoanApplication extends Model
{
    use HasFactory,SoftDeletes;

    protected $fillable=['customer_id','college_id','amount','loan_amount','plan','installment_amount','interest_rate','interest_amount','fees_amount',
    'level','loan_code','uuid','start_date','loan_type','device_id','initial_deposit','other_fees','customer_bank_detail_id','is_mandate_sent',
    'mandate_date','mandate_sent_date','mandate_created_by','helb_screenshot'];

    public function customer(){
        return $this->belongsTo(Customer::class);
    }

    public function loan_contract(){
        return $this->hasOne(LoanContract::class,'loan_application_id','id');
    }

    public function loan_approval(){
        return $this->hasOne(LoanApproval::class);
    }

    public function customer_mandate(){
      return $this->hasOne(CustomerMandate::class,'loan_application_id','id');
    }

    public function college(){
        return $this->hasOne(College::class,'id','college_id');
    }

    public function guarantors(){
      return $this->hasMany(Guarantor::class);
    }

    public function customer_bank_detail(){
      return $this->hasOne(CustomerBankDetail::class,'id','customer_bank_detail_id');
    }

    public function scopeWithFilters($query,$request){
        
        $start_date        =$request['application_start_date'] ?? null;
        $end_date          =$request['application_end_date'] ?? null;
        $college_id        =$request['college_id'] ?? null;
        $contract_status   =$request['status'] ?? null;
        $loan_type         =$request['loan_type'] ?? null;
    
        return $query->when($start_date,function($query) use ($start_date,$end_date){
            if ($start_date != null || $end_date != null) {
                if ($start_date != null && $end_date != null)
                    $query->whereBetween('created_at', [$start_date, $end_date]);
    
                else if ($start_date != null)
                    $query->where('created_at', '>=', $start_date);
    
                else if ($end_date != null)
                    $query->where('created_at', '<=', $end_date);
            }
            })
            ->when($contract_status,function($query) use ($contract_status){
                $query->where('level',$contract_status);
            })
            ->when($college_id,function($query) use ($college_id){
                $query->where('college_id',$college_id);
            })
            ->when($loan_type,function($query) use ($loan_type){
                $query->where('loan_type',$loan_type);
            });
           
           
     }

     public function getlevelFormattedAttribute(){
        switch ($this->level) {
          case 'Application':
            $label ="<span class='badge bg-info text-white'>".$this->level."</span>";
            break;
          case 'Rejected by Agent':
            $label ="<span class='badge bg-danger text-white'>".$this->level."</span>";
            break;
          case 'Rejected by Admin':
            $label ="<span class='badge bg-danger text-white'>".$this->level."</span>";
            break;
          case 'Approved By Agent':
            $label ="<span class='badge bg-success text-white'>".$this->level."</span>";
            break;
          case 'Granted':
            $label ="<span class='badge bg-success text-white'>".$this->level."</span>";
            break;
          case 'CLOSED':
            $label ="<span class='badge bg-info text-white'>".$this->level."</span>";
            break;
          default:
          $label ="<span class='badge bg-info text-white'>".$this->level."</span>";
            break;
        }
    
        return $label;
      }

      public function getLoanTypeFormatAttribute(){
        if ($this->loan_type == 1) {
          return "<span class='badge bg-success text-white'>Cash</span>";
        }else if ($this->loan_type == 2){
          return "<span class='badge bg-success text-white'>Pay Later</span>";
        }else if ($this->loan_type == 3){
          return "<span class='badge bg-success text-white'>Eco Water</span>";
        } 
         else {
          return "<span class='badge bg-success text-white'>Cash</span>";

        }
        
      }

      public function get_device(){
        return $this->hasOne(Device::class,'id','device_id');
      }

      public function getFeeChargesAttribute(){
        if($this->other_fees ?? null){
          $fees =json_decode($this->other_fees ?? '',true);
          return ($fees['fees_and_charges'] * 100).'%';
        }
        return 10;
       
      }

      public function getLateChargesAttribute(){
        if($this->other_fees ?? null){
          $fees =json_decode($this->other_fees ?? "",true);
        return ($fees['late_payment'] * 100).'%';
        }
        
      }

      public function ecoWaterApplicant(){
        return $this->hasOne(EcoWaterApplicants::class,'loan_application_id','id');
      }
}
