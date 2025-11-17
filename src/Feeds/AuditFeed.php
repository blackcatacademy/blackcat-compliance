<?php
declare(strict_types=1);

namespace BlackCat\Compliance\Feeds;

final class AuditFeed
{
    public function __construct(private readonly string $path)
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new \RuntimeException("Unable to create audit directory: {$dir}");
        }
    }

    /**
     * @param array<string,mixed> $context
     */
    public function record(string $action, array $context): array
    {
        $entry = [
            'action' => $action,
            'context' => $context,
            'timestamp' => time(),
            'id' => bin2hex(random_bytes(8)),
        ];
        file_put_contents($this->path, json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND);
        return $entry;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function all(): array
    {
        if (!is_file($this->path)) {
            return [];
        }

        $entries = [];
        foreach (file($this->path, FILE_IGNORE_NEW_LINES) as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }

        return $entries;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function tail(int $limit = 20): array
    {
        $entries = $this->all();
        return array_slice($entries, -$limit);
    }
}
