<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Models\Company;
use App\Models\WorkPlan;
use App\Models\WorkPlanType;

final class WorkPlanRepository
{
    public function createWithIngestion(
        Company $company,
        WorkPlanType $type,
        string $name,
        string $sourceIngestionId,
        ?string $sourceDocumentId = null,
        ?string $sourceSnapshotId = null,
    ): WorkPlan {
        return WorkPlan::query()->create([
            'company_id' => $company->id,
            'work_plan_type_id' => $type->id,
            'name' => $name,
            'source_ingestion_id' => $sourceIngestionId,
            'source_document_id' => $sourceDocumentId,
            'source_snapshot_id' => $sourceSnapshotId,
        ]);
    }
}
