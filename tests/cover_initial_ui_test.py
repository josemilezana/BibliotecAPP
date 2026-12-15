"""v0.2.10: al consultar ISBN, la portada debe verse directamente en la ficha y guardarse."""
import asyncio, base64, re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S).replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^"]+"></script>','',html)
png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9J9MrfgAAAAASUVORK5CYII=')
urls=['https://covers.example/c1.png','https://covers.example/c2.png']

async def scenario(browser, width, metadata_cover='', broken_first=False, no_candidates=False, manual=False):
 page=await browser.new_page(viewport={'width':width,'height':870})
 errors=[];page.on('pageerror',lambda exc:errors.append(str(exc)))
 async def cover_route(route):
  if broken_first and route.request.url.endswith('/c1.png'):await route.abort('failed')
  else:await route.fulfill(status=200,content_type='image/png',body=png)
 await page.route('https://covers.example/**',cover_route)
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate('''() => {
 window.__sent=[];window.__coverCalls=0;window.BIBLIOTECA_CSRF='abc';
 window.fetch=async (url,opts={})=>{
 const action=new URL(url,'https://mock.invalid').searchParams.get('action');let v={ok:true};
 if(action==='me')v={ok:true,user:{id:1,nombre:'LectorDemo'}};
 if(action==='libraries')v={ok:true,libraries:[{id:1,nombre:'Principal',rol:'propietario'}]};
 if(action==='members')v={ok:true,members:[{id:1,nombre:'LectorDemo',rol:'propietario'}]};
 if(action==='list')v={ok:true,items:[],total:0,page:1,pages:1};
 if(action==='lookup')v={ok:true,found:true,book:{titulo:'El mago',autores:'John Fowles',editorial:'Anagrama',anio_publicacion:'2025',paginas:680,descripcion:'',fuente:'bne',portada_url:window.__canonical},isbn13:'9788433948090',isbn10:'8433948091',cached:false,existing:[]};
 if(action==='cover_candidates'){window.__coverCalls++;v={ok:true,candidates:window.__candidates,received:2,searches:[]};}
 if(action==='add'||action==='edition_update')window.__sent.push([action,JSON.parse(opts.body)]);
 return {ok:true,status:200,json:async()=>v};
 };}''')
 await page.evaluate('(a)=>{window.__canonical=a.cover;window.__candidates=a.candidates}',{'cover':metadata_cover,'candidates':[] if no_candidates else [{'url':u,'titulo':'El mago','fuente':'Google Books','isbn_exacto':True,'editorial':'Anagrama'} for u in urls]})
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('#addBtn').wait_for(state='visible')
 await page.locator('#addBtn').click()
 await page.locator('#isbn').fill('9788433948090')
 await page.locator('#lookupBtn').click()
 await page.wait_for_function("document.querySelector('#saveBook').disabled === false && document.querySelector('#titulo').value === 'El mago'",timeout=25000)
 if no_candidates:expected=''
 elif metadata_cover:expected=metadata_cover
 else:expected=urls[1] if broken_first else urls[0]
 if expected:
  await page.wait_for_function('(url)=>document.querySelector("#previewCover").getAttribute("src")===url && !document.querySelector("#previewCover").hidden',arg=expected)
  assert await page.locator('#previewCover').is_visible(),f'Portada invisible en {width}px'
  assert not await page.locator('#coverPickerAdd').is_visible(),'El selector no debe abrirse automáticamente'
 else:
  assert await page.locator('#previewCover').is_hidden()
  assert await page.locator('#coverPlaceholder').is_visible()
 assert await page.evaluate('window.__coverCalls') == (0 if metadata_cover else 1)
 if manual:
  await page.locator('#coverSearchAdd').click()
  await page.locator('#coverChoicesAdd input[value="https://covers.example/c2.png"]').wait_for()
  # Abrir las opciones no debe cambiar la portada inicial.
  assert await page.locator('#previewCover').get_attribute('src')==expected
  await page.locator('#coverChoicesAdd input[value="https://covers.example/c2.png"]').check()
  expected=urls[1]
 await page.locator('#saveBook').click()
 await page.wait_for_function('window.__sent.length>0')
 data=await page.evaluate('window.__sent.at(-1)[1]')
 if metadata_cover:assert data['portada_url']==metadata_cover and 'portada_elegida' not in data,data
 elif expected:assert data['portada_elegida']==expected,data
 else:assert data['portada_elegida']=='',data
 assert not errors,errors
 print('OK',width,'canonical=',bool(metadata_cover),'broken=',broken_first,'none=',no_candidates,'manual=',manual)
 await page.close()

async def verify_existing_cover_not_overwritten(browser):
 page=await browser.new_page(viewport={'width':1180,'height':870})
 await page.route('https://covers.example/**',lambda route:route.fulfill(status=200,content_type='image/png',body=png))
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate('''() => {
 window.BIBLIOTECA_CSRF='abc';window.__sent=[];
 window.fetch=async(url,opts={})=>{
 const action=new URL(url,'https://mock.invalid').searchParams.get('action');let v={ok:true};
 if(action==='me')v={ok:true,user:{id:1,nombre:'LectorDemo'}};
 if(action==='libraries')v={ok:true,libraries:[{id:1,nombre:'Principal',rol:'propietario'}]};
 if(action==='members')v={ok:true,members:[{id:1,nombre:'LectorDemo',rol:'propietario'}]};
 if(action==='list')v={ok:true,items:[{edicion_id:12,isbn13:'9788433948090',titulo:'El mago',autores:'John Fowles',editorial:'Anagrama',anio_publicacion:'2025',paginas:680,descripcion:'',portada_url:'https://covers.example/old.png',num_ejemplares:1,ejemplares:[{id:1,propietario_nombre:'LectorDemo',registrado_por_nombre:'LectorDemo',propietario_usuario_id:1,estado_lectura:'pendiente',creado_en:'2026-10-15'}]}],total:1,page:1,pages:1};
 if(action==='cover_candidates')v={ok:true,candidates:[{url:'https://covers.example/c1.png',titulo:'El mago',fuente:'Google Books',isbn_exacto:true}],received:1,searches:[]};
 if(action==='record_save')window.__sent.push(JSON.parse(opts.body));
 return{ok:true,status:200,json:async()=>v};
 };} ''')
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('[data-action="edit-meta"]').click()
 assert await page.locator('#metadataCover').get_attribute('src')=='https://covers.example/old.png'
 assert await page.locator('#coverPickerMeta').is_hidden()
 await page.locator('#coverSearchMeta').click()
 await page.locator('#coverChoicesMeta input[value="https://covers.example/c1.png"]').wait_for()
 assert await page.locator('#metadataCover').get_attribute('src')=='https://covers.example/old.png'
 await page.locator('#metadataForm button[type="submit"]').click()
 await page.wait_for_function('window.__sent.length>0')
 assert 'portada_elegida' not in await page.evaluate('window.__sent[0]')
 print('OK ficha con portada anterior conservada')
 await page.close()

async def main():
 async with async_playwright() as p:
  browser=await p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  await scenario(browser,1180,metadata_cover=urls[0])
  await scenario(browser,390,metadata_cover=urls[0])
  await scenario(browser,1180)
  await scenario(browser,390)
  await scenario(browser,390,broken_first=True)
  await scenario(browser,1180,no_candidates=True)
  await scenario(browser,390,manual=True)
  await verify_existing_cover_not_overwritten(browser)
  await browser.close()

if __name__=='__main__':asyncio.run(main())
