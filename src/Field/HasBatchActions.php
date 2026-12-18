<?php

namespace GrommasDietz\BatchActions\Field;

use GrommasDietz\BatchActions\Actions;
use GrommasDietz\BatchActions\Dialog\FieldsDialogController;
use GrommasDietz\BatchActions\Dialog\StatusDialogController;
use Kirby\Cms\ModelWithContent;
use Kirby\Exception\PermissionException;
use Kirby\Form\Fields;

/**
 * Extends the `batch` option of a list field with status and field
 * actions. Use it in a class that extends Kirby's `PageListField` or
 * `FileListField`, e.g. in a plugin that replaces one of these fields
 * for other reasons, as Kirby registers one class per field type.
 *
 * The actions are dialogs of the field, so they share its route and
 * permissions, also where another plugin routes the field, such as
 * Kirby Blueprint Areas.
 */
trait HasBatchActions
{
    protected Actions $batchActions;

    /**
     * Kirby's `batch` prop only accepts a boolean. The extended
     * option is read here and the prop keeps its boolean.
     */
    public function __construct(
        ModelWithContent|null $model = null,
        Fields|null $siblings = null,
        mixed ...$args
    ) {
        $this->batchActions = Actions::from($args['batch'] ?? false, static::TYPE === 'pages');
        $args['batch']      = $this->batchActions->enabled();

        parent::__construct($model, $siblings, ...$args);
    }

    public function batchActions(): Actions
    {
        return $this->batchActions;
    }

    /**
     * Only lists with the delete action allow deletion,
     * also at Kirby's own delete endpoint
     */
    public function deleteSelected(array $ids): bool
    {
        if ($ids !== [] && $this->batchActions->delete === false) {
            throw new PermissionException(
                message: 'The list does not allow batch deletion'
            );
        }

        return parent::deleteSelected($ids);
    }

    public function dialogs(): array
    {
        $dialogs = parent::dialogs();

        if ($this->batchActions->status !== null) {
            $dialogs['batch/status'] = [
                'action' => fn (): StatusDialogController => new StatusDialogController($this, $this->batchActions),
            ];
        }

        if ($this->batchActions->fields !== null) {
            $dialogs['batch/fields'] = [
                'action' => fn (): FieldsDialogController => new FieldsDialogController($this, $this->batchActions),
            ];
        }

        return $dialogs;
    }

    /**
     * @return array<string, mixed>
     */
    public function props(): array
    {
        return [
            ...parent::props(),
            'batchActions' => $this->batchActions->toProps(),
        ];
    }

    /**
     * Page items carry no update permission,
     * which the field action needs to select them
     */
    public function toItem(ModelWithContent $model): array
    {
        $item = parent::toItem($model);

        if ($this->batchActions->fields !== null) {
            $item['permissions']['update'] ??= $model->guards()->isAvailable('update');
        }

        return $item;
    }
}
