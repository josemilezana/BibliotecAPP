"""Prueba de interacción de v0.2.11, sin servidor ni datos de usuario."""
import asyncio, re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S).replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)

async def run_test(browser,width,role='propietario'):
 page=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate('''(role)=>{
 window.BIBLIOTECA_CSRF='abc';window.__sent=[];
 window.__books=[{edicion_id:12,isbn13:'9788433948090',titulo:'El mago',autores:'John Fowles',editorial:'Anagrama',anio_publicacion:'2025',paginas:680,descripcion:'Resumen',portada_url:'',num_ejemplares:2,ejemplares:[
 {id:22,propietario_nombre:'Ana',registrado_por_nombre:'LectorDemo',propietario_usuario_id:2,estado_lectura:'pendiente',creado_en:'2026-10-15',ubicacion:'Dormitorio',notas:'Ana notas',prestamo_id:5,prestado_a:'Luis'},
 {id:21,propietario_nombre:'LectorDemo',registrado_por_nombre:'Ana',propietario_usuario_id:1,estado_lectura:'leyendo',creado_en:'2026-10-14',ubicacion:'Salón',notas:'LectorDemo notas',prestamo_id:null}]}];
 window.fetch=async(url,opts={})=>{
  const action=new URL(url,'https://mock.invalid').searchParams.get('action');let v={ok:true};
  if(action==='me')v={ok:true,user:{id:role==='editor'?2:1,nombre:role==='editor'?'Ana':'LectorDemo'}};
  if(action==='libraries')v={ok:true,libraries:[{id:1,nombre:'Principal',rol:role}]};
  if(action==='members')v={ok:true,members:[{id:1,nombre:'LectorDemo',rol:'propietario'},{id:2,nombre:'Ana',rol:'editor'}]};
  if(action==='list')v={ok:true,items:window.__books,total:1,page:1,pages:1};
  if(['record_save','loan_start','loan_end','delete','add'].includes(action))window.__sent.push({action,data:JSON.parse(opts.body)});
  return{ok:true,status:200,json:async()=>v};
 };
 }''',role)
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('[data-action="edit-meta"]').wait_for()
 buttons=page.locator('.card-actions-triple > button')
 assert await buttons.count()==(1 if role=='lector' else 3)
 if role!='lector':
  bounds=[await buttons.nth(i).bounding_box() for i in range(3)]
  assert all(abs(x['y']-bounds[0]['y']) < 3 for x in bounds),f'Botones no alineados en {width}: {bounds}'
  assert not await page.locator('[data-action="edit"]').count(), 'Botón Editar antiguo presente'
 await buttons.first.click()
 assert await page.locator('#metadataDialog').is_visible()
 assert await page.locator('#metadataDialog h2').inner_text()=='Ver y editar ficha'
 assert await page.locator('#metadataCopySelect option').count()==2
 if role=='lector':
  assert await page.locator('#metadataSave').is_hidden()
  assert await page.locator('#metadataCopyReadOnly').is_visible()
  assert not errors,errors
  await page.close();return
 # Editar dos copias sin perder el borrador al alternar.
 if role=='propietario':
  await page.locator('#metadataCopySelect').select_option('22')
  assert await page.locator('[name=copy_ubicacion]').input_value()=='Dormitorio'
  await page.locator('[name=copy_ubicacion]').fill('Ático')
  await page.locator('[name=copy_notas]').fill('Ana editada')
  await page.locator('#metadataCopySelect').select_option('21')
  await page.locator('[name=copy_ubicacion]').fill('Biblioteca')
  await page.locator('[name=copy_estado_lectura]').select_option('leido')
  await page.locator('#metadataCopySelect').select_option('22')
  assert await page.locator('[name=copy_ubicacion]').input_value()=='Ático'
 else:
  # Miembro editor no puede alterar un ejemplar ajeno.
  await page.locator('#metadataCopySelect').select_option('21')
  assert await page.locator('[name=copy_notas]').is_disabled()
  assert await page.locator('#metadataDeleteCopy').is_hidden()
  await page.locator('#metadataCopySelect').select_option('22')
  await page.locator('[name=copy_notas]').fill('Ana editada')
 await page.locator('#metadataForm [name=descripcion]').fill('Resumen actualizado')
 await page.locator('#metadataSave').click()
 await page.wait_for_function("window.__sent.some(x=>x.action==='record_save')")
 data=await page.evaluate('window.__sent.find(x=>x.action==="record_save").data')
 assert data['descripcion']=='Resumen actualizado'
 assert len(data['ejemplares'])==(2 if role=='propietario' else 1), data
 if role=='editor':assert data['ejemplares'][0]['id']==22, data
 assert not errors, errors
 # Préstamo desde botón de ficha con selector de ejemplar.
 await buttons.nth(1).click()
 assert await page.locator('#loanDialog').is_visible()
 if role=='propietario':
  assert await page.locator('#loanCopySelect option').count()==2
  await page.locator('#loanCopySelect').select_option('22')
  assert await page.locator('#loanStartFields').is_hidden()
  await page.locator('#loanSubmit').click()
  await page.wait_for_function("window.__sent.some(x=>x.action==='loan_end')")
 else:
  assert await page.locator('#loanCopySelect option').count()==1
  assert await page.locator('#loanStartFields').is_hidden()
  await page.locator('#loanSubmit').click()
  await page.wait_for_function("window.__sent.some(x=>x.action==='loan_end')")
 assert not errors,errors
 print('OK',width,role,'tres botones, editor unificado, permisos, guardado y préstamo')
 await page.close()

async def main():
 async with async_playwright() as p:
  browser=await p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for width in [320,390,1150]:
   for role in ['propietario','editor','lector']:
    await run_test(browser,width,role)
  await browser.close()
if __name__=='__main__':asyncio.run(main())
