"""v0.2.55: filtros efímeros, ojo, gráfica con todos los géneros e invitación por WhatsApp.
Pruebas del navegador con API simulada, sin efectos en IONOS ni BD real.
"""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK,html,root

EXTRAS=r'''()=>{
 const parent=window.fetch;
 window.__fakeGenres=[
  {nombre:'Novela',cantidad:4,color:'#387F5A'},
  {nombre:'Ensayo',cantidad:3,color:'#5273AE'},
  {nombre:'Poesía',cantidad:2,color:'#9A5AA8'},
  {nombre:'Cómic',cantidad:2,color:'#C37B33'},
  {nombre:'Infantil',cantidad:1,color:'#2D94A0'},
  {nombre:'Cuentos',cantidad:1,color:'#B67B50'},
  {nombre:'Teatro',cantidad:1,color:'#9172B5'},
  {nombre:'Otro',cantidad:1,color:'#697781'},
  {nombre:'Sin género',cantidad:1,color:'#859188'}];
 window.fetch=async(url,opts={})=>{
  const a=new URL(url,'https://mock.invalid').searchParams.get('action');
  if(a==='reading_overview')return {ok:true,status:200,json:async()=>({ok:true,total:16,leidos:7,leyendo:2,pendientes:7,generos:window.__fakeGenres})};
  if(a==='community_updates')return {ok:true,status:200,json:async()=>({ok:true,total:0,items:[]})};
  if(a==='registration_invite_whatsapp_create')return {ok:true,status:200,json:async()=>({ok:true,url:'https://biblioteca.example.org/?signup='+'a'.repeat(64)})};
  return parent(url,opts);
 };
}'''

async def run(browser,w):
 p=await browser.new_page(viewport={'width':w,'height':900})
 errors=[];p.on('pageerror',lambda error:errors.append(str(error)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 # Los filtros que la versión anterior guardó no deben restaurarse jamás.
 await p.evaluate('''()=>{window.__store['bibliotecapp_collection_v025_1_1']=JSON.stringify({q:'persistido',genreIds:[1],readingFilter:'leido',sort:'rating',viewMode:'detailed'});}''')
 await p.evaluate(EXTRAS)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for(timeout=12000)
 assert await p.locator('#search').input_value()==''
 assert await p.locator('#catalogSort').input_value()=='recent'
 assert await p.locator('#activeFiltersCount').is_hidden()
 assert await p.locator('.reading-pie').count()==1
 assert await p.locator('.reading-pie-dot').count()==9
 assert await p.locator('.reading-pie-legend-item').count()==9
 assert await p.locator('.reading-pie-hole strong').inner_text()=='16'
 assert (await p.locator('.reading-pie-legend').inner_text()).count('Otros géneros')==0
 chart=await p.locator('#readingGenreChart').bounding_box()
 pie=await p.locator('.reading-pie').bounding_box()
 legend=await p.locator('.reading-pie-legend').bounding_box()
 assert chart and pie and legend and pie['x']<legend['x'], (chart,pie,legend)
 if w==390: await p.screenshot(path='/tmp/bibliotecapp_055_resumen_390.png')
 await p.locator('#navCommunities').click()
 await p.locator('#globalToggleFilters').click()
 await p.locator('#globalHideOwn').wait_for(state='visible')
 assert await p.locator('#globalHideOwn').get_attribute('aria-pressed')=='true'
 assert await p.locator('#globalActiveFilters').is_visible()
 assert await p.locator('#globalFilterChips [data-global-clear]').count()==1
 await p.locator('#navBooks').click()
 await p.locator('#toggleCatalogFilters').click()
 await p.locator('[data-genre-filter="1"]').click()
 assert await p.locator('#activeFiltersCount').inner_text()=='1'
 # Un cambio de biblioteca comienza sin filtros previos.
 await p.locator('#librarySelect').select_option('2')
 assert await p.locator('#search').input_value()==''
 assert await p.locator('#activeFiltersCount').is_hidden()
 # La invitación por WhatsApp está en la administración, no en fichas comunes.
 await p.evaluate("document.getElementById('appAdminInviteDialog').showModal()")
 await p.locator('#appAdminInviteWhatsappButton').click()
 await p.locator('#appAdminInviteWhatsappArea').wait_for(state='visible')
 assert 'signup=' in await p.locator('#appAdminInviteWhatsappLink').input_value()
 assert 'wa.me/?text=' in await p.locator('#appAdminInviteWhatsappShare').get_attribute('href')
 widths=await p.evaluate('({doc:document.documentElement.scrollWidth,view:document.documentElement.clientWidth})')
 assert widths['doc']<=widths['view']+2,(w,widths)
 assert not errors,errors
 print('PASS 0.2.55',w,'px, filtros, donut, WhatsApp, responsive')
 await p.close()

async def test_login(browser):
 p=await browser.new_page(viewport={'width':390,'height':780})
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 # Mock de API: no hay sesión.
 await p.evaluate("""()=>{window.fetch=async()=>({ok:true,status:200,json:async()=>({ok:true,user:null})})}""")
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('#authView').wait_for(state='visible')
 assert 'Tus libros, y los de la comunidad, siempre a mano' in await p.locator('.subheading').inner_text()
 assert await p.locator('#togglePasswordVisibility svg').count()==2
 assert await p.locator('#togglePasswordVisibility').inner_text()==''
 await p.locator('#togglePasswordVisibility').click()
 assert await p.locator('#authPassword').get_attribute('type')=='text'
 assert await p.locator('#togglePasswordVisibility').get_attribute('aria-label')=='Ocultar contraseña'
 await p.locator('#togglePasswordVisibility').click()
 assert await p.locator('#authPassword').get_attribute('type')=='password'
 print('PASS login lema y ojo interactivo')
 await p.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for w in (320,390,1180):await run(browser,w)
   await test_login(browser)
  finally:await browser.close()
if __name__=='__main__': asyncio.run(main())
