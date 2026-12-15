"""v0.2.44 · Alta ISBN validado + préstamos centralizados, Chromium con API simulada."""
import asyncio
from pathlib import Path
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK,html,root
from features_0239_ui_test import EXTRAS as COMMUNITY_EXTRAS
from features_0241_ui_test import EXTRAS as SECTION_EXTRAS

LOANS_MOCK=r'''()=>{
 window.confirm=()=>true;
 window.__loans=[
  {id:501,ejemplar_id:42,biblioteca_id:2,edicion_id:12,titulo:'Libro que venció',portada_url:'',prestado_a:'Ana',fecha_prestamo:'2026-09-01',fecha_prevista:'2026-10-01',fecha_devolucion:null,vencido:'1',biblioteca_nombre:'Amigos'},
  {id:502,ejemplar_id:21,biblioteca_id:1,edicion_id:11,titulo:'Libro en plazo',portada_url:'',prestado_a:'Luis',fecha_prestamo:'2026-11-01',fecha_prevista:'2027-01-02',fecha_devolucion:null,vencido:'0',biblioteca_nombre:'Casa'},
  {id:503,ejemplar_id:33,biblioteca_id:1,edicion_id:12,titulo:'Libro devuelto',portada_url:'',prestado_a:'Carmen',fecha_prestamo:'2026-08-01',fecha_prevista:'2026-09-01',fecha_devolucion:'2026-08-20',vencido:'0',biblioteca_nombre:'Casa'}
 ];
 const old=window.fetch;
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action'),data=opts.body?JSON.parse(opts.body):null;
  if(a==='loans_overview'){
   const active=window.__loans.filter(x=>!x.fecha_devolucion),hist=window.__loans.filter(x=>!!x.fecha_devolucion);
   const tab=u.searchParams.get('estado')||'active',items=tab==='history'?hist:active;
   window.__calls.push({a,params:Object.fromEntries(u.searchParams)});
   return {ok:true,status:200,json:async()=>({ok:true,counts:{active:active.length,overdue:active.filter(x=>Number(x.vencido)===1).length,history:hist.length},items,total:items.length,page:1,pages:1})};
  }
  if(a==='loan_end'){
   window.__calls.push({a,data,params:Object.fromEntries(u.searchParams)});
   const item=window.__loans.find(x=>x.ejemplar_id===data.id && x.biblioteca_id===Number(u.searchParams.get('biblioteca_id')));
   if(!item)return {ok:false,status:404,json:async()=>({ok:false,error:'Ejemplar no encontrado'})};
   item.fecha_devolucion='2026-11-11';item.vencido='0';
   return {ok:true,status:200,json:async()=>({ok:true})};
  }
  return old(url,opts);
 };
}'''

async def run(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':840})
 errors=[];p.on('pageerror',lambda error:errors.append(str(error)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK);await p.evaluate(COMMUNITY_EXTRAS);await p.evaluate(SECTION_EXTRAS);await p.evaluate(LOANS_MOCK)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for()
 # El ISBN, tanto introducido como escaneado, habilita el avance únicamente si es válido.
 await p.locator('#navAddBook').click()
 assert await p.locator('#addIdentifyNext').is_hidden()
 await p.locator('#isbn').fill('9788433948091')
 assert await p.locator('#addIdentifyNext').is_hidden()
 await p.locator('#isbn').fill('9788433948090')
 assert await p.locator('#addIdentifyNext').is_visible()
 await p.locator('#addIdentifyNext').click()
 assert await p.locator('#addStepReview').is_visible()
 await p.locator('#addReviewBack').click()
 await p.locator('#isbn').fill('')
 assert await p.locator('#addIdentifyNext').is_hidden()
 await p.locator('#addWithoutIsbn').click()
 assert await p.locator('#addStepReview').is_visible()
 # El acceso a préstamos queda dentro de Cuenta y conserva barra inferior.
 await p.locator('#navAccount').click()
 assert await p.locator('#accountLoansBtn').is_visible()
 await p.locator('#accountLoansBtn').click()
 assert await p.locator('#loansPanel').is_visible()
 assert await p.locator('#bottomNav').is_visible()
 assert await p.locator('#navAccount').get_attribute('aria-current')=='page'
 assert await p.locator('#loansPanel').evaluate('(el)=>el.open&&!el.matches(":modal")')
 await p.locator('.loan-record').first.wait_for()
 assert await p.locator('#loansActiveCount').inner_text()=='2'
 assert await p.locator('#loansOverdueCount').inner_text()=='1'
 assert await p.locator('#loansHistoryCount').inner_text()=='1'
 assert await p.locator('.loan-record').count()==2
 first=p.locator('.loan-record').first
 assert 'Vencido' in await first.inner_text()
 second=p.locator('.loan-record').nth(1)
 assert 'En préstamo' in await second.inner_text() and 'Vencido' not in await second.inner_text()
 # Devolver desde otro ámbito: el cliente debe enviar biblioteca_id de ese ejemplar.
 await first.locator('button[data-return-loan]').click()
 await p.wait_for_function('window.__calls.some(c=>c.a==="loan_end")')
 sent=await p.evaluate('window.__calls.filter(c=>c.a==="loan_end").at(-1)')
 assert sent['data']=={'id':42},sent
 assert sent['params']['biblioteca_id']=='2',sent
 await p.wait_for_function('document.querySelector("#loansActiveCount").textContent==="1"')
 assert await p.locator('.loan-record').count()==1
 await p.locator('#loansTabHistory').click()
 assert await p.locator('.loan-record').count()==2
 assert await p.locator('.loan-record [data-return-loan]').count()==0
 await p.locator('#loansBack').click()
 assert await p.locator('#accountDialog').is_visible()
 assert await p.locator('#bottomNav').is_visible()
 dims=await p.evaluate('({visible:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['visible']+2,(width,dims)
 assert not errors,errors
 if width in [390,1180]:
  await p.locator('#accountLoansBtn').click()
  await p.screenshot(path=f'/tmp/panel_loans_{width}.png',full_page=False)
 print('PASS 0.2.44',width,'px: ISBN/alta manual, préstamos, devoluciones multi-biblioteca, responsive')
 await p.close()

async def main():
 async with async_playwright() as pw:
  b=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):await run(b,width)
  finally:await b.close()

if __name__=='__main__':asyncio.run(main())
