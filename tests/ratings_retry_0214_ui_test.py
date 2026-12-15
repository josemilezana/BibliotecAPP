"""Comprueba reintento manual, sin cambiar las demás acciones."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)
async def go():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  page=await b.new_page(viewport={'width':390,'height':820})
  errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
  await page.set_content(html)
  await page.add_style_tag(content=(root/'assets/style.css').read_text())
  await page.evaluate('''()=>{
  window.__calls=[];
  const book={edicion_id:12,isbn13:'9788478884957',isbn10:'8478884955',titulo:'Harry Potter y la cámara secreta',autores:'J. K. Rowling',editorial:'Salamandra',genero:'novela',num_ejemplares:1,ejemplares:[{id:17,prestamo_id:null,notas:'',ubicacion:'Salón',estado_lectura:'leido',creado_en:'2026-10-15',propietario_nombre:'LectorDemo',propietario_usuario_id:1,registrado_por_nombre:'LectorDemo'}],valoraciones:{googlebooks:{estado:'error',actualizado:true},openlibrary:{estado:'error',actualizado:true}}};
  window.fetch=async(url)=>{
   const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');window.__calls.push(u.search);
   let v={ok:true};
   if(a==='me')v={ok:true,user:{id:1,nombre:'LectorDemo'}};
   if(a==='libraries')v={ok:true,libraries:[{id:1,nombre:'Biblioteca',rol:'propietario'}]};
   if(a==='members')v={ok:true,members:[{id:1,nombre:'LectorDemo',rol:'propietario'}]};
   if(a==='list')v={ok:true,items:[book],total:1,page:1,pages:1};
   if(a==='ratings')v={ok:true,valoraciones:{googlebooks:{estado:'sin_datos',puntuacion:null,votos:null},openlibrary:{estado:'ok',puntuacion:4.2,votos:460}}};
   return {ok:true,status:200,json:async()=>v};
  }
  }''')
  await page.add_script_tag(content=(root/'assets/app.js').read_text())
  await page.locator('button.rating-retry').wait_for()
  await page.locator('button.rating-retry').click()
  await page.wait_for_function('document.querySelector(".book-rating-slot").innerText.includes("4,2/5")')
  assert 'Sin valoraciones' in (await page.locator('.book-rating-slot').inner_text())
  assert any('forzar=1' in call for call in await page.evaluate('window.__calls'))
  assert await page.locator('.card-actions-triple button').count()==3
  assert not errors,errors
  print('OK retry UI', await page.locator('.book-rating-slot').inner_text())
  await b.close()
asyncio.run(go())
