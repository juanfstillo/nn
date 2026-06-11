<?php

use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\OperatorController;
use App\Http\Controllers\Api\PlanImportController;
use App\Http\Controllers\Api\Planner\PlannerDocumentController;
use App\Http\Controllers\Api\Planner\PlannerImportPreviewController;
use App\Http\Controllers\Api\Planner\PlannerNormalizePreviewController;
use App\Http\Controllers\Api\Planner\PlannerValidateController;
use App\Http\Controllers\Api\PlanningController;
use App\Http\Controllers\Api\PlanningMetricsController;
use App\Http\Controllers\Api\ReadyController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\WorkModuleController;
use App\Http\Controllers\Api\ProfileController;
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

Route::middleware(['auth:sanctum', 'company.context'])->group(function () {
    Route::post('/plans/import', PlanImportController::class);

    Route::get('/operators', [OperatorController::class, 'index']);
    Route::post('/operators', [OperatorController::class, 'store']);
    Route::put('/operators/{operator}', [OperatorController::class, 'update']);
    Route::delete('/operators/{operator}', [OperatorController::class, 'destroy']);

    Route::get('/work-modules', [WorkModuleController::class, 'index']);
    Route::post('/work-modules', [WorkModuleController::class, 'store']);
    Route::post('/work-modules/{work_module}/assignments', [WorkModuleController::class, 'addAssignment']);
    Route::patch('/work-modules/{work_module}/reorder', [WorkModuleController::class, 'reorder']);
    Route::patch('/work-modules/{work_module}', [WorkModuleController::class, 'update']);
    Route::delete('/work-modules/{work_module}', [WorkModuleController::class, 'destroy']);

    Route::get('/plannings', [PlanningController::class, 'index']);
    Route::post('/plannings', [PlanningController::class, 'store']);
    Route::get('/plannings/{planning}/full', [PlanningController::class, 'full']);
    Route::get('/plannings/{planning}', [PlanningController::class, 'show']);
    Route::put('/plannings/{planning}', [PlanningController::class, 'update']);
    Route::post('/plannings/{planning}/assign-operator', [PlanningController::class, 'assignOperator']);
    Route::post('/plannings/{planning}/work-modules', [PlanningController::class, 'createWorkModule']);
    Route::post('/plannings/{planning}/duplicate', [PlanningController::class, 'duplicate']);
    Route::post('/plannings/{planning}/duplicate-week', [PlanningController::class, 'duplicateWeek']);
    Route::delete('/plannings/{planning}', [PlanningController::class, 'destroy']);

    Route::get('/tasks', [TaskController::class, 'index']);

    Route::get('/metrics/planning', [PlanningMetricsController::class, 'index']);

    Route::get('/me/assignments', [AssignmentController::class, 'myAssignments']);
    Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])
        ->whereNumber('assignment');

    Route::post('/assignments/bulk', [AssignmentController::class, 'bulk']);
    Route::post('/assignments/{assignment}/move', [AssignmentController::class, 'move']);
    Route::post('/assignments/{assignment}/start', [AssignmentController::class, 'start']);
    Route::post('/assignments/{assignment}/complete', [AssignmentController::class, 'complete']);
    Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy']);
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

//Update password
Route::get('/me', [ProfileController::class, 'show']);
Route::post('/me/password', [ProfileController::class, 'updatePassword']);
