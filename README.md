# Kirby Batch Actions

Change the status or fields of many pages and files at once in the [Kirby CMS](https://getkirby.com) Panel. The plugin extends the `batch` option of Kirby's page and file lists, so editors no longer open each entry.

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

Turn on the batch selection of a `pagelist` or `filelist` field:

```yaml
# site/blueprints/pages/notes.yml
fields:
  notes:
    type: pagelist
    batch: true
```

Editors select entries and change their status or fields together, next to deleting them. Name the actions to offer only some of them, see the [options](docs/usage/index.md#options).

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
