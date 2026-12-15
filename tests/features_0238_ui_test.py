"""v0.2.38: navegacion sin duplicados, gestion desde cuenta y escaneo alineado.
Prueba en Chromium con API simulada, sin tocar MySQL ni producción.
"""
import asyncio
from pathlib import Path
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK,html,root

EXTRAS='''()=>{
 window.__unread=4;
 window.__nameRequested=null;
 window.prompt=(message)=>{window.__nameRequested=message;return 'Nueva biblioteca';};
 window.confirm=()=>true;
 window.__libraries=[{id:1,nombre:'Casa',rol:'propietario',propietario_id:1},{id:2,nombre:'Amigos',rol:'propietario',propietario_id:1}];
 const orig=window.fetch;
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');
  let v=null;
  if(a==='mailbox_unread')v={ok:true,unread:window.__unread};
  if(a==='account_info')v={ok:true,account:{id:1,nombre:'Test',email:'test@example.org',email_verificado_en:'2026-01-01',bibliotecas_propias:[],membresias:2,ejemplares:2,prestamos_activos:0}};
  if(a==='reader_profile')v={ok:true,lector:{nivel:0,nombre:'Curioso',compartidos:0,faltan:0,siguiente:1},tiene_avatar:false};
  if(a==='notification_settings')v={ok:true,avisos_email_mensajes:true,newsletter_actualizaciones:true};
  if(a==='libraries')v={ok:true,libraries:window.__libraries};
  if(a==='library_create'){
   window.__libraries.push({id:3,nombre:'Nueva biblioteca',rol:'propietario',propietario_id:1});
   v={ok:true,id:3};
  }
  if(v!==null){window.__calls.push({a});return {ok:true,status:200,json:async()=>v};}
  return orig(url,opts);
 }
}'''

async def test(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 await p.evaluate(EXTRAS)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for(timeout=8000)
 await p.wait_for_function("document.querySelector('#navMailboxBadge').textContent==='4'")
 assert await p.locator('#bottomNav').is_visible()
 assert await p.locator('#navMailboxBadge').is_visible()
 assert await p.locator('#bottomNav button').count()==5
 assert await p.locator('#navBooks .bottom-nav-label').inner_text()=='Mis libros'
 for sel in ('#mailboxBtn','#myAccountBtn','#communitiesBtn','#welcome'):
  assert await p.locator(sel).count()==0,sel
 assert await p.locator('#librarySelect').is_visible()
 assert await p.locator('#manageLibraryBtn').is_hidden()
 assert await p.locator('#createLibraryBtn').is_hidden()
 assert await p.locator('#logoutBtn').is_hidden()
 assert not await p.locator('#addBtn').is_visible()
 # cinco etiquetas en el mismo eje vertical, con un único alto de icono
 label_y=[]
 for sel in ('#navBooks','#navAddBook','#navCommunities','#navMailbox','#navAccount'):
  box=await p.locator(f'{sel} .bottom-nav-label').bounding_box();label_y.append(box['y'])
 assert max(label_y)-min(label_y)<1,(width,label_y)
 # el campo ISBN ocupa su propia fila; las dos acciones están alineadas
 await p.locator('#navAddBook').click()
 assert await p.locator('#bookDialog[open]').count()==1
 search=await p.locator('#lookupBtn').bounding_box();camera=await p.locator('#scanBtn').bounding_box()
 assert abs(search['y']-camera['y'])<2,(width,search,camera)
 assert search['x']+search['width']<=camera['x']+2
 assert await p.locator('#scanBtn').inner_text()=='Escanear ISBN'
 assert await p.locator('#scanBtn').get_attribute('aria-label')=='Escanear ISBN con la cámara'
 assert 'Rápido y automático' not in await p.locator('#bookDialog').inner_text()
 assert await p.locator('#scanPhoto').is_hidden()
 assert await p.locator('#scanBtn').evaluate('(el)=>getComputedStyle(el).backgroundColor') in ('rgb(255, 255, 255)','rgb(255,255,255)')
 await p.locator('#bookDialog [data-close="bookDialog"]').first.click()
 # gestionar biblioteca desde Cuenta, cerrando primero modal para no apilar diálogos
 await p.locator('#navAccount').click()
 await p.locator('#accountDialog[open]').wait_for(timeout=8000)
 assert await p.locator('#accountLibraryActions').is_visible()
 assert await p.locator('#accountActiveLibraryName').inner_text()=='Casa'
 assert await p.locator('#logoutBtn').is_visible()
 assert await p.locator('#manageLibraryBtn').is_visible()
 await p.locator('#manageLibraryBtn').click()
 assert await p.locator('#libraryDialog[open]').count()==1
 assert not await p.locator('#accountDialog').evaluate('(el)=>el.open')
 await p.locator('#libraryDialog [data-close="libraryDialog"]').click()
 await p.locator('#navAccount').click()
 await p.locator('#createLibraryBtn').click()
 await p.wait_for_function("document.querySelector('#librarySelect').value==='3'")
 assert not await p.locator('#accountDialog').evaluate('(el)=>el.open')
 assert not errors,errors
 dims=await p.evaluate('({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['width']+2,(width,dims)
 await p.close()
 print('PASS v0.2.38',width,'px: navbar/ISBN/cuenta/bibliotecas')

async def main():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):await test(b,width)
  finally:await b.close()
if __name__=='__main__':asyncio.run(main())
