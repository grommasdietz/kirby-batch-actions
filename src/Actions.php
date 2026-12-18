<?php

namespace GrommasDietz\BatchActions;

use Kirby\Exception\InvalidArgumentException;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\Str;

/**
 * The batch actions of a list, from its extended `batch` option:
 *
 * ```yaml
 * batch: true          # deletion, as in Kirby
 * batch: status        # status changes only
 * batch:
 *   delete: true
 *   status:
 *     label: Archive
 *     theme: positive
 *     options:
 *       - unlisted
 *   fields:
 *     - paid
 * ```
 *
 * Every form besides `true` only has the actions it names.
 */
final class Actions
{
    /**
     * Statuses Kirby knows
     */
    private const array STATUSES = ['draft', 'listed', 'unlisted'];

    /**
     * Theme of the buttons, as Kirby's save button,
     * next to the red delete button
     */
    private const string THEME = 'notice';

    /**
     * Keys of an action
     */
    private const array KEYS = [
        'fields' => ['fields', 'icon', 'label', 'theme'],
        'status' => ['icon', 'label', 'options', 'theme'],
    ];

    /**
     * @param array{label: mixed, icon: string|null, theme: string|null, options: list<array<string, mixed>>|null}|null $status
     * @param array{label: mixed, icon: string|null, theme: string|null, fields: list<string>}|null $fields
     */
    public function __construct(
        public readonly bool $delete = false,
        public readonly array|null $status = null,
        public readonly array|null $fields = null,
    ) {
    }

    /**
     * Whether the list shows its batch selection
     */
    public function enabled(): bool
    {
        return $this->delete === true || $this->hasActions() === true;
    }

    /**
     * @param bool $pages Whether the list shows pages, the only models with a status
     * @throws InvalidArgumentException If the option is invalid
     */
    public static function from(mixed $batch, bool $pages = true): self
    {
        if ($batch === null || $batch === false) {
            return new self();
        }

        if ($batch === true) {
            return new self(delete: true);
        }

        if (is_string($batch) === true) {
            $batch = [$batch => true];
        }

        if (is_array($batch) === false || array_is_list($batch) === true) {
            throw new InvalidArgumentException(
                message: 'The batch option must be true, false, an action or a map of actions'
            );
        }

        $delete = $batch['delete'] ?? false;
        unset($batch['delete']);

        if (is_bool($delete) === false) {
            throw new InvalidArgumentException(
                message: 'The batch option "delete" must be true or false'
            );
        }

        $status = null;
        $fields = null;

        foreach ($batch as $name => $config) {
            if ($name === 'status') {
                $status = self::status($config, $pages);
            } elseif ($name === 'fields') {
                $fields = self::fields($config);
            } else {
                throw new InvalidArgumentException(
                    message: 'The batch action "' . $name . '" does not exist. Use "delete", "status" or "fields"'
                );
            }
        }

        return new self(delete: $delete, status: $status, fields: $fields);
    }

    /**
     * Whether there are actions besides deletion
     */
    public function hasActions(): bool
    {
        return $this->status !== null || $this->fields !== null;
    }

    /**
     * The actions for the Panel: what the list offers
     * and the label, icon and theme of each button
     *
     * @return array{delete: bool, status: array{label: string, icon: string, theme: string|null}|null, fields: array{label: string, icon: string, theme: string|null}|null}
     */
    public function toProps(): array
    {
        return [
            'delete' => $this->delete,
            'status' => $this->button($this->status, 'page.changeStatus', 'circle-half'),
            'fields' => $this->button($this->fields, 'edit', 'edit'),
        ];
    }

    /**
     * @return array{label: string, icon: string, theme: string|null}|null
     */
    private function button(array|null $action, string $label, string $icon): array|null
    {
        if ($action === null) {
            return null;
        }

        return [
            'label' => self::translate($action['label'] ?? null) ?? self::translate($label) ?? $label,
            'icon'  => is_string($action['icon'] ?? null) === true ? $action['icon'] : $icon,
            'theme' => self::theme($action['theme'] ?? null),
        ];
    }

