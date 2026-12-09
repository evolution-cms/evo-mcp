#!/usr/bin/env bash
set -euo pipefail

work=$(mktemp -d)
tar -xzf "$1" -C "$work"
cd "$work/install"
php cli-install.php --typeInstall=1 --databaseType=sqlite --database=evolution \
    --tablePrefix=evo_ --cmsAdmin=admin --cmsAdminEmail=admin@example.test \
    --cmsPassword=OfflineBundleTest2026 --language=en --removeInstall=n --skipComposer=y
cd ../core
php artisan package:discover
php artisan migrate --force
php -r '
    require "vendor/autoload.php";
    foreach (explode(",", getenv("EVO_EXTRAS")) as $name) {
        $name = trim($name);
        if (!Composer\InstalledVersions::isInstalled($name, false)) {
            fwrite(STDERR, "Missing package: " . $name . PHP_EOL);
            exit(1);
        }
        echo $name, " ", Composer\InstalledVersions::getPrettyVersion($name), PHP_EOL;
    }
'
