<?php

use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\OperatorController;
use App\Http\Controllers\Api\WorkModuleController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\PlanImportController;
use App\Http\Controllers\Api\Planner\PlannerDocumentController;
use App\Http\Controllers\Api\Planner\PlannerImportPreviewController;
use App\Http\Controllers\Api\Planner\PlannerNormalizePreviewController;
use App\Http\Controllers\Api\Planner\PlannerValidateController;
use App\Http\Controllers\Api\ReadyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Frontend Integration API v0
|--------------------------------------------------------------------------
| Early endpoints for frontend; some real, some stub. Evolves in Milestone 3.
*/

Route::get('/health', HealthController::class);
Route::get('/ready', ReadyController::class);

Route::post('/auth/token', [AuthTokenController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/plans/import', PlanImportController::class);

    Route::get('/operators', [OperatorController::class, 'index']);
    Route::post('/operators', [OperatorController::class, 'store']);
    Route::put('/operators/{operator}', [OperatorController::class, 'update']);
    Route::delete('/operators/{operator}', [OperatorController::class, 'destroy']);

    Route::get('/work-modules', [WorkModuleController::class, 'index']);
    Route::post('/work-modules', [WorkModuleController::class, 'store']);
    Route::patch('/work-modules/{work_module}', [WorkModuleController::class, 'update']);
    Route::delete('/work-modules/{work_module}', [WorkModuleController::class, 'destroy']);

    Route::post('/assignments/bulk', [AssignmentController::class, 'bulk']);
});

// Planner: validation and preview (real logic)
Route::prefix('planner')->group(function () {
    Route::post('/validate', PlannerValidateController::class);
    Route::post('/import-preview', PlannerImportPreviewController::class);
    Route::post('/normalize-preview', PlannerNormalizePreviewController::class);

    Route::prefix('documents/{documentId}')->group(function () {
        Route::get('/', [PlannerDocumentController::class, 'show']);
        Route::get('/summary', [PlannerDocumentController::class, 'summary']);
        Route::get('/tree', [PlannerDocumentController::class, 'tree']);
        Route::get('/tasks', [PlannerDocumentController::class, 'tasks']);
        Route::get('/tasks/{plannerTaskId}', [PlannerDocumentController::class, 'showTask']);
    });
});

// Context (stub / seeded)
Route::get('/companies', [CompanyController::class, 'index']);
Route::get('/companies/{companyId}/locations', [CompanyController::class, 'locations']);
Route::get('/locations/{locationId}/areas', [LocationController::class, 'areas']);

// Assignments (stub)
Route::get('/me/assignments', [AssignmentController::class, 'myAssignments']);
Route::get('/assignments/{assignmentId}', [AssignmentController::class, 'show']);
Route::post('/assignments/{assignmentId}/start', [AssignmentController::class, 'start']);
Route::post('/assignments/{assignmentId}/complete', [AssignmentController::class, 'complete']);
Route::patch('/assignments/{assignmentId}/status', [AssignmentController::class, 'updateStatus']);
