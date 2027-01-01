# CRM Agent 1.2.18 — live pricing format remediation (staging candidate)

Based on the validated and deployed 1.2.16 source. The old live diagnostic, Invalid grounded response: Invalid inline pricing structure, was too broad to identify the exact provider payload. This patch resolves conflicting prompt instructions, handles harmless format variants and redundant exact structured excerpts, and returns specific validation diagnoses without logging provider payloads. All prices remain server-owned and require the original requirements and citation gates.

Use a validation-only commit, run the full GitHub Actions suite, then test against the same configured real provider on staging. Do not overwrite existing tags. The existing 1.2.16 deployment is unchanged by this package. See RELEASE-1.2.18.txt.

# CRM Agent 1.2.16 — requirements-first pricing (same-version rebuild) (staging candidate)

The customer-facing agent must gather the full relevant project brief before using an approved rate. A model-selected rate marker is validated against exact visitor evidence and approved sources, then replaced in the same reply. Legacy public price cards and estimate UI are removed; verified private quotations remain separate records. No schema migration.

The attached security audit identifies the database-held master key as a production blocker. This version does not migrate keys or customer data. Do not deploy for real customer data before the migration and credential rotation are completed and tested. See RELEASE-1.2.16.txt.

Upload the complete source tree or the update bundle including the workflow. Use a validation-only commit; publish v1.2.16 only if it has not already been published and after required tests and review. An already published v1.2.16 tag must not be overwritten. For an existing v1.2.16 installation use a manual in-place ZIP replacement on staging and clear site caches.

# CRM Agent 1.2.16 — unified knowledge library and QA remediation

Documents, uploaded pricing references and approved fixed-price catalogue entries share one searchable, paginated Knowledge library. A single add area supports documents, ZIPs, manually approved fixed rates and approved pricing CSVs. Approved answers, Website import, Google Drive and Unanswered questions remain supplemental views. Existing document categories, service records, approval rules, and legacy URLs are retained. No database migration or modification to existing quotes is required.

Publish only after CI has passed: push the changed files with a validation-only commit, then dispatch the release workflow for `v1.2.16`. The updater requires a strictly newer stable version, and published tags must not be overwritten.

Historical notes follow.

# CRM Agent 1.2.15 — approved pricing and language reliability

Publish using exact commit message `Publish CRM Agent v1.2.15` after passing CI. The updater treats 1.2.15 as a new release. See crm-agent/RELEASE-1.2.15.txt for pricing row format and tests. Historical notes follow.

# CRM Agent 1.2.14 — Round 2 QA remediation revision
This package retains the requested version 1.2.14. Replace manually on staging if the installed version is already 1.2.14; the GitHub updater does not install identical versions. Do not overwrite a published release or tag. Configure Turnstile under Security before offering private email verification. Ordinary chat is not blocked by the extra burst challenge when Turnstile is unconfigured; existing per-IP and AI limits still apply. Default AI network limit: 12 provider allocations/hour; site 100/hour, configurable. Email: 3 per recipient/hour, 10/day, 12 per network/hour, 200 site-wide/day (configurable). Conversation, event and consent deletion is OFF unless the owner explicitly opts in and acknowledges a backup; a 90-day period is suggested. The last 20% of the total AI budget is reserved for verified customers; commercial records are retained. Uninstall retains data unless expressly opted in. Backup restoration is a reviewed staging migration. Test all provider and knowledge flows before production.

## CRM Agent V1.2.14 release candidate

Automatic latest-turn language and script matching; secure owner-assigned project retrieval. Conversation-first widget: privacy notice without a checkbox, contextual provider-suggested actions, on-demand menu, inline private email and OTP composer. Provider-generated interpretation and replies, model-selected approved evidence, no scripted conversational replies. Forms remain available without a provider. See crm-agent/RELEASE-1.2.14.txt. The GitHub release workflow must pass all PHP and disposable WordPress regression tests before publishing.

# CRM Agent — GitHub release repository

This is the **development repository**, not a WordPress installation package.
Extract this archive into the root of your own public GitHub repository.
Keep the folder `crm-agent/` and `.github/workflows/release.yml` in the root.

