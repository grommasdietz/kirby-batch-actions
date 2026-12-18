<?php

// A map of counts picks the text for a count, its last entry fits all others
return [
    'grommasdietz.batch-actions.fields.empty'       => 'Ändere mindestens ein Feld',
    'grommasdietz.batch-actions.fields.mixed'       => 'Die ausgewählten Einträge haben unterschiedliche Werte. Sie behalten sie, solange du das Feld nicht änderst.',
    'grommasdietz.batch-actions.fields.text'        => [
        1 => 'Die Felder, die du änderst, werden für den ausgewählten Eintrag gespeichert.',
        'Die Felder, die du änderst, werden für alle { count } ausgewählten Einträge gespeichert. Die anderen Felder behalten ihre Werte.',
    ],
    'grommasdietz.batch-actions.fields.unavailable' => 'Die ausgewählten Einträge haben keines der zu ändernden Felder gemeinsam',
    'grommasdietz.batch-actions.invalid'            => [
        1 => 'Ein ausgewählter Eintrag kann nicht geändert werden. Es wurde nichts geändert.',
        '{ count } ausgewählte Einträge können nicht geändert werden. Es wurde nichts geändert.',
    ],
    'grommasdietz.batch-actions.locked'             => '{ user } bearbeitet diesen Eintrag gerade',
    'grommasdietz.batch-actions.partial'            => [
        0 => '„{ title }“ konnte nicht geändert werden, es wurde nichts geändert: { message }',
        1 => 'Einer von { total } Einträgen wurde geändert. Dann konnte „{ title }“ nicht geändert werden: { message }',
        '{ count } von { total } Einträgen wurden geändert. Dann konnte „{ title }“ nicht geändert werden: { message }',
    ],
    'grommasdietz.batch-actions.selection'          => 'Die Auswahl enthält Einträge, die nicht zu dieser Liste gehören',
    'grommasdietz.batch-actions.status.confirm'     => [
        1 => 'Den Status der ausgewählten Seite zu „{ status }“ ändern?',
        'Den Status der { count } ausgewählten Seiten zu „{ status }“ ändern?',
    ],
    'grommasdietz.batch-actions.status.text'        => [
        1 => 'Die ausgewählte Seite wechselt zu dem Status, den du auswählst.',
        'Alle { count } ausgewählten Seiten wechseln zu dem Status, den du auswählst.',
    ],
    'grommasdietz.batch-actions.status.unavailable' => 'Es gibt keinen Status, zu dem alle ausgewählten Seiten wechseln können',
    'grommasdietz.batch-actions.success'            => [
        0 => 'Es war nichts zu ändern',
        1 => 'Ein Eintrag wurde geändert',
        '{ count } Einträge wurden geändert',
    ],
];
