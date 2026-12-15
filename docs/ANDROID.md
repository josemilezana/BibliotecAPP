# Android, PWA and APK

The server provides the website and API. The optional Android APK is a domain-linked Trusted Web Activity (TWA), **not** a copy of PHP or MySQL.

- Android signing keys/keystores are never stored in this source repository.
- `/.well-known/assetlinks.json` belongs to each operator's public domain and must contain the fingerprint of that operator's signing certificate.
- `public/android_apk_config.php` is a single place to configure the optional downloadable APK; it is not the APK itself.
- The first-time example points to a particular Android version, but the link is hidden if the file is absent. On an independent deployment, disable downloads until a matching signed package is published.
- Keep APK binaries and all private signing material outside Git. Verify SHA-256 on every distribution.
- Web UI changes normally reach installed TWA clients through HTTPS without rebuilding Android. Updates to native components or Android configuration require a newly signed APK.
