AI-only conversation update: Activate an authorized generative provider for natural chat. No provider or unapproved request yields an availability notice, not a scripted assistant reply. Requirement, verification and checkout workflow notices are system UI.
CRM Agent 1.2.8 — see RELEASE-1.2.8.txt for changes.
Developer: Mohana Achuthan.
=== CRM Agent ===
Stable tag: 1.2.13
Requires PHP: 7.4
Credential Manager & Knowledge File Management — staging release.

Install: back up WordPress, disable CRM widgets and test checkout, then upload the ZIP as an in-place update. Do not uninstall the previous plugin. No separate backend URL is needed. Configure CRM Agent in WP Admin.

1. AI & integrations > AI providers: Native knowledge engine is the default; no AI API, local LLM or subscription. Previously saved optional AI settings are retained. When Free browser AI is selected and saved by the administrator, an already available on-device model starts automatically, without a visitor button, status strip, or model download. Otherwise chat uses the native knowledge engine.
2. Knowledge centre: import ZIPs, individual documents, published pages and public Google Drive sharing links or authenticated private Drive files/folders. Review references and publish approved answers. Imported files remain private and are not automatically exposed to customers.
3. Services & pricing: add approved services manually, import reviewed CSV, or upload a ZIP of private pricing references. Review a CSV in the document library and explicitly approve it to add rows. Existing prices are never automatically overwritten.
4. Deployment: configure appearance and enable the desired manually placed widget. Elementor's CRM Agent widgets expose a Chat appearance style section; classic WordPress widgets have corresponding settings. Existing shortcode: [crm_agent].
5. Customers & history: open Conversation inbox, including anonymous sessions, self-reported names and business names when explicitly shared. Only conversations actually submitted and saved are available; earlier unsaved browser-only guided turns cannot be recovered.

See RELEASE-1.1.8.txt and TEST-RESULTS-1.1.8.txt. Live payments remain blocked. Do not treat this staging package as a production security certification.

Version 1.1.8:
- Open CRM Agent > AI & integrations > AI providers. Each external provider has its own encrypted profile, model and key. Save/update, test, reveal, remove, and separately activate. The existing legacy provider key is retained with its identified provider; unidentified legacy keys are retained separately for manual assignment. No key is bundled.
- Use Reveal saved secret on HTTPS with your WordPress password. The reveal page is not cached, secrets are not put in URLs, and failed attempts are rate limited. Requires a local WordPress password; SSO-only administrators may need to use the normal password reset flow.
- Razorpay stays TEST mode. Credentials are tested with a read-only listing. Webhook secrets are not independently verifiable with a lookup; use a signed test webhook. SMTP tests send a message and cannot prove inbox delivery. Google service-account JSON can be revealed; GA4, GSC and Drive have individual read-only tests. Third-party plugin secrets are not copied.
- Knowledge centre > Document library > Open: edit the title/category/text, download the original, replace it with a validated upload (2 MB limit), or delete the private reference. Approved FAQ entries can now be edited directly. Previously approved FAQ/pricing rows are not silently overwritten by a file replacement. Review updates before publication.
- Existing chat, history, quote and project data are retained. Native knowledge matching remains the default. External conversational AI now uses reviewed knowledge and source IDs, not unrestricted answers.
- Staging only: PHP and WordPress execution, live API tests and visual browser testing are pending. See TEST-RESULTS-1.1.8.txt. Back up CRM data and the master encryption key before updating.

Version 1.1.9 (audit remediation; development source only)
- Install the separate standalone ZIP, not this source archive.
- See RELEASE-1.1.9.txt and TEST-RESULTS-1.1.9.txt for changes and staging procedures.
- WordPress Tools privacy export/erase; CRM Agent > Security & upgrades for trusted proxies and optional Turnstile.
- Previous provider credentials, private records, database schema and widget configuration remain compatible.

V1.2.0: Public GitHub Release update source. Configure under CRM Agent > Security & upgrades. See root README.md for GitHub repository and workflow instructions.

V1.2.1: Reactivate your chosen provider, run Test conversational reply and approve reviewed document text for AI use. Revisions revoke document approval.
