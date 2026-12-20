# Kirby Batch Actions

Extends the `batch` option of page and file lists. Besides deleting entries, editors change the status or fields of all selected entries at once, without opening each one.

## Requirements

- Kirby 6.0.1 or later, below 7. Checked against Kirby 6.0.2
- PHP 8.3 or later

## Installation

The repository is private for now. Add it to the `composer.json` of the site and require the plugin:

```bash
composer config repositories.kirby-batch-actions vcs https://github.com/grommasdietz/kirby-batch-actions
composer require grommasdietz/kirby-batch-actions:dev-main
```

Composer suggests these plugins, which work together with this one:

- [kirby-status-transitions](https://github.com/grommasdietz/kirby-status-transitions#readme): Offers only the statuses that a page may change to

---

## Usage

`batch: true` keeps Kirby's batch deletion:

```yaml
clients:
  type: pagelist
  batch: true
```

Every other form only has the actions it names, here the status action without deletion:

```yaml
clients:
  type: pagelist
  batch: status
```

Name the action and limit the statuses it offers:

```yaml
clients:
  type: pagelist
  batch:
    status:
      label: grommasdietz.office.batch.status
      options:
        - value: unlisted
          text: grommasdietz.office.status.archived
        - value: listed
          text: grommasdietz.office.status.valid
```

Change fields of the selected entries:

```yaml
clients:
  type: pagelist
  batch:
    fields:
      - category
      - paid
```

Name `delete` to keep deletion next to other actions:

```yaml
clients:
  type: pagelist
  batch:
    delete: true
    status: true
```

Legacy `pages` and `files` sections work as well, as Kirby turns them into `pagelist` and `filelist` fields.

### Options

| Option   | Value                                                                              | Default |
| -------- | ---------------------------------------------------------------------------------- | ------- |
| `delete` | `true` or `false`                                                                  | `false` |
| `status` | `true`, or a map with `label`, `icon`, `theme` and `options`                       | none    |
| `fields` | A field name, a list of names, or a map with `fields`, `label`, `icon` and `theme` | none    |

`label`, `text` and `info` take a translation key, translations by language or plain text. Without `label`, the buttons use Kirby's “Change status” and “Edit”. An unknown action or option shows an error in place of the list, as Kirby does for invalid fields.

### Theme

The buttons are orange by default, as Kirby's save button, next to the red delete button. `theme` sets another theme of the Panel. The name alone colors the whole button. With `-icon` at the end, only the icon takes the color. `passive` turns the color off:

```yaml
batch:
  status:
    theme: positive-icon
  fields:
    fields: paid
    theme: passive
```

| Theme                 | Color                                   |
| --------------------- | --------------------------------------- |
| `negative` or `error` | Red, as Kirby's delete button           |
| `notice`              | Orange, as Kirby's save button, default |
| `warning`             | Yellow                                  |
| `positive`            | Green                                   |
| `info`                | Blue                                    |
| `love`                | Pink                                    |
| `passive`             | None                                    |

The color names `red`, `orange`, `yellow`, `green`, `blue`, `pink`, `aqua` and `purple` work as well. The delete button keeps Kirby's red.

### Status options

Without `options`, the dialog offers the statuses of the page blueprint. `options` limits them and sets their order, text and icon:

```yaml
options: unlisted
```

```yaml
options:
  - unlisted
  - listed
```

```yaml
options:
  unlisted: Archived
  listed: Valid
```

```yaml
options:
  - value: unlisted
    text: Archived
    icon: archive
```

Options take `value`, `text`, `icon`, `info` and `theme`, as the options of Kirby's status dialog. With one status left, the dialog asks for confirmation instead of offering a choice, e.g. for an archive button:

```yaml
batch:
  status:
    label: Archive
    icon: archive
    options: unlisted
```

The status action exists in page lists only.

### Fields

Name the fields as in the blueprints of the entries. The dialog shows the ones that every selected entry has with the same type. Fields without a value, such as `info` or `headline`, are left out.

---

## Behavior

### Selection

- The selection bar shows a button for each action, with the number of selected entries
- The delete button is hidden when none of the entries on the page of the list can be deleted, e.g. with `options.delete: false` in their blueprint
- An entry can be selected when it allows one of the actions. A button is disabled while a selected entry does not allow its action
- Only entries of the list can change. The server checks every selected entry, also those selected on another page of the list

### Status

- The dialog offers the statuses that every selected page can change to. It reads them from the status dialog of each page, so Status Transitions and other plugins that limit these options apply
- Pages that already have the chosen status keep it, and with it their position
- Kirby's rules apply, such as `options.changeStatus` and incomplete drafts

### Field values

- The dialog fills in the values that all selected entries share. A field with different values stays empty and says so in its help
- Only the fields the editor changes are saved. The other fields keep the value of each entry
- Each entry validates the new values with its own blueprint, as in its view
- The batch saves the current language
- Unsaved changes of an entry keep their other fields and take the new values, so publishing them later does not undo the batch. Changes that equal the saved content afterwards are removed, as in Kirby
- An entry with unsaved changes of another user is locked and stops the batch

### All or nothing

- Every selected entry is checked before the first one changes. If one fails, nothing changes, and the error lists each entry with its reason
- A failure while saving is unexpected after these checks. It stops the batch, and the error says how many entries have changed
- After the batch, the lists update without reloading the view, so unsaved changes and open drawers stay

### With other plugins

- [Kirby Blueprint Areas](https://github.com/grommasdietz/kirby-blueprint-areas) routes the dialogs of the fields in an area, so the actions work there as in a page view
- [kirby-model-drawer](https://github.com/grommasdietz/kirby-model-drawer#readme) keeps its drawer open, as the batch does not reload the view
- [kirby-open](https://github.com/grommasdietz/kirby-open#readme) replaces the same field classes. It extends the classes of this plugin when both run, so `open: drawer` and the batch actions combine
- [kirby-state-field](https://github.com/grommasdietz/kirby-state-field#readme) extends the list classes of this plugin, or those of kirby-open, for its columns
- [kirby-status-transitions](https://github.com/grommasdietz/kirby-status-transitions#readme) limits the status options, see [Status](#status)

---

## How it works

### PHP

- `Actions` reads and checks the extended `batch` option
- `Field\HasBatchActions` turns the option into Kirby's boolean `batch` prop before the field is created. It adds the `batchActions` prop, the dialogs `batch/status` and `batch/fields` and the `update` permission of page entries. Without the `delete` action, it refuses Kirby's batch deletion as well
- `Field\PageListField` and `Field\FileListField` replace Kirby's field classes with the trait
- `Dialog\BatchDialogController` reads the selection from the list, checks every entry, then changes each one as stored at that moment, as Kirby's batch deletion does. A status change can renumber the listed pages that follow
- `Dialog\StatusDialogController` changes the status. `Dialog\FieldsDialogController` saves the fields

### Panel

- `index.js` extends `k-pagelist-field` and `k-filelist-field` once all plugins are installed. It builds on what other plugins registered under these names, as the Panel keeps one component per name
- `k-batch-fields-dialog` submits the IDs and the fields the editor changed

### In another field class

Kirby registers one class per field type. A plugin that replaces the `pagelist` or `filelist` field extends the classes of this plugin to keep the actions:

```php
use GrommasDietz\BatchActions\Field\PageListField;

class MyPageListField extends PageListField
{
}
```

The trait `GrommasDietz\BatchActions\Field\HasBatchActions` works in any class that extends Kirby's `PageListField` or `FileListField`.

---

## Tests

`composer test:checks` runs [tests/batch.php](tests/batch.php), which is part of `composer verify`. It creates a temporary site with the plugins of this project and runs both dialogs: options, selection, status changes with renumbering and Status Transitions, all-or-nothing checks, locks, unsaved changes and file lists.

---

## Limitations

> [!IMPORTANT]
> The plugin replaces the classes of the `pagelist` and `filelist` fields and extends their internal Panel components. Test it again after every Kirby update. Another plugin that replaces one of these classes must extend this plugin's classes, as kirby-open does.

- Fields whose options or queries depend on the entry, such as pickers or selects with `query`, take them from the first selected entry
- A field with different values is only saved when the editor changes it. To empty it, enter a value and remove it again. To turn off a toggle, turn it on and off
- `when` conditions that refer to fields outside the dialog are removed, so these fields always show
- kirby-open detects this plugin by its classes. It loads after this plugin by its folder name, or through Composer's autoloader

## License

[GD Commercial Plugin License](LICENSE.md) © 2026 Grommas Dietz
