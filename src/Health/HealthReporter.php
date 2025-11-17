<?php

declare(strict_types=1);

namespace BlackCat\Ai\Health;

use BlackCat\Ai\Config\AiConfig;
use BlackCat\Ai\Integration\CentralDependencyChecker;
use BlackCat\Ai\Security\SignatureManager;

final class HealthReporter
{
    public function __construct(
        private readonly AiConfig $config,
        private readonly CentralDependencyChecker $checker,
        private readonly SignatureManager $signer
    ) {
    }

    /**
     * @return array<string,mixed>
     */
    public function run(): array
    {
        $checks = [
            'storage_dir' => is_dir($this->config->storageDir()) || @mkdir($this->config->storageDir(), 0775, true),
            'telemetry_file' => $this->ensureTelemetry(),
            'database_dsn' => $this->config->databaseDsn() !== '',
            'auth_token' => $this->config->authToken() !== '',
            'signing_key' => $this->config->signingKey() !== '',
            'messaging_topic' => $this->config->messagingTopic() !== '',
        ];
        $checks['dependencies'] = $this->checker->run();

        $sample = ['id' => 'health-check', 'tag' => 'health', 'vector' => [0.1]];
        $checks['signature_self_test'] = $this->signer->verify($sample, $this->signer->sign($sample));

        $healthy = $checks['signature_self_test'] === true;
        foreach ($checks as $key => $value) {
            if ($key === 'dependencies') {
                foreach ($value as $dependency) {
                    if (empty($dependency['present'])) {
                        $healthy = false;
                    }
                }
                continue;
            }

            if ($key === 'signature_self_test') {
                continue;
            }

            if ($value !== true) {
                $healthy = false;
            }
        }

        return [
            'healthy' => $healthy,
            'checks' => $checks,
        ];
    }

    private function ensureTelemetry(): bool
    {
        $file = $this->config->telemetryFile();
        if ($file === null) {
            return true;
        }

        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        if (is_file($file)) {
            return is_writable($file);
        }

        return is_writable($dir);
    }
}
