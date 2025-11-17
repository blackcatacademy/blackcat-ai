<?php

declare(strict_types=1);

return [
    'config_profile' => [
        'file' => dirname(__DIR__) . '/../blackcat-config/config/profiles.php',
        'environment' => 'development',
    ],
    'storage' => [
        'dir' => __DIR__ . '/../var/embeddings',
    ],
    'telemetry' => [
        'prometheus_file' => __DIR__ . '/../var/metrics.prom',
    ],
    'embeddings' => [
        'sources' => [
            __DIR__ . '/../docs',
        ],
        'extensions' => ['md', 'txt'],
    ],
    'database' => [
        'dsn' => '${env:BLACKCAT_DATABASE_DSN}',
        'table' => 'ai_embeddings',
    ],
    'auth' => [
        'issuer' => 'blackcat-auth',
        'token' => sprintf('${file:%s}', __DIR__ . '/../secrets/example-auth-token.txt'),
    ],
    'crypto' => [
        'signing_key' => '${env:BLACKCAT_AI_SIGNING_KEY}',
    ],
    'messaging' => [
        'topic' => 'ai.embeddings.events',
    ],
    'orchestrator' => [
        'workflow' => 'ai.embeddings.refresh',
        'manifest_dir' => __DIR__ . '/../var/workflows',
    ],
];
