<?php

use GrommasDietz\BatchActions\Actions;
use GrommasDietz\BatchActions\Field\FileListField;
use GrommasDietz\BatchActions\Field\PageListField;
use Kirby\Cms\App;
use Kirby\Data\Data;
use Kirby\Exception\Exception;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Exception\NotFoundException;
use Kirby\Exception\PermissionException;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;
use Kirby\Form\Field;
use Kirby\Form\Form;
use Kirby\Panel\Ui\Dialog;
use Kirby\Toolkit\HtmlString;

// Runs the batch dialogs of a list with the plugins it is installed with for development, so
// plugins that replace the same fields or dialogs take part. `client`
// is a model of the office, whose hooks change records with their status.
require dirname(__DIR__) . '/vendor/autoload.php';
$plugins = require __DIR__ . '/Support/plugins.php';
$root = sys_get_temp_dir() . '/batch-actions-' . bin2hex(random_bytes(6));

$check = static function (bool $condition, string $message): void {
    if ($condition === false) {
        throw new RuntimeException($message);
    }
};

$fails = static function (Closure $action, string $class, string $message): Throwable {
    try {
        $action();
    } catch (Throwable $exception) {
        if ($exception instanceof $class) {
            return $exception;
        }

        throw new RuntimeException($message . ' (' . $exception::class . ': ' . $exception->getMessage() . ')', previous: $exception);
    }

    throw new RuntimeException($message);
};

// a fresh app for each request, as dialogs read the request of the app
$boot = static function (array $request = [], string $user = 'fixture') use ($plugins, $root): App {
    $app = new App([
        'roots' => ['index' => $root, 'plugins' => $plugins, 'runtime' => $root . '/runtime'],
        'users' => [
            ['id' => 'fixture', 'email' => 'fixture@example.test', 'role' => 'admin'],
            ['id' => 'other', 'email' => 'other@example.test', 'role' => 'admin'],
        ],
        'request' => $request,
    ]);
    $app->impersonate($user);

    return $app;
};

$dialog = static function (App $app, string $field, string $action): object {
    $list = Form::for($app->page('clients'))->field($field);

    return ($list->dialogs()['batch/' . $action]['action'])();
};

// the component and props of a dialog, with its value as an array
$read = static fn (Dialog $dialog): array => [...$dialog->props(), 'component' => $dialog->component, 'value' => (array)($dialog->props()['value'] ?? [])];

$load = static fn (array $ids): array => ['query' => ['ids' => json_encode($ids)]];
$submit = static fn (array $body): array => ['method' => 'POST', 'body' => $body];

