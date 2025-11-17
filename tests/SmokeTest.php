<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use BlackCat\Ai\Config\AiConfig;
use BlackCat\Ai\Runtime\EmbeddingManager;
use RuntimeException;

putenv('BLACKCAT_DATABASE_DSN=pgsql://localhost/blackcat_ai_dev');
putenv('BLACKCAT_AI_SIGNING_KEY=demo-signing-key');

$config = AiConfig::fromFile(__DIR__ . '/../config/example.ai.php');
$manager = EmbeddingManager::boot($config);

$embeddings = $manager->build(__DIR__ . '/../docs', 'docs');
if ($embeddings === []) {
    throw new RuntimeException('Smoke test failed: no embeddings created.');
}

$health = $manager->health();
if (($health['healthy'] ?? false) !== true) {
    throw new RuntimeException('Smoke test failed: health check failed');
}

$manifest = $manager->dispatchWorkflow('smoke-test');
if (!is_file($manifest)) {
    throw new RuntimeException('Smoke test failed: workflow manifest not created');
}

echo "blackcat-ai smoke test ok\n";
