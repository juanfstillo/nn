<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use Illuminate\Validation\ValidationException;

final class AssignmentExecutionService
{
    public function start(Assignment $assignment): Assignment
    {
        if ($assignment->status !== Assignment::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => ['The assignment can only be started when it is pending.'],
            ]);
        }

        $assignment->forceFill([
            'status' => Assignment::STATUS_IN_PROGRESS,
            'started_at' => now(),
        ])->save();

        return $assignment->refresh();
    }

    public function complete(Assignment $assignment): Assignment
    {
        if ($assignment->status !== Assignment::STATUS_IN_PROGRESS) {
            throw ValidationException::withMessages([
                'status' => ['The assignment can only be completed when it is in progress.'],
            ]);
        }

        $assignment->forceFill([
            'status' => Assignment::STATUS_COMPLETED,
            'completed_at' => now(),
        ])->save();

        return $assignment->refresh();
    }
}
