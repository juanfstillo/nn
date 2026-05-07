<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Operator;
use App\Models\User;
use App\Models\WorkModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkModuleOperationalDomainTest extends TestCase
{
    use RefreshDatabase;

    public function test_planning_work_module_requires_functional_name_and_allows_only_duration_four_or_eight(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'W',
            'date_from' => '2026-05-01',
            'date_to' => '2026-05-07',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'scheduled_date' => '2026-05-02',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertUnprocessable();

        $r4 = $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Cuatro horas',
            'scheduled_date' => '2026-05-02',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated();
        $r4->assertJsonPath('data.operator_id', null);
        $r4->assertJsonPath('data.functional_name', 'Cuatro horas');

        $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Ocho horas',
            'scheduled_date' => '2026-05-03',
            'duration_hours' => WorkModule::DURATION_EIGHT_HOURS,
        ])->assertCreated()->assertJsonPath('data.duration_hours', WorkModule::DURATION_EIGHT_HOURS);

        $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Invalid duration',
            'scheduled_date' => '2026-05-04',
            'duration_hours' => 6,
        ])->assertUnprocessable();
    }

    public function test_patch_work_module_updates_functional_name_and_full_reflects_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'P',
            'date_from' => '2026-06-01',
            'date_to' => '2026-06-07',
        ])->assertCreated()->json('data.id');

        $operator = Operator::query()->create([
            'company_id' => $user->company_id,
            'name' => 'Op',
            'email' => 'wm-op@example.test',
            'dni' => 'WM-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $mid = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Nombre inicial',
            'scheduled_date' => '2026-06-02',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/work-modules/{$mid}", [
            'functional_name' => 'Nombre actualizado',
        ])->assertOk()->assertJsonPath('data.functional_name', 'Nombre actualizado');

        $this->getJson("/api/plannings/{$planningId}/full")
            ->assertOk()
            ->assertJsonPath('data.work_modules.0.functional_name', 'Nombre actualizado');
    }

    public function test_planning_full_exposes_null_functional_name_for_legacy_row(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Legacy',
            'date_from' => '2026-07-01',
            'date_to' => '2026-07-07',
        ])->assertCreated()->json('data.id');

        $mid = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Temporal',
            'scheduled_date' => '2026-07-02',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        DB::table('work_modules')->where('id', $mid)->update(['functional_name' => null]);

        $this->getJson("/api/plannings/{$planningId}/full")
            ->assertOk()
            ->assertJsonPath('data.work_modules.0.functional_name', null);
    }
}
