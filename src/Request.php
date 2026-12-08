<?php

declare(strict_types=1);

namespace Bite\Site;

final class Request
{
    private const string SlugPattern = '~^(?:[a-z0-9-]+(?:/[a-z0-9-]+)*)?$~';   // segments: a-z0-9-, separated by single '/', NO trailing /,  NO dots => no ../
    private const string HostPattern = '~^[a-z0-9.-]+(?::\d{1,5})?$~';
    private const string ParamNamePattern = '~^[a-zA-Z0-9_-]{1,64}$~';
    private const int MaxParamLength = 1000;

    /**
     * @param array<string, string> $query
     */
    private function __construct(
        public readonly string $method,         // 'GET', 'HEAD', …
        public readonly string $protocol,       // 'https://'
        public readonly string $host,           // valid host, or ''
        public readonly string $uri,            // raw REQUEST_URI
        public readonly string $basePath,       // '' or '/sub'
        public readonly string $path,           // '/about-us'
        public readonly string $slug,           // 'about-us'
        private readonly array $query,          // public read via queryString()
        public readonly bool $isValid,
    ) {}

    public static function fromGlobals(?array $server = null): self
    {
        $server ??= $_SERVER;

        $method = strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET'));

        $protocol = (!empty($server['HTTPS']) && $server['HTTPS'] !== 'off') ? 'https://' : 'http://';

        $host = strtolower((string) ($server['HTTP_HOST'] ?? ''));
        $hostValid = (bool) preg_match(self::HostPattern, $host);
        if (!$hostValid) {
            $host = '';
        }

        $uri = (string) ($server['REQUEST_URI'] ?? '/');
        $urlPath = parse_url($uri, PHP_URL_PATH);
        $rawQuery = parse_url($uri, PHP_URL_QUERY);

        $basePath = rtrim(dirname((string) ($server['SCRIPT_NAME'] ?? '/')), '/\\');


        $rest = is_string($urlPath) && str_starts_with($urlPath, $basePath)             // '/subway' cannot go through as basePath '/sub' + 'way'
            ? substr($urlPath, strlen($basePath))
            : null;
        $pathValid = $rest !== null && ($rest === '' || str_starts_with($rest, '/'));

        $path = $pathValid && $rest !== '' ? $rest : '/';
        $slug = substr($path, 1);                           // slice just one '/', '//x' remains invalid

        $pathValid = $pathValid && preg_match(self::SlugPattern, $slug);

        return new self(
            method: $method,
            protocol: $protocol,
            host: $host,
            uri: $uri,
            basePath: $basePath,
            path: $path,
            slug: $slug,
            query: self::filterQuery(is_string($rawQuery) ? $rawQuery : ''),
            isValid: $hostValid && $pathValid,
        );
    }

    public function queryString(): string                   // '?utm_source=x&gclid=y' or '' – just to pass if redirect
    {
        return $this->query === [] ? '' : '?' . http_build_query($this->query);
    }

    /**
     * @return array<string, string>
     */
    private static function filterQuery(string $rawQuery): array
    {
        $query = [];

        foreach (explode('&', $rawQuery) as $pair) {
            if ($pair === '') {
                continue;
            }

            [$name, $value] = explode('=', $pair, 2) + [1 => ''];
            $name = urldecode($name);
            $value = urldecode($value);

            if (
                !preg_match(self::ParamNamePattern, $name)   // a.b, 'a b', foo[] - silently throw away
                || strlen($value) > self::MaxParamLength
                || !mb_check_encoding($value, 'UTF-8')
                || preg_match('~[\x00-\x1F\x7F]~', $value)
            ) {
                continue;                                    // silently throw away the whole parameter
            }

            $query[$name] = $value;                          // duplicate name, last wins
        }

        return $query;
    }
}