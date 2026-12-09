<?php

declare(strict_types=1);

namespace Bite\Site;

/**
 * @mixin Site
 */
trait ToggleMenu
{
    private string $expandCaption = 'Menu';
    private string $collapseCaption = 'Zavřít menu';

    private array $frontToggleMenuData = [];

    public function setToggleMenu(array $data, ?string $expandCaption = null, ?string $collapseCaption = null): static
    {
        $this->frontToggleMenuData = $data;
        if ($expandCaption !== null) {
            $this->expandCaption = $expandCaption;
        }
        if ($collapseCaption !== null) {
            $this->collapseCaption = $collapseCaption;
        }

        return $this;
    }

    public function frontToggleMenu(Slot $slot, bool $toggle, ?bool $collapsed = null, int $indent = 0): string
    {
        [$containerClass, $scrollClass] = match ($slot) {
            Slot::TopMainMenu => ['toggle-menu-top', 'icon-scroll-down'],
            Slot::BottomMainMenu => ['toggle-menu-bottom', 'icon-scroll-up'],
        };

        $collapsed = $toggle && $collapsed;                                     // prevent menu lock
        $bodyClass = $toggle ? null : 'toggle-menu-body-single';
        $currentKey = $this->frontToggleMenuCurrentKey();

        $lines = [];
        $lines[] = '<div class="toggle-menu ' . $containerClass . '"' . ($collapsed ? ' data-collapsed' : '') . '>';

        if ($toggle && $slot === Slot::TopMainMenu) {
            array_push($lines, ...$this->frontToggleMenuToggler());
        }

        $lines[] = '    <nav class="' . $this->frontToggleMenuClass('toggle-menu-body', $bodyClass) . '">';

        foreach ($this->frontToggleMenuItems() as [$segment, $key, $caption, $scroll]) {
            $class = $this->frontToggleMenuClass('nav-button', $key === $currentKey ? 'selected' : null, $scroll ? $scrollClass : null);
            $href = Helper::escape($this->request->basePath . '/' . $segment);
            $lines[] = '        <a class="' . $class . '" href="' . $href . '">' . Helper::escape($caption) . '</a>';
        }

        $lines[] = '    </nav>';

        if ($toggle && $slot === Slot::BottomMainMenu) {
            array_push($lines, ...$this->frontToggleMenuToggler());
        }

        $lines[] = '</div>';

        $pad = str_repeat('    ', $indent);

        return implode("\n" . $pad, $lines) . "\n";
    }

    /**
     * @return list<array{string, string, string, bool}>  [$segment, $key, $caption, $scroll]
     */
    private function frontToggleMenuItems(): array
    {
        $items = [];

        foreach ($this->frontToggleMenuData as $key => $caption) {
            $homeLink = str_starts_with($key, self::HomeKey);

            if (str_starts_with($key, '#') && !$homeLink) {
                $key = $this->frontToggleMenuCurrentKey() . $key;
            }

            $scroll = str_contains($key, '#');
            $segment = str_starts_with($key, self::HomeKey) ? substr($key, strlen(self::HomeKey)) : $key;
            $items[] = [$segment, $key, $caption, $scroll];
        }

        return $items;
    }

    private function frontToggleMenuCurrentKey(): string
    {
        return $this->request->slug === '' ? self::HomeKey : $this->request->slug;
    }

    /**
     * @return list<string>
     */
    private function frontToggleMenuToggler(): array
    {
        return [
            '    <div class="nav-button toggle-menu-toggler toggle-menu-toggler-hidden">',
            '        <span class="caption-expand">' . $this->expandCaption . '</span>',
            '        <span class="caption-collapse">' . $this->collapseCaption . '</span>',
            '        <span class="toggler-icon"></span>',
            '    </div>',
        ];
    }

    private function frontToggleMenuClass(?string ...$classes): string
    {
        return implode(' ', array_filter($classes));
    }
}
