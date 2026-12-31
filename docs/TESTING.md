# Verification, 2026-12-31

- PHP 8.4.29: all 7 PHP files lint clean; 41 audit tests passed.
- Joomla 6.2.2 official package: 5 command execution cases (success, findings, input error, canonical mismatch and text output), plus real CMS service provider/event subscriber registration with a synthetic registry and no database.
- Smoke test: 33 public HTML snapshots from two Joomla sites were parsed without errors. Nine pages received an advisory about non-explicit image dimensions; this does not prove layout shift.
- Installation ZIP: manifest and all 7 archive members inspected; archive integrity checked.
- Full database-backed Joomla installation/uninstallation is **not verified**: the isolated MariaDB initialized successfully but its UNIX socket could not be created in this execution environment. No production site was modified. Before declaring stable release, install the ZIP into a disposable Joomla 6 site, enable it, run the command and uninstall; compare the frontend before and after.
