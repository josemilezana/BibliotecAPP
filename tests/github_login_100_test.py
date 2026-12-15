from pathlib import Path
root=Path(__file__).resolve().parents[1]
index=(root/'public/index.php').read_text(encoding='utf-8')
assert index.count('class="auth-github-link"') == 1
auth=index.split('<section id="authView"',1)[1].split('</section>',1)[0]
assert 'class="auth-github-link"' in auth
assert 'href="https://github.com/josemilezana/BibliotecAPP"' in auth
assert 'target="_blank" rel="noopener noreferrer"' in auth
assert 'aria-label="Ver BibliotecAPP en GitHub"' in auth
assert 'BibliotecAPP · v1.0.0' in auth
assert 'assets/app.js?v=1.0.0' in index
assert 'assets/style.css?v=1.0.0' in index
sw=(root/'public/service-worker.js').read_text(encoding='utf-8')
assert "CACHE_PREFIX + '1.0.0'" in sw
assert 'assets/app.js?v=1.0.0' in sw and 'assets/style.css?v=1.0.0' in sw
print('PASS: login GitHub shortcut and version/cache consistency')
