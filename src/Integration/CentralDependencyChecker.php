<?php

declare(strict_types=1);

namespace BlackCat\Ai\Integration;

final class CentralDependencyChecker
{
    /**
     * @return array<string,array<string,mixed>>
     */
    public function run(): array
    {
        $root = dirname(__DIR__, 3);
        $deps = [
            'database' => $root . '/blackcat-database/src/Manifest.php',
            'crypto' => $root . '/blackcat-crypto/src/Manifest.php',
            'auth' => $root . '/blackcat-auth/src/Manifest.php',
            'messaging' => $root . '/blackcat-messaging/src/Manifest.php',
            'orchestrator' => $root . '/blackcat-orchestrator/src/Manifest.php',
        ];

        $report = [];
        foreach ($deps as $name => $path) {
            $report[$name] = [
                'path' => $path,
                'present' => is_file($path),
            ];
        }

        return $report;
    }
}
