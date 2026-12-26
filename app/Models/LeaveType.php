<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveType extends Model
{
    use HasFactory;
    use \App\Models\Concerns\HasLocalizedName;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'annual_days',
        'requires_approval',
        'deducts_balance',
        'carry_over',
        'max_carry_over_days',
        'counts_holidays',
        'counts_weekends',
        'is_paid',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'annual_days' => 'decimal:2',
            'max_carry_over_days' => 'decimal:2',
            'requires_approval' => 'boolean',
            'deducts_balance' => 'boolean',
            'carry_over' => 'boolean',
            'counts_holidays' => 'boolean',
            'counts_weekends' => 'boolean',
            'is_paid' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function balances(): HasMany
    {
        return $this->hasMany(EmployeeLeaveBalance::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
