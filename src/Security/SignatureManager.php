<?php

declare(strict_types=1);

namespace BlackCat\Ai\Security;

final class SignatureManager
{
    public function __construct(private readonly string $key)
    {
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function sign(array $payload): string
    {
        $normalized = $this->normalize($payload);
        return hash_hmac('sha256', $normalized, $this->key ?: 'blackcat-ai');
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function verify(array $payload, string $signature): bool
    {
        return hash_equals($this->sign($payload), $signature);
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function normalize(array $payload): string
    {
        unset($payload['signature']);
        ksort($payload);
        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }
}
