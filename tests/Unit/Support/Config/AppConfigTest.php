<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Support\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SovereignStack\Lms\Support\Config\AppConfig;

/**
 * @internal
 *
 * @coversNothing
 */
final class AppConfigTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testLoadsRepositoryAppConfigAndPreservesPlaceholders(): void
    {
        $parameters = AppConfig::load(\dirname(__DIR__, 4).'/config_php/app.toml');

        self::assertSame([
            'app.prototype_event_table' => 'messenger_prototype_events',
            'app.prototype_failure_table' => 'messenger_prototype_failures',
            'app.file_storage_root' => '%kernel.project_dir%/var/storage',
            'app.file_storage_max_bytes' => 10485760,
            'app.base_url' => '%env(APP_BASE_URL)%',
            'app.mail_from' => 'no-reply@sovereignstack.local',
            'app.html_sanitizer_force_https' => true,
        ], $parameters);
    }

    public function testLoadsCustomValuesFromTomlFile(): void
    {
        $path = $this->writeTemp(str_replace(
            ['messenger_prototype_events', '10485760', 'no-reply@sovereignstack.local', 'true'],
            ['custom_events', '2048', 'custom@example.test', 'false'],
            self::validToml(),
        ));

        $parameters = AppConfig::load($path);

        self::assertSame('custom_events', $parameters['app.prototype_event_table']);
        self::assertSame(2048, $parameters['app.file_storage_max_bytes']);
        self::assertSame('custom@example.test', $parameters['app.mail_from']);
        self::assertFalse($parameters['app.html_sanitizer_force_https']);
    }

    public function testRejectsMissingAppTable(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('[app] table');

        AppConfig::load($this->writeTemp("unrelated = \"value\"\n"));
    }

    public function testRejectsNonTableAppValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('[app] table');

        AppConfig::load($this->writeTemp("app = \"not-a-table\"\n"));
    }

    public function testRejectsMissingRequiredKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('app.mail_from');

        $contents = str_replace("mail_from = \"no-reply@sovereignstack.local\"\n", '', self::validToml());
        AppConfig::load($this->writeTemp($contents));
    }

    public function testRejectsUnknownKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('app.unexpected');

        AppConfig::load($this->writeTemp(self::validToml()."unexpected = \"value\"\n"));
    }

    #[DataProvider('wrongTypeProvider')]
    public function testRejectsWrongTypes(string $from, string $to, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        AppConfig::load($this->writeTemp(str_replace($from, $to, self::validToml())));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function wrongTypeProvider(): iterable
    {
        yield 'string field with integer' => [
            'prototype_event_table = "messenger_prototype_events"',
            'prototype_event_table = 123',
            'Application configuration key "app.prototype_event_table" must be a string',
        ];

        yield 'integer field with string' => [
            'file_storage_max_bytes = 10485760',
            'file_storage_max_bytes = "10485760"',
            'Application configuration key "app.file_storage_max_bytes" must be an integer',
        ];

        yield 'boolean field with string' => [
            'html_sanitizer_force_https = true',
            'html_sanitizer_force_https = "true"',
            'Application configuration key "app.html_sanitizer_force_https" must be a boolean',
        ];
    }

    public function testRejectsMalformedToml(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid TOML');

        AppConfig::load($this->writeTemp("[app\n"));
    }

    public function testRejectsUnreadablePath(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unable to read application configuration');

        AppConfig::load(sys_get_temp_dir().'/lms-missing-app-config-'.bin2hex(random_bytes(8)).'.toml');
    }

    private function writeTemp(string $contents): string
    {
        $path = sys_get_temp_dir().'/lms-app-config-'.bin2hex(random_bytes(8)).'.toml';
        self::assertNotFalse(file_put_contents($path, $contents));
        $this->tempFiles[] = $path;

        return $path;
    }

    private static function validToml(): string
    {
        return <<<'TOML'
            [app]
            prototype_event_table = "messenger_prototype_events"
            prototype_failure_table = "messenger_prototype_failures"
            file_storage_root = "%kernel.project_dir%/var/storage"
            file_storage_max_bytes = 10485760
            base_url = "%env(APP_BASE_URL)%"
            mail_from = "no-reply@sovereignstack.local"
            html_sanitizer_force_https = true

            TOML;
    }
}
