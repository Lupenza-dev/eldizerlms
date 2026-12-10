<?php

namespace App\Models\Management;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MandatePartner extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'name', 'abbreviation', 'status', 'student_max_cash_loan_amount',
        'intern_max_cash_loan_amount', 'logo', 'created_by',
    ];

    protected $casts = [
        'status'                       => 'boolean',
        'student_max_cash_loan_amount' => 'decimal:2',
        'intern_max_cash_loan_amount'  => 'decimal:2',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function booted(): void
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::orderedUuid();
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/' . $this->logo) : null;
    }
}
