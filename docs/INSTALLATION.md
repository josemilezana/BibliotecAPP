# Installing BibliotecAPP on your own server

This guide applies to a **new, empty installation**. It is not a migration procedure for an existing production account.

1. Provision PHP 8.3 and MySQL/MariaDB with `pdo_mysql`, `mbstring`, `curl`, `gd`, `openssl` and `fileinfo`. Configure HTTPS, upload limits and writable PHP sessions. Check the hosting provider's PHP file upload limits before allowing profile photographs.
2. Create an empty, dedicated database and a database user restricted to that database. Use utf8mb4. Store the database name and credentials in a private `config.php` outside the web root (copy the template `config.example.php` from the project root and fill in your own values).
3. On a server where the web document root is configurable, point it to `public/`. Keep `src/`, `config.php`, `sql/`, `tests/`, `tools/`, `docs/`, `vendor/` and private avatar storage outside the web root. On shared hosting without a configurable document root, review each PHP entrypoint's relative paths and split the public and private directories **before** exposing the site. Never copy the entire repository into a public HTTP directory.
4. With the new empty database explicitly selected, inspect `sql/schema.sql` and import it **only if appropriate for that version**. Do not run any migrations or initialize the database without checking their preconditions. For existing instances, use [Maintenance](MAINTENANCE.md) instead.
5. Install PHPMailer source classes into `vendor/phpmailer/src/` outside the web root. The optional `tools/instalar_phpmailer_mac.command` downloads a pinned release; inspect that script and verify the external distribution/licence before using it. SMTP is optional until you enable email invitations, but registration currently depends on email verification.
6. Configure `app_public_url` as the real HTTPS origin of **your** installation (e.g. `https://biblioteca.example.org/`). Set `app_admin_user_id` or `app_admin_email` **and** `app_user_manager_email` for the same intended administrator. The admin/manager values are deliberately blank in the template; never grant invitation permissions to an unknown account by default.
7. Create the initial administrator by a secure operator-controlled procedure and validate login, CSRF, invitation authorization, session handling, avatar permissions, community visibility and loan requests before opening access to other users. This snapshot does not contain a turnkey first-admin bootstrap utility; do not improvise public signup to work around that.

## Separate application data

All instance secrets and user-provided data belong outside version control: `config.php`, SMTP passwords, API keys, avatar files, database exports, SQL dumps, Android signing files and live APKs.

The `public/android_apk_config.php` file only advertises an APK if the operator has deliberately placed the exact signed file under `public/downloads/`. A new operator should disable that advertisement until they have built and signed an APK for **their own** domain.

## Local development

For MAMP, point Apache to `public/` (or use an equivalent local virtual-host arrangement), adjust `db_port` in private `config.php` to the actual local MySQL port, and never import a production database into a public development environment. The hosted app and development database are intentionally independent.
