<?php

declare(strict_types=1);

namespace Bite\Site;

/**
 * @mixin Site
 */
trait Analytics
{
    public function analytics(string $file): string
    {
        $filepath = $this->rootDir . $file;

        Helper::assertFileExists($this, $filepath);

        if (!$this->isLocal) {
            return file_get_contents($filepath);
        }

        return "<!--  (analytics)  -->";
    }
}