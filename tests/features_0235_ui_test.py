"""v0.2.35: navegador real, API simulada. Sin MySQL, SMTP o producción."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)

MOCK=r'''()=>{
 window.BIBLIOTECA_CSRF='abc';window.__store={};window.__calls=[];
 Object.defineProperty(window,'localStorage',{configurable:true,value:{getItem:k=>window.__store[k]||null,setItem:(k,v)=>window.__store[k]=String(v)}});
 window.__genres=[{id:1,nombre:'Novela',color:'#387F5A'},{id:2,nombre:'Ensayo',color:'#5273AE'},{id:3,nombre:'Poesía',color:'#9A5AA8'}];
 const c=(id,ed,reading,loan=null)=>({id,edicion_id:ed,propietario_usuario_id:1,propietario_nombre:'Test',registrado_por_nombre:'Test',notas:'Notas privadas',ubicacion:'Salón',estado_lectura:reading,creado_en:'2026-11-03',prestamo_id:loan,prestado_a:loan?'Ana':null,compartido_en_comunidad:0});
 window.__books=[
  {edicion_id:11,titulo:'Libro de prueba',autores:'Autora',isbn13:'9788433948090',editorial:'Editorial',anio_publicacion:'2026',paginas:120,portada_url:'',valoracion_personal:4.5,num_ejemplares:1,generos:[window.__genres[0]],ejemplares:[c(21,11,'pendiente')],valoraciones:{}},
  {edicion_id:12,titulo:'Otro libro',autores:'Autor',isbn13:'',editorial:'Editorial',anio_publicacion:'2024',paginas:90,portada_url:'',valoracion_personal:null,num_ejemplares:2,generos:[window.__genres[1]],ejemplares:[c(22,12,'leyendo'),c(23,12,'leido',55)],valoraciones:{}}
 ];
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid');const a=u.searchParams.get('action');const body=opts.body?JSON.parse(opts.body):null;
  window.__calls.push({a,url:u.href,body});let v={ok:true};
  if(a==='me')v={ok:true,user:{id:1,nombre:'Test',email:'test@example.org'}};
  if(a==='libraries')v={ok:true,libraries:[{id:1,nombre:'Casa',rol:'propietario',propietario_id:1},{id:2,nombre:'Amigos',rol:'propietario',propietario_id:1}]};
  if(a==='members')v={ok:true,members:[{id:1,nombre:'Test',rol:'propietario'}]};
  if(a==='genres')v={ok:true,genres:window.__genres};
  if(a==='list'){
   const ids=(u.searchParams.get('generos')||'').split(',').filter(Boolean).map(Number),read=u.searchParams.get('lectura')||'',q=(u.searchParams.get('q')||'').toLowerCase();
   const items=window.__books.filter(b=>!ids.length||b.generos.some(g=>ids.includes(g.id))).filter(b=>!read||b.ejemplares.some(c=>c.estado_lectura===read)).filter(b=>!q||[b.titulo,b.autores,b.isbn13].join(' ').toLowerCase().includes(q));
   v={ok:true,items,total:items.length,page:1,pages:1};
  }
  if(a==='copy_reading_set'){const book=window.__books.find(b=>b.ejemplares.some(c=>c.id===body.id));if(book)book.ejemplares.find(c=>c.id===body.id).estado_lectura=body.estado_lectura;}
  if(a==='ratings')v={ok:true,valoraciones:{hardcover:{estado:'sin_datos'},openlibrary:{estado:'sin_datos'}}};
  return {ok:true,status:200,json:async()=>v};
 };
}'''

async def test(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':900})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for()
 assert await p.locator('#catalogAdvancedFilters').is_hidden()
 assert await p.locator('#toggleCatalogFilters').get_attribute('aria-expanded')=='false'
 assert await p.locator('.book-card').count()==2
 assert not await p.locator('.book-more').first.evaluate('(el)=>el.open')
 assert await p.locator('.card-overview .availability-pill').count()==2
 assert await p.locator('.card-reading-quick select').count()==1
 assert await p.locator('.book-more-content').first.is_hidden()
 await p.locator('.book-more').first.locator('summary').click()
 assert await p.locator('.book-more').first.evaluate('(el)=>el.open')
 assert 'Notas privadas' in await p.locator('.book-more-content').first.inner_text()
 # La apertura manual persiste al actualizar el catálogo.
 await p.locator('#search').fill('Libro')
 await p.wait_for_timeout(420)
 assert await p.locator('.book-more').first.evaluate('(el)=>el.open')
 await p.locator('#toggleCatalogFilters').click()
 assert await p.locator('#catalogAdvancedFilters').is_visible()
 await p.locator('[data-genre-filter="1"]').click()
 await p.wait_for_timeout(150)
 assert await p.locator('.book-card').count()==1
 assert await p.locator('#activeFiltersCount').inner_text()=='1'
 assert await p.locator('#activeFiltersRow').is_visible()
 await p.locator('#toggleCatalogFilters').click()
 assert await p.locator('#activeFiltersRow').is_visible()
 await p.locator('[data-clear-filter="genre"]').click()
 await p.wait_for_timeout(120)
 assert await p.locator('#activeFiltersRow').is_hidden()
 assert await p.locator('#search').input_value()=='Libro'
 # Vista detallada; los filtros/vistas no persisten tras cambiar de biblioteca.
 await p.locator('#viewDetailed').click()
 assert await p.locator('#viewDetailed').get_attribute('aria-pressed')=='true'
 assert await p.locator('.book-more').first.evaluate('(el)=>el.open')
 key='bibliotecapp_collection_v025_1_1'
 assert (await p.evaluate('(k)=>window.__store[k]||null',key)) is None
 await p.locator('#librarySelect').select_option('2')
 assert await p.locator('#viewCompact').get_attribute('aria-pressed')=='true'
 await p.locator('#librarySelect').select_option('1')
 assert await p.locator('#viewCompact').get_attribute('aria-pressed')=='true'
 # Volver a compacta; editar estado lectura de un ejemplar sin abrir los detalles.
 await p.locator('#viewCompact').click()
 await p.locator('.card-reading-quick select').first.select_option('leido')
 await p.wait_for_function('window.__calls.some(c=>c.a==="copy_reading_set" && c.body?.estado_lectura==="leido")')
 assert await p.locator('.card-reading-quick select').first.input_value()=='leido'
 # Vista con dos ejemplares: la edición del estado queda en los detalles.
 await p.locator('#search').fill('')
 await p.wait_for_timeout(420)
 second=p.locator('.book-card[data-edition="12"]')
 await second.locator('summary').click()
 assert await second.locator('select[data-reading-copy]').count()==2
 await second.locator('select[data-reading-copy]').first.select_option('leido')
 await p.wait_for_function('window.__calls.some(c=>c.a==="copy_reading_set" && c.body?.id===22)')
 assert await second.locator('[data-action="edit-meta"]').count()==1
 assert await second.locator('[data-action="loan-book"]').count()==1
 assert await second.locator('[data-action="add-copy"]').count()==1
 size=await p.evaluate('({visible:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert size['scroll']<=size['visible']+2,(width,size)
 assert not errors,errors
 print('PASS v0.2.35',width,'px: filtros/vistas/tarjetas/lectura/responsive')
 await p.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):await test(browser,width)
  finally:await browser.close()

if __name__=='__main__':asyncio.run(main())
