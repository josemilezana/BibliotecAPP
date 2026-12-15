"""v0.2.39: diseño comunitario y solicitudes por ejemplar, API simulada; no MySQL."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK,html,root

EXTRAS=r'''()=>{
 const orig=window.fetch;
 window.__communityBooks=[
  {edicion_id:901,titulo:'El jardín secreto',autores:'F. Hodgson Burnett',isbn13:'9781111111111',portada:'',editorial:'Editorial S',anio_publicacion:'2025',paginas:300,descripcion:'Descripción pública.',generos:[{nombre:'Novela',color:'#387F5A'}],valoraciones:[{fuente:'hardcover',puntuacion:4.5,votos:120}],copias:[
   {ejemplar_id:301,propietario_id:2,aportado_por:'Lucía',biblioteca:'La Biblioteca Azul',disponible:true,lector:{nivel:2,nombre:'Lectura frecuente',compartidos:30},tiene_avatar:false,notas_publicas:'Excelente novela',valoracion_propietario:4.5,publica_opinion:1},
   {ejemplar_id:302,propietario_id:3,aportado_por:'Marcos',biblioteca:'Estantería de Marcos',disponible:false,lector:{nivel:0,nombre:'Lector curioso',compartidos:1},tiene_avatar:false,notas_publicas:null,valoracion_propietario:null,publica_opinion:0},
   {ejemplar_id:303,propietario_id:1,aportado_por:'Test',biblioteca:'Casa',disponible:true,lector:{nivel:0,nombre:'Lector curioso',compartidos:1},tiene_avatar:false,notas_publicas:null,valoracion_propietario:null,publica_opinion:0}
  ]},
  {edicion_id:902,titulo:'Ensayo sobre la lectura',autores:'Autor Anónimo',isbn13:'9782222222222',portada:'',editorial:'Casa del Libro',anio_publicacion:'2023',paginas:180,descripcion:'',generos:[{nombre:'Ensayo',color:'#5273AE'}],valoraciones:[],copias:[
   {ejemplar_id:304,propietario_id:3,aportado_por:'Marcos',biblioteca:'Estantería de Marcos',disponible:true,lector:{nivel:0,nombre:'Lector curioso',compartidos:1},tiene_avatar:false,notas_publicas:null,valoracion_propietario:null,publica_opinion:0}
  ]}
 ];
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid');const a=u.searchParams.get('action');
  let v=null;
  if(a==='community_list')v={ok:true,communities:[{id:7,nombre:'Lectores amigos',descripcion:'Comunidad de prueba',biblioteca_nombre:'Casa',miembros:3,copias:4,administrador_id:1}],owned_libraries:[{id:1,nombre:'Casa'}]};
  if(a==='community_members')v={ok:true,members:[{usuario_id:1,nombre:'Test',biblioteca_nombre:'Casa',es_admin:1},{usuario_id:2,nombre:'Lucía',biblioteca_nombre:'La Biblioteca Azul',es_admin:0},{usuario_id:3,nombre:'Marcos',biblioteca_nombre:'Estantería de Marcos',es_admin:0}]};
  if(a==='community_genres')v={ok:true,genres:[{nombre:'Novela',color:'#387F5A'},{nombre:'Ensayo',color:'#5273AE'}]};
  if(a==='community_catalog'){
   const q=(u.searchParams.get('q')||'').toLowerCase(),genres=JSON.parse(u.searchParams.get('generos_json')||'[]'),availability=u.searchParams.get('disponibilidad')||'',hideOwn=u.searchParams.get('ocultar_propios')==='1';
   const items=window.__communityBooks.filter(b=>!q||[b.titulo,b.autores,b.isbn13].join(' ').toLowerCase().includes(q)).filter(b=>!genres.length||b.generos.some(g=>genres.includes(g.nombre))).map(b=>({...b,copias:b.copias.filter(c=>(!hideOwn||c.propietario_id!==1)&&(!availability||(availability==='disponible'?c.disponible:!c.disponible)))})).filter(b=>b.copias.length);
   v={ok:true,items,total:items.length,page:1,pages:1};
  }
  if(a==='mailbox_unread')v={ok:true,unread:2};
  if(v!==null){window.__calls.push({a,url:u.href});return {ok:true,status:200,json:async()=>v};}
  return orig(url,opts);
 };
}'''

async def test(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 await p.evaluate(EXTRAS)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('#navCommunities').wait_for()
 await p.locator('#navCommunities').click()
 await p.locator('[data-open-community="7"]').click()
 await p.locator('.community-book').first.wait_for()
 # v0.2.40 oculta los propios al entrar; desactivamos el filtro para probar
 # la compatibilidad de las acciones y datos de todos los propietarios.
 await p.locator('#toggleCommunityFilters').click()
 await p.locator('#communityHideOwn').click()
 await p.locator('#toggleCommunityFilters').click()
 assert await p.locator('.community-book.book-card').count()==2
 assert await p.locator('.community-contribution').count()==4
 assert await p.locator('[data-community-copy="301"] .community-request-btn').count()==1
 assert await p.locator('[data-community-copy="302"] .community-request-btn').count()==1
 assert await p.locator('[data-community-copy="303"] .community-request-btn').count()==0
 assert await p.locator('[data-community-copy="301"] .availability-pill').inner_text()=='Disponible'
 assert await p.locator('[data-community-copy="302"] .availability-pill').inner_text()=='Prestado'
 assert 'Lucía' in await p.locator('[data-community-copy="301"]').inner_text()
 assert await p.locator('.community-more').first.is_visible()
 assert not await p.locator('.community-more').first.evaluate('(el)=>el.open')
 assert 'Excelente novela' not in await p.locator('.community-book').first.inner_text()
 # La acción de solicitud conserva el ID del ejemplar y el dueño.
 await p.locator('[data-request-copy="301"]').click()
 assert await p.locator('#messageComposeDialog[open]').count()==1
 assert 'Lucía' in await p.locator('#messageComposeInfo').inner_text()
 assert 'El jardín secreto' in await p.locator('#messageComposeInfo').inner_text()
 await p.locator('#messageComposeDialog [data-close="messageComposeDialog"]').first.click()
 # Apertura del detalle y ocultación de información secundaria.
 await p.locator('.community-more').first.locator('summary').first.click()
 assert await p.locator('.community-more').first.evaluate('(el)=>el.open')
 assert 'Excelente novela' in await p.locator('.community-book').first.inner_text()
 assert 'Descripción pública' not in await p.locator('.community-book').first.inner_text()  # sinopsis independiente plegada
 # Vista detallada muestra los bloques extendidos y recuerda preferencia por comunidad.
 await p.locator('#communityViewDetailed').click()
 assert await p.locator('#communityViewDetailed').get_attribute('aria-pressed')=='true'
 assert all(await p.locator('.community-more').evaluate_all('(nodes)=>nodes.map(el=>el.open)'))
 assert (await p.evaluate("JSON.parse(window.__store['bibliotecapp_community_v027_1_7']).viewMode"))=='detailed'
 await p.locator('#communityViewCompact').click()
 assert not any(await p.locator('.community-more').evaluate_all('(nodes)=>nodes.map(el=>el.open)'))
 # Filtros plegables y chips eliminables.
 await p.locator('#toggleCommunityFilters').click()
 assert await p.locator('#communityAdvancedFilters').is_visible()
 await p.locator('[data-community-availability="disponible"]').click()
 assert await p.locator('.community-contribution').count()==3
 assert await p.locator('#communityActiveFiltersCount').inner_text()=='1'
 await p.locator('#toggleCommunityFilters').click()
 assert await p.locator('#communityActiveFiltersRow').is_visible()
 await p.locator('[data-clear-community="availability"]').click()
 assert await p.locator('.community-contribution').count()==4
 assert await p.locator('#communityActiveFiltersRow').is_hidden()
 # La vista compacta vuelve a abrirse tras refrescar.
 await p.locator('.community-more').first.locator('summary').first.click()
 await p.locator('#communitySearch').fill('Jardín')
 await p.wait_for_timeout(450)
 assert await p.locator('.community-book').count()==1
 assert await p.locator('.community-more').first.evaluate('(el)=>el.open')
 dims=await p.evaluate('({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['width']+2,(width,dims)
 assert not errors,errors
 print('PASS v0.2.39',width,'px: comunidad, propietarios, disponibilidad, solicitar, vistas, filtros, responsive')
 await p.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):await test(browser,width)
  finally:await browser.close()

if __name__=='__main__':asyncio.run(main())
