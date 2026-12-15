"""v0.2.46 · Amistades y comunidad privada. API simulada; no MySQL ni correos."""
import asyncio
from playwright.async_api import async_playwright
from features_0235_ui_test import MOCK, html, root
from features_0238_ui_test import EXTRAS as ACCOUNT_EXTRAS

FRIENDS_MOCK=r'''()=>{
 const previous=window.fetch;
 window.__friends=[{id:2,nombre:'Ana Lectora',amistad_id:11}];
 window.__incoming=[{id:3,nombre:'Luis Pérez',amistad_id:12}];
 window.__outgoing=[];
 window.__search=[{id:4,nombre:'María García',estado:'sin_relacion'}];
 window.__friendCalls=[];
 const response=v=>({ok:true,status:200,json:async()=>({ok:true,...v})});
 window.fetch=async (url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action');
  const body=opts.body?JSON.parse(opts.body):{};
  if(!a?.startsWith('friend_'))return previous(url,opts);
  window.__friendCalls.push({a,body});
  if(a==='friend_list')return response({friends:window.__friends,incoming:window.__incoming,outgoing:window.__outgoing});
  if(a==='friend_search')return response({results:window.__search});
  if(a==='friend_catalog'){
   let items=[{ejemplar_id:44,edicion_id:77,amigo_id:2,amigo_nombre:'Ana Lectora',titulo:'Libro compartido',autores:'Autor Ejemplo',isbn13:'9788433948090',editorial:'Editorial',portada_url:'',valoracion:4.5,disponible:true}];
   if(!window.__friends.length)items=[];
   return response({items,page:1,has_more:false});
  }
  if(a==='friend_request')window.__search=[{id:4,nombre:'María García',estado:'enviada'}];
  if(a==='friend_accept'){window.__friends.push({id:3,nombre:'Luis Pérez',amistad_id:12});window.__incoming=[];}
  if(a==='friend_remove')window.__friends=window.__friends.filter(x=>x.amistad_id!==body.amistad_id);
  return response({message:'Operación realizada.'});
 };
}'''

async def run(browser,width):
 p=await browser.new_page(viewport={'width':width,'height':900})
 errors=[];p.on('pageerror',lambda e:errors.append(str(e)))
 p.on('dialog',lambda d: asyncio.create_task(d.accept()))
 await p.set_content(html)
 await p.add_style_tag(content=(root/'assets/style.css').read_text())
 await p.evaluate(MOCK);await p.evaluate(ACCOUNT_EXTRAS);await p.evaluate(FRIENDS_MOCK)
 await p.add_script_tag(content=(root/'assets/app.js').read_text())
 await p.locator('.book-card').first.wait_for()
 await p.locator('#navCommunities').click()
 await p.locator('#friendsDialogTitle').wait_for(state='visible')
 await p.locator('.friend-book').first.wait_for()
 assert await p.locator('#navCommunities .bottom-nav-label').inner_text()=='Amigos'
 assert 'COMUNIDAD DE AMIGOS' in await p.locator('#friendsDialogTitle').inner_text()
 assert await p.locator('#bottomNav').is_visible()
 assert await p.locator('.friend-book').count()==1
 assert '4,5' in await p.locator('.friend-book').first.inner_text()
 assert 'test@example.org' not in await p.locator('#friendsDialog').inner_text()
 info=await p.evaluate('({w:document.documentElement.clientWidth,s:document.documentElement.scrollWidth})')
 assert info['s']<=info['w']+1,(width,info)
 await p.locator('#friendsTabPeople').click()
 assert await p.locator('#friendsPeopleList .friend-person').count()==1
 await p.locator('#friendsUserSearch').fill('Mar')
 await p.locator('#friendsUserResults [data-friend-action="send"]').wait_for()
 await p.locator('#friendsUserResults [data-friend-action="send"]').click()
 assert await p.evaluate('window.__friendCalls.some(x=>x.a==="friend_request"&&x.body.usuario_id===4)')
 await p.locator('#friendsTabRequests').click()
 assert await p.locator('#friendsReceivedList .friend-person').count()==1
 await p.locator('#friendsReceivedList [data-friend-action="accept"]').click()
 await p.locator('#friendsTabPeople').click()
 assert await p.locator('#friendsPeopleList .friend-person').count()==2
 await p.locator('#friendsPeopleList [data-friend-action="remove"]').first.click()
 assert await p.locator('#friendsPeopleList .friend-person').count()==1
 await p.locator('#navAccount').click()
 assert await p.locator('#accountFriendsBtn').is_visible()
 assert await p.locator('#legacyCommunitiesBtn').is_visible()
 assert not errors,errors
 print('PASS friends 0.2.46',width)
 await p.close()

async def main():
 async with async_playwright() as pw:
  browser=await pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  try:
   for width in (320,390,1180):await run(browser,width)
  finally:await browser.close()
if __name__=='__main__':asyncio.run(main())
