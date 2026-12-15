# Publishing a sanitized source snapshot

This checkout contains code, safe project assets, generic database schema and migration sources. It **does not** include a production database, real avatars, private config, APK, Android keystore or saved credentials.

1. Run `python3 -B tools/auditar_publicacion.py` and review its result.
2. Inspect `git status` and every file in `git diff --cached --name-only` before the first push.
3. The historical `tools/publicar_github.sh` is a private bootstrap helper only, not the public release or upgrade procedure. For the existing repository use a reviewed commit and GitHub release; pushing does not deploy to hosting.
4. Review the private repository and test a standalone deployment using a new database and operator-specific administrator; only then consider a public release.
5. Never add previous ZIP histories, production backups, `config.php`, signing keys or actual screenshots of users. Do not import a prior git history that might contain secrets.

If a secret has ever been committed and pushed, rewriting commit history is insufficient on its own: rotate/revoke that credential.

For a sanitized source ZIP and checksum, run:

```sh
python3 -B tools/empaquetar_fuentes.py "$HOME/Downloads/BibliotecAPP-sources.zip"
```
