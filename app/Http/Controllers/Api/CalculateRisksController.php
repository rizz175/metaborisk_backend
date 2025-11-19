<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CalculateRisksRequest;
use App\Services\CvdCalculator;
use App\Services\DiabetesCalculator;
use App\Services\PhysicalCalculator;
use Illuminate\Http\JsonResponse;

class CalculateRisksController extends Controller
{
    private CvdCalculator $cvdCalculator;
    private DiabetesCalculator $diabetesCalculator;
    private PhysicalCalculator $physicalCalculator;

    public function __construct(
        CvdCalculator $cvdCalculator,
        DiabetesCalculator $diabetesCalculator,
        PhysicalCalculator $physicalCalculator
    ) {
        $this->cvdCalculator = $cvdCalculator;
        $this->diabetesCalculator = $diabetesCalculator;
        $this->physicalCalculator = $physicalCalculator;
    }

    /**
     * Calculate CVD, Diabetes, and Physical Capacity risk scores
     *
     * @param CalculateRisksRequest $request
     * @return JsonResponse
     */
    public function calculate(CalculateRisksRequest $request): JsonResponse
    {
        $startTime = microtime(true);
        $warnings = [];

        // Get validated data
        $profile = $request->getProfile();
        $biomarkers = $request->getBiomarkers();

        // Calculate CVD risk
        $cvdResult = $this->cvdCalculator->calculate($profile, $biomarkers);

        // Calculate Diabetes risk
        $diabetesResult = $this->diabetesCalculator->calculate($profile, $biomarkers);

        // Calculate Physical Capacity
        $physicalResult = $this->physicalCalculator->calculate($profile, $biomarkers);

        // Calculate combined index
        $combinedIndex = $this->calculateCombinedIndex(
            $cvdResult['level'],
            $diabetesResult['level'],
            $physicalResult['mortality_risk_level']
        );

        // Generate warnings
        if (isset($biomarkers['a1c_pct']) && $biomarkers['a1c_pct'] !== null) {
            $warnings[] = 'A1C used for diabetes scoring';
        }

        if (!isset($biomarkers['cac_score']) || $biomarkers['cac_score'] === null) {
            $warnings[] = 'CAC optional - not provided';
        }

        if (isset($biomarkers['a1c_pct']) && ($profile['diabetes'] ?? false)) {
            $warnings[] = 'Both A1C and clinical diabetes provided - A1C takes precedence';
        }

        // Calculate execution time
        $executionTime = round((microtime(true) - $startTime) * 1000);

        return response()->json([
            'cvd' => $cvdResult,
            'diabetes' => $diabetesResult,
            'physical' => $physicalResult,
            'combined_index' => $combinedIndex,
            'meta' => [
                'calculation_ms' => $executionTime,
                'warnings' => $warnings,
            ],
        ]);
    }

    /**
     * Calculate combined index from three risk levels
     *
     * @param string $cvdLevel
     * @param string $diabetesLevel
     * @param string $physicalLevel
     * @return string
     */
    private function calculateCombinedIndex(
        string $cvdLevel,
        string $diabetesLevel,
        string $physicalLevel
    ): string {
        $mapping = config('risk_tables.combined_index');

        // Convert levels to numeric
        $cvdNumeric = $mapping['level_to_numeric'][$cvdLevel] ?? 1;
        $diabetesNumeric = $mapping['level_to_numeric'][$diabetesLevel] ?? 1;
        $physicalNumeric = $mapping['level_to_numeric'][$physicalLevel] ?? 1;

        // Calculate average and round
        $average = ($cvdNumeric + $diabetesNumeric + $physicalNumeric) / 3;
        $roundedAverage = round($average);

        // Convert back to level
        return $mapping['numeric_to_level'][$roundedAverage] ?? 'Moderate';
    }
}

