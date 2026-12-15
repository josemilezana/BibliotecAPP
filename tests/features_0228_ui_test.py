"""v0.2.28 · Compartmentalised shared-card indication + own contributions exclusion."""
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
 window.ownCopy={id:73,notas:'',ubicacion:'Casa',estado_lectura:'pendiente',creado_en:'2026-10-20',propietario_usuario_id:2,propietario_nombre:'Pedro',registrado_por_nombre:'Pedro',prestamo_id:null};
 window.otherCopy={id:71,notas:'',ubicacion:'Casa vecina',estado_lectura:'pendiente',creado_en:'2026-10-19',propietario_usuario_id:1,propietario_nombre:'Julia',registrado_por_nombre:'Julia',prestamo_id:null};
 window.book={edicion_id:20,titulo:'Un mundo feliz',autores:'Aldous Huxley',isbn13:'9781234567897',anio_publicacion:'1932',editorial:'Prueba',paginas:280,portada_url:'',valoracion_personal:null,num_ejemplares:2,generos:[{nombre:'Novela',color:'#387F5A'}],ejemplares:[window.ownCopy,window.otherCopy],valoraciones:{}};
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action'),body=opts.body?JSON.parse(opts.body):{};
  window.requests.push({a,body,url:u.href});let v={ok:true};
  if(a==='me')v={ok:true,user:{id:2,nombre:'Pedro',email:'pedro@example.com'}};
  if(a==='libraries')v={ok:true,libraries:[{id:22,nombre:'Mi casa',rol:'propietario',propietario_id:2}]};
  if(a==='members')v={ok:true,members:[{id:2,nombre:'Pedro',rol:'propietario'}]};
  if(a==='genres')v={ok:true,genres:[]};
  if(a==='list'){
    window.ownCopy.compartido_en_comunidad=window.shared.length?1:0;
    window.otherCopy.compartido_en_comunidad=0;
    v={ok:true,items:[window.book],total:1,page:1,pages:1};
  }
  if(a==='community_list')v={ok:true,communities:[{id:30,nombre:'Vecindario',administrador_id:1,descripcion:'',biblioteca_id:22,usuario_id:2,biblioteca_nombre:'Mi casa',miembros:2,copias:3}],owned_libraries:[{id:22,nombre:'Mi casa'}]};
  if(a==='community_members')v={ok:true,members:[{usuario_id:1,nombre:'Julia',biblioteca_nombre:'Casa Julia',es_admin:1},{usuario_id:2,nombre:'Pedro',biblioteca_nombre:'Mi casa',es_admin:0}]};
  if(a==='community_genres')v={ok:true,genres:[{nombre:'Novela',color:'#387F5A'}]};
  if(a==='community_catalog'){
   let mine=u.searchParams.get('ocultar_propios')!=='1';
   let other={ejemplar_id:71,propietario_id:1,aportado_por:'Julia',biblioteca:'Casa Julia',disponible:true};
   let own={ejemplar_id:73,propietario_id:2,aportado_por:'Pedro',biblioteca:'Mi casa',disponible:true};
   const mixed={edicion_id:20,titulo:'Un mundo feliz',autores:'Aldous Huxley',isbn13:'9781234567897',portada:'',generos:[{nombre:'Novela',color:'#387F5A'}],copias:mine?[own,other]:[other]};
   const exclusive={edicion_id:21,titulo:'Libro solo mío',autores:'Pedro',isbn13:'9787777777777',portada:'',generos:[],copias:[own]};
   v={ok:true,items:mine?[mixed,exclusive]:[mixed],total:mine?2:1,page:1,pages:1};
  }
  if(a==='community_copy_shares')v={ok:true,communities:[{comunidad_id:30,nombre:'Vecindario',compartido:window.shared.length?1:0}]};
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
 assert await p.locator('[data-copy="71"][data-action="share-copy"]').count()==0, 'Cannot federate another owner copy'
 # Share dialog reflects old value and instant save changes card.
 await p.locator('[data-copy="73"][data-action="share-copy"]').click()
 assert await p.locator('#shareCopyOptions input[name=comunidad]').is_checked()
 await p.locator('#shareCopyOptions input[name=comunidad]').uncheck()
 await p.locator('#shareCopyForm [type=submit]').click()
 await p.locator('.book-card:not(.book-card-shared)').wait_for()
 assert 'Compartir en comunidad' in await p.locator('[data-copy="73"][data-action="share-copy"]').inner_text()
 assert await p.locator('.copy-row-shared').count()==0
 await p.locator('[data-copy="73"][data-action="share-copy"]').click()
 await p.locator('#shareCopyOptions input[name=comunidad]').check()
 await p.locator('#shareCopyForm [type=submit]').click()
 await p.locator('.book-card-shared').wait_for()
 # Community catalog filter hides own contributions but retains other contributions in same edition.
 await p.locator('#communitiesBtn').click()
 await p.locator('[data-open-community="30"]').click()
 assert await p.locator('.community-book').count()==2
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
