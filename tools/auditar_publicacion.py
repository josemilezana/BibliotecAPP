#!/usr/bin/env python3
"""Fail-closed lightweight source publication check (stdlib only).

A source audit is not a replacement for manual review and independent security testing.
"""
from pathlib import Path
import re, sys
ROOT = Path(__file__).resolve().parents[1]
SCAN_EXT = {'.php', '.js', '.py', '.sql', '.md', '.json', '.cjs', '.css', '.yml', '.yaml', '.webmanifest', '.htaccess', '.gitignore', '.sh', '.command', '.txt'}
BLOCKED_FILES = {'config.php', '.env', 'assetlinks.json'}
BLOCKED_EXT = {'.apk','.aab','.jks','.keystore','.pem','.p12','.pfx','.sqlite','.sqlite3','.db','.dump'}
BLOCKED_PARTS = {'vendor','private','storage','uploads','backups','node_modules','.git','__pycache__'}
SENSITIVE = [
 (r'(?i)(?:[a-z0-9._%+-]+@(?!example\.org|example\.com)[a-z0-9.-]+\.(?:es|com)|dbs[0-9]{8,}|su[0-9]{6,}|access-[0-9]{9,})', 'possible operator identity'),
 (r'(?i)(?:/(?:Users|home)/[^/\s]+/(?:Documents|Downloads|Sites|www)/|/mnt/data/)[^\s]+', 'private installation path'),
 (r'(?i)-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----', 'private key'),
 (r'(?i)(?:smtp_password|db_pass|api_token|secret)[\'\"]?\s*(?:=>|=|:)\s*[\'\"](?!CAMBIAR_|INTRODUCE_|<|\$|\{|\}|example|notificaciones@)([^\'\"]{12,})[\'\"]', 'possible hard-coded secret'),
]
ERRORS=[]; checked=0
for p in ROOT.rglob('*'):
    if not p.is_file(): continue
    rel=p.relative_to(ROOT)
    if any(part in BLOCKED_PARTS for part in rel.parts):
        if '.git' not in rel.parts: ERRORS.append(f'{rel}: forbidden private or build directory')
        continue
    if p.name in BLOCKED_FILES or p.suffix.lower() in BLOCKED_EXT:
        ERRORS.append(f'{rel}: forbidden file type/name');continue
    if p.suffix.lower() not in SCAN_EXT and p.name not in {'.gitignore'}:continue
    if p.stat().st_size>2_000_000:
        ERRORS.append(f'{rel}: unusually large source file');continue
    try: content=p.read_text(encoding='utf-8')
    except UnicodeError: ERRORS.append(f'{rel}: unreadable text file');continue
    checked+=1
    if rel.as_posix() == 'tools/auditar_publicacion.py':
        continue  # Avoid matching literal regular-expression examples in the scanner itself.
    for pattern, category in SENSITIVE:
        for hit in re.finditer(pattern,content):
            # SQL and code may safely mention the names of configuration keys;
            # the regex only rejects non-placeholder literals, not key names.
            line=content.count('\n',0,hit.start())+1
            ERRORS.append(f'{rel}:{line}: {category}')
if ERRORS:
    print('FAIL: ' + str(len(ERRORS)) + ' possible leak(s):')
    for err in ERRORS[:60]:print('  '+err)
    sys.exit(1)
print(f'OK: {checked} text files reviewed; no known operator-specific values or blocked files. Manual review still required.')
