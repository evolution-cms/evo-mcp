<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Support/ManagerThemeMode.php';

use EvolutionCMS\eMCP\Support\ManagerThemeMode;

function assertSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
    }
}

// The cookie the manager writes since Evolution 3.5.5, then the older name, then the site setting, then core's default.
assertSame('lightness', ManagerThemeMode::style(['EVO_themeMode' => '1'], 4), 'The manager switch overrides the site setting');
assertSame('light', ManagerThemeMode::style(['EVO_themeMode' => '2', 'MODX_themeMode' => '4'], 0), 'EVO_themeMode wins over MODX_themeMode');
assertSame('darkness', ManagerThemeMode::style(['MODX_themeMode' => '4'], 0), 'MODX_themeMode is read when EVO_themeMode is missing');
assertSame('darkness', ManagerThemeMode::style([], 4), 'Without a cookie the site setting applies');
assertSame('light', ManagerThemeMode::style(['EVO_themeMode' => '9'], 2), 'An out-of-range cookie falls back to the site setting');
assertSame('dark', ManagerThemeMode::style([], 0), 'Without a cookie or setting core defaults to dark');

// Since 3.6 "dark" darkens only the header and the tree.
assertSame(false, ManagerThemeMode::isDarkPage('dark', '3.6.0'), 'Mode dark keeps pages light on 3.6');
assertSame(true, ManagerThemeMode::isDarkPage('darkness', '3.6.0'), 'Mode darkness gives dark pages on 3.6');
assertSame(true, ManagerThemeMode::isDarkPage('dark', '3.5.12'), 'Mode dark gives dark pages before 3.6');
assertSame(true, ManagerThemeMode::isDarkPage('dark', ''), 'An unknown core version keeps the pre-3.6 reading');
foreach (['', 'lightness', 'light'] as $style) {
    assertSame(false, ManagerThemeMode::isDarkPage($style, '3.5.12'), "Mode '{$style}' is light");
}

echo "Manager theme mode checks passed.\n";
