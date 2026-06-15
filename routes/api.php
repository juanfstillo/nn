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
Route::post('/auth/activate', [\App\Http\Controllers\Api\AuthActivationController::class, 'activate']);

/*
|--------------------------------------------------------------------------
| Platform owner (superadmin) — account/license management
|--------------------------------------------------------------------------
| Layered protection: optional X-Admin-Key (env) on everything, strict rate
| limit on login, and dedicated short-lived admin tokens for the rest.
| Deliberately outside company.context: these routes are cross-tenant.
*/
Route::prefix('admin')->middleware('admin.key')->group(function () {
    Route::post('/auth/token', [\App\Http\Controllers\Api\Admin\AdminAuthController::class, 'store'])
        ->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'superadmin', 'throttle:60,1'])->group(function () {
        Route::get('/companies', [\App\Http\Controllers\Api\Admin\AdminCompanyController::class, 'index']);
        Route::post('/companies', [\App\Http\Controllers\Api\Admin\AdminCompanyController::class, 'store']);
        Route::patch('/companies/{company}', [\App\Http\Controllers\Api\Admin\AdminCompanyController::class, 'update'])
            ->whereNumber('company');
    });
});

Route::post('/auth/logout', [AuthTokenController::class, 'destroy'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'company.context'])->group(function () {
    // Import de planes
    Route::post('/plans/import', PlanImportController::class)
        ->middleware('permission:plans.import');

    // Operarios (nómina)
    Route::get('/operators', [OperatorController::class, 'index'])
        ->middleware('permission:operators.view');
    Route::post('/operators', [OperatorController::class, 'store'])
        ->middleware('permission:operators.manage');
    Route::put('/operators/{operator}', [OperatorController::class, 'update'])
        ->middleware('permission:operators.manage');
    Route::delete('/operators/{operator}', [OperatorController::class, 'destroy'])
        ->middleware('permission:operators.manage');

    // Módulos de trabajo (parte de planificar)
    Route::get('/work-modules', [WorkModuleController::class, 'index'])
        ->middleware('permission:plannings.view');
    Route::post('/work-modules', [WorkModuleController::class, 'store'])
        ->middleware('permission:plannings.manage');
    Route::post('/work-modules/{work_module}/assignments', [WorkModuleController::class, 'addAssignment'])
        ->middleware('permission:plannings.manage');
    Route::patch('/work-modules/{work_module}/reorder', [WorkModuleController::class, 'reorder'])
        ->middleware('permission:plannings.manage');
    Route::patch('/work-modules/{work_module}', [WorkModuleController::class, 'update'])
        ->middleware('permission:plannings.manage');
    Route::delete('/work-modules/{work_module}', [WorkModuleController::class, 'destroy'])
        ->middleware('permission:plannings.manage');

    // Planificaciones
    Route::get('/plannings', [PlanningController::class, 'index'])
        ->middleware('permission:plannings.view');
    Route::post('/plannings', [PlanningController::class, 'store'])
        ->middleware('permission:plannings.manage');
    Route::get('/plannings/{planning}/full', [PlanningController::class, 'full'])
        ->middleware('permission:plannings.view');
    Route::get('/plannings/{planning}', [PlanningController::class, 'show'])
        ->middleware('permission:plannings.view');
    Route::put('/plannings/{planning}', [PlanningController::class, 'update'])
        ->middleware('permission:plannings.manage');
    Route::post('/plannings/{planning}/assign-operator', [PlanningController::class, 'assignOperator'])
        ->middleware('permission:plannings.manage');
    Route::post('/plannings/{planning}/work-modules', [PlanningController::class, 'createWorkModule'])
        ->middleware('permission:plannings.manage');
    Route::post('/plannings/{planning}/duplicate', [PlanningController::class, 'duplicate'])
        ->middleware('permission:plannings.manage');
    Route::post('/plannings/{planning}/duplicate-week', [PlanningController::class, 'duplicateWeek'])
        ->middleware('permission:plannings.manage');
    Route::delete('/plannings/{planning}', [PlanningController::class, 'destroy'])
        ->middleware('permission:plannings.manage');

    // Catálogo de tareas
    Route::get('/tasks', [TaskController::class, 'index'])
        ->middleware('permission:tasks.view');

    // Métricas / resúmenes
    Route::get('/metrics/planning', [PlanningMetricsController::class, 'index'])
        ->middleware('permission:metrics.view');

    // Gestión de miembros (asignar mails a roles, cadena de delegación)
    Route::get('/members', [\App\Http\Controllers\Api\MemberController::class, 'index'])
        ->middleware('permission:members.view');
    Route::post('/members', [\App\Http\Controllers\Api\MemberController::class, 'store'])
        ->middleware('permission:members.assign');
    Route::delete('/members/{membership}', [\App\Http\Controllers\Api\MemberController::class, 'destroy'])
        ->whereNumber('membership')
        ->middleware('permission:members.assign');

    // Permisos del usuario en la empresa actual (para gatear las vistas del front)
    Route::get('/me/permissions', [\App\Http\Controllers\Api\PermissionController::class, 'index']);

    // Self-service (cualquier autenticado; el operario queda scopeado a lo suyo)
    Route::get('/me/assignments', [AssignmentController::class, 'myAssignments']);

    // Asignaciones
    Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])
        ->whereNumber('assignment')
        ->middleware('permission:assignments.view_detail');
    Route::post('/assignments/bulk', [AssignmentController::class, 'bulk'])
        ->middleware('permission:plannings.manage');
    Route::post('/assignments/{assignment}/move', [AssignmentController::class, 'move'])
        ->middleware('permission:plannings.manage');
    Route::post('/assignments/{assignment}/start', [AssignmentController::class, 'start'])
        ->middleware('permission:assignments.execute');
    Route::post('/assignments/{assignment}/complete', [AssignmentController::class, 'complete'])
        ->middleware('permission:assignments.execute');
    Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])
        ->middleware('permission:plannings.manage');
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
