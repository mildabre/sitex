<?php

declare(strict_types=1);

namespace Bite\Site;


use RuntimeException;

/**
 * @mixin Site
 */
trait Analytics
{
    public function analytics(string $file): string
    {
        $filepath = $this->rootDir . $file;

        if ($this->debugMode && !is_file($filepath)) {
            throw new RuntimeException("Analytics file '$filepath' not found.");
        }

        if (!$this->isLocal) {
            return file_get_contents($filepath);
        }

        return "<!--  (analytics)  -->";
    }
}