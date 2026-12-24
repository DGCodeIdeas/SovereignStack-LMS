<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Support\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SovereignStack\Lms\Support\Config\AppConfig;
use Symfony\Component\Yaml\Yaml;

/**
 * @internal
 *
 * @coversNothing
 */
final class ConfigPhpParityTest extends TestCase
{
    private const CONFIG_DIR = '/config';
    private const STAGING_DIR = '/config_php';

    #[DataProvider('configProvider')]
    public function testStagedPhpConfigMatchesYaml(string $yamlFile, string $phpFile): void
    {
        $yamlPath = self::root().self::CONFIG_DIR.'/'.$yamlFile;
        $phpPath = self::root().self::STAGING_DIR.'/'.$phpFile;

        self::assertFileExists($yamlPath);
        self::assertFileExists($phpPath);

        $yaml = Yaml::parseFile($yamlPath);
        self::assertIsArray($yaml);

        $php = require $phpPath;
        self::assertIsArray($php);

        self::assertSame($yaml, $php, sprintf('Staged PHP config rationalization mismatch for %s.', $phpFile));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function configProvider(): iterable
    {
        yield 'doctrine' => ['packages/doctrine.yaml', 'packages/doctrine.php'];

        yield 'doctrine_migrations' => ['packages/doctrine_migrations.yaml', 'packages/doctrine_migrations.php'];

        yield 'framework' => ['packages/framework.yaml', 'packages/framework.php'];

        yield 'mailer' => ['packages/mailer.yaml', 'packages/mailer.php'];

        yield 'messenger' => ['packages/messenger.yaml', 'packages/messenger.php'];

        yield 'monolog' => ['packages/monolog.yaml', 'packages/monolog.php'];

        yield 'security' => ['packages/security.yaml', 'packages/security.php'];

        yield 'twig' => ['packages/twig.yaml', 'packages/twig.php'];

        yield 'services' => ['services.yaml', 'services.php'];

        yield 'services_test' => ['services_test.yaml', 'services_test.php'];

        yield 'routes' => ['routes.yaml', 'routes.php'];

        yield 'problem_probe_route' => ['routes/test/problem_probe.yaml', 'routes/test/problem_probe.php'];
    }

    public function testStagedAppTomlMatchesYamlParameters(): void
    {
        $yaml = Yaml::parseFile(self::root().self::CONFIG_DIR.'/services.yaml');
        self::assertIsArray($yaml);
        self::assertArrayHasKey('parameters', $yaml);
        self::assertIsArray($yaml['parameters']);

        self::assertSame($yaml['parameters'], AppConfig::load(self::root().self::STAGING_DIR.'/app.toml'));
    }

    private static function root(): string
    {
        return \dirname(__DIR__, 4);
    }
}
