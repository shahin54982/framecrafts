=== Frame Crafts Core ===
Contributors: framecrafts
Tags: elementor, jobs, events, gallery, team
Requires at least: 6.4
Requires PHP: 8.0
Stable tag: 1.4.1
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
FC Featured Event: date-ordered All/Upcoming carousel, selected event, or Past image gallery.
FC Events Grid: upcoming/ongoing, past or all, category filters and date cards.
FC Event Gallery: date/category-filtered images, Past by default, with featured-image fallback and lightbox.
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
Jobs: title, department, location, employment type, experience, salary range, negotiable salary checkbox, optional positive vacancy count, open/closed status, optional deadline, responsibilities, requirements and benefits (one item per line). Salary, vacancy count, deadline and current status appear on cards when applicable; Benefits appears in expanded details. Page Attributes > Order controls job ordering. Only published, open, unexpired jobs can receive applications.
All published jobs remain visible, including manually closed jobs with no deadline and jobs whose deadlines have passed. These keep View Details and show a disabled Closed button instead of Apply. Application position choices contain open jobs only. Closed button text is configurable in the widget. On desktop, job information stays left and action buttons right; long locations wrap within the information column. Mobile cards stack these sections.
Events: title, category, description, featured image, start/end dates, start/end times, venue, featured flag and gallery images. All date calculations use the WordPress site timezone. An omitted end date defaults to the start date. Undated events are excluded.
Featured Event includes a Show events filter: Upcoming / ongoing (default), Past or All. Automatic mode shows every matching published event; optionally enable Only events marked Featured. All and Upcoming use ascending start-date order and become a carousel when multiple events match. A manually selected event displays only that event if it matches the scope. Past displays images only, with category filters and lightbox. Multi-day events remain upcoming/ongoing until their end time. Shortcodes support scope="upcoming", scope="past" or scope="all", featured_only="yes", autoplay="no" and slide_interval="5".
Sliders include arrows, dots, keyboard and touch navigation. Autoplay pauses on hover or keyboard interaction, respects reduced motion, and is disabled initially in Elementor editing mode. A single event has no carousel controls. Event Gallery defaults to Past and exposes the same scope selector, category filtering and image-only layout. Gallery images fall back to the event's featured image if no valid gallery images exist. Shared images are deduplicated and keep their category memberships. Date-based changes take effect when the page is rendered again; clear or expire full-page/CDN caches around event end times. An already open page does not migrate content live.
Team: open Frame Crafts > Team Members. Enter the member name as title, portrait as Featured Image, role, biography, experience, optional public phone/email and Facebook/LinkedIn/Instagram/website URLs. Publish to display. Page Attributes > Order arranges members; draft members remain hidden. The widget heading defaults to Leadership Team and can be edited or disabled.

== SMTP Settings ==
Frame Crafts > SMTP Settings is administrator-only. Enter your email provider's SMTP host, port, STARTTLS (usually 587) or SSL/TLS (usually 465), authentication username/password and From email/name. Save and enable the connection, then use Send test email. No separate SMTP plugin is required. Leave disabled if another SMTP plugin already manages your mail.
Enabling this transport routes all WordPress wp_mail messages through the configured server. Its From email/name override the notification sender fields in general Settings. Authentication can be disabled for a trusted local relay. Certificate verification is not disabled.
Passwords are stored encrypted with AES-256-GCM using a key derived from WordPress security salts; OpenSSL is required to save encrypted credentials. The saved password is never rendered into the form. Leave the password field blank to retain it. After changing security salts, re-enter the password. Advanced deployments can define FCC_SMTP_PASSWORD in wp-config.php instead of storing it in the database. The test-email result is shown only to the administrator who requested it.
Accepted means the mail server accepted a message, not that it reached the recipient's inbox. Confirm delivery with your actual provider after installation.

== Send Email and history ==
Open any active Application or Contact Inbox entry and use its Send Email panel. The recipient is fixed to that entry's email address. Enter a subject (up to 200 characters) and plain-text message (up to 10,000 characters); Send Email sends immediately, independently of the main Update button. The built-in SMTP connection must be enabled with a valid host and From address. Administrators and Frame Crafts Managers need entry edit access; subscribers and anonymous visitors cannot send or browse history.
The outgoing message uses the branded HTML template. From follows SMTP Settings. Replies go to the HR notification address for applications or the Contact notification address for enquiries, falling back to the SMTP From address. These incoming replies arrive in that mailbox and are not synchronised into WordPress.
Email History retains the subject, exact text, recipient, configured sender, staff identity, attempt date and Pending/Accepted/Failed status. It displays ten attempts per page, with expandable message details. Accepted means SMTP acceptance, not proof of inbox delivery. Only manual emails from this panel appear in this history; automatic notification and applicant confirmation tracking remain in Submission Details.
Repeated sends with the same request ID do not send again. A lost network response retains the draft and request ID so retrying can retrieve the existing result. Recorded failures retain the draft for an explicit retry. Pending/uncertain attempts are not resent automatically; check history before starting a New message. The button New message clears the composer and creates a new send attempt. Successful contact replies set the enquiry status to Replied; application workflow status is unchanged. Sending does not save internal notes or other pending edits.
History is stored as private child records without public pages or REST exposure. Permanent deletion, retention cleanup and privacy erasure of the parent entry remove its history; Trash retains it until permanent deletion. The privacy exporter includes outgoing message content for the recipient. Configured uninstall data deletion includes outgoing records.

