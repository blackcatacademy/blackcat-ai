<?php

declare(strict_types=1);

namespace BlackCat\Ai\Telemetry;

final class AiMetrics
{
    /** @var array<string,float> */
    private array $counters = [];
    /** @var array<string,float> */
    private array $gauges = [];

    public function __construct(private readonly ?string $prometheusFile)
    {
    }

    public function increment(string $metric, int $value = 1): void
    {
        $this->counters[$metric] = ($this->counters[$metric] ?? 0.0) + $value;
        $this->flush();
    }

    public function observeDuration(string $metric, float $seconds): void
    {
        $this->gauges[$metric] = $seconds;
        $this->flush();
    }

    private function flush(): void
    {
        if ($this->prometheusFile === null) {
            return;
        }

        $dir = dirname($this->prometheusFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $lines = [];
        foreach ($this->counters as $metric => $value) {
            $lines[] = sprintf('%s %s', $metric, (string)(int)$value);
        }
        foreach ($this->gauges as $metric => $value) {
            $lines[] = sprintf('%s %.5f', $metric, $value);
        }

        file_put_contents($this->prometheusFile, implode("\n", $lines));
    }
}
