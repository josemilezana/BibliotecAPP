"""Comprueba Google 429 visible y Open Library funcionando en la misma tarjeta."""
import asyncio, re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
async def test():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  p=await b.new_page(viewport={'width':390,'height':844})
  err=[];p.on('pageerror',lambda e:err.append(str(e)))
  await p.set_content(html)
  await p.add_style_tag(content=(root/'assets/style.css').read_text())
  await p.evaluate('''()=>{
  const book={edicion_id:17,isbn13:'9788478884957',titulo:'Harry Potter y la cámara secreta',autores:'J. K. Rowling',editorial:'Salamandra',genero:'novela',num_ejemplares:1,ejemplares:[{id:1,propietario_usuario_id:1,propietario_nombre:'LectorDemo',registrado_por_nombre:'LectorDemo',ubicacion:'Salón',estado_lectura:'leido',notas:'',prestamo_id:null}]};
  window.fetch=async url=>{
   const a=new URL(url,'https://example.invalid').searchParams.get('action');let v={ok:true};
   if(a==='me')v={ok:true,user:{id:1,nombre:'LectorDemo'}};
   if(a==='libraries')v={ok:true,libraries:[{id:1,nombre:'Biblioteca',rol:'propietario'}]};
   if(a==='members')v={ok:true,members:[{id:1,nombre:'LectorDemo',rol:'propietario'}]};
   if(a==='list')v={ok:true,items:[book],total:1,page:1,pages:1};
   if(a==='ratings')v={ok:true,valoraciones:{googlebooks:{estado:'error',referencia:'HTTP 429: Google Books en pausa temporal'},openlibrary:{estado:'ok',puntuacion:4.2,votos:460}}};
   return {ok:true,status:200,json:async()=>v};
  };
 }''')
  await p.add_script_tag(content=(root/'assets/app.js').read_text())
  await p.wait_for_function('document.querySelector(".rating-data")?.innerText.includes("429")',timeout=15000)
  t=await p.locator('.book-rating-slot').inner_text()
  assert '429' in t and '4,2/5' in t, t
  assert not err, err
  print('OK 429 separado de valoración Open Library:',t.replace('\n',' · '))
  await b.close()
asyncio.run(test())
