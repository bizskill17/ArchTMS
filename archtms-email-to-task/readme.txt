=== ArchTMS – Email to Task ===
Version: 1.0.17
Requires PHP: 7.4
Requires ArchTMS: 3.1.18
Independent add-on. Package only the archtms-email-to-task directory. Activate after main ArchTMS. No FMS dependency. Deactivation preserves data and tasks.
Setup: create an existing Office project and General category if needed; configure assignment rules, trusted webhook accounts, Gemini API key, and automation admin. Manual review is the default; scheduler initially paused.
Webhook: POST /wp-json/archtms-email-to-task/v1/ingest using HTTPS and headers X-AET-Account and X-AET-Token. JSON fields: message_id (stable unique ID), thread_id, from (email address), subject, body (plain text), received_at (ISO8601), attachments (array of {filename,base64}, max five PDFs or images, 5 MB each). Keep credentials outside source code. A separate mailbox forwarding agent is required; direct read-only IMAP is available when PHP IMAP and provider app-password authentication are supported. OAuth is not included. Do not use mailbox passwords as webhook tokens.
AI: Gemini API; email text and master data sent for task extraction. AI cannot execute arbitrary email instructions. Review mode recommended. Attachment bytes are copied to generated tasks, not analyzed by AI.
Scheduling: WP-Cron every five minutes (or configured longer interval); actual execution depends on Hostinger cron/site traffic. Use a server cron for reliable execution. No instant mailbox retrieval without forwarding agent. Failed email processing can be retried manually. A crashed worker lock requires administrative recovery. Existing core task notifications are used. Direct integration with core database requires compatibility testing before production.

1.0.1: Single mailbox configuration, save, test and fetch controls. Direct IMAP imports messages received since initial setup (up to 20 per run), without marking them read. Webhook payload must include mailbox matching saved address. Existing account rows retained but disabled when another mailbox is saved.

1.0.2: Independent WordPress native updater. Checks public GitHub email-to-task branch for newer versions and installs only the add-on directory. Automatic updates enabled by default for this add-on; normal WordPress cron, filesystem permissions and update restrictions apply. Keep Deployer for Git on main for Banka TMS. No credentials required for public GitHub repository.

1.0.3: From Date (IST) for direct IMAP. Existing mailbox start timestamp remains effective until settings are saved. Changing date resets the cursor, retains imported emails and skips duplicate message keys. Blank password retains saved credential; credential status displayed.

1.0.5: Upgrade existing email storage to utf8mb4 where required, preserve valid UTF-8 at field boundaries, report categorized database errors and failing IMAP UID. Migration runs on first fetch/ingest; no existing email or credential is deleted.

1.0.6: OTP/verification-code detection before storage of email body and before AI analysis; ignored OTP records excluded from inbox; secure admin-only attachment download links. Existing queued OTPs are excluded when processed. Supported imported attachments remain PDF and images only.

1.0.7: Hide Manual email import / test section in the Email Inbox. Existing ingestion and processing logic unchanged.

1.0.8: Module Home navigation compatible with ArchTMS 3.1.21; email processing unchanged.