## Independent site setup

Each WordPress installation has its own local database, encryption key, saved provider profiles and approved knowledge. The current site title is read from WordPress; the widget name and business content remain owner-controlled. The ZIP contains no credentials or business records. A new site requires saving/testing/activating its own AI provider, publishing a privacy notice, approving its own knowledge and enabling/placing its widget. Visitors need no API key or browser-specific setup.

Developer: Mohana Achuthan.

## First installation

1. Back up WordPress including its database and CRM encryption key.
2. On staging, install **crm-agent-v1.2.14-standalone.zip** in place of the current version.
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
git commit -m "Release CRM Agent 1.2.14"
git push origin main
git tag -a v1.2.14 -m "CRM Agent 1.2.14"
git push origin v1.2.14
```

Every push to main runs PHP/JS lint, CLI regression tests, responsive browser journeys and a disposable WordPress database regression on the package itself. These branch validation runs never publish a release. A tag push or manual release workflow repeats the complete gate and publishes the exact ZIP tested on disposable WordPress only if all checks pass.
It requires GitHub-hosted runner prerequisites and permission to create
releases. No separate read/write personal access token is needed; the
workflow uses its scoped GitHub Actions token for publishing.

Do not manually publish an untested release candidate. Wait for the workflow's PHP lint, CLI tests, responsive widget tests and disposable WordPress database regression to pass. Observe real-provider and OTP delivery on a staging site before enabling an update on production.

To build the same runtime archive locally from this source:

```bash
python3 crm-agent/tests/build_release.py --verify-tag v1.2.14 --output dist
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
crm-agent/RELEASE-1.2.14.txt.

### V1.2.14 language pipeline

Every turn uses isolated language identification, grounded draft generation,
localization, and independent language/meaning review through the configured
AI provider. The original authorization and hourly external-call limit still
apply to every request. Four requests are normal, with at most six on a turn.
The previous assistant reply is never part of the language detection/render/
review inputs. No canned translations or local language keyword maps.
The new language regression is invoked by the existing agent121.test.php
runner, so the older workflow also exercises it before publishing.

### 1.2.12 knowledge management

Google Drive uses the official read-only Drive API. Configure a Google service-account JSON in AI & integrations → Google, enable Drive API and grant Viewer access to the file/folder. Complete sharing URLs including resource keys are supported. The Gemini API key is not a Google Drive credential. Open a reference from the Document library to edit text, replace the original file, save approval or refresh a linked Drive item. A changed external source requires review again. Sheets exports the full XLSX workbook; PDF/Office text extraction requires the corresponding server capability. The last successful AI reply shows the cited source IDs in the admin Knowledge centre. Source IDs are model-selected, not proof of accuracy.

Ordinary main pushes validate; commit exactly `Publish CRM Agent v1.2.12` to publish the validated release, or use the release workflow manually.

### 1.2.13 — link-only Drive import

In Knowledge centre → Google Drive, choose Public sharing link (default), paste a file link, and import. Google Drive General access must allow Anyone with the link (Viewer) and downloads. No API key or service account is used. Public folder preview reads visible Google links only, up to 30; if unavailable paste individual file links. Private account mode remains optional. Imported content is still explicitly reviewed before use by AI. A public link becoming restricted does not delete previously imported local knowledge; revoke or delete it in CRM as needed.

Publish via exact commit message `Publish CRM Agent v1.2.13`.

### 1.2.14 — bounded AI retrieval and expanded knowledge
Single provider-generated turn for smaller contexts; large contexts use AI query expansion plus full-corpus ranking. Approved text only, verified against current revisions, encrypted short-lived cache, exact cited reference excerpts, expanded office formats, re-extraction and reviewed batch approval, last-turn timing diagnostics. No automatic customer-facing publication. Publish via exact commit message `Publish CRM Agent v1.2.14`.

### Same-version dashboard refresh
The dashboard-release candidate retains v1.2.15 and the existing schema. Run the complete CI workflow before publishing. Existing v1.2.15 installations will not receive a version-based update notice for this revision; replace on staging with the new ZIP after backup. Dashboard-specific PHP and responsive browser tests are now part of CI.
