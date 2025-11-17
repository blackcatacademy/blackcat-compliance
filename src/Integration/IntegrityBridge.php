<?php

declare(strict_types=1);

namespace BlackCat\Compliance\Integration;

use BlackCat\Integrity\Config\IntegrityConfig;
use BlackCat\Integrity\EvidenceService;
use Throwable;

final class IntegrityBridge
{
    private function __construct(
        private readonly EvidenceService $service,
        private readonly string $type,
    ) {
    }

    public static function boot(?string $configPath, string $type): ?self
    {
        if ($configPath === null) {
            return null;
        }

        $root = IntegrationHelpers::root('blackcat-integrity');
        $autoload = $root . '/src/autoload.php';
        $bootstrap = $root . '/src/bootstrap.php';
        if (!is_file($autoload) || !is_file($bootstrap)) {
            return null;
        }

        require_once $autoload;
        require_once $bootstrap;
        if (!function_exists('blackcat_integrity_register_psr4')) {
            return null;
        }

        try {
            blackcat_integrity_register_psr4();
            $config = IntegrityConfig::fromFile($configPath);
            $service = blackcat_integrity_service($config);
            return new self($service, $type);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function record(array $payload): void
    {
        $this->service->record($this->type, $payload);
    }
}
