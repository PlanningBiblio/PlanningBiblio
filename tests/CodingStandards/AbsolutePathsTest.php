<?php

namespace App\Tests\CodingStandards;

use PHPUnit\Framework\TestCase;

/**
 * Links, forms, redirections and AJAX requests must not use absolute paths ("/agent"):
 * they break when Planno is served under a subdirectory (https://example.org/planno/).
 * Use asset() or path() in Twig, url() in JavaScript (see CONTRIBUTING.md, "URLs").
 */
class AbsolutePathsTest extends TestCase
{
    /**
     * Patterns of absolute paths: a quote followed by "/" and a letter
     * ("//cdn.example.org" and "/>" are not matched)
     */
    private const PATTERNS = [
        'HTML attribute' => '/\b(?:href|action|src)\s*=\s*["\']\/[a-z]/i',
        'Navigation' => '/\blocation(?:\.href)?\s*=\s*["\'`]\/[a-z]/i',
        'Navigation method' => '/\blocation\.(?:assign|replace)\(\s*["\'`]\/[a-z]/i',
        'Link set in JavaScript' => '/\.href\s*=\s*["\'`]\/[a-z]/i',
        'jQuery load()' => '/\.load\(\s*["\'`]\/[a-z]/i',
        'AJAX url option' => '/\burl\s*:\s*["\'`]\/[a-z]/i',
        'reload() with a path' => '/\blocation\.reload\(\s*["\'`]/',
    ];

    private const DIRECTORIES = [
        'templates' => '/\.twig$/',
        'public/js' => '/(?<!\.min)\.js$/',
    ];

    public function testNoAbsolutePaths(): void
    {
        $root = dirname(__DIR__, 2);
        $violations = [];

        foreach (self::DIRECTORIES as $directory => $fileName) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$directory", \FilesystemIterator::SKIP_DOTS));

            foreach ($files as $file) {
                if (!preg_match($fileName, $file->getFilename())) {
                    continue;
                }

                foreach (file($file->getPathname()) as $number => $line) {
                    foreach (self::PATTERNS as $label => $pattern) {
                        if (preg_match($pattern, $line)) {
                            $path = substr($file->getPathname(), strlen($root) + 1);
                            $violations[] = sprintf('%s:%d (%s): %s', $path, $number + 1, $label, trim($line));
                        }
                    }
                }
            }
        }

        $this->assertSame([], $violations, "Absolute paths found. Use asset() or path() in Twig, url() in JavaScript:\n" . implode("\n", $violations));
    }
}