== Admin workspace ==
Overview includes summary cards, quick actions and recent applications/enquiries. Inbox lists have workflow badges. List, new, edit, taxonomy, Settings and SMTP Settings screens keep the matching submenu active. Styles are limited to this plugin's screens.

== Applications and contact inbox ==
Submissions are private records, never public REST resources or frontend pages. Administrators and the Frame Crafts Manager role can manage them. Managers can also edit jobs, events, team members, taxonomies and upload media, but cannot change plugin or SMTP settings.
Application fields: name, email, phone, selected open position, public HTTP(S) CV/portfolio URL and/or PDF CV, optional cover note. At least one CV link or PDF is required. PDFs are limited to 2 MB and checked server-side for upload provenance, extension, actual MIME type and PDF signature/completion marker. The server must support PHP Fileinfo for uploads.
PDF bytes are base64-encoded in separate private, non-autoloaded database options, not published to Media Library or the uploads directory. Listing applications does not load the PDF payloads. This uses database storage (approximately 2.7 MB for a 2 MB PDF); include it in capacity planning and private backups. Authorised administrators and Frame Crafts Managers download via an authenticated, nonce-protected route that checks entry access. HR email links to the dashboard rather than attaching the PDF. Deleting an application while the plugin is active, applying retention/privacy erasure, or using the plugin's uninstall deletion option removes its stored PDF with the record. Privacy exports include the uploaded filename; authorised staff can separately provide the PDF when fulfilling a data request.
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
Application confirmation emails are enabled by default and are separate from HR notifications. In Settings > Applicant confirmations, change the subject/message or disable sending. Placeholders are {name}, {job} and {reference}. Confirmations contain a receipt and position reference, without CV contents, internal notes or dashboard links. Duplicate successful form retries do not resend an accepted confirmation. Applications show confirmation status/error and an explicit retry checkbox. A delivery failure does not delete or reject the application. Contact enquiries do not send sender confirmations. Make your site's privacy notice reflect this use.

== Styling ==
Styles are derived from the supplied HTML/CSS and scoped to .fcc. Poppins is bundled locally under its SIL Open Font License. Defaults match the reference dark green, blue accents, 860px job list, 1000px event grid, three-column gallery and 680px modal.
Use an Elementor outer container around 1352px wide and normal page spacing. Heading/static-section typography is controlled in Elementor. Theme or Elementor global styles can affect rendering; widget Style controls allow local adjustments.
Avoid applying transforms or motion effects to a jobs widget's ancestors because fixed-position dialogs can become relative to transformed containers.

== Changelog ==
= 1.4.1 =
Expanded FC Team's responsive Columns selector to 1–6 columns, selectable independently for desktop, tablet and mobile. Default layout remains four columns.
= 1.4.0 =
Added authenticated Send Email panels to Applications and Contact Inbox, configured SMTP delivery, branded messages, private paginated history, sender/recipient/status tracking, nonce/capability checks, duplicate-send protection, draft preservation, contact Replied tracking, and privacy/deletion integration.
= 1.3.0 =
Added salary range/negotiability, vacancy count, displayed deadline/status and benefits to jobs. Added private PDF CV uploads alongside portfolio links, permission-checked download, applicant confirmation templates/settings/status/retry, and client/server CV validation. Includes visible closed jobs and corrected desktop action alignment.
= 1.2.1 =
Show closed and expired published jobs with a disabled Closed button while keeping View Details available. Limit application choices to open positions. Fix long job metadata pushing desktop action buttons beneath the information.
= 1.2.0 =
Added date-ordered All/Upcoming event sliders with arrows, dots, swipe and controlled autoplay. Past mode is an image-only gallery with category filters and lightbox. Event Gallery now has a date scope selector and featured-image fallback.

= 1.1.4 =
Added Upcoming / ongoing, Past and All filters to FC Featured Event. Both automatic and selected events respect the scope.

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
