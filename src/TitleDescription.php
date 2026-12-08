<?php

declare(strict_types=1);

namespace Bite\Site;

/**
 * @mixin Site
 */
trait TitleDescription
{
    public string $title = '';
    public string $description = '';

    abstract protected function defaultTitle(): string;

    public function title(): string
    {
        return Helper::escape($this->title ?: $this->defaultTitle());
    }

    public function descriptionTag(): string
    {
        return $this->description ? "<meta name=\"description\" content=\"" . Helper::escape($this->description) . "\">\n" : '';
    }
}