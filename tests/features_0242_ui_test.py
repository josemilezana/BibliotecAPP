"""v0.2.42: fichas integradas, navegación sin teclado y búsquedas externas."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK,html,root
from features_0239_ui_test import EXTRAS as COMMUNITY_EXTRAS
from features_0241_ui_test import EXTRAS as SECTION_EXTRAS

SHARE_MOCK = '''()=>{
 const oldFetch=window.fetch;
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid');const action=u.searchParams.get('action');
  if(action==='community_copy_shares')return {ok:true,status:200,json:async()=>({ok:true,communities:[{comunidad_id:7,compartido:0,mostrar_notas:0,nombre:'Amigos lectores'}]})};
  if(action==='community_copy_share_set')return {ok:true,status:200,json:async()=>({ok:true})};
  return oldFetch(url,opts);
 };
}'''

async def run(browser,width):
 page=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate(MOCK);await page.evaluate(COMMUNITY_EXTRAS);await page.evaluate(SECTION_EXTRAS);await page.evaluate(SHARE_MOCK)
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('.book-card').first.wait_for()
 # Libros: no se fuerza foco al volver desde otra sección
 await page.locator('#navAccount').click()
 await page.locator('#navBooks').click()
 assert await page.evaluate("document.activeElement?.id")!='search','El teclado virtual no debe abrirse solo'
 assert await page.locator('#collectionPage').is_visible()
 # links: title, cover, wiki, se elimina Literal
 card=page.locator('.book-card[data-edition="11"]')
 author=card.locator('.card-author-link')
 assert 'es.wikipedia.org/wiki/Especial:Buscar?search=Autora' in await author.get_attribute('href')
 assert await card.locator('.card-title-link').count()==1
 assert await card.locator('.card-cover-link').count()==1
 # ficha integrada al tocar la portada
 await card.locator('.card-cover-link').click()
 assert await page.locator('#metadataDialog').is_visible()
 assert await page.locator('#metadataDialog').evaluate('(el)=>el.open&&!el.matches(":modal")')
 assert await page.locator('#metadataDialog').evaluate('(el)=>el.parentElement.id')=='appView'
 assert await page.locator('#bottomNav').is_visible()
 assert await page.locator('#collectionPage').is_hidden()
 assert await page.locator('#navBooks').get_attribute('aria-current')=='page'
 # datos editados deben requerir confirmación al salir por la barra
 await page.locator('#metadataForm input[name=titulo]').fill('Cambio no guardado')
 await page.evaluate('window.confirm=()=>false')
 await page.locator('#navCommunities').click()
 assert await page.locator('#metadataDialog').is_visible()
 await page.evaluate('window.confirm=()=>true')
 await page.locator('#navBooks').click()
 assert await page.locator('#metadataDialog').is_hidden()
 assert await page.locator('#collectionPage').is_visible()
 # Título también abre la ficha
 await card.locator('.card-title-link').click()
 assert await page.locator('#metadataDialog').is_visible()
 await page.locator('#metadataDialog [data-close="metadataDialog"]').first.click()
 assert await page.locator('#collectionPage').is_visible()
 # compartir: como sección principal no modal
 await card.locator('[data-action="share-book"]').click()
 assert await page.locator('#shareCopyDialog').is_visible()
 assert await page.locator('#shareCopyDialog').evaluate('(el)=>el.open&&!el.matches(":modal")')
 assert await page.locator('#bottomNav').is_visible()
 assert await page.locator('#shareCopyOptions input[name="comunidad"]').count()==1
 # salir de compartir con cambios confirmados
 await page.locator('#shareCopyOptions input[name="comunidad"]').check()
 await page.evaluate('window.confirm=()=>false')
 await page.locator('#navAccount').click()
 assert await page.locator('#shareCopyDialog').is_visible()
 await page.evaluate('window.confirm=()=>true')
 await page.locator('#navBooks').click()
 assert await page.locator('#shareCopyDialog').is_hidden()
 # Links de reseñas con búsqueda del título: no portada de web; Literal retirado
 await page.locator('.book-card .book-more summary').first.click()
 links=card.locator('.rating-external-links')
 assert 'Literal' not in await links.inner_text()
 for site in ('quelibroleo.com','lecturalia.com'):
  loc=links.locator(f'a[href*="google.com/search"]:has-text("{ "Quelibroleo" if "quelibroleo" in site else "Lecturalia" }")')
  assert await loc.count()==1
  from urllib.parse import urlsplit,parse_qs,unquote
  query=parse_qs(urlsplit(await loc.get_attribute('href')).query).get('q',[''])[0]
  assert site in query and 'Libro de prueba' in query and 'Autora' in query,query
 # Comunidad: portada y título expanden la ficha comunitaria, Wikipedia funciona
 await page.locator('#navAccount').click()
 await page.locator('#legacyCommunitiesBtn').click()
 await page.locator('[data-open-community="7"]').click()
 c=page.locator('.community-book').first
 await c.locator('.card-title-link').click()
 assert await c.locator('details.community-more').evaluate('(el)=>el.open')
 assert await c.locator('.card-author-link').count()==1
 assert not errors,errors
 dims=await page.evaluate('({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['width']+2,dims
 print('PASS v0.2.42',width,'ficha y compartir integrados; links y enfoque correctos')
 await page.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):await run(browser,width)
  finally:await browser.close()

if __name__=='__main__':asyncio.run(main())
