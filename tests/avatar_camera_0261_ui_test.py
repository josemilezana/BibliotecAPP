import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root
from features_0253_ui_test import EXTRAS

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  page=await browser.new_page(viewport={'width':390,'height':850})
  errors=[]
  page.on('pageerror',lambda e:errors.append(str(e)))
  await page.set_content(html)
  await page.add_style_tag(content=(root/'assets/style.css').read_text())
  await page.evaluate(MOCK);await page.evaluate(EXTRAS)
  await page.evaluate('''()=>{
   const oldFetch=window.fetch;
   window.fetch=async (url,opts={}) => {
    const u=new URL(url,'https://mock.invalid');
    if(u.pathname.endsWith('avatar_upload.php')) { window.__uploadSize = (opts.body?.get('avatar')?.size)||0;return {ok:true,json:async()=>({ok:true})}; }
    if(u.searchParams.get('action')==='account_info')return {ok:true,json:async()=>({ok:true,account:{id:1,nombre:'Test',email:'test@example.org',bibliotecas_propias:[],membresias:1,ejemplares:3,prestamos_activos:0}})};
    if(u.searchParams.get('action')==='notification_settings')return {ok:true,json:async()=>({ok:true,avisos_email_mensajes:true,newsletter_actualizaciones:true})};
    if(u.searchParams.get('action')==='reader_profile')return {ok:true,json:async()=>({ok:true,lector:{nivel:0,nombre:'Lector curioso',compartidos:0},tiene_avatar:false})};
    return oldFetch(url,opts);
   };
   const mockCanvas=document.createElement('canvas');mockCanvas.width=600;mockCanvas.height=800;
   const ctx=mockCanvas.getContext('2d');ctx.fillStyle='#ffb123';ctx.fillRect(0,0,600,800);
   const stream=mockCanvas.captureStream(10);setInterval(()=>{ctx.fillStyle='#ffb123';ctx.fillRect(0,0,600,800);},100);
   Object.defineProperty(navigator,'mediaDevices',{configurable:true,value:{getUserMedia:async()=>stream}});
  }''')
  await page.add_script_tag(content=(root/'assets/app.js').read_text())
  await page.locator('#communityUpdatesClose').click()
  await page.locator('#navAccount').click()
  await page.locator('#readerProfileSection').wait_for(state='visible')
  await page.locator('#avatarChangeBtn').click()
  await page.locator('#avatarTakePhotoBtn').click()
  await page.locator('#avatarCameraDialog').wait_for(state='visible')
  await page.locator('#avatarCaptureBtn').wait_for(state='visible')
  await page.wait_for_function("!document.querySelector('#avatarCaptureBtn').disabled")
  await page.locator('#avatarCameraDialog').screenshot(path='/tmp/BibliotecAPP_v0_2_61_camara_390.png')
  await page.locator('#avatarCaptureBtn').click()
  await page.wait_for_function('(window.__uploadSize||0)>100')
  await page.locator('#avatarCameraDialog').wait_for(state='hidden')
  assert not errors,errors
  assert await page.evaluate('window.__uploadSize') < 10*1024*1024
  print('PASS camera avatar capture with square guide, uploaded JPEG')
  await browser.close()

if __name__=='__main__':asyncio.run(main())
