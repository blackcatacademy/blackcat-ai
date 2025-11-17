<?php

declare(strict_types=1);

namespace BlackCat\Ai\Config;

use InvalidArgumentException;

final class AiConfig
{
    /** @var array<string,mixed> */
    private array $payload;

    private function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path)) {
            throw new InvalidArgumentException("AI config missing: {$path}");
        }

        $data = require $path;
        if (!is_array($data)) {
            throw new InvalidArgumentException('AI config must return array');
        }

        $profileEnv = self::loadProfileEnv($data);
        $resolved = self::resolve($data, $profileEnv);
        return new self($resolved);
    }

    public function storageDir(): string
    {
        return (string)($this->payload['storage']['dir'] ?? (__DIR__ . '/../../var/embeddings'));
    }

    public function telemetryFile(): ?string
    {
        $file = $this->payload['telemetry']['prometheus_file'] ?? null;
        return $file ? (string)$file : null;
    }

    /**
     * @return array<int,string>
     */
    public function sourceDirectories(): array
    {
        $sources = $this->payload['embeddings']['sources'] ?? [];
        if (!is_array($sources)) {
            return [];
        }

        return array_values(array_filter(array_map(static fn ($value): string => (string)$value, $sources)));
    }

    /**
     * @return array<int,string>
     */
    public function allowedExtensions(): array
    {
        $configured = $this->payload['embeddings']['extensions'] ?? ['md', 'txt'];
        if (!is_array($configured)) {
            return ['md', 'txt'];
        }

        return array_values(array_unique(array_map(static fn ($ext): string => strtolower((string)$ext), $configured)));
    }

    public function databaseDsn(): string
    {
        return (string)($this->payload['database']['dsn'] ?? '');
    }

    public function databaseTable(): string
    {
        return (string)($this->payload['database']['table'] ?? 'ai_embeddings');
    }

    public function authIssuer(): string
    {
        return (string)($this->payload['auth']['issuer'] ?? 'blackcat-auth');
    }

    public function authToken(): string
    {
        return (string)($this->payload['auth']['token'] ?? '');
    }

    public function signingKey(): string
    {
        return (string)($this->payload['crypto']['signing_key'] ?? '');
    }

    public function messagingTopic(): string
    {
        return (string)($this->payload['messaging']['topic'] ?? 'ai.embeddings.events');
    }

    public function orchestratorWorkflow(): string
    {
        return (string)($this->payload['orchestrator']['workflow'] ?? 'ai.embeddings.refresh');
    }

    public function orchestratorManifestDir(): string
    {
        return (string)($this->payload['orchestrator']['manifest_dir'] ?? ($this->storageDir() . '/workflows'));
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function resolve(mixed $value, array $profileEnv): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^\$\{env:([^}]+)}/', $value, $match)) {
                $key = $match[1];
                return $profileEnv[$key] ?? getenv($key) ?? '';
            }
            if (preg_match('/^\$\{file:([^}]+)}/', $value, $match)) {
                $file = $match[1];
                return is_file($file) ? trim((string)file_get_contents($file)) : '';
            }
            return $value;
        }

        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $k => $inner) {
                $resolved[$k] = self::resolve($inner, $profileEnv);
            }
            return $resolved;
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,string>
     */
    private static function loadProfileEnv(array $payload): array
    {
        $profile = $payload['config_profile'] ?? null;
        if (!is_array($profile)) {
            return [];
        }

        $file = $profile['file'] ?? null;
        if (!is_string($file) || !is_file($file)) {
            return [];
        }

        $targetEnv = $profile['environment'] ?? null;
        $targetName = $profile['name'] ?? null;

        $autoload = dirname(__DIR__, 3) . '/blackcat-config/src/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\\BlackCat\\Config\\Config\\ProfileConfig')) {
            $profiles = \BlackCat\Config\Config\ProfileConfig::fromFile($file)->profiles();
            foreach ($profiles as $configProfile) {
                $matchesName = $targetName && method_exists($configProfile, 'name') && $configProfile->name() === $targetName;
                $matchesEnv = $targetEnv && method_exists($configProfile, 'environment') && $configProfile->environment() === $targetEnv;
                if ($matchesName || $matchesEnv) {
                    return method_exists($configProfile, 'env') ? $configProfile->env() : [];
                }
            }
        }

        $raw = require $file;
        if (!is_array($raw)) {
            return [];
        }

        foreach ($raw as $candidate) {
            $matchesName = $targetName && ($candidate['name'] ?? null) === $targetName;
            $matchesEnv = $targetEnv && ($candidate['environment'] ?? null) === $targetEnv;
            if ($matchesName || $matchesEnv) {
                $env = $candidate['env'] ?? [];
                return is_array($env) ? $env : [];
            }
        }

        return [];
    }
}
