<?php

declare(strict_types=1);

namespace Bite\Site;

use LogicException;
use Throwable;
use Tracy\Debugger;
use Tracy\ILogger;

final class Application
{
    private string $error500File = '';
    private string $error400Template = '';

    public function __construct(
        private readonly string $rootDir,
        private readonly bool $debugMode,
    ) {}

    public function setError500File(string $file): self
    {
        $this->error500File = $this->rootDir . $file;
        return $this;
    }

    public function setError400Template(string $file): self
    {
        $this->error400Template = $this->rootDir . $file;
        return $this;
    }

    /**
     * @param class-string<Controller> $controllerClass
     */
    final public function run(string $controllerClass): void
    {
        if ($this->debugMode) {
            if (!is_file($this->error400Template)) {
                throw new LogicException("Error400 template file '$this->error400Template' not found.");
            }
            if (!is_file($this->error500File)) {
                throw new LogicException("Error500 file '$this->error500File' not found.");
            }
        }

        if (!is_subclass_of($controllerClass, Controller::class)) {
            throw new LogicException("Class '$controllerClass' must extend " . Controller::class . '.');
        }

        try {
            $controller = new $controllerClass(Request::fromGlobals(), $this->rootDir, $this->error400Template);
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

        readfile($this->error500File);
    }
}