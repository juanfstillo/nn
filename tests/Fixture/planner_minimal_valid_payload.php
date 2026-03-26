<?php

declare(strict_types=1);

/**
 * Minimal Planner-like payload for unit tests (no filesystem).
 *
 * @return array<string, mixed>
 */
return [
    'companyName' => 'Demo Co',
    'sectors' => [
        [
            'name' => 'Loc A',
            'subsectors' => [
                [
                    'name' => 'Area 1',
                    'tasks' => [
                        [
                            'name' => 'Tarea X',
                            'surface' => 'S1',
                            'intensity' => 'low',
                            'recommendedFrequency' => 7,
                            'surfaceSize' => 10,
                            'tiempoPorVez' => 100,
                        ],
                    ],
                ],
            ],
        ],
    ],
];
