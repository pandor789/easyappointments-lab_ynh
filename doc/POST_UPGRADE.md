### Calendar invitations

Client invitations and downloads include the customer surname and customer-local start time in the filename. Use one import method only to avoid duplicates. Google Calendar drafts contain the appointment title and times from the message only. Reminders contain links without a second invitation.

Existing task choices are retained. Previously active tasks can resume immediately.

On rdv-test.owavi.com the YunoHost profile now displays rdv@owavi.com by default. The SMTP envelope and technical account are unchanged. Existing external relay settings take precedence.

Open **Settings → Mail and notifications**. Check the preview and reply address. **Test and save sender** sends a test to your account and saves the profile upon acceptance, keeping task choices unchanged. Use **Test delivery to another mailbox** for a separate external check. Wait one minute between tests.

In **Calendar → Appointment list**, check customer and organizer mail separately. Relay acceptance does not guarantee inbox delivery. Review pending jobs before enabling the notification queue. All eligible jobs may resume. SMTP tests can succeed while the queue is paused.

For an upcoming appointment, open the editor, save any changes, then use the resend action. Check the time and addresses and select the customer, the organizer or both. Confirmation submits mail immediately even if the queue is paused.

Appointment confirmations, updates and cancellations use a new layout for French and English recipients. Check each organizer’s language and time zone. Existing settings are preserved. Keep private appointment links confidential.

The table view is retired. The booking list remains available. Rescheduled appointments show both times when known. Customer reminders are enabled by default in Automatic tasks. They require the active mail queue, customer notifications and a confirmation more than 24 hours ahead. Existing bookings are not enrolled during migration. Reminders more than one hour late are skipped.

### Management console

Settings includes nine inert examples rendered with the live email template. Clear delivery logs for a filtered appointment or the full log after confirmation. Related list statuses disappear. Queued work, active sends, move and cancellation history, tests and resends under one minute old are kept. Other integrations contains unconfigured modules. MiroTalk settings retain existing values and take priority over Jitsi when enabled. Credits and license are now under About.