try {
    F::write($root . '/site/blueprints/pages/clients.yml', <<<YAML
        title: Clients
        fields:
          clients:
            type: pagelist
            template: client
            status: all
            batch:
              status:
                label: Change status
                theme: positive-icon
                options:
                  - value: unlisted
                    text: Archived
                  - value: listed
                    text: Valid
              fields:
                - category
                - note
                - missing
          archive:
            type: pagelist
            template: client
            status: all
            batch:
              status:
                theme: passive
                options:
                  unlisted: Done & dusted
          statuses:
            type: pagelist
            template: client
            status: all
            batch: status
          documents:
            type: filelist
            batch:
              fields: alt
          broken:
            type: pagelist
            batch: archive
        YAML);
    F::write($root . '/site/blueprints/pages/client.yml', <<<YAML
        title: Client
        status:
          draft: Draft
          listed:
            label: Valid
            to: unlisted
          unlisted:
            label: Archived
            to: listed
        fields:
          category:
            type: select
            options:
              - a
              - b
          note:
            type: text
            help: Internal *remark*
          internal:
            type: text
          contact:
            type: email
            required: true
        YAML);
    F::write($root . '/site/blueprints/files/default.yml', "title: File\nfields:\n  alt:\n    type: text\n");

    Data::write($root . '/content/clients/clients.txt', ['title' => 'Clients'], 'txt');
    $pages = [
        '1_alpha'       => ['title' => 'Alpha', 'category' => 'a', 'note' => 'One', 'contact' => 'alpha@example.test'],
        '2_beta'        => ['title' => 'Beta', 'category' => 'a', 'note' => 'Two', 'contact' => 'beta@example.test'],
        '3_gamma'       => ['title' => 'Gamma', 'category' => 'a', 'note' => 'Three', 'contact' => 'gamma@example.test'],
        '_drafts/delta' => ['title' => 'Delta', 'category' => 'a'],
    ];

    foreach ($pages as $path => $content) {
        Data::write($root . '/content/clients/' . $path . '/client.txt', $content, 'txt');
    }

    $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true);

    foreach (['one', 'two'] as $name) {
        F::write($root . '/content/clients/' . $name . '.gif', $gif);
        Data::write($root . '/content/clients/' . $name . '.gif.txt', ['alt' => ucfirst($name)], 'txt');
    }

    // the plugins load with the app
    $app = $boot();

    // the extended option
    $check(Actions::from(true)->toProps() === ['delete' => true, 'status' => null, 'fields' => null], '`batch: true` must keep deletion only');
    $check(Actions::from(false)->enabled() === false, '`batch: false` must turn the selection off');
    $check(Actions::from('status')->delete === false && Actions::from('status')->status !== null, '`batch: status` must only have the status action');
    $check(Actions::from(['delete' => true, 'status' => true])->delete, '`delete: true` must keep deletion next to other actions');
    $check(Actions::from(['fields' => ['Category', 'note']])->fields['fields'] === ['category', 'note'], 'Field names must be lowercased');
    $check(Actions::from(['fields' => 'note'])->enabled(), 'A list with actions but without deletion must show the selection');
    $check(Actions::from(['status' => ['options' => ['unlisted' => 'Archived']]])->status['options'] === [['value' => 'unlisted', 'text' => 'Archived']], 'Status options must accept a map of texts');
    $fails(fn () => Actions::from(['archive' => true]), InvalidArgumentException::class, 'Unknown actions must be refused');
    $fails(fn () => Actions::from(['status' => true], pages: false), InvalidArgumentException::class, 'File lists must refuse the status action');
    $fails(fn () => Actions::from(['status' => ['options' => 'published']]), InvalidArgumentException::class, 'Unknown statuses must be refused');
    $fails(fn () => Actions::from(['fields' => []]), InvalidArgumentException::class, 'The fields action must name fields');
    $check(Actions::from(['fields' => ['fields' => 'note', 'theme' => 'info']])->toProps()['fields']['theme'] === 'info', 'The fields action must accept a theme');
    $check(Actions::from(['status' => ['theme' => 'passive']])->toProps()['status']['theme'] === null, '`theme: passive` must turn the color off');
    $fails(fn () => Actions::from(['status' => ['theme' => ['positive']]]), InvalidArgumentException::class, 'A theme must be a string');

    // the list field
    $list = Form::for($app->page('clients'))->field('clients');
    $check($list instanceof PageListField, 'The pagelist field must have batch actions, also with other plugins that replace it');
    $check(Field::$types['filelist'] === FileListField::class || is_subclass_of(Field::$types['filelist'], FileListField::class), 'The filelist field must have batch actions');
    $props = $list->props();
    $check($props['batch'] === true, 'Kirby must keep its boolean batch prop');
    $check($props['batchActions']['delete'] === false && $props['batchActions']['status'] === ['label' => 'Change status', 'icon' => 'circle-half', 'theme' => 'positive-icon'], 'The Panel must receive the actions with their labels and themes');
    $check(is_string($props['batchActions']['fields']['label']) && $props['batchActions']['fields']['icon'] === 'edit' && $props['batchActions']['fields']['theme'] === 'notice', 'Actions without a label must use Kirby\'s and the default theme');
    $check(array_key_exists('batch/status', $list->dialogs()) && array_key_exists('batch/fields', $list->dialogs()), 'The list must route both dialogs');
    $check(($list->toItem($app->page('clients/alpha'))['permissions']['update'] ?? null) === true, 'Items must carry the update permission for the fields action');
    $check(Form::for($app->page('clients'))->field('broken')->type() === 'info', 'An invalid option must show an error in place of the list');
    $fails(fn () => $list->deleteSelected(['clients/alpha']), PermissionException::class, 'A list without the delete action must refuse batch deletion');
    $check($app->page('clients/alpha') !== null, 'A refused deletion must keep the page');

    // status: options every selected page can change to, in the configured order
    $form = $read($dialog($boot($load(['clients/alpha', 'clients/beta'])), 'clients', 'status')->load());
    $check(array_column($form['fields']['status']['options'], 'text') === ['Archived', 'Valid'], 'The status dialog must offer the configured options with their texts');
    $check($form['value']['ids'] === ['clients/alpha', 'clients/beta'], 'The status dialog must keep the selection');
    $check(($form['value']['status'] ?? null) === 'listed', 'Pages with the same status must preselect it');

    $form = $dialog($boot($load(['clients/alpha'])), 'archive', 'status')->load();
    $check($read($form)['fields']['status']['type'] === 'hidden' && $read($form)['value']['status'] === 'unlisted', 'A single option must ask for confirmation');
    $check($form->component === 'k-form-dialog', 'The confirmation must be a form dialog, as the Panel submits no value for text dialogs');
    $check(str_contains((string)$form->text, 'Done & dusted') && $form->text instanceof HtmlString === false, 'The confirmation must stay plain text, as the Panel escapes it');

    $fails(fn () => $dialog($boot($load(['clients/alpha', 'elsewhere'])), 'clients', 'status')->load(), NotFoundException::class, 'Entries outside the list must be refused');
    $fails(fn () => $dialog($boot($submit(['ids' => ['clients/alpha'], 'status' => 'draft'])), 'clients', 'status')->submit(), InvalidArgumentException::class, 'Statuses outside the options must be refused');

    // all or nothing: the incomplete draft stops the batch before Alpha changes
    $error = $fails(fn () => $dialog($boot($submit(['ids' => ['clients/alpha', 'clients/delta'], 'status' => 'unlisted'])), 'clients', 'status')->submit(), Exception::class, 'An incomplete draft must stop the batch');
    $check($boot()->page('clients/alpha')->status() === 'listed' && $boot()->page('clients/delta')->status() === 'draft', 'A refused batch must change nothing');
    $check(array_keys($error->getDetails()) === ['clients/delta'], 'The error must name the draft');

    // each change renumbers the listed pages that follow
    $response = $dialog($boot($submit(['ids' => ['clients/alpha', 'clients/beta', 'clients/gamma'], 'status' => 'unlisted'])), 'clients', 'status')->submit();
    $app      = $boot();
    $check($app->page('clients')->children()->unlisted()->count() === 3, 'The status must change for every selected page');
    $check($response['reload'] === false && in_array('page.changeStatus', $response['event'], true), 'The response must update the lists without reloading the view');

    // the options of each status dialog: with Status Transitions, Alpha cannot become a draft again
    $form     = $read($dialog($boot($load(['clients/alpha', 'clients/delta'])), 'statuses', 'status')->load());
    $expected = class_exists(GrommasDietz\StatusTransitions\StatusTransitions::class) ? ['listed', 'unlisted'] : ['draft', 'listed', 'unlisted'];
    $check(array_column($form['fields']['status']['options'], 'value') === $expected, 'Options must be the ones every selected page offers in its status dialog');
    $check(($form['value']['status'] ?? null) === null, 'Pages with different statuses must not preselect one');

    // fields: shared values, mixed values and unsaved changes
    $app = $boot([], 'other');
    $app->page('clients/beta')->version('changes')->save(['category' => 'a', 'note' => 'Two', 'internal' => 'Unsaved'], 'default');
    $app = $boot();
    // the Panel saves every field of the form with the changes
    $gamma = $app->page('clients/gamma');
    $gamma->version('changes')->save([...$gamma->version('latest')->read(), 'note' => 'Unsaved'], 'default');

    $form = $read($dialog($boot($load(['clients/alpha', 'clients/beta'])), 'clients', 'fields')->load());
    $check(array_keys($form['fields']) === ['category', 'note'], 'The fields dialog must show the configured fields the entries have');
    $check(($form['value']['category'] ?? null) === 'a' && array_key_exists('note', $form['value']) === false, 'Only shared values must be filled in');
    $help = $form['fields']['note']['help'] ?? null;
    $check($help instanceof HtmlString && substr_count((string)$help, '<p>') === 2 && str_contains((string)$help, '<em>remark</em>'), 'Mixed values must be explained below the help of the field, as trusted HTML');
    $check(array_key_exists('<help>', HtmlString::resolve($form['fields'])['note']), 'The Panel must receive the help as HTML');
    $check($form['component'] === 'k-batch-fields-dialog' && $form['ids'] === ['clients/alpha', 'clients/beta'], 'The fields dialog must use the batch component');

    $error = $fails(fn () => $dialog($boot($submit(['ids' => ['clients/alpha', 'clients/beta'], 'values' => ['category' => 'b']])), 'clients', 'fields')->submit(), Exception::class, 'Changes of another user must stop the batch');
    $check(array_keys($error->getDetails()) === ['clients/beta'] && $boot()->page('clients/alpha')->category()->value() === 'a', 'A locked entry must stop the batch before others change');

    $error = $fails(fn () => $dialog($boot($submit(['ids' => ['clients/alpha', 'clients/gamma'], 'values' => ['category' => 'z']])), 'clients', 'fields')->submit(), Exception::class, 'Invalid values must be refused');
    $check(array_keys($error->getDetails()) === ['clients/alpha', 'clients/gamma'], 'The error must name every entry');
    $fails(fn () => $dialog($boot($submit(['ids' => ['clients/alpha'], 'values' => ['internal' => 'x']])), 'clients', 'fields')->submit(), InvalidArgumentException::class, 'Fields outside the action must be refused');

    $response = $dialog($boot($submit(['ids' => ['clients/alpha', 'clients/gamma'], 'values' => ['Category' => 'b']])), 'clients', 'fields')->submit();
    $app      = $boot();
    $gamma    = $app->page('clients/gamma');
    $check($response['reload'] === false && $app->page('clients/alpha')->category()->value() === 'b' && $gamma->category()->value() === 'b', 'The value must be saved for every selected entry');
    $check($gamma->version('changes')->exists() && $gamma->version('changes')->content()->get('note')->value() === 'Unsaved', 'Unsaved changes must keep their other fields');
    $check($gamma->version('changes')->content()->get('category')->value() === 'b', 'Unsaved changes must take the new value');
    $check($gamma->note()->value() === 'Three', 'Other fields of the entry must not change');
    $check($app->page('clients/beta')->category()->value() === 'a', 'Entries outside the selection must not change');

    $dialog($boot($submit(['ids' => ['clients/gamma'], 'values' => ['note' => 'Unsaved']])), 'clients', 'fields')->submit();
    $gamma = $boot()->page('clients/gamma');
    $check($gamma->version('changes')->exists() === false, 'Changes identical to the saved content must be removed');

    // files
    $files = $read($dialog($boot($load(['clients/one.gif', 'clients/two.gif'])), 'documents', 'fields')->load());
    $check(array_keys($files['fields']) === ['alt'] && array_key_exists('alt', $files['value']) === false, 'File lists must offer the fields of their files');
    $dialog($boot($submit(['ids' => ['clients/one.gif', 'clients/two.gif'], 'values' => ['alt' => 'Shared']])), 'documents', 'fields')->submit();
    $app = $boot();
    $check($app->file('clients/one.gif')->alt()->value() === 'Shared' && $app->file('clients/two.gif')->alt()->value() === 'Shared', 'The value must be saved for every selected file');
} finally {
    if (isset($app)) {
        $app->session()->destroy();
    }

    Dir::remove($root);
}

echo "Batch actions: options, list props, status and field dialogs for pages and files, selection, all-or-nothing checks, locks and unsaved changes passed.\n";
