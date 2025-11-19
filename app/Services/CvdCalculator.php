<?php

namespace App\Services;

class CvdCalculator
{
    private array $tables;
    private array $drivers = [];

    public function __construct()
    {
        $this->tables = config('risk_tables.cvd');
    }

    /**
     * Calculate CVD risk score
     *
     * @param array $profile User profile data
     * @param array $biomarkers Biomarker data
     * @return array CVD calculation results
     */
    public function calculate(array $profile, array $biomarkers): array
    {
        $this->drivers = [];
        $points = 0;

        // Age points
        $agePoints = $this->getPointsFromRange($this->tables['age'], $profile['age']);
        if ($agePoints > 0) {
            $ageRange = $this->getAgeRangeLabel($profile['age']);
            $this->drivers[] = "Age {$ageRange} +{$agePoints}";
        }
        $points += $agePoints;

        // Sex points
        $sexPoints = $this->tables['sex'][$profile['sex']] ?? 0;
        if ($sexPoints > 0) {
            $this->drivers[] = "Sex male +{$sexPoints}";
        }
        $points += $sexPoints;

        // Systolic BP points
        if (isset($biomarkers['systolic_bp'])) {
            $bpPoints = $this->getPointsFromRange($this->tables['systolic_bp'], $biomarkers['systolic_bp']);
            if ($bpPoints > 0) {
                $bpRange = $this->getBpRangeLabel($biomarkers['systolic_bp']);
                $this->drivers[] = "Systolic BP {$bpRange} +{$bpPoints}";
            }
            $points += $bpPoints;
        }

        // Total cholesterol points
        if (isset($biomarkers['total_chol_mg_dl'])) {
            $cholPoints = $this->getPointsFromRange($this->tables['total_cholesterol'], $biomarkers['total_chol_mg_dl']);
            if ($cholPoints > 0) {
                $cholRange = $this->getCholRangeLabel($biomarkers['total_chol_mg_dl']);
                $this->drivers[] = "Total cholesterol {$cholRange} +{$cholPoints}";
            }
            $points += $cholPoints;
        }

        // HDL points
        if (isset($biomarkers['hdl_mg_dl'])) {
            $hdlPoints = $this->getPointsFromRange($this->tables['hdl'], $biomarkers['hdl_mg_dl']);
            if ($hdlPoints > 0) {
                $hdlRange = $this->getHdlRangeLabel($biomarkers['hdl_mg_dl']);
                $this->drivers[] = "HDL {$hdlRange} +{$hdlPoints}";
            }
            $points += $hdlPoints;
        }

        // Smoking points
        $smoking = $profile['smoking'] ?? false;
        $smokingPoints = $this->tables['smoking'][$smoking] ?? 0;
        if ($smokingPoints > 0) {
            $this->drivers[] = "Smoking +{$smokingPoints}";
        }
        $points += $smokingPoints;

        // Diabetes points (clinical)
        $diabetes = $profile['diabetes'] ?? false;
        $diabetesPoints = $this->tables['diabetes'][$diabetes] ?? 0;
        if ($diabetesPoints > 0) {
            $this->drivers[] = "Diabetes +{$diabetesPoints}";
        }
        $points += $diabetesPoints;

        // CAC score points (optional)
        if (isset($biomarkers['cac_score']) && $biomarkers['cac_score'] !== null) {
            $cacPoints = $this->getPointsFromRange($this->tables['cac_score'], $biomarkers['cac_score']);
            if ($cacPoints > 0) {
                $cacRange = $this->getCacRangeLabel($biomarkers['cac_score']);
                $this->drivers[] = "CAC score {$cacRange} +{$cacPoints}";
            }
            $points += $cacPoints;
        }

        // Calculate percent risk
        $tenYearPercent = min($points * $this->tables['percent_multiplier'], $this->tables['percent_cap']);
        $tenYearPercent = round($tenYearPercent, 1);

        // Determine level and color
        $levelData = $this->getLevelFromPercent($tenYearPercent);

        return [
            'points' => $points,
            'ten_year_percent' => $tenYearPercent,
            'level' => $levelData['level'],
            'color' => $levelData['color'],
            'key_drivers' => $this->drivers,
        ];
    }

    private function getPointsFromRange(array $ranges, $value): int
    {
        foreach ($ranges as $range) {
            if ($value >= $range['min'] && $value <= $range['max']) {
                return $range['points'];
            }
        }
        return 0;
    }

    private function getLevelFromPercent(float $percent): array
    {
        foreach ($this->tables['levels'] as $level) {
            if ($percent >= $level['min'] && $percent <= $level['max']) {
                return [
                    'level' => $level['level'],
                    'color' => $level['color'],
                ];
            }
        }
        return ['level' => 'Low', 'color' => 'green'];
    }

    private function getAgeRangeLabel(int $age): string
    {
        if ($age >= 70) return '≥70';
        if ($age >= 60) return '60-69';
        if ($age >= 50) return '50-59';
        return '<50';
    }

    private function getBpRangeLabel(int $bp): string
    {
        if ($bp >= 140) return '≥140';
        if ($bp >= 120) return '120-139';
        return '<120';
    }

    private function getCholRangeLabel(int $chol): string
    {
        if ($chol >= 240) return '≥240';
        if ($chol >= 200) return '200-239';
        return '<200';
    }

    private function getHdlRangeLabel(int $hdl): string
    {
        if ($hdl >= 60) return '≥60';
        if ($hdl >= 40) return '40-59';
        return '<40';
    }

    private function getCacRangeLabel(int $cac): string
    {
        if ($cac > 100) return '>100';
        if ($cac >= 1) return '1-100';
        return '0';
    }
}

