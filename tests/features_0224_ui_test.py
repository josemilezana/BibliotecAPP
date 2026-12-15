"""UI v0.2.23 con Chrome real y API simulada, sin tocar MySQL."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
base=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(base/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)

async def check(browser,width):
 page=await browser.new_page(viewport={'width':width,'height':860})
 errors=[]
 page.on('pageerror',lambda e: errors.append(e.stack or str(e)))
 await page.set_content(html)
 await page.add_style_tag(content=(base/'assets/style.css').read_text())
 await page.evaluate('''()=>{
 window.BIBLIOTECA_CSRF='abc';window.__sent=[];window.__queries=[];
 window.__genres=[{id:1,nombre:'Novela',color:'#387F5A'},{id:2,nombre:'Ensayo',color:'#5273AE'},{id:3,nombre:'Poesía',color:'#9A5AA8'},{id:4,nombre:'Cómic',color:'#C37B33'},{id:5,nombre:'Otro',color:'#697781'}];
 const mkCopy=(id,r)=>({id,edicion_id:id===33?13:12,notas:'',ubicacion:'Salón',estado_lectura:r,creado_en:'2026-10-18',propietario_usuario_id:1,propietario_nombre:'LectorDemo',registrado_por_nombre:'LectorDemo',prestamo_id:null});
 window.__books=[
 {edicion_id:12,isbn13:'9788433948090',titulo:'El mago',autores:'John Fowles',editorial:'Anagrama',anio_publicacion:'2025',paginas:680,descripcion:'',portada_url:'',num_ejemplares:1,valoracion_personal:null,generos:[window.__genres[0],window.__genres[2]],ejemplares:[mkCopy(21,'leido')],valoraciones:{}},
 {edicion_id:13,isbn13:'9788478884957',titulo:'La cámara secreta',autores:'Rowling',editorial:'Salamandra',anio_publicacion:'2000',paginas:286,descripcion:'',portada_url:'',num_ejemplares:2,valoracion_personal:3.5,generos:[window.__genres[0]],ejemplares:[mkCopy(33,'leyendo'),mkCopy(34,'pendiente')],valoraciones:{}},
 ];
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');let v={ok:true};
  if(a==='me')v={ok:true,user:{id:1,nombre:'LectorDemo'},es_admin_usuarios:true};
  if(a==='libraries')v={ok:true,libraries:[{id:1,nombre:'Mi biblioteca',rol:'propietario'}]};
  if(a==='members')v={ok:true,members:[{id:1,nombre:'LectorDemo',rol:'propietario'}]};
  if(a==='genres')v={ok:true,genres:window.__genres};
  if(a==='list'){
   const ids=(u.searchParams.get('generos')||'').split(',').filter(Boolean).map(Number),reading=u.searchParams.get('lectura')||'',none=u.searchParams.get('sin_clasificar')==='1',q=(u.searchParams.get('q')||'').toLowerCase();
   window.__queries.push({ids,reading,none,q});
   const out=window.__books.filter(b=>((!ids.length&&!none)||b.generos.some(g=>ids.includes(g.id))||(none&&!b.generos.length))&&(!reading||b.ejemplares.some(c=>c.estado_lectura===reading))&&(!q||b.titulo.toLowerCase().includes(q)));
   v={ok:true,items:out,total:out.length,page:1,pages:1};
  }
  if(a==='genre_create'){
    const d=JSON.parse(opts.body);let g={id:6,nombre:d.nombre,color:'#227F79'};window.__genres.push(g);v={ok:true,genre:g,genres:window.__genres};
  }
  if(['record_save','add','personal_rating_set','registration_invite_create'].includes(a)){
    const d=JSON.parse(opts.body);window.__sent.push({action:a,data:d});
    if(a==='personal_rating_set')v={ok:true,valoracion_personal:d.valoracion_personal};
  }
  if(a==='lookup')v={ok:true,found:false,book:null,isbn13:'9788433948090',existing:[]};
  if(a==='cover_candidates')v={ok:true,covers:[]};
  if(a==='ratings')v={ok:true,valoraciones:{hardcover:{estado:'sin_datos'},openlibrary:{estado:'sin_datos'}}};
  return{ok:true,status:200,json:async()=>v};
 };
 }''')
 await page.add_script_tag(content=(base/'assets/app.js').read_text())
 await page.wait_for_timeout(1500)
 print('DEBUG',width, 'errors=',errors, 'toast=',await page.locator('#toast').inner_text(), 'appview=',await page.locator('#appView').get_attribute('hidden'), 'body=',(await page.locator('body').inner_text())[:150])
 await page.locator('.book-card').first.wait_for(timeout=4000)
 assert await page.locator('.book-card').count()==2
 assert await page.locator('.genre-chip').count()==3
 assert await page.locator('.copies-subtle').count()==1
 assert 'Mi valoración' in await page.locator('.book-card').first.inner_text()
 assert 'Sin calificar' in await page.locator('.book-card').first.inner_text()
 assert '3,5/5' in await page.locator('.book-card').nth(1).inner_text()
 assert await page.locator('#activeLibraryName').inner_text()=='(Mi biblioteca)'
 assert await page.locator('#catalogFiltersAnchor #search').count()==1
 assert await page.locator('#catalogFiltersAnchor #genreFilterOptions').count()==1
 assert await page.locator('#catalogFiltersAnchor #readingFilterOptions').count()==1
 assert await page.locator('.filter-chip .genre-dot').first.evaluate('(el)=>getComputedStyle(el.parentElement).gap')=='9px'
 assert await page.locator('.book-card').first.locator('.cover-stack .card-isbn').inner_text()=='9788433948090'
 assert await page.locator('.book-card').first.locator('.card-top .cover-stack .card-cover').count()==1
 assert await page.locator('.book-card').first.locator(':scope > .isbn-text').count()==0
 assert await page.locator('#jumpToFilters').is_hidden()
 # valora directamente media estrella sin abrir la ficha
 await page.locator('.book-card').first.locator('[data-action="rate-book"][data-value="3.5"]').click()
 await page.wait_for_function('window.__sent.some(x=>x.action==="personal_rating_set" && x.data.valoracion_personal===3.5)')
 assert '3,5/5' in await page.locator('.book-card').first.inner_text()
 # Si se vuelve a eliminar, no quedan estrellas llenas
 await page.locator('.book-card').first.locator('[data-action="clear-book-rating"]').click()
 await page.wait_for_function('window.__sent.some(x=>x.action==="personal_rating_set" && x.data.valoracion_personal===null)')
 assert 'Sin calificar' in await page.locator('.book-card').first.inner_text()
 assert await page.locator('.book-card').first.locator('.my-rating-empty').count()==1
 # Botón para regresar al campo de búsqueda desde el fondo de la página
 await page.evaluate('''()=>{document.querySelector('#appView').insertAdjacentHTML('beforeend','<div style="height:1800px" aria-hidden="true"></div>');window.scrollTo(0,document.documentElement.scrollHeight)}''')
 await page.wait_for_function("!document.querySelector('#jumpToFilters').hidden")
 await page.locator('#jumpToFilters').click()
 await page.wait_for_function("document.querySelector('#search').getBoundingClientRect().top>=-1 && document.querySelector('#search').getBoundingClientRect().top<window.innerHeight")
 assert await page.locator('#jumpToFilters').is_hidden()
 # No se sobrescribieron componentes de la ficha o permisos
 assert await page.locator('.reading-leido').count()>=2
 # select 2 genres and a read status
 await page.locator('[data-genre-filter="1"]').click()
 await page.locator('[data-genre-filter="3"]').click()
 await page.locator('[data-reading="leido"]').click()
 await page.wait_for_function('window.__queries.some(q=>q.ids.includes(1)&&q.ids.includes(3)&&q.reading==="leido")')
 assert await page.locator('.book-card').count()==1
 assert 'El mago' in await page.locator('.book-card').first.inner_text()
 await page.locator('#resetFilters').click()
 assert await page.locator('.book-card').count()==2
 # editor shows previous 2 genres; one more possible
 await page.locator('.book-card').first.locator('[data-action="edit-meta"]').click()
 assert await page.locator('#genrePickerMeta .genre-choice.active').count()==2
 await page.locator('#genrePickerMeta [data-pick-genre="2"]').click()
 assert await page.locator('#genrePickerMeta .genre-choice.active').count()==3
 await page.locator('#genrePickerMeta [data-pick-genre="4"]').click()
 assert await page.locator('#genrePickerMeta .genre-choice.active').count()==3
 # rating save independently
 await page.locator('#personalRatingMeta').fill('4.5')
 await page.locator('#savePersonalRating').click()
 await page.wait_for_function('window.__sent.some(x=>x.action==="personal_rating_set")')
 assert await page.evaluate('window.__sent.filter(x=>x.action==="personal_rating_set").at(-1).data.valoracion_personal')==4.5
 # metadata edit keeps genre and half-stars
 await page.locator('#metadataSave').click()
 await page.wait_for_function('window.__sent.some(x=>x.action==="record_save")')
 data=await page.evaluate('window.__sent.find(x=>x.action==="record_save").data')
 assert data['generos']==[1,3,2],data
 assert data['valoracion_personal']==4.5,data
 # new entry shows genre selector
 await page.locator('#addBtn').click()
 await page.locator('#bookForm [name=titulo]').fill('Nuevo libro')
 await page.evaluate("window.prompt = () => 'Ciencia ficción'")
 await page.locator('[data-add-genre="ADD"]').click()
 await page.wait_for_function("window.__genres.length===6")
 assert await page.locator('#genrePickerAdd [data-pick-genre="6"]').count()==1
 await page.locator('#genrePickerAdd [data-pick-genre="1"]').click()
 await page.locator('#personalRatingAdd').fill('3.5')
 await page.locator('#saveBook').click()
 await page.wait_for_function('window.__sent.some(x=>x.action==="add")')
 d=await page.evaluate('window.__sent.find(x=>x.action==="add").data')
 assert d['generos']==[6,1] and d['valoracion_personal']==3.5,d
 assert not errors,errors
 print('OK',width,'v0.2.24, panel, ISBN, versión, puntuación rápida, scroll, y regresión v0.2.23')
 await page.close()
async def main():
 async with async_playwright() as p:
  b=await p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for w in [320,390,1180]:await check(b,w)
  await b.close()
asyncio.run(main())
