<?php

declare(strict_types=1);

namespace App\Actions\Planner;

use App\Exceptions\Planner\CompanyNameRequiredException;
use App\Exceptions\Planner\NoImportablePlanItemsException;
use App\Models\PlanItem;
use App\Models\Task;
use App\Models\WorkPlanType;
use App\Repositories\MySQL\AreaRepository;
use App\Repositories\MySQL\CompanyRepository;
use App\Repositories\MySQL\LocationRepository;
use App\Repositories\MySQL\SubTaskRepository;
use App\Repositories\MySQL\WorkPlanRepository;
use App\Services\Planner\PlanJsonSchemaValidator;
use App\Services\Planner\PlannerPayloadNormalizer;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ImportPlannerPlanAction
{
    public function __construct(
        private readonly PlannerPayloadNormalizer $normalizer,
        private readonly CompanyRepository $companies,
        private readonly LocationRepository $locations,
        private readonly AreaRepository $areas,
        private readonly WorkPlanRepository $workPlans,
        private readonly SubTaskRepository $subTasks,
    ) {}

    /**
     * @param  array<string, mixed>  $payload  Already passed JSON Schema v1 validation
     * @return array{
     *     work_plan_id: int,
     *     source_ingestion_id: string,
     *     company_id: int,
     *     imported_items_count: int,
     *     skipped_items_count: int,
     *     schema_version: string
     * }
     */
    public function execute(array $payload): array
    {
        $companyName = trim((string) ($payload['companyName'] ?? ''));
        if ($companyName === '') {
            throw new CompanyNameRequiredException;
        }

        $projection = $this->normalizer->normalizeForOperationalImport($payload);
        $allItems = $projection['plan_items'];

        $skipped = 0;
        $toPersist = [];

        foreach ($allItems as $row) {
            if (! is_array($row)) {
                $skipped++;

                continue;
            }
            $taskName = trim((string) ($row['task_name'] ?? ''));
            if ($taskName === '') {
                $skipped++;

                continue;
            }
            $locationName = trim((string) ($row['location_name'] ?? ''));
            $areaName = trim((string) ($row['area_name'] ?? ''));
            if ($locationName === '' || $areaName === '') {
                $skipped++;

                continue;
            }
            $toPersist[] = [
                'location_name' => $locationName,
                'area_name' => $areaName,
                'task_name' => $taskName,
                'frequency_code' => max(0, (int) ($row['frequency_code'] ?? 0)),
                'estimated_seconds' => max(0, (int) ($row['estimated_seconds'] ?? 0)),
            ];
        }

        if ($toPersist === []) {
            throw new NoImportablePlanItemsException($skipped);
        }

        return DB::transaction(function () use ($companyName, $toPersist, $skipped): array {
            $type = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
            $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();
            $frequencyId = $this->plannerImportDefaultFrequencyId();

            $company = $this->companies->findOrCreateByName($companyName);
            $ingestionId = (string) Str::ulid();

            $workPlan = $this->workPlans->createWithIngestion(
                $company,
                $type,
                'Planner import '.$ingestionId,
                $ingestionId,
            );

            $imported = 0;
            $now = now();
            foreach ($toPersist as $row) {
                $location = $this->locations->findOrCreateForCompany($company, $row['location_name']);
                $area = $this->areas->findOrCreateForLocation($location, $row['area_name']);
                $subTask = $this->subTasks->findOrCreateByNameForTask($importTask, $row['task_name']);

                $planItem = PlanItem::query()->create([
                    'work_plan_id' => $workPlan->id,
                    'area_id' => $area->id,
                    'sub_task_id' => $subTask->id,
                    'measure_value' => null,
                    'unit_of_measure_id' => null,
                ]);

                DB::table('plan_item_task_configs')->insert([
                    'plan_item_id' => $planItem->id,
                    'sort_order' => 0,
                    'frequency_id' => $frequencyId,
                    'intensity_id' => null,
                    'duration_minutes' => null,
                    'duration_seconds' => $row['estimated_seconds'] > 0 ? $row['estimated_seconds'] : null,
                    'times_per_week' => $row['frequency_code'],
                    'corrective_config' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]);

                $imported++;
            }

            return [
                'work_plan_id' => $workPlan->id,
                'source_ingestion_id' => $ingestionId,
                'company_id' => $company->id,
                'imported_items_count' => $imported,
                'skipped_items_count' => $skipped,
                'schema_version' => PlanJsonSchemaValidator::VERSION,
            ];
        });
    }

    private function plannerImportDefaultFrequencyId(): int
    {
        $id = DB::table('frequencies')
            ->where('name', PlannerImportBaselineSeeder::PLANNER_IMPORT_FREQUENCY_NAME)
            ->whereNull('deleted_at')
            ->value('id');

        if ($id === null) {
            throw new \RuntimeException(
                'Missing planner import frequency row; run PlannerImportBaselineSeeder (see PLANNER_IMPORT_FREQUENCY_NAME).'
            );
        }

        return (int) $id;
    }
}
