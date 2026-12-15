#!/usr/bin/env python3
"""Package sanitized sources into an externally located ZIP (no secrets or git history)."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
from hashlib import sha256
import subprocess, sys
ROOT = Path(__file__).resolve().parents[1]
if len(sys.argv) != 2:
    sys.exit('Uso: python3 tools/empaquetar_fuentes.py /ruta/externa/BibliotecAPP-sources.zip')
output = Path(sys.argv[1]).expanduser().resolve()
if output == ROOT or ROOT in output.parents: sys.exit('ERROR: crea el ZIP fuera del directorio del repositorio.')
subprocess.run([sys.executable, '-B', str(ROOT/'tools/auditar_publicacion.py')], check=True)
paths=[]
allowed_roots={'public','src','sql','tests','tools','docs','.github'}
allowed_top={'.gitignore','README.md','CHANGELOG.md','config.example.php','LICENSE'}
for p in ROOT.rglob('*'):
    if not p.is_file() or p.is_symlink(): continue
    rel=p.relative_to(ROOT)
    if rel.parts[0] in allowed_roots or str(rel) in allowed_top:
        if any(part in {'.git','__pycache__','vendor','private','storage','uploads','backups','node_modules'} for part in rel.parts): continue
        if p.suffix.lower() in {'.apk','.aab','.jks','.keystore','.pem','.p12','.pfx','.sqlite','.db'}: continue
        if p.name in {'assetlinks.json','config.php'}: continue
        paths.append(rel)
output.parent.mkdir(parents=True,exist_ok=True)
# Compatible with Python 3.6 (macOS Monterey may ship an older python3).
with ZipFile(output,'w',ZIP_DEFLATED) as z:
    for rel in sorted(paths): z.write(ROOT/rel,arcname=str(Path('BibliotecAPP')/rel))
checksum=sha256(output.read_bytes()).hexdigest()
(output.with_suffix(output.suffix+'.sha256')).write_text(f'{checksum}  {output.name}\n')
print(f'Paquete: {output}\nArchivos: {len(paths)}\nSHA-256: {checksum}')
