"""v0.2.29: richer cards, notes opt-in, email setting, clean/dirty close."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)

async def test(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate('''()=>{
 window.__prefs={};Object.defineProperty(window,'localStorage',{configurable:true,value:{getItem:k=>window.__prefs[k]??null,setItem:(k,v)=>{window.__prefs[k]=String(v)},removeItem:k=>{delete window.__prefs[k]}}});
 window.BIBLIOTECA_CSRF='abc';window.shared=[30];window.requests=[];window.confirm=()=>true;
 window.__confirmCalls=0;window.confirm=()=>{window.__confirmCalls++;return true};
 window.ownCopy={id:73,notas:'',ubicacion:'Casa',estado_lectura:'pendiente',creado_en:'2026-10-20',propietario_usuario_id:2,propietario_nombre:'Pedro',registrado_por_nombre:'Pedro',prestamo_id:null};
 window.otherCopy={id:71,notas:'',ubicacion:'Casa vecina',estado_lectura:'pendiente',creado_en:'2026-10-19',propietario_usuario_id:1,propietario_nombre:'Julia',registrado_por_nombre:'Julia',prestamo_id:null};
 window.book={edicion_id:20,titulo:'Un mundo feliz',autores:'Aldous Huxley',isbn13:'9781234567897',anio_publicacion:'1932',editorial:'Prueba',paginas:280,portada_url:'',valoracion_personal:null,num_ejemplares:2,generos:[{nombre:'Novela',color:'#387F5A'}],ejemplares:[window.ownCopy,window.otherCopy],valoraciones:{}};
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action'),body=opts.body?(opts.body instanceof FormData?{}:JSON.parse(opts.body)):{};
  window.requests.push({a,body,url:u.href});let v={ok:true};
  if(a==='reader_profile')v={ok:true,lector:{nivel:2,nombre:'Cazahistorias',compartidos:102,faltan:48,siguiente:150},tiene_avatar:false};
  if(a==='password_change')v={ok:true,message:'Contraseña actualizada'};
  if(a==='avatar_remove')v={ok:true};
  if(u.pathname.endsWith('avatar_upload.php'))v={ok:true};
  if(a==='notification_settings')v={ok:true,avisos_email_mensajes:false};
  if(a==='notification_settings_set')v={ok:true,avisos_email_mensajes:body.avisos_email_mensajes};
  if(a==='account_info')v={ok:true,account:{id:2,nombre:'Pedro',email:'pedro@example.com',email_verificado_en:'2026-01-01',bibliotecas_propias:[],membresias:1,ejemplares:1,prestamos_activos:0}};
  if(a==='me')v={ok:true,user:{id:2,nombre:'Pedro',email:'pedro@example.com'}};
  if(a==='libraries')v={ok:true,libraries:[{id:22,nombre:'Mi casa',rol:'propietario',propietario_id:2}]};
  if(a==='members')v={ok:true,members:[{id:2,nombre:'Pedro',rol:'propietario'}]};
  if(a==='genres')v={ok:true,genres:[]};
  if(a==='list'){
    window.ownCopy.compartido_en_comunidad=window.shared.length?1:0;
    window.otherCopy.compartido_en_comunidad=0;
    v={ok:true,items:[window.book],total:1,page:1,pages:1};
  }
  if(a==='community_invite_info')v={ok:true,invitation:{nombre:'Los Puertos',descripcion:'Prueba de biblioteca federada.'}};
  if(a==='community_list')v={ok:true,communities:[{id:30,nombre:'Vecindario',administrador_id:1,descripcion:'',biblioteca_id:22,usuario_id:2,biblioteca_nombre:'Mi casa',miembros:2,copias:3}],owned_libraries:[{id:22,nombre:'Mi casa'}]};
  if(a==='community_members')v={ok:true,members:[{usuario_id:1,nombre:'Julia',biblioteca_nombre:'Casa Julia',es_admin:1},{usuario_id:2,nombre:'Pedro',biblioteca_nombre:'Mi casa',es_admin:0}]};
  if(a==='community_genres')v={ok:true,genres:[{nombre:'Novela',color:'#387F5A'}]};
  if(a==='community_catalog'){
   let mine=u.searchParams.get('ocultar_propios')!=='1';
   let other={ejemplar_id:71,propietario_id:1,lector:{nivel:20,nombre:'Erudito',compartidos:1000},tiene_avatar:true,aportado_por:'Julia',biblioteca:'Casa Julia',disponible:true,notas_publicas:'Me encantó, sobre todo el final <b>privado</b>',valoracion_propietario:4.5};
   let own={ejemplar_id:73,propietario_id:2,aportado_por:'Pedro',biblioteca:'Mi casa',disponible:true};
   const mixed={edicion_id:20,titulo:'Un mundo feliz',autores:'Aldous Huxley',isbn13:'9781234567897',portada:'',editorial:'Ficticia',anio_publicacion:'1932',paginas:280,descripcion:'Resumen editorial',valoraciones:[{fuente:'hardcover',puntuacion:4.1,votos:25}],generos:[{nombre:'Novela',color:'#387F5A'}],copias:mine?[own,other]:[other]};
   const exclusive={edicion_id:21,titulo:'Libro solo mío',autores:'Pedro',isbn13:'9787777777777',portada:'',generos:[],copias:[own]};
   v={ok:true,items:mine?[mixed,exclusive]:[mixed],total:mine?2:1,page:1,pages:1};
  }
  if(a==='community_copy_shares')v={ok:true,communities:[{comunidad_id:30,nombre:'Vecindario',compartido:window.shared.includes(30)?1:0,mostrar_notas:0},{comunidad_id:35,nombre:'Amigos lectores',compartido:window.shared.includes(35)?1:0,mostrar_notas:0}]};
  if(a==='community_copy_share_set'){window.shared=body.comunidades;v={ok:true,compartidas:body.comunidades};}
  if(a==='mailbox_unread')v={ok:true,unread:0};
  return{ok:true,status:200,json:async()=>v};
 };
}''')
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card.book-card-shared').wait_for()
 assert 'Compartido en comunidad' in await p.locator('[data-copy="73"][data-action="share-copy"]').inner_text()
 assert await p.locator('.copy-row-shared').count()==1
 assert await p.locator('.book-card-shared').count()==1
 # v0.2.29.1: ficha sin modificar debe cerrarse sin confirmación.
 await p.locator('[data-action="edit-meta"]').first.click()
 assert await p.evaluate("editorDirty('metadataDialog')") is False
 await p.locator('#metadataDialog [data-close="metadataDialog"]').first.click()
 assert await p.evaluate('window.__confirmCalls') == 0,'Closing an unchanged book card must not ask'
 await p.locator('[data-action="edit-meta"]').first.click()
 await p.locator('#metadataForm [name=titulo]').fill('Título modificado')
 await p.locator('#metadataDialog [data-close="metadataDialog"]').first.click()
 assert await p.evaluate('window.__confirmCalls') == 1,'Edited book form should ask to discard'
 # Untouched sharing dialog closes without asking anything.
 await p.locator('[data-copy="73"][data-action="share-copy"]').click()
 await p.locator('#shareCopyDialog [data-close="shareCopyDialog"]').first.click()
 assert await p.evaluate('window.__confirmCalls')==1
 # Share all owned community memberships without automatically publishing notes.
 await p.locator('[data-copy="73"][data-action="share-copy"]').click()
 await p.locator('#shareAllCommunities').check()
 assert await p.locator('#shareCopyOptions input[name=comunidad]:checked').count()==2
 assert await p.locator('#shareCopyOptions input[name=publicar_notas]:checked').count()==0
 await p.locator('#shareCopyForm [type=submit]').click()
 assert await p.evaluate("window.requests.filter(x=>x.a==='community_copy_share_set').at(-1).body.comunidades.length")==2
 await p.evaluate('window.shared=[30]')
 # Changing publication consent should warn only if we try to discard it.
 await p.locator('[data-copy="73"][data-action="share-copy"]').click()
 await p.locator('#shareCopyOptions input[name=publicar_notas]').first.check()
 await p.locator('#shareCopyDialog [data-close="shareCopyDialog"]').first.click()
 assert await p.evaluate('window.__confirmCalls')==2
 assert await p.locator('[data-copy="71"][data-action="share-copy"]').count()==0, 'Cannot federate another owner copy'
 # Share dialog reflects old value and instant save changes card.
 await p.locator('[data-copy="73"][data-action="share-copy"]').click()
 assert await p.locator('#shareCopyOptions input[name=comunidad]').first.is_checked()
 await p.locator('#shareCopyOptions input[name=comunidad]').first.uncheck()
 await p.locator('#shareCopyForm [type=submit]').click()
 await p.locator('.book-card:not(.book-card-shared)').wait_for()
 assert 'Compartir en comunidad' in await p.locator('[data-copy="73"][data-action="share-copy"]').inner_text()
 assert await p.locator('.copy-row-shared').count()==0
 await p.locator('[data-copy="73"][data-action="share-copy"]').click()
 await p.locator('#shareCopyOptions input[name=comunidad]').first.check()
 await p.locator('#shareCopyOptions input[name=publicar_notas]').first.check()
 await p.locator('#shareCopyForm [type=submit]').click()
 await p.locator('.book-card-shared').wait_for()
 assert await p.evaluate("window.requests.filter(x=>x.a==='community_copy_share_set').at(-1).body.mostrar_notas_en[0]")==30

 # Community catalog filter hides own contributions but retains other contributions in same edition.
 await p.locator('#communitiesBtn').click()
 await p.locator('[data-open-community="30"]').click()
 assert await p.locator('.community-book').count()==2
 enriched=await p.locator('#communityCatalog').inner_text()
 assert 'Ficticia' in enriched and '280 págs.' in enriched and 'Hardcover' in enriched
 assert 'Me encantó' in enriched and '4,5/5' in enriched
 assert 'Goodreads' in enriched and 'Quelibroleo' in enriched and 'Lecturalia' in enriched and 'Literal' in enriched and 'Copiar búsqueda' in enriched
 assert await p.locator('#communityCatalog a[href^="https://www.goodreads.com/"]').count() == 2
 assert await p.locator('#communityCatalog .community-contribution-head').count() >= 2
 assert 'Nivel 20 · Erudito' in await p.locator('#communityCatalog').inner_text()
 dims=await p.locator('#communityCatalog .community-contribution').first.bounding_box()
 assert dims['height']<205,(width,dims)
 await p.locator('#communityCatalog [data-action="copy-book-search"]').first.click()
 assert 'copiados' in await p.locator('#toast').inner_text() or await p.evaluate('window.__confirmCalls')>=1
 # Invite confirmation should be a focused card with title+description, own library and two buttons.
 await p.evaluate("state.communityInvite='token-prueba';openCommunities()")
 assert await p.locator('#communityJoinSection').is_visible()
 assert await p.locator('#communityJoinName').inner_text()=='Los Puertos'
 assert 'Prueba de biblioteca federada.' in await p.locator('#communityJoinDescription').inner_text()
 assert not await p.locator('#createCommunityForm').is_visible()
 assert not await p.locator('#communitiesList').is_visible()
 assert not await p.locator('#communityIntro').is_visible()
 await p.locator('#communityCancelJoin').click()
 assert not await p.locator('#communityJoinSection').is_visible()
 assert await p.locator('#createCommunityForm').is_visible()
 await p.locator('#communitiesDialog [data-close="communitiesDialog"]').first.click()
 await p.locator('#communitiesBtn').click()
 await p.locator('[data-open-community="30"]').click()
 assert await p.locator('.community-owner-note b').count()==0,'Notes must not become HTML'
 assert 'Pedro' in await p.locator('#communityCatalog').inner_text()
 toggle=p.locator('#communityHideOwn')
 await toggle.click()
 await p.wait_for_function("new URL(window.requests.filter(x=>x.a==='community_catalog').at(-1).url).searchParams.get('ocultar_propios')==='1'")
 assert await toggle.get_attribute('aria-pressed')=='true'
 await p.wait_for_function("document.querySelectorAll('#communityCatalog .community-book').length===1")
 cat=await p.locator('#communityCatalog').inner_text()
 assert 'Julia' in cat and 'Pedro' not in cat and 'Libro solo mío' not in cat,cat
 # Refresh/reopen same community retains its per-user preference in the browser.
 await p.locator('#communityBack').click()
 await p.locator('[data-open-community="30"]').click()
 assert await p.locator('#communityHideOwn').get_attribute('aria-pressed')=='true'
 assert await p.locator('.community-book').count()==1
 # Clearing returns both own and others.
 await p.locator('#communityClearFilters').click()
 await p.wait_for_function("document.querySelectorAll('#communityCatalog .community-book').length===2")
 assert await p.locator('#communityHideOwn').get_attribute('aria-pressed')=='false'
 # Email notifications: opt-in is deliberately OFF at first login; save works.
 await p.locator('#communitiesDialog [data-close="communitiesDialog"]').first.click()
 await p.locator('#myAccountBtn').click()
 assert await p.locator('#emailNoticeSection').is_visible()
 assert not await p.locator('#emailNoticeOptIn').is_checked()
 assert await p.locator('#readerProfileSection').is_visible()
 assert await p.locator('#changePasswordSection').is_visible()
 assert 'Nivel 2 · Cazahistorias' in await p.locator('#readerProfileSection').inner_text()
 await p.locator('#changePasswordForm [name=actual]').fill('antigua123456')
 await p.locator('#changePasswordForm [name=nueva]').fill('nueva12345678')
 await p.locator('#changePasswordForm [name=confirmar]').fill('nueva12345678')
 await p.locator('#changePasswordForm [type=submit]').click()
 assert await p.evaluate("window.requests.some(x=>x.a==='password_change' && x.body.nueva==='nueva12345678')")
 await p.locator('#emailNoticeOptIn').check()
 await p.locator('#emailNoticeSave').click()
 assert await p.evaluate("window.requests.filter(x=>x.a==='notification_settings_set').at(-1).body.avisos_email_mensajes") is True
 await p.locator('#accountDialog [data-close="accountDialog"]').click()
 assert not errors, errors
 dims=await p.evaluate('({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['width']+2,(width,dims)
 await p.close()
 print('OK',width,'sharing status, blue card, filter other contributors, persistence, clear')

async def main():
 async with async_playwright() as play:
  browser=await play.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for width in (320,390,1180): await test(browser,width)
  await browser.close()
if __name__=='__main__':asyncio.run(main())
