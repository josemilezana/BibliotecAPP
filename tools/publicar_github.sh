#!/usr/bin/env bash
# Run from the extracted repository with a personal GitHub login; never from a production host.
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"
MODE="${1:---dry-run}"
if [[ "$MODE" != --dry-run && "$MODE" != --apply ]]; then echo 'Usage: bash tools/publicar_github.sh --dry-run|--apply' >&2; exit 2; fi
command -v python3 >/dev/null || { echo 'Python 3 required.' >&2; exit 2; }
python3 -B tools/auditar_publicacion.py
if [[ "$MODE" == --dry-run ]]; then
  echo 'Audit OK. The publish operation creates a NEW PRIVATE BibliotecAPP repository in your GitHub account.'
  echo 'No remote changes have been made. Use --apply only after reviewing the extracted files.'
  exit 0
fi
command -v git >/dev/null || { echo 'Install Git first.' >&2; exit 2; }
command -v gh >/dev/null || { echo 'Install GitHub CLI (gh) on your Mac; then run gh auth login.' >&2; exit 2; }
if ! gh auth status >/dev/null 2>&1; then
  echo 'A GitHub sign-in is required; opening the official gh login flow.'
  gh auth login --hostname github.com --git-protocol https --web
fi
OWNER="$(gh api user --jq '.login')"
if [[ -z "$OWNER" ]]; then echo 'Could not identify GitHub account.' >&2; exit 2; fi
if [[ -d .git ]]; then echo 'Existing Git history detected. Not importing it for safety.' >&2; exit 2; fi
if gh repo view "$OWNER/BibliotecAPP" --json name >/dev/null 2>&1; then
  echo "Repository $OWNER/BibliotecAPP already exists. Refusing to overwrite it." >&2
  exit 2
fi
if [[ -z "$(git config user.name || true)" || -z "$(git config user.email || true)" ]]; then
  echo 'Configure your Git commit identity first (git config --global user.name / user.email).' >&2
  exit 2
fi
printf 'Create and push a NEW PRIVATE repository at github.com/%s/BibliotecAPP? Type CREAR: ' "$OWNER"
read -r CONFIRM
[[ "$CONFIRM" == CREAR ]] || { echo 'Cancelled'; exit 0; }
git init -q
git checkout -qb main
git add -A
if git ls-files | grep -Eq '(^|/)(config\.php|\.env|assetlinks\.json)$|\.(apk|aab|jks|keystore|pem|sqlite|db)$'; then
  echo 'A forbidden file was staged. Aborting before commit.' >&2
  exit 1
fi
git commit -m 'Initial sanitized BibliotecAPP web 0.2.62 source'
gh repo create "$OWNER/BibliotecAPP" --private --source=. --remote=origin --push
if [[ "$(gh repo view "$OWNER/BibliotecAPP" --json isPrivate --jq '.isPrivate')" != true ]]; then
  echo 'ALERT: Could not verify private visibility! Stop and inspect the repository immediately.' >&2
  exit 1
fi
echo "OK: https://github.com/$OWNER/BibliotecAPP (PRIVATE). No production files were modified."
