<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class ProjectLayoutTest extends TestCase
{
    /** @var list<string> */
    private const APPLICATION_DIRECTORIES = [
        'Command',
        'Controller',
        'Form',
        'Integration',
        'Model',
        'Repository',
        'Security',
        'Service',
        'Support',
    ];

    /** @var array<string, string> */
    private const AUTOLOAD_MAPPINGS = [
        'SovereignStack\Lms\Command\\' => 'Command/',
        'SovereignStack\Lms\Controller\\' => 'Controller/',
        'SovereignStack\Lms\Form\\' => 'Form/',
        'SovereignStack\Lms\Integration\\' => 'Integration/',
        'SovereignStack\Lms\Migrations\\' => 'migrations/',
        'SovereignStack\Lms\Model\\' => 'Model/',
        'SovereignStack\Lms\Repository\\' => 'Repository/',
        'SovereignStack\Lms\Security\\' => 'Security/',
        'SovereignStack\Lms\Service\\' => 'Service/',
        'SovereignStack\Lms\Support\\' => 'Support/',
    ];

    public function testApplicationCodeLivesAtProjectRoot(): void
    {
        foreach (self::APPLICATION_DIRECTORIES as $directory) {
            self::assertDirectoryExists(
                self::root().'/'.$directory,
                sprintf('Application directory "%s" must exist at the project root.', $directory),
            );
        }

        self::assertFileExists(self::root().'/Kernel.php');
        self::assertDirectoryExists(self::root().'/Integration/SStack');
        self::assertDirectoryDoesNotExist(
            self::root().'/src',
            'Application code must live at the project root; src/ must be removed.',
        );
    }

    public function testComposerAutoloadUsesPerDirectoryMappings(): void
    {
        $contents = file_get_contents(self::root().'/composer.json');
        self::assertIsString($contents);

        $composer = json_decode($contents, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);

        $autoload = $composer['autoload'] ?? null;
        self::assertIsArray($autoload);

        $psr4 = $autoload['psr-4'] ?? null;
        self::assertIsArray($psr4);
        self::assertArrayNotHasKey('SovereignStack\Lms\\', $psr4, 'Do not map the entire namespace to the project root.');

        foreach (self::AUTOLOAD_MAPPINGS as $namespace => $directory) {
            self::assertSame($directory, $psr4[$namespace] ?? null, sprintf('Unexpected PSR-4 mapping for "%s".', $namespace));
        }

        $classmap = $autoload['classmap'] ?? null;
        self::assertIsArray($classmap);
        self::assertContains('Kernel.php', $classmap);
    }

    public function testConfigAndToolingDoNotReferenceSrcDirectory(): void
    {
        foreach ([
            'composer.json',
            'config/services.php',
            'config/routes.php',
            'phpunit.xml.dist',
            'phpstan.neon',
            '.php-cs-fixer.php',
        ] as $file) {
            $contents = file_get_contents(self::root().'/'.$file);
            self::assertIsString($contents);
            self::assertStringNotContainsString('src/', $contents, sprintf('"%s" must not reference the removed src/ directory.', $file));
        }
    }

    private static function root(): string
    {
        return \dirname(__DIR__, 2);
    }
}
