<?php

declare(strict_types=1);

namespace Bite\Site;

/**
 * @mixin Site
 */
trait SideNavMenu
{
    private array $menuData;

    public function setSideNavMenu(array $menuData): static
    {
        $this->menuData = $menuData;

        return $this;
    }

    public function sideMenuItems(int $indentCount = 0): string
    {
        $html = "";

        $indent = str_repeat("\t", $indentCount);

        foreach ($this->menuData as $key => $caption) {

            if ($caption === "MENU_SPACER") {
                $html .= "\n\n" . $indent . "<li class='menu-spacer'>&nbsp;</li>\n";

            } else {
                $slug = $key === self::HomeKey ? '' : $key;
                $selected = $this->request->slug === $slug ? " class='selected'" : '';
                $href = $this->request->basePath . '/' . $slug;
                $html .= "\n" . $indent . "<li$selected><a href='$href'>$caption</a></li>";
            }
        }

        $html .= "\n\n";

        return $html;
    }
}