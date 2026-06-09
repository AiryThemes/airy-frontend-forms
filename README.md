# Airy Frontend Forms

Create powerful frontend submission forms for **Advanced Custom Fields (ACF)** and **Secure Custom Fields (SCF)** — let users submit posts from the frontend with custom fields, taxonomies, and file uploads, with full control over which fields, post types, and taxonomies are exposed.

[![CI](../../actions/workflows/ci.yml/badge.svg)](../../actions/workflows/ci.yml)

> This repository is the development source. The released plugin is distributed on
> [WordPress.org](https://wordpress.org/plugins/airy-frontend-forms/) and updated automatically
> from GitHub Releases.

## Features

- Create unlimited frontend forms, each with its own auto-generated shortcode
- Works with **all WordPress post types** (posts, pages, custom post types)
- Choose exactly which **ACF/SCF fields** to display, including repeaters, groups,
  relationships, taxonomy, file/image/gallery, date/time/color and WYSIWYG fields
- Include/exclude the default Post Title, Content and Excerpt fields
- Taxonomy assignment and file uploads from the frontend
- Frontend user dashboard to view, edit and manage submissions
- Drafts / auto-save, submission limits, rate limiting and CAPTCHA protection
- Email notifications and a submission moderation (approve / reject) workflow
- Works with major page builders (Gutenberg, Elementor, Breakdance, etc.)

## Development

Requirements: PHP 8.0+ and WordPress 6.8+. Requires ACF or SCF to be active on the site.

### Coding standards (PHPCS + WPCS)

This project follows the WordPress Coding Standards. The ruleset is in
[`phpcs.xml.dist`](phpcs.xml.dist).

```bash
composer global require "squizlabs/php_codesniffer" "wp-coding-standards/wpcs" \
  "phpcsstandards/phpcsextra" "phpcsstandards/phpcsutils" \
  "dealerdirect/phpcodesniffer-composer-installer"

phpcs        # check
phpcbf       # auto-fix
```

Every pull request automatically runs **PHPCS** and the official **WordPress Plugin Check**
(see [`.github/workflows/ci.yml`](.github/workflows/ci.yml)). PRs should be green before merging.

### Building a release ZIP

Development files (`.github`, `phpcs.xml.dist`, `.distignore`, etc.) are excluded from the
distributed package via [`.distignore`](.distignore):

```bash
wp dist-archive . ../airy-frontend-forms.zip
```

## Release / deploy

1. Bump the version in `airy-frontend-forms.php` (header + `AFFCF_VERSION`) and
   `readme.txt` (`Stable tag`), and add a changelog entry.
2. Merge to `main`.
3. Publish a **GitHub Release** tagged with the version (e.g. `1.0.1`).
4. The **Deploy to WordPress.org** workflow pushes it to the plugin SVN automatically.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Issues and pull requests are welcome.

## License

GPL-2.0-or-later. See plugin headers for details.
