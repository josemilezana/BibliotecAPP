"""Comprueba dos estrellas y link Goodreads en pantallas 390 / 1180."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)
async def test(browser,width):
 page=await browser.new_page(viewport={'width':width,'height':800})
 errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate('''()=>{
 window.BIBLIOTECA_CSRF='abc';window.__calls=[];
 const b={edicion_id:12,isbn13:'9788433948090',isbn10:'8433948090',titulo:'El mago',autores:'John Fowles',editorial:'Anagrama',anio_publicacion:'2025',paginas:680,descripcion:'',genero:'novela',portada_url:'',num_ejemplares:1,ejemplares:[{id:17,prestamo_id:null,notas:'',ubicacion:'Salón',estado_lectura:'leido',creado_en:'2026-10-15',propietario_nombre:'LectorDemo',propietario_usuario_id:1,registrado_por_nombre:'LectorDemo'}]};
 window.fetch=async(url)=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');window.__calls.push(a);
  let v={ok:true};
  if(a==='me')v={ok:true,user:{id:1,nombre:'LectorDemo'}};
  if(a==='libraries')v={ok:true,libraries:[{id:1,nombre:'Biblioteca',rol:'propietario'}]};
  if(a==='members')v={ok:true,members:[{id:1,nombre:'LectorDemo',rol:'propietario'}]};
  if(a==='list')v={ok:true,items:[b],total:1,page:1,pages:1};
  if(a==='ratings')v={ok:true,valoraciones:{hardcover:{puntuacion:3.5,votos:152,estado:'ok',actualizado:true},openlibrary:{puntuacion:4.25,votos:79,estado:'ok',actualizado:true}}};
  return {ok:true,status:200,json:async()=>v};
 };}''')
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('.book-card').wait_for()
 await page.wait_for_function('document.querySelectorAll(".star-meter").length===2',timeout=10000)
 text=await page.locator('.book-rating-slot').inner_text()
 assert 'Hardcover' in text and 'Open Library' in text and 'Google Books' not in text,text
 assert '3,5/5' in text and '4,3/5' in text,text
 widths=await page.locator('.star-filled').evaluate_all('(els)=>els.map(e=>parseFloat(e.style.width))')
 assert widths==[85,70],widths
 assert await page.locator('.rating-row').count()==2
 link=page.locator('.rating-external-links a').first
 assert await link.count()==1
 assert await link.get_attribute('href')=='https://www.goodreads.com/search?q=9788433948090'
 assert await link.get_attribute('target')=='_blank'
 assert await page.locator('.card-actions-triple button').count()==3
 assert not errors,errors
 print('OK v0.2.16 UI',width,widths)
 await page.close()
async def main():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for w in [390,1180]:await test(b,w)
  await b.close()
if __name__=='__main__':asyncio.run(main())
