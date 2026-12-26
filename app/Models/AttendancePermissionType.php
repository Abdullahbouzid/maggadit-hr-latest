<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendancePermissionType extends Model
{
    use HasFactory;
    use \App\Models\Concerns\HasLocalizedName;

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'category',
        'requires_approval',
        'requires_document',
        'counts_as_work',
        'max_minutes_per_request',
        'max_per_month',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'requires_approval' => 'boolean',
            'requires_document' => 'boolean',
            'counts_as_work' => 'boolean',
            'is_active' => 'boolean',
            'max_minutes_per_request' => 'integer',
            'max_per_month' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(AttendancePermission::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'late_arrival' => __('تأخير صباحي'),
            'early_leave' => __('خروج مبكر'),
            'mid_day' => __('خروج خلال الدوام'),
            'official_duty' => __('مهمة عمل'),
            'remote_work' => __('عمل عن بُعد'),
            'personal' => __('أمر شخصي'),
            'other' => __('أخرى'),
        ];
    }

    public function categoryLabel(): string
    {
        return self::categories()[$this->category] ?? $this->category;
    }
}
