<?php

declare(strict_types=1);

namespace BlackCat\Compliance\Integration;

use BlackCat\Orchestrator\Config\OrchestratorConfig;
use BlackCat\Orchestrator\Orchestrator;
use Throwable;

final class OrchestratorBridge
{
    private function __construct(private readonly Orchestrator $orchestrator, private readonly string $workflow)
    {
    }

    public static function boot(?string $workflow): ?self
    {
        if ($workflow === null) {
            return null;
        }

        $root = IntegrationHelpers::root('blackcat-orchestrator');
        $autoload = $root . '/src/autoload.php';
        if (!is_file($autoload)) {
            return null;
        }

        require_once $autoload;
        IntegrationHelpers::psr4('BlackCat\\Orchestrator\\', $root . '/src');

        try {
            $configPath = $root . '/config/example.orchestrator.php';
            $config = is_file($configPath)
                ? OrchestratorConfig::fromFile($configPath)
                : OrchestratorConfig::fromArray(['workflows' => []]);
            return new self(Orchestrator::boot($config), $workflow);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function dispatch(array $payload): ?string
    {
        return $this->orchestrator->dispatch($this->workflow, $payload);
    }
}
