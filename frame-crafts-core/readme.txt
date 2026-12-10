=== Frame Crafts Core ===
Contributors: framecrafts
Tags: elementor, jobs, events, gallery, team
Requires at least: 6.4
Requires PHP: 8.0
Stable tag: 1.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Jobs, events, team profiles, applications, contact inbox and seven Elementor Free widgets matching the Frame Crafts design. Developed by IT HOME (https://ithome.com.bd/).

== Installation ==
1. Upload frame-crafts-core.zip in Plugins > Add New > Upload Plugin, then activate.
2. Activate Elementor (Free is sufficient).
3. Open Frame Crafts > Settings and set HR/contact notification recipients. Open Frame Crafts > SMTP Settings to configure the built-in mail connection and send a test email.
4. Create Departments, Jobs, Event Categories and Events under Frame Crafts.
5. Edit a page with Elementor. Find the Frame Crafts widget category.

== Widgets ==
FC Job Listings: open positions, department filters, inline job details, application modal.
FC Featured Event: explicit published event or next featured upcoming event.
FC Events Grid: upcoming/ongoing, past or all, category filters and date cards.
FC Event Gallery: media attached to one event, or highlights from all past events.
FC Gallery: choose images directly from Media Library; no event needed, no Pro dependency.
FC Contact Form: saved enquiries and notification email.
FC Team: four-column light team cards with clickable profile modals, photo, biography, experience, public phone/email and social icons below the contact information. Responsive columns, selected members, spacing, portrait height and modal width controls are included. No Pro dependency.
The Frame Crafts widget category is placed first in the Elementor panel.

Headings, benefit cards, hiring process, header, footer and contact details stay in your normal Elementor layout.
Widgets include colours, typography, spacing, card padding/shadow and responsive controls.
Gallery widgets include responsive columns, image height, radius and gap.
Both gallery widgets open full-size images in a native accessible lightbox by default. Includes previous/next controls, keyboard arrow navigation, Escape/backdrop close, image captions, an image counter and mobile swipe navigation. Each widget has its own image group. Disable "Open images in lightbox" in Content to show non-clickable images. Shortcodes accept lightbox="yes" (default) or lightbox="no".

== Shortcodes ==
[fcc_jobs]
[fcc_jobs category="12" limit="6"]
[fcc_featured event_id="123"]
[fcc_events scope="upcoming"]
[fcc_events scope="all" category="14"]
[fcc_gallery event_id="123" limit="3"]
[fcc_images images="21,22,23"]
[fcc_contact]
[fcc_team]
[fcc_team member_ids="21,22" limit="4"]

== Content setup ==
Jobs: title, department, location, employment type, experience, open/closed status, optional deadline, responsibilities and requirements (one item per line). Page Attributes > Order controls job ordering. Only published, open, unexpired jobs can receive applications.
Events: title, category, description, featured image, start/end dates, start/end times, venue, featured flag and gallery images. All date calculations use the WordPress site timezone. An omitted end date defaults to the start date. Undated events are excluded.
Automatic featured selection uses the earliest upcoming event marked Featured. Select an explicit event to display a past event as a featured reference.
Team: open Frame Crafts > Team Members. Enter the member name as title, portrait as Featured Image, role, biography, experience, optional public phone/email and Facebook/LinkedIn/Instagram/website URLs. Publish to display. Page Attributes > Order arranges members; draft members remain hidden. The widget heading defaults to Leadership Team and can be edited or disabled.

== SMTP Settings ==
Frame Crafts > SMTP Settings is administrator-only. Enter your email provider's SMTP host, port, STARTTLS (usually 587) or SSL/TLS (usually 465), authentication username/password and From email/name. Save and enable the connection, then use Send test email. No separate SMTP plugin is required. Leave disabled if another SMTP plugin already manages your mail.
Enabling this transport routes all WordPress wp_mail messages through the configured server. Its From email/name override the notification sender fields in general Settings. Authentication can be disabled for a trusted local relay. Certificate verification is not disabled.
Passwords are stored encrypted with AES-256-GCM using a key derived from WordPress security salts; OpenSSL is required to save encrypted credentials. The saved password is never rendered into the form. Leave the password field blank to retain it. After changing security salts, re-enter the password. Advanced deployments can define FCC_SMTP_PASSWORD in wp-config.php instead of storing it in the database. The test-email result is shown only to the administrator who requested it.
Accepted means the mail server accepted a message, not that it reached the recipient's inbox. Confirm delivery with your actual provider after installation.

== Admin workspace ==
Overview includes summary cards, quick actions and recent applications/enquiries. Inbox lists have workflow badges. List, new, edit, taxonomy, Settings and SMTP Settings screens keep the matching submenu active. Styles are limited to this plugin's screens.

== Applications and contact inbox ==
Submissions are private records, never public REST resources or frontend pages. Administrators and the Frame Crafts Manager role can manage them. Managers can also edit jobs, events, team members, taxonomies and upload media, but cannot change plugin or SMTP settings.
Application fields: name, email, phone, selected position, public HTTP(S) CV/portfolio URL, optional cover note. File uploads are not included.
Contact fields: name, email, subject, message.
Lists support status/date/job filters, search by name/email/phone/title, CSV export and WordPress Trash.
Edit a record to update workflow status or internal notes, view applicant data and resend an email notification. Replied is a manual contact tracking status; use your mail client to send replies.
Notifications use wp_mail and the site's configured mail transport. Accepted means accepted by the transport, not confirmed inbox delivery. Failed mail does not remove a saved submission.

== Privacy and security ==
Optional Cloudflare Turnstile protects both Contact and Apply forms. Configure it in Frame Crafts > Settings > Cloudflare Turnstile: enter Site Key and Secret Key, enable, save, and purge the site's page cache. Create a Managed widget for your hostname in Cloudflare. Turnstile is disabled by default; existing forms continue working until enabled.
Secret Keys are stored encrypted with AES-256-GCM using the same WordPress-salt-based encryption helper as SMTP. OpenSSL is required. The secret never appears in frontend markup or public form configuration. Blank saves preserve it; FCC_TURNSTILE_SECRET in wp-config.php is supported. Re-enter encrypted secrets after changing security salts.
Enabled forms load https://challenges.cloudflare.com/turnstile/v0/api.js directly from Cloudflare. The backend sends the verification token and secret to https://challenges.cloudflare.com/turnstile/v0/siteverify before saving or notifying. Hostname and form action are checked, and immediate token replays are rejected locally. Invalid, expired, missing tokens and verification-service failures do not save a submission. Tokens are not stored in entries; short-lived salted replay hashes are used. Update your site's privacy notice for the use of Cloudflare Turnstile: https://www.cloudflare.com/privacypolicy/.
Contact verification loads with the form. Apply verification loads when its modal opens. A new challenge is requested after submission attempts, and values remain populated after failures. Page-cached forms also fetch the current public verification policy on submit. Official dummy keys are accepted only on local/development sites and are not suitable for production.
Includes server validation, output escaping, capability/nonce checks, honeypot, per-network-address submission throttling and duplicate-request protection. Public form nonces are fetched on demand so cached pages do not retain stale tokens. These controls do not replace dedicated abuse protection on high-traffic sites.
Network addresses are used only as salted transient throttle keys; raw IPs are not saved by this plugin. WordPress and hosting logs are independent.
WordPress Tools > Export/Erase Personal Data includes submissions. Internal HR notes remain administrative and are not included in applicant exports.
Retention defaults to disabled. Enabling a positive number of days permanently erases older submissions in daily batches via WP-Cron. Configure real cron for predictable execution on low-traffic sites.
Deactivation retains all data. Uninstall retains data unless the administrator enables the explicit delete-on-uninstall setting. Media Library files are retained even when plugin data is removed.
No applicant confirmation email is sent. HR/contact recipients receive the submitted details. Make your site's privacy notice reflect this use.

== Styling ==
Styles are derived from the supplied HTML/CSS and scoped to .fcc. Poppins is bundled locally under its SIL Open Font License. Defaults match the reference dark green, blue accents, 860px job list, 1000px event grid, three-column gallery and 680px modal.
Use an Elementor outer container around 1352px wide and normal page spacing. Heading/static-section typography is controlled in Elementor. Theme or Elementor global styles can affect rendering; widget Style controls allow local adjustments.
Avoid applying transforms or motion effects to a jobs widget's ancestors because fixed-position dialogs can become relative to transformed containers.

== Changelog ==
= 1.1.3 =
Restored native WordPress styling on Jobs, Events, Team Members, Applications, Contact Inbox, post editors and taxonomy screens. Custom workspace styling is limited to Overview, Settings and SMTP Settings; menu routing is preserved.
= 1.1.2 =
Added branded responsive HTML notifications for contact enquiries and job applications, with escaped submission details, message panels, dashboard links and direct Reply-To. No remote fonts or images are required.
= 1.1.1 =
Added optional Cloudflare Turnstile to Contact and Apply forms, encrypted Siteverify credentials, server-side token/hostname/action validation, replay protection, expiry/reset handling and settings controls.
= 1.1.0 =
Redesigned the admin workspace and fixed active submenu selection. Added dedicated built-in SMTP settings with encrypted credentials and test email. Added Team Members backend and FC Team with light profile modals and social icons. Moved the Frame Crafts Elementor category to the top. Author: IT HOME.
= 1.0.1 =
Added full-size image lightbox to FC Gallery and FC Event Gallery; no Elementor Pro dependency.
= 1.0.0 =
Initial release.
