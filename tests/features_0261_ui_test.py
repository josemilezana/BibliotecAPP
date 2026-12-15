"""v0.2.61 interfaz de resumen, búsqueda de aportadores, biblioteca y foto. API simulada."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root
from features_0253_ui_test import EXTRAS

async def run(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html);await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK);await p.evaluate(EXTRAS)
 await p.evaluate("""()=>{
  const parent=fetch;
  window.fetch=async(url,opts={})=>{
   const u=new URL(url,'https://mock.invalid');let a=u.searchParams.get('action');
   let v=null;
   if(u.pathname.endsWith('avatar_upload.php')){window.__avatarUploads=(window.__avatarUploads||0)+1;v={ok:true};}
   if(a==='global_catalog'){window.__lastGlobalUserId=u.searchParams.get('usuario_id');}
   if(a==='global_user_suggest')v={ok:true,users:[{id:11,nombre:'Ana Lectora'},{id:22,nombre:'Ana Díaz'}]};
   if(a==='global_overview')v={ok:true,titulos:3,ejemplares:4,usuarios:2,generos:[{nombre:'Novela',cantidad:2,color:'#387F5A'},{nombre:'Cómic',cantidad:2,color:'#AA7162'}]};
   if(a==='global_genres')v={ok:true,genres:[]};
   if(a==='global_catalog')v={ok:true,items:[{edicion_id:9,titulo:'Misterio',autores:'Ana',isbn13:'9788433948090',generos:[],copias:[{ejemplar_id:91,propietario_id:11,aportado_por:'Ana Lectora',disponible:true,lector:{nivel:2,nombre:'Lector habitual'}}]}],total:1,page:1,pages:1};
   if(a==='account_info')v={ok:true,account:{id:1,nombre:'Test',email:'test@example.org',bibliotecas_propias:[],membresias:1,ejemplares:3,prestamos_activos:0}};
   if(a==='reader_profile')v={ok:true,lector:{nivel:1,nombre:'Lector curioso',compartidos:2,faltan:3},tiene_avatar:false};
   if(a==='notification_settings')v={ok:true,avisos_email_mensajes:true,newsletter_actualizaciones:true};
   if(a==='library_reset')v={ok:true,message:'Biblioteca reseteada.',ejemplares_ocultados:3};
   return v?{ok:true,status:200,json:async()=>v}:parent(url,opts);
  };
 }""")
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('#readingCountTotal').get_by_text('16').wait_for()
 assert await p.locator('#readingCountReadPct').inner_text()=='(43,8%)', await p.locator('#readingCountReadPct').inner_text()
 assert await p.locator('#readingCountPendingPct').inner_text()=='(43,8%)'
 assert '(43,8%)' in await p.locator('#readingStatusViz .reading-status-label').first.inner_text()
 assert '(56,3%)' in await p.locator('#readingGenreChart .reading-pie-legend-item').first.inner_text()
 await p.locator('#communityUpdatesClose').click()
 await p.locator('#navCommunities').click()
 await p.locator('#globalCatalog .community-book').first.wait_for()
 assert await p.locator('.community-contribution .availability-pill').count()==1
 assert await p.locator('#globalCatalog .card-overview').count()==0
 assert await p.locator('#globalCatalog .community-synopsis').count()==0
 owner_button=p.locator('#globalCatalog .community-owner-filter').first
 assert await owner_button.count()==1
 assert 'Nivel' in await owner_button.inner_text()
 assert await p.locator('#globalCatalog .community-request-btn').count()==0
 status_button=p.locator('#globalCatalog .availability-action').first
 assert await status_button.count()==1
 await status_button.click()
 assert await p.locator('#messageComposeDialog').is_visible()
 await p.locator('#messageComposeDialog [data-close="messageComposeDialog"]').first.click()
 await owner_button.click()
 await p.wait_for_function('window.__lastGlobalUserId === "11"')
 assert await p.locator('#globalOwnerName').input_value()=='Ana Lectora'
 await p.locator('#globalClearFilters').click()
 await p.locator('#globalCatalog .community-book').first.wait_for()
 await p.locator('#globalToggleFilters').click()
 await p.locator('#globalOwnerName').fill('Ana')
 await p.locator('[data-choose-owner="11"]').wait_for()
 await p.locator('[data-choose-owner="11"]').click()
 assert await p.locator('#globalOwnerName').input_value()=='Ana Lectora'
 await p.wait_for_timeout(350)
 assert await p.evaluate("window.__lastGlobalUserId") == "11"
 await p.locator('#navAccount').click()
 await p.locator('#readerProfileSection').wait_for(state='visible')
 assert await p.locator('#manageLibraryBtn').count()==0
 assert await p.locator('#avatarForm').count()==0
 await p.locator('#avatarChangeBtn').click()
 assert await p.locator('#avatarChooserDialog').is_visible()
 await p.locator('#avatarChooseFileBtn').click()
 assert await p.locator('#avatarChooserDialog').is_hidden()
 await p.locator('#avatarInput').set_input_files({'name':'foto.jpg','mimeType':'image/jpeg','buffer':b'fake jpg image'})
 await p.wait_for_function('(window.__avatarUploads||0)>=1')
 assert await p.locator('.avatar-click-target').count()==1
 await p.locator('#avatarChangeBtn').click()
 await p.locator('#avatarTakePhotoBtn').click()
 # About:blank does not have access to a physical camera; the UI falls back gracefully.
 assert await p.locator('#avatarCameraDialog').is_hidden()
 assert await p.locator('#accountDetails .account-owned-disclosure').count()==0
 await p.locator('#libraryResetBtn').click()
 assert await p.locator('#libraryDangerDialog').is_visible()
 assert 'RESETEAR' in await p.locator('#libraryDangerMessage').inner_text()
 await p.locator('#libraryDangerCancel').click()
 assert await p.locator('#libraryDangerDialog').is_hidden()
 measure=await p.evaluate('({document:document.documentElement.scrollWidth,viewport:document.documentElement.clientWidth})')
 assert measure['document']<=measure['viewport']+1,(width,measure)
 assert not errors,errors
 print('PASS 0.2.61',width)
 if width==390:
  await p.locator('#navBooks').click()
  await p.locator('#readingOverview').screenshot(path='/tmp/BibliotecAPP_v0_2_61_rincon_390.png')
  await p.locator('#navCommunities').click()
  await p.locator('#globalCatalog').screenshot(path='/tmp/BibliotecAPP_v0_2_61_comunidad_390.png')
 await p.close()

async def main():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for w in [320,390,1180]:await run(b,w)
  finally:await b.close()
if __name__=='__main__':asyncio.run(main())
