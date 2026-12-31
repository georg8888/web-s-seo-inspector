# WEB-S SEO Inspector: v0.1.0

One read-only Joomla 6 console capability for automated regression checks of rendered HTML. Operator supplies a saved UTF-8 HTML page or standard input, optionally an expected canonical URI. No connection to an arbitrary URL, no database changes, no telemetry, no web endpoint, no page-load overhead.
 
Checks: document title, description, H1, HTML language, robots directives, canonical URL presence/duplicates/relative or mismatch, hreflang declarations, image alt availability (empty alt is allowed), explicit dimensions (advisory), JSON-LD syntax (not rich-results validity), duplicate HTML IDs. Findings use stable codes and aggregate counts only. Missing Open Graph fields are optional advisory findings. No ranking claim. No automatic changes.
 
CLI supports text and JSON, exit 0 = no error findings, 1 = errors, 2 = input or execution failure. Input limited to 5 MiB; regular local files (no URL or PHP wrappers), or stdin. Do not echo inspected HTML or URLs; libxml network disabled. PHP 8.3+ DOM, Joomla 6.x; no extra dependencies. GPL-2.0-or-later, subject to owner's approval before publishing.
 
Files: plugin/ (installable manifest, DI, command, audit engine); examples/ (synthetic fixture); tests/ (PHP assertion harness, integration with Joomla classes if available); docs/ and README. Test php -l, php tests/run.php then php tests/integration.php <Joomla folder>; package python3 build.py. Acceptance: bad fixture flags issues; good fixture has no errors; empty alt and noindex report correctly; hostile markup cannot execute code or network; command JSON and text produce expected exit codes; installation in clean Joomla verified where feasible.
