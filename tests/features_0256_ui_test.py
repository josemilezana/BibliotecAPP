"""v0.2.56: community overview, pie chart, default exclusions, filters, hide/restore. Mock API only."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root

OVERVIEW = r'''()=>{
 const parent=window.fetch;
 window.__communityOverviewCalls=[];
 const names=[['Novela','#387F5A'],['Ensayo','#5273AE'],['Poesía','#9A5AA8'],['Cómic','#C37B33'],['Cuentos','#B67B50'],['Teatro','#9172B5'],['Infantil','#2D94A0'],['Otro','#697781'],['Sin género','#859188']];
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid');const a=u.searchParams.get('action');
  if(a==='reading_overview')return {ok:true,status:200,json:async()=>({ok:true,total:16,leidos:7,leyendo:2,pendientes:7,generos:names.map(([nombre,color],i)=>({nombre,color,cantidad:i+1}))})};
  if(a==='community_updates')return {ok:true,status:200,json:async()=>({ok:true,total:0,items:[]})};
  if(a==='global_overview'){
   const hide=u.searchParams.get('ocultar_propios')==='1';window.__communityOverviewCalls.push(hide);
   const v=hide?{titulos:13,ejemplares:18,usuarios:5}:{titulos:19,ejemplares:27,usuarios:6};
   return {ok:true,status:200,json:async()=>({ok:true,...v,generos:names.map(([nombre,color],i)=>({nombre,color,cantidad:hide?([3,3,3,2,2,2,1,1,1][i]):([4,4,4,3,3,3,2,2,2][i])}))})};
  }
  if(a==='global_genres')return {ok:true,status:200,json:async()=>({ok:true,genres:names.map(([nombre,color])=>({nombre,color}))})};
  if(a==='global_catalog')return {ok:true,status:200,json:async()=>({ok:true,items:[],total:0,page:1,pages:1})};
  return parent(url,opts);
 };
}'''

async def run(browser, width):
 p=await browser.new_page(viewport={'width':width,'height':880})
 errors=[];p.on('pageerror',lambda error:errors.append(str(error)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 await p.evaluate(OVERVIEW)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for(timeout=15000)
 await p.locator('#navCommunities').click()
 await p.locator('#communityCountCopies').get_by_text('18').wait_for(timeout=15000)
 assert await p.locator('#communityCountTitles').inner_text()=='13'
 assert await p.locator('#communityCountUsers').inner_text()=='5'
 assert await p.locator('#communityGenreChart .reading-pie-legend-item').count()==9
 assert await p.locator('#readingGenreChart .reading-pie-legend-item').count()==9
 assert 'Otros géneros' not in await p.locator('#communityGenreChart').inner_text()
 assert await p.evaluate('window.__communityOverviewCalls[0]') is True
 pie=await p.locator('#communityGenreChart .reading-pie').bounding_box()
 legend=await p.locator('#communityGenreChart .reading-pie-legend').bounding_box()
 assert pie and legend and pie['x']<legend['x'], (pie,legend)
 if width==390:await p.screenshot(path='/tmp/BibliotecAPP_v0_2_56_comunidad_movil.png')
 await p.locator('#communityOverviewClose').click()
 assert await p.locator('#communityOverview').is_hidden()
 assert await p.locator('#communityOverviewRestore').is_visible()
 await p.locator('#communityOverviewRestore').click()
 assert await p.locator('#communityOverview').is_visible()
 await p.locator('#globalToggleFilters').click()
 await p.locator('#globalHideOwn').click()
 await p.locator('#communityCountCopies').get_by_text('27').wait_for(timeout=15000)
 assert await p.locator('#communityCountTitles').inner_text()=='19'
 assert await p.locator('#communityCountUsers').inner_text()=='6'
 assert await p.evaluate('window.__communityOverviewCalls.includes(false)')
 # Text filter must not alter global summary.
 calls=await p.evaluate('window.__communityOverviewCalls.length')
 await p.locator('#globalSearch').fill('quijote')
 await p.wait_for_timeout(350)
 assert await p.evaluate('window.__communityOverviewCalls.length')==calls
 assert await p.locator('#communityCountCopies').inner_text()=='27'
 # Restore default community filter and default community stats.
 await p.locator('#globalClearFiltersAdvanced').click()
 await p.locator('#communityCountCopies').get_by_text('18').wait_for(timeout=15000)
 await p.locator('#communityOverviewClose').click()
 await p.locator('#navBooks').click()
 await p.locator('#navCommunities').click()
 assert await p.locator('#communityOverview').is_hidden()
 await p.locator('#communityOverviewRestore').click()
 await p.locator('#communityCountCopies').get_by_text('18').wait_for(timeout=15000)
 widths=await p.evaluate('({doc:document.documentElement.scrollWidth,view:document.documentElement.clientWidth})')
 assert widths['doc']<=widths['view']+2,(width,widths)
 assert not errors,errors
 print('PASS 0.2.56',width,'px; community metrics, pie, colors, hide/restore, filter sync')
 await p.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for w in [320,390,1180]:await run(browser,w)
  finally:await browser.close()
if __name__=='__main__':asyncio.run(main())
