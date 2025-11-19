<?php

namespace App\Services;

class PhysicalCalculator
{
    private array $tables;

    public function __construct()
    {
        $this->tables = config('risk_tables.physical');
    }

    /**
     * Calculate Physical Capacity score
     *
     * @param array $profile User profile data
     * @param array $biomarkers Biomarker data
     * @return array Physical capacity calculation results
     */
    public function calculate(array $profile, array $biomarkers): array
    {
        $points = 0;

        // Age points
        $points += $this->getPointsFromRange($this->tables['age'], $profile['age']);

        // VO2 or METs points (prefer VO2 if both present)
        if (isset($biomarkers['vo2_ml_kg_min']) && $biomarkers['vo2_ml_kg_min'] !== null) {
            $points += $this->getPointsFromRange($this->tables['vo2'], $biomarkers['vo2_ml_kg_min']);
        } elseif (isset($biomarkers['mets']) && $biomarkers['mets'] !== null) {
            $points += $this->getPointsFromRange($this->tables['mets'], $biomarkers['mets']);
        }

        // Sit-Rise score points
        if (isset($biomarkers['sit_rise_score']) && $biomarkers['sit_rise_score'] !== null) {
            $points += $this->getPointsFromRange($this->tables['sit_rise_score'], $biomarkers['sit_rise_score']);
        }

        // Recovery HR points
        if (isset($biomarkers['recovery_hr_bpm']) && $biomarkers['recovery_hr_bpm'] !== null) {
            $points += $this->getPointsFromRange($this->tables['recovery_hr'], $biomarkers['recovery_hr_bpm']);
        }

        // Determine mortality risk level
        $mortalityRiskLevel = $this->getMortalityRiskLevel($points);

        // Determine fitness grade
        $fitnessGrade = $this->getFitnessGrade($points);

        return [
            'points' => $points,
            'mortality_risk_level' => $mortalityRiskLevel,
            'fitness_grade' => $fitnessGrade,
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

    private function getMortalityRiskLevel(int $points): string
    {
        foreach ($this->tables['mortality_risk_levels'] as $level) {
            if ($points >= $level['min'] && $points <= $level['max']) {
                return $level['level'];
            }
        }
        return 'Low';
    }

    private function getFitnessGrade(int $points): string
    {
        foreach ($this->tables['fitness_grades'] as $grade) {
            if ($points >= $grade['min'] && $points <= $grade['max']) {
                return $grade['grade'];
            }
        }
        return 'Excellent';
    }
}

