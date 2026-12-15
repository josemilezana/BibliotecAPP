"""Browser functional test of v0.2.25 with mocked API; does not alter real MySQL or production."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)

async def test(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':860})
 errs=[];p.on('pageerror',lambda e:errs.append(str(e)))
 await p.set_content(html);await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate('''()=>{
  window.BIBLIOTECA_CSRF='abc';window.__store={};
  Object.defineProperty(window,'localStorage',{configurable:true,value:{getItem:k=>window.__store[k]||null,setItem:(k,v)=>window.__store[k]=String(v)}});
  window.__requests=[];window.__data=[];
  window.__genres=[{id:1,nombre:'Novela',color:'#387F5A'},{id:2,nombre:'Ensayo',color:'#5273AE'}];
  window.__books=Array.from({length:30},(_,i)=>({
    edicion_id:i+10,titulo:'Libro '+String(i+1).padStart(2,'0'),autores:'Autor '+String(30-i).padStart(2,'0'),
    isbn13:'',anio_publicacion:'2026',editorial:'Editorial',descripcion:'',paginas:100,portada_url:'',
    valoracion_personal:(i%3===0?4.5:null),num_ejemplares:1,generos:[window.__genres[i%2]],
    ejemplares:[{id:i+100,edicion_id:i+10,notas:'Nota original',ubicacion:'Salón',estado_lectura:'pendiente',creado_en:`2026-10-${String(i%28+1).padStart(2,'0')}`,propietario_usuario_id:1,propietario_nombre:'Test',registrado_por_nombre:'Test',prestamo_id:null}],valoraciones:{}
  }));
  window.confirm=()=>true;
  window.fetch=async (url,opts={})=>{
   const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');let v={ok:true};
   const lib=Number(u.searchParams.get('biblioteca_id')||1);
   const body=opts.body?JSON.parse(opts.body):null;
   if(a==='me')v={ok:true,user:{id:1,nombre:'Test',email:'test@example.org'}};
   if(a==='libraries')v={ok:true,libraries:[{id:1,nombre:'Uno',rol:'propietario'},{id:2,nombre:'Dos',rol:'propietario'}]};
   if(a==='members')v={ok:true,members:[{id:1,nombre:'Test',rol:'propietario'}]};
   if(a==='genres')v={ok:true,genres:window.__genres};
   if(a==='list'){
    const ids=(u.searchParams.get('generos')||'').split(',').filter(Boolean).map(Number),read=u.searchParams.get('lectura')||'',
     q=(u.searchParams.get('q')||'').toLowerCase(),sort=u.searchParams.get('orden')||'recent',page=Number(u.searchParams.get('page')||1),focus=Number(u.searchParams.get('focus_id')||0);
    let out=window.__books.filter(b=>!ids.length||b.generos.some(g=>ids.includes(g.id))).filter(b=>!read||b.ejemplares.some(c=>c.estado_lectura===read)).filter(b=>!q||b.titulo.toLowerCase().includes(q));
    if(sort==='recent')out.sort((a,b)=>b.edicion_id-a.edicion_id);
    if(sort==='title')out.sort((a,b)=>a.titulo.localeCompare(b.titulo));
    if(sort==='author')out.sort((a,b)=>a.autores.localeCompare(b.autores));
    if(sort==='rating')out.sort((a,b)=>(b.valoracion_personal||-1)-(a.valoracion_personal||-1)||b.edicion_id-a.edicion_id);
    const focusIdx=out.findIndex(b=>b.edicion_id===focus);const found=focus?focusIdx>=0:null;
    let actualPage=focusIdx>=0?Math.floor(focusIdx/24)+1:Math.min(page,Math.max(1,Math.ceil(out.length/24)));
    window.__requests.push({a,lib,ids,sort,page:actualPage,q,read,focus});
    v={ok:true,items:out.slice((actualPage-1)*24,actualPage*24),total:out.length,page:actualPage,pages:Math.ceil(out.length/24)||1,focus_found:found};
   }
   if(a==='copy_reading_set'){
    window.__data.push({a,body,lib});
    const book=window.__books.find(b=>b.ejemplares.some(c=>c.id===body.id));
    if(book)book.ejemplares.find(c=>c.id===body.id).estado_lectura=body.estado_lectura;
    v={ok:true,id:body.id,estado_lectura:body.estado_lectura};
   }
   if(a==='record_save'){
    window.__data.push({a,body,lib});
    let book=window.__books.find(b=>b.edicion_id===body.edicion_id);
    if(book){book.titulo=body.titulo;book.autores=body.autores;}
   }
   if(a==='personal_rating_set'){window.__data.push({a,body});v={ok:true,valoracion_personal:body.valoracion_personal};}
   return{ok:true,status:200,json:async()=>v};
  };
 }''')
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for()
 assert await p.locator('.book-card').count()==24
 assert 'Libro 30' in await p.locator('.book-card').first.inner_text()
 assert await p.locator('#catalogSort').input_value()=='recent'
 # sorting across all 30 books; sorting must pass to server
 await p.locator('#catalogSort').select_option('title');await p.wait_for_timeout(180)
 assert 'Libro 01' in await p.locator('.book-card').first.inner_text()
 assert await p.evaluate('window.__requests.at(-1).sort')=='title'
 await p.locator('#catalogSort').select_option('author');await p.wait_for_timeout(180)
 assert 'Autor 01' in await p.locator('.book-card').first.inner_text()
 await p.locator('#catalogSort').select_option('rating');await p.wait_for_timeout(180)
 assert await p.evaluate('window.__requests.at(-1).sort')=='rating'
 # filter preferences scoped per user + library
 await p.locator('#catalogSort').select_option('title')
 await p.locator('[data-genre-filter="1"]').click()
 await p.locator('#search').fill('Libro');await p.wait_for_timeout(380)
 key='bibliotecapp_collection_v025_1_1'
 value=await p.evaluate('(key)=>JSON.parse(window.__store[key])',key)
 assert value['q']=='Libro' and value['genreIds']==[1] and value['sort']=='title',value
 await p.locator('#librarySelect').select_option('2');await p.wait_for_timeout(140)
 assert await p.locator('#search').input_value()==''
 assert await p.locator('#catalogSort').input_value()=='recent'
 await p.locator('#librarySelect').select_option('1');await p.wait_for_timeout(180)
 assert await p.locator('#search').input_value()=='Libro'
 assert await p.locator('#catalogSort').input_value()=='title'
 assert 'active' in (await p.locator('[data-genre-filter="1"]').get_attribute('class'))
 # reset and quick reading changes only reading
 await p.locator('#resetFilters').click();await p.wait_for_timeout(100)
 card=p.locator('.book-card').first
 state_select=card.locator('select[data-reading-copy]')
 assert await state_select.count()==1
 await state_select.select_option('leido');await p.wait_for_timeout(100)
 assert await p.evaluate('window.__data.some(x=>x.a==="copy_reading_set" && x.body.estado_lectura==="leido" && !Object.keys(x.body).includes("notas"))')
 assert 'reading-leido' in (await state_select.get_attribute('class'))
 # dirty meta: cancel refused, then accepted
 await card.locator('[data-action="edit-meta"]').click()
 await p.locator('#metadataForm [name=titulo]').fill('Título cambiado')
 await p.evaluate('window.confirm=()=>false')
 await p.locator('#metadataDialog [data-close=metadataDialog]').first.click()
 assert await p.locator('#metadataDialog').evaluate('(el)=>el.open')
 await p.evaluate('window.confirm=()=>true')
 await p.locator('#metadataDialog [data-close=metadataDialog]').first.click()
 assert not await p.locator('#metadataDialog').evaluate('(el)=>el.open')
 # dirty book also protected
 await p.locator('#addBtn').click()
 await p.locator('#bookForm [name=titulo]').fill('Sin guardar')
 await p.evaluate('window.confirm=()=>false')
 await p.locator('#bookDialog [data-close=bookDialog]').first.click()
 assert await p.locator('#bookDialog').evaluate('(el)=>el.open')
 await p.evaluate('window.confirm=()=>true')
 await p.locator('#bookDialog [data-close=bookDialog]').first.click()
 # focus after saved book under reordered list
 await p.locator('#catalogSort').select_option('title')
 await p.locator('.book-card').first.locator('[data-action="edit-meta"]').click()
 id=await p.locator('#metadataDialog').evaluate('(el)=>Number(el.querySelector("#metadataCopySelect").value)')
 await p.locator('#metadataForm [name=titulo]').fill('Aaa libro recién editado')
 await p.locator('#metadataSave').click()
 await p.wait_for_function('window.__data.some(x=>x.a==="record_save")')
 req=await p.evaluate('window.__requests.at(-1)')
 assert req['focus']>0,req
 assert not await p.locator('#metadataDialog').evaluate('(el)=>el.open')
 assert not errs,errs
 print('OK',width,'sort/filter prefs, quick reading, dirty editors, focus',id)
 await p.close()
async def main():
 async with async_playwright() as x:
  browser=await x.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for w in [320,390,1180]:await test(browser,w)
  await browser.close()
asyncio.run(main())
