<?php

declare(strict_types=1);

namespace BlackCat\Compliance\Telemetry;

final class MetricsEmitter
{
    /** @var array<string,MetricCounter> */
    private array $counters = [];

    public function __construct(private readonly ?string $prometheusFile)
    {
    }

    public function counter(string $name, array $labels = []): MetricCounter
    {
        $key = $name . ':' . md5(json_encode($labels));
        if (!isset($this->counters[$key])) {
            $this->counters[$key] = new MetricCounter($name, $labels, $this);
        }
        return $this->counters[$key];
    }

    public function flush(): void
    {
        if ($this->prometheusFile === null) {
            return;
        }

        $lines = array_map(static fn (MetricCounter $counter) => $counter->format(), $this->counters);
        if (!is_dir(dirname($this->prometheusFile))) {
            mkdir(dirname($this->prometheusFile), 0777, true);
        }
        file_put_contents($this->prometheusFile, implode("\n", $lines));
    }
}

final class MetricCounter
{
    private int $value = 0;

    public function __construct(
        private readonly string $name,
        private readonly array $labels,
        private readonly MetricsEmitter $emitter
    ) {
    }

    public function inc(int $count = 1): void
    {
        $this->value += $count;
        $this->emitter->flush();
    }

    public function format(): string
    {
        $labels = [];
        foreach ($this->labels as $key => $value) {
            $labels[] = sprintf('%s="%s"', $key, addslashes((string) $value));
        }
        $labelString = $labels ? '{' . implode(',', $labels) . '}' : '';

        return sprintf('%s%s %d', $this->name, $labelString, $this->value);
    }
}
