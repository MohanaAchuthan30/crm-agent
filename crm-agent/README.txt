=== CRM Agent ===
Stable tag: 1.2.18
Requires at least: 5.8
Requires PHP: 7.4
Developer: Mohana Achuthan

CRM Agent is a WordPress CRM with an owner-authorized external AI provider,
approved knowledge and pricing evidence, inline customer verification,
private quotations/projects, conversation logs and configurable widgets.

Setup:
1. Back up WordPress and the CRM encryption key. Test on staging.
2. Upload the standalone ZIP as an in-place replacement. Do not uninstall.
3. Save, test and activate an AI provider under AI & integrations. Forms-only
   mode is available without a key; conversational AI requires a configured
   authorized provider. Free tiers are subject to provider availability.
4. Import and review knowledge files and pricing. Public Google Drive folder
   links can be imported and monitored without a Drive key, subject to Google
   sharing and download constraints. Private files need authorized access.
   Approve each extracted revision before the chat can use it.
5. Configure Security: Turnstile keys are required to send verification codes.
   Set traffic limits and review business contact disclosure. Older conversations are kept unless you explicitly enable retention deletion and acknowledge the backup warning. A portion of the total AI budget is reserved for verified customers.
6. Configure the widget under Deployment, enable and test it on staging.
7. Test multilingual chat, incomplete and complete briefs, inline prices, OTP and project access with real credentials.
   No model names are shown in chat; no scripted conversational fallback.
8. GitHub updater accepts only strictly newer stable versions; same version
   remediation requires a manual ZIP replacement. Never overwrite an immutable
   published release.

Backups include reviewed CRM settings and Drive subscription. Restoration
requires a reviewed staging migration. Uninstall retains data by default.
See RELEASE-1.2.18.txt for revision details. This package is not a security
certification; production use requires the release and live-account tests.
