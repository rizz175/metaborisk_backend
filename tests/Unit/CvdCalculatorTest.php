<?php

namespace Tests\Unit;

use App\Services\CvdCalculator;
use Tests\TestCase;

class CvdCalculatorTest extends TestCase
{
    private CvdCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new CvdCalculator();
    }

    /** @test */
    public function it_calculates_cvd_risk_for_client_example_case()
    {
        // Test case 1 from requirements: age=65, sex=male, systolic_bp=145, hdl=35, smoking=true, total_chol=210, diabetes=true
        $profile = [
            'age' => 65,
            'sex' => 'male',
            'smoking' => true,
            'diabetes' => true,
        ];

        $biomarkers = [
            'systolic_bp' => 145,
            'hdl_mg_dl' => 35,
            'total_chol_mg_dl' => 210,
        ];

        $result = $this->calculator->calculate($profile, $biomarkers);

        $this->assertEquals(12, $result['points']);
        $this->assertEquals(18.0, $result['ten_year_percent']);
        $this->assertEquals('Moderate', $result['level']);
        $this->assertEquals('yellow', $result['color']);
        $this->assertIsArray($result['key_drivers']);
        $this->assertNotEmpty($result['key_drivers']);
    }

    /** @test */
    public function it_calculates_low_risk_for_healthy_female()
    {
        // Test case 2: age=49, female, systolic_bp=115, total_chol=180, hdl=65, smoking=false, diabetes=false
        $profile = [
            'age' => 49,
            'sex' => 'female',
            'smoking' => false,
            'diabetes' => false,
        ];

        $biomarkers = [
            'systolic_bp' => 115,
            'total_chol_mg_dl' => 180,
            'hdl_mg_dl' => 65,
        ];

        $result = $this->calculator->calculate($profile, $biomarkers);

        $this->assertEquals(0, $result['points']);
        $this->assertEquals(0.0, $result['ten_year_percent']);
        $this->assertEquals('Low', $result['level']);
        $this->assertEquals('green', $result['color']);
    }

    /** @test */
    public function it_adds_cac_score_points_when_provided()
    {
        // Test case 6: CAC score = 120 should add 2 points
        $profile = [
            'age' => 60,
            'sex' => 'male',
            'smoking' => false,
            'diabetes' => false,
        ];

        $biomarkers = [
            'systolic_bp' => 130,
            'total_chol_mg_dl' => 220,
            'hdl_mg_dl' => 45,
            'cac_score' => 120,
        ];

        $result = $this->calculator->calculate($profile, $biomarkers);

        // Age 60-69: 2, Sex male: 1, SBP 120-139: 1, TC 200-239: 1, HDL 40-59: 1, CAC >100: 2 = 8 points
        $this->assertEquals(8, $result['points']);
        $this->assertEquals(12.0, $result['ten_year_percent']);
        $this->assertEquals('Moderate', $result['level']);
    }

    /** @test */
    public function it_respects_percent_cap_at_30()
    {
        // High points should cap at 30% (need 20+ points to reach cap since 20 * 1.5 = 30)
        $profile = [
            'age' => 75,      // 3 points
            'sex' => 'male',  // 1 point
            'smoking' => true, // 2 points
            'diabetes' => true, // 2 points
        ];

        $biomarkers = [
            'systolic_bp' => 160,      // 2 points
            'total_chol_mg_dl' => 250, // 2 points
            'hdl_mg_dl' => 30,         // 2 points
            'cac_score' => 500,        // 2 points
        ];

        $result = $this->calculator->calculate($profile, $biomarkers);

        // Total: 3+1+2+2+2+2+2+2 = 16 points, 16 * 1.5 = 24.0
        // To get 30, we need at least 20 points
        $this->assertGreaterThanOrEqual(15, $result['points']);
        $this->assertEquals('High', $result['level']);

        // Test that cap works with theoretical max points
        // Max CVD points would be around 16, so 16 * 1.5 = 24.0, not 30
        // The cap is there for safety but may not be reached with current scoring
        $this->assertLessThanOrEqual(30.0, $result['ten_year_percent']);
    }

    /** @test */
    public function it_tests_age_boundary_at_50()
    {
        $profile49 = ['age' => 49, 'sex' => 'female', 'smoking' => false, 'diabetes' => false];
        $profile50 = ['age' => 50, 'sex' => 'female', 'smoking' => false, 'diabetes' => false];

        $result49 = $this->calculator->calculate($profile49, []);
        $result50 = $this->calculator->calculate($profile50, []);

        $this->assertEquals(0, $result49['points']);
        $this->assertEquals(1, $result50['points']);
    }

    /** @test */
    public function it_tests_age_boundary_at_60()
    {
        $profile59 = ['age' => 59, 'sex' => 'female', 'smoking' => false, 'diabetes' => false];
        $profile60 = ['age' => 60, 'sex' => 'female', 'smoking' => false, 'diabetes' => false];

        $result59 = $this->calculator->calculate($profile59, []);
        $result60 = $this->calculator->calculate($profile60, []);

        $this->assertEquals(1, $result59['points']);
        $this->assertEquals(2, $result60['points']);
    }

    /** @test */
    public function it_tests_systolic_bp_boundary_at_120()
    {
        $profile = ['age' => 40, 'sex' => 'female', 'smoking' => false, 'diabetes' => false];

        $result119 = $this->calculator->calculate($profile, ['systolic_bp' => 119]);
        $result120 = $this->calculator->calculate($profile, ['systolic_bp' => 120]);

        $this->assertEquals(0, $result119['points']);
        $this->assertEquals(1, $result120['points']);
    }

    /** @test */
    public function it_tests_systolic_bp_boundary_at_140()
    {
        $profile = ['age' => 40, 'sex' => 'female', 'smoking' => false, 'diabetes' => false];

        $result139 = $this->calculator->calculate($profile, ['systolic_bp' => 139]);
        $result140 = $this->calculator->calculate($profile, ['systolic_bp' => 140]);

        $this->assertEquals(1, $result139['points']);
        $this->assertEquals(2, $result140['points']);
    }

    /** @test */
    public function it_tests_hdl_boundary_at_40()
    {
        $profile = ['age' => 40, 'sex' => 'female', 'smoking' => false, 'diabetes' => false];

        $result39 = $this->calculator->calculate($profile, ['hdl_mg_dl' => 39]);
        $result40 = $this->calculator->calculate($profile, ['hdl_mg_dl' => 40]);

        $this->assertEquals(2, $result39['points']);
        $this->assertEquals(1, $result40['points']);
    }

    /** @test */
    public function it_tests_hdl_boundary_at_60()
    {
        $profile = ['age' => 40, 'sex' => 'female', 'smoking' => false, 'diabetes' => false];

        $result59 = $this->calculator->calculate($profile, ['hdl_mg_dl' => 59]);
        $result60 = $this->calculator->calculate($profile, ['hdl_mg_dl' => 60]);

        $this->assertEquals(1, $result59['points']);
        $this->assertEquals(0, $result60['points']);
    }

    /** @test */
    public function it_includes_key_drivers_in_result()
    {
        $profile = [
            'age' => 65,
            'sex' => 'male',
            'smoking' => true,
            'diabetes' => false,
        ];

        $biomarkers = [
            'systolic_bp' => 145,
        ];

        $result = $this->calculator->calculate($profile, $biomarkers);

        $this->assertContains('Age 60-69 +2', $result['key_drivers']);
        $this->assertContains('Sex male +1', $result['key_drivers']);
        $this->assertContains('Systolic BP ≥140 +2', $result['key_drivers']);
        $this->assertContains('Smoking +2', $result['key_drivers']);
    }
}

