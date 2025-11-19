<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class CalculateRisksRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // No authentication required per spec
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Profile fields
            'profile' => 'required|array',
            'profile.age' => 'required|integer|min:18|max:120',
            'profile.sex' => 'required|in:male,female',
            'profile.height_cm' => 'nullable|numeric|min:50|max:300',
            'profile.weight_kg' => 'nullable|numeric|min:20|max:500',
            'profile.waist_cm' => 'nullable|numeric|min:30|max:300',
            'profile.smoking' => 'required|boolean',
            'profile.family_diabetes' => 'nullable|boolean',
            'profile.gestational_diabetes' => 'nullable|boolean',
            'profile.activity_days_per_week' => 'nullable|integer|min:0|max:7',
            'profile.hypertension' => 'nullable|boolean',
            'profile.diabetes' => 'nullable|boolean',

            // Biomarkers fields
            'biomarkers' => 'nullable|array',
            'biomarkers.a1c_pct' => 'nullable|numeric|min:3.0|max:20.0',
            'biomarkers.total_chol_mg_dl' => 'nullable|numeric|min:50|max:500',
            'biomarkers.hdl_mg_dl' => 'nullable|numeric|min:10|max:150',
            'biomarkers.systolic_bp' => 'nullable|integer|min:50|max:260',
            'biomarkers.fasting_glucose_mg_dl' => 'nullable|numeric|min:30|max:600',
            'biomarkers.cac_score' => 'nullable|numeric|min:0',
            'biomarkers.vo2_ml_kg_min' => 'nullable|numeric|min:5|max:100',
            'biomarkers.mets' => 'nullable|numeric|min:1|max:30',
            'biomarkers.sit_rise_score' => 'nullable|integer|min:0|max:10',
            'biomarkers.recovery_hr_bpm' => 'nullable|integer|min:30|max:250',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'profile.required' => 'Profile data is required.',
            'profile.age.required' => 'Age is required.',
            'profile.age.min' => 'Age must be at least 18.',
            'profile.age.max' => 'Age must not exceed 120.',
            'profile.sex.required' => 'Sex is required.',
            'profile.sex.in' => 'Sex must be either "male" or "female".',
            'profile.smoking.required' => 'Smoking status is required.',
            'biomarkers.a1c_pct.min' => 'A1C must be at least 3.0%.',
            'biomarkers.a1c_pct.max' => 'A1C must not exceed 20.0%.',
            'biomarkers.hdl_mg_dl.min' => 'HDL must be at least 10 mg/dL.',
            'biomarkers.hdl_mg_dl.max' => 'HDL must not exceed 150 mg/dL.',
            'biomarkers.systolic_bp.min' => 'Systolic BP must be at least 50 mmHg.',
            'biomarkers.systolic_bp.max' => 'Systolic BP must not exceed 260 mmHg.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'error' => 'Validation failed',
                'message' => 'The provided data is invalid.',
                'errors' => $validator->errors(),
            ], 400)
        );
    }

    /**
     * Get validated profile data with defaults
     */
    public function getProfile(): array
    {
        $profile = $this->validated()['profile'];
        
        return [
            'age' => $profile['age'],
            'sex' => $profile['sex'],
            'height_cm' => $profile['height_cm'] ?? null,
            'weight_kg' => $profile['weight_kg'] ?? null,
            'waist_cm' => $profile['waist_cm'] ?? null,
            'smoking' => $profile['smoking'],
            'family_diabetes' => $profile['family_diabetes'] ?? false,
            'gestational_diabetes' => $profile['gestational_diabetes'] ?? false,
            'activity_days_per_week' => $profile['activity_days_per_week'] ?? 0,
            'hypertension' => $profile['hypertension'] ?? false,
            'diabetes' => $profile['diabetes'] ?? false,
        ];
    }

    /**
     * Get validated biomarkers data
     */
    public function getBiomarkers(): array
    {
        return $this->validated()['biomarkers'] ?? [];
    }
}

