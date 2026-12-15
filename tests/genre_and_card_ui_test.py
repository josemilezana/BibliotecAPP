"""Pruebas de v0.2.12 en navegador real con respuestas API simuladas."""
import asyncio, re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)

async def test(browser,width):
 page=await browser.new_page(viewport={'width':width,'height':820})
 errors=[]; page.on('pageerror',lambda e: errors.append(str(e)))
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate('''()=>{
 window.BIBLIOTECA_CSRF='abc';window.__sent=[];window.__queries=[];
 const makeCopy=(id,ubicacion,estado,prestamo=null)=>({id,edicion_id:12,notas:'',ubicacion,estado_lectura:estado,creado_en:'2026-10-15',propietario_usuario_id:1,propietario_nombre:'LectorDemo',registrado_por_nombre:'LectorDemo',prestamo_id:prestamo,prestado_a:prestamo?'Ana':null});
 window.__books=[
 {edicion_id:12,isbn13:'9788433948090',titulo:'El mago',autores:'John Fowles',editorial:'Anagrama',anio_publicacion:'2025',paginas:680,descripcion:'Resumen',genero:'novela',portada_url:'',num_ejemplares:3,ejemplares:[makeCopy(21,'Salón','leido'),makeCopy(22,'','pendiente'),makeCopy(23,'Despacho','leyendo',101)]},
 {edicion_id:13,isbn13:'9781111111111',titulo:'Ensayo sobre algo',autores:'A.N.',editorial:'Editorial',anio_publicacion:'2023',paginas:null,descripcion:'',genero:'ensayo',portada_url:'',num_ejemplares:1,ejemplares:[makeCopy(24,'Estante','leyendo')]},
 {edicion_id:14,isbn13:'',titulo:'Poemas',autores:'X.',editorial:'Editorial',anio_publicacion:'',paginas:null,descripcion:'',genero:null,portada_url:'',num_ejemplares:1,ejemplares:[makeCopy(25,'','pendiente')]}
 ];
 window.fetch=async(url,opts={})=>{
   const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');let v={ok:true};
   if(a==='me')v={ok:true,user:{id:1,nombre:'LectorDemo'}};
   if(a==='libraries')v={ok:true,libraries:[{id:1,nombre:'Mi biblioteca',rol:'propietario'}]};
   if(a==='members')v={ok:true,members:[{id:1,nombre:'LectorDemo',rol:'propietario'}]};
   if(a==='list'){
     const genre=u.searchParams.get('genero'),q=(u.searchParams.get('q')||'').toLowerCase();
     window.__queries.push({genre,q});
     let result=window.__books.filter(b=>(!genre|| (genre==='sin_clasificar'?!b.genero:b.genero===genre)) && (!q||[b.titulo,b.autores,b.isbn13].join(' ').toLowerCase().includes(q)));
     v={ok:true,items:result,total:result.length,page:1,pages:1};
   }
   if(['record_save','add'].includes(a))window.__sent.push({action:a,data:JSON.parse(opts.body)});
   if(a==='lookup')v={ok:true,found:false,book:null,isbn13:'9788433948090',existing:[]};
   return{ok:true,status:200,json:async()=>v};
 };
 }''')
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('.book-card').first.wait_for()
 assert await page.locator('.book-card').count()==3
 for card in await page.locator('.book-card').all():
  facts=card.locator('.copy-facts')
  for i in range(await facts.count()):
   assert await facts.nth(i).locator('span').count()==3
 assert 'Ubicación: Sin indicar' in await page.locator('.book-card').first.inner_text()
 assert 'Estado de lectura: Pendiente' in await page.locator('.book-card').first.inner_text()
 assert 'Prestado a Ana' in await page.locator('.book-card').first.inner_text()
 assert await page.locator('.genre-chip').all_inner_texts()==['Novela','Ensayo','Sin clasificar']
 buttons=page.locator('.book-card').first.locator('.card-actions-triple > button')
 bounds=[await buttons.nth(i).bounding_box() for i in range(3)]
 assert all(abs(b['y']-bounds[0]['y'])<3 for b in bounds),bounds
 # Edit existing genre, persists in record_save payload.
 await buttons.first.click()
 assert await page.locator('#metadataForm select[name=genero]').input_value()=='novela'
 await page.locator('#metadataForm select[name=genero]').select_option('comic')
 await page.locator('#metadataSave').click()
 await page.wait_for_function('window.__sent.some(x=>x.action==="record_save")')
 data=await page.evaluate('window.__sent.find(x=>x.action==="record_save").data')
 assert data['genero']=='comic',data
 # combined text and genre filter, server queried with two filters.
 await page.locator('#genreFilter').select_option('ensayo')
 assert await page.locator('.book-card').count()==1
 assert 'Ensayo sobre algo' in await page.locator('.book-card').first.inner_text()
 await page.locator('#search').fill('Algo')
 await page.wait_for_function('window.__queries.some(q=>q.genre==="ensayo"&&q.q==="algo")')
 assert await page.locator('.book-card').count()==1
 await page.locator('#genreFilter').select_option('sin_clasificar')
 assert await page.locator('.book-card').count()==0
 await page.locator('#search').fill('')
 await page.wait_for_function('window.__queries.some(q=>q.genre==="sin_clasificar"&&q.q==="")')
 assert await page.locator('.book-card').count()==1
 assert 'Poemas' in await page.locator('.book-card').first.inner_text()
 # new book UI has genre and add POST passes genre
 await page.locator('#genreFilter').select_option('')
 await page.locator('#addBtn').click()
 await page.locator('#bookForm [name=titulo]').fill('Mi libro de poesía')
 await page.locator('#bookForm [name=genero]').select_option('poesia')
 await page.locator('#saveBook').click()
 await page.wait_for_function('window.__sent.some(x=>x.action==="add")')
 data=await page.evaluate('window.__sent.find(x=>x.action==="add").data')
 assert data['genero']=='poesia',data
 assert not errors,errors
 print('OK',width,'móvil/escritorio: 3 datos + géneros + filtros + formularios + botones')
 await page.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for w in [320,390,1180]:await test(browser,w)
  await browser.close()
if __name__=='__main__':asyncio.run(main())
