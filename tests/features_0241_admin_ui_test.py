"""v0.2.41: Administración conserva el diálogo de cuenta para otros usuarios."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK,html,root

EXTRA='''()=>{
 const orig=window.fetch;
 window.fetch=async(url,opts={})=>{
 const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');
 let v=null;
 if(a==='admin_users')v={ok:true,users:[{id:1,nombre:'Test',email:'test@example.org',email_verificado_en:'2026-01-01',bibliotecas_propias:1,ejemplares:2},{id:2,nombre:'Otra persona',email:'otro@example.org',email_verificado_en:'2026-01-01',bibliotecas_propias:0,ejemplares:0}]};
 if(a==='account_info')v={ok:true,account:{id:Number(u.searchParams.get('usuario_id'))||1,nombre:'Otra persona',email:'otro@example.org',email_verificado_en:'2026-01-01',bibliotecas_propias:[],membresias:1,ejemplares:0,prestamos_activos:0}};
 if(a==='reader_profile')v={ok:true,lector:{nivel:0,nombre:'Curioso',compartidos:0,faltan:0,siguiente:1},tiene_avatar:false};
 if(a==='notification_settings')v={ok:true,avisos_email_mensajes:true,newsletter_actualizaciones:true};
 if(v!==null)return {ok:true,status:200,json:async()=>v};
 return orig(url,opts);
 }
}'''
async def main():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  p=await b.new_page(viewport={'width':390,'height':800})
  errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
  await p.set_content(html);await p.add_style_tag(content=(root/'assets/style.css').read_text())
  await p.evaluate(MOCK);await p.evaluate(EXTRA);await p.add_script_tag(content=(root/'assets/app.js').read_text())
  await p.locator('.book-card').first.wait_for()
  await p.locator('#adminUsersBtn').evaluate('(e)=>e.hidden=false')
  await p.locator('#navAccount').click()
  assert await p.locator('#accountDialog').is_visible()
  await p.locator('#adminUsersBtn').click()
  assert await p.locator('#adminUsersDialog').evaluate('(e)=>e.matches(":modal")')
  await p.locator('[data-user-details="2"]').click()
  assert await p.locator('#accountDialog').evaluate('(e)=>e.matches(":modal")')
  assert await p.locator('#accountDialog').is_visible()
  await p.locator('#accountDialog [data-close="accountDialog"]').click()
  assert await p.locator('#accountDialog').is_hidden()
  assert await p.locator('#adminUsersDialog').is_visible()
  assert not errors,errors
  await b.close()
  print('PASS v0.2.41: administración de otros usuarios conserva modal seguro')
if __name__=='__main__':asyncio.run(main())
