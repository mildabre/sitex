<?php

declare(strict_types=1);

namespace Bite\Site;

use RuntimeException;

class Helper
{
    public static function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    public static function assertFileExists(string $filepath): void
    {
        if (!is_file($filepath)) {
            throw new RuntimeException("Included file '$filepath' not found.");
        }
    }

    public static function requireFile(Site $site, string $file): string
    {
        $filepath = $site->rootDir . '/' . $file;

        self::assertFileExists($filepath);

        return file_get_contents($filepath);
    }
}