<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class DesignTokensTest extends TestCase
{
    /** @var list<string> */
    private const M3_COLOR_ROLES = [
        'primary', 'on-primary', 'primary-container', 'on-primary-container',
        'secondary', 'on-secondary', 'secondary-container', 'on-secondary-container',
        'tertiary', 'on-tertiary', 'tertiary-container', 'on-tertiary-container',
        'error', 'on-error', 'error-container', 'on-error-container',
        'surface', 'on-surface', 'surface-variant', 'on-surface-variant',
        'surface-dim', 'surface-bright',
        'surface-container-lowest', 'surface-container-low', 'surface-container',
        'surface-container-high', 'surface-container-highest',
        'outline', 'outline-variant', 'shadow', 'scrim',
        'inverse-surface', 'inverse-on-surface', 'inverse-primary',
        'background', 'on-background', 'surface-tint',
    ];

    /** @var list<string> */
    private const SEMANTIC_ROLES = [
        'm3-color-success', 'm3-color-on-success', 'm3-color-success-container', 'm3-color-on-success-container',
        'm3-color-warning', 'm3-color-on-warning', 'm3-color-warning-container', 'm3-color-on-warning-container',
        'm3-color-info', 'm3-color-on-info', 'm3-color-info-container', 'm3-color-on-info-container',
    ];

    /** @var list<array{string, string, float}> */
    private const CONTRAST_PAIRS = [
        ['md-sys-color-primary', 'md-sys-color-on-primary', 4.5],
        ['md-sys-color-primary-container', 'md-sys-color-on-primary-container', 4.5],
        ['md-sys-color-secondary', 'md-sys-color-on-secondary', 4.5],
        ['md-sys-color-secondary-container', 'md-sys-color-on-secondary-container', 4.5],
        ['md-sys-color-tertiary', 'md-sys-color-on-tertiary', 4.5],
        ['md-sys-color-tertiary-container', 'md-sys-color-on-tertiary-container', 4.5],
        ['md-sys-color-error', 'md-sys-color-on-error', 4.5],
        ['md-sys-color-error-container', 'md-sys-color-on-error-container', 4.5],
        ['md-sys-color-surface', 'md-sys-color-on-surface', 4.5],
        ['md-sys-color-surface-variant', 'md-sys-color-on-surface-variant', 4.5],
        ['md-sys-color-surface-container', 'md-sys-color-on-surface', 4.5],
        ['md-sys-color-inverse-surface', 'md-sys-color-inverse-on-surface', 4.5],
        ['md-sys-color-background', 'md-sys-color-on-background', 4.5],
        ['md-sys-color-outline', 'md-sys-color-surface', 3.0],
        ['m3-color-success', 'm3-color-on-success', 4.5],
        ['m3-color-success-container', 'm3-color-on-success-container', 4.5],
        ['m3-color-warning', 'm3-color-on-warning', 4.5],
        ['m3-color-warning-container', 'm3-color-on-warning-container', 4.5],
        ['m3-color-info', 'm3-color-on-info', 4.5],
        ['m3-color-info-container', 'm3-color-on-info-container', 4.5],
    ];

    public function testRequiredTokensAreDefinedInLightAndDarkBlocks(): void
    {
        [$light, $dark] = self::tokenBlocks();

        $required = array_merge(
            array_map(static fn (string $role): string => 'md-sys-color-'.$role, self::M3_COLOR_ROLES),
            self::SEMANTIC_ROLES,
        );

        foreach ($required as $token) {
            self::assertArrayHasKey('--'.$token, $light, sprintf('Light token --%s is missing.', $token));
            self::assertArrayHasKey('--'.$token, $dark, sprintf('Dark token --%s is missing.', $token));
            self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $light['--'.$token]);
            self::assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $dark['--'.$token]);
        }

        foreach ([
            '--md-sys-typescale-body-large-size',
            '--md-sys-shape-corner-medium',
            '--md-sys-motion-duration-short3',
            '--md-sys-elevation-level1',
            '--md-sys-state-hover-state-layer-opacity',
            '--m3-space-4',
        ] as $token) {
            self::assertArrayHasKey($token, $light, sprintf('Required foundation token %s is missing.', $token));
        }
    }

    public function testTokenBlocksHaveNoDuplicateCustomProperties(): void
    {
        [$light, $dark] = self::tokenBlocks();

        foreach (['light' => $light, 'dark' => $dark] as $scheme => $tokens) {
            foreach ($tokens as $name => $value) {
                self::assertNotSame('', $value, sprintf('Empty token %s in %s.', $name, $scheme));
            }
        }

        $allCss = self::asset('css/tokens.css');
        $mediaOffset = strpos($allCss, '@media (prefers-color-scheme: dark)');
        self::assertIsInt($mediaOffset);

        $lightCss = substr($allCss, 0, $mediaOffset);
        $darkCss = substr($allCss, $mediaOffset);

        foreach ([$lightCss, $darkCss] as $block) {
            preg_match_all('/(--[a-z0-9-]+)\s*:/i', $block, $matches);

            $names = $matches[1];

            self::assertSame($names, array_values(array_unique($names)), 'A CSS custom property is defined more than once in a theme block.');
        }
    }

    public function testContrastPairsMeetWcagAaInLightAndDark(): void
    {
        [$light, $dark] = self::tokenBlocks();

        foreach (['light' => $light, 'dark' => $dark] as $scheme => $tokens) {
            foreach (self::CONTRAST_PAIRS as [$foreground, $background, $minimum]) {
                $ratio = self::contrastRatio(
                    $tokens['--'.$foreground] ?? self::fail(sprintf('Missing --%s in %s.', $foreground, $scheme)),
                    $tokens['--'.$background] ?? self::fail(sprintf('Missing --%s in %s.', $background, $scheme)),
                );

                self::assertGreaterThanOrEqual(
                    $minimum,
                    $ratio,
                    sprintf('%s %s/%s contrast %.2f is below %.1f.', $scheme, $foreground, $background, $ratio, $minimum),
                );
            }
        }
    }

    public function testSelfHostedAssetsArePresentAndLocal(): void
    {
        foreach ([
            'css/tokens.css',
            'css/base.css',
            'css/components.css',
            'css/material-symbols.css',
            'fonts/roboto/roboto-latin-variable.woff2',
            'fonts/roboto/OFL.txt',
            'fonts/material-symbols/material-symbols-rounded.woff2',
            'fonts/material-symbols/LICENSE.txt',
        ] as $file) {
            $path = self::publicRoot().'/assets/'.$file;
            self::assertFileExists($path, sprintf('UI asset %s is missing.', $file));
            self::assertGreaterThan(0, filesize($path), sprintf('UI asset %s is empty.', $file));
        }

        // Guard against accidentally committing the full 5.2 MB icon font or a large unsubsetted Roboto.
        self::assertLessThan(200_000, filesize(self::publicRoot().'/assets/fonts/material-symbols/material-symbols-rounded.woff2'));
        self::assertLessThan(150_000, filesize(self::publicRoot().'/assets/fonts/roboto/roboto-latin-variable.woff2'));
    }

    public function testBaseTemplateLinksMaterialAssetsAndSkipLink(): void
    {
        $template = self::source(self::root().'/templates/base.html.twig');

        foreach ([
            '/assets/css/tokens.css',
            '/assets/css/material-symbols.css',
            '/assets/css/base.css',
            '/assets/css/components.css',
            'prefers-color-scheme: dark',
            'class="m3-skip-link"',
            'href="#main-content"',
            'id="main-content"',
            "role=\"{{ is_alert ? 'alert' : 'status' }}\"",
        ] as $needle) {
            self::assertStringContainsString($needle, $template, sprintf('base.html.twig must contain "%s".', $needle));
        }

        self::assertStringNotContainsString('/assets/app.css', $template, 'base.html.twig must no longer load legacy app.css.');
    }

    public function testComponentCssUsesTokensOnly(): void
    {
        $css = self::asset('css/components.css');
        self::assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,8}\b/i', $css, 'components.css must reference M3 tokens, not raw hex colors.');
    }

    public function testNoExternalFontOrCdnReferences(): void
    {
        $sources = [self::source(self::root().'/templates/base.html.twig')];

        foreach (glob(self::publicRoot().'/assets/css/*.css') ?: [] as $path) {
            $sources[] = self::source($path);
        }

        foreach ($sources as $source) {
            foreach (['fonts.googleapis.com', 'fonts.gstatic.com', 'cdn.jsdelivr.net', 'unpkg.com', 'cdnjs.cloudflare.com'] as $external) {
                self::assertStringNotContainsString($external, $source);
            }
        }
    }

    /**
     * @return array{array<string, string>, array<string, string>}
     */
    private static function tokenBlocks(): array
    {
        $css = self::asset('css/tokens.css');
        $mediaOffset = strpos($css, '@media (prefers-color-scheme: dark)');
        self::assertIsInt($mediaOffset, 'Dark-scheme token block is missing.');

        return [
            self::parseCustomProperties(substr($css, 0, $mediaOffset)),
            self::parseCustomProperties(substr($css, $mediaOffset)),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function parseCustomProperties(string $css): array
    {
        preg_match_all('/(--[a-z0-9-]+)\s*:\s*([^;]+);/i', $css, $matches, \PREG_SET_ORDER);

        $tokens = [];

        foreach ($matches as $match) {
            $tokens[$match[1]] = trim($match[2]);
        }

        return $tokens;
    }

    private static function contrastRatio(string $foreground, string $background): float
    {
        $foregroundLuminance = self::relativeLuminance($foreground);
        $backgroundLuminance = self::relativeLuminance($background);
        $lighter = max($foregroundLuminance, $backgroundLuminance);
        $darker = min($foregroundLuminance, $backgroundLuminance);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private static function relativeLuminance(string $hex): float
    {
        $hex = ltrim($hex, '#');

        if (6 !== strlen($hex)) {
            self::fail(sprintf('Expected 6-digit hex color, got "%s".', $hex));
        }

        $channels = [];

        foreach ([0, 2, 4] as $offset) {
            $value = hexdec(substr($hex, $offset, 2)) / 255;
            $channels[] = $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    private static function asset(string $path): string
    {
        return self::source(self::publicRoot().'/assets/'.$path);
    }

    private static function source(string $path): string
    {
        $contents = file_get_contents($path);

        if (false === $contents) {
            self::fail(sprintf('Unable to read "%s".', $path));
        }

        return $contents;
    }

    private static function publicRoot(): string
    {
        return self::root().'/public';
    }

    private static function root(): string
    {
        return \dirname(__DIR__, 2);
    }
}
