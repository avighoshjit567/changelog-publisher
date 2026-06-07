# xCloud Changelog Publisher

WordPress plugin that turns a GitHub release into a polished, customer-facing changelog
draft using an LLM, rendered into your existing changelog custom post type.

## Install

```bash
composer install --no-dev   # production
```

Then zip the folder (excluding `tests/`) and upload via **Plugins → Add New → Upload**,
or symlink into `wp-content/plugins/`.

## Configure (Changelog Publisher → Settings)

- **GitHub repository** — `owner/repo` (e.g. `xCloudDev/xCloud`)
- **GitHub PAT** — fine-grained, read-only on Contents/Releases (leave blank to keep current)
- **LLM provider** — Claude or OpenAI
- **LLM API key** (leave blank to keep current) + **model**
- **Changelog post type** — pick your existing type from the dropdown
- **Prompt template** — ships with a sensible default; `{{VERSION}}`, `{{DATE}}`, `{{CHANGES}}` tokens
- **Default post status** — `draft` recommended

## Use

Open **Changelog Publisher**, optionally enter a tag (blank = latest release), and click
**Fetch latest release & generate draft**. Review/edit the draft in the editor and publish.

## Notes

- Re-generating the same release tag **updates** the existing draft (no duplicates).
- To match the Essential Blocks design, replace the three template strings in
  `src/Rendering/BlockTemplate.php` (`BlockTemplate::default()`) with markup exported from a
  real changelog post.

## Develop

```bash
composer install
vendor/bin/phpunit
```
