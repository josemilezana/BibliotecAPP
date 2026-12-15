"""v0.2.27 – end-to-end mocked UI: community filters, catalogue cards, message request, inbox and reply."""
import asyncio,re
from pathlib import Path
from playwright.async_api import async_playwright
root=Path(__file__).resolve().parents[1]/'public'
html=re.sub(r'<\?(?:php|=).*?\?>','',(root/'index.php').read_text(),flags=re.S)
html=html.replace('window.BIBLIOTECA_CSRF=;', 'window.BIBLIOTECA_CSRF="abc";')
html=re.sub(r'<script defer src="https://unpkg.com/[^\"]+"></script>','',html)

async def test(browser,width):
 page=await browser.new_page(viewport={'width':width,'height':850})
 errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
 await page.set_content(html)
 await page.add_style_tag(content=(root/'assets/style.css').read_text())
 await page.evaluate('''()=>{
 window.BIBLIOTECA_CSRF='abc';window.calls=[];window.message={id:99,conversacion_id:8,autor_id:1,autor:'Julia',mensaje:'Hola, puedo prestártelo.',enviado_en:'2026-10-19 12:30:00'};
 window.messages=[window.message];window.showInbox=true;
 window.book={edicion_id:20,titulo:'Un mundo feliz',autores:'Aldous Huxley',isbn13:'9789999999999',portada:'',generos:[{nombre:'Novela',color:'#387F5A'},{nombre:'Distopía',color:'#9A5AA8'}],copias:[{ejemplar_id:71,propietario_id:1,aportado_por:'Julia',biblioteca:'Casa Julia',disponible:true},{ejemplar_id:73,propietario_id:2,aportado_por:'Tú',biblioteca:'Casa propia',disponible:true}]};
 window.fetch=async(url,opts={})=>{
  const u=new URL(url,'https://mock.invalid'),a=u.searchParams.get('action'),body=opts.body?JSON.parse(opts.body):{};window.calls.push({a,body,url:u.href});let v={ok:true};
  if(a==='me')v={ok:true,user:{id:2,nombre:'Pedro',email:'pedro@example.com'}};
  if(a==='libraries')v={ok:true,libraries:[{id:22,nombre:'Mi casa',rol:'propietario',propietario_id:2}]};
  if(a==='members')v={ok:true,members:[{id:2,nombre:'Pedro',rol:'propietario'}]};
  if(a==='genres')v={ok:true,genres:[]};
  if(a==='list')v={ok:true,items:[],total:0,page:1,pages:1};
  if(a==='community_list')v={ok:true,communities:[{id:30,nombre:'Vecindario',administrador_id:1,descripcion:'Entre vecinos',biblioteca_id:22,usuario_id:2,biblioteca_nombre:'Mi casa',miembros:2,copias:2}],owned_libraries:[{id:22,nombre:'Mi casa'}]};
  if(a==='community_members')v={ok:true,members:[{usuario_id:1,nombre:'Julia',biblioteca_nombre:'Casa Julia',es_admin:1},{usuario_id:2,nombre:'Pedro',biblioteca_nombre:'Mi casa',es_admin:0}]};
  if(a==='community_genres')v={ok:true,genres:[{nombre:'Novela',color:'#387F5A'},{nombre:'Distopía',color:'#9A5AA8'}]};
  if(a==='community_catalog')v={ok:true,items:[window.book],total:1,page:1,pages:1};
  if(a==='mailbox_unread')v={ok:true,unread:window.messages.filter(x=>x.autor_id!==2).length};
  if(a==='mailbox_list')v={ok:true,items:window.showInbox?[{id:8,comunidad_id:30,comunidad:'Vecindario',libro:'Un mundo feliz',interlocutor:'Julia',actualizado_en:'2026-10-19 12:30:00',no_leidos:1,ultimo_mensaje:'Hola, puedo prestártelo.'}]:[],total:window.showInbox?1:0,page:1,pages:1};
  if(a==='mailbox_thread')v={ok:true,conversation:{id:8,solicitante_id:2,propietario_id:1,comunidad:'Vecindario',libro:'Un mundo feliz',solicitante:'Pedro',propietario:'Julia',puede_responder:true},messages:window.messages};
  if(a==='mailbox_send'){
   window.messages.push({id:window.messages.length+100,autor_id:2,autor:'Pedro',mensaje:body.mensaje,enviado_en:'2026-10-19 13:00:00'});
   v={ok:true,conversacion_id:8};
  }
  return{ok:true,status:200,json:async()=>v};
 };
}''')
 await page.add_script_tag(content=(root/'assets/app.js').read_text())
 await page.locator('#communitiesBtn').click()
 await page.locator('[data-open-community="30"]').click()
 await page.locator('.community-book').wait_for()
 assert await page.locator('.community-book .card-cover').count()==1
 assert '9789999999999' in await page.locator('.community-book .card-isbn').inner_text()
 assert await page.locator('.community-book .genre-chip').count()==2
 assert await page.locator('#communityCatalog [data-request-copy]').count()==1
 assert 'Julia' in await page.locator('.community-book').inner_text()
 # The same genre filter can select multiple independent names and combines with availability and sort.
 await page.locator('[data-community-genre="Novela"]').click()
 await page.locator('[data-community-genre="Distopía"]').click()
 await page.locator('[data-community-availability="disponible"]').click()
 await page.locator('#communitySort').select_option('author')
 await page.locator('#communitySearch').fill('mundo')
 await page.wait_for_timeout(350)
 params=await page.evaluate("window.calls.filter(x=>x.a==='community_catalog').at(-1).url")
 assert 'generos_json=' in params and 'disponibilidad=disponible' in params and 'orden=author' in params and 'q=mundo' in params,params
 await page.locator('#communityClearFilters').click()
 assert await page.locator('#communitySearch').input_value()==''
 assert await page.locator('.community-book .genre-chip').count()==2
 # Sending a free-form request from the shared copy, not the user's copy.
 await page.locator('#communityCatalog [data-request-copy]').click()
 assert 'Julia' in await page.locator('#messageComposeInfo').inner_text()
 await page.locator('#messageComposeForm textarea').fill('¿Me lo puedes prestar la próxima semana?')
 await page.locator('#messageComposeForm [type=submit]').click()
 await page.locator('#mailboxDialog').wait_for(state='visible')
 calls=await page.evaluate('window.calls.filter(x=>x.a===\'mailbox_send\')')
 assert calls[-1]['body']=={'comunidad_id':30,'ejemplar_id':71,'mensaje':'¿Me lo puedes prestar la próxima semana?'},calls
 assert 'Un mundo feliz' in await page.locator('#mailboxThreadTitle').inner_text()
 await page.locator('#mailboxReplyForm textarea').fill('Muchas gracias, Julia. <script>alert(1)</script>')
 await page.locator('#mailboxReplyForm [type=submit]').click()
 calls=await page.evaluate('window.calls.filter(x=>x.a===\'mailbox_send\')')
 assert calls[-1]['body']=={'conversacion_id':8,'mensaje':'Muchas gracias, Julia. <script>alert(1)</script>'},calls
 assert await page.locator('#mailboxMessages script').count()==0
 assert '&lt;script&gt;' in await page.locator('#mailboxMessages').inner_html()
 dims=await page.evaluate('({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth})')
 assert dims['scroll']<=dims['width']+2,('Horizontal overflow',width,dims)
 assert not errors,errors
 print('OK',width,'community filters, card, request, inbox, reply, output escaping')
 await page.close()

async def main():
 async with async_playwright() as p:
  browser=await p.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
  for width in (320,390,1180):await test(browser,width)
  await browser.close()
if __name__=='__main__':asyncio.run(main())
