<?php

use GrommasDietz\BatchActions\Field\FileListField;
use GrommasDietz\BatchActions\Field\PageListField;
use Kirby\Cms\App;

// Composer installations and the development playground already autoload the plugin and
// its dependencies. Only a manual installation loads the plugin's own vendor folder, so the development
// packages of a checkout never replace the site's.
if (!class_exists(\GrommasDietz\BatchActions\Actions::class)) {
    $autoload = __DIR__ . '/vendor/autoload.php';

    if (is_file($autoload)) {
        require_once $autoload;
    } else {
        spl_autoload_register(static function (string $class): void {
            $prefix = 'GrommasDietz\\BatchActions\\';

            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = __DIR__ . '/lib/' . str_replace('\\', '/', $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}

App::plugin(
    name: 'grommasdietz/batch-actions',
    extends: [
        'fields' => [
            'filelist' => FileListField::class,
            'pagelist' => PageListField::class,
        ],
        'translations' => [
            'de' => require __DIR__ . '/translations/de.php',
            'en' => require __DIR__ . '/translations/en.php',
        ],
    ]
);
