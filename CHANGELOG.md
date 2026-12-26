# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.1.1] - 2026-12-26

### Fixed

- Deleting a page follows laravel-wiki 1.4's `delete_requires_admin` option: when the wiki turns it on, only wiki admins can delete pages from the panel (the delete action, bulk delete and the edit page's delete button). With the option off, the default, nothing changes. Requires laravel-wiki ^1.4.

## [1.1.0] - 2026-12-26

### Fixed

- **Privacy: the panel now honours the wiki's spaces and permissions** (laravel-wiki 1.3). Before, anyone who could use the panel could read any page, private ones included, and anyone with `wiki-edit` could edit or delete any page. Now pages someone may not read are left out of the pages table, the reader, the history, global search, Recent changes, Wanted pages and What links here (opening one answers 404), and editing, deleting, bulk deleting and restoring a page need the wiki's `edit` permission on it. Wikis without private spaces or grants see no change.

### Added

- A *Space* picker on the create and edit forms, shown when the user may add pages to more than one space: new pages go into the chosen space (the default space otherwise), and changing it moves the page.
- Translations: every string the panel shows is in `lang/en/wiki.php`, publishable with `--tag=filament-wiki-lang`. English output is unchanged.
- The plugin's `<style>` tag carries the CSP nonce set with `Vite::useCspNonce()`.

### Changed

- Requires ruvelo/laravel-wiki 1.3 or later (spaces and permissions).
- CI tests PHP 8.5 too, runs weekly, and runs the suite on MySQL 8.4, MariaDB 11 and PostgreSQL 17 as well as SQLite.
- Dependabot widens version constraints instead of replacing them, and GitHub Actions were updated (checkout v7, upload-pages-artifact v5, deploy-pages v5).

## [1.0.0] - 2026-10-08

### Added

- `WikiPlugin` for Filament 4 and 5 panels, with fluent options: navigation group, label, icon and sort; the URL slug; who can edit (`canEdit()`, the wiki's `wiki-edit` gate by default); the reader page; links to the public wiki; and each dashboard widget.
- A Pages resource: title, last edited, last editor, revision and backlink counts; search over titles and text; sorting; delete and bulk delete with confirmation.
- Create and edit pages with Filament's Markdown editor beside a live preview rendered by the wiki itself, so `[[links]]` and red links show as you type. An edit summary goes into the history.
- Saving only through the wiki's `Page::draft()` and `commit()`: every save records a revision, re-indexes links and fires `PageSaved`. The editor remembers the revision it started from and refuses to overwrite a newer save, with a clear notification and the editor's text kept.
- A History page: every revision with its author and summary, a line diff for each, and Restore, which saves the old version as a new revision.
- A Reader page: the page rendered with the wiki's renderer, links kept inside the panel, red links opening the create form with the title filled in, an outline, and what links here.
- Dashboard widgets: Recent changes, and Wanted pages (red links, most linked first, with a button to write them).
- Laravel Boost guidelines (`resources/boost/guidelines/core.blade.php`).
- Screenshots of a Halyard admin panel, and a gallery site on GitHub Pages.

[Unreleased]: https://github.com/Ruvelo/filament-wiki/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/Ruvelo/filament-wiki/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/filament-wiki/releases/tag/v1.0.0
