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
final class MvcDependencyRulesTest extends TestCase
{
    private const TARGET_DIRECTORIES = [
        'Controller',
        'Model',
        'Service',
        'Repository',
        'Form',
        'Security',
        'Support',
        'Integration/SStack',
    ];

    /** @var list<string> */
    private const PRODUCTION_DIRECTORIES = [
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

    public function testTargetMvcDirectoriesExist(): void
    {
        foreach (self::TARGET_DIRECTORIES as $directory) {
            self::assertDirectoryExists(
                self::root().'/'.$directory,
                sprintf('The MVC target directory "%s" must exist at the project root.', $directory),
            );
        }
    }

    public function testSrcDirectoryIsGone(): void
    {
        self::assertDirectoryDoesNotExist(
            self::root().'/src',
            'Application code must live at the project root; src/ must be removed.',
        );
    }

    public function testNoGlobalLegacyLayerDirectoriesAreIntroduced(): void
    {
        foreach (['Domain', 'Application', 'Infrastructure', 'Presentation'] as $layer) {
            self::assertDirectoryDoesNotExist(
                self::root().'/'.$layer,
                sprintf('Legacy layer "%s" must not be added at the project root.', $layer),
            );
        }
    }

    public function testLegacyLayerTreesAreGone(): void
    {
        foreach ([
            'Shared',
            'Course/Application',
            'Course/Infrastructure',
            'Enrollment/Application',
            'Enrollment/Infrastructure',
            'Identity/Application',
            'Identity/Infrastructure',
            'Learning/Application',
            'Learning/Infrastructure',
            'Organisation/Application',
            'Course/Domain',
            'Course/Application/Handler',
            'Course/Infrastructure/Persistence',
            'Course/Presentation/Controller',
            'Enrollment/Domain',
            'Enrollment/Application/Handler',
            'Enrollment/Infrastructure/Persistence',
            'Enrollment/Presentation/Controller',
            'Identity/Domain',
            'Organisation/Domain',
            'Identity/Application/Handler',
            'Identity/Application/Enum',
            'Identity/Application/Security',
            'Identity/Application/Policy',
            'Identity/Application/Query',
            'Identity/Infrastructure/Persistence',
            'Identity/Presentation/Controller',
            'Learning/Domain',
            'Learning/Infrastructure/Persistence',
            'Organisation/Application/Handler',
            'Organisation/Application/Contract',
            'Organisation/Infrastructure/Persistence',
            'Organisation/Presentation/Controller',
            'Shared/Presentation/Controller',
        ] as $directory) {
            self::assertDirectoryDoesNotExist(
                self::root().'/'.$directory,
                sprintf('Legacy path "%s" must be removed after the model/repository extraction.', $directory),
            );
        }
    }

    public function testLegacyTemplatePathsAreGone(): void
    {
        foreach (['account', 'registration', 'security', 'learn'] as $directory) {
            self::assertDirectoryDoesNotExist(self::root().'/templates/'.$directory);
        }

        foreach (['identity/account', 'identity/registration', 'identity/security', 'learning'] as $directory) {
            self::assertDirectoryExists(self::root().'/templates/'.$directory);
        }

        foreach (self::phpFiles(self::root().'/Controller') as $file) {
            $source = self::source($file);

            foreach ([
                "render('account/",
                "render('registration/",
                "render('security/",
                "render('learn/",
            ] as $legacyRender) {
                self::assertStringNotContainsString(
                    $legacyRender,
                    $source,
                    self::path($file).' still renders a legacy template path.',
                );
            }
        }
    }

    public function testNoDomainArtefactsRemainInProductionCode(): void
    {
        foreach (self::productionFiles() as $file) {
            self::assertStringNotContainsString('Domain', $file->getBasename(), self::path($file).' must not retain Domain naming.');
            self::assertStringNotContainsString('Domain', self::source($file), self::path($file).' must not reference Domain artefacts.');
        }
    }

    public function testCanonicalContractsHaveSingleDefinitions(): void
    {
        foreach ([
            'PermissionCheckerInterface',
            'UserOrganisationsInterface',
            'UserSearchInterface',
            'LearningProgressInterface',
            'LessonProgressRecorderInterface',
            'MembershipCheckerInterface',
        ] as $interface) {
            $definitions = 0;

            foreach (self::productionFiles() as $file) {
                if (str_contains(self::source($file), 'interface '.$interface)) {
                    ++$definitions;
                }
            }

            self::assertSame(1, $definitions, sprintf('Expected exactly one canonical %s definition.', $interface));
        }
    }

    public function testNoSStackOrDglabNamespacesAreImported(): void
    {
        $violations = [];

        foreach (self::productionFiles() as $file) {
            $source = self::source($file);

            foreach ([
                'use SovereignStack\SStack\\',
                'use SovereignStack\Internal',
                'use SovereignStack\Core\\',
                'use SovereignStack\Hub\\',
                'use SovereignStack\Bridge\\',
            ] as $forbidden) {
                if (str_contains($source, $forbidden)) {
                    $violations[] = self::path($file).' imports "'.$forbidden.'"';
                }
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
    }

    public function testDoctrineOrmIsAbsent(): void
    {
        $composer = self::composerArray();
        self::assertArrayNotHasKey('doctrine/orm', self::stringPackages($composer['require'] ?? []));
        self::assertArrayNotHasKey('doctrine/orm', self::stringPackages($composer['require-dev'] ?? []));

        $violations = [];

        foreach (self::productionFiles() as $file) {
            if (str_contains(self::source($file), 'use Doctrine\ORM')) {
                $violations[] = self::path($file);
            }
        }

        self::assertSame([], $violations, 'Doctrine ORM imports: '.implode(', ', $violations));
    }

    public function testModelsRemainFrameworkAndDatabaseFree(): void
    {
        self::assertNoForbiddenPatterns('Model', [
            'use Symfony\\',
            'use Doctrine\\',
            'use Twig\\',
            'getenv(',
            '$_ENV',
            '$_SERVER',
        ]);
    }

    public function testServicesRemainHttpAndViewFree(): void
    {
        self::assertNoForbiddenPatterns('Service', [
            'use Symfony\Component\HttpFoundation',
            'use Symfony\Component\HttpKernel',
            'use Symfony\Component\Routing',
            'use Symfony\Bundle\FrameworkBundle\Controller',
            'use Twig\\',
        ]);
    }

    public function testRepositoriesRemainHttpAndViewFree(): void
    {
        self::assertNoForbiddenPatterns('Repository', [
            'use Symfony\Component\HttpFoundation',
            'use Symfony\Component\HttpKernel',
            'use Symfony\Bundle\FrameworkBundle\Controller',
            'use Twig\\',
        ]);
    }

    public function testControllersDoNotUseDbalOrLegacyRepositories(): void
    {
        $patterns = [
            'use Doctrine\DBAL',
            'use SovereignStack\Lms\Repository\\',
            'use SovereignStack\Lms\Identity\Application\Handler',
        ];

        foreach (['Course', 'Enrollment', 'Identity', 'Learning', 'Organisation'] as $module) {
            $patterns[] = 'use SovereignStack\Lms\\'.$module.'\Domain\Repository';
        }

        self::assertNoForbiddenPatterns('Controller', $patterns);
    }

    public function testMailSendingIsConfinedToServicesAndSupport(): void
    {
        foreach (['Controller', 'Repository'] as $directory) {
            self::assertNoForbiddenPatterns($directory, [
                'use Symfony\Component\Mailer',
                'MailerInterface',
            ]);
        }
    }

    /** @param list<string> $patterns */
    private static function assertNoForbiddenPatterns(string $directory, array $patterns): void
    {
        $violations = [];

        foreach (self::phpFiles(self::root().'/'.$directory) as $file) {
            $source = self::source($file);

            foreach ($patterns as $pattern) {
                if (str_contains($source, $pattern)) {
                    $violations[] = self::path($file).' contains forbidden pattern "'.$pattern.'"';
                }
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
    }

    /** @return list<\SplFileInfo> */
    private static function productionFiles(): array
    {
        $files = [];

        foreach (self::PRODUCTION_DIRECTORIES as $directory) {
            foreach (self::phpFiles(self::root().'/'.$directory) as $file) {
                $files[] = $file;
            }
        }

        $kernel = new \SplFileInfo(self::root().'/Kernel.php');
        self::assertFileExists($kernel->getPathname());
        $files[] = $kernel;

        usort($files, static fn (\SplFileInfo $a, \SplFileInfo $b): int => strcmp($a->getPathname(), $b->getPathname()));

        return $files;
    }

    private static function root(): string
    {
        return \dirname(__DIR__, 2);
    }

    /** @return list<\SplFileInfo> */
    private static function phpFiles(string $directory): array
    {
        $files = [];

        foreach (Finder::create()->in($directory)->files()->name('*.php')->sortByName() as $file) {
            self::assertInstanceOf(\SplFileInfo::class, $file);
            $files[] = $file;
        }

        return $files;
    }

    /** @return array<string, mixed> */
    private static function composerArray(): array
    {
        $path = self::root().'/composer.json';
        $contents = file_get_contents($path);

        if (false === $contents) {
            self::fail(sprintf('Unable to read "%s"', $path));
        }

        $composer = json_decode($contents, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);

        return $composer;
    }

    /**
     * @return array<string, string>
     */
    private static function stringPackages(mixed $packages): array
    {
        self::assertIsArray($packages);

        $result = [];

        foreach ($packages as $name => $constraint) {
            if (\is_string($name) && \is_string($constraint)) {
                $result[$name] = $constraint;
            }
        }

        return $result;
    }

    private static function source(\SplFileInfo $file): string
    {
        $contents = file_get_contents($file->getPathname());

        if (false === $contents) {
            self::fail(sprintf('Unable to read file "%s"', $file->getPathname()));
        }

        return $contents;
    }

    private static function path(\SplFileInfo $file): string
    {
        return str_replace('\\', '/', $file->getPathname());
    }
}
