"""0.2.54: resumen plegable + aviso de nuevos títulos, API simulada sin BD."""
import asyncio
from pathlib import Path
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root

EXTRAS = r'''()=>{
 const parent=window.fetch;
 window.__ackCount=0;
 window.__updatesMode='some';
 window.__updatesFirst=true;
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),action=u.searchParams.get('action');
  if(action==='reading_overview'){
   window.__calls.push({a:action,library:u.searchParams.get('biblioteca_id')});
   const data={ok:true,total:16,leidos:7,leyendo:2,pendientes:7,generos:[{nombre:'Novela',cantidad:9},{nombre:'Ensayo',cantidad:5},{nombre:'Sin género',cantidad:2}]};
   return {ok:true,status:200,json:async()=>data};
  }
  if(action==='community_updates'){
   const items=window.__updatesMode==='some'?[{titulo:'Novedad A',portada:'https://example.org/cover1.jpg',autores:'Autora A',aportado_por:'Lector A'},{titulo:'Novedad B',portada:'',autores:'Autor B',aportado_por:'Lector B'}]:[];
   return {ok:true,status:200,json:async()=>({ok:true,total:items.length,items,primera_visita:window.__updatesFirst})};
  }
  if(action==='community_updates_ack'){
   window.__ackCount++;
   return {ok:true,status:200,json:async()=>({ok:true})};
  }
  return parent(url,opts);
 };
}'''

async def run(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 await p.evaluate(EXTRAS)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for(timeout=12000)
 await p.locator('#readingCountTotal').get_by_text('16').wait_for()
 assert await p.locator('#readingCountRead').inner_text()=='7'
 assert await p.locator('#readingCountCurrent').inner_text()=='2'
 assert await p.locator('#readingCountPending').inner_text()=='7'
 assert await p.locator('.reading-pie-legend-item').count()==3
 assert await p.evaluate("window.__calls.some(c=>c.a==='reading_overview'&&c.library==='1')")
 assert await p.locator('#communityUpdatesDialog').is_visible()
 assert await p.locator('.community-update-book').count()==2
 assert '2 libros nuevos' in await p.locator('#communityUpdatesTitle').inner_text()
 assert 'últimos 7 días' in await p.locator('#communityUpdatesIntro').inner_text()
 widthDoc=await p.evaluate('({document:document.documentElement.scrollWidth,view:document.documentElement.clientWidth})')
 assert widthDoc['document']<=widthDoc['view']+1, (width,widthDoc)
 if width==390: await p.screenshot(path='/tmp/biblio_053_dashboard_390.png')
 await p.locator('#communityUpdatesClose').click()
 await p.wait_for_function('window.__ackCount>=1')
 assert await p.locator('#communityUpdatesDialog').is_hidden()
 if width==390: await p.screenshot(path='/tmp/biblio_053_summary_390.png')
 await p.locator('#readingOverviewClose').click()
 assert await p.locator('#readingOverview').is_hidden()
 assert await p.locator('#readingOverviewRestore').is_visible()
 await p.locator('#readingOverviewRestore').click()
 assert await p.locator('#readingOverview').is_visible()
 await p.locator('#librarySelect').select_option('2')
 await p.locator('#readingCountTotal').get_by_text('16').wait_for()
 await p.locator('#librarySelect').select_option('1')
 await p.locator('#readingCountTotal').get_by_text('16').wait_for()
 assert not errors,errors
 print('PASS 0.2.54',width,'resumen, recuentos, gráficos, novedades, carrusel, cierre, cambio de biblioteca')
 await p.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for w in (320,390,1180):await run(browser,w)
  finally:await browser.close()
if __name__=='__main__':asyncio.run(main())
