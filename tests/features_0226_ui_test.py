"""v0.2.26 browser mocked-API smoke and privilege UX: no database or live mail."""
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
 window.BIBLIOTECA_CSRF='abc';
 window.__communities=[];window.__copiesShared=[];window.__actions=[];
 window.__genres=[];
 window.__copy={id:71,notas:'No visible en la comunidad',ubicacion:'Dirección privada',estado_lectura:'pendiente',creado_en:'2026-10-19',propietario_usuario_id:1,propietario_nombre:'Propietario',registrado_por_nombre:'Propietario',prestamo_id:null};
 window.__book={edicion_id:20,titulo:'Historia de dos ciudades',autores:'Charles Dickens',isbn13:'9781234567897',anio_publicacion:'1859',editorial:'Prueba',descripcion:'',paginas:400,portada_url:'',valoracion_personal:null,num_ejemplares:1,generos:[],ejemplares:[window.__copy],valoraciones:{}};
 window.confirm=()=>true;
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action'),body=opts.body?JSON.parse(opts.body):{};
  window.__actions.push({a,body});let v={ok:true};
  if(a==='me')v={ok:true,user:{id:1,nombre:'Propietario',email:'test@example.org'}};
  if(a==='libraries')v={ok:true,libraries:[{id:11,nombre:'Casa',rol:'propietario',propietario_id:1}]};
  if(a==='members')v={ok:true,members:[{id:1,nombre:'Propietario',rol:'propietario'}]};
  if(a==='genres')v={ok:true,genres:[]};
  if(a==='list')v={ok:true,items:[window.__book],total:1,page:1,pages:1};
  if(a==='community_list')v={ok:true,communities:window.__communities,owned_libraries:[{id:11,nombre:'Casa'}]};
  if(a==='community_create'){
   v={ok:true,id:30};window.__communities.push({id:30,nombre:body.nombre,descripcion:body.descripcion,administrador_id:1,biblioteca_id:11,usuario_id:1,biblioteca_nombre:'Casa',miembros:1,copias:0});
  }
  if(a==='community_members')v={ok:true,members:[{usuario_id:1,biblioteca_id:11,nombre:'Propietario',biblioteca_nombre:'Casa',es_admin:1}]};
  if(a==='community_catalog')v={ok:true,total:window.__copiesShared.length?1:0,page:1,pages:1,items:window.__copiesShared.length?[{edicion_id:20,titulo:'Historia de dos ciudades',autores:'Charles Dickens',isbn13:'9781234567897',portada:'',copias:[{aportado_por:'Propietario',biblioteca:'Casa',disponible:true}]}]:[]};
  if(a==='community_copy_shares')v={ok:true,communities:window.__communities.map(c=>({comunidad_id:c.id,nombre:c.nombre,compartido:window.__copiesShared.includes(c.id)?1:0}))};
  if(a==='community_copy_share_set'){window.__copiesShared=body.comunidades;window.__communities.forEach(c=>c.copias=window.__copiesShared.length);v={ok:true,compartidas:body.comunidades};}
  if(a==='community_invite_create')v={ok:true,token:'a'.repeat(64),expires_in_days:7};
  if(a==='community_leave'){window.__communities=[];window.__copiesShared=[];}
  return{ok:true,status:200,json:async()=>v};
 };
 }''')
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for()
 assert await p.locator('[data-action="share-copy"]').count()==1
 # First create the federation, with no contributions and no automatic copying.
 await p.locator('#communitiesBtn').click()
 await p.locator('#createCommunityForm [name=nombre]').fill('Biblioteca comunitaria')
 await p.locator('#createCommunityForm [name=descripcion]').fill('Vecindario')
 await p.locator('#createCommunityForm [type=submit]').click()
 await p.locator('#communityDetailName').wait_for(state='visible')
 assert await p.locator('#communityCatalog .community-book').count()==0
 assert 'Casa' in await p.locator('#communityMembers').inner_text()
 # Invite to federation (not a BibliotecAPP registration invite).
 await p.locator('#communityInviteBtn').click()
 assert 'community_invite=' in await p.locator('#communityInviteLink').input_value()
 assert (await p.locator('#communityInviteLink').input_value()).count('a'*64)==1
 # Share exactly one copy from the personal library card.
 await p.locator('#communitiesDialog [data-close="communitiesDialog"]').click()
 await p.locator('[data-action="share-copy"]').click()
 await p.locator('#shareCopyOptions input[name=comunidad]').check()
 await p.locator('#shareCopyForm [type=submit]').click()
 assert await p.evaluate('window.__copiesShared')==[30]
 # Aggregated catalog has one book and hides private copy notes and address.
 await p.locator('#communitiesBtn').click()
 await p.locator('[data-open-community="30"]').click()
 book=await p.locator('#communityCatalog').inner_text()
 assert 'Historia de dos ciudades' in book and 'Propietario' in book
 assert 'Dirección privada' not in book and 'No visible en la comunidad' not in book
 # Unshare from the copy card; original copy remains.
 await p.locator('#communitiesDialog [data-close="communitiesDialog"]').click()
 await p.locator('[data-action="share-copy"]').click()
 await p.locator('#shareCopyOptions input[name=comunidad]').uncheck()
 await p.locator('#shareCopyForm [type=submit]').click()
 assert await p.evaluate('window.__copiesShared')==[]
 assert await p.locator('.book-card').count()==1
 assert not errors, errors
 print('OK',width,'community create, invite, opt-in/out, aggregated privacy')
 await p.close()

async def test_invited_member(browser):
 p=await browser.new_page(viewport={'width':390,'height':800})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html);await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate('''()=>{
 window.BIBLIOTECA_CSRF='abc';window.__joined=false;window.__joinReq=null;window.confirm=()=>true;
 window.fetch=async (url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');
  const body=opts.body?JSON.parse(opts.body):{};let v={ok:true};
  if(a==='me')v={ok:true,user:{id:2,nombre:'Nueva vecina',email:'vecina@example.org'}};
  if(a==='libraries')v={ok:true,libraries:[{id:22,nombre:'Casa vecina',rol:'propietario',propietario_id:2}]};
  if(a==='members')v={ok:true,members:[{id:2,nombre:'Nueva vecina',rol:'propietario'}]};
  if(a==='genres')v={ok:true,genres:[]};
  if(a==='list')v={ok:true,items:[],total:0,page:1,pages:1};
  if(a==='community_list')v={ok:true,communities:window.__joined?[{id:30,nombre:'Vecinos',descripcion:'',administrador_id:1,biblioteca_id:22,usuario_id:2,biblioteca_nombre:'Casa vecina',miembros:2,copias:0}]:[],owned_libraries:[{id:22,nombre:'Casa vecina'}]};
  if(a==='community_invite_info')v={ok:true,invitation:{nombre:'Vecinos',descripcion:'Lecturas compartidas'}};
  if(a==='community_join'){window.__joinReq=body;window.__joined=true;v={ok:true,comunidad_id:30};}
  if(a==='community_members')v={ok:true,members:[{usuario_id:1,biblioteca_id:11,nombre:'Administrador',biblioteca_nombre:'Casa A',es_admin:1},{usuario_id:2,biblioteca_id:22,nombre:'Nueva vecina',biblioteca_nombre:'Casa vecina',es_admin:0}]};
  if(a==='community_catalog')v={ok:true,items:[],total:0,page:1,pages:1};
  return {ok:true,status:200,json:async()=>v};
 };
 }''')
 await p.evaluate('window.history.replaceState=()=>{}')
 code=(root/'assets/app.js').read_text().replace("const communityInviteToken=new URL(location.href).searchParams.get('community_invite');", "const communityInviteToken='b'.repeat(64);")
 await p.add_script_tag(content=code)
 await p.locator('#communityJoinSection').wait_for(state='visible',timeout=8000)
 assert 'Vecinos' in await p.locator('#communityJoinInfo').inner_text()
 assert await p.locator('#communityJoinLibrary').input_value()=='22'
 await p.locator('#communityJoinBtn').click()
 await p.locator('#communityDetailName').wait_for(state='visible')
 req=await p.evaluate('window.__joinReq')
 assert req['biblioteca_id']==22 and req['token']=='b'*64,req
 assert await p.locator('#communityAdminSection').is_hidden()
 assert await p.locator('#communityJoinSuccess').is_visible()
 assert 'Vecinos' in await p.locator('#communityJoinSuccess').inner_text()
 assert await p.locator('#communityCatalog .community-book').count()==0
 assert not errors,errors
 print('OK invited member: linked own library, not auto-sharing, no admin privileges')
 await p.close()

async def main():
 async with async_playwright() as play:
  browser=await play.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for w in [320,390,1180]:await test(browser,w)
  await test_invited_member(browser)
  await browser.close()

if __name__=='__main__':asyncio.run(main())
