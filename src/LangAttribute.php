<?php

declare(strict_types=1);

namespace Bite\Site;

use LogicException;

/**
 * @mixin Site
 */
trait LangAttribute
{
    private(set) string $lang = '';

    public function setLang(string $lang): static
    {
        if (!in_array($lang, ['cs', 'en', 'de'])) {
            throw new LogicException("Invalid argument \$lang.");
        }
        $this->lang = $lang;

        return $this;
    }

    public function langAttribute(): string
    {
        return $this->lang ? " lang=\"$this->lang\"" : '';
    }
}