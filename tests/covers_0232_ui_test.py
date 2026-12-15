import asyncio, base64, re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S).replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^"]+"></script>','',html)
png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9J9MrfgAAAAASUVORK5CYII=')

async def run(browser,width,fail_hardcover=False):
 page=await browser.new_page(viewport={'width':width,'height':880})
 errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
 await page.route('https://cover-fixture.example/**',lambda route:route.fulfill(status=200,content_type='image/png',body=png))
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate('''() => {
  window.BIBLIOTECA_CSRF='abc';window.__calls=[];window.__saved=[];
  window.fetch=async (url,opts={})=>{
   const action=new URL(url,'https://mock.invalid').searchParams.get('action');
   window.__calls.push(action);let v={ok:true};
   if(action==='me')v={ok:true,user:{id:1,nombre:'Usuario'}};
   if(action==='libraries')v={ok:true,libraries:[{id:1,nombre:'Principal',rol:'propietario'}]};
   if(action==='members')v={ok:true,members:[{id:1,nombre:'Usuario',rol:'propietario'}]};
   if(action==='list')v={ok:true,items:[],total:0,page:1,pages:1};
   if(action==='lookup')v={ok:true,found:true,book:{titulo:'Libro',autores:'Autora',editorial:'Prueba',portada_url:'',descripcion:'',fuente:'bne'},isbn13:'9788433948090',isbn10:'8433948091',cached:false,existing:[]};
   if(action==='cover_candidates')v={ok:true,candidates:[
     {url:'https://cover-fixture.example/1.png',fuente:'Open Library',titulo:'Libro',isbn_exacto:true},
     {url:'https://cover-fixture.example/2.png',fuente:'Google Books',titulo:'Libro',isbn_exacto:true}],received:2,searches:[]};
   if(action==='cover_hardcover_candidates'){
     if(window.__failHC)throw Error('Hardcover no disponible');
     v={ok:true,candidates:[{url:'https://cover-fixture.example/3.png',fuente:'Hardcover',titulo:'Libro',isbn_exacto:true}],received:1,searches:[]};
   }
   if(action==='add')window.__saved.push(JSON.parse(opts.body));
   return {ok:true,status:200,json:async()=>v};
  };
 }''')
 await page.evaluate('(x)=>window.__failHC=x',fail_hardcover)
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('#addBtn').click()
 await page.locator('#isbn').fill('9788433948090')
 await page.locator('#lookupBtn').click()
 await page.wait_for_function("document.querySelector('#saveBook').disabled===false && document.querySelector('#titulo').value==='Libro'",timeout=25000)
 await page.locator('#coverSearchAdd').click()
 await page.locator('#coverChoicesAdd .cover-option img').first.wait_for()
 # El fallo del servicio remoto no debe impedir los demás.
 names=await page.locator('#coverChoicesAdd .cover-source-group').all_text_contents()
 assert names[:2]==['Open Library','Google Books'],names
 if not fail_hardcover:assert names==['Open Library','Google Books','Hardcover'],names
 else:assert names==['Open Library','Google Books'],names
 assert await page.evaluate("window.__calls.includes('cover_candidates') && window.__calls.includes('cover_hardcover_candidates')")
 if not fail_hardcover:
  await page.locator('#coverChoicesAdd input[value="https://cover-fixture.example/3.png"]').check()
  await page.locator('#saveBook').click()
  await page.wait_for_function('window.__saved.length>0')
  assert await page.evaluate('window.__saved.at(-1).portada_elegida')=='https://cover-fixture.example/3.png'
 assert not errors,errors
 print('OK v0.2.32',width,'hardcover_caido',fail_hardcover)
 await page.close()

async def main():
 async with async_playwright() as p:
  browser=await p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for w in (320,390,1180): await run(browser,w)
  await run(browser,390,True)
  await browser.close()
if __name__=='__main__':asyncio.run(main())
