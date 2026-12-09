<?php

declare(strict_types=1);

require_once __DIR__ . '/../../docker/prepare-extras.php';

$names = evoExtraNames(' elcreator/aimage ,elcreator/adataforseo,elcreator/aimage ');
if ($names !== ['elcreator/aimage', 'elcreator/adataforseo']) {
    throw new RuntimeException('The bundle must keep both distinct names in order');
}

$manifest = evoExtraManifest([
    'require' => ['elcreator/aimage' => '^1.0'],
    'repositories' => [['type' => 'path', 'url' => 'local']],
], $names);
if ($manifest['require'] !== ['elcreator/aimage' => '^1.0', 'elcreator/adataforseo' => '*']
    || $manifest['repositories'] !== [['type' => 'path', 'url' => 'local']]) {
    throw new RuntimeException('The bundle must preserve existing constraints and repositories');
}

foreach (['', 'a', 'vendor/name,', 'vendor/name:*', '--with-all-dependencies', 'vendor/name;id', "vendor/name\n--working-dir"] as $invalid) {
    try {
        evoExtraNames($invalid);
    } catch (InvalidArgumentException) {
        continue;
    }

    throw new RuntimeException('The bundle accepted an invalid package list');
}

echo "ExtrasBundleTest passed\n";
