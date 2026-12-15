# Maintenance and release procedure

1. Start from the intended Git commit, not a mixed local working tree. Verify the version and run `python3 -B tools/auditar_publicacion.py`.
2. Develop and test locally. Capture a verified backup of any production PHP/assets that will change and a complete database backup **before** any migration. Never put these backups in the repository.
3. Review all new SQL and compare with the current database schema. Never run `sql/schema.sql` against a live instance. MySQL DDL may not roll back transactionally.
4. Deploy only the required web and private PHP files, adapting paths to your hosting environment. Preserve `config.php`, avatars, sessions and instance keys. Avoid `rsync --delete` on a live installation.
5. Check syntax, hashes, HTTP responses, session handling, manifest/service worker resources and the key application interactions with a non-destructive test account.
6. Publish newsletters, APKs and other operator actions **separately** after verifying the website. Do not send mass mail as a side effect of a code deployment.
7. Keep a documented file rollback procedure and a separate, carefully reviewed database recovery plan.

**Web and Android versions differ:** a TWA APK generally loads current web code from the operator's server. Rebuild and re-sign Android only when the native wrapper, icon, signing scheme or Android requirements change.
