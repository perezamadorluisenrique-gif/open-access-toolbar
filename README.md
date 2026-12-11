# Readwell Bar

Free WordPress plugin that helps site owners find and fix accessibility problems:

- **Accessibility Check** (Tools > Accessibility Check): content of every public post, and a full-page check of any page you choose. Each result has a severity (critical, serious, moderate), a plain-language "why" and "how to fix", and its WCAG 2.2 success criterion.
- **Fixes you can switch on** (Settings > Accessibility): skip link, focus outline, page language, pinch zoom, names for unlabelled fields and icon links/buttons. Real changes to the page's HTML/CSS, all off by default, applied only where the right value can be worked out from the page.
- **Accessibility statement generator**: a short form that creates a draft statement page (W3C structure, EU/EAA and US/ADA sections). It is a template, not legal advice.
- **Visitor toolbar** (optional, off on new installs): text size, spacing, contrast, readable font and more.

No account, no external service, no cookies, no tracking. The plugin never claims to make a site "compliant" with any law.

The wordpress.org listing text lives in [readme.txt](readme.txt).

## Development

| Job | Command |
|---|---|
| Install dev tools | `composer install` |
| Lint (PHP syntax) | `composer lint` |
| Coding standards (WPCS + PHP 7.4 compatibility) | `vendor/bin/phpcs` |
| Unit tests (checker, settings, theme checks) | `vendor/bin/phpunit` |
| Build the release copy and zip | `bin/build.sh` → `build/readwell-bar/`, `build/readwell-bar.zip` |
| Browser test on real WordPress (SQLite) | `bin/e2e.sh` (`WP_VERSION=6.5 bin/e2e.sh` for the oldest supported; `SHOTS=$PWD/.wordpress-org` refreshes the screenshots) |
| Plugin Check | `wp plugin check readwell-bar --include-experimental` on a site with the built copy installed |

CI (`.github/workflows/ci.yml`) runs all of the above on pull requests and on `main`.

`.wordpress-org/` holds the directory screenshots; they go to the SVN `assets/` folder, not into the plugin zip.

## Code map

| File | What it does |
|---|---|
| `includes/class-oatb-checker.php` | Pure HTML analysis (WP HTML API); issue types with severity, WCAG reference, why and fix |
| `includes/class-oatb-scanner.php` | Content check in batches; full-page check through a loopback request to the site's own page |
| `includes/class-oatb-fixes.php` | Server-side fixes: an output buffer on front-end page views, pure `OATB_Fixes::apply()` |
| `includes/class-oatb-statement.php` | Statement form values and the generated block markup |
| `includes/class-oatb-admin.php` | The two admin screens, AJAX and admin-post handlers |
| `includes/class-oatb-frontend.php`, `assets/toolbar.js`, `assets/page.css` | Visitor toolbar, skip link and focus outline |

## Hooks

| Hook | Type | Use |
|---|---|---|
| `oatb_check_post_types` | filter | Post types the content check reads |
| `oatb_issue_types` | filter | Add issue types (label, why, fix, severity, wcag, wcag_name, level, doc) |
| `oatb_post_issues` | filter | Add or remove findings for one post (`$issues, $post_id, $html`) |
| `oatb_check_finished` | action | A content check finished (`$results`), e.g. to keep a history |
| `oatb_page_check` | filter | Result of a full-page check (`$result, $post_id, $html`) |
| `oatb_check_screen_after` | action | Print more panels at the end of Tools > Accessibility Check |
| `oatb_apply_fixes` | filter | Return false to skip the server-side fixes on a request |
| `oatb_fixed_page_html` | filter | Page HTML after the built-in fixes (`$fixed, $original, $fixes`) |
| `oatb_fix_keywords` | filter | Class-name words that name icon links and buttons |
| `oatb_vague_link_texts` | filter | Link texts reported as not saying where a link goes |
| `oatb_statement_sections` | filter | Sections of the generated statement |
| `oatb_show_toolbar` | filter | Return false to hide the toolbar on a request |

## License

GPL-2.0-or-later.
