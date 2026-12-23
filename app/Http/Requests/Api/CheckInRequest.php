<?php

namespace App\Http\Requests\Api;

use App\DTOs\GeoPoint;
use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'device' => ['nullable', 'string', 'max:255'],
            'is_mock' => ['nullable', 'boolean'],
            'work_location_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function toPoint(): GeoPoint
    {
        return GeoPoint::fromArray($this->validated() + ['ip' => $this->ip()]);
    }
}
