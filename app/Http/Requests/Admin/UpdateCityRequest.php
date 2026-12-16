<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    protected function prepareForValidation()
    {
        if (is_string($this->coordinates)) {
            $this->merge([
                'coordinates' => json_decode($this->coordinates, true) ?: [],
            ]);
        }
    }

    public function rules()
    {
        return [
            'coordinates' => 'nullable|array',
            'coordinates.*.lat' => 'required_with:coordinates|numeric|between:-90,90',
            'coordinates.*.lng' => 'required_with:coordinates|numeric|between:-180,180',
        ];
    }
}
