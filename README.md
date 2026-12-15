<p align="center"><img src="docs/images/bibliotecapp-banner.svg" width="100%" alt="BibliotecAPP 1.0.0 — Your books, your community, your own server"></p>
<p align="center"><strong><a href="https://bibliotecapp.adnanda.es/">Open the hosted site · Invitation required</a></strong> &nbsp; · &nbsp; <strong><a href="https://github.com/josemilezana/BibliotecAPP/releases/download/v1.0.0/BibliotecAPP-1.0.0-source.zip">Download 1.0.0 (ZIP)</a></strong> &nbsp; · &nbsp; <a href="docs/INSTALLATION.md">Self-hosting guide</a> &nbsp; · &nbsp; <a href="https://github.com/josemilezana/BibliotecAPP/releases/tag/v1.0.0">Release notes</a></p>
<p align="center">
<a href="docs/STATISTICS.md"><img src="https://hits.sh/github.com/josemilezana/BibliotecAPP/public-1-0-0.svg?label=README%20views&amp;color=49705b&amp;labelColor=19362d" alt="Estimated README views"></a>
<a href="https://github.com/josemilezana/BibliotecAPP/releases/tag/v1.0.0"><img src="https://img.shields.io/github/downloads/josemilezana/BibliotecAPP/v1.0.0/BibliotecAPP-1.0.0-source.zip?style=flat&amp;label=1.0.0%20ZIP%20downloads&amp;displayAssetName=false&amp;color=49705b&amp;labelColor=19362d" alt="Source ZIP downloads"></a>
<a href="https://github.com/josemilezana/BibliotecAPP/stargazers"><img src="https://img.shields.io/github/stars/josemilezana/BibliotecAPP?style=flat&amp;color=49705b&amp;labelColor=19362d" alt="GitHub stars"></a>
<a href="https://github.com/josemilezana/BibliotecAPP/forks"><img src="https://img.shields.io/github/forks/josemilezana/BibliotecAPP?style=flat&amp;color=49705b&amp;labelColor=19362d" alt="GitHub forks"></a>
<a href="LICENSE"><img src="https://img.shields.io/badge/license-AGPL--3.0-49705b?labelColor=19362d" alt="AGPL-3.0"></a>
</p>

**BibliotecAPP** is a self-hostable web application for cataloguing physical books and sharing their availability with a reader community. Its responsive interface can be installed as a Progressive Web App (PWA). An optional Android client can open a deployed instance using Trusted Web Activity (TWA).

The app interface is in Spanish. Registration is invitation-only, and the instance owner controls who may invite new users. Each user manages their own libraries and can decide whether to share a particular copy in the community catalogue. Borrowing requests use private messages.

## Features

- ISBN barcode scanning and metadata/cover lookup (with manual editing).
- Personal and community book catalogues, search, live user filters and incremental loading.
- Reading status, ratings, genre statistics and new community book notifications.
- Physical book loan requests, returns and history.
- Account management, optional profile photos, email verification and invitation links.
- PWA installation support and optional APK downloads supplied by the operator.

## Screenshots

<p align="center">
  <a href="docs/images/reading-overview-demo.png"><img src="docs/images/reading-overview-demo.png" width="30%" alt="Reading statistics and genre breakdown"></a>
  <a href="docs/images/community-contributor-demo.png"><img src="docs/images/community-contributor-demo.png" width="30%" alt="Shared community copy with reader details and availability"></a>
  <a href="docs/images/avatar-camera-guide-demo.png"><img src="docs/images/avatar-camera-guide-demo.png" width="30%" alt="Mobile camera with circular avatar framing guide"></a>
</p>

<p align="center"><em>Reading insights · Community catalogue · Avatar framing</em></p>

*Screenshots use fictional demonstration data and simulated camera input, not actual users or personal libraries. Select an image to enlarge it.*

## What's new in 1.0.0

- First release of the new public repository, based on the validated web 0.2.62 baseline.
- GitHub shortcut on the sign-in screen; updated web version and PWA cache identifier.
- No database migration or native Android change. The hosted installation is updated separately.

The sign-in shortcut was checked by the maintainer locally before promotion. Independent installation and first-admin provisioning still require manual validation.

## Quick start

**Requirements:** PHP 8.3, MySQL 5.7+ or a compatible MariaDB server, PDO MySQL, mbstring, cURL, GD, OpenSSL and a web server capable of HTTPS. Certain functions also use the `fileinfo` extension. Email invitations require an SMTP account and PHPMailer (not bundled). The barcode reader loads ZXing from a third-party CDN in this release.

1. Read [Installation](docs/INSTALLATION.md) before creating the database or serving the application.
2. Configure a new database and create an instance-specific `config.php` from `config.example.php` **outside** the public directory.
3. Point your web server's document root to `public/`; PHP code in `src/` and configuration must remain inaccessible from the web.
4. Install PHPMailer as documented and initialize a new database with the SQL selected for your installation.
5. Create or assign the initial administrator, configure HTTPS and test login and invitation permissions.

**Important:** Do not import `sql/schema.sql` into an existing installation. Verify the migration state first; this repository is a sanitized *source snapshot* of web v1.0.0, not a production database backup or a one-command installer.

## Developing and deploying

The project is developed and tested locally, then published to an independent PHP/MySQL hosting instance. GitHub is the source repository; pushing a commit **does not deploy it** to a live server. Back up files and data before any production upgrade.

- [Installation](docs/INSTALLATION.md)
- [Maintenance and upgrades](docs/MAINTENANCE.md)
- [Security and privacy](docs/SECURITY.md)
- [Android and PWA](docs/ANDROID.md)
- [Source publishing checks](docs/GITHUB.md)

To audit a checkout before publishing:

```sh
python3 -B tools/auditar_publicacion.py
```

## Status and licensing

Source release: **web v1.0.0**, based on the sanitized 0.2.62 baseline. The hosted installation's release version may differ; initial administrator provisioning and independent hosting require operator setup. The Android APK, signing keys, actual customer data and production configuration are **not included**.

Original BibliotecAPP code is licensed under the **GNU Affero General Public License v3.0 (AGPL-3.0-only)**; see [LICENSE](LICENSE). Third-party software, external catalogue content, book cover images and brand names remain subject to their own rights and terms. Read [Licensing](docs/LICENSING.md) and [Third-party notices](docs/THIRD_PARTY_NOTICES.md) before redistributing or hosting an independent instance.

## Project activity and contributions

[Statistics](docs/STATISTICS.md) · [Contributors](https://github.com/josemilezana/BibliotecAPP/graphs/contributors) · [Changelog](CHANGELOG.md) · [Report an issue](https://github.com/josemilezana/BibliotecAPP/issues)

Created and maintained by [Josemi Lezana](https://github.com/josemilezana).
