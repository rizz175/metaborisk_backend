<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CalculateRisksController;

Route::post('/calculate-risks', [CalculateRisksController::class, 'calculate']);