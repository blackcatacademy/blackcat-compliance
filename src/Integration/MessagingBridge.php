<?php

declare(strict_types=1);

namespace BlackCat\Compliance\Integration;

use BlackCat\Messaging\Config\MessagingConfig;
use BlackCat\Messaging\MessagingManager;
use Throwable;

final class MessagingBridge
{
    private function __construct(
        private readonly MessagingManager $manager,
        private readonly string $topic
    ) {
    }

    public static function boot(?string $topic): ?self
    {
        if ($topic === null) {
            return null;
        }

        $root = IntegrationHelpers::root('blackcat-messaging');
        $src = $root . '/src';
        if (!is_dir($src)) {
            return null;
        }

        IntegrationHelpers::psr4('BlackCat\\Messaging\\', $src);

        try {
            $config = MessagingConfig::fromEnv();
            $manager = MessagingManager::boot($config);
            return new self($manager, $topic);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function publish(array $payload): void
    {
        $this->manager->publish($this->topic, $payload, ['source' => 'blackcat-compliance']);
    }
}
