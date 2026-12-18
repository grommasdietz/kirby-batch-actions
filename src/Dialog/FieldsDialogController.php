<?php

namespace GrommasDietz\BatchActions\Dialog;

use Kirby\Cms\Language;
use Kirby\Cms\ModelWithContent;
use Kirby\Exception\Exception;
use Kirby\Exception\FormValidationException;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Form\Field;
use Kirby\Form\Form;
use Kirby\Panel\Ui\Dialog;
use Kirby\Panel\Ui\Dialog\ErrorDialog;
use Kirby\Panel\Ui\Dialog\FormDialog;
use Kirby\Toolkit\Escape;
use Kirby\Toolkit\HtmlString;
use Kirby\Toolkit\Str;

/**
 * Changes fields of the selected entries.
 *
 * The dialog shows the configured fields that every selected entry
 * has, with the value they share. Only the fields the editor changes
 * are submitted and written to each entry, in the current language.
 * Unsaved changes of an entry keep their other fields and take the
 * new values, so publishing them later does not undo the batch.
 */
final class FieldsDialogController extends BatchDialogController
{
    /**
     * @var array<string, array<string, mixed>>|null
     */
    protected array|null $definitions = null;

    /**
     * Definitions of the configured fields that every selected entry has
     * with the same type and that store a value, from the first entry
     *
     * @return array<string, array<string, mixed>>
     */
    protected function definitions(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }

        $models      = $this->selection();
        $definitions = [];

        foreach ($this->actions->fields['fields'] ?? [] as $name) {
            $types = array_unique(array_map(
                static fn (ModelWithContent $model): string|null => $model->blueprint()->field($name)['type'] ?? null,
                $models
            ));

            if (count($types) === 1 && $types[0] !== null) {
                $definitions[$name] = [...$models[0]->blueprint()->field($name) ?? [], 'name' => $name];
            }
        }

        // lists, headlines and other fields without a value
        $fields = $this->form($models[0], $definitions)->fields()->filter('hasValue', true);

        return $this->definitions = array_intersect_key($definitions, array_flip($fields->keys()));
    }

    /**
     * A form with the batch fields of the model, from its own
     * blueprint, filled with its latest content
     */
    protected function form(ModelWithContent $model, array|null $definitions = null): Form
    {
        $definitions ??= array_map(
            static fn (string $name): array => [...$model->blueprint()->field($name) ?? [], 'name' => $name],
            array_combine(array_keys($this->definitions()), array_keys($this->definitions()))
        );

        $form = new Form(fields: $definitions, model: $model);
        $form->fill(input: $model->content($form->language()->code())->toArray(), passthrough: false);

        return $form;
    }

    public function load(): Dialog
    {
        $models      = $this->selection();
        $definitions = $this->definitions();

        if ($definitions === []) {
            return new ErrorDialog(
                message: $this->i18n('grommasdietz.batch-actions.fields.unavailable')
            );
        }

        // the value the entries share, none for different values
        $values = $this->form($models[0])->toFormValues();
        $mixed  = [];

        foreach (array_slice($models, 1) as $model) {
            $other = $this->form($model)->toFormValues();

            foreach (array_keys($values) as $name) {
                if (json_encode($values[$name]) !== json_encode($other[$name] ?? null)) {
                    $mixed[$name] = true;
                    unset($values[$name]);
                }
            }
        }

        $fields = $this->form($models[0])->toProps();

        foreach ($fields as $name => $props) {
            // conditions on fields outside the dialog cannot be met
            $when = array_map(Str::lower(...), array_keys($props['when'] ?? []));

            if (array_diff($when, array_keys($definitions)) !== []) {
                unset($fields[$name]['when']);
            }

            if (isset($mixed[$name]) === true) {
                $fields[$name]['help'] = $this->mixedHelp($props['help'] ?? null);
            }
        }

        return new FormDialog(
            component: 'k-batch-fields-dialog',
            fields: $fields,
            submitButton: $this->i18n('save'),
            text: $this->plural('grommasdietz.batch-actions.fields.text', count($models)),
            value: $values,
            ids: $this->ids(),
        );
    }

    /**
     * The help of a field with different values, below its own help.
     * The Panel only renders HTML that is marked as trusted and escapes
     * any other string, so plain help is escaped before it is marked.
     */
    protected function mixedHelp(mixed $help): HtmlString
    {
        $help = match (true) {
            $help instanceof HtmlString               => $help->value(),
            is_string($help) === true && $help !== '' => '<p>' . Escape::html($help) . '</p>',
            default                                   => '',
        };

        return new HtmlString(
            $help . '<p>' . Escape::html($this->i18n('grommasdietz.batch-actions.fields.mixed')) . '</p>'
        );
    }

    public function submit(): array
    {
        $models   = $this->selection();
        $language = Language::ensure('current');
        $input    = $this->request->get('values');
        $input    = is_array($input) === true ? array_change_key_case($input, CASE_LOWER) : [];

        // only fields of the action that every selected entry has
        $input = array_intersect_key($input, $this->definitions());

        if ($input === []) {
            throw new InvalidArgumentException(
                message: $this->i18n('grommasdietz.batch-actions.fields.empty')
            );
        }

        $this->ensure($models, function (ModelWithContent $model) use ($input, $language): void {
            $model->guards()->ensureExecutable('update', $input);

            $changes = $model->version('changes');

            if ($changes->isLocked('*') === true) {
                throw new Exception(
                    message: $this->plural('grommasdietz.batch-actions.locked', 1, [
                        'user' => $changes->lock('*')->user()?->email() ?? '-',
                    ])
                );
            }

            // validated with all fields of the entry for their conditions
            $form   = Form::for($model, $language)->submit($input);
            $errors = $form->fields()
                ->filter(static fn (Field $field): bool => array_key_exists($field->name(), $input))
                ->errors();

            if ($errors !== []) {
                throw new FormValidationException(details: $errors);
            }
        });

        $count = $this->apply($models, function (ModelWithContent $model) use ($input, $language): void {
            $model = $model->update($input);
            $this->updateChanges($model, array_keys($input), $language);
        });

        return $this->success($count);
    }

    /**
     * Writes the new values into the unsaved changes of the entry,
     * which keep their other fields. As in Kirby, changes that are
     * identical to the latest version are removed.
     *
     * @param list<string> $names
     */
    protected function updateChanges(ModelWithContent $model, array $names, Language $language): void
    {
        $changes = $model->version('changes');

        if ($changes->exists($language) === false) {
            return;
        }

        $latest = $model->version('latest')->read($language) ?? [];

        $changes->update(array_intersect_key($latest, array_flip($names)), $language);

        if ($changes->isIdentical('latest', $language) === true) {
            $changes->delete($language);
        }
    }
}
