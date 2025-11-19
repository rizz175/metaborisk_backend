<?php

namespace Tests\Unit;

use App\Services\DiabetesCalculator;
use Tests\TestCase;

class DiabetesCalculatorTest extends TestCase
{
    private DiabetesCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new DiabetesCalculator();
    }

    /** @test */
    public function it_calculates_diabetes_risk_moderate_with_a1c()
    {
        // Test case 3: age=52, BMI=28, family_diabetes=true, activity_days=1, hypertension=true, a1c=5.9
        $profile = [
            'age' => 52,
            'height_cm' => 170,
            'weight_kg' => 80.92, // BMI = 28
            'sex' => 'male',
            'family_diabetes' => true,
            'activity_days_per_week' => 1,
            'hypertension' => true,
        ];

        $biomarkers = [
            'a1c_pct' => 5.9,
        ];

        $result = $this->calculator->calculate($profile, $biomarkers);

        // Age 50-59: 2, BMI 25-29.9: 1, Family: 2, Activity <3: 1, HTN: 1, A1C 5.7-6.4: 2 = 9 points
        $this->assertEquals(9, $result['points']);
        $this->assertEquals('Moderate', $result['level']);
        $this->assertIsArray($result['next_steps']);
        $this->assertNotEmpty($result['next_steps']);
    }

    /** @test */
    public function it_calculates_diabetes_risk_high()
    {
        // Test case 4: age=62, BMI=32, family_history=true, activity=0, hypertension=true, a1c=6.6
        $profile = [
            'age' => 62,
            'height_cm' => 170,
            'weight_kg' => 92.48, // BMI = 32
            'sex' => 'female',
            'family_diabetes' => true,
            'activity_days_per_week' => 0,
            'hypertension' => true,
        ];

        $biomarkers = [
            'a1c_pct' => 6.6,
        ];

        $result = $this->calculator->calculate($profile, $biomarkers);

        // Age 60+: 3, BMI ≥30: 2, Family: 2, Activity <3: 1, HTN: 1, A1C ≥6.5: 3 = 12 points
        $this->assertEquals(12, $result['points']);
        $this->assertEquals('High', $result['level']);
    }

    /** @test */
    public function it_calculates_diabetes_risk_low()
    {
        // Test case 10: age=38, BMI=22, a1c=5.4, no family history, activity=5, no hypertension
        $profile = [
            'age' => 38,
            'height_cm' => 170,
            'weight_kg' => 63.58, // BMI = 22
            'sex' => 'female',
            'family_diabetes' => false,
            'activity_days_per_week' => 5,
            'hypertension' => false,
            'gestational_diabetes' => false,
        ];

        $biomarkers = [
            'a1c_pct' => 5.4,
        ];

        $result = $this->calculator->calculate($profile, $biomarkers);

        // Age <40: 0, BMI <25: 0, Family: 0, Activity ≥3: 0, HTN: 0, A1C <5.7: 0 = 0 points
        $this->assertEquals(0, $result['points']);
        $this->assertEquals('Low', $result['level']);
    }

    /** @test */
    public function it_calculates_bmi_correctly()
    {
        // Test case 7: height=180cm, weight=81kg -> BMI = 25.0
        $profile = [
            'height_cm' => 180,
            'weight_kg' => 81,
        ];

        $bmi = $this->calculator->calculateBmi($profile);

        $this->assertEquals(25.0, $bmi);
    }

    /** @test */
    public function it_returns_null_bmi_when_height_or_weight_missing()
    {
        $profileNoHeight = ['weight_kg' => 80];
        $profileNoWeight = ['height_cm' => 170];

        $this->assertNull($this->calculator->calculateBmi($profileNoHeight));
        $this->assertNull($this->calculator->calculateBmi($profileNoWeight));
    }

    /** @test */
    public function it_tests_age_boundary_at_40()
    {
        $profile39 = ['age' => 39, 'sex' => 'male', 'activity_days_per_week' => 3];
        $profile40 = ['age' => 40, 'sex' => 'male', 'activity_days_per_week' => 3];

        $result39 = $this->calculator->calculate($profile39, []);
        $result40 = $this->calculator->calculate($profile40, []);

        $this->assertEquals(0, $result39['points']);
        $this->assertEquals(1, $result40['points']);
    }

    /** @test */
    public function it_tests_age_boundary_at_50()
    {
        $profile49 = ['age' => 49, 'sex' => 'male', 'activity_days_per_week' => 3];
        $profile50 = ['age' => 50, 'sex' => 'male', 'activity_days_per_week' => 3];

        $result49 = $this->calculator->calculate($profile49, []);
        $result50 = $this->calculator->calculate($profile50, []);

        $this->assertEquals(1, $result49['points']);
        $this->assertEquals(2, $result50['points']);
    }

    /** @test */
    public function it_tests_age_boundary_at_60()
    {
        $profile59 = ['age' => 59, 'sex' => 'male', 'activity_days_per_week' => 3];
        $profile60 = ['age' => 60, 'sex' => 'male', 'activity_days_per_week' => 3];

        $result59 = $this->calculator->calculate($profile59, []);
        $result60 = $this->calculator->calculate($profile60, []);

        $this->assertEquals(2, $result59['points']);
        $this->assertEquals(3, $result60['points']);
    }

    /** @test */
    public function it_tests_a1c_boundary_at_5_7()
    {
        $profile = ['age' => 40, 'sex' => 'male', 'activity_days_per_week' => 3];

        $result56 = $this->calculator->calculate($profile, ['a1c_pct' => 5.6]);
        $result57 = $this->calculator->calculate($profile, ['a1c_pct' => 5.7]);

        $this->assertEquals(1, $result56['points']); // Age 40-49: 1
        $this->assertEquals(3, $result57['points']); // Age 40-49: 1 + A1C 5.7-6.4: 2
    }

    /** @test */
    public function it_tests_a1c_boundary_at_6_5()
    {
        $profile = ['age' => 40, 'sex' => 'male', 'activity_days_per_week' => 3];

        $result64 = $this->calculator->calculate($profile, ['a1c_pct' => 6.4]);
        $result65 = $this->calculator->calculate($profile, ['a1c_pct' => 6.5]);

        $this->assertEquals(3, $result64['points']); // Age 40-49: 1 + A1C 5.7-6.4: 2
        $this->assertEquals(4, $result65['points']); // Age 40-49: 1 + A1C ≥6.5: 3
    }

    /** @test */
    public function it_adds_gestational_diabetes_points_for_females_only()
    {
        $profileFemale = ['age' => 40, 'sex' => 'female', 'gestational_diabetes' => true, 'activity_days_per_week' => 3];
        $profileMale = ['age' => 40, 'sex' => 'male', 'gestational_diabetes' => true, 'activity_days_per_week' => 3];

        $resultFemale = $this->calculator->calculate($profileFemale, []);
        $resultMale = $this->calculator->calculate($profileMale, []);

        $this->assertEquals(3, $resultFemale['points']); // Age 40-49: 1 + Gestational: 2
        $this->assertEquals(1, $resultMale['points']); // Age 40-49: 1 (gestational ignored for males)
    }

    /** @test */
    public function it_provides_correct_next_steps_for_each_level()
    {
        $profileLow = ['age' => 30, 'sex' => 'male'];
        $profileModerate = ['age' => 52, 'height_cm' => 170, 'weight_kg' => 80.92, 'sex' => 'male', 'family_diabetes' => true, 'activity_days_per_week' => 1, 'hypertension' => true];
        $profileHigh = ['age' => 62, 'height_cm' => 170, 'weight_kg' => 92.48, 'sex' => 'female', 'family_diabetes' => true, 'activity_days_per_week' => 0, 'hypertension' => true];

        $resultLow = $this->calculator->calculate($profileLow, []);
        $resultModerate = $this->calculator->calculate($profileModerate, ['a1c_pct' => 5.9]);
        $resultHigh = $this->calculator->calculate($profileHigh, ['a1c_pct' => 6.6]);

        $this->assertContains('Maintain healthy lifestyle', $resultLow['next_steps']);
        $this->assertContains('Increase activity', $resultModerate['next_steps']);
        $this->assertContains('Immediate glucose testing', $resultHigh['next_steps']);
    }
}

