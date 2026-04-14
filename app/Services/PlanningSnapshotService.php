<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Mongo\PlanningSnapshot;
use App\Models\Planning;
use App\Models\WorkModule;

final class PlanningSnapshotService
{
    private static bool $indexesEnsured = false;

    public function __construct(
        private readonly PlanningService $planningService,
        private readonly PlanningSnapshotMapper $mapper,
    ) {}

    public function saveSnapshot(Planning $planning): void
    {
        try {
            if (! $this->mongoConnectionUsable()) {
                return;
            }

            $this->ensureIndexes();

            $fresh = Planning::query()->find($planning->id);
            if ($fresh === null) {
                return;
            }

            $full = $this->planningService->loadFull($fresh);
            $snapshot = $this->mapper->map($full);

            PlanningSnapshot::query()->create([
                'company_id' => (int) $full->company_id,
                'planning_id' => (int) $full->id,
                'date_from' => $full->date_from->toDateString(),
                'date_to' => $full->date_to->toDateString(),
                'snapshot' => $snapshot,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            logger()->error('Planning snapshot failed', [
                'company_id' => $planning->company_id ?? null,
                'planning_id' => $planning->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function saveSnapshotIfWorkModuleLinked(WorkModule $workModule): void
    {
        if ($workModule->planning_id === null) {
            return;
        }

        $planning = Planning::query()->find($workModule->planning_id);
        if ($planning !== null) {
            $this->saveSnapshot($planning);
        }
    }

    public function saveSnapshotsAfterBulkSync(int $companyId, string $rangeStart, string $rangeEnd): void
    {
        try {
            $moduleIds = Assignment::query()
                ->where('company_id', $companyId)
                ->whereBetween('scheduled_date', [$rangeStart, $rangeEnd])
                ->whereNotNull('work_module_id')
                ->distinct()
                ->pluck('work_module_id')
                ->map(static fn ($id) => (int) $id)
                ->all();

            $this->saveSnapshotsForWorkModuleIds($moduleIds);
        } catch (\Throwable $e) {
            logger()->error('Planning snapshot failed', [
                'company_id' => $companyId,
                'planning_id' => null,
                'context' => 'after_bulk_sync',
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  list<int>  $workModuleIds
     */
    public function saveSnapshotsForWorkModuleIds(array $workModuleIds): void
    {
        try {
            $ids = array_values(array_unique(array_filter($workModuleIds)));
            if ($ids === []) {
                return;
            }

            $planningIds = WorkModule::query()
                ->whereIn('id', $ids)
                ->whereNotNull('planning_id')
                ->distinct()
                ->pluck('planning_id')
                ->map(static fn ($id) => (int) $id)
                ->all();

            foreach ($planningIds as $planningId) {
                $planning = Planning::query()->find($planningId);
                if ($planning !== null) {
                    $this->saveSnapshot($planning);
                }
            }
        } catch (\Throwable $e) {
            logger()->error('Planning snapshot failed', [
                'company_id' => null,
                'planning_id' => null,
                'context' => 'work_module_ids_batch',
                'work_module_ids' => array_slice($workModuleIds, 0, 50),
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function mongoConnectionUsable(): bool
    {
        try {
            $connection = PlanningSnapshot::query()->getConnection();

            return method_exists($connection, 'getMongoDB');
        } catch (\Throwable) {
            return false;
        }
    }

    private function ensureIndexes(): void
    {
        if (self::$indexesEnsured) {
            return;
        }

        $connection = PlanningSnapshot::query()->getConnection();
        if (! method_exists($connection, 'getMongoDB')) {
            return;
        }

        try {
            $connection->getMongoDB()->selectCollection('planning_snapshots')->createIndex(
                ['company_id' => 1, 'planning_id' => 1, 'created_at' => -1],
                ['name' => 'planning_snapshots_company_planning_created']
            );
        } catch (\Throwable $e) {
            logger()->error('Planning snapshot failed', [
                'company_id' => null,
                'planning_id' => null,
                'context' => 'ensure_indexes',
                'error' => $e->getMessage(),
            ]);
        }

        self::$indexesEnsured = true;
    }
}
