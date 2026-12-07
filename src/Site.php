<?php

declare(strict_types=1);

namespace Bite\Site;

use LogicException;
use RuntimeException;

abstract class Site
{
    public const string HomeKey = '@home';

    public function __construct(
        public readonly Request $request,
        public readonly string $rootDir,
        public readonly bool $isLocal,
        public readonly bool $debugMode,
    ) {}

    private(set) string|false|null $layoutFile = null;

    protected string $blockHead = '';

    protected string $blockContent = '';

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

        // relativní Location => host z hlavičky se nepoužije (žádný open redirect)
        $path = $this->request->basePath . $slug;
        if ($path === '') {
            $path = '/';
        }

        $this->redirect($path . $this->request->queryString());
    }

    public function renderPage(): void
    {
        $slug = $this->request->slug;
        $pageKey = $slug === '' ? self::HomeKey : $slug;
        $file = $this->rootDir . '/pages/' . $pageKey . '.php';

        if (!$this->request->isValid || $pageKey === '404' || !is_file($file)) {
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

        $host = $this->request->host;
        $wwwDomain = 'www.' . $domain;
        $isProductionDomain = preg_match('/^(.+\.)?' . preg_quote($domain, '/') . '$/i', $host);

        if ($isProductionDomain && $host !== $wwwDomain) {
            // cílová doména je napevno, raw URI je zde bezpečné
            return 'https://' . $wwwDomain . $this->request->uri;
        }

        return null;
    }

    private function getRedirectKey(array $redirectMap): ?string
    {
        $slug = $this->request->slug;

        return array_key_exists($slug, $redirectMap) ? $redirectMap[$slug] : null;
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