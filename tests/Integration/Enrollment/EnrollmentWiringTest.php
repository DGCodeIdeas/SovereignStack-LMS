<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Integration\Enrollment;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Container\ContainerInterface;
use SovereignStack\Lms\Service\Enrollment\EnrollmentService;
use SovereignStack\Lms\Service\Learning\LearningService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class EnrollmentWiringTest extends KernelTestCase
{
    /**
     * @param class-string $service
     */
    #[DataProvider('serviceProvider')]
    public function testServiceIsFullyWired(string $service): void
    {
        self::bootKernel();

        $container = self::getContainer();
        self::assertInstanceOf(ContainerInterface::class, $container);
        self::assertInstanceOf($service, $container->get($service));
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function serviceProvider(): iterable
    {
        yield 'enrollment' => [EnrollmentService::class];

        yield 'learning' => [LearningService::class];
    }
}
