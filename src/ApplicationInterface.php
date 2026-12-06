<?php

declare(strict_types=1);

namespace Bite\Site;

interface ApplicationInterface
{
    public function run(string $rootDir, bool $isLocal, bool $debugMode): void;
}