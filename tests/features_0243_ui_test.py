"""v0.2.43 · Alta guiada: prueba funcional de los tres pasos sin base de datos."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root
from features_0239_ui_test import EXTRAS as COMMUNITY_EXTRAS
from features_0241_ui_test import EXTRAS as SECTION_EXTRAS

async def run(browser,width):
 page=await browser.new_page(viewport={'width':width,'height':850})
 errors=[]
 page.on('pageerror',lambda e:errors.append(str(e)))
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate(MOCK)
 await page.evaluate(COMMUNITY_EXTRAS)
 await page.evaluate(SECTION_EXTRAS)
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('.book-card').first.wait_for()
 await page.locator('#navAddBook').click()
 assert await page.locator('#bookDialog').is_visible()
 assert await page.locator('#bottomNav').is_visible()
 assert await page.locator('#addStepIdentify').is_visible()
 assert await page.locator('#addStepReview').is_hidden()
 assert await page.locator('#addStepSave').is_hidden()
 assert await page.locator('#addIdentifyNext').is_hidden()
 await page.locator('#addWithoutIsbn').click()
 assert await page.locator('#addStepReview').is_visible()
 assert await page.locator('#addStepIdentify').is_hidden()
 assert await page.locator('#addStepSave').is_hidden()
 await page.locator('#addReviewNext').click()
 assert await page.locator('#addStepReview').is_visible(), 'Sin título no se puede pasar al paso 3'
 await page.locator('#titulo').fill('Libro manual nuevo')
 await page.locator('#autores').fill('Autora nueva')
 await page.locator('#addReviewNext').click()
 assert await page.locator('#addStepSave').is_visible()
 assert await page.locator('#addWizardSaveActions').is_visible()
 assert 'Libro manual nuevo' in await page.locator('#addBookSummary').inner_text()
 # Volver y conservar ediciones.
 await page.locator('#addSaveBack').click()
 assert await page.locator('#titulo').input_value()=='Libro manual nuevo'
 await page.locator('#addReviewNext').click()
 await page.locator('input[name="ubicacion"]').fill('Estantería 5')
 await page.locator('#saveBook').click()
 await page.wait_for_function('window.__calls.some(c=>c.a==="add")')
 saved=await page.evaluate('window.__calls.find(c=>c.a==="add").body')
 assert saved['titulo']=='Libro manual nuevo',saved
 assert saved['autores']=='Autora nueva',saved
 assert saved['ubicacion']=='Estantería 5',saved
 assert saved['propietario_usuario_id']==1,saved
 # Entrada posterior de nuevo libro vuelve a comenzar en identificar.
 await page.locator('#navAddBook').click()
 assert await page.locator('#addStepIdentify').is_visible()
 assert await page.locator('#titulo').input_value()==''
 # Búsqueda con resultado: pasa automáticamente a revisión sin añadir el libro.
 await page.evaluate('''()=>{const original=window.fetch;window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid');
  if(u.searchParams.get('action')==='lookup') return {ok:true,status:200,json:async()=>({ok:true,found:true,isbn13:'9788433948090',cached:true,existing:[],book:{isbn13:'9788433948090',titulo:'Libro hallado por ISBN',autores:'Autora',paginas:120,fuente:'openlibrary',portada_url:''}})};
  return original(url,opts);
 };}''')
 await page.locator('#isbn').fill('9788433948090')
 await page.locator('#lookupBtn').click()
 await page.locator('#addStepReview').wait_for(state='visible')
 assert await page.locator('#titulo').input_value()=='Libro hallado por ISBN'
 assert 'Metadatos del catálogo' in await page.locator('#addReviewLookupStatus').inner_text()
 assert not errors,errors
 dims=await page.evaluate('({client:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['client']+2,dims
 print('PASS 0.2.43',width,'px · alta guiada, edición, guardado y navegación')
 await page.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180): await run(browser,width)
  finally: await browser.close()

if __name__=='__main__': asyncio.run(main())
