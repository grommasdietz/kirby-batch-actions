<?php

// A map of counts picks the text for a count, its last entry fits all others
return [
    'grommasdietz.batch-actions.fields.empty'       => 'Change at least one field',
    'grommasdietz.batch-actions.fields.mixed'       => 'The selected entries have different values. They keep them unless you change this field.',
    'grommasdietz.batch-actions.fields.text'        => [
        1 => 'The fields you change are saved for the selected entry.',
        'The fields you change are saved for all { count } selected entries. The other fields keep their values.',
    ],
    'grommasdietz.batch-actions.fields.unavailable' => 'The selected entries do not share any of the fields to change',
    'grommasdietz.batch-actions.invalid'            => [
        1 => 'One selected entry cannot be changed. Nothing has been changed.',
        '{ count } selected entries cannot be changed. Nothing has been changed.',
    ],
    'grommasdietz.batch-actions.locked'             => '{ user } is editing this entry',
    'grommasdietz.batch-actions.partial'            => [
        0 => '“{ title }” could not be changed, nothing has been changed: { message }',
        1 => 'One of { total } entries has been changed. Then “{ title }” could not be changed: { message }',
        '{ count } of { total } entries have been changed. Then “{ title }” could not be changed: { message }',
    ],
    'grommasdietz.batch-actions.selection'          => 'The selection contains entries that are not part of this list',
    'grommasdietz.batch-actions.status.confirm'     => [
        1 => 'Change the status of the selected page to “{ status }”?',
        'Change the status of the { count } selected pages to “{ status }”?',
    ],
    'grommasdietz.batch-actions.status.text'        => [
        1 => 'The selected page changes to the status you select.',
        'All { count } selected pages change to the status you select.',
    ],
    'grommasdietz.batch-actions.status.unavailable' => 'There is no status that all selected pages can change to',
    'grommasdietz.batch-actions.success'            => [
        0 => 'Nothing needed to change',
        1 => 'One entry has been changed',
        '{ count } entries have been changed',
    ],
];
