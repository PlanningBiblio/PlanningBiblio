<?php

namespace App\Tests\CodingStandards;

use PHPUnit\Framework\TestCase;

/**
 * AJAX requests must declare dataType "json" and be answered in JSON:
 * an HTML page returned instead of the response (error page, page returned
 * by a reverse proxy) then goes to the error callback instead of being taken
 * for the expected result (see CONTRIBUTING.md, "AJAX requests").
 */
class AjaxJsonTest extends TestCase
{
    /**
     * jQuery shorthands which cannot declare dataType "json" with an error callback
     */
    private const SHORTHANDS = '/(?:\$|jQuery)\.(?:get|post|getJSON)\(|\.load\(\s*(?:url\(|["\'`])/';

    private const DATA_TYPE_JSON = '/\bdataType\s*:\s*["\']json["\']/';

    private const DIRECTORIES = [
        'templates' => '/\.twig$/',
        'public/js' => '/(?<!\.min)\.js$/',
    ];

    public function testAjaxRequestsDeclareJson(): void
    {
        $root = dirname(__DIR__, 2);
        $violations = [];

        foreach ($this->files($root) as $path => $content) {
            foreach ($this->ajaxCalls($content) as $offset => $options) {
                if (!preg_match(self::DATA_TYPE_JSON, $options)) {
                    $violations[] = sprintf('%s:%d: $.ajax() without dataType "json"', $path, $this->line($content, $offset));
                }
            }

            if (preg_match_all(self::SHORTHANDS, $content, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$match, $offset]) {
                    $violations[] = sprintf('%s:%d: %s use $.ajax() with dataType "json"', $path, $this->line($content, $offset), $match);
                }
            }
        }

        $this->assertSame([], $violations, "AJAX requests must declare dataType \"json\":\n" . implode("\n", $violations));
    }

    /**
     * Files of the checked directories: [relative path => content]
     */
    private function files(string $root): \Generator
    {
        foreach (self::DIRECTORIES as $directory => $fileName) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$directory", \FilesystemIterator::SKIP_DOTS));

            foreach ($files as $file) {
                if (preg_match($fileName, $file->getFilename())) {
                    yield substr($file->getPathname(), strlen($root) + 1) => file_get_contents($file->getPathname());
                }
            }
        }
    }

    /**
     * Options of the $.ajax({...}) calls: [offset => options]
     */
    private function ajaxCalls(string $content): array
    {
        $calls = [];
        preg_match_all('/\$\.ajax\(\s*\{/', $content, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[0] as [$match, $offset]) {
            $start = $offset + strlen($match);
            $depth = 1;
            $end = $start;

            while ($depth > 0 && $end < strlen($content)) {
                $depth += ['{' => 1, '}' => -1][$content[$end]] ?? 0;
                $end++;
            }

            $calls[$offset] = substr($content, $start, $end - $start);
        }

        return $calls;
    }

    private function line(string $content, int $offset): int
    {
        return substr_count($content, "\n", 0, $offset) + 1;
    }
}
