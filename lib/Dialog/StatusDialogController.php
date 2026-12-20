<?php

namespace GrommasDietz\BatchActions\Dialog;

use GrommasDietz\BatchActions\Actions;
use Kirby\Cms\Page;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Panel\Controller\Dialog\PageChangeStatusDialogController;
use Kirby\Panel\Field;
use Kirby\Panel\Ui\Dialog;
use Kirby\Panel\Ui\Dialog\ErrorDialog;
use Kirby\Panel\Ui\Dialog\FormDialog;

/**
 * Changes the status of the selected pages.
 *
 * Each page offers the options of the status dialog that is registered
 * for it, so plugins that limit them, such as Status Transitions, apply
 * here as well. The dialog offers the statuses every selected page can
 * change to, limited to the configured options. With a single status
 * left, it asks for confirmation instead.
 */
final class StatusDialogController extends BatchDialogController
{
    /**
     * @var list<array<string, mixed>>|null
     */
    protected array|null $options = null;

    public function load(): Dialog
    {
        $pages   = $this->pages();
        $options = $this->options();
        $count   = count($pages);

        if ($options === []) {
            return new ErrorDialog(
                message: $this->i18n('grommasdietz.batch-actions.status.unavailable')
            );
        }

        // a form with a hidden field, as the
        // Panel submits no value for text dialogs
        if (count($options) === 1) {
            return new FormDialog(
                fields: [
                    'status' => Field::hidden(),
                ],
                submitButton: [
                    'icon' => $options[0]['icon'] ?? 'check',
                    'text' => $this->i18n('change'),
                ],
                text: $this->plural('grommasdietz.batch-actions.status.confirm', $count, [
                    'status' => $options[0]['text'] ?? $options[0]['value'],
                ]),
                value: [
                    'ids'    => $this->ids(),
                    'status' => $options[0]['value'],
                ]
            );
        }

        return new FormDialog(
            fields: [
                'status' => [
                    'label'    => $this->i18n('page.changeStatus.select'),
                    'type'     => 'radio',
                    'required' => true,
                    'options'  => $options,
                ],
            ],
            submitButton: $this->i18n('change'),
            text: $this->plural('grommasdietz.batch-actions.status.text', $count),
            value: [
                'ids'    => $this->ids(),
                'status' => $this->current($pages),
            ]
        );
    }

    /**
     * The status all selected pages share, if it can be chosen
     */
    protected function current(array $pages): string|null
    {
        $statuses = array_unique(array_map(
            static fn (Page $page): string => $page->status(),
            $pages
        ));

        if (count($statuses) !== 1) {
            return null;
        }

        $status = $statuses[0];

        return in_array($status, array_column($this->options(), 'value'), true) ? $status : null;
    }

    /**
     * Statuses every selected page can change to,
     * with the texts and icons from the configured options
     *
     * @return list<array<string, mixed>>
     */
    protected function options(): array
    {
        if ($this->options !== null) {
            return $this->options;
        }

        $dialog = $this->statusDialog();
        $common = null;

        foreach ($this->pages() as $page) {
            $options = [];

            // created as Kirby's router creates it
            foreach ($dialog::factory($page->id())->fields()['status']['options'] ?? [] as $option) {
                $options[$option['value']] = $option;
            }

            $common = $common === null ? $options : array_intersect_key($common, $options);
        }

        $common     ??= [];
        $configured   = $this->actions->status['options'] ?? null;

        if ($configured === null) {
            return $this->options = array_values($common);
        }

        $options = [];

        foreach ($configured as $option) {
            if (isset($common[$option['value']]) === false) {
                continue;
            }

            $options[] = [
                ...(array)$common[$option['value']],
                ...array_filter([
                    'icon'  => $option['icon'] ?? null,
                    'info'  => Actions::translate($option['info'] ?? null),
                    'text'  => Actions::translate($option['text'] ?? null),
                    'theme' => $option['theme'] ?? null,
                ], static fn ($value): bool => $value !== null),
            ];
        }

        return $this->options = $options;
    }

    /**
     * @return list<Page>
     * @throws InvalidArgumentException If the list shows other models than pages
     */
    protected function pages(): array
    {
        $pages = $this->selection();

        foreach ($pages as $page) {
            if ($page instanceof Page === false) {
                throw new InvalidArgumentException(
                    message: 'Only pages have a status'
                );
            }
        }

        /** @var list<Page> $pages */
        return $pages;
    }

    /**
     * The class of the status dialog that is registered in the site
     * area, as plugins can replace Kirby's own
     *
     * @return class-string<PageChangeStatusDialogController>
     */
    protected function statusDialog(): string
    {
        $action = $this->kirby->load()->area('site')['dialogs']['page.changeStatus']['action'] ?? null;

        if (
            is_string($action) === true &&
            is_a($action, PageChangeStatusDialogController::class, true) === true
        ) {
            return $action;
        }

        return PageChangeStatusDialogController::class;
    }

    public function submit(): array
    {
        $pages  = $this->pages();
        $status = $this->request->get('status');

        if (
            is_string($status) === false ||
            in_array($status, array_column($this->options(), 'value'), true) === false
        ) {
            throw new InvalidArgumentException(key: 'page.status.invalid');
        }

        // pages with the status keep it, and with it their position
        $pages = array_values(array_filter(
            $pages,
            static fn (Page $page): bool => $page->status() !== $status
        ));

        // permissions, incomplete drafts and other rules of Kirby
        $this->ensure(
            $pages,
            static fn (Page $page) => $page->guards()->ensureExecutable('changeStatus', $status)
        );

        $count = $this->apply(
            $pages,
            static fn (Page $page) => $page->changeStatus($status)
        );

        return $this->success($count, ['page.changeStatus']);
    }
}
