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
    public function testEveryServiceAuditWriteIsInsideATransaction(): void
    {
        $violations = [];
        $auditedHandlers = 0;

        foreach (self::handlerFiles() as $file) {
            if (str_ends_with(self::path($file), '/Learning/LessonProgressRecorder.php')) {
                continue;
            }

            $source = self::source($file);
            $auditPositions = self::positions($source, 'audit->record');

            if ([] === $auditPositions) {
                continue;
            }

            ++$auditedHandlers;

            $transactionRanges = self::transactionRanges($source);

            if ([] === $transactionRanges) {
                $violations[] = self::path($file).' records audit without a transaction';

                continue;
            }

            foreach ($auditPositions as $position) {
                $inside = false;

                foreach ($transactionRanges as [$start, $end]) {
                    if ($position >= $start && $position <= $end) {
                        $inside = true;

                        break;
                    }
                }

                if (!$inside) {
                    $violations[] = self::path($file).' records audit outside a transaction closure';
                }
            }
        }

        self::assertGreaterThan(0, $auditedHandlers, 'The audit transaction scan found no services.');
        self::assertSame([], $violations, implode("\n", $violations));
    }

    /**
     * @return list<array{0: int, 1: int}>
     */
    private static function transactionRanges(string $source): array
    {
        $ranges = [];
        $offset = 0;

        while (1 === preg_match(
            '/transactional\s*\(\s*(?:static\s+)?function\s*\([^)]*\)[^{]*\{/',
            $source,
            $matches,
            \PREG_OFFSET_CAPTURE,
            $offset,
        )) {
            $match = $matches[0];
            $openPosition = $match[1] + \strlen($match[0]) - 1;

            if ('{' !== $source[$openPosition]) {
                $offset = $match[1] + 1;

                continue;
            }

            $depth = 0;
            $length = \strlen($source);
            $closePosition = null;

            for ($position = $openPosition; $position < $length; ++$position) {
                $character = $source[$position];

                if ('{' === $character) {
                    ++$depth;
                } elseif ('}' === $character) {
                    --$depth;

                    if (0 === $depth) {
                        $closePosition = $position;

                        break;
                    }
                }
            }

            if (null !== $closePosition) {
                $ranges[] = [$openPosition, $closePosition];
            }

            $offset = $match[1] + 1;
        }

        return $ranges;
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

        foreach (Finder::create()->in(self::root().'/src/Service')->files()->name('*.php')->sortByName() as $file) {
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
