"""v0.2.59: advertencias, porcentajes y avisos del escáner con reloj simulado."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root
from features_0253_ui_test import EXTRAS

async def run(browser,width):
 page=await browser.new_page(viewport={'width':width,'height':850})
 errors=[]
 page.on('pageerror',lambda e:errors.append(str(e)))
 await page.clock.install()
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate(MOCK)
 await page.evaluate(EXTRAS)
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('#readingCountTotal').get_by_text('16').wait_for()
 assert await page.locator('#readingCountReadPct').inner_text()=='(43,8 % del total)'
 assert await page.locator('#readingCountPendingPct').inner_text()=='(43,8 % del total)'
 assert await page.locator('#readingStatusViz .reading-status-segment').count()==3
 assert await page.locator('#readingGenreChart .reading-pie-genre').count()==3
 assert 'Novela: 9' in await page.locator('#readingGenreChart .reading-pie-genre').first.inner_text()
 assert await page.locator('#readingOverview .reading-chart-heading .muted').count()==0
 await page.locator("#communityUpdatesClose").click()
 # Escáner: avisos temporizados sin cámara física.
 await page.evaluate("""() => {document.getElementById('scanArea').hidden=false;state.scanning=true;startCameraGuidance();}""")
 assert not await page.locator('#scanHint').inner_text()
 await page.clock.fast_forward(2100)
 assert 'enfocar el código' in await page.locator('#scanHint').inner_text()
 await page.clock.fast_forward(4100)
 assert 'Aumenta la luz' in await page.locator('#scanHint').inner_text()
 await page.clock.fast_forward(4100)
 assert 'ISBN 💀' in await page.locator('#scanHint').inner_text()
 await page.evaluate('stopCamera()')
 assert not await page.locator('#scanHint').inner_text()
 # El paso Guardar permite campos opcionales vacíos y muestra un aviso.
 await page.evaluate("""() => {
  const dialog=document.getElementById('bookDialog');dialog.showModal();
  state.bookMeta.manualNoIsbn=true;setAddWizardStep(2,false);
  document.getElementById('titulo').value='Mi libro de prueba';
  document.getElementById('autores').value='';document.getElementById('editorial').value='';
  document.getElementById('anio_publicacion').value='';document.getElementById('paginas').value='';
  state.coverChoiceAdd=null;state.bookMeta.portada_url='';
 }""")
 await page.locator('#addReviewNext').click()
 assert await page.locator('#addStepSave').is_visible()
 warning=await page.locator('#addMissingFieldsWarning').inner_text()
 for word in ['autor','editorial','año de edición','número de páginas','portada','Puedes continuar']:
  assert word in warning,(word,warning)
 assert '255, 252, 245' in await page.locator('#addStepSave .genre-editor').evaluate('(el)=>getComputedStyle(el).backgroundColor')
 await page.locator('#addMissingFieldsWarning button').click()
 assert await page.locator('#addStepReview').is_visible()
 assert 'Copiar dirección de imagen' in await page.locator('.cover-google-help').inner_text()
 widthdoc=await page.evaluate('({doc:document.documentElement.scrollWidth,viewport:document.documentElement.clientWidth})')
 assert widthdoc['doc'] <= widthdoc['viewport']+1,(width,widthdoc)
 if width==390:
  await page.locator('#bookDialog').screenshot(path='/tmp/BibliotecAPP_v0_2_59_alta_390.png')
  await page.evaluate("document.getElementById('bookDialog').close()")
  await page.locator('#readingOverview').screenshot(path='/tmp/BibliotecAPP_v0_2_59_resumen_390.png')
 assert not errors,errors
 print('PASS 0.2.59',width)
 await page.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for w in (320,390,1180):await run(browser,w)
  finally:await browser.close()

if __name__=='__main__':asyncio.run(main())
