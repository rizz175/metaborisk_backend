<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CVD (Cardiovascular Disease) Risk Scoring Tables
    |--------------------------------------------------------------------------
    |
    | Point mappings for CVD risk calculation (0-20 points)
    | Source: Client requirements.md - Section 4A
    |
    */
    'cvd' => [
        'age' => [
            ['min' => 0, 'max' => 49, 'points' => 0],
            ['min' => 50, 'max' => 59, 'points' => 1],
            ['min' => 60, 'max' => 69, 'points' => 2],
            ['min' => 70, 'max' => 999, 'points' => 3],
        ],
        'sex' => [
            'female' => 0,
            'male' => 1,
        ],
        'systolic_bp' => [
            ['min' => 0, 'max' => 119, 'points' => 0],
            ['min' => 120, 'max' => 139, 'points' => 1],
            ['min' => 140, 'max' => 999, 'points' => 2],
        ],
        'total_cholesterol' => [
            ['min' => 0, 'max' => 199, 'points' => 0],
            ['min' => 200, 'max' => 239, 'points' => 1],
            ['min' => 240, 'max' => 9999, 'points' => 2],
        ],
        'hdl' => [
            ['min' => 60, 'max' => 9999, 'points' => 0],
            ['min' => 40, 'max' => 59, 'points' => 1],
            ['min' => 0, 'max' => 39, 'points' => 2],
        ],
        'smoking' => [
            false => 0,
            true => 2,
        ],
        'diabetes' => [
            false => 0,
            true => 2,
        ],
        'cac_score' => [
            ['min' => 0, 'max' => 0, 'points' => 0],
            ['min' => 1, 'max' => 100, 'points' => 1],
            ['min' => 101, 'max' => 99999, 'points' => 2],
        ],
        'percent_multiplier' => 1.5,
        'percent_cap' => 30.0,
        'levels' => [
            ['min' => 0, 'max' => 4.99, 'level' => 'Low', 'color' => 'green'],
            ['min' => 5, 'max' => 19.99, 'level' => 'Moderate', 'color' => 'yellow'],
            ['min' => 20, 'max' => 999, 'level' => 'High', 'color' => 'red'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Diabetes Risk Scoring Tables
    |--------------------------------------------------------------------------
    |
    | Point mappings for Diabetes risk calculation (0-15 points)
    | Source: Client requirements.md - Section 4B
    |
    */
    'diabetes' => [
        'age' => [
            ['min' => 0, 'max' => 39, 'points' => 0],
            ['min' => 40, 'max' => 49, 'points' => 1],
            ['min' => 50, 'max' => 59, 'points' => 2],
            ['min' => 60, 'max' => 999, 'points' => 3],
        ],
        'bmi' => [
            ['min' => 0, 'max' => 24.99, 'points' => 0],
            ['min' => 25, 'max' => 29.99, 'points' => 1],
            ['min' => 30, 'max' => 999, 'points' => 2],
        ],
        'family_history' => [
            false => 0,
            true => 2,
        ],
        'activity' => [
            ['min' => 3, 'max' => 7, 'points' => 0],
            ['min' => 0, 'max' => 2, 'points' => 1],
        ],
        'hypertension' => [
            false => 0,
            true => 1,
        ],
        'gestational_diabetes' => [
            false => 0,
            true => 2,
        ],
        'a1c' => [
            ['min' => 0, 'max' => 5.69, 'points' => 0],
            ['min' => 5.7, 'max' => 6.4, 'points' => 2],
            ['min' => 6.5, 'max' => 99, 'points' => 3],
        ],
        'levels' => [
            ['min' => 0, 'max' => 4, 'level' => 'Low'],
            ['min' => 5, 'max' => 9, 'level' => 'Moderate'],
            ['min' => 10, 'max' => 999, 'level' => 'High'],
        ],
        'next_steps' => [
            'Low' => [
                'Maintain healthy lifestyle',
                'Continue regular physical activity',
            ],
            'Moderate' => [
                'Increase activity',
                'Weight management',
                'Consider OGTT if A1C 5.7-6.4',
            ],
            'High' => [
                'Immediate glucose testing',
                'Refer to physician',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Physical Capacity Scoring Tables
    |--------------------------------------------------------------------------
    |
    | Point mappings for Physical Capacity calculation (0-15 points)
    | Source: Client requirements.md - Section 4C
    |
    */
    'physical' => [
        'age' => [
            ['min' => 0, 'max' => 39, 'points' => 0],
            ['min' => 40, 'max' => 49, 'points' => 1],
            ['min' => 50, 'max' => 59, 'points' => 2],
            ['min' => 60, 'max' => 999, 'points' => 3],
        ],
        'vo2' => [
            ['min' => 40, 'max' => 999, 'points' => 0],
            ['min' => 30, 'max' => 39, 'points' => 1],
            ['min' => 20, 'max' => 29, 'points' => 2],
            ['min' => 0, 'max' => 19, 'points' => 3],
        ],
        'mets' => [
            ['min' => 10, 'max' => 999, 'points' => 0],
            ['min' => 7, 'max' => 9, 'points' => 1],
            ['min' => 5, 'max' => 6, 'points' => 2],
            ['min' => 0, 'max' => 4, 'points' => 3],
        ],
        'sit_rise_score' => [
            ['min' => 8, 'max' => 10, 'points' => 0],
            ['min' => 5, 'max' => 7, 'points' => 1],
            ['min' => 3, 'max' => 4, 'points' => 2],
            ['min' => 0, 'max' => 2, 'points' => 3],
        ],
        'recovery_hr' => [
            ['min' => 0, 'max' => 80, 'points' => 0],
            ['min' => 81, 'max' => 100, 'points' => 1],
            ['min' => 101, 'max' => 120, 'points' => 2],
            ['min' => 121, 'max' => 999, 'points' => 3],
        ],
        'mortality_risk_levels' => [
            ['min' => 0, 'max' => 4, 'level' => 'Low'],
            ['min' => 5, 'max' => 9, 'level' => 'Moderate'],
            ['min' => 10, 'max' => 999, 'level' => 'High'],
        ],
        'fitness_grades' => [
            ['min' => 0, 'max' => 4, 'grade' => 'Excellent'],
            ['min' => 5, 'max' => 9, 'grade' => 'Good'],
            ['min' => 10, 'max' => 999, 'grade' => 'Needs Improvement'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Combined Index Mapping
    |--------------------------------------------------------------------------
    |
    | Mapping for converting categorical levels to numeric and back
    | Source: Client requirements.md - Section 5
    |
    */
    'combined_index' => [
        'level_to_numeric' => [
            'Low' => 1,
            'Moderate' => 2,
            'High' => 3,
        ],
        'numeric_to_level' => [
            1 => 'Low',
            2 => 'Moderate',
            3 => 'High',
        ],
    ],
];

