# MetaboRisk — Risk Score Engine

A production-quality Laravel API for calculating cardiovascular disease (CVD), diabetes, and physical capacity risk scores based on user profile and biomarker data.

## Overview

MetaboRisk is a standalone risk assessment engine that computes health risk scores from JSON inputs and returns:
- **CVD Risk**: Points, 10-year percentage risk, risk level, color coding, and key contributing factors
- **Diabetes Risk**: Points, risk level, and personalized next steps
- **Physical Capacity**: Points, mortality risk level, and fitness grade
- **Combined Index**: Overall health risk assessment

This is a **test assignment implementation** with no database, no authentication, and no OCR functionality — just a pure calculation engine with comprehensive unit tests.

## Tech Stack

- **Backend**: Laravel 11.x (PHP 8.2+)
- **Testing**: PHPUnit with 48 comprehensive test cases
- **Architecture**: Service-oriented with dependency injection

## Project Structure

```
app/
├── Http/
│   ├── Controllers/Api/
│   │   └── CalculateRisksController.php    # Main API endpoint
│   └── Requests/
│       └── CalculateRisksRequest.php        # Input validation
└── Services/
    ├── CvdCalculator.php                    # CVD risk calculation
    ├── DiabetesCalculator.php               # Diabetes risk calculation
    └── PhysicalCalculator.php               # Physical capacity calculation

config/
└── risk_tables.php                          # All scoring tables (source of truth)

tests/
├── Unit/
│   ├── CvdCalculatorTest.php
│   ├── DiabetesCalculatorTest.php
│   └── PhysicalCalculatorTest.php
└── Feature/
    └── CalculateRisksApiTest.php

docs/
├── requirements.md                          # Full project requirements
├── backend.md                               # Backend implementation guide
└── test-cases.csv                           # Test cases with expected outputs
```

## Setup Instructions

### Prerequisites

- PHP 8.2 or higher
- Composer
- Laravel 11.x

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd MetaboRisk
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Set up environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Verify installation**
   ```bash
   php artisan --version
   ```

## Running the API

### Start the development server

```bash
php artisan serve
```

The API will be available at `http://127.0.0.1:8000`

### API Endpoint

**POST** `/api/calculate-risks`

**Headers:**
```
Content-Type: application/json
Accept: application/json
```

**Request Body Example:**
```json
{
  "profile": {
    "age": 65,
    "sex": "male",
    "height_cm": 170,
    "weight_kg": 80,
    "smoking": true,
    "family_diabetes": false,
    "hypertension": true,
    "activity_days_per_week": 2
  },
  "biomarkers": {
    "a1c_pct": 5.8,
    "total_chol_mg_dl": 210,
    "hdl_mg_dl": 35,
    "systolic_bp": 145,
    "vo2_ml_kg_min": 28.0,
    "sit_rise_score": 6,
    "recovery_hr_bpm": 85
  }
}
```

**Response Example:**
```json
{
  "cvd": {
    "points": 12,
    "ten_year_percent": 18.0,
    "level": "Moderate",
    "color": "yellow",
    "key_drivers": [
      "Age 60-69 +2",
      "Sex male +1",
      "Systolic BP ≥140 +2",
      "Total cholesterol 200-239 +1",
      "HDL <40 +2",
      "Smoking +2",
      "Diabetes +2"
    ]
  },
  "diabetes": {
    "points": 8,
    "level": "Moderate",
    "next_steps": [
      "Increase activity",
      "Weight management",
      "Consider OGTT if A1C 5.7-6.4"
    ]
  },
  "physical": {
    "points": 11,
    "mortality_risk_level": "High",
    "fitness_grade": "Needs Improvement"
  },
  "combined_index": "Moderate",
  "meta": {
    "calculation_ms": 0,
    "warnings": [
      "A1C used for diabetes scoring",
      "CAC optional - not provided"
    ]
  }
}
```

### Testing with cURL

