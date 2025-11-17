<?php

declare(strict_types=1);

namespace BlackCat\Ai\Integration;

final class OrchestratorBridge
{
    public function __construct(
        private readonly string $manifestDir,
        private readonly string $workflow
    ) {
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function dispatch(string $reason, array $payload = []): string
    {
        if (!is_dir($this->manifestDir)) {
            mkdir($this->manifestDir, 0775, true);
        }

        $manifest = [
            'workflow' => $this->workflow,
            'reason' => $reason,
            'created_at' => date(DATE_ATOM),
            'payload' => $payload,
        ];

        $file = rtrim($this->manifestDir, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . sprintf('workflow_%s_%s.json', date('Ymd_His'), bin2hex(random_bytes(4)));

        file_put_contents($file, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $file;
    }
}
