# WEB-S SEO Inspector for Joomla 6

A small, read-only Joomla console plugin for developers who want to catch rendered HTML regressions before they ship a Joomla site. It intentionally does not change templates, menus, articles, metadata, database records or front-end behaviour.

## Install

1. Download the installable ZIP from a release (not the whole source archive).
2. In Joomla 6, go to **System → Install → Extensions** and upload the ZIP.
3. Go to **System → Manage → Plugins**, find **Console - WEB-S SEO Inspector**, and enable it.
4. From the Joomla root, with the hosting account's CLI PHP 8.3 or newer and the DOM extension, verify the command: `php cli/joomla.php ws:seo-inspect --help`.

## Usage

Save rendered UTF-8 HTML from the page you are authorized to inspect (for example in a temporary audit directory), then run:

```sh
php cli/joomla.php ws:seo-inspect page.html
php cli/joomla.php ws:seo-inspect page.html --expect-canonical=https://example.org/page --format=json
```

The command can consume standard input:

```sh
curl --fail --silent --show-error --max-time 30 https://example.org/page \
  | php cli/joomla.php ws:seo-inspect - --format=json
```

The URL fetch above is controlled by the operator and is separate from the plugin. The plugin itself never makes an HTTP request. Use a fresh public page or a sanitized snapshot; take care not to save personal or authenticated content unnecessarily.

### Report

- Missing, empty or duplicate document titles and meta descriptions.
- Heading structure and missing document language.
- Missing or duplicate canonical links, non-absolute URLs, optional exact canonical mismatch.
- Explicit noindex/none directives: informational, because some pages intentionally should not be indexed.
- Missing image alt (empty decorative alt is permitted) and dimension attributes (advisory, because CSS may already reserve space).
- Duplicate hreflang declarations and a basic language/URL syntax review.
- JSON-LD parsing (syntax only), duplicate HTML IDs, missing social metadata.

Output is English, with stable machine-readable codes and summary counts. JSON output is suitable for automation. Exit **0**: no error findings (warnings may remain); **1**: error findings; **2**: invalid input or execution failure. A missing required CLI argument is handled by the Joomla console framework. The canonical comparison is exact by design: pass the site's own preferred URL including its trailing slash convention.

## Limits and privacy

The plugin processes at most 5 MiB of UTF-8 HTML, using a local file or stdin. There is no endpoint, database schema, telemetry, outbound HTTP, or auto-remediation. The report does not reproduce page contents or inspected URLs. It uses libxml's HTML parser (not a browser rendering engine); JavaScript-injected content must be present in the supplied snapshot. It cannot establish indexation, rankings, rendered accessibility, structured-data eligibility, CSS layout shift, HTTP response headers, or reciprocal hreflang links. The checks are practical diagnostics, not search-engine ranking guarantees.

## Development

```sh
find plugin tests -name '*.php' -exec php -l {} \;
php tests/run.php
php tests/integration.php /path/to/unpacked/joomla-6
python3 build.py
```

See [Russian documentation](docs/README.ru.md), [security reporting](SECURITY.md), [contributing](CONTRIBUTING.md), and [changelog](CHANGELOG.md).

License: GPL-2.0-or-later. No client code is included. Joomla is a trademark of Open Source Matters, Inc.; this independent extension is not affiliated with or endorsed by the Joomla project.
