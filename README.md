# CRM Agent — GitHub release repository

This is the **development repository**, not a WordPress installation package.
Extract this archive into the root of your own public GitHub repository.
Keep the folder `crm-agent/` and `.github/workflows/release.yml` in the root.

## First installation

1. Back up WordPress including its database and CRM encryption key.
2. On staging, install **crm-agent-v1.2.0-standalone.zip** in place of V1.1.9.
3. Open WordPress → CRM Agent → Security & upgrades → GitHub plugin updates.
4. Enter your public repository URL (or `owner/repo`), confirm that you control
   or trust the source, and save.
5. Click **Check for updates now** to verify the release source. The same or
   older version is not offered. An unconfigured repository never updates.

The updater is scoped to the existing `crm-agent/crm-agent.php` plugin.
Requires WordPress 5.8+ and PHP 7.4+. It does not require a GitHub token for a
public repository. A private repository is not supported in this build.
WordPress background checks normally run twice daily; WP-Cron/hosting and
network access must work. The native Plugins/Updates screens offer upgrades,
not an automatic installation by default. WordPress's own per-plugin
auto-update switch is optional. On multisite, configure the shared repository
as a super-admin and visit the main site to schedule checks.

## Publish releases

Option A: use the included GitHub Actions workflow.

- Push the source to the repository. Enable Actions if required.
- Each release must update **both** the plugin header Version and
  `CRMA_VERSION` in `crm-agent/crm-agent.php`; keep the cache-busting version
  references in frontend.php and workspace.php synchronized.
- Commit the changes, then push a stable annotated tag, e.g.:

```bash
git add .
git commit -m "Release CRM Agent 1.2.1"
git push origin main
git tag -a v1.2.1 -m "CRM Agent 1.2.1"
git push origin v1.2.1
```

The workflow lints PHP/JS, runs the bundled CLI regression suite, packages only
runtime files and publishes the native GitHub Release asset if tests pass.
It requires GitHub-hosted runner prerequisites and permission to create
releases. No separate read/write personal access token is needed; the
workflow uses its scoped GitHub Actions token for publishing.

Option B: create a GitHub Release manually. Use a stable version tag
`v1.2.1`, mark it as Latest, and attach the real
`crm-agent-v1.2.1-standalone.zip` (not GitHub's Source code ZIP, not the
development source bundle). The updater uses GitHub's published SHA-256
asset digest; the ZIP must be at most 6 MB, have root `crm-agent/` and
match its version and compatibility headers. Do not overwrite the assets
of an existing release. Publish a new version instead.

To build the same runtime archive locally from this source:

```bash
python3 crm-agent/tests/build_release.py --verify-tag v1.2.0 --output dist
```

## Security and staging

A repository you configure is a trusted software publisher: anything that
can publish a release there may ship executable code. Use MFA, protected
tags and restricted release permissions; enable immutable releases if
available. The asset SHA-256 digest comes from GitHub's trusted HTTPS
release metadata; it is an integrity check, not an independent signature.
Never push API keys, backups, customer data, WordPress database dumps or
configuration files into a public repository. Source and fixtures supplied
here contain synthetic test data only.

Do not install the development source ZIP in WordPress; it contains tests.
Review the version in staging and use the native update prompt; no plugin
self-overwrite outside WordPress's upgrader. Preserve a separate host backup.

## Verification status

Local JS/static/package checks passed. This environment did not have PHP or
live WordPress, so the PHP suite, Actions workflow and actual upgrade from
a live GitHub Release have not been executed here. Run the workflow and
staging procedure before enabling automatic installation. See
crm-agent/TEST-RESULTS-1.2.0.txt.
