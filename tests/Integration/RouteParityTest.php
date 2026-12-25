<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;

/**
 * @internal
 *
 * @coversNothing
 */
final class RouteParityTest extends KernelTestCase
{
    public function testDocumentedRoutesMatchTheRouter(): void
    {
        self::bootKernel();
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);

        $path = \dirname(__DIR__, 2).'/meta/docs/migration-baseline/routes.csv';
        $contents = file_get_contents($path);
        self::assertIsString($contents);

        $lines = explode("\n", trim($contents));
        $header = str_getcsv((string) array_shift($lines), ',', '"', '\\');
        self::assertSame(['controller_current', 'controller_target', 'methods', 'path', 'route_name'], $header);

        $rows = [];

        foreach ($lines as $line) {
            $cells = str_getcsv($line, ',', '"', '\\');
            self::assertCount(\count($header), $cells);

            $row = array_combine($header, $cells);
            self::assertIsArray($row);
            $rows[] = $row;
        }

        self::assertCount(49, $rows);
        $collection = $router->getRouteCollection();

        foreach ($rows as $row) {
            $name = (string) $row['route_name'];
            $route = $collection->get($name);
            self::assertNotNull($route, sprintf('Route "%s" is missing.', $name));
            self::assertSame($row['path'], $route->getPath(), sprintf('Path mismatch for "%s".', $name));

            $expectedMethods = 'ANY' === $row['methods'] ? [] : explode('|', (string) $row['methods']);
            $actualMethods = $route->getMethods();
            sort($expectedMethods);
            sort($actualMethods);
            self::assertSame($expectedMethods, $actualMethods, sprintf('Method mismatch for "%s".', $name));
        }
    }
}
