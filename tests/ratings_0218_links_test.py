"""Prueba enlaces externos de v0.2.18 en tarjetas móviles y escritorio."""
import asyncio,re
from pathlib import Path
from urllib.parse import urlparse
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)
async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for width in (320,390,1180):
   page=await browser.new_page(viewport={'width':width,'height':780})
   errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
   page.on('dialog',lambda dlg: asyncio.create_task(dlg.dismiss()))
   await page.set_content(html)
   await page.add_style_tag(content=(root/'assets/style.css').read_text())
   await page.evaluate('''()=>{
    const b={edicion_id:12,isbn13:'9788433979230',titulo:'Sumisión',autores:'Michel Houellebecq',editorial:'Anagrama',genero:'novela',portada_url:'',num_ejemplares:1,ejemplares:[{id:17,prestamo_id:null,notas:'',ubicacion:'Salón',estado_lectura:'leido',creado_en:'2026-10-16',propietario_nombre:'Test',propietario_usuario_id:1,registrado_por_nombre:'Test'}]};
    window.fetch=async(url)=>{const action=new URL(url,'https://mock.invalid').searchParams.get('action');let v={ok:true};if(action==='me')v={ok:true,user:{id:1,nombre:'Test'}};if(action==='libraries')v={ok:true,libraries:[{id:1,nombre:'Biblioteca',rol:'propietario'}]};if(action==='members')v={ok:true,members:[{id:1,nombre:'Test',rol:'propietario'}]};if(action==='list')v={ok:true,items:[b],total:1,page:1,pages:1};if(action==='ratings')v={ok:true,valoraciones:{hardcover:{puntuacion:4.2,votos:24,estado:'ok',actualizado:true},openlibrary:{puntuacion:3.6,votos:33,estado:'ok',actualizado:true}}};return {ok:true,status:200,json:async()=>v};};
   }''')
   await page.add_script_tag(content=(root/'assets/app.js').read_text())
   await page.locator('.book-card').wait_for()
   await page.wait_for_function('document.querySelectorAll(".star-meter").length===2',timeout=10000)
   assert await page.locator('.card-actions-triple button').count()==3
   links=page.locator('.rating-external-links a')
   assert await links.count()==4
   dests=[await links.nth(i).get_attribute('href') for i in range(4)]
   assert dests[0]=='https://www.goodreads.com/search?q=9788433979230'
   assert dests[1]=='https://quelibroleo.com/buscador-avanzado'
   assert dests[2]=='https://www.lecturalia.com/'
   assert dests[3]=='https://literal.club/search/9788433979230'
   assert all(urlparse(u).scheme=='https' for u in dests)
   assert all(x=='_blank' for x in [await links.nth(i).get_attribute('target') for i in range(4)])
   copy=page.locator('.rating-copy-query')
   assert await copy.count()==1
   assert await copy.get_attribute('data-query')=='Sumisión Michel Houellebecq'
   await copy.click()
   assert not errors, errors
   print('OK enlaces tarjetas v0.2.18 ancho',width)
   await page.close()
  await browser.close()
if __name__=='__main__':asyncio.run(main())
