<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PlanItem;
use App\Models\Task;
use App\Models\WorkPlanType;
use App\Repositories\MySQL\AreaRepository;
use App\Repositories\MySQL\CompanyRepository;
use App\Repositories\MySQL\LocationRepository;
use App\Repositories\MySQL\SubTaskRepository;
use App\Repositories\MySQL\WorkPlanRepository;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlannerImportBaselinePersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_planner_import_baseline_persists_org_plan_and_item(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Acme Planner SA');
        $location = $locationRepo->findOrCreateForCompany($company, 'Sede Central');
        $area = $areaRepo->findOrCreateForLocation($location, 'Hall PB');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $ingestionId = (string) Str::ulid();
        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Plan importado prueba',
            $ingestionId,
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Barrido diario');

        $planItem = PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'Acme Planner SA']);
        $this->assertDatabaseHas('locations', ['id' => $location->id, 'name' => 'Sede Central']);
        $this->assertDatabaseHas('areas', ['id' => $area->id, 'name' => 'Hall PB']);
        $this->assertDatabaseHas('company_location', [
            'company_id' => $company->id,
            'location_id' => $location->id,
        ]);
        $this->assertDatabaseHas('location_area', [
            'location_id' => $location->id,
            'area_id' => $area->id,
        ]);
        $this->assertDatabaseHas('work_plans', [
            'id' => $workPlan->id,
            'company_id' => $company->id,
            'work_plan_type_id' => $workPlanType->id,
            'source_ingestion_id' => $ingestionId,
        ]);
        $this->assertDatabaseHas('plan_items', [
            'id' => $planItem->id,
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
        ]);
        $this->assertDatabaseHas('task_sub_task', [
            'task_id' => $importTask->id,
            'sub_task_id' => $subTask->id,
        ]);
    }
}
