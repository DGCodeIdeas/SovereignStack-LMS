<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * @internal
 *
 * @coversNothing
 */
final class ConfigFormatTest extends TestCase
{
    private const REQUIRED_CONFIG_FILES = [
        'config/app.toml',
        'config/services.php',
        'config/services_test.php',
        'config/routes.php',
        'config/routes/test/problem_probe.php',
        'config/packages/doctrine.php',
        'config/packages/doctrine_migrations.php',
        'config/packages/framework.php',
        'config/packages/mailer.php',
        'config/packages/messenger.php',
        'config/packages/monolog.php',
        'config/packages/security.php',
        'config/packages/twig.php',
    ];

    public function testRequiredPhpAndTomlConfigFilesExist(): void
    {
        foreach (self::REQUIRED_CONFIG_FILES as $file) {
            self::assertFileExists(self::root().'/'.$file, sprintf('Required config file "%s" is missing.', $file));
        }

        self::assertDirectoryDoesNotExist(self::root().'/config_php', 'The C2 staging directory must be removed after cutover.');
    }

    public function testNoConfigYamlRemains(): void
    {
        $files = Finder::create()->files()->name(['*.yaml', '*.yml'])->in(self::root().'/config');

        self::assertCount(0, $files, 'No YAML config files may remain under config/.');
    }

    public function testCiWorkflowIsTheOnlyProjectYaml(): void
    {
        $files = [];

        foreach (Finder::create()->files()->name(['*.yaml', '*.yml'])->ignoreDotFiles(false)->ignoreVCS(true)->exclude(['vendor', 'var', 'node_modules', 'meta/external', '.github/ISSUE_TEMPLATE'])->in(self::root())->sortByName() as $file) {
            $files[] = str_replace('\\', '/', $file->getRelativePathname());
        }

        self::assertSame(['.github/workflows/ci.yml'], $files, 'Only the GitHub Actions workflow should remain as project YAML.');
    }

    private static function root(): string
    {
        return \dirname(__DIR__, 2);
    }
}
