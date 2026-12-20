<?php

namespace GrommasDietz\BatchActions\Dialog;

use Closure;
use GrommasDietz\BatchActions\Actions;
use Kirby\Cms\File;
use Kirby\Cms\ModelWithContent;
use Kirby\Cms\Page;
use Kirby\Cms\Site;
use Kirby\Cms\User;
use Kirby\Exception\Exception;
use Kirby\Exception\FormValidationException;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Exception\NotFoundException;
use Kirby\Form\Field\ModelListField;
use Kirby\Panel\Controller\DialogController;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\Str;
use Throwable;

/**
 * A dialog that changes the selected entries of a list field.
 *
 * The Panel sends the IDs of the selection: in the query to load the
 * dialog, in the value to submit it. Only entries of the list can be
 * selected. All of them are checked before the first one changes.
 */
abstract class BatchDialogController extends DialogController
{
    /**
     * @var list<ModelWithContent>|null
     */
    protected array|null $selection = null;

    public function __construct(
        public ModelListField $field,
        public Actions $actions
    ) {
        parent::__construct();
    }

    /**
     * Runs the action for each model. As every model has been checked,
     * a failure is unexpected. It stops the batch and reports how many
     * models have changed until then.
     *
     * @param list<ModelWithContent> $models
     * @return int Number of changed models
     */
    protected function apply(array $models, Closure $action): int
    {
        foreach ($models as $index => $model) {
            try {
                $action($this->fresh($model));
            } catch (Throwable $exception) {
                throw new Exception(
                    message: $this->plural('grommasdietz.batch-actions.partial', $index, [
                        'total'   => count($models),
                        'title'   => $this->title($model),
                        'message' => $exception->getMessage(),
                    ]),
                    previous: $exception
                );
            }
        }

        return count($models);
    }

    /**
     * Runs the check for each model and reports every model that fails
     * at once, before anything changes
     *
     * @param list<ModelWithContent> $models
     * @throws Exception If a model fails the check
     */
    protected function ensure(array $models, Closure $check): void
    {
        $details = [];

        foreach ($models as $model) {
            try {
                $check($model);
            } catch (Exception $exception) {
                $details[(string)$model->id()] = [
                    'label'   => $this->title($model),
                    'message' => $this->messages($exception),
                ];
            }
        }

        if ($details !== []) {
            throw new Exception(
                message: $this->plural('grommasdietz.batch-actions.invalid', count($details)),
                details: $details
            );
        }
    }

    /**
     * The model as it is stored now. A change can move other entries:
     * Kirby renumbers listed pages after a sibling changes its status,
     * and hooks of other plugins can leave stale models in memory.
     * Like Kirby's batch deletion, each entry is read again before it
     * changes, here with the children and files of its parent.
     *
     * @throws NotFoundException If the model no longer exists
     */
    protected function fresh(ModelWithContent $model): ModelWithContent
    {
        $fresh = match (true) {
            $model instanceof Page => $this->reload($model->parentModel())?->childrenAndDrafts()->get($model->id()),
            $model instanceof File => $this->reload($model->parent())?->files()->get($model->id()),
            default                => $model,
        };

        return $fresh ?? throw new NotFoundException(
            message: $this->i18n('grommasdietz.batch-actions.selection')
        );
    }

    /**
     * IDs of the selected models
     *
     * @return list<string>
     */
    protected function ids(): array
    {
        return array_map(
            static fn (ModelWithContent $model): string => (string)$model->id(),
            $this->selection()
        );
    }

    /**
     * Message of an exception, or the message
     * of each field from a form validation
     *
     * @return string|list<string>
     */
    protected function messages(Exception $exception): string|array
    {
        if ($exception instanceof FormValidationException === false) {
            return $exception->getMessage();
        }

        $messages = [];

        foreach ($exception->getDetails() as $field) {
            foreach ((array)($field['message'] ?? []) as $message) {
                $messages[] = ($field['label'] ?? '-') . ': ' . $message;
            }
        }

        return $messages === [] ? $exception->getMessage() : $messages;
    }

    /**
     * Translates a key whose translation can be a map of counts,
     * e.g. `[1 => 'One entry', '{ count } entries']`, and fills in
     * the data. The result is plain text, which the Panel escapes.
     *
     * @param array<string, scalar> $data
     */
    protected function plural(string $key, int $count, array $data = []): string
    {
        $translation = I18n::translate($key, $key);

        if ($translation instanceof Closure) {
            $translation = $translation($count);
        }

        if (is_array($translation) === true) {
            $translation = $translation[$count] ?? end($translation);
        }

        return Str::template((string)$translation, [
            ...$data,
            'count' => I18n::formatNumber($count),
        ]);
    }

    /**
     * The parent of an entry from the site,
     * with its children and files read again
     */
    protected function reload(ModelWithContent $parent): Page|Site|User|null
    {
        $parent = match (true) {
            $parent instanceof Page => $this->kirby->page($parent->id()),
            $parent instanceof Site => $this->kirby->site(),
            $parent instanceof User => $this->kirby->user($parent->id()),
            default                 => null,
        };

        return $parent?->purge();
    }

    /**
     * The selected models, in the order of the selection
     *
     * @return list<ModelWithContent>
     * @throws InvalidArgumentException If the selection is empty or invalid
     * @throws NotFoundException If an entry is not part of the list
     */
    protected function selection(): array
    {
        if ($this->selection !== null) {
            return $this->selection;
        }

        $ids = $this->request->get('ids');

        // the query of the load request carries the IDs as JSON
        if (is_string($ids) === true) {
            $ids = json_decode($ids, true);
        }

        if (is_array($ids) === false || $ids === [] || array_is_list($ids) === false) {
            throw new InvalidArgumentException(
                message: 'Select at least one entry'
            );
        }

        // all entries of the list, without search and pagination
        $models    = $this->field->models();
        $selection = [];

        foreach ($ids as $id) {
            $model = is_string($id) === true ? $models->get($id) : null;

            if ($model instanceof ModelWithContent === false) {
                throw new NotFoundException(
                    message: $this->i18n('grommasdietz.batch-actions.selection')
                );
            }

            $selection[(string)$model->id()] = $model;
        }

        return $this->selection = array_values($selection);
    }

    /**
     * The response after the batch: it refreshes the lists, but keeps
     * the view with its unsaved changes and open drawers, as Panel
     * dialogs otherwise reload the view
     *
     * @param list<string> $events
     */
    protected function success(int $count, array $events = []): array
    {
        return [
            'event'   => [...$events, 'model.update'],
            'message' => $this->plural('grommasdietz.batch-actions.success', $count),
            'reload'  => false,
        ];
    }

    protected function title(ModelWithContent $model): string
    {
        return (string)match (true) {
            $model instanceof Page => $model->title()->value(),
            $model instanceof File => $model->filename(),
            default                => $model->id(),
        };
    }
}
