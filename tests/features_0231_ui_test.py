"""UI v0.2.31 with mocked API (sin MySQL ni SMTP reales)."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)

async def test(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate('''()=>{
  window.BIBLIOTECA_CSRF='abc';window.confirm=()=>true;
  window.__genres=['Novela','Ensayo','Poesía','Cómic','Cuentos','Teatro','Infantil','Otro'].map((nombre,i)=>({id:i+1,nombre,color:'#5273AE'}));
  window.__copy={id:22,edicion_id:14,propietario_usuario_id:2,propietario_nombre:'Usuario de prueba',registrado_por_nombre:'Usuario de prueba',estado_lectura:'pendiente',notas:'',ubicacion:'Salón',prestamo_id:null};
  window.__book={edicion_id:14,titulo:'Libro de prueba',autores:'Autora',isbn13:'9788433948090',editorial:'Editorial',anio_publicacion:'2026',paginas:250,portada_url:'',valoracion_personal:null,num_ejemplares:1,generos:[window.__genres[0]],ejemplares:[window.__copy],valoraciones:{}};
  window.__preferences={avisos_email_mensajes:true,newsletter_actualizaciones:true};window.__calls=[];
  Object.defineProperty(window,'localStorage',{configurable:true,value:{getItem:()=>null,setItem:()=>{}}});
  window.fetch=async(url,opts={})=>{
   const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action'),body=opts.body?JSON.parse(opts.body):null;
   window.__calls.push({a,body});let v={ok:true};
   if(a==='me')v={ok:true,user:{id:2,nombre:'Usuario de prueba',email:'test@example.org'},es_admin_usuarios:false};
   if(a==='libraries')v={ok:true,libraries:[{id:9,nombre:'Privada',rol:'propietario',propietario_id:2}]};
   if(a==='members')v={ok:true,members:[{id:2,nombre:'Usuario de prueba',rol:'propietario'}]};
   if(a==='genres')v={ok:true,genres:window.__genres};
   if(a==='list')v={ok:true,items:[window.__book],total:1,page:1,pages:1};
   if(a==='personal_rating_set'){
     window.__book.valoracion_personal=body.valoracion_personal;
     if(body.valoracion_personal)window.__copy.estado_lectura='leido';
     v={ok:true,valoracion_personal:body.valoracion_personal};
   }
   if(a==='notification_settings')v={ok:true,...window.__preferences};
   if(a==='notification_settings_set'){window.__preferences=body;v={ok:true,...window.__preferences};}
   if(a==='account_info')v={ok:true,account:{id:2,nombre:'Usuario de prueba',email:'test@example.org',email_verificado_en:'2026-01-01',bibliotecas_propias:[],membresias:1,ejemplares:1,prestamos_activos:0}};
   if(a==='reader_profile')v={ok:true,profile:{nivel:0}};
   if(a==='mailbox_unread')v={ok:true,unread:0};
   return {ok:true,status:200,json:async()=>v};
  };
 }''')
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for(timeout=5000)
 assert await p.locator('#genrePickerAdd [data-pick-genre]').count()==8
 assert await p.locator('[data-add-genre]').count()==0
 assert await p.locator('[data-action="rate-book"]').count()>0
 await p.locator('[data-action="rate-book"][data-value="3.5"]').first.click()
 await p.wait_for_function('window.__calls.some(v=>v.a==="personal_rating_set")')
 await p.locator('select.quick-reading-select.reading-leido').wait_for(timeout=5000)
 assert await p.locator('.reading-leido').count()>=1
 await p.locator('#myAccountBtn').click()
 await p.locator('#accountDialog[open]').wait_for(timeout=5000)
 assert await p.locator('#emailNoticeOptIn').is_checked()
 assert await p.locator('#newsletterOptIn').is_checked()
 await p.locator('#newsletterOptIn').uncheck()
 await p.locator('#emailNoticeSave').click()
 await p.wait_for_function('window.__calls.some(v=>v.a==="notification_settings_set")')
 last=await p.evaluate('window.__calls.filter(v=>v.a==="notification_settings_set").at(-1).body')
 assert last=={'avisos_email_mensajes':True,'newsletter_actualizaciones':False},last
 assert not errors,errors
 await p.close()

async def main():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(headless=True,executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):
    await test(b,width)
    print('PASS Chromium',width)
  finally:await b.close()
if __name__=='__main__':asyncio.run(main())
