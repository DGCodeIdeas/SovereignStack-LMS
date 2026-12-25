<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Config;

use Internal\Toml\Toml;

final class AppConfig
{
    /**
     * @var array<string, array{key: string, type: 'bool'|'int'|'string'}>
     */
    private const FIELDS = [
        'app.prototype_event_table' => ['key' => 'prototype_event_table', 'type' => 'string'],
        'app.prototype_failure_table' => ['key' => 'prototype_failure_table', 'type' => 'string'],
        'app.file_storage_root' => ['key' => 'file_storage_root', 'type' => 'string'],
        'app.file_storage_max_bytes' => ['key' => 'file_storage_max_bytes', 'type' => 'int'],
        'app.base_url' => ['key' => 'base_url', 'type' => 'string'],
        'app.mail_from' => ['key' => 'mail_from', 'type' => 'string'],
        'app.html_sanitizer_force_https' => ['key' => 'html_sanitizer_force_https', 'type' => 'bool'],
    ];

    /**
     * Parse and validate an application TOML configuration file.
     *
     * @return array<string, bool|int|string> map of app.* parameter names to values
     */
    public static function load(string $path): array
    {
        $contents = @file_get_contents($path);

        if (false === $contents) {
            throw new \RuntimeException(sprintf('Unable to read application configuration "%s".', $path));
        }

        try {
            $parsed = Toml::parseToArray($contents);
        } catch (\Throwable $exception) {
            throw new \RuntimeException(
                sprintf('Invalid TOML in application configuration "%s": %s', $path, $exception->getMessage()),
                0,
                $exception,
            );
        }

        return self::fromArray($parsed);
    }

    /**
     * @param array<string, mixed> $parsed
     *
     * @return array<string, bool|int|string> map of app.* parameter names to values
     */
    public static function fromArray(array $parsed): array
    {
        $app = $parsed['app'] ?? null;

        if (!\is_array($app)) {
            throw new \InvalidArgumentException('Application configuration must contain an [app] table.');
        }

        $knownKeys = array_map(static fn (array $field): string => $field['key'], self::FIELDS);

        foreach (array_keys($app) as $key) {
            if (!\in_array((string) $key, $knownKeys, true)) {
                throw new \InvalidArgumentException(sprintf('Unknown application configuration key "app.%s".', (string) $key));
            }
        }

        $parameters = [];

        foreach (self::FIELDS as $parameter => $field) {
            $key = $field['key'];

            if (!\array_key_exists($key, $app)) {
                throw new \InvalidArgumentException(sprintf('Missing required application configuration key "app.%s".', $key));
            }

            $value = $app[$key];

            if ('string' === $field['type']) {
                if (!\is_string($value)) {
                    throw new \InvalidArgumentException(sprintf(
                        'Application configuration key "app.%s" must be a string, got %s.',
                        $key,
                        get_debug_type($value),
                    ));
                }

                $parameters[$parameter] = $value;

                continue;
            }

            if ('int' === $field['type']) {
                if (!\is_int($value)) {
                    throw new \InvalidArgumentException(sprintf(
                        'Application configuration key "app.%s" must be an integer, got %s.',
                        $key,
                        get_debug_type($value),
                    ));
                }

                $parameters[$parameter] = $value;

                continue;
            }

            if (!\is_bool($value)) {
                throw new \InvalidArgumentException(sprintf(
                    'Application configuration key "app.%s" must be a boolean, got %s.',
                    $key,
                    get_debug_type($value),
                ));
            }

            $parameters[$parameter] = $value;
        }

        return $parameters;
    }
}
