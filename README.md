# Kirby Batch Actions

Change the status or fields of many pages and files at once in the [Kirby CMS](https://getkirby.com) Panel. The plugin extends the `batch` option of Kirby's page and file lists.

## Requirements

- Kirby 6.0.1 or later in the Kirby 6 series
- PHP 8.3+

## Installation

```bash
composer require grommasdietz/kirby-batch-actions
```

> [!TIP]
> For a manual install, download the **Source code (zip)** archive of a GitHub release and copy it to `site/plugins/kirby-batch-actions`.

## Quickstart

Name the actions in the `batch` option of a `pagelist` or `filelist` field:

```yaml
# site/blueprints/pages/notes.yml
fields:
  notes:
    type: pagelist
    batch:
      status: true
      fields:
        - category
        - featured
      delete: true
```

Editors select notes and change them together. **Change status** offers the statuses of the note blueprint, **Edit** opens a dialog with `category` and `featured` for all selected notes, and **Delete** works as in Kirby. See [usage](docs/usage/index.md) to limit the statuses, name and color the buttons.

### Documentation

- [Usage](docs/usage/index.md): Options, the status and field actions and what happens to the selection
- [Architecture](docs/usage/architecture.md): How the plugin builds on Kirby

All guides, including [contributions](docs/contributions/index.md) and [maintenance](docs/maintenance/index.md), are listed in the [documentation](docs/index.md).

---

## Project information

- [Changelog](CHANGELOG.md)
- [Security policy and reporting](SECURITY.md)
- [Contributing](CONTRIBUTING.md)

---

## License

[MIT](LICENSE.md) © 2026 Grommas Dietz