    /**
     * Checks the keys of an action and returns its config
     *
     * @return array<string, mixed>
     */
    private static function config(string $action, mixed $config): array
    {
        if ($config === true || $config === null) {
            return [];
        }

        if (is_array($config) === false || array_is_list($config) === true) {
            throw new InvalidArgumentException(
                message: 'The batch action "' . $action . '" must be true or a map of options'
            );
        }

        foreach (array_keys($config) as $key) {
            if (in_array($key, self::KEYS[$action], true) === false) {
                throw new InvalidArgumentException(
                    message: 'The batch action "' . $action . '" has no option "' . $key . '". Use "' . implode('", "', self::KEYS[$action]) . '"'
                );
            }
        }

        foreach (['icon', 'theme'] as $key) {
            if (isset($config[$key]) === true && is_string($config[$key]) === false) {
                throw new InvalidArgumentException(
                    message: 'The ' . $key . ' of the batch action "' . $action . '" must be a string'
                );
            }
        }

        return $config;
    }

    /**
     * `fields: [paid, dueDate]`, `fields: paid` or a map with `fields`
     *
     * @return array{label: mixed, icon: string|null, theme: string|null, fields: list<string>}
     */
    private static function fields(mixed $config): array
    {
        if (is_string($config) === true || (is_array($config) === true && array_is_list($config) === true)) {
            $config = ['fields' => $config];
        }

        $config = self::config('fields', $config);
        $names  = $config['fields'] ?? [];
        $names  = is_string($names) === true ? [$names] : $names;

        if (is_array($names) === false || $names === []) {
            throw new InvalidArgumentException(
                message: 'The batch action "fields" needs the names of the fields to change'
            );
        }

        foreach ($names as $name) {
            if (is_string($name) === false || $name === '') {
                throw new InvalidArgumentException(
                    message: 'The batch action "fields" only accepts field names'
                );
            }
        }

        return [
            'label'  => $config['label'] ?? null,
            'icon'   => $config['icon'] ?? null,
            'theme'  => $config['theme'] ?? null,
            'fields' => array_values(array_unique(array_map(Str::lower(...), $names))),
        ];
    }

    /**
     * Options as a list of statuses, of option maps
     * with `value`, or as a map of statuses and texts
     *
     * @return list<array<string, mixed>>
     */
    private static function options(mixed $options): array
    {
        if (is_string($options) === true) {
            $options = [$options];
        }

        if (is_array($options) === false || $options === []) {
            throw new InvalidArgumentException(
                message: 'The options of the batch action "status" must list at least one status'
            );
        }

        $result = [];

        foreach ($options as $key => $option) {
            $option = match (true) {
                is_string($key) === true && is_array($option) === true => ['value' => $key, ...$option],
                is_string($key) === true                                => ['value' => $key, 'text' => $option],
                is_string($option) === true                             => ['value' => $option],
                default                                                 => $option
            };

            $value = is_array($option) === true ? ($option['value'] ?? null) : null;

            if (in_array($value, self::STATUSES, true) === false) {
                throw new InvalidArgumentException(
                    message: 'The batch action "status" only accepts the statuses "draft", "listed" and "unlisted"'
                );
            }

            $result[$value] = array_intersect_key($option, array_flip(['icon', 'info', 'text', 'theme', 'value']));
        }

        return array_values($result);
    }

    /**
     * @return array{label: mixed, icon: string|null, theme: string|null, options: list<array<string, mixed>>|null}
     */
    private static function status(mixed $config, bool $pages): array
    {
        if ($pages === false) {
            throw new InvalidArgumentException(
                message: 'The batch action "status" is only available in page lists'
            );
        }

        $config = self::config('status', $config);

        return [
            'label'   => $config['label'] ?? null,
            'icon'    => $config['icon'] ?? null,
            'theme'   => $config['theme'] ?? null,
            'options' => array_key_exists('options', $config) === true ? self::options($config['options']) : null,
        ];
    }

    /**
     * The theme of a button. `passive` turns the color off: the button
     * gets no theme, as Kirby's own `passive` dims the icon.
     */
    private static function theme(mixed $theme): string|null
    {
        if (is_string($theme) === false || $theme === '') {
            return self::THEME;
        }

        return in_array($theme, ['passive', 'passive-icon'], true) === true ? null : $theme;
    }

    /**
     * Translates a key, a template or a map of translations
     */
    public static function translate(mixed $value): string|null
    {
        if (is_string($value) === false && is_array($value) === false) {
            return null;
        }

        $text = I18n::translate($value, $value);

        return is_string($text) === true ? $text : null;
    }
}
