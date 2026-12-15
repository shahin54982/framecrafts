# IT HOME Business Toolkit

WordPress business toolkit developed by [IT HOME](https://ithome.com.bd/).

Manage jobs, events, team members, job applications, contact enquiries and investor inquiries from WordPress. Eleven Elementor Free widgets provide the frontend, including galleries with lightboxes. Elementor Pro is not required.

Current version: **1.6.0**.

## Requirements

- WordPress 6.4 or newer.
- PHP 8.0 or newer.
- Elementor Free for Elementor widgets. Backend features and shortcodes also work without Elementor.
- PHP OpenSSL for encrypted SMTP and Turnstile credentials.
- PHP Fileinfo for PDF CV uploads (maximum 2 MB per file).
- PHP ZipArchive to build the installable ZIP.

## Repository layout

```text
frame-crafts-core/        Installable plugin source
  assets/                Frontend, admin and editor assets; bundled fonts
  includes/              Content, forms, widgets, mail and admin features
  frame-crafts-core.php  Plugin entry point
  readme.txt             Detailed plugin documentation and changelog
  uninstall.php          Optional data cleanup
tools/                   Packaging scripts and development checks
```

The local `.test-env/` directory and release ZIPs are excluded from Git. Upload only the `frame-crafts-core` plugin folder to WordPress, not this entire repository.

## Installation

1. Build the ZIP using the command below, or obtain one from the repository's Releases when available.
2. In WordPress, open **Plugins → Add New → Upload Plugin**, select the ZIP and activate it. When updating, replace the existing plugin.
3. Activate Elementor Free if you want to use its widgets.
4. Open **Frame Crafts → Settings** and configure the HR and contact notification recipients.
5. Create your departments, jobs, event categories, events and team members.
6. Edit a page with Elementor and use the **Frame Crafts** widget category.

## Elementor widgets

| Widget | Purpose |
| --- | --- |
| FC Job Listings | Department filters, expandable details, Apply modal and visible closed positions |
| FC Featured Event | Date-ordered All/Upcoming slider; image-only gallery in Past mode |
| FC Events Grid | Category filters and upcoming, past or all events |
| FC Event Gallery | Past by default, date/category filters, lightbox and featured-image fallback |
| FC Gallery | Images selected directly from the Media Library |
| FC Contact Form | Contact submission form |
| FC Team | Team cards and light profile modals with social links |

Both gallery widgets include image lightboxes with keyboard navigation and mobile controls. Page headers, footers and other static sections can use standard Elementor widgets.

Published jobs remain visible after closing or expiry. Their Apply button becomes a disabled Closed button, while View Details still opens. Open jobs without deadlines remain available; closed jobs without deadlines remain visible. Only open, unexpired jobs can receive applications or appear in the application's position selector.

Jobs support salary range/negotiability, vacancy count, deadline and benefits. Applicants can provide a CV link, upload a PDF up to 2 MB, or use both. PDFs are stored in separate private, non-autoloaded database records with authenticated, permission-checked downloads, rather than public media URLs. Base64 storage adds roughly one-third overhead; deleting an application while the plugin is active removes its PDF. Include application data in private backups and retention planning.

For multiple event slides, leave the Featured Event selector on Automatic and choose Upcoming / ongoing or All. Upcoming excludes events after their end time in the WordPress site timezone. Past shows images only. The separate Event Gallery also defaults to Past. Date transitions are recalculated on page render; cached pages need cache expiry or clearing, and an already open page needs a refresh.

Shortcode alternatives:

```text
[fcc_jobs]
[fcc_featured event_id="123"]
[fcc_events scope="past"]
[fcc_gallery event_id="123"]
[fcc_images images="21,22,23"]
[fcc_contact]
[fcc_team]
```

See [the plugin documentation](frame-crafts-core/readme.txt) for fields, shortcode options and styling guidance.

## Notifications and SMTP

In **Frame Crafts → Settings**, set **Contact notification email** and **HR notification email**. These determine who receives submissions. They default to the WordPress administration email when no recipient override has been saved.

In **Frame Crafts → SMTP Settings**, configure your provider's host, port, encryption, authentication and sender details. This is the sending connection, separate from the recipient settings. Enable it only when another plugin is not already managing SMTP. When enabled, it applies to WordPress `wp_mail()` messages.

Contact and application notifications use branded HTML templates with a dashboard button and the submitter's address as Reply-To. Submissions are saved even if a notification fails. Open an inbox entry to inspect its notification status and retry. **Accepted** means the mail transport accepted the message; it does not confirm inbox delivery.

Application receipt emails are enabled by default. **Settings → Applicant confirmations** controls the toggle, subject and message; templates support `{name}`, `{job}` and `{reference}`. Confirmation tracking and explicit retries are available on each application, independently of HR notifications. PDF contents and internal/admin links are not included in applicant receipts.

## Send email from an entry

Open **Frame Crafts → Applications** or **Contact Inbox**, select an entry and use **Send Email**. With built-in SMTP enabled, authorised administrators and Frame Crafts Managers can enter a subject and message and send directly to that entry's fixed email address. Sending is separate from the main Update button and keeps other unsaved entry edits intact.

The **Email History** panel lists manual outgoing messages, ten per page, including sender/staff, recipient, text, attempt time and Pending/Accepted/Failed status. Drafts survive failures. Repeating the same request after a lost response does not resend the email. Check pending attempts before starting a New message. An accepted contact reply marks the enquiry Replied; application workflow status is unchanged.

Replies are directed to the configured HR or Contact notification mailbox, falling back to SMTP From. Incoming mailbox replies are not imported into WordPress. Automatic notification/confirmation status remains separate from manual email history. Outgoing history is private, included in relevant privacy exports, and deleted with its parent entry during permanent deletion/retention/privacy erasure.

## Cloudflare Turnstile

In **Frame Crafts → Settings → Cloudflare Turnstile**, enter your Site Key and Secret Key, enable verification and save. Configure your website hostname in Cloudflare and clear page caches after changes.

Verification applies to both Contact and Apply forms. Tokens are verified server-side before accepting submissions. Missing, invalid or expired verification is rejected while enabled. Official dummy keys are restricted to local/development environments.

## Data and credentials

- Applications and contact enquiries are private WordPress records.
- Administrators can configure settings. The **Frame Crafts Manager** role can manage content and submissions, but cannot change SMTP or plugin settings.
- SMTP passwords and Turnstile secrets are encrypted in WordPress options using WordPress security salts. Re-enter them after changing salts.
- `FCC_SMTP_PASSWORD` and `FCC_TURNSTILE_SECRET` can instead be defined in a private `wp-config.php`.
- Never commit real passwords, secret keys, database exports, submissions or production configuration. `.gitignore` excludes common local files, but review staged changes before pushing.
- Plugin data is retained on uninstall by default. Explicitly enabling the deletion setting changes that behavior; see the plugin documentation.

## Build an installable ZIP

From the repository root:

```sh
php tools/package.php
```

The source directory retains its historical name for development scripts. The public ZIP uses the `it-home-business-toolkit` folder and entry point. The current packaging script creates `it-home-business-toolkit-1.6.0.zip` containing only the plugin folder. It excludes development tools, local WordPress files and test data. Update the plugin header, `FCC_VERSION`, stable tag, changelog together (the package filename is derived automatically) for a new release. Generated ZIPs are ignored by Git and can be attached to GitHub Releases.

The committed CSS and JavaScript are the distributable assets; no npm build is needed. `tools/build-css.cjs` is a legacy reference-import script with a local source path. Do not run it for releases: it would overwrite later stylesheet additions.

## Development checks

Checks in `tools/` use an isolated WordPress installation with WP-CLI. They are not a one-command test environment bootstrap. Some depend on seeded content, test users, an outgoing-mail interceptor, a localhost SMTP sink, or local HTML references. Never run the seed or submission checks on a production site.

- `integration-test.php`: form validation, private records, retry behavior and frontend rendering.
- `admin-smtp-team-test.php`: admin access, menu routing, SMTP and team behavior.
- `turnstile-test.php`: mocked server-side verification and settings checks.
- `turnstile-live-test.php`: calls Cloudflare using public dummy credentials only.
- `export-turnstile-dom.php` and `turnstile-dom-test.cjs`: exported form markup and frontend lifecycle checks; require local `jsdom` under `.test-env/dom-tests/`.
- `email-template-test.php`: notification markup, escaping, links and headers; requires intercepted mail.
- `event-slider-test.php` and `event-slider-dom-test.cjs`: date scopes, automatic Past gallery, carousel controls, autoplay, swipe and filtered lightboxes; use the disposable WordPress fixtures and local `jsdom`.
- `job-status-test.php` and `careers-test.php`: closed-job visibility, job fields, CV validation/access and confirmation email handling; use synthetic records and intercepted mail on disposable WordPress.
- `outgoing-email-test.php`, `outgoing-email-dom-test.cjs` and `outgoing-email-smtp-test.php`: manual email permissions/AJAX, private history, duplicate requests, draft preservation and localhost SMTP delivery/rejection. Use intercepted mail or the disposable SMTP sink; never production recipients.

Use PHP linting and JavaScript syntax checks for changed files before packaging. Test installation and relevant behavior on a disposable WordPress site before publishing a release.

## License

[GPL-2.0-or-later](frame-crafts-core/LICENSE.txt). Bundled Poppins fonts use the [SIL Open Font License](frame-crafts-core/assets/fonts/OFL.txt).

## WordPress.org submission

Public name: **IT HOME Business Toolkit**. Proposed slug and text domain: `it-home-business-toolkit`. Author: **IT HOME**. WordPress.org contributor: `ithomebd`.

The distribution preserves legacy `fcc_` data identifiers and Elementor widget names. For an existing Frame Crafts Core site, back up first, deactivate the old plugin and activate the new distribution. Do not activate both together.

Run official Plugin Check on the generated ZIP before submission. Cloudflare Turnstile findings are individually documented service-integration false positives; metadata-query performance warnings require attention on large sites. Approval is determined by the WordPress.org review team.

### ITH Icon Box

In Elementor, open **IT HOME Toolkit → ITH Icon Box**. The icon and title share the first row, with description spanning the full second row, aligned with the icon-side edge. Native Elementor Free icon/view/shape, title, description, link, heading tag, typography, colors and hover controls are retained. Style → Card controls background, padding, minimum height, border, radius and shadow.

Team Members administration includes a Photo column showing each member's Featured Image. Click a portrait to edit the member; missing images show a placeholder.

### ITH Blog Posts

Eight blog layouts and four presets, responsive styling, public-post queries, category filters and independent numbered/Load More pagination. Uses WordPress Posts; no new content type or external service. Settings/SMTP screen styling also works with the renamed menu.
