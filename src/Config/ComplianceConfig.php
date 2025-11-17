<?php

declare(strict_types=1);

namespace BlackCat\Compliance\Config;

use InvalidArgumentException;

final class ComplianceConfig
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
            throw new InvalidArgumentException("Compliance config missing: {$path}");
        }

        $data = require $path;
        if (!is_array($data)) {
            throw new InvalidArgumentException('Compliance config must return array');
        }

        $profileEnv = self::loadProfileEnv($data);

        return new self(self::resolve($data, $profileEnv));
    }

    public function checklistDir(): string
    {
        return (string) ($this->payload['checklists_dir'] ?? (__DIR__ . '/../../checklists'));
    }

    public function auditLog(): string
    {
        return (string) ($this->payload['audit_log'] ?? (__DIR__ . '/../../var/audit.ndjson'));
    }

    public function telemetryFile(): ?string
    {
        $file = $this->payload['telemetry']['prometheus_file'] ?? null;
        return $file ? (string) $file : null;
    }

    public function integrityConfig(): ?string
    {
        $config = $this->payload['integrity']['config'] ?? null;
        return $config ? (string) $config : null;
    }

    public function integrityType(): string
    {
        return (string) ($this->payload['integrity']['type'] ?? 'compliance.audit');
    }

    public function messagingTopic(): ?string
    {
        $topic = $this->payload['messaging']['topic'] ?? null;
        return $topic ? (string) $topic : null;
    }

    public function orchestratorWorkflow(): ?string
    {
        $workflow = $this->payload['orchestrator']['workflow'] ?? null;
        return $workflow ? (string) $workflow : null;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function resolve(mixed $value, array $profileEnv): mixed
    {
        if (is_string($value)) {
            if (preg_match('/^\$\{env:([^}]+)}/', $value, $m)) {
                return $profileEnv[$m[1]] ?? getenv($m[1]) ?: '';
            }
            if (preg_match('/^\$\{file:([^}]+)}/', $value, $m)) {
                $path = $m[1];
                return is_file($path) ? trim((string) file_get_contents($path)) : '';
            }
            return $value;
        }

        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $key => $inner) {
                $resolved[$key] = self::resolve($inner, $profileEnv);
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
        $definition = $payload['config_profile'] ?? null;
        if (!is_array($definition)) {
            return [];
        }

        $file = $definition['file'] ?? null;
        if (!is_string($file) || !is_file($file)) {
            return [];
        }

        $targetName = $definition['name'] ?? null;
        $targetEnv = $definition['environment'] ?? null;
        $profiles = self::readProfiles($file);

        foreach ($profiles as $profile) {
            $name = $profile['name'] ?? null;
            $env = $profile['environment'] ?? null;
            if (($targetName && $name === $targetName) || ($targetEnv && $env === $targetEnv)) {
                return $profile['env'] ?? [];
            }
        }

        return [];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function readProfiles(string $file): array
    {
        $autoload = dirname(__DIR__, 3) . '/blackcat-config/src/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists('\\BlackCat\\Config\\Config\\ProfileConfig')) {
            $config = \BlackCat\Config\Config\ProfileConfig::fromFile($file);
            $result = [];
            foreach ($config->profiles() as $profile) {
                $result[] = [
                    'name' => $profile->name(),
                    'environment' => $profile->environment(),
                    'env' => $profile->env(),
                ];
            }

            return $result;
        }

        $payload = require $file;
        return is_array($payload) ? $payload : [];
    }
}
