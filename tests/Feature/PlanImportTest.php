<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Mongo\PlanImportHistory;
use App\Models\PlanItem;
use App\Models\User;
use App\Models\WorkPlan;
use App\Models\WorkPlanType;
use App\Repositories\Mongo\PlanImportHistoryRepository;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlanImportTest extends TestCase
{
    use RefreshDatabase;

    private PlanImportHistoryRepository $mongoHistory;

    private string $importToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mongoHistory = new PlanImportHistoryRepository;
        $this->mongoHistory->resetIndexFlagForTesting();
        $this->mongoHistory->truncateForTesting();

        $user = User::factory()->create([
            'email' => 'import-tests@example.test',
            'password' => 'secret',
        ]);
        $this->importToken = $user->createToken('import-tests')->plainTextToken;
    }

    /**
     * @return array<string, string>
     */
    private function importAuthHeaders(string $idempotencyKey): array
    {
        return [
            'Authorization' => 'Bearer '.$this->importToken,
            'Idempotency-Key' => $idempotencyKey,
            'Accept' => 'application/json',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function bearerOnlyHeaders(): array
    {
        return [
            'Authorization' => 'Bearer '.$this->importToken,
            'Accept' => 'application/json',
        ];
    }

    private function validPayload(): array
    {
        return [
            'companyName' => 'Import Test Co',
            'sectors' => [
                [
                    'name' => 'Loc Uno',
                    'subsectors' => [
                        [
                            'name' => 'Area Alfa',
                            'tasks' => [
                                [
                                    'name' => 'Tarea uno',
                                    'surface' => 's',
                                    'intensity' => 'low',
                                    'recommendedFrequency' => 1,
                                    'surfaceSize' => 1,
                                    'tiempoPorVez' => 10,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_import_valid_payload_returns_201_and_persists(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-201-'.uniqid('', true);

        $response = $this->postJson('/api/plans/import', $this->validPayload(), $this->importAuthHeaders($key));

        $response->assertStatus(201)
            ->assertJsonPath('data.imported_items_count', 1)
            ->assertJsonPath('data.skipped_items_count', 0)
            ->assertJsonStructure([
                'data' => [
                    'work_plan_id',
                    'source_ingestion_id',
                    'company_id',
                    'imported_items_count',
                    'skipped_items_count',
                    'schema_version',
                ],
            ]);

        $ingestionId = $response->json('data.source_ingestion_id');
        $this->assertNotEmpty($ingestionId);

        $this->assertDatabaseHas('work_plans', [
            'source_ingestion_id' => $ingestionId,
        ]);

        $workPlanId = (int) $response->json('data.work_plan_id');
        $this->assertSame(1, PlanItem::query()->where('work_plan_id', $workPlanId)->count());
        $this->assertSame(
            1,
            DB::table('plan_item_task_configs')
                ->whereIn('plan_item_id', PlanItem::query()->where('work_plan_id', $workPlanId)->pluck('id'))
                ->whereNull('deleted_at')
                ->count(),
        );

        $this->assertTrue(PlanImportHistory::query()->where('idempotency_key', $key)->exists());
    }

    public function test_get_tasks_returns_frequency_and_duration_from_imported_plan_item_configs(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $company = Company::query()->firstOrCreate(['name' => 'Import Test Co']);
        $user = User::factory()->create([
            'email' => 'tasks-catalog-'.uniqid('', true).'@example.test',
            'company_id' => $company->id,
        ]);

        $key = 'idem-tasks-catalog-'.uniqid('', true);
        $this->postJson('/api/plans/import', $this->validPayload(), [
            'Authorization' => 'Bearer '.$user->createToken('tasks-catalog')->plainTextToken,
            'Idempotency-Key' => $key,
            'Accept' => 'application/json',
        ])->assertCreated();

        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonPath('data.0.frecuencia', 1)
            ->assertJsonPath('data.0.tiempoPorVez', 10);
    }

    public function test_import_invalid_schema_returns_422(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-422-schema-'.uniqid('', true);

        $response = $this->postJson('/api/plans/import', [
            'companyName' => 'X',
        ], $this->importAuthHeaders($key));

        $response->assertStatus(422)
            ->assertJsonPath('message', 'JSON Schema validation failed.')
            ->assertJsonStructure(['errors']);

        $this->assertTrue(PlanImportHistory::query()->where('idempotency_key', $key)->exists());
    }

    public function test_import_company_name_whitespace_only_returns_422(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-422-blank-company-'.uniqid('', true);

        $payload = $this->validPayload();
        $payload['companyName'] = '   ';

        $response = $this->postJson('/api/plans/import', $payload, $this->importAuthHeaders($key));

        // TrimStrings middleware collapses whitespace-only to empty string; schema then fails minLength.
        $response->assertStatus(422)
            ->assertJsonPath('message', 'JSON Schema validation failed.');

        $hasCompanyNamePath = collect($response->json('errors') ?? [])
            ->contains(fn (mixed $row): bool => is_array($row)
                && str_contains((string) ($row['path'] ?? ''), 'companyName'));
        $this->assertTrue($hasCompanyNamePath, 'Expected a schema error path mentioning companyName.');

        $this->assertSame(0, WorkPlan::query()->count());
    }

    public function test_import_no_importable_items_returns_422_and_no_work_plan(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-422-items-'.uniqid('', true);

        $response = $this->postJson('/api/plans/import', [
            'companyName' => 'Empty Tasks Co',
            'sectors' => [
                [
                    'name' => 'Loc',
                    'subsectors' => [
                        [
                            'name' => 'Area',
                            'tasks' => [],
                        ],
                    ],
                ],
            ],
        ], $this->importAuthHeaders($key));

        $response->assertStatus(422)
            ->assertJsonPath('message', 'No importable plan items after normalization.');

        $this->assertSame(0, WorkPlan::query()->count());
    }

    public function test_import_skips_tasks_without_name_and_counts_them(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-skip-'.uniqid('', true);

        $payload = $this->validPayload();
        $payload['sectors'][0]['subsectors'][0]['tasks'][] = [
            'name' => '',
            'recommendedFrequency' => 1,
        ];
        $payload['sectors'][0]['subsectors'][0]['tasks'][] = [
            'name' => '   ',
        ];

        $response = $this->postJson('/api/plans/import', $payload, $this->importAuthHeaders($key));

        $response->assertStatus(201)
            ->assertJsonPath('data.imported_items_count', 1)
            ->assertJsonPath('data.skipped_items_count', 2);
    }

    public function test_import_does_not_persist_when_baseline_type_missing(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-missing-type-'.uniqid('', true);

        WorkPlanType::query()->where('slug', 'planner-import')->delete();

        $this->postJson('/api/plans/import', $this->validPayload(), $this->importAuthHeaders($key));

        $this->assertSame(0, WorkPlan::query()->count());
        $this->assertSame(0, PlanItem::query()->count());
    }

    public function test_import_requires_idempotency_key(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $response = $this->postJson('/api/plans/import', $this->validPayload(), $this->bearerOnlyHeaders());

        $response->assertStatus(400)
            ->assertJsonPath('message', 'Idempotency-Key header is required.')
            ->assertJsonPath('errors.0.code', 'MISSING_IDEMPOTENCY_KEY');
    }

    public function test_import_without_token_returns_401(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-no-auth-'.uniqid('', true);

        $response = $this->postJson('/api/plans/import', $this->validPayload(), [
            'Idempotency-Key' => $key,
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_import_replay_same_key_and_body_returns_200_without_duplicating_mysql(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-replay-'.uniqid('', true);
        $payload = $this->validPayload();

        $first = $this->postJson('/api/plans/import', $payload, $this->importAuthHeaders($key));
        $first->assertStatus(201);
        $workPlansAfterFirst = WorkPlan::query()->count();

        $second = $this->postJson('/api/plans/import', $payload, $this->importAuthHeaders($key));
        $second->assertStatus(200);

        $this->assertSame($workPlansAfterFirst, WorkPlan::query()->count());
        $this->assertSame($first->json(), $second->json());
    }

    public function test_import_same_key_different_body_returns_409(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-conflict-'.uniqid('', true);

        $this->postJson('/api/plans/import', $this->validPayload(), $this->importAuthHeaders($key));

        $other = $this->validPayload();
        $other['companyName'] = 'Other Co';

        $response = $this->postJson('/api/plans/import', $other, $this->importAuthHeaders($key));

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.code', 'IDEMPOTENCY_CONFLICT');

        $this->assertSame(1, WorkPlan::query()->count());
    }

    public function test_import_stores_mongo_history_with_checksum_and_ingestion_id(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $key = 'idem-audit-'.uniqid('', true);
        $payload = $this->validPayload();

        $this->postJson('/api/plans/import', $payload, $this->importAuthHeaders($key));

        $doc = PlanImportHistory::query()->where('idempotency_key', $key)->first();
        $this->assertNotNull($doc);
        $this->assertSame(64, strlen($doc->checksum_sha256));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $doc->checksum_sha256);
        $this->assertSame('completed', $doc->status);
        $this->assertTrue($doc->schema_valid);
        $this->assertNotEmpty($doc->source_ingestion_id);
        $this->assertSame($doc->source_ingestion_id, $doc->response_body['data']['source_ingestion_id'] ?? null);
    }
}
