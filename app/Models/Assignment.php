<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assignment extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_BULK = 'bulk';

    public const PERIODICITY_WEEKLY = 'weekly';

    public const PERIODICITY_BIWEEKLY = 'biweekly';

    public const PERIODICITY_MONTHLY = 'monthly';

    /** @var list<string> */
    public const PERIODICITY_TYPES = [
        self::PERIODICITY_WEEKLY,
        self::PERIODICITY_BIWEEKLY,
        self::PERIODICITY_MONTHLY,
    ];

    /**
     * Valor de periodicidad para API/snapshots: alinea con duplicate-week (null/desconocido → weekly).
     */
    public static function normalizedPeriodicityForApi(?string $raw): string
    {
        if ($raw === null || $raw === '') {
            return self::PERIODICITY_WEEKLY;
        }

        return in_array($raw, self::PERIODICITY_TYPES, true)
            ? $raw
            : self::PERIODICITY_WEEKLY;
    }

    protected $fillable = [
        'company_id',
        'work_module_id',
        'position',
        'scheduled_date',
        'task_id',
        'sub_task_id',
        'frecuencia',
        'duration_seconds',
        'source',
        'periodicity_type',
        'color_hex',
        'operator_id',
        'status',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'position' => 'integer',
        'frecuencia' => 'integer',
        'duration_seconds' => 'integer',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'source' => self::SOURCE_MANUAL,
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function workModule(): BelongsTo
    {
        return $this->belongsTo(WorkModule::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function subTask(): BelongsTo
    {
        return $this->belongsTo(SubTask::class, 'sub_task_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
