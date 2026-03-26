<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Models\SubTask;
use App\Models\Task;

final class SubTaskRepository
{
    public function findOrCreateByNameForTask(Task $task, string $name): SubTask
    {
        $existing = SubTask::query()
            ->where('name', $name)
            ->whereHas('tasks', static function ($query) use ($task): void {
                $query->where('tasks.id', $task->id);
            })
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $subTask = SubTask::query()->create(['name' => $name]);
        $task->subTasks()->attach($subTask->id);

        return $subTask;
    }
}
