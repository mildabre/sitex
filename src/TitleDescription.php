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

    public function title(): string
    {
        return $this->title ? "<title>" . Helper::escape($this->title) . "</title>\n" : '';
    }

    public function description(): string
    {
        return $this->description ? "<meta name=\"description\" content=\"" . Helper::escape($this->description) . "\" />\n" : '';
    }
}