<?php

use GrommasDietz\BatchActions\Field\FileListField;
use GrommasDietz\BatchActions\Field\PageListField;
use Kirby\Cms\App;

load([
    'GrommasDietz\\BatchActions\\Actions'                         => 'src/Actions.php',
    'GrommasDietz\\BatchActions\\Dialog\\BatchDialogController'   => 'src/Dialog/BatchDialogController.php',
    'GrommasDietz\\BatchActions\\Dialog\\FieldsDialogController'  => 'src/Dialog/FieldsDialogController.php',
    'GrommasDietz\\BatchActions\\Dialog\\StatusDialogController'  => 'src/Dialog/StatusDialogController.php',
    'GrommasDietz\\BatchActions\\Field\\FileListField'            => 'src/Field/FileListField.php',
    'GrommasDietz\\BatchActions\\Field\\HasBatchActions'          => 'src/Field/HasBatchActions.php',
    'GrommasDietz\\BatchActions\\Field\\PageListField'            => 'src/Field/PageListField.php',
], __DIR__);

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