```bash
curl -X POST http://127.0.0.1:8000/api/calculate-risks \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "profile": {
      "age": 65,
      "sex": "male",
      "smoking": true,
      "hypertension": true
    },
    "biomarkers": {
      "systolic_bp": 145,
      "hdl_mg_dl": 35,
      "total_chol_mg_dl": 210
    }
  }'
```

## Running Tests

### Run all tests

```bash
php artisan test
```

### Run specific test suites

```bash
# Unit tests only
php artisan test --testsuite=Unit

# Feature tests only
php artisan test --testsuite=Feature

# Specific test file
php artisan test tests/Unit/CvdCalculatorTest.php
```

### Test Coverage

The project includes **48 comprehensive test cases** covering:
- ✅ All three calculators (CVD, Diabetes, Physical)
- ✅ Boundary value testing for all scoring thresholds
- ✅ API endpoint validation and error handling
- ✅ Edge cases and optional parameters
- ✅ Performance requirements (< 2 seconds per calculation)

**Test Results:**
```
Tests:  48 passed (138 assertions)
```

## Key Features

### 1. CVD Risk Calculation
- Age-based scoring (0-3 points)
- Sex-based scoring
- Blood pressure thresholds
- Cholesterol levels (Total & HDL)
- Smoking status
- Diabetes status
- Optional CAC score
- **Output**: Points, 10-year percentage (capped at 30%), risk level, color code, key drivers

### 2. Diabetes Risk Calculation
- Age-based scoring (0-3 points)
- BMI auto-calculation from height/weight
- Family history
- Physical activity levels
- Hypertension status
- Gestational diabetes (females only)
- A1C levels (preferred over clinical diabetes)
- **Output**: Points, risk level, personalized next steps

### 3. Physical Capacity Calculation
- Age-based scoring (0-3 points)
- VO2 max or METs (VO2 preferred)
- Sit-rise test score
- Recovery heart rate
- **Output**: Points, mortality risk level, fitness grade

### 4. Combined Index
- Averages risk levels across all three categories
- Converts categorical levels (Low/Moderate/High) to numeric, averages, and converts back

## Validation Rules

### Required Fields
- `profile.age`: Integer, 18-120
- `profile.sex`: "male" or "female"
- `profile.smoking`: Boolean

### Optional Fields with Validation
- Heights: 50-300 cm
- Weights: 20-500 kg
- BMI: Auto-calculated, valid range 10-80
- A1C: 3.0-20.0%
- HDL: 10-150 mg/dL
- Systolic BP: 50-260 mmHg
- VO2: 5-100 ml/kg/min
- Sit-rise score: 0-10
- Recovery HR: 30-250 bpm

## Algorithm Implementation

All scoring algorithms are implemented **exactly as specified** in the client requirements:
- Point mappings stored in `config/risk_tables.php`
- Deterministic calculations (no randomness)
- Idempotent operations
- Pure functions for testability

See `docs/requirements.md` for detailed algorithm specifications.

## Performance

- Single calculation: < 2ms typical
- All tests complete in < 0.3 seconds
- No database queries (stateless calculations)
- Optimized for production use

## Test Cases

See `docs/test-cases.csv` for 10 comprehensive test cases with expected outputs, including:
1. CVD Moderate (client example)
2. CVD Low (healthy female)
3. Diabetes Moderate with A1C
4. Diabetes High
5. Physical High risk
6. CAC score handling
7. BMI auto-calculation
8. Invalid input handling
9. Physical Moderate
10. Diabetes Low

## Development Notes

- **No database**: All calculations are stateless
- **No authentication**: Public API endpoint
- **Config-driven**: All scoring tables in `config/risk_tables.php`
- **Service-oriented**: Calculators are injectable services
- **Comprehensive validation**: Request validation with detailed error messages
- **Production-ready**: Error handling, logging, performance monitoring

## Disclaimer

**For educational use only. Not a substitute for medical advice. Consult your physician.**

## License

This project is proprietary software developed as a test assignment.
# metaborisk_backend
