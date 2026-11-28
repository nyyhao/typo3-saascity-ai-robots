<?php

declare(strict_types=1);

$EM_CONF[$_EXTKEY] = [
    'title' => 'SaaSCity AI Robots.txt Manager',
    'description' => 'PSR-15 frontend middleware for TYPO3 v12/v13 serving clean AI crawler robots.txt directives (GPTBot, OAI-SearchBot, ClaudeBot, PerplexityBot, Google-Extended, CCBot).',
    'category' => 'fe',
    'author' => 'SaaSCity',
    'author_email' => 'hello@saascity.io',
    'author_company' => 'SaaSCity',
    'state' => 'stable',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '12.4.0-13.4.99',
            'php' => '8.1.0-8.4.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
