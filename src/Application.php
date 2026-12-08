<?php

declare(strict_types=1);

namespace Bite\Site;

use LogicException;
use Throwable;
use Tracy\Debugger;
use Tracy\ILogger;

final class Application
{
    public function __construct(
        private readonly string $rootDir,
        private readonly bool $debugMode,
    ) {}

    /**
     * @param class-string<Controller> $controllerClass
     */
    public function run(string $controllerClass): void
    {
        if (!is_subclass_of($controllerClass, Controller::class)) {
            throw new LogicException("Class '$controllerClass' must extend " . Controller::class . '.');
        }

        try {
            $controller = new $controllerClass(Request::fromGlobals(), $this->rootDir);
            $controller->run();

        } catch (Throwable $exception) {
            if ($this->debugMode) {
                throw $exception;               // bluescreen
            }

            Debugger::log($exception, ILogger::EXCEPTION);
            $this->renderServerError();
        }
    }

    private function renderServerError(): void
    {
        if (!headers_sent()) {
            http_response_code(500);
        }

        readfile($this->rootDir . '/pages/error/error500.html');
    }
}