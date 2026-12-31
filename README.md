# Pressylo

A complete online newspaper for WordPress, made of two free products:

| Part | What it does | Folder |
|---|---|---|
| **Pressylo** (plugin) | Articles, editorial workflow, roles, advertising, SEO, AI, API and automation, in a control panel of its own: the Newsroom | [`plugin/`](plugin/) |
| **Pressylo Daily** (theme) | Shows the whole newspaper to its readers, ready to use after installation | [`theme/`](theme/) |

> **Status: in development, Phase 0.** Not ready for real websites yet.

## Documents

- [Project plan](docs/pressylo.md): what is built, and in which order
- [Plugin architecture](docs/plugin-architecture.md)
- [Theme architecture](docs/theme-architecture.md)
- [Developer guide](docs/developer-guide.md): child themes, own layouts, hooks
- [Brand guideline](docs/brand/README.md): logo, colors, sizes for WordPress and Facebook

## Requirements

WordPress 7.0 or newer, PHP 8.3 or newer, MySQL 5.7 or MariaDB 10.3 or newer.

## For developers

```
npm ci            # tools for JavaScript and CSS
composer install  # tools for PHP
npm run setup     # switches on the checks before each commit
npm run check     # secrets, names, authors
```

All tests run on GitHub. Security problems: see [SECURITY.md](SECURITY.md).

## Licence

Plugin: GPL-3.0-or-later. Theme: GPL-2.0-or-later. Made by [Degird](https://degird.com/).
