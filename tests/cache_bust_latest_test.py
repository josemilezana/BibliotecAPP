from pathlib import Path
import re
root=Path(__file__).resolve().parents[1]
index=(root/'public/index.php').read_text()
js=(root/'public/assets/app.js').read_text()
assert 'src="assets/app.js?v=0.2.28.1"' in index
assert 'id="mailboxBtn"' in index and "$('mailboxBtn').onclick=" in js
assert 'data-request-copy' in js and 'Pedir este libro' in js
print('PASS: latest cache bust, mailbox and request button included')
