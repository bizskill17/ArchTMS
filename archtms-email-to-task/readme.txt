=== ArchTMS – Email to Task ===
Version: 1.0.0
Requires PHP: 7.4
Requires ArchTMS: 3.1.18
Independent add-on. Package only the archtms-email-to-task directory. Activate after main ArchTMS. No FMS dependency. Deactivation preserves data and tasks.
Setup: create an existing Office project and General category if needed; configure assignment rules, trusted webhook accounts, OpenAI API key, and automation admin. Manual review is the default; scheduler initially paused.
Webhook: POST /wp-json/archtms-email-to-task/v1/ingest using HTTPS and headers X-AET-Account and X-AET-Token. JSON fields: message_id (stable unique ID), thread_id, from (email address), subject, body (plain text), received_at (ISO8601), attachments (array of {filename,base64}, max five PDFs or images, 5 MB each). Keep credentials outside source code. A separate mailbox forwarding agent is required; native Gmail OAuth/IMAP polling is not included. Do not use mailbox passwords as webhook tokens.
AI: OpenAI API; email text and master data sent for task extraction. AI cannot execute arbitrary email instructions. Review mode recommended. Attachment bytes are copied to generated tasks, not analyzed by AI.
Scheduling: WP-Cron every five minutes (or configured longer interval); actual execution depends on Hostinger cron/site traffic. Use a server cron for reliable execution. No instant mailbox retrieval without forwarding agent. Failed email processing can be retried manually. A crashed worker lock requires administrative recovery. Existing core task notifications are used. Direct integration with core database requires compatibility testing before production.
