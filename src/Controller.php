<?php

declare(strict_types=1);

namespace Bite\Site;

use LogicException;
use Throwable;

abstract class Controller
{
    protected ?string $canonicalDomain = null;

    /**
     * @var array<string, string> slug => target (Site::HomeKey, '' or slug)
     */
    protected array $redirectMap = [];

    protected readonly bool $isProduction;     // exactly domain or www.domain; staging, subdomains and localhost are not production

    final public function __construct(
        protected readonly Request $request,
        protected readonly string $rootDir,
        private readonly string $error404Template,
    ) {
        $domain = $this->canonicalDomain;

        $this->isProduction = $domain !== null
            && in_array($request->host, [$domain, 'www.' . $domain], true);
    }

    abstract protected function createSite(): Site;     // create and configure template context (layout, lang, menu, ...).

    final public function run(): void
    {
        if ($this->request->method !== 'GET' && $this->request->method !== 'HEAD') {
            $this->methodNotAllowed();
            return;
        }

        $this->canonicalize();
        $this->redirectByMap();

        $site = $this->createSite();
        $file = $this->resolvePageFile();

        if ($file === null) {
            http_response_code(404);
            $file = $this->error404Template;
        }

        try {
            $this->render($site, $file);

        } catch (NotFoundException) {
            $this->render($site, $this->error404Template);
        }
    }

    private function methodNotAllowed(): void
    {
        http_response_code(405);
        header('Allow: GET, HEAD');
        header('Content-Type: text/plain; charset=utf-8');
        echo '405 Method Not Allowed';
    }

    private function canonicalize(): void
    {
        $wwwDomain = 'www.' . $this->canonicalDomain;

        if (!$this->isProduction || $this->request->host === $wwwDomain) {
            return;
        }

        $this->redirect('https://' . $wwwDomain . $this->request->uri);     // target domain is fixed, raw URI is safe here
    }

    private function redirectByMap(): void          // intentionally omits check Request::$isValid
    {
        $slug = $this->request->slug;

        if (!array_key_exists($slug, $this->redirectMap)) {
            return;
        }

        $key = $this->redirectMap[$slug];

        $target = match ($key) {
            Site::HomeKey => '/',
            '' => '',
            default => '/' . $key
        };

        $path = $this->request->basePath . $target;     // relative Location, guard against open redirect
        if ($path === '') {
            $path = '/';
        }

        $this->redirect($path . $this->request->queryString());
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url, response_code: $this->isProduction ? 301 : 302);
        exit;
    }

    private function resolvePageFile(): ?string
    {
        if (!$this->request->isValid) {
            return null;
        }

        $pageKey = $this->request->slug === '' ? Site::HomeKey : $this->request->slug;
        $file = $this->rootDir . '/pages/' . $pageKey . '.php';

        return $pageKey !== '404' && is_file($file) ? $file : null;
    }

    private function render(Site $site, string $file): void
    {
        [$content, $head] = $this->parseBlocks(self::capture($file, $site), $file);
        $site->attachBlocks($content, $head);

        $layoutFile = $site->layoutFile;

        if ($layoutFile === null) {
            throw new LogicException("Layout file not set, call \$site->setLayoutFile() in createSite() or in page template.");
        }

        if ($layoutFile === false) {
            if ($head !== '') {
                throw new LogicException("Page template with layout set false cannot contain block '#head'.");
            }

            echo $content;
            return;
        }

        echo self::capture($layoutFile, $site);
    }

    private static function capture(string $__file, Site $site): string
    {
        ob_start();

        try {
            (static function () use ($__file, $site): void {
                include $__file;
            })();

        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }

    /**
     * @return array{string, string} [content, head]
     */
    private function parseBlocks(string $code, string $file): array
    {
        $parts = preg_split('~<!--\s*#([\w-]+)\s*-->~', $code, -1, PREG_SPLIT_DELIM_CAPTURE);

        $content = trim(array_shift($parts));

        if ($parts === []) {
            return [$content, ''];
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

        return [$content, trim($body)];
    }
}