<?php

declare(strict_types=1);

namespace Bite\Site;

use LogicException;
use RuntimeException;

abstract class Site
{
    public const string HomeKey = '@home';

    public function __construct(
        public readonly string $rootDir,
        public readonly bool $isLocal,
        public readonly bool $debugMode,
    ) {}

    private(set) string $host;
    private(set) string $protocol;
    private(set) string $uri;
    private(set) string $urlPath;
    private(set) ?string $urlQuery;
    private(set) string $basePath;
    private(set) string $path;
    private(set) string $slug;

    private(set) string|false|null $layoutFile = null;

    protected string $blockHead = '';

    protected string $blockContent = '';

    private bool $badRequest = false;

    public function setLayoutFile(false|string|null $file): void
    {
        if ($file === null || $file === '') {
            throw new LogicException("Layout file '$file' must be non-empty string or false.");
        }
        if (is_string($file) && !is_file($file)) {
            throw new RuntimeException("Layout file '$file' not found.");
        }
        $this->layoutFile = $file;
    }

    public function initialize(): void
    {
        $this->parseUrl();

        $this->badRequest = !preg_match('~^[a-z0-9-]*$~', $this->slug);
    }

    public function canonicalize(?string $domain = null): void
    {
        if ($domain === null) {
            return;
        }

        $url = $this->getCanonicalUrl($domain);

        if ($url !== null) {
            $this->redirect($url);
        }
    }

    public function redirectByMap(?array $redirectMap = null): void
    {
        if ($redirectMap === null) {
            return;
        }

        $key = $this->getRedirectKey($redirectMap);

        if ($key === null) {
            return;
        }

        $slug = match ($key) {
            self::HomeKey => '/',
            '' => '',
            default => '/' . $key
        };

        $urlQuery = $this->urlQuery ? '?' . $this->urlQuery : '';

        $url = $this->protocol . $this->host . $this->basePath . $slug . $urlQuery;
        $this->redirect($url);
    }

    public function renderPage(): void
    {
        $pageKey = $this->slug === '' ? self::HomeKey : $this->slug;
        $file = $this->rootDir . '/pages/' . $pageKey . '.php';

        if ($this->badRequest || $pageKey === '404' || !is_file($file)) {
            $this->render404Page();
        }

        $this->renderTemplate($file);
    }

    public function blockHead(): string
    {
        return $this->blockHead;
    }

    public function blockContent(): string
    {
        return $this->blockContent;
    }

    private function getCanonicalUrl(string $domain): ?string
    {
        if ($this->isLocal) {
            return null;
        }

        $wwwDomain  = 'www.' . $domain;
        $isProductionDomain = preg_match('/^(.+\.)?' . preg_quote($domain, '/') . '$/i', $this->host);

        if ($isProductionDomain && $this->host !== $wwwDomain) {
            return 'https://' . $wwwDomain . $this->uri;
        }

        return null;
    }

    private function parseUrl(): void
    {
        $this->host = $_SERVER['HTTP_HOST'] ?? '';
        $this->protocol = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://';
        $this->uri = $_SERVER['REQUEST_URI'];
        $this->urlPath = parse_url($this->uri, PHP_URL_PATH) ?: '/';
        $this->urlQuery = parse_url($this->uri, PHP_URL_QUERY) ?: null;
        $this->basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        $this->path = substr($this->urlPath, strlen($this->basePath));
        $this->slug = ltrim($this->path, '/');
    }

    private function getRedirectKey(array $redirectMap): ?string
    {
        return array_key_exists($this->slug, $redirectMap) ? $redirectMap[$this->slug] : null;
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url, response_code: $this->isLocal ? 302 : 301);
        exit;
    }

    private function renderTemplate(string $file): void
    {
        if ($this->layoutFile === null) {
            throw new LogicException("Layout file not set.");
        }

        $this->parseBlocks($file);

        if ($this->layoutFile === false) {
            if ($this->blockHead) {
                throw new LogicException("Page template with layout set false cannot contain block '#head'.");
            }

            echo $this->blockContent;
            return;
        }

        $site = $this;
        include $this->layoutFile;
    }

    private function render404Page(): never
    {
        http_response_code(404);
        $this->renderTemplate($this->rootDir . '/pages/404.php');
        exit;
    }

    private function parseBlocks(string $file): void
    {
        $site = $this;
        ob_start();
        include $file;
        $code = ob_get_clean();

        $parts = preg_split('~<!--\s*#([\w-]+)\s*-->~', $code, -1, PREG_SPLIT_DELIM_CAPTURE);

        $this->blockContent = trim(array_shift($parts));
        $this->blockHead = '';

        if ($parts === []) {
            return;
        }

        if (count($parts) > 2) {
            throw new LogicException("Only one block marker '#head' is allowed in file $file.");
        }

        [$name, $body] = $parts;

        if ($name === 'content') {
            throw new LogicException("Block marker '#content' must not be used in file $file, content is everything before '#head'.");
        }
        if ($name !== 'head') {
            throw new LogicException("Invalid block marker '#$name' in file $file, only '#head' is allowed.");
        }

        $this->blockHead = trim($body);
    }
}