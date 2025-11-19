<?php

namespace Tests\Feature;

use Tests\TestCase;

class CalculateRisksApiTest extends TestCase
{
    /** @test */
    public function it_calculates_risks_successfully_with_valid_input()
    {
        $payload = [
            'profile' => [
                'age' => 65,
                'sex' => 'male',
                'smoking' => true,
                'hypertension' => true,
            ],
            'biomarkers' => [
                'systolic_bp' => 145,
                'hdl_mg_dl' => 35,
                'total_chol_mg_dl' => 210,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'cvd' => ['points', 'ten_year_percent', 'level', 'color', 'key_drivers'],
                'diabetes' => ['points', 'level', 'next_steps'],
                'physical' => ['points', 'mortality_risk_level', 'fitness_grade'],
                'combined_index',
                'meta' => ['calculation_ms', 'warnings'],
            ]);

        $data = $response->json();
        $this->assertIsInt($data['cvd']['points']);
        $this->assertIsNumeric($data['cvd']['ten_year_percent']); // Can be int or float in JSON
        $this->assertIsArray($data['cvd']['key_drivers']);
        $this->assertIsString($data['combined_index']);
    }

    /** @test */
    public function it_returns_400_for_invalid_age()
    {
        $payload = [
            'profile' => [
                'age' => 10, // Invalid: below 18
                'sex' => 'male',
                'smoking' => false,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(400)
            ->assertJsonStructure(['error', 'message', 'errors']);
    }

    /** @test */
    public function it_returns_400_for_invalid_sex()
    {
        $payload = [
            'profile' => [
                'age' => 50,
                'sex' => 'other', // Invalid: must be male or female
                'smoking' => false,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(400)
            ->assertJsonStructure(['error', 'message', 'errors']);
    }

    /** @test */
    public function it_returns_400_for_missing_required_fields()
    {
        $payload = [
            'profile' => [
                'age' => 50,
                // Missing 'sex' and 'smoking'
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(400);
    }

    /** @test */
    public function it_returns_400_for_out_of_range_biomarkers()
    {
        $payload = [
            'profile' => [
                'age' => 50,
                'sex' => 'male',
                'smoking' => false,
            ],
            'biomarkers' => [
                'a1c_pct' => 25.0, // Invalid: exceeds max of 20.0
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(400);
    }

    /** @test */
    public function it_handles_optional_biomarkers_correctly()
    {
        $payload = [
            'profile' => [
                'age' => 50,
                'sex' => 'female',
                'smoking' => false,
            ],
            // No biomarkers provided
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertArrayHasKey('cvd', $data);
        $this->assertArrayHasKey('diabetes', $data);
        $this->assertArrayHasKey('physical', $data);
    }

    /** @test */
    public function it_calculates_bmi_from_height_and_weight()
    {
        $payload = [
            'profile' => [
                'age' => 40,
                'sex' => 'male',
                'height_cm' => 180,
                'weight_kg' => 81,
                'smoking' => false,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(200);
        $data = $response->json();
        
        // BMI = 25.0 should contribute to diabetes points
        $this->assertGreaterThan(0, $data['diabetes']['points']);
    }

    /** @test */
    public function it_includes_warnings_in_meta()
    {
        $payload = [
            'profile' => [
                'age' => 50,
                'sex' => 'male',
                'smoking' => false,
            ],
            'biomarkers' => [
                'a1c_pct' => 5.8,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(200);
        $data = $response->json();
        
        $this->assertContains('A1C used for diabetes scoring', $data['meta']['warnings']);
        $this->assertContains('CAC optional - not provided', $data['meta']['warnings']);
    }

    /** @test */
    public function it_completes_calculation_within_performance_threshold()
    {
        $payload = [
            'profile' => [
                'age' => 55,
                'sex' => 'male',
                'smoking' => true,
                'hypertension' => true,
            ],
            'biomarkers' => [
                'systolic_bp' => 145,
                'hdl_mg_dl' => 40,
                'total_chol_mg_dl' => 220,
                'a1c_pct' => 6.0,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(200);
        $data = $response->json();

        // Should complete in under 2000ms (2 seconds)
        $this->assertLessThan(2000, $data['meta']['calculation_ms']);
    }

    /** @test */
    public function it_calculates_combined_index_correctly()
    {
        // Test with all low risk
        $payloadLow = [
            'profile' => [
                'age' => 30,
                'sex' => 'female',
                'smoking' => false,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payloadLow);
        $response->assertStatus(200);
        $data = $response->json();

        $this->assertEquals('Low', $data['combined_index']);
    }

    /** @test */
    public function it_handles_cac_score_when_provided()
    {
        $payload = [
            'profile' => [
                'age' => 60,
                'sex' => 'male',
                'smoking' => false,
            ],
            'biomarkers' => [
                'cac_score' => 120,
                'systolic_bp' => 130,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(200);
        $data = $response->json();

        // CAC score should add points to CVD
        $this->assertGreaterThan(0, $data['cvd']['points']);

        // Should not have CAC warning when provided
        $this->assertNotContains('CAC optional - not provided', $data['meta']['warnings']);
    }

    /** @test */
    public function it_handles_gestational_diabetes_for_females()
    {
        $payload = [
            'profile' => [
                'age' => 40,
                'sex' => 'female',
                'smoking' => false,
                'gestational_diabetes' => true,
            ],
        ];

        $response = $this->postJson('/api/calculate-risks', $payload);

        $response->assertStatus(200);
        $data = $response->json();

        // Gestational diabetes should add points for females
        $this->assertGreaterThanOrEqual(3, $data['diabetes']['points']); // Age 40-49: 1 + Gestational: 2
    }
}

