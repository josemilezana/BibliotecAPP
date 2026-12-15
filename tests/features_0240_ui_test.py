"""v0.2.40: comportamiento por defecto del filtro comunitario y navegación fija de borde a borde."""
import asyncio
from pathlib import Path
from playwright.async_api import async_playwright
from features_0239_ui_test import MOCK, html, root, EXTRAS

async def test(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK)
 await p.evaluate(EXTRAS)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 nav=p.locator('#bottomNav')
 await nav.wait_for(state='visible')
 coords=await nav.evaluate('el=>({left:el.getBoundingClientRect().left,right:el.getBoundingClientRect().right,bottom:el.getBoundingClientRect().bottom,radius:getComputedStyle(el).borderBottomLeftRadius,position:getComputedStyle(el).position})')
 assert abs(coords['left'])<1,coords
 assert abs(coords['right']-width)<1,coords
 assert abs(coords['bottom']-850)<1,coords
 assert coords['radius']=='0px' and coords['position']=='fixed',coords
 assert await p.locator('#navCommunities svg').count()==1
 assert await p.locator('#navAccount svg').count()==1
 assert await p.locator('#navMailboxBadge').inner_text()=='2'
 await p.locator('#navCommunities').click()
 await p.locator('[data-open-community="7"]').click()
 await p.locator('.community-book').first.wait_for()
 # Own copy is excluded by default; request action for other owners retained.
 assert await p.locator('#communityHideOwn').get_attribute('aria-pressed')=='true'
 assert await p.locator('[data-community-copy="303"]').count()==0
 assert await p.locator('.community-contribution').count()==3
 assert await p.locator('.community-request-btn').count()==3
 assert (await p.evaluate("window.__calls.filter(c=>c.a==='community_catalog').slice(-1)[0].url")).find('ocultar_propios=1')>=0
 # Can show own books manually.
 await p.locator('#toggleCommunityFilters').click()
 await p.locator('#communityHideOwn').click()
 assert await p.locator('#communityHideOwn').get_attribute('aria-pressed')=='false'
 assert await p.locator('[data-community-copy="303"]').count()==1
 # Entering a community resets hideOwn to the requested default.
 await p.locator('#communityBack').click()
 await p.locator('[data-open-community="7"]').click()
 assert await p.locator('#communityHideOwn').get_attribute('aria-pressed')=='true'
 assert await p.locator('[data-community-copy="303"]').count()==0
 # Clear filters restores default, so does not unexpectedly show own books.
 if not await p.locator('#communityHideOwn').is_visible():await p.locator('#toggleCommunityFilters').click()
 await p.locator('#communityHideOwn').click()
 assert await p.locator('[data-community-copy="303"]').count()==1
 await p.locator('#communityClearFiltersAdvanced').click()
 assert await p.locator('[data-community-copy="303"]').count()==0
 assert await p.locator('#communityHideOwn').get_attribute('aria-pressed')=='true'
 dims=await p.evaluate('({screen:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['screen']+2,(width,dims)
 assert not errors, errors
 print('PASS v0.2.40',width, 'community default + nav full width + badge + retained requests')
 await p.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):await test(browser,width)
  finally:await browser.close()

if __name__=='__main__':asyncio.run(main())
