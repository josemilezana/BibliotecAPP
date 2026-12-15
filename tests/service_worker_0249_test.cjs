/* Prueba lógica sin red: el service worker jamás intercepta contenido privado. */
'use strict';
const fs=require('fs'),vm=require('vm'),assert=require('assert');
const src=fs.readFileSync(require('path').join(__dirname,'../public/service-worker.js'),'utf8');
const origin='https://biblioteca.example.org';
const scope=origin+'/';const handlers={};
const store=new Map();
class Request {
 constructor(url,options={}){this.url=new URL(url,scope).href;this.method='GET';this.destination=options.destination||'';}
}
const caches={
 open:async name=>{
  if(!store.has(name))store.set(name,new Map());
  const data=store.get(name);
  return {add:async req=>{data.set(req.url,{ok:true,type:'basic',clone(){return this}})},put:async(req,res)=>{data.set(req.url,res)},match:async req=>data.get(req.url)};
 },
 keys:async()=>[...store.keys()],
 delete:async name=>store.delete(name)
};
const self={registration:{scope},location:{origin},addEventListener:(type,handler)=>{handlers[type]=handler},skipWaiting:async()=>{},clients:{claim:async()=>{}}};
const ctx={self,caches,Request,URL,Set,Promise,console,fetch:async()=>({ok:true,type:'basic',clone(){return this}})};
vm.runInNewContext(src,ctx,{filename:'service-worker.js'});
(async()=>{
 let install;handlers.install({waitUntil:p=>{install=p}});await install;
 let activate;handlers.activate({waitUntil:p=>{activate=p}});await activate;
 const paths=[...store.values()].flatMap(x=>[...x.keys()].map(url=>new URL(url).pathname));
 assert(paths.includes('/assets/app.js'));
 assert(!paths.some(p=>/api\.php|index\.php|avatar|newsletter|private/.test(p)));
 function intercept(path,destination,method='GET',otherOrigin=false){
  let result=false;
  handlers.fetch({request:{url:(otherOrigin?'https://external.test':origin)+path,destination,method},respondWith:()=>{result=true}});
  return result;
 }
 assert(intercept('/assets/app.js?v=0.2.49','script'));
 assert(intercept('/assets/style.css?v=0.2.49','style'));
 assert(intercept('/assets/pwa-icon-192.png','image'));
 assert(!intercept('/api.php?action=me',''));
 assert(!intercept('/index.php','document'));
 assert(!intercept('/','document'));
 assert(!intercept('/avatar.php?id=1','image'));
 assert(!intercept('/newsletter_unsubscribe.php','document'));
 assert(!intercept('/assets/app.js','script','POST'));
 assert(!intercept('/assets/app.js','script','GET',true));
 console.log('PASS v0.2.49 · service worker: caché pública; API/HTML/avatares excluidos');
})().catch(e=>{console.error(e);process.exit(1)});
