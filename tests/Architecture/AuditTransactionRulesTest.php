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
final class AuditTransactionRulesTest extends TestCase
{
    public function testEveryHandlerAuditWriteIsInsideATransaction(): void
    {
        $violations = [];
        $auditedHandlers = 0;

        foreach (self::handlerFiles() as $file) {
            $source = self::source($file);
            $auditPositions = self::positions($source, 'audit->record');

            if ([] === $auditPositions) {
                continue;
            }

            ++$auditedHandlers;

            $transactionRange = self::transactionRange($source);

            if (null === $transactionRange) {
                $violations[] = self::path($file).' records audit without a transaction';

                continue;
            }

            foreach ($auditPositions as $position) {
                if ($position < $transactionRange[0] || $position > $transactionRange[1]) {
                    $violations[] = self::path($file).' records audit outside the transaction closure';
                }
            }
        }

        self::assertGreaterThan(0, $auditedHandlers, 'The audit transaction scan found no handlers.');
        self::assertSame([], $violations, implode("\n", $violations));
    }

    /**
     * @return null|array{0: int, 1: int}
     */
    private static function transactionRange(string $source): ?array
    {
        if (1 !== preg_match(
            '/transactional\s*\(\s*(?:static\s+)?function\s*\([^)]*\)[^{]*\{/',
            $source,
            $matches,
            \PREG_OFFSET_CAPTURE,
        )) {
            return null;
        }

        $openPosition = $matches[0][1] + \strlen($matches[0][0]) - 1;

        if ('{' !== $source[$openPosition]) {
            return null;
        }

        $depth = 0;

        for ($position = $openPosition, $length = \strlen($source); $position < $length; ++$position) {
            $character = $source[$position];

            if ('{' === $character) {
                ++$depth;
            } elseif ('}' === $character) {
                --$depth;

                if (0 === $depth) {
                    return [$openPosition, $position];
                }
            }
        }

        return null;
    }

    /**
     * @return list<int>
     */
    private static function positions(string $source, string $needle): array
    {
        $positions = [];
        $offset = 0;

        while (false !== ($position = strpos($source, $needle, $offset))) {
            $positions[] = $position;
            $offset = $position + 1;
        }

        return $positions;
    }

    /** @return list<\SplFileInfo> */
    private static function handlerFiles(): array
    {
        $files = [];

        foreach (Finder::create()->in(self::root().'/src')->files()->name('*.php')->path('Application/Handler')->sortByName() as $file) {
            self::assertInstanceOf(\SplFileInfo::class, $file);
            $files[] = $file;
        }

        return $files;
    }

    private static function root(): string
    {
        return \dirname(__DIR__, 2);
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
