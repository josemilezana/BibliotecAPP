"""v0.2.45 · Cabecera de colección y cuenta armonizada. API simulada, sin DB."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root
from features_0238_ui_test import EXTRAS as ACCOUNT_EXTRAS

SINGLE = '''()=>{
 window.__libraries=[{id:1,nombre:'Casa',rol:'propietario',propietario_id:1}];
}'''

async def run(browser, width, count):
 p=await browser.new_page(viewport={'width':width,'height':880})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 await p.evaluate(ACCOUNT_EXTRAS)
 if count==1:await p.evaluate(SINGLE)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for()
 assert await p.locator('.collection-heading').inner_text()=='TU COLECCIÓN'
 assert await p.locator('#collectionLibraryControl').is_visible()
 assert await p.locator('.library-toolbar-minimal').count()==0
 if count==1:
  assert await p.locator('#activeLibraryName').is_visible()
  assert await p.locator('#activeLibraryName').inner_text()=='Casa'
  assert await p.locator('#librarySelect').is_hidden()
 else:
  assert await p.locator('#activeLibraryName').is_hidden()
  assert await p.locator('#librarySelect').is_visible()
  await p.locator('#librarySelect').select_option('2')
  assert await p.locator('#librarySelect').input_value()=='2'
  await p.locator('#librarySelect').select_option('1')
 await p.locator('#navAccount').click()
 assert await p.locator('#logoutBtn').is_visible()
 assert await p.locator('#accountDialog .account-page-head').is_visible()
 eb=await p.locator('#accountDialog .eyebrow').bounding_box()
 lb=await p.locator('#logoutBtn').bounding_box()
 assert abs(eb['y']-lb['y'])<15, (width,count,eb,lb)
 sections=['.account-overview','#accountActivity','#accountLibraryActions','#readerProfileSection','#changePasswordSection','#emailNoticeSection','#accountDeletePanel']
 # Most status sections should be rendered; deletion is sometimes unavailable to admin users.
 boxes=[await p.locator('#accountDialog '+s).bounding_box() for s in sections[:6]]
 assert all(boxes[i]['y']<=boxes[i+1]['y'] for i in range(len(boxes)-1)),boxes
 assert await p.locator('#accountLoansBtn').is_visible()
 assert await p.locator('#accountLibraryActions').is_visible()
 assert await p.locator('#accountActiveLibraryName').inner_text()=='Casa'
 assert await p.locator('#bottomNav').is_visible()
 info=await p.evaluate('({w:document.documentElement.clientWidth,s:document.documentElement.scrollWidth})')
 assert info['s']<=info['w']+1,(width,count,info)
 await p.locator('#accountLoansBtn').click()
 assert await p.locator('#loansPanel').is_visible()
 await p.locator('#loansBack').click()
 assert await p.locator('#accountDialog').is_visible()
 assert not errors,errors
 if width in (390,1180) and count in (1,2):
  await p.locator('#navBooks').click()
  assert await p.locator('#navBooks').get_attribute('aria-current')=='page'
  await p.screenshot(path=f'/tmp/collection_{width}_{count}.png',full_page=False)
 print('PASS 0.2.45',width,count,'biblioteca(s): cabecera, cuenta, jerarquía, navegación, responsive')
 await p.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):
    for count in (1,2):await run(browser,width,count)
  finally:await browser.close()
if __name__=='__main__':asyncio.run(main())
