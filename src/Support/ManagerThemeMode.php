<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Support;

/**
 * Reads the manager theme the way core's ManagerTheme::getThemeStyle() does, so eMCP's own
 * manager pages match the rest of the manager.
 */
final class ManagerThemeMode
{
    private const MODES = ['', 'lightness', 'light', 'dark', 'darkness'];

    /**
     * The manager's theme style: the manager's own switch (cookie), then the site setting, then 'dark'.
     *
     * @param  array<string, mixed>  $cookies
     */
    public static function style(array $cookies, int $systemMode): string
    {
        // Evolution renamed the cookie from MODX_themeMode to EVO_themeMode in 3.5.5.
        foreach (['EVO_themeMode', 'MODX_themeMode'] as $name) {
            $mode = is_numeric($cookies[$name] ?? null) ? (int)$cookies[$name] : 0;
            if ($mode > 0 && isset(self::MODES[$mode])) {
                return self::MODES[$mode];
            }
        }

        if ($systemMode > 0 && isset(self::MODES[$systemMode])) {
            return self::MODES[$systemMode];
        }

        return 'dark';
    }

    /**
     * True when page content is dark. Since Evolution 3.6 the "dark" style darkens only the
     * header and the tree and keeps pages light; only "darkness" gives dark pages.
     */
    public static function isDarkPage(string $style, string $coreVersion): bool
    {
        if ($style === 'darkness') {
            return true;
        }

        return $style === 'dark'
            && !($coreVersion !== '' && version_compare($coreVersion, '3.6.0-dev', '>='));
    }
}
