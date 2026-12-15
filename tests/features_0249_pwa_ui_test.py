"""v0.2.49: interfaz PWA, 3 anchos, API simulada. Sin conexión ni MySQL."""
import asyncio, json
from pathlib import Path
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root
from features_0238_ui_test import EXTRAS as ACCOUNT_EXTRAS
from features_0239_ui_test import EXTRAS as COMMUNITY_EXTRAS
from features_0241_ui_test import EXTRAS as SECTION_EXTRAS

async def run(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':900})
 errors=[];p.on('pageerror',lambda error:errors.append(str(error)))
 await p.set_content(html)
 # set_content usa about:blank; simulamos la página HTTPS para el botón de instalación.
 await p.evaluate("Object.defineProperty(window,'isSecureContext',{configurable:true,value:true})")
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 for script in (MOCK,ACCOUNT_EXTRAS,COMMUNITY_EXTRAS,SECTION_EXTRAS): await p.evaluate(script)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for()
 await p.locator('#navAccount').click()
 assert await p.locator('#pwaInstallSection').is_visible()
 assert 'Instalar BibliotecAPP' in await p.locator('#pwaInstallSection').inner_text()
 assert await p.locator('#bottomNav').is_visible()
 assert await p.locator('#pwaInstallBtn').is_hidden()
 assert await p.locator('link[rel="manifest"]').get_attribute('href')=='manifest.php?v=0.2.49'
 await p.evaluate('''()=>{
  const ev=new Event('beforeinstallprompt');
  ev.prompt=async()=>{window.__installPrompts=(window.__installPrompts||0)+1};
  ev.userChoice=Promise.resolve({outcome:'dismissed'});
  window.dispatchEvent(ev);
 }''')
 assert await p.locator('#pwaInstallBtn').is_visible()
 assert not await p.evaluate('Boolean(window.__installPrompts)')
 await p.locator('#pwaInstallBtn').click()
 assert await p.evaluate('window.__installPrompts')==1
 assert await p.locator('#pwaInstallBtn').is_hidden()
 await p.evaluate('''()=>{Object.defineProperty(navigator,'standalone',{configurable:true,value:true});refreshPwaInstallUI();}''')
 assert 'aplicación instalada' in await p.locator('#pwaInstallHelp').inner_text()
 assert await p.locator('#pwaInstallBtn').is_hidden()
 dims=await p.evaluate('({w:document.documentElement.clientWidth,s:document.documentElement.scrollWidth})')
 assert dims['s']<=dims['w']+2,dims
 assert not errors,errors
 print('PASS 0.2.49',width,'px · instalación, ayuda, standalone y barra inferior')
 await p.close()

async def main():
 manifest=json.loads((root/'manifest.webmanifest').read_text())
 assert manifest['start_url']=='./' and manifest['scope']=='./' and manifest['display']=='standalone'
 from PIL import Image
 for icon in manifest['icons']:
  file=root/icon['src']; assert file.exists(),file
  with Image.open(file) as im: assert im.size==tuple(map(int,icon['sizes'].split('x')))
 index=(root/'index.php').read_text()
 assert 'Cache-Control: private, no-store' in index
 assert 'application/manifest+json' in (root/'manifest.php').read_text()
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for w in (320,390,1180):await run(b,w)
  finally:await b.close()

if __name__=='__main__':asyncio.run(main())
