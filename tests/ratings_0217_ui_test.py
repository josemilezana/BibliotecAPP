"""Enlaces manuales de comunidades españolas en tarjetas; no interfieren con dos valoraciones."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^"]+"></script>','',html)
async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for width in [320,390,1180]:
   page=await browser.new_page(viewport={'width':width,'height':800})
   errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
   await page.set_content(html)
   await page.add_style_tag(content=(root/'assets/style.css').read_text())
   await page.evaluate('''()=>{
    const b={edicion_id:12,isbn13:'9788433979230',titulo:'Sumisión',autores:'Michel Houellebecq',editorial:'Anagrama',genero:'novela',portada_url:'',num_ejemplares:1,ejemplares:[{id:17,prestamo_id:null,notas:'',ubicacion:'Salón',estado_lectura:'leido',creado_en:'2026-10-16',propietario_nombre:'Test',propietario_usuario_id:1,registrado_por_nombre:'Test'}]};
    window.fetch=async(url)=>{
     const action=new URL(url,'https://mock.invalid').searchParams.get('action');
     let v={ok:true};
     if(action==='me')v={ok:true,user:{id:1,nombre:'Test'}};
     if(action==='libraries')v={ok:true,libraries:[{id:1,nombre:'Biblioteca',rol:'propietario'}]};
     if(action==='members')v={ok:true,members:[{id:1,nombre:'Test',rol:'propietario'}]};
     if(action==='list')v={ok:true,items:[b],total:1,page:1,pages:1};
     if(action==='ratings')v={ok:true,valoraciones:{hardcover:{puntuacion:4.2,votos:24,estado:'ok',actualizado:true},openlibrary:{puntuacion:3.6,votos:33,estado:'ok',actualizado:true}}};
     return {ok:true,status:200,json:async()=>v};
    };
   }''')
   await page.add_script_tag(content=(root/'assets/app.js').read_text())
   await page.locator('.book-card').wait_for()
   await page.wait_for_function('document.querySelectorAll(".star-meter").length===2',timeout=10000)
   assert await page.locator('.rating-row').count()==2
   assert await page.locator('.card-actions-triple button').count()==3
   links=page.locator('.rating-external-links a')
   assert await links.count()==3
   labels=[(await links.nth(i).inner_text()).replace(' ↗','') for i in range(3)]
   assert labels==['Goodreads','Quelibroleo','Lecturalia'],labels
   for i in range(3):
    assert await links.nth(i).get_attribute('target')=='_blank'
    assert await links.nth(i).get_attribute('rel')=='noopener noreferrer'
   q=await links.nth(1).get_attribute('href');assert 'Sumisi%C3%B3n' in q and 'Houellebecq' in q and 'quelibroleo.com' in q,q
   q=await links.nth(2).get_attribute('href');assert 'lecturalia.com' in q and 'Sumisi%C3%B3n' in q,q
   assert not errors,errors
   print('OK v0.2.17 UI',width)
   await page.close()
  await browser.close()
if __name__=='__main__': asyncio.run(main())
