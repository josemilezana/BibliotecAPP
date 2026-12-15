"""v0.2.41: secciones integradas con barra inferior persistente y guardia de cambios, sin API real."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK,html,root
from features_0239_ui_test import EXTRAS as COMMUNITY_EXTRAS

EXTRAS='''()=>{
 const orig=window.fetch;
 window.fetch=async(url,opts={})=>{
  const a=new URL(url,'https://mock.invalid').searchParams.get('action');
  let v=null;
  if(a==='account_info')v={ok:true,account:{id:1,nombre:'Test',email:'test@example.org',email_verificado_en:'2026-01-01',bibliotecas_propias:[],membresias:1,ejemplares:2,prestamos_activos:0}};
  if(a==='reader_profile')v={ok:true,lector:{nivel:1,nombre:'Curioso',compartidos:0,faltan:4,siguiente:2},tiene_avatar:false};
  if(a==='notification_settings')v={ok:true,avisos_email_mensajes:true,newsletter_actualizaciones:true};
  if(a==='mailbox_list')v={ok:true,items:[],page:1,pages:1,total:0};
  if(v!==null)return {ok:true,status:200,json:async()=>v};
  return orig(url,opts);
 }
}'''

async def test(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':860})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 await p.evaluate(COMMUNITY_EXTRAS)
 await p.evaluate(EXTRAS)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for()
 assert await p.locator('#collectionPage').is_visible()
 assert await p.locator('#navBooks').get_attribute('aria-current')=='page'
 assert await p.locator('#bottomNav').is_visible()
 # Alta como página, no diálogo modal
 await p.locator('#navAddBook').click()
 assert await p.locator('#bookDialog').is_visible()
 assert await p.locator('#bookDialog').evaluate('(el)=>el.open&&!el.matches(":modal")')
 assert await p.locator('#bookDialog').evaluate('(el)=>el.parentElement.id')=='appView'
 assert await p.locator('#collectionPage').is_hidden()
 assert await p.locator('#bottomNav').is_visible()
 assert await p.locator('#navAddBook').get_attribute('aria-current')=='page'
 await p.locator('#isbn').fill('9788433948090')
 await p.evaluate('window.confirm=()=>false')
 await p.locator('#navCommunities').click()
 assert await p.locator('#bookDialog').is_visible(), 'Debe conservar el formulario si rechaza descartarlo'
 await p.evaluate('window.confirm=()=>true')
 await p.locator('#navCommunities').click()
 assert await p.locator('#bookDialog').is_hidden()
 assert await p.locator('#communitiesDialog').is_visible()
 assert await p.locator('#navCommunities').get_attribute('aria-current')=='page'
 assert await p.locator('#bottomNav').is_visible()
 await p.locator('[data-open-community="7"]').click()
 await p.locator('.community-book').first.wait_for()
 assert await p.locator('.community-request-btn').count()>0
 await p.locator('#navMailbox').click()
 assert await p.locator('#mailboxDialog').is_visible()
 assert await p.locator('#communitiesDialog').is_hidden()
 assert await p.locator('#navMailbox').get_attribute('aria-current')=='page'
 assert await p.locator('#bottomNav').is_visible()
 await p.locator('#navAccount').click()
 assert await p.locator('#accountDialog').is_visible()
 assert await p.locator('#accountDialog').evaluate('(el)=>el.open&&!el.matches(":modal")')
 assert await p.locator('#accountLibraryActions').is_visible()
 assert await p.locator('#logoutBtn').is_visible()
 assert await p.locator('#bottomNav').is_visible()
 assert await p.locator('#navAccount').get_attribute('aria-current')=='page'
 # Flecha regresar a Mis libros
 await p.locator('#accountDialog [data-close="accountDialog"]').first.click()
 assert await p.locator('#collectionPage').is_visible()
 assert await p.locator('#accountDialog').is_hidden()
 # El acceso a buscar recupera el catálogo
 await p.locator('#navBooks').click()
 assert await p.locator('#search').is_visible()
 assert await p.locator('#navBooks').get_attribute('aria-current')=='page'
 await p.screenshot(path=f'/tmp/screen_books_{width}.png', full_page=False)
 await p.locator('#navAddBook').click()
 await p.screenshot(path=f'/tmp/screen_add_{width}.png', full_page=False)
 dims=await p.evaluate('({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['width']+2,(width,dims)
 assert not errors,errors
 print('PASS v0.2.41',width,'px: cinco páginas, nav persistente, cambios sin guardar, cuenta, comunidades, mensajes')
 await p.close()

async def main():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium', args=['--no-sandbox'])
  try:
   for w in (320,390,1180):await test(b,w)
  finally:await b.close()

if __name__=='__main__':asyncio.run(main())
