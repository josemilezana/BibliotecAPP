# BibliotecAPP v0.2.62 — Initial public source preview

This is the first GitHub release of BibliotecAPP source code, based on the web version **0.2.62**. The production web application has been deployed separately and is **not** deployed by installing this release. The Android app's version is independent of the web version.

## Highlights

- Physical book inventory with ISBN scanning and editable bibliographic metadata.
- Personal libraries, reading lists, ratings, genre statistics and community discovery.
- Sharing preferences, private borrowing requests, loan tracking and messaging.
- Email-verified, invitation-only accounts and PWA installation.
- Optional TWA Android client download when the independent operator supplies a signed APK.
- Sanitized instance configuration, source audit and tests.

## Included

- PHP 8.3 / JavaScript / CSS web sources, initial schema and historical SQL migrations.
- Example configuration (without production credentials).
- Documentation, tests, and source packaging/audit tools.
- Three mobile demonstration screenshots with fictional data.
- AGPL-3.0-only license and third-party notices.

## Not included

- Production database, accounts, loans, messages, uploaded avatars or covers.
- Private `config.php`, SMTP/API secrets, PHPMailer distribution, Android APK or keystore.
- Hosted site's custom infrastructure or private deployment scripts.

## Important limits

- **Preview for independent installers:** a fresh installation and initial administrator provisioning have not yet been end-to-end validated. This is not a one-click installer.
- Requires PHP 8.3 with documented extensions, MySQL/MariaDB, HTTPS and an independently configured SMTP account for email verification.
- External catalogues and book covers are subject to their providers' terms and may have rate limits or restrictions.
- Never import `sql/schema.sql` into an existing live installation. Back up and inspect migrations first.
- This release contains no production migration to run on the author's existing site.

## Getting started

Read [docs/INSTALLATION.md](https://github.com/josemilezana/BibliotecAPP/blob/main/docs/INSTALLATION.md), [docs/SECURITY.md](https://github.com/josemilezana/BibliotecAPP/blob/main/docs/SECURITY.md), and [docs/THIRD_PARTY_NOTICES.md](https://github.com/josemilezana/BibliotecAPP/blob/main/docs/THIRD_PARTY_NOTICES.md).

**Versioning:** Web v0.2.62; Android v1.0.0-beta1 is a separate, previously signed binary **not bundled** in this source release.

**License:** AGPL-3.0-only for original BibliotecAPP code. External assets retain their own licences.
