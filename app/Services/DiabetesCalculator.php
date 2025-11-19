<?php

namespace App\Services;

class DiabetesCalculator
{
    private array $tables;

    public function __construct()
    {
        $this->tables = config('risk_tables.diabetes');
    }

    /**
     * Calculate Diabetes risk score
     *
     * @param array $profile User profile data
     * @param array $biomarkers Biomarker data
     * @return array Diabetes calculation results
     */
    public function calculate(array $profile, array $biomarkers): array
    {
        $points = 0;

        // Age points
        $points += $this->getPointsFromRange($this->tables['age'], $profile['age']);

        // BMI points (calculate if height and weight provided)
        $bmi = $this->calculateBmi($profile);
        if ($bmi !== null) {
            $points += $this->getPointsFromRange($this->tables['bmi'], $bmi);
        }

        // Family history points
        $familyHistory = $profile['family_diabetes'] ?? false;
        $points += $this->tables['family_history'][$familyHistory] ?? 0;

        // Activity points
        $activityDays = $profile['activity_days_per_week'] ?? 0;
        $points += $this->getPointsFromRange($this->tables['activity'], $activityDays);

        // Hypertension points
        $hypertension = $profile['hypertension'] ?? false;
        $points += $this->tables['hypertension'][$hypertension] ?? 0;

        // Gestational diabetes points (only for females)
        if (($profile['sex'] ?? '') === 'female') {
            $gestationalDiabetes = $profile['gestational_diabetes'] ?? false;
            $points += $this->tables['gestational_diabetes'][$gestationalDiabetes] ?? 0;
        }

        // A1C points (optional, preferred over clinical diabetes)
        if (isset($biomarkers['a1c_pct']) && $biomarkers['a1c_pct'] !== null) {
            $points += $this->getPointsFromRange($this->tables['a1c'], $biomarkers['a1c_pct']);
        }

        // Determine level
        $level = $this->getLevelFromPoints($points);

        // Get next steps
        $nextSteps = $this->tables['next_steps'][$level] ?? [];

        return [
            'points' => $points,
            'level' => $level,
            'next_steps' => $nextSteps,
        ];
    }

    /**
     * Calculate BMI from height and weight
     *
     * @param array $profile
     * @return float|null
     */
    public function calculateBmi(array $profile): ?float
    {
        if (!isset($profile['height_cm']) || !isset($profile['weight_kg'])) {
            return null;
        }

        $heightM = $profile['height_cm'] / 100;
        $bmi = $profile['weight_kg'] / ($heightM * $heightM);

        return round($bmi, 2);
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

    private function getLevelFromPoints(int $points): string
    {
        foreach ($this->tables['levels'] as $level) {
            if ($points >= $level['min'] && $points <= $level['max']) {
                return $level['level'];
            }
        }
        return 'Low';
    }
}

