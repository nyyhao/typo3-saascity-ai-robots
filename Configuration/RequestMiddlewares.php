<?php

declare(strict_types=1);

use SaaSCity\AiRobots\Middleware\AiRobotsMiddleware;

return [
    'frontend' => [
        'saascity/ai-robots' => [
            'target' => AiRobotsMiddleware::class,
            'after' => [
                'typo3/cms-frontend/site',
            ],
            'before' => [
                'typo3/cms-frontend/static-route-resolver',
            ],
        ],
    ],
];
