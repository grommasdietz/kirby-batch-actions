# Architecture

## PHP

- `Actions` reads and checks the extended `batch` option
- `Field\HasBatchActions` turns the option into Kirby's boolean `batch` prop before the field is created. It adds the `batchActions` prop, the dialogs `batch/status` and `batch/fields` and the `update` permission of page entries. Without the `delete` action, it refuses Kirby's batch deletion as well
- `Field\PageListField` and `Field\FileListField` replace Kirby's field classes with the trait
- `Dialog\BatchDialogController` reads the selection from the list, checks every entry, then changes each one as stored at that moment, as Kirby's batch deletion does. A status change can renumber the listed pages that follow
- `Dialog\StatusDialogController` changes the status. `Dialog\FieldsDialogController` saves the fields

## Panel

- `index.js` extends `k-pagelist-field` and `k-filelist-field` once all plugins are installed. It builds on what other plugins registered under these names, as the Panel keeps one component per name
- `k-batch-fields-dialog` submits the IDs and the fields the editor changed

## In another field class

Kirby registers one class per field type. A plugin that replaces the `pagelist` or `filelist` field extends the classes of this plugin to keep the actions:

```php
use GrommasDietz\BatchActions\Field\PageListField;

class MyPageListField extends PageListField
{
}
```

The trait `GrommasDietz\BatchActions\Field\HasBatchActions` works in any class that extends Kirby's `PageListField` or `FileListField`.

---

Next: Continue with [Contributions](../contributions/index.md)
