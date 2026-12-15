'use strict';
const $ = id => document.getElementById(id);
// v0.2.52: instalación desde acceso con guía adaptada a cada navegador.
let pwaDeferredPrompt = null;
let pwaInstallBusy = false;
let pwaInstallDismissed = (()=>{try{return sessionStorage.getItem('bibliotecapp_pwa_dismissed')==='1';}catch{return false;}})();
function pwaIsStandalone(){return (window.matchMedia?.('(display-mode: standalone)').matches || navigator.standalone === true);}
function pwaIsIos(){return /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);}
function pwaIsAndroid(){return /Android/i.test(navigator.userAgent);}
function pwaCanInstallHere(){return window.isSecureContext || location.hostname==='localhost' || location.hostname==='127.0.0.1';}
function pwaHideGuide(){
 const guide=$('authPwaGuide'),btn=$('authPwaButton');
 if(guide)guide.hidden=true;
 if(btn)btn.setAttribute('aria-expanded','false');
}
function refreshPwaInstallUI(){
 const section=$('authPwaInstall'),btn=$('authPwaButton'),status=$('authPwaStatus');
 if(!section||!btn||!status)return;
 const active=pwaIsStandalone(), mobile=pwaIsAndroid()||pwaIsIos();
 // Solo se ofrece en el login de un teléfono, o en escritorio cuando el navegador invita a instalar.
 // Si el APK oficial ya está publicado, Android muestra esa opción en vez de dos instalaciones rivales.
 section.hidden=active||pwaInstallDismissed||(!mobile&&!pwaDeferredPrompt)||!!state?.user||(pwaIsAndroid()&&!!$('authAndroidApk'));
 if(section.hidden){pwaHideGuide();return;}
 btn.disabled=pwaInstallBusy;
 if(!pwaCanInstallHere()){
  btn.textContent='Cómo instalarla';
  status.textContent='Para instalarla en el móvil debes abrirla mediante HTTPS.';
  status.hidden=false;
 }else if(pwaDeferredPrompt){
  btn.textContent='Instalar BibliotecAPP';
  status.hidden=true;
 }else if(pwaIsIos()){
  btn.textContent='Añadir a pantalla de inicio';
  status.hidden=true;
 }else{
  btn.textContent='Cómo instalar BibliotecAPP';
  status.hidden=true;
 }
}
// v0.2.52: instrucciones por navegador, sin suponer que todo Android utiliza Chrome.
let pwaGuideBrowserOverride = false;
let pwaDetectedBrowser = (() => {
 const ua=navigator.userAgent;
 if(/OPR\/|Opera|OPT\/|OPiOS/i.test(ua))return 'opera';
 if(/Firefox|FxiOS/i.test(ua))return 'firefox';
 if(/Brave/i.test(ua))return 'brave';
 if(/CriOS|Chrome|Chromium/i.test(ua))return 'chrome';
 if(/Safari/i.test(ua))return 'safari';
 return 'otro';
})();
const pwaBrowserNames={chrome:'Chrome',firefox:'Firefox',brave:'Brave',opera:'Opera',safari:'Safari',otro:'Otro navegador'};
function pwaBrowserOptions(){
 return pwaIsIos()?['safari','chrome','firefox','brave','opera','otro']:
  pwaIsAndroid()?['chrome','brave','firefox','opera','otro']:
  ['chrome','safari','firefox','brave','opera','otro'];
}
function pwaUpdateGuide(){
 const heading=$('authPwaGuideTitle'),list=$('authPwaGuideSteps'),select=$('authPwaBrowser');
 if(!heading||!list||!select)return;
 const browser=select.value||'otro', label=pwaBrowserNames[browser]||'tu navegador';
 let steps=[];
 if(!pwaCanInstallHere())steps.push('Abre BibliotecAPP desde la dirección HTTPS de tu instalación. HTTP local no permite instalarla como aplicación.');
 if(pwaIsIos()){
  if(browser==='safari')steps.push(
   'En Safari, pulsa Compartir (cuadrado con una flecha hacia arriba).',
   'Elige «Añadir a pantalla de inicio», activa «Abrir como aplicación» si aparece y confirma «Añadir».');
  else if(browser==='otro')steps.push(
   'Busca la función Compartir de tu navegador y la opción «Añadir a pantalla de inicio».',
   'Si no aparece, abre BibliotecAPP en Safari y utiliza Compartir → «Añadir a pantalla de inicio».');
  else steps.push(
   'En '+label+', abre el menú Compartir y busca «Añadir a pantalla de inicio».',
   'Si tu navegador no ofrece esta opción, abre BibliotecAPP en Safari y utiliza Compartir → «Añadir a pantalla de inicio».');
 }else if(pwaIsAndroid()){
  if(browser==='chrome')steps.push(
   'En Chrome, pulsa el menú ⋮ (tres puntos).',
   'Elige «Instalar aplicación» o «Añadir a pantalla de inicio» y confirma.');
  else if(browser==='brave')steps.push(
   'En Brave, abre el menú ⋮.',
   'Elige «Instalar aplicación» o «Añadir a pantalla de inicio» y confirma.');
  else if(browser==='firefox')steps.push(
   'En Firefox, pulsa el menú ⋮ junto a la barra de direcciones.',
   'Elige «Instalar» o «Añadir a pantalla de inicio» y confirma.');
  else if(browser==='opera')steps.push(
   'En Opera, abre el menú de la página, junto a la barra de direcciones.',
   'Pulsa «Añadir a» → «Pantalla de inicio» y confirma.');
  else steps.push(
   'Abre el menú de tu navegador y busca «Instalar», «Añadir a» o «Añadir a pantalla de inicio».',
   'Si no aparece, abre BibliotecAPP en Chrome y usa ⋮ → «Añadir a pantalla de inicio».');
 }else{
  steps.push('En '+(browser==='otro'?'tu navegador':label)+', abre el menú de la página y busca «Instalar aplicación» o «Añadir al Dock».',
   'Si no aparece, puedes crear un acceso directo desde las opciones del navegador.');
 }
 heading.textContent='Instalación con '+(browser==='otro'?'otro navegador':label);
 list.replaceChildren();
 for(const content of steps){const li=document.createElement('li');li.textContent=content;list.append(li);}
}
function pwaShowGuide(){
 const guide=$('authPwaGuide'),select=$('authPwaBrowser'),btn=$('authPwaButton');
 if(!guide||!select||!btn)return;
 const options=pwaBrowserOptions();
 select.replaceChildren();
 for(const key of options){const option=document.createElement('option');option.value=key;option.textContent=pwaBrowserNames[key];select.append(option);}
 select.value=options.includes(pwaDetectedBrowser)?pwaDetectedBrowser:(pwaIsIos()?'safari':pwaIsAndroid()?'chrome':'otro');
 pwaGuideBrowserOverride=false;
 pwaUpdateGuide();
 guide.hidden=false;
 btn.setAttribute('aria-expanded','true');
}
window.addEventListener('beforeinstallprompt',event=>{
 event.preventDefault();pwaDeferredPrompt=event;pwaHideGuide();refreshPwaInstallUI();
});
window.addEventListener('appinstalled',()=>{
 pwaDeferredPrompt=null;pwaInstallDismissed=true;try{sessionStorage.setItem('bibliotecapp_pwa_dismissed','1');}catch{}pwaHideGuide();refreshPwaInstallUI();
});
window.matchMedia?.('(display-mode: standalone)')?.addEventListener?.('change',refreshPwaInstallUI);
async function setupPwaInstall(){
 const btn=$('authPwaButton');
 $('authPwaBrowser')?.addEventListener('change',()=>{pwaGuideBrowserOverride=true;pwaUpdateGuide();});
 // Brave se identifica como Chrome en el user-agent; consultar su API no invasiva.
 try{
  if(await navigator.brave?.isBrave?.()){
   pwaDetectedBrowser='brave';
   const select=$('authPwaBrowser');
   if(select && !pwaGuideBrowserOverride && !($('authPwaGuide')?.hidden)){
    select.value='brave';pwaUpdateGuide();
   }
  }
 }catch(_){}
 if(btn){
  btn.setAttribute('aria-controls','authPwaGuide');
  btn.setAttribute('aria-expanded','false');
  btn.addEventListener('click',async()=>{
   if(pwaInstallBusy)return;
   if(!pwaDeferredPrompt){
    if($('authPwaGuide')?.hidden)pwaShowGuide();else pwaHideGuide();
    return;
   }
   const prompt=pwaDeferredPrompt;
   pwaDeferredPrompt=null;pwaInstallBusy=true;refreshPwaInstallUI();
   try{
    await prompt.prompt();
    const choice=await prompt.userChoice;
    if(choice?.outcome==='dismissed'){
     const status=$('authPwaStatus');
     if(status){status.textContent='Puedes instalarla más adelante desde el menú de tu navegador.';status.hidden=false;}
    }
   }catch(err){
    console.warn('Instalación de BibliotecAPP no disponible:',err);
    pwaShowGuide();
   }finally{pwaInstallBusy=false;refreshPwaInstallUI();}
  });
 }
 $('authPwaDismiss')?.addEventListener('click',()=>{
  pwaInstallDismissed=true;try{sessionStorage.setItem('bibliotecapp_pwa_dismissed','1');}catch{}pwaHideGuide();refreshPwaInstallUI();
 });
 refreshPwaInstallUI();
 if('serviceWorker' in navigator && window.isSecureContext){
  try{await navigator.serviceWorker.register('service-worker.js',{scope:'./'});}
  catch(err){console.warn('No se ha podido registrar el service worker:',err);}
 }
}
/** Indicador accesible de petición en curso; los mensajes finales permanecen legibles. */
function showActivity(id,active){const el=$(id);if(!el)return;el.classList.toggle('lookup-working',!!active);if(active)el.setAttribute('aria-busy','true');else el.removeAttribute('aria-busy');}
function hideLookupActivities(){['lookupStatus','defaultCoverStatus','coverStatusAdd'].forEach(id=>showActivity(id,false));}
function resetPasswordVisibility(){const field=$('authPassword'),btn=$('togglePasswordVisibility');if(!field||!btn)return;field.type='password';btn.querySelector('.password-eye-open').hidden=false;btn.querySelector('.password-eye-closed').hidden=true;btn.setAttribute('aria-label','Mostrar contraseña');btn.setAttribute('aria-pressed','false');}
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const safeUrl=s=>{try{const u=new URL(s);return u.protocol==='https:'?u.href:'';}catch{return '';}};
const invitationToken=new URL(location.href).searchParams.get('invite');
const signupToken=new URL(location.href).searchParams.get('signup');
const communityInviteToken=null; // v0.2.47: federation invitations are obsolete.
if(invitationToken||signupToken||new URL(location.href).searchParams.has('community_invite')){const u=new URL(location.href);u.searchParams.delete('invite');u.searchParams.delete('signup');u.searchParams.delete('community_invite');history.replaceState(null,'',u.pathname+u.search+u.hash);}
const state={user:null,libraryId:null,libraries:[],library:null,members:[],page:1,q:'',genre:'',genreIds:[],genreUnclassified:false,readingFilter:'',sort:'recent',viewMode:'compact',openCardIds:new Set(),renderedLibraryId:null,genres:[],genreSelections:{Add:[],Meta:[]},list:[],selected:null,selectedBook:null,register:false,invitationValid:false,bookMeta:{},controls:null,scanning:false,cameraTrack:null,cameraZoom:1,cameraTorch:false,coverChoiceAdd:null,coverChoiceMeta:null,coverTouchedAdd:false,coverTouchedMeta:false,coverSeqAdd:0,coverSeqMeta:0,coverUrlSeqAdd:0,coverUrlSeqMeta:0,coverAutoSeq:0,lookupSeq:0,coverLoadingAdd:false,copyDrafts:{},activeCopyId:null,loanCopies:[],invitation:invitationToken,signupToken:signupToken,pendingEmail:'',communities:[],ownedLibraries:[],activeCommunityId:null,communityPage:1,communityInvite:communityInviteToken,sharingCopyId:null,communityGenres:[],communityGenreOptions:[],communityAvailability:'',communityHideOwn:true,communitySort:'recent',communityQ:'',communityViewMode:'compact',communityOpenCardIds:new Set(),communityRenderedId:null,composeCopyId:null,mailboxPage:1,mailboxThreadId:null};
// v0.2.53: estado del resumen (la preferencia se guarda por usuario y biblioteca).
let readingOverviewStale=true,readingOverviewSeq=0;
let communityUpdatesBusy=false;
function readingOverviewKey(){return `bibliotecapp_overview_hidden_${Number(state.user?.id)||0}_${Number(state.libraryId)||0}`;}
function readingOverviewVisible(visible){
 $('readingOverview').hidden=!visible;$('readingOverviewRestore').hidden=visible;
 if(visible&&state.libraryId&&readingOverviewStale)void refreshReadingOverview();
}
function restoreReadingOverview(){
 let hidden=false;try{hidden=localStorage.getItem(readingOverviewKey())==='1';}catch{}
 readingOverviewVisible(!hidden);
}
function setReadingOverviewVisible(visible){
 try{localStorage.setItem(readingOverviewKey(),visible?'0':'1');}catch{}
 readingOverviewVisible(visible);
}
/** Un solo renderer para los dos gráficos, respetando los colores de los géneros. */
function renderGenrePie(containerId,genres,total,emptyText,centerLabel){
 const target=$(containerId);
 const entries=(genres||[]).filter(g=>Number(g.cantidad)>0);
 const counted=entries.reduce((n,g)=>n+Number(g.cantidad),0);
 const palette=entries.map(g=>validGenreColor(g.color||'#829188'));
 let offset=0;
 const sectors=entries.map((g,i)=>{const begin=offset;offset+=100*Number(g.cantidad)/Math.max(1,counted);return `${palette[i]} ${begin.toFixed(5)}% ${offset.toFixed(5)}%`;});
 const legend=entries.map((g,i)=>`<li class="reading-pie-legend-item"><span class="reading-pie-dot" style="background:${palette[i]}"></span><span class="reading-pie-genre" title="${esc(g.nombre)}">${esc(g.nombre)}: <strong>${Number(g.cantidad).toLocaleString('es-ES')}</strong> <span class="reading-genre-pct">(${new Intl.NumberFormat('es-ES',{maximumFractionDigits:1}).format(100*Number(g.cantidad)/counted)}%)</span></span></li>`).join('');
 target.innerHTML=counted
  ? `<div class="reading-pie" style="background:conic-gradient(${sectors.join(',')})" aria-hidden="true"><span class="reading-pie-hole"><strong>${Number(total).toLocaleString('es-ES')}</strong><small>${esc(centerLabel)}</small></span></div><ul class="reading-pie-legend">${legend}</ul>`
  : `<p class="muted small-text">${esc(emptyText)}</p>`;
 target.setAttribute('aria-label',entries.length?'Distribución: '+entries.map(g=>`${g.nombre}: ${g.cantidad} ejemplares`).join('; '):'Sin ejemplares clasificados');
}
// v0.2.56: resumen global independiente de los filtros de búsqueda.
let communityOverviewStale=true,communityOverviewSeq=0;
function communityOverviewKey(){return `bibliotecapp_community_overview_hidden_${Number(state.user?.id)||0}`;}
function communityOverviewVisible(visible){
 $('communityOverview').hidden=!visible;$('communityOverviewRestore').hidden=visible;
 if(visible&&state.user&&communityOverviewStale)void refreshCommunityOverview();
}
function restoreCommunityOverview(){
 let hidden=false;try{hidden=localStorage.getItem(communityOverviewKey())==='1';}catch{}
 communityOverviewVisible(!hidden);
}
function setCommunityOverviewVisible(visible){
 try{localStorage.setItem(communityOverviewKey(),visible?'0':'1');}catch{}
 communityOverviewVisible(visible);
}
async function refreshCommunityOverview(){
 if(!state.user||$('communityOverview').hidden)return;
 const seq=++communityOverviewSeq,own=globalView.hideOwn;
 try{
  const r=await request('global_overview',null,'&ocultar_propios='+(own?'1':'0'));
  if(seq!==communityOverviewSeq||own!==globalView.hideOwn)return;
  for(const [key,id] of [['titulos','communityCountTitles'],['ejemplares','communityCountCopies'],['usuarios','communityCountUsers']]){
   $(id).textContent=Number(r[key]||0).toLocaleString('es-ES');
  }
  renderGenrePie('communityGenreChart',r.generos||[],Number(r.ejemplares)||0,
   'Todavía no hay ejemplares compartidos con géneros asignados.','ejemplares');
  communityOverviewStale=false;
 }catch(err){if(seq===communityOverviewSeq)$('communityGenreChart').textContent='No se pudo cargar el resumen de la comunidad.';}
}
/** Resumen visual del estado de lectura sin peticiones adicionales a la API. */
function renderReadingStatusViz(overview){
 const target=$('readingStatusViz');if(!target)return;
 const total=Math.max(0,Number(overview.total)||0);
 const groups=[
  {name:'Leídos',count:Math.max(0,Number(overview.leidos)||0),color:'#3d8860'},
  {name:'Leyendo',count:Math.max(0,Number(overview.leyendo)||0),color:'#d5a450'},
  {name:'Pendientes',count:Math.max(0,Number(overview.pendientes)||0),color:'#a5b3ac'}
 ];
 const pct=n=>total?Math.max(0,Math.min(100,n/total*100)):0;
 const formatPct=n=>new Intl.NumberFormat('es-ES',{maximumFractionDigits:1}).format(pct(n))+'%';
 for(const [id,key] of [['readingCountReadPct','leidos'],['readingCountPendingPct','pendientes']]){
  const el=$(id);if(el)el.textContent='('+formatPct(Number(overview[key])||0)+')';
 }
 const labels=groups.map(group=>`${group.name}: ${group.count} (${formatPct(group.count)})`).join('; ');
 target.replaceChildren();
 const heading=document.createElement('strong');heading.className='reading-status-heading';heading.textContent='Estado de lectura';
 const bar=document.createElement('div');bar.className='reading-status-bar';bar.setAttribute('role','img');
 bar.setAttribute('aria-label',total?labels:'Sin ejemplares');
 // Nunca se dibuja más del 100 %, incluso ante datos importados anómalos.
 const countSum=groups.reduce((a,g)=>a+g.count,0);
 for(const group of groups){
  const span=document.createElement('span');span.className='reading-status-segment';
  span.style.backgroundColor=group.color;
  span.style.width=(total?Math.max(0,100*group.count/Math.max(total,countSum)):0)+'%';
  span.title=group.name+': '+formatPct(group.count);bar.append(span);
 }
 const legend=document.createElement('div');legend.className='reading-status-legend';
 for(const group of groups){
  const label=document.createElement('span');label.className='reading-status-label';
  const dot=document.createElement('i');dot.className='reading-status-dot';dot.style.backgroundColor=group.color;dot.setAttribute('aria-hidden','true');
  label.append(dot,document.createTextNode(`${group.name} (${formatPct(group.count)})`));legend.append(label);
 }
 target.append(heading,bar,legend);
}
async function refreshReadingOverview(){
 if(!state.user||!state.libraryId||$('readingOverview').hidden)return;
 const lib=state.libraryId,seq=++readingOverviewSeq;
 try{
  const r=await request('reading_overview');
  if(seq!==readingOverviewSeq||lib!==state.libraryId)return;
  for(const [key,id] of [['leidos','readingCountRead'],['leyendo','readingCountCurrent'],['pendientes','readingCountPending'],['total','readingCountTotal']]){
   $(id).textContent=Number(r[key]||0).toLocaleString('es-ES');
  }
  renderGenrePie('readingGenreChart',r.generos||[],Number(r.total)||0,'Añade libros y asigna géneros para ver su distribución.','libros');
  renderReadingStatusViz(r);
  readingOverviewStale=false;
 }catch(err){if(seq===readingOverviewSeq)$('readingGenreChart').textContent='No se pudo cargar el resumen.';}
}
async function acknowledgeCommunityUpdates(){
 try{await request('community_updates_ack',{});}catch(err){/* Volverá a aparecer para no perder novedades. */}
}
function dismissCommunityUpdates(){
 const dlg=$('communityUpdatesDialog');if(dlg.open)dlg.close();
}
async function maybeShowCommunityUpdates(){
 if(communityUpdatesBusy||!state.user)return;
 communityUpdatesBusy=true;const userId=Number(state.user.id);
 try{
  const r=await request('community_updates');
  if(!state.user||Number(state.user.id)!==userId)return;
  if(!Number(r.total)||!(r.items||[]).length)return;
  const count=Number(r.total),items=r.items||[];
  $('communityUpdatesTitle').textContent=count===1?'¡Hay 1 libro nuevo!':`¡Hay ${count.toLocaleString('es-ES')} libros nuevos!`;
  const firstVisit=!!r.primera_visita;
  $('communityUpdatesIntro').textContent=firstVisit
   ?(count===1?'Te mostramos un título compartido durante los últimos 7 días.':'Te mostramos '+count.toLocaleString('es-ES')+' títulos compartidos durante los últimos 7 días.')
   :(count===1?'Un libro se ha incorporado a la comunidad desde tu última visita.':'Otros usuarios han incorporado '+count.toLocaleString('es-ES')+' títulos a la comunidad desde tu última visita.');
  $('communityUpdatesCarousel').innerHTML=items.map(book=>{
   const src=safeUrl(book.portada);
   return `<div class="community-update-book">${src?`<img src="${esc(src)}" alt="Portada de ${esc(book.titulo)}" loading="lazy" referrerpolicy="no-referrer">`:'<div class="community-update-no-cover" aria-hidden="true">▤</div>'}<strong title="${esc(book.titulo)}">${esc(book.titulo)}</strong><span title="${esc(book.aportado_por)}">${esc(book.aportado_por)}</span></div>`;
  }).join('');
  $('communityUpdatesCarousel').scrollLeft=0;
  const dialog=$('communityUpdatesDialog');if(!dialog.open)dialog.showModal();
 }catch(err){console.warn('No se pudo comprobar las novedades de la comunidad:',err);/* No bloquear el acceso. */}
 finally{communityUpdatesBusy=false;}
}
let pendingMetadataSuggestions=null;
const libraryActions=new Set(['members','library_rename','member_remove','invite_create','lookup','list','add','edition_update','record_save','owner_change','update','delete','loan_start','loan_end','cover_candidates','cover_hardcover_candidates','ratings','genres','genre_create','personal_rating_set','copy_reading_set','reading_overview']);
async function request(action,data=null,params='',libraryOverride=null){
 let extra=params;
 if(libraryActions.has(action)){
  const targetLibrary=libraryOverride!==null?Number(libraryOverride):state.libraryId;
  if(!targetLibrary)throw Error('No hay ninguna biblioteca seleccionada.');
  extra+='&biblioteca_id='+encodeURIComponent(targetLibrary);
 }
 const r=await fetch('api.php?action='+encodeURIComponent(action)+extra,{
  method:data===null?'GET':'POST',credentials:'same-origin',cache:'no-store',
  headers:data===null?{}:{'Content-Type':'application/json','X-CSRF-Token':window.BIBLIOTECA_CSRF},
  body:data===null?undefined:JSON.stringify(data)
 });
 let v;try{v=await r.json();}catch{throw Error('No se pudo interpretar la respuesta del servidor.');}
 if(!r.ok||!v.ok){const e=Error(v.error||'Error HTTP '+r.status);e.code=v.code||'';throw e;}
 if(data!==null&&['add','record_save','owner_change','update','delete','copy_reading_set','personal_rating_set'].includes(action))readingOverviewStale=true;
 if(data!==null&&['add','record_save','owner_change','delete','global_share_set'].includes(action))communityOverviewStale=true;
 return v;
}
let toastTimeout;
function toast(s,error=false){const t=$('toast');t.textContent=s;t.className='visible'+(error?' error':'');clearTimeout(toastTimeout);toastTimeout=setTimeout(()=>t.className='',5000);}
/** v0.2.55: las búsquedas se guardan solo en memoria de la pantalla.
 * No leer preferencias antiguas de localStorage ni conservar filtros entre sesiones. */
function saveCollectionPrefs(){} // Los cambios se mantienen en state mientras la página está abierta.
function restoreCollectionPrefs(){
 state.q='';state.genreIds=[];state.genreUnclassified=false;state.readingFilter='';
 state.sort='recent';state.viewMode='compact';state.page=1;state.openCardIds.clear();
 $('search').value='';$('catalogSort').value=state.sort;updateCatalogViewButtons();
}
let returnToEdition=null;
const editorBaselines={bookDialog:null,metadataDialog:null};
function editableSnapshot(id){
 const form=$(id==='metadataDialog'?'metadataForm':'bookForm');
 if(!form)return '';
 const data=Array.from(form.elements).filter(el=>el.name && !el.disabled && !['submit','button','file'].includes(el.type))
   .map(el=>[el.name,el.type==='checkbox'||el.type==='radio'?el.checked:el.value]);
 const which=id==='metadataDialog'?'Meta':'Add';
 const special={genres:[...(state.genreSelections[which]||[])],cover:state['coverChoice'+which],rating:$('personalRating'+which)?.value};
 if(id==='metadataDialog'){
  saveCurrentCopyDraft();
  special.copyDrafts=Object.values(state.copyDrafts).filter(d=>{
   const original=metadataCopyById(d.id);
   return original && (String(d.notas)!==String(original.notas||'') ||
    String(d.ubicacion)!==String(original.ubicacion||'') ||
    String(d.estado_lectura)!==String(original.estado_lectura||'pendiente') ||
    Number(d.propietario_usuario_id)!==Number(original.propietario_usuario_id));
  }).sort((x,y)=>x.id-y.id);
  // No consideramos cambios el mero hecho de consultar otro ejemplar.
  return JSON.stringify({data:data.filter(x=>!x[0].startsWith('copy_')),special});
 }
 return JSON.stringify({data,special});
}
function editorDirty(id){return Object.prototype.hasOwnProperty.call(editorBaselines,id) && $(id)?.open && editorBaselines[id]!==null && editorBaselines[id]!==editableSnapshot(id);}
function anyUnsavedEditor(){return ['bookDialog','metadataDialog'].some(editorDirty)||Object.keys(otherDialogBaselines).some(modalHasChanges);}
// No pedir confirmaciones al cerrar un diálogo que no se ha modificado.
const otherDialogBaselines={messageComposeDialog:null,shareCopyDialog:null,appAdminInviteDialog:null,communitiesDialog:null,mailboxDialog:null,accountDialog:null,loanDialog:null,libraryDialog:null};
function otherDialogSnapshot(id){
 const dialog=$(id);if(!dialog)return '';
 const vals=Array.from(dialog.querySelectorAll('form input,form select,form textarea')).filter(el=>!el.disabled && el.type!=='submit' && el.type!=='button' && el.type!=='file').map(el=>[el.name||el.id,el.type==='checkbox'||el.type==='radio'?el.checked:el.value]);
 if(id==='accountDialog'&&!$('emailNoticeSection').hidden){vals.push(['avisos_email_mensajes',$('emailNoticeOptIn').checked]);vals.push(['newsletter_actualizaciones',$('newsletterOptIn').checked]);}
 return JSON.stringify(vals);
}
function markDialogClean(id){if(Object.prototype.hasOwnProperty.call(otherDialogBaselines,id))otherDialogBaselines[id]=otherDialogSnapshot(id);}
function modalHasChanges(id){return Object.prototype.hasOwnProperty.call(otherDialogBaselines,id)&&!!$(id)?.open&&otherDialogBaselines[id]!==null&&otherDialogBaselines[id]!==otherDialogSnapshot(id);}
function canDiscardEditor(id){
 if(editorDirty(id)||modalHasChanges(id))return confirm('Hay cambios sin guardar. ¿Quieres descartarlos?');
 return true;
}
function resetEditorBaseline(id){editorBaselines[id]=editableSnapshot(id);}
function updateSavedPersonalBaseline(id){
 if(editorBaselines[id]===null)return;
 try{const base=JSON.parse(editorBaselines[id]);base.special.rating=$('personalRatingMeta').value;editorBaselines[id]=JSON.stringify(base);}catch{}
}
function authMode(register){
 register=!!register && !!state.signupToken && state.invitationValid;
 state.register=register;
 $('verifyBlock').hidden=true;$('authForm').hidden=false;
 $('authTitle').textContent=register?'Crear cuenta con invitación':'Iniciar sesión';
 $('authSubmit').textContent=register?'Crear cuenta':'Entrar';
 $('nameRow').hidden=!register;
 $('toggleAuth').hidden=!state.invitationValid;
 $('toggleAuth').textContent=register?'Ya tengo cuenta · Entrar':'Crear cuenta con mi invitación';
 $('authForm').elements.password.autocomplete=register?'new-password':'current-password';
 resetPasswordVisibility();
 if(register && state.invitedEmail){$('authForm').elements.email.value=state.invitedEmail;$('authForm').elements.email.readOnly=true;}
 else $('authForm').elements.email.readOnly=false;
}
function showVerification(email,message=''){state.pendingEmail=email;state.register=false;
 $('verifyBlock').hidden=false;$('authForm').hidden=true;$('toggleAuth').hidden=true;
 $('authInvitationMessage').hidden=true;$('verifyEmailLabel').textContent=email;
 $('authTitle').textContent='Verifica tu correo';
 if(message)toast(message);
}
async function loadRegistrationInvitation(){
 $('authInvitationMessage').hidden=false;
 if(!state.signupToken){
  state.invitationValid=false;
  $('authInvitationMessage').textContent=state.communityInvite?'Has recibido una invitación a una comunidad. Inicia sesión para vincular una biblioteca propia.':state.invitation?'Has recibido una invitación a una biblioteca. Entra con tu cuenta para aceptarla.':'Para crear una cuenta nueva necesitas una invitación de BibliotecAPP.';
  authMode(false);return;
 }
 try {
  const v=await request('registration_invite_info',null,'&token='+encodeURIComponent(state.signupToken));
  state.invitationValid=true;state.invitedEmail=v.invitation.email;
  $('authInvitationMessage').textContent=state.invitedEmail?'Invitación de registro para '+state.invitedEmail+'. Debes verificar este correo antes de entrar.':'Tienes una invitación para registrarte en BibliotecAPP. Introduce tu correo y verifica tu dirección para activar la cuenta.';
  authMode(true);
 }catch(e){state.signupToken=null;state.invitationValid=false;
  $('authInvitationMessage').textContent='Esta invitación de registro ha caducado o no es válida.';
  authMode(false);toast(e.message,true);
 }
}
async function showAuthenticated(user){
 const previousUserId=Number(state.user?.id)||0;
 state.user=user;
 if(!user || previousUserId!==Number(user.id)){
  communityOverviewStale=true;communityOverviewSeq++;
 }
 if(!user || previousUserId!==Number(user.id)){
  globalView.page=1;globalView.q='';globalView.genres=[];globalView.available='';globalView.reading='';globalView.ownerName='';globalView.ownerId=0;globalView.hideOwn=true;globalView.sort='title';
  if($('globalSearch'))$('globalSearch').value='';if($('globalOwnerName'))$('globalOwnerName').value='';if($('globalSort'))$('globalSort').value='title';
 }$('authView').hidden=!!user;$('appView').hidden=!user;refreshPwaInstallUI();
 if(!user){activeAppPage='books';$('collectionPage').hidden=false;renderActiveNav();}
 $('bottomNav').hidden=!user;
 $('adminUsersBtn').hidden=!user;
 if(!user){await loadRegistrationInvitation();return;}
 try{const m=await request('me');$('adminUsersBtn').hidden=!m.es_admin_usuarios;}catch{$('adminUsersBtn').hidden=true;}
 await refreshLibraries();

 if(state.invitation)await showInvitation();
 updateBottomNavState();
 if(user)refreshMailboxUnread().catch(()=>{});
 if(user)void maybeShowCommunityUpdates();
}
async function refreshLibraries(preferred=null){
 const v=await request('libraries');state.libraries=v.libraries;
 let saved=null;try{saved=Number(localStorage.getItem('biblioteca_selected'));}catch{}
 const candidates=[preferred,state.libraryId,saved,Number(v.libraries[0]?.id)];
 const chosen=candidates.find(id=>v.libraries.some(x=>Number(x.id)===Number(id)));
 state.libraryId=chosen ? Number(chosen):null;
 const select=$('librarySelect');select.innerHTML=v.libraries.map(l=>`<option value="${Number(l.id)}">${esc(l.nombre)}${l.rol==='propietario'?' (admin)':''}</option>`).join('');
 if(state.libraryId){select.value=String(state.libraryId);try{localStorage.setItem('biblioteca_selected',String(state.libraryId));}catch{}}
 state.library=state.libraries.find(l=>Number(l.id)===state.libraryId)||null;
 const manyLibraries=v.libraries.length>1;
 $('activeLibraryName').textContent=state.library?.nombre||'Sin bibliotecas';
 $('activeLibraryName').hidden=manyLibraries;
 $('librarySelect').hidden=!manyLibraries;
 $('collectionLibraryControl').classList.toggle('has-many-libraries',manyLibraries);
 const libraryChevron=document.querySelector('.collection-library-chevron');if(libraryChevron)libraryChevron.hidden=!manyLibraries;
 $('addBtn').hidden=!canWrite();
 const owns=state.library?.rol==='propietario'&&Number(state.library?.propietario_id)===Number(state.user?.id);
 $('libraryResetBtn').disabled=!owns;$('libraryDeleteBtn').disabled=!owns;updateBottomNavState();
 readingOverviewStale=true;readingOverviewSeq++;restoreReadingOverview();
 restoreCollectionPrefs();state.list=[];state.members=[];
 if(state.libraryId){await refreshMembers();await refreshGenres();await loadBooks();}else{$('bookGrid').replaceChildren();$('readingOverview').hidden=true;$('readingOverviewRestore').hidden=true;}
}
function canWrite(){return state.library?.rol==='propietario'||state.library?.rol==='editor';}
function canManage(c){return state.library?.rol==='propietario'||(state.library?.rol==='editor'&&Number(c.propietario_usuario_id)===Number(state.user?.id));}
function admin(){return state.library?.rol==='propietario';}
async function refreshMembers(){const v=await request('members');state.members=v.members;}
function ownerOptions(selected){return state.members.map(m=>`<option value="${Number(m.id)}" ${Number(m.id)===Number(selected)?'selected':''}>${esc(m.nombre)}</option>`).join('');}

const validGenreColor=c=>/^#[0-9a-f]{6}$/i.test(c||'')?c:'#698078';
/** v0.2.35: búsqueda visible y filtros secundarios plegables. */
function updateActiveFilterChips(){
 const selected=state.genreIds.map(id=>{const g=state.genres.find(item=>Number(item.id)===id);return g?{type:'genre',value:id,label:g.nombre}:null;}).filter(Boolean);
 if(state.genreUnclassified)selected.push({type:'unclassified',value:'',label:'Sin clasificar'});
 if(state.readingFilter)selected.push({type:'reading',value:'',label:{leido:'Leído',leyendo:'En proceso',pendiente:'Pendiente'}[state.readingFilter]||state.readingFilter});
 const number=$('activeFiltersCount');number.textContent=String(selected.length);number.hidden=selected.length===0;
 $('activeFiltersRow').hidden=selected.length===0;
 $('activeFiltersChips').innerHTML=selected.map(x=>`<button type="button" class="selected-filter-chip" data-clear-filter="${x.type}" ${x.type==='genre'?`data-filter-value="${Number(x.value)}"`:''} aria-label="Quitar filtro ${esc(x.label)}">${esc(x.label)} <span aria-hidden="true">×</span></button>`).join('');
}
function setCatalogFiltersExpanded(expanded){
 $('catalogAdvancedFilters').hidden=!expanded;
 $('toggleCatalogFilters').setAttribute('aria-expanded',String(!!expanded));
}
function clearCatalogFilters(){
 state.genreIds=[];state.genreUnclassified=false;state.readingFilter='';state.page=1;
 renderGenreFilter();saveCollectionPrefs();loadBooks();
}
function updateCatalogViewButtons(){
 for(const [mode,id] of [['compact','viewCompact'],['detailed','viewDetailed']]){
  const el=$(id);if(!el)continue;
  const active=state.viewMode===mode;
  el.classList.toggle('active',active);el.setAttribute('aria-pressed',String(active));
 }
}
function saveOpenCardStates(){
 if(state.viewMode!=='compact')return;
 $('bookGrid').querySelectorAll('details.book-more').forEach(d=>{
  const id=Number(d.dataset.edition);
  if(d.open)state.openCardIds.add(id);else state.openCardIds.delete(id);
 });
}
function setCatalogViewMode(mode){
 state.viewMode=mode==='detailed'?'detailed':'compact';
 state.openCardIds.clear();
 $('bookGrid').classList.toggle('view-detailed',state.viewMode==='detailed');
 $('bookGrid').querySelectorAll('details.book-more').forEach(el=>el.open=state.viewMode==='detailed');
 updateCatalogViewButtons();saveCollectionPrefs();
}
function renderGenreFilter(){
 const div=$('genreFilterOptions');if(!div)return;
 div.innerHTML=state.genres.map(g=>`<button type="button" class="filter-chip ${state.genreIds.includes(Number(g.id))?'active':''}" data-genre-filter="${Number(g.id)}" aria-pressed="${state.genreIds.includes(Number(g.id))}"><span class="genre-dot" style="--genre-color:${validGenreColor(g.color)}"></span>${esc(g.nombre)}</button>`).join('')+
 `<button type="button" class="filter-chip ${state.genreUnclassified?'active':''}" data-genre-filter="unclassified" aria-pressed="${state.genreUnclassified}">Sin clasificar</button>`;
 $('readingFilterOptions').querySelectorAll('[data-reading]').forEach(btn=>{const on=btn.dataset.reading===state.readingFilter;btn.classList.toggle('active',on);btn.setAttribute('aria-pressed',String(on));});
 updateActiveFilterChips();
}
function renderGenrePicker(which){
 const ids=state.genreSelections[which]||[],el=$('genrePicker'+which);if(!el)return;
 el.innerHTML=state.genres.map(g=>{const on=ids.includes(Number(g.id));return `<button type="button" class="genre-choice ${on?'active':''}" data-pick-genre="${Number(g.id)}" aria-pressed="${on}" style="--genre-color:${validGenreColor(g.color)}" ${which==='Meta'&&!canWrite()?'disabled':''}><span class="genre-dot"></span>${esc(g.nombre)}${on?' ✓':''}</button>`;}).join('');
 const newBtn=document.querySelector(`[data-add-genre="${which.toUpperCase()}"]`);if(newBtn)newBtn.hidden=true;
}
async function refreshGenres(){
 const r=await request('genres');state.genres=r.genres||[];
 // Las preferencias antiguas pueden referirse a categorías libres ya archivadas.
 const allowed=new Set(state.genres.map(g=>Number(g.id)));
 const before=state.genreIds.length;
 state.genreIds=state.genreIds.filter(id=>allowed.has(id));
 for(const which of ['Add','Meta'])state.genreSelections[which]=(state.genreSelections[which]||[]).filter(id=>allowed.has(id));
 if(before!==state.genreIds.length){state.page=1;saveCollectionPrefs();}
 renderGenreFilter();renderGenrePicker('Add');renderGenrePicker('Meta');
}
function toggleGenre(which,id){
 const old=state.genreSelections[which]||[];
 if(old.includes(id))state.genreSelections[which]=old.filter(x=>x!==id);
 else {if(old.length>=3){toast('Selecciona como máximo tres géneros.',true);return;}state.genreSelections[which]=[...old,id];}
 renderGenrePicker(which);
}
async function newGenre(which){
 if(!canWrite())return;
 const name=prompt('Nombre del nuevo género (compartido con tu biblioteca):');if(name===null)return;
 try{const r=await request('genre_create',{nombre:name.trim()});state.genres=r.genres||[];
  if((state.genreSelections[which]||[]).length<3)state.genreSelections[which]=[...state.genreSelections[which],Number(r.genre.id)];
  renderGenreFilter();renderGenrePicker('Add');renderGenrePicker('Meta');toast('Género creado.');
 }catch(e){toast(e.message,true);}
}
function ratingDisplay(n){
 const value=Number(n)||0,pct=Math.min(100,Math.max(0,value*20));
 return `<span class="star-meter" role="img" aria-label="${value?esc(value.toFixed(1).replace('.',','))+' de 5 estrellas':'Sin calificar'}"><span class="star-empty" aria-hidden="true">★★★★★</span><span class="star-filled" aria-hidden="true" style="width:${pct}%">★★★★★</span></span>`;
}
function updatePersonalPicker(which,val){
 const input=$('personalRating'+which);if(!input)return;
 let v=Number(val)||0;v=Math.min(5,Math.max(0,v));input.value=String(v);
 $('personalRatingPreview'+which).innerHTML=ratingDisplay(v);
 $('personalRatingLabel'+which).textContent=v>0?v.toFixed(1).replace('.',',')+'/5':'Sin calificar';
}
function personalRatingFromPicker(which){const n=Number($('personalRating'+which).value);return n>0?n:null;}

// Las valoraciones se solicitan únicamente al entrar una tarjeta en pantalla.
// Una sola petición a la vez evita sobrecargar las API públicas.
let ratingsObserver=null;
let ratingsGeneration=0;
let ratingsQueue=[];
let ratingsBusy=false;
function ratingStars(value){
 const n=Number(value);
 if(!Number.isFinite(n)||n<1||n>5)return '';
 const pct=Math.max(0,Math.min(100,n/5*100));
 return `<span class="star-meter" role="img" aria-label="${esc(n.toFixed(2).replace('.',','))} estrellas de 5"><span class="star-empty" aria-hidden="true">★★★★★</span><span class="star-filled" aria-hidden="true" style="width:${pct.toFixed(2)}%">★★★★★</span></span>`;
}
function ratingProblem(rating){
 const cause=String(rating?.referencia||'');
 if(cause.startsWith('Hardcover sin configurar'))return 'Configurar Hardcover';
 if(cause.startsWith('Hardcover: token no autorizado'))return 'Clave Hardcover inválida o caducada';
 if(cause.startsWith('Hardcover: error GraphQL'))return 'Error de la API Hardcover';
 if(cause.startsWith('HTTP 429'))return 'Servicio limitado (HTTP 429)';
 if(/^HTTP [45]\d\d$/.test(cause))return `Error del proveedor (${cause})`;
 if(/^cURL \d+$/.test(cause))return `Error de conexión (${cause})`;
 return 'Error de consulta';
}
function ratingRow(key,label,data,pending){
 const rating=data?.[key];
 const value=rating?.puntuacion;
 const num=(value===null||value===undefined||value==='')?NaN:Number(value);
 let contents='';
 if(Number.isFinite(num)&&num>=1&&num<=5&&rating?.estado==='ok'){
  const votes=rating?.votos===null||rating?.votos===undefined?'':` · ${Number(rating.votos).toLocaleString('es-ES')} votos`;
  contents=`${ratingStars(num)}<span class="rating-number">${num.toFixed(1).replace('.',',')}/5${esc(votes)}</span>`;
 }else{
  contents=`<span class="rating-unavailable">${pending && !rating?.actualizado ? 'Consultando…' : rating?.estado==='error' ? ratingProblem(rating) : 'Sin valoraciones'}</span>`;
 }
 return `<div class="rating-row"><span class="rating-source" title="${key==='openlibrary'||key==='hardcover'?'Valoración de la obra identificada por ISBN':'Valoración externa'}">${esc(label)}</span><span class="rating-data">${contents}</span></div>`;
}
// Búsquedas del título ya rellenadas, limitadas a los catálogos correspondientes.
// Estos sitios no exponen un enlace profundo verificable por ISBN; nunca inventamos una ficha.
function externalBookLinks(isbn='',title='',authors=''){
 const clean=String(isbn||'').replace(/[^0-9X]/gi,'');
 const bookTitle=String(title||'').trim();
 const query=[bookTitle,String(authors||'').trim()].filter(Boolean).join(' ').trim()||clean;
 if(!query)return '';
 const links=[];
 if(/^(978|979)[0-9]{10}$/.test(clean))links.push(['Goodreads','https://www.goodreads.com/search?q='+encodeURIComponent(clean),'Buscar por ISBN en Goodreads']);
 const searchFor=site=>'https://www.google.com/search?q='+encodeURIComponent('site:'+site+' '+query);
 links.push(['Quelibroleo',searchFor('quelibroleo.com'),'Buscar este libro en Quelibroleo']);
 links.push(['Lecturalia',searchFor('lecturalia.com'),'Buscar este libro en Lecturalia']);
 const html=links.map(([name,url,hint])=>`<a href="${esc(url)}" target="_blank" rel="noopener noreferrer" title="${esc(hint)}">${esc(name)} ↗</a>`).join('<span aria-hidden="true">·</span>');
 return `<nav class="rating-external-links" aria-label="Buscar este libro en otros catálogos">${html}</nav>`;
}
function wikipediaAuthorUrl(author){
 const name=String(author||'').trim();
 return 'https://es.wikipedia.org/wiki/Especial:Buscar?search='+encodeURIComponent(name);
}
function clickableAuthor(author){
 const name=String(author||'').trim();
 if(!name)return '<span>Autor desconocido</span>';
 return `<a class="card-author-link" href="${esc(wikipediaAuthorUrl(name))}" target="_blank" rel="noopener noreferrer" title="Buscar ${esc(name)} en Wikipedia">${esc(name)}</a>`;
}

async function copyBookSearch(query){
 const text=String(query||'').trim();if(!text)return;
 try{
  if(navigator.clipboard?.writeText){await navigator.clipboard.writeText(text);toast('Título y autor copiados.');return;}
 }catch(_e){}
 const field=document.createElement('textarea');field.value=text;field.setAttribute('readonly','');field.style.position='fixed';field.style.opacity='0';document.body.appendChild(field);field.select();
 let success=false;try{success=document.execCommand('copy');}catch(_e){}field.remove();
 if(success)toast('Título y autor copiados.');else window.prompt('Copia el título y el autor:',text);
}
function ratingsMarkup(data,pending=false,isbn='',title='',authors=''){
 return `<div class="rating-list" aria-label="Valoraciones externas">${ratingRow('openlibrary','Open Library',data,pending)}${ratingRow('hardcover','Hardcover',data,pending)}${externalBookLinks(isbn,title,authors)}</div>`;
}
function scheduleRatings(items){
 const generation=++ratingsGeneration;
 if(ratingsObserver){ratingsObserver.disconnect();ratingsObserver=null;}
 ratingsQueue=[];
 if(!items?.length)return;
 const need=new Set(items.filter(b=>b.isbn13 && (!b.valoraciones?.hardcover?.actualizado || !b.valoraciones?.openlibrary?.actualizado)).map(b=>Number(b.edicion_id)));
 if(!need.size)return;
 function enqueue(id){
  if(!need.has(id))return;
  need.delete(id);
  ratingsQueue.push(id);
  void runRatingsQueue(generation);
 }
 if(typeof IntersectionObserver!=='undefined'){
  ratingsObserver=new IntersectionObserver(entries=>{
   if(generation!==ratingsGeneration)return;
   entries.forEach(entry=>{
    if(!entry.isIntersecting)return;
    const node=entry.target;
    ratingsObserver?.unobserve(node);
    enqueue(Number(node.dataset.edition));
   });
  },{rootMargin:'180px'});
  $('bookGrid').querySelectorAll('.book-card[data-edition]').forEach(el=>{
   if(need.has(Number(el.dataset.edition)))ratingsObserver.observe(el);
  });
 }else items.forEach(b=>enqueue(Number(b.edicion_id)));
}
async function runRatingsQueue(generation){
 if(ratingsBusy)return;
 ratingsBusy=true;
 try{
  while(generation===ratingsGeneration && ratingsQueue.length){
   const id=ratingsQueue.shift();
   const libraryId=state.libraryId;
   const node=$('bookGrid').querySelector(`[data-ratings-for="${id}"]`);
   if(!node)continue;
   try{
    const response=await request('ratings',null,'&edicion_id='+encodeURIComponent(id));
    if(generation!==ratingsGeneration || libraryId!==state.libraryId)break;
    const book=state.list.find(b=>Number(b.edicion_id)===id);
    if(book){book.valoraciones=response.valoraciones||{};
     const current=$('bookGrid').querySelector(`[data-ratings-for="${id}"]`);
     if(current)current.innerHTML=ratingsMarkup(book.valoraciones,false,book.isbn13,book.titulo,book.autores);
    }
   }catch(e){
    if(generation===ratingsGeneration){
     const current=$('bookGrid').querySelector(`[data-ratings-for="${id}"]`);
     if(current){current.innerHTML=ratingsMarkup({hardcover:{estado:'error'},openlibrary:{estado:'error'}},false, state.list.find(b=>Number(b.edicion_id)===id)?.isbn13||'',state.list.find(b=>Number(b.edicion_id)===id)?.titulo||'',state.list.find(b=>Number(b.edicion_id)===id)?.autores||'');current.title=e.message||'Error al consultar valoraciones';}
    }
   }
   // Respeta límites de consulta y evita ráfagas al desplazarse por el catálogo.
   if(generation===ratingsGeneration && ratingsQueue.length)await new Promise(resolve=>setTimeout(resolve,1100));
  }
 }finally{
  ratingsBusy=false;
  if(generation===ratingsGeneration && ratingsQueue.length)void runRatingsQueue(generation);
  else if(generation!==ratingsGeneration && ratingsQueue.length)void runRatingsQueue(ratingsGeneration);
 }
}
const personalFeed={pages:1,loading:false,error:false};
let latestListRequest=0;
function personalFeedStatus(){
 const more=state.page<personalFeed.pages;
 $('booksMoreStatus').textContent=personalFeed.error?'No se pudieron cargar más libros.':personalFeed.loading?'Cargando más libros…':more?'Desplázate para ver más libros.':'';
 $('booksRetry').hidden=!personalFeed.error;
}
async function loadBooks({focusId=null,append=false}={}){
 if(append&&(personalFeed.loading||state.page>=personalFeed.pages||activeAppPage!=='books'))return;
 const requestedLib=state.libraryId,requestId=++latestListRequest;
 const requestedPage=append?state.page+1:1;
 personalFeed.loading=true;personalFeed.error=false;personalFeedStatus();
 try{
  const v=await request('list',null,'&page='+requestedPage+'&q='+encodeURIComponent(state.q)+'&generos='+encodeURIComponent(state.genreIds.join(','))+'&sin_clasificar='+(state.genreUnclassified?'1':'0')+'&lectura='+encodeURIComponent(state.readingFilter)+'&orden='+encodeURIComponent(state.sort)+(focusId?'&focus_id='+encodeURIComponent(focusId):''));
  if(requestedLib!==state.libraryId || requestId!==latestListRequest)return;
  const incoming=v.items||[];
  if(!append){
   if(state.renderedLibraryId===requestedLib)saveOpenCardStates();else state.openCardIds.clear();
   state.renderedLibraryId=requestedLib;
  }
  // Evitar duplicados si cambia el catálogo durante la navegación.
  const previous=append?new Set(state.list.map(b=>Number(b.edicion_id))):new Set();
  const fresh=incoming.filter(b=>!previous.has(Number(b.edicion_id)));
  state.list=append?[...state.list,...fresh]:incoming;
  state.page=Number(v.page)||requestedPage;
  personalFeed.pages=Number(v.pages)||1;
  saveCollectionPrefs();
  $('count').textContent=Number(v.total).toLocaleString('es-ES')+' '+(Number(v.total)===1?'ficha':'fichas')+
    (v.total?' · '+state.list.length+' mostradas':'');
  $('empty').hidden=state.list.length>0;
  const markup=fresh.map(bookCard).join('');
  if(append){if(markup)$('bookGrid').insertAdjacentHTML('beforeend',markup);}
  else $('bookGrid').innerHTML=markup;
  $('bookGrid').classList.toggle('view-detailed',state.viewMode==='detailed');
  scheduleRatings(fresh);
  updateBottomNavState();
  if(readingOverviewStale&&!$('readingOverview').hidden)void refreshReadingOverview();
  if(focusId){
   const card=$('bookGrid').querySelector(`[data-edition="${Number(focusId)}"]`);
   if(card)requestAnimationFrame(()=>card.scrollIntoView({block:'center',behavior:'instant'}));
   else if(v.focus_found===false)toast('El libro editado ya no coincide con los filtros activos.');
  }
 }catch(e){
  if(requestId===latestListRequest){personalFeed.error=true;personalFeedStatus();toast(e.message,true);}
  return;
 }finally{
  if(requestId===latestListRequest){personalFeed.loading=false;personalFeedStatus();
   requestAnimationFrame(()=>maybeLoadVisibleFeed('books'));}
 }
}
/** v0.2.24: valoración personal editable desde la tarjeta; el servidor valida la media estrella. */
function personalRatingCard(b){
 const mine=Number(b.valoracion_personal)||0;
 const id=Number(b.edicion_id);
 const hits=Array.from({length:10},(_,i)=>{
  const value=(i+1)/2;
  return `<button type="button" class="quick-rating-hit" data-action="rate-book" data-edition="${id}" data-value="${value}" title="Puntuar con ${value.toFixed(1).replace('.',',')} de 5" aria-label="Puntuar este libro con ${value.toFixed(1).replace('.',',')} de 5 estrellas"></button>`;
 }).join('');
 return `<div class="my-rating ${mine>0?'':'my-rating-empty'}" data-personal-for="${id}">
 <span class="my-rating-heading">Mi valoración</span>
 <span class="rating-quick-stars" role="group" aria-label="Mi valoración personal; selecciona medias estrellas">${ratingDisplay(mine)}<span class="rating-quick-hitbox">${hits}</span></span>
 <span class="my-rating-score" aria-live="polite">${mine>0?mine.toFixed(1).replace('.',',')+'/5':'Sin calificar'}</span>
 ${mine>0?`<button type="button" class="rating-clear linkbtn" data-action="clear-book-rating" data-edition="${id}" aria-label="Quitar mi valoración de este libro">Quitar</button>`:''}
 </div>`;
}
function bookCard(b){
 const id=Number(b.edicion_id);
 const cover=safeUrl(b.portada_url);
 const coverImage=cover?`<img class="card-cover" src="${esc(cover)}" alt="Portada de ${esc(b.titulo)}" loading="lazy" referrerpolicy="no-referrer">`:'<div class="card-cover no-cover">Sin portada</div>';
 const coverMarkup=`<div class="cover-stack"><button type="button" class="card-cover-link" data-action="open-book-details" data-edition="${id}" aria-label="Abrir ficha de ${esc(b.titulo)}">${coverImage}</button><span class="isbn-text card-isbn" title="ISBN">${esc(b.isbn13||'Sin ISBN')}</span></div>`;
 const oneCopy=b.ejemplares.length===1?b.ejemplares[0]:null;
 const singleQuickReading=!!oneCopy && canManage(oneCopy);
 const copies=b.ejemplares.map(c=>{
  const loaned=!!c.prestamo_id;
  const reading={pendiente:'Pendiente',leyendo:'Leyendo',leido:'Leído'}[c.estado_lectura]||'Pendiente';
  const availability=loaned?'Prestado a '+String(c.prestado_a||''): 'Disponible';
  const location=String(c.ubicacion||'').trim()||'Sin indicar';
  const mine=Number(state.library?.propietario_id)===Number(state.user?.id)&&Number(c.propietario_usuario_id)===Number(state.user?.id);
  const shareUnknown=mine&&(c.compartido_en_comunidad===null||c.compartido_en_comunidad===undefined);
  const shared=mine&&Number(c.compartido_en_comunidad)>0;
  // Cuando solo hay un ejemplar propio, el selector aparece en la tarjeta sin duplicarse.
  const readingControl=canManage(c)&&!singleQuickReading?`<label class="quick-reading-label" title="Cambiar estado de lectura"><span class="sr-only">Estado de lectura del ejemplar ${Number(c.id)}</span><select class="quick-reading-select reading-chip reading-${esc(c.estado_lectura||'pendiente')}" data-reading-copy="${Number(c.id)}" aria-label="Estado de lectura del ejemplar ${Number(c.id)}"><option value="pendiente" ${c.estado_lectura==='pendiente'?'selected':''}>Pendiente</option><option value="leyendo" ${c.estado_lectura==='leyendo'?'selected':''}>Leyendo</option><option value="leido" ${c.estado_lectura==='leido'?'selected':''}>Leído</option></select></label>`:`<span class="reading-chip reading-${esc(c.estado_lectura||'pendiente')}" data-reading-status="${Number(c.id)}">Estado: ${esc(reading)}</span>`;
  return `<div class="copy-row ${shared?'copy-row-shared':''}"><div class="copy-details"><strong>Ejemplar #${Number(c.id)} · ${esc(c.propietario_nombre)}</strong><span class="muted small-text">Registrado por ${esc(c.registrado_por_nombre)} · ${esc(String(c.creado_en).slice(0,10))}</span><div class="copy-facts"><span>${esc(availability)}</span><span>Ubicación: ${esc(location)}</span>${readingControl}</div>${c.notas?`<span class="muted small-text">Notas: ${esc(c.notas)}</span>`:''}${mine?`<button type="button" class="button outline small community-share-inline ${shared?'is-shared':''}" data-action="share-copy" data-copy="${Number(c.id)}" aria-label="${shared?'Dejar de compartir este ejemplar':shareUnknown?'Gestionar visibilidad':'Compartir en comunidad'}">${shared?'◉ Descompartir en comunidad':shareUnknown?'Gestionar visibilidad':'◯ Compartir en comunidad'}</button>`:''}</div></div>`;
 }).join('');
 const manageable=b.ejemplares.filter(canManage),available=manageable.filter(c=>!c.prestamo_id);
 const loanLabel=available.length?'Prestar':'Devolver';
 const sharedCard=b.ejemplares.some(c=>Number(state.library?.propietario_id)===Number(state.user?.id)&&Number(c.propietario_usuario_id)===Number(state.user?.id)&&Number(c.compartido_en_comunidad)>0);
 const shareableCopies=manageable.filter(c=>Number(state.library?.propietario_id)===Number(state.user?.id)&&Number(c.propietario_usuario_id)===Number(state.user?.id)).length;
 const actions=`<div class="card-actions card-actions-triple">
  <button class="button outline small action-primary" data-action="edit-meta" data-edition="${id}">Ver y editar ficha</button>
  ${canWrite()?`<button class="button outline small action-secondary" data-action="loan-book" data-edition="${id}" ${manageable.length?'':'disabled'}>${loanLabel}</button>
  <button class="button outline small action-secondary action-community" data-action="share-book" data-edition="${id}" ${shareableCopies?'':'disabled'}>${shareableCopies>1?'Gestionar compartición':sharedCard?'◉ Descompartir en comunidad':'◯ Compartir en comunidad'}</button>`:''}
 </div>`;
 const tags=(b.generos||[]).map(g=>`<span class="genre-chip" style="--genre-color:${validGenreColor(g.color)}"><span class="genre-dot"></span>${esc(g.nombre)}</span>`).join('')||'<span class="genre-chip" style="--genre-color:#758578">Sin clasificar</span>';
 const personal=personalRatingCard(b);
 const availableCount=b.ejemplares.filter(c=>!c.prestamo_id).length;
 const loanedCount=b.ejemplares.length-availableCount;
 const availabilityLabel=availableCount?`${availableCount} ${availableCount===1?'disponible':'disponibles'}`:`${loanedCount} ${loanedCount===1?'prestado':'prestados'}`;
 const states=[...new Set(b.ejemplares.map(c=>c.estado_lectura||'pendiente'))];
 const readingLabel={pendiente:'Pendiente',leyendo:'En proceso',leido:'Leído'};
 const compactStatus=singleQuickReading?`<label class="card-reading-quick"><span>Lectura</span><select class="quick-reading-select reading-chip reading-${esc(oneCopy.estado_lectura||'pendiente')}" data-reading-copy="${Number(oneCopy.id)}" aria-label="Estado de lectura del ejemplar ${Number(oneCopy.id)}"><option value="pendiente" ${oneCopy.estado_lectura==='pendiente'?'selected':''}>Pendiente</option><option value="leyendo" ${oneCopy.estado_lectura==='leyendo'?'selected':''}>Leyendo</option><option value="leido" ${oneCopy.estado_lectura==='leido'?'selected':''}>Leído</option></select></label>`:`<span class="card-reading-status" ${oneCopy?`data-reading-status="${Number(oneCopy.id)}"`:''}>${states.length===1?'Lectura: '+readingLabel[states[0]]:'Lecturas variadas'}</span>`;
 const detailed=state.viewMode==='detailed'||state.openCardIds.has(id);
 return `<article class="book-card ${sharedCard?'book-card-shared':''}" data-edition="${id}">
  <div class="card-top">${coverMarkup}<div class="card-info"><h3><button type="button" class="card-title-link" data-action="open-book-details" data-edition="${id}" aria-label="Abrir ficha de ${esc(b.titulo)}">${esc(b.titulo)}</button></h3><p class="muted small-text card-author">${clickableAuthor(b.autores)}</p><div class="card-labels">${tags}</div></div></div>
  <div class="card-overview"><span class="availability-pill ${availableCount?'is-available':'is-loaned'}">${esc(availabilityLabel)}</span>${compactStatus}${Number(b.num_ejemplares)>1?`<span class="copies-subtle">${Number(b.num_ejemplares)} ejemplares</span>`:''}</div>
  ${personal}
  <details class="book-more" data-edition="${id}" ${detailed?'open':''}>
    <summary>Más información y ejemplares <span class="book-more-chevron" aria-hidden="true">⌄</span></summary>
    <div class="book-more-content">
      <p class="card-edition-meta muted small-text">${esc([b.editorial,b.anio_publicacion,b.paginas?`${b.paginas} págs.`:''].filter(Boolean).join(' · ')||'Sin datos adicionales de la edición')}</p>
      <div class="book-rating-slot" data-ratings-for="${id}">${ratingsMarkup(b.valoraciones||{},!!b.isbn13,b.isbn13,b.titulo,b.autores)}</div>
      ${b.isbn13?`<button type="button" class="rating-retry" data-action="rating-retry" data-edition="${id}" title="Volver a consultar Open Library y Hardcover">↻ Actualizar valoraciones</button>`:''}
      ${canWrite()?`<div class="card-detail-actions"><button class="button outline small" data-action="add-copy" data-edition="${id}">Añadir ejemplar</button></div>`:''}
      <div class="copy-list">${copies}</div>
    </div>
  </details>
  ${actions}
 </article>`;
}
function currentCopy(id){for(const b of state.list){const copy=b.ejemplares.find(c=>Number(c.id)===Number(id));if(copy)return {...copy,titulo:b.titulo,edicion_id:b.edicion_id};}return null;}
function currentBook(id){return state.list.find(b=>Number(b.edicion_id)===Number(id));}
// v0.2.41: las cinco secciones de navegación usan el mismo lienzo y la barra fija.
const primaryPageDialogs={add:'bookDialog',friends:'friendsDialog',communities:'communitiesDialog',messages:'mailboxDialog',account:'accountDialog',loans:'loansPanel',details:'metadataDialog',share:'shareCopyDialog'};
let activeAppPage='books';
let changingAppPage=false;
function setupAppPages(){
 const app=$('appView');
 // Los diálogos no modales pasan al flujo normal de la página, bajo la cabecera.
 for(const id of Object.values(primaryPageDialogs)){
  const el=$(id);el.classList.add('app-primary-page','app-book-subpage');app.appendChild(el);
  el.addEventListener('close',()=>{
   if(activeAppPage===Object.keys(primaryPageDialogs).find(page=>primaryPageDialogs[page]===id)){
    activeAppPage='books';$('collectionPage').hidden=false;renderActiveNav();
   }
  });
 }
 renderActiveNav();
}
function renderActiveNav(){
 const ids={books:'navBooks',add:'navAddBook',friends:'navCommunities',messages:'navMailbox',account:'navAccount'};
 for(const [page,id] of Object.entries(ids)){
  const btn=$(id);if(!btn)continue;
  const active=activeAppPage===page||(page==='books'&&['details','share'].includes(activeAppPage))||(page==='account'&&activeAppPage==='loans');
  btn.classList.toggle('is-active',active);
  if(active)btn.setAttribute('aria-current','page');else btn.removeAttribute('aria-current');
 }
}
function navigateAppPage(page){
 if(!state.user||!(page==='books'||Object.prototype.hasOwnProperty.call(primaryPageDialogs,page)))return false;
 if(activeAppPage===page){window.scrollTo({top:0,behavior:'smooth'});return true;}
 const previous=primaryPageDialogs[activeAppPage];
 if(previous&&$(previous).open){
  if(['add','account','details','share'].includes(activeAppPage)){
   if(!canDiscardEditor(previous))return false;
  }else if(activeAppPage==='communities'){
   const form=$('createCommunityForm');
   const draftVisible=!form.hidden && $('communityDetail').hidden;
   const hasDraft=!!(String(form.elements.nombre?.value||'').trim()||String(form.elements.descripcion?.value||'').trim());
   if(draftVisible&&hasDraft&&!confirm('Hay una comunidad sin guardar. ¿Quieres cambiar de sección?'))return false;
  }else if(activeAppPage==='messages'){
   const reply=$('mailboxReplyForm');
   if(!reply.hidden&&String(reply.elements.mensaje?.value||'').trim()&&!confirm('Hay un mensaje sin enviar. ¿Quieres cambiar de sección?'))return false;
  }
 }
 changingAppPage=true;
 activeAppPage=page;
 if(previous&&$(previous).open)closeDialog(previous,true);
 $('collectionPage').hidden=page!=='books';
 const target=primaryPageDialogs[page];
 if(target&&!$(target).open)$(target).show();
 changingAppPage=false;
 renderActiveNav();
 window.scrollTo({top:0,behavior:'instant'});
 requestAnimationFrame(updateFloatingSearch);
 return true;
}
function closeDialog(id,force=false){if(!force && !canDiscardEditor(id))return false;
 if(id==='shareCopyDialog')state.sharingCopyId=null;
 if(Object.prototype.hasOwnProperty.call(otherDialogBaselines,id))otherDialogBaselines[id]=null;
 if(id==='bookDialog'){hideLookupActivities();stopCamera();state.coverAutoSeq++;state.lookupSeq++;state.coverLoadingAdd=false;}if($(id).open)$(id).close();if(Object.prototype.hasOwnProperty.call(editorBaselines,id))editorBaselines[id]=null;
 if(!changingAppPage&&primaryPageDialogs[activeAppPage]===id){
  activeAppPage='books';$('collectionPage').hidden=false;renderActiveNav();window.scrollTo({top:0,behavior:'instant'});
 }
 if(id==='metadataDialog'&&!force&&returnToEdition){
  const card=$('bookGrid').querySelector(`[data-edition="${Number(returnToEdition)}"]`);
  if(card)requestAnimationFrame(()=>card.scrollIntoView({block:'center',behavior:'instant'}));
 }
 return true;}
/** Las propuestas son cubiertas de catálogos bibliográficos, no imágenes genéricas. */
function previewAddCover(url){
 const cover=safeUrl(url);$('previewCover').hidden=!cover;$('coverPlaceholder').hidden=!!cover;
 if(cover)$('previewCover').src=cover;else $('previewCover').removeAttribute('src');
}
/** La portada inicial es independiente del selector manual: se busca y se muestra en la ficha. */
function defaultCoverStatus(message){$('defaultCoverStatus').textContent=message;}
function coverImageLoads(url,ms=3500){
 return new Promise(resolve=>{
  const img=new Image();img.referrerPolicy='no-referrer';let done=false;
  const finish=ok=>{if(done)return;done=true;clearTimeout(timer);img.onload=null;img.onerror=null;resolve(ok);};
  const timer=setTimeout(()=>finish(false),ms);
  img.onload=()=>finish(true);img.onerror=()=>finish(false);img.src=url;
 });
}
/** Al consultar ISBN, la primera portada canónica válida se ve sin abrir el buscador. */
async function selectInitialCover(book,isbn,lookupSeq){
 const lib=state.libraryId,seq=++state.coverAutoSeq;
 const alive=()=>state.coverAutoSeq===seq && state.lookupSeq===lookupSeq && $('bookDialog').open
  && lib===state.libraryId && $('isbn').value.trim()===isbn && !state.coverTouchedAdd;
 state.coverLoadingAdd=true;$('saveBook').disabled=true;showActivity('defaultCoverStatus',true);
 try{
  const canonical=safeUrl(book?.portada_url||'');
  if(canonical){
   defaultCoverStatus('Comprobando la portada de la edición…');
   previewAddCover(canonical);
   if(await coverImageLoads(canonical)){
    if(alive())defaultCoverStatus('Portada de la ficha bibliográfica. Puedes cambiarla si quieres.');
    return;
   }
   if(!alive())return;
   previewAddCover('');
  }
  if(!alive())return;
  defaultCoverStatus('Buscando automáticamente una portada en nuestras fuentes…');
  const params='&isbn='+encodeURIComponent(isbn)+'&titulo='+encodeURIComponent($('titulo').value.trim())
   +'&autores='+encodeURIComponent($('autores').value.trim())+'&editorial='+encodeURIComponent($('editorial').value.trim());
  // Ejecutamos catálogos y Hardcover a la vez, eligiendo la primera imagen válida.
  // La respuesta lenta o rota de un proveedor nunca bloquea al resto.
  const firstValid=async action=>{
   try{
    const result=await request(action,null,params);
    const candidates=Array.isArray(result?.candidates)?result.candidates:[];
    for(const c of candidates){
     const url=safeUrl(c.url);if(!url||!alive()||(!c.isbn_exacto&&c.coincidencia==='Aproximada'))continue;
     if(await coverImageLoads(url))return {url,fuente:String(c.fuente||'catálogo')};
    }
   }catch(e){}
   throw new Error('Fuente sin portada válida');
  };
  const best=await Promise.race([
   Promise.any([firstValid('cover_candidates'),firstValid('cover_hardcover_candidates')]).catch(()=>null),
   new Promise(resolve=>setTimeout(()=>resolve(null),14000))
  ]);
  if(!alive())return;
  if(best){
   selectCoverUrl('Add',best.url);
   defaultCoverStatus('Portada propuesta automáticamente · '+best.fuente+'. Puedes cambiarla.');
   return;
  }
  if(alive()){
   // Si falló la URL original, no guardar una imagen rota como portada de la edición.
   state.coverChoiceAdd='';previewAddCover('');
   defaultCoverStatus('No se ha encontrado una portada disponible. Puedes buscar otra o dejarla vacía.');
  }
 }catch(e){
  if(alive()){
   state.coverChoiceAdd='';previewAddCover('');
   defaultCoverStatus('No se pudo obtener una portada automáticamente. Puedes buscar otra.');
  }
 }finally{
  if(state.coverAutoSeq===seq){state.coverLoadingAdd=false;$('saveBook').disabled=false;showActivity('defaultCoverStatus',false);}
 }
}
function clearCoverChoices(target){
 state['coverSeq'+target]++;state['coverUrlSeq'+target]++;
 state[target==='Add'?'coverChoiceAdd':'coverChoiceMeta']=null;
 state['coverTouched'+target]=false;
 $('coverPicker'+target).hidden=true;$('coverChoices'+target).innerHTML='';$('coverStatus'+target).textContent='';showActivity('coverStatus'+target,false);
 $('coverDebug'+target).replaceChildren();
 $('coverUrl'+target).value='';$('coverUrlStatus'+target).textContent='';
}
function showCurrentMetadataCover(url){
 const safe=safeUrl(url);$('metadataCover').hidden=!safe;
 $('metadataCoverText').textContent=safe?'Portada actual de esta biblioteca':'Actualmente sin portada';
 if(safe)$('metadataCover').src=safe;else $('metadataCover').removeAttribute('src');
}
function coverQuerySuggestion(title,authors,publisher){
 return [title,authors].map(s=>String(s||'').trim()).filter(Boolean).join(' ').slice(0,160);
}
/** Google Imágenes se abre sin API: solo se genera una URL de búsqueda. */
function googleCoverSearchUrl(query){
 return 'https://www.google.com/search?tbm=isch&hl=es&q='+encodeURIComponent(query);
}
function updateGoogleCoverLink(target){
 const f=$(target==='Add'?'bookForm':'metadataForm');
 const text=coverQuerySuggestion(f.elements.titulo.value,f.elements.autores.value,f.elements.editorial.value)
  || (target==='Add'?$('isbn').value.trim():String(state.selectedBook?.isbn13||''));
 const query=/(?:portada|cubierta|cover)/i.test(text)?text:text+' portada libro';
 $('coverGoogle'+target).href=googleCoverSearchUrl(query.trim()||'portada libro');
}
/** La imagen se solicita únicamente al navegador; PHP no descarga URLs externas. */
function externalCoverUrl(raw){
 const url=safeUrl(String(raw||'').trim());
 if(!url||url.length>900)return '';
 try{
  const u=new URL(url),host=u.hostname.toLowerCase().replace(/\.$/,'');
  if(u.username||u.password||u.port||!host.includes('.')||host==='localhost'||/\.(?:localhost|local|lan|internal|home|test|invalid|example)$/.test(host)||/^\d{1,3}(?:\.\d{1,3}){3}$/.test(host)||host.startsWith('['))return '';
 }catch{return '';}
 return url;
}
async function applyExternalCover(target){
 const isAdd=target==='Add',dialog=$(isAdd?'bookDialog':'metadataDialog');
 const status=$('coverUrlStatus'+target),value=$('coverUrl'+target).value;
 const url=externalCoverUrl(value),seq=++state['coverUrlSeq'+target];
 if(!url){status.textContent='Pega una dirección HTTPS de imagen válida (no una página de Google ni una URL local).';return;}
 status.textContent='Comprobando que se puede mostrar la imagen…';
 const img=new Image();img.referrerPolicy='no-referrer';
 img.onload=()=>{
  if(!dialog.open||seq!==state['coverUrlSeq'+target])return;
  const options=$('coverChoices'+target);
  options.querySelector('[data-manual-cover]')?.remove();
  const label=document.createElement('label');label.className='cover-option';label.dataset.manualCover='true';
  const radio=document.createElement('input');radio.type='radio';radio.name='coverChoice'+target;radio.value=url;radio.checked=true;
  const preview=document.createElement('img');preview.src=url;preview.alt='Portada elegida mediante URL externa';preview.referrerPolicy='no-referrer';
  const name=document.createElement('strong');name.textContent='Portada elegida de Internet';
  const source=document.createElement('span');source.className='cover-source';source.textContent='URL externa · Selección manual';
  label.append(radio,preview,name,source);options.append(label);
  state['coverTouched'+target]=true;
  selectCoverUrl(target,url);
  status.textContent=isAdd?'Portada seleccionada.':'Portada seleccionada. Pulsa «Guardar ficha» para conservarla.';
 };
 img.onerror=()=>{
  if(seq!==state['coverUrlSeq'+target]||!dialog.open)return;
  status.textContent='Esa dirección no muestra una imagen accesible. En Google Imágenes, abre la imagen original y copia su dirección (no la página web).';
 };
 img.src=url;
}
/** Una sola vía para elegir y previsualizar una portada: automática o manual. */
function selectCoverUrl(target,url){
 const cover=safeUrl(url);
 state[target==='Add'?'coverChoiceAdd':'coverChoiceMeta']=cover;
 if(target==='Add')previewAddCover(cover);else showCurrentMetadataCover(cover);
}
function renderCoverDebug(target,v){
 const panel=$('coverDebug'+target);panel.replaceChildren();
 const heading=document.createElement('p');
 const searches=Array.isArray(v.searches)?v.searches:[];
 heading.textContent=`${v.received||0} registros recibidos (pueden repetirse) · ${(v.candidates||[]).length} imágenes propuestas. ${searches.some(x=>x.estado!=='ok'&&x.estado!=='no configurado')?'Algunas fuentes no respondieron.':''}`;
 panel.append(heading);
 const ul=document.createElement('ul');
 for(const item of searches){
  const li=document.createElement('li');
  li.textContent=`${item.fuente}: ${item.consulta} — ${item.estado==='ok'?item.recibidos+' resultados':item.estado==='no configurado'?'no configurado (opcional)': 'servicio no disponible'}`;
  ul.append(li);
 }
 panel.append(ul);
}
// v0.2.58 · Resultados progresivos (dos consultas reales, hasta cinco propuestas).
// Los números aumentan SOLO cuando responde una fuente: no simulamos porcentajes.
async function searchAddCovers(){
 if(!$('bookDialog').open)return;
 const isbn=$('isbn').value.trim();
 const title=$('titulo').value.trim(),authors=$('autores').value.trim(),publisher=$('editorial').value.trim();
 const seq=++state.coverSeqAdd,lib=state.libraryId,lookup=state.lookupSeq;
 const options=$('coverChoicesAdd'),status=$('coverStatusAdd');
 const valid=()=>seq===state.coverSeqAdd && lib===state.libraryId && lookup===state.lookupSeq && $('bookDialog').open && addWizardStep===2;
 options.replaceChildren();
 $('coverPickerAdd').hidden=false;
 updateGoogleCoverLink('Add');
 if(!isbn&&!title){status.textContent='Escribe el título para buscar portadas.';return;}
 const seen=new Set(),pending=new Set(['Google Books y Open Library','Hardcover']);
 const sources=new Set(),errors=[],urls=[];
 const updateStatus=()=>{
  if(!valid())return;
  const count=options.querySelectorAll('label.add-cover-option').length;
  if(pending.size){
   const searching=pending.size===2?'Google Books, Open Library y Hardcover':[...pending][0];
   status.textContent=`${count} de 5 portadas encontradas · Buscando en ${searching}…`;
   return;
  }
  status.textContent=count
   ?`${count} ${count===1?'portada encontrada':'portadas encontradas'}${sources.size?' · '+[...sources].join(', '):''}. Elige la que corresponda a tu edición.`
   :'No se encontraron portadas. Prueba con Google Imágenes o pega un enlace directo.';
  if(errors.length)status.textContent+=' Algunas fuentes no respondieron.';
 };
 const pickFirst=()=>{
  // No modificar la portada que el usuario haya seleccionado expresamente.
  if(state.coverTouchedAdd)return;
  if(options.querySelector('input[name="coverChoiceAdd"]:checked'))return;
  const first=options.querySelector('input[name="coverChoiceAdd"]');
  if(first){first.checked=true;selectCoverUrl('Add',first.value);}
 };
 const append=(raw,source)=>{
  if(!valid())return;
  const url=safeUrl(raw);
  if(!url||seen.has(url)||urls.length>=5)return;
  seen.add(url);urls.push(url);sources.add(source);
  const label=document.createElement('label');label.className='cover-option add-cover-option';
  const radio=document.createElement('input');radio.type='radio';radio.name='coverChoiceAdd';radio.value=url;
  const img=document.createElement('img');img.src=url;img.alt='Propuesta de portada '+urls.length;img.loading='lazy';img.referrerPolicy='no-referrer';
  const caption=document.createElement('span');caption.className='cover-source';caption.textContent=source;
  img.onerror=()=>{
   const selected=radio.checked;
   label.remove();
   if(selected && !state.coverTouchedAdd){
    const next=options.querySelector('input[name="coverChoiceAdd"]');
    if(next){next.checked=true;selectCoverUrl('Add',next.value);}else selectCoverUrl('Add','');
   }
   updateStatus();
  };
  label.append(radio,img,caption);
  // La cubierta de la ficha conserva su prioridad, aunque otros servicios respondan primero.
  options.append(label);
  pickFirst();
  updateStatus();
 };
 const canonical=safeUrl(state.bookMeta?.portada_url||'');
 if(canonical)append(canonical,'Portada de la ficha');
 updateStatus();showActivity('coverStatusAdd',true);
 const params='&isbn='+encodeURIComponent(isbn)+'&titulo='+encodeURIComponent(title)+'&autores='+encodeURIComponent(authors)+'&editorial='+encodeURIComponent(publisher);
 const providers=[
  {action:'cover_candidates',label:'Google Books y Open Library'},
  {action:'cover_hardcover_candidates',label:'Hardcover'}
 ];
 try{
  await Promise.all(providers.map(async provider=>{
   try{
    const result=await request(provider.action,null,params);
    if(!valid())return;
    for(const c of (Array.isArray(result?.candidates)?result.candidates:[])){
     if(urls.length>=5)break;
     append(c.url,String(c.fuente||provider.label));
    }
   }catch(err){if(valid())errors.push(provider.label);}
   finally{pending.delete(provider.label);updateStatus();}
  }));
  if(valid()&&!options.querySelector('input[name="coverChoiceAdd"]:checked')&&!state.coverTouchedAdd)selectCoverUrl('Add','');
 }finally{if(seq===state.coverSeqAdd)showActivity('coverStatusAdd',false);}
}
async function searchCovers(target){
 if(target==='Add')return searchAddCovers();
 const isAdd=target==='Add',dialog=$(isAdd?'bookDialog':'metadataDialog');
 if(!dialog.open)return;
 if(isAdd){state.coverAutoSeq++;state.coverLoadingAdd=false;$('saveBook').disabled=false;}
 const lib=state.libraryId,seq=++state['coverSeq'+target];
 const f=$(isAdd?'bookForm':'metadataForm');
 const isbn=isAdd?$('isbn').value.trim():(state.selectedBook?.isbn13||'');
 const titulo=f.elements.titulo.value.trim(),autores=f.elements.autores.value.trim(),editorial=f.elements.editorial.value.trim();
 if(!titulo&&!isbn){toast('Introduce un título o ISBN.',true);return;}
 const area=$('coverPicker'+target),options=$('coverChoices'+target),status=$('coverStatus'+target);
 area.hidden=false;
 updateGoogleCoverLink(target);
 options.replaceChildren();$('coverDebug'+target).replaceChildren();
 $('coverUrl'+target).value='';$('coverUrlStatus'+target).textContent='';state['coverUrlSeq'+target]++;
 status.textContent='Buscando en Open Library, Google Books y Hardcover por ISBN, título y autor…';showActivity('coverStatus'+target,true);
 const choiceKey=isAdd?'coverChoiceAdd':'coverChoiceMeta';
 const chosen=state[choiceKey];
 const currentCover=chosen!==null?safeUrl(chosen):safeUrl(isAdd?(state.bookMeta?.portada_url||''):(state.selectedBook?.portada_url||''));
 // Buscar alternativas nunca sustituye ni borra la portada de la ficha.
 const empty=document.createElement('label');empty.className='cover-option';
 empty.innerHTML='<input type="radio" name="coverChoice'+target+'" value=""'+(!currentCover?' checked':'')+'><span class="cover-empty-icon">Sin portada</span><strong>Dejar sin portada</strong><span class="cover-source">No seleccionar imagen</span>';
 options.append(empty);
 try{
  const params='&isbn='+encodeURIComponent(isbn)+'&titulo='+encodeURIComponent(titulo)+'&autores='+encodeURIComponent(autores)+'&editorial='+encodeURIComponent(editorial);
  // Peticiones concurrentes: un fallo de Hardcover nunca bloquea Open Library/Google Books.
  const primary=request('cover_candidates',null,params).then(x=>x).catch(e=>({candidates:[],searches:[{fuente:'Catálogos',consulta:'',estado:'error'}],received:0}));
  const hardcover=isbn||titulo
   ?request('cover_hardcover_candidates',null,params).then(x=>x).catch(e=>({candidates:[],searches:[{fuente:'Hardcover',consulta:'',estado:'error'}],received:0}))
   :Promise.resolve({candidates:[],searches:[],received:0});
  const results=await Promise.all([primary,hardcover]);
  const all=results.flatMap(v=>Array.isArray(v.candidates)?v.candidates:[]);
  const seen=new Set();
  const v={candidates:all.filter(c=>{if(!c?.url||seen.has(c.url))return false;seen.add(c.url);return true;}).slice(0,12),
   searches:results.flatMap(v=>Array.isArray(v.searches)?v.searches:[]),
   received:results.reduce((n,v)=>n+(Number(v.received)||0),0)};
  if(state['coverSeq'+target]!==seq||!dialog.open||state.libraryId!==lib)return;
  renderCoverDebug(target,v);
  const candidates=Array.isArray(v.candidates)?v.candidates.slice(0,12):[];
  let shown=0;
  let previousSource='';
  // Agrupar por proveedor: evita que los resultados de Google oculten los demás.
  const grouped=[...candidates].sort((a,b)=>{
   const order={'Open Library':0,'Google Books':1,'Hardcover':2};
   return (order[a.fuente]??9)-(order[b.fuente]??9);
  });
  for(const c of grouped){
   const url=safeUrl(c.url);if(!url)continue;
   const sourceName=String(c.fuente||'Otra fuente');
   if(sourceName!==previousSource){
    previousSource=sourceName;
    const groupTitle=document.createElement('div');groupTitle.className='cover-source-group';groupTitle.textContent=sourceName;
    options.append(groupTitle);
   }
   const label=document.createElement('label');label.className='cover-option';
   const radio=document.createElement('input');radio.type='radio';radio.name='coverChoice'+target;radio.value=url;radio.checked=(url===currentCover);
   const img=document.createElement('img');img.src=url;img.alt='Portada candidata: '+String(c.titulo||'libro');img.loading='lazy';img.referrerPolicy='no-referrer';
   const name=document.createElement('strong');name.textContent=c.titulo||'Portada posible';
   const source=document.createElement('span');source.className='cover-source';source.textContent=c.fuente+(c.isbn_exacto?' · ISBN coincidente':' · '+String(c.coincidencia||'otra edición posible'))+(c.editorial?' · '+c.editorial:'');
   img.onerror=()=>{
    const wasSelected=radio.checked;
    label.remove();
    // Si falló la propuesta marcada, probar la siguiente antes de renunciar a la portada.
    if(wasSelected){
     const next=options.querySelector('label.cover-option input[type="radio"]:not([value=""])');
     const fallback=next||options.querySelector('input[value=""]');
     if(fallback){fallback.checked=true;selectCoverUrl(target,fallback.value);}
    }
    status.textContent='Alguna imagen ya no está disponible. Puedes elegir otra portada o dejarla vacía.';
   };
   label.append(radio,img,name,source);options.append(label);shown++;
  }
  status.textContent=shown
   ?(currentCover?'Tu portada actual sigue seleccionada. Elige otra imagen solo si quieres cambiarla.':'Elige una portada de las propuestas o deja la ficha sin portada.')
   :'No se encontraron portadas. Prueba con Google Imágenes o deja la ficha sin portada.';
  if(Array.isArray(v.searches)&&v.searches.some(x=>x.estado!=='ok'&&x.estado!=='no configurado'))status.textContent+=' Consulta «Ver consultas y resultados» para comprobar errores de las fuentes.';
 }catch(e){if(state['coverSeq'+target]===seq&&dialog.open)status.textContent='No se pudieron consultar portadas: '+e.message+'. Puedes probar Google Imágenes o dejar la portada vacía.';}
 finally{if(state['coverSeq'+target]===seq)showActivity('coverStatus'+target,false);}
}

/** Diagnóstico de ISBN exacto; no intenta deducir páginas de otras ediciones. */
function showPagesDiagnostic(mode,book){
 const details=$('pagesDiagnostic'+mode), target=$('pagesDiagnostic'+mode+'Text');
 if(!details||!target)return;
 const rows=book?.diagnostico_paginas;
 if(!Array.isArray(rows)||!rows.length){details.hidden=true;details.open=false;target.textContent='';return;}
 const lines=rows.map(r=>{
  const pageList=Array.isArray(r.paginas)&&r.paginas.length ? r.paginas.join(', ')+' páginas' : 'sin dato de páginas';
  return `${r.fuente} · ${r.consulta}: ${r.estado}; ${r.isbn_exacto} coincidencias exactas / ${r.registros} registros; ${pageList}.`;
 });
 const values=[...new Set(rows.flatMap(r=>Array.isArray(r.paginas)?r.paginas:[]))];
 if(values.length>1)lines.unshift('ATENCIÓN: varias fuentes dan números distintos ('+values.join(' / ')+'). Comprueba tu ejemplar antes de guardar.\n');
 else if(!values.length)lines.unshift('Las respuestas consultadas no informan del número de páginas para este ISBN. Puedes rellenarlo manualmente.\n');
 else lines.unshift('Número de páginas localizado para este ISBN: '+values[0]+'.\n');
 target.textContent=lines.join('\n');details.hidden=false;
}
function fillBook(book){
 clearCoverChoices('Add');
 showPagesDiagnostic('Add',book);state.bookMeta={...book};for(const f of ['titulo','autores','editorial','anio_publicacion','paginas'])$(f).value=book[f]||'';
 state.genreSelections.Add=(book.generos||[]).map(g=>Number(g.id)).slice(0,3);
 if(!state.genreSelections.Add.length&&book.genero){const names={novela:'Novela',ensayo:'Ensayo',poesia:'Poesía',comic:'Cómic',otro:'Otro'};const found=state.genres.find(g=>g.nombre===names[book.genero]);if(found)state.genreSelections.Add=[Number(found.id)];}
 renderGenrePicker('Add');updatePersonalPicker('Add',0);
 previewAddCover(book.portada_url||'');
 defaultCoverStatus(safeUrl(book.portada_url||'')?'Portada incluida en la ficha bibliográfica.':'La portada se mostrará aquí al buscar el ISBN.');
}
// v0.2.43 · alta guiada sin modificar el contrato del API ni perder campos.
let addWizardStep=1;
/** Valida el dígito de control, igual que isbn_parts() del servidor. */
function isValidIsbn(value){
 const raw=String(value||'').toUpperCase().replace(/[^0-9X]/g,'');
 if(/^[0-9]{9}[0-9X]$/.test(raw)){
  let sum=0;for(let i=0;i<10;i++)sum+=(10-i)*(raw[i]==='X'?10:Number(raw[i]));
  return sum%11===0;
 }
 if(!/^(978|979)[0-9]{10}$/.test(raw))return false;
 let sum=0;for(let i=0;i<13;i++)sum+=Number(raw[i])*(i%2?3:1);
 return sum%10===0;
}
function hideManualIsbn(){
 $('isbnManualPanel').hidden=true;
 $('showManualIsbn').setAttribute('aria-expanded','false');
}
function showManualIsbn(focus=false){
 // Solo una opción desplegada: nunca mostrar la cámara y el formulario a la vez.
 if(state.scanning||!$('scanArea').hidden)stopCamera();
 const panel=$('isbnManualPanel');
 panel.hidden=false;
 $('showManualIsbn').setAttribute('aria-expanded','true');
 if(focus)$('isbn').focus();
}
function resetIdentifyMode(){
 stopCamera();
 hideManualIsbn();
}
function updateIdentifyContinue(){
 const next=$('addIdentifyNext');if(!next)return;
 next.hidden=!isValidIsbn($('isbn').value);
}
/** Campos bibliográficos opcionales que el ISBN no ha podido completar. */
function refreshAddMissingFieldsWarning(){
 const warning=$('addMissingFieldsWarning');if(!warning)return;
 const form=$('bookForm');
 const missing=[
  ['autores','autor'],['editorial','editorial'],['anio_publicacion','año de edición'],['paginas','número de páginas']
 ].filter(([name])=>!String(form.elements[name]?.value||'').trim()).map(([,label])=>label);
 if(!safeUrl(state.coverChoiceAdd===null?(state.bookMeta?.portada_url||''):state.coverChoiceAdd))missing.push('portada');
 if(!missing.length){warning.hidden=true;warning.replaceChildren();return;}
 const lead=document.createElement('strong');lead.textContent='Ficha incompleta';
 const message=document.createElement('span');
 message.textContent='Faltan estos datos: '+missing.join(', ')+'. Puedes continuar y guardar el libro sin rellenarlos.';
 const back=document.createElement('button');back.type='button';back.className='linkbtn';back.textContent='Volver a completar la ficha';
 back.addEventListener('click',()=>setAddWizardStep(2));
 warning.replaceChildren(lead,message,back);warning.hidden=false;
}
function updateAddBookSummary(){
 const f=$('bookForm');
 const title=String(f.elements.titulo.value||'').trim()||'Libro sin título';
 const author=String(f.elements.autores.value||'').trim()||'Autor sin indicar';
 const isbn=String(f.elements.isbn.value||'').trim();
 const summary=$('addBookSummary');
 summary.replaceChildren();
 const heading=document.createElement('strong');heading.textContent=title;
 const caption=document.createElement('span');caption.textContent=author+(isbn?' · ISBN '+isbn:' · Sin ISBN');
 summary.append(heading,caption);
}
function setAddWizardStep(step,scroll=true){
 step=Number(step);
 if(!Number.isInteger(step)||step<1||step>3)return false;
 if(step>addWizardStep+1)return false;
 if(step===2 && addWizardStep===1 && !isValidIsbn($('isbn').value) && !state.bookMeta?.manualNoIsbn && !state.bookMeta?.existingEdition){
  toast('Introduce un ISBN válido o elige «Mi libro no tiene ISBN».',true);return false;
 }
 if(step===3){
  // El título es el único dato bibliográfico obligatorio para guardar.
  const title=$('titulo');
  if(!String(title.value||'').trim()){
   if(addWizardStep!==2)setAddWizardStep(2,false);
   toast('Escribe el título del libro para continuar.',true);
   title.focus();return false;
  }
  if(!title.checkValidity()){title.reportValidity();title.focus();return false;}
  updateAddBookSummary();
  refreshAddMissingFieldsWarning();
 }
 if(step>1 && state.scanning)stopCamera();
 const enteringReview=step===2&&addWizardStep===1;
 addWizardStep=step;
 for(const [number,id] of [[1,'addStepIdentify'],[2,'addStepReview'],[3,'addStepSave']]){
  $(id).hidden=step!==number;
 }
 $('addWizardSaveActions').hidden=step!==3;
 if(step===2){
  $('addReviewLookupStatus').textContent=$('lookupStatus').textContent;
  if(enteringReview)void searchAddCovers();
 }
 document.querySelectorAll('#bookDialog [data-add-step-button]').forEach(button=>{
  const n=Number(button.dataset.addStepButton);
  button.classList.toggle('is-active',n===step);
  button.classList.toggle('is-completed',n<step);
  if(n===step)button.setAttribute('aria-current','step');else button.removeAttribute('aria-current');
  button.setAttribute('aria-disabled',String(n>step));
 });
 if(scroll)$('bookDialog').querySelector('.add-wizard-progress').scrollIntoView({block:'start',behavior:'smooth'});
 return true;
}
function openAdd(isbn='',book=null){
 if(!canWrite()||!navigateAppPage('add'))return;
 resetIdentifyMode();
 $('bookForm').reset();$('addMissingFieldsWarning').hidden=true;$('existingNotice').hidden=true;$('lookupStatus').textContent='';$('retryExternal').hidden=true;$('webIsbnSearch').hidden=true;fillBook(book||{fuente:'manual'});
 state.bookMeta.existingEdition=book?.edicion_id||null;
 state.bookMeta.manualNoIsbn=false;
 $('newOwner').innerHTML=ownerOptions(state.user.id);
 $('isbn').value=isbn;if(isbn)showManualIsbn(false);updateIdentifyContinue();$('saveBook').textContent='Guardar ejemplar';$('saveBook').disabled=false;
 setAddWizardStep(book?2:1,false);
 if(book)void searchAddCovers();
 resetEditorBaseline('bookDialog');
 if(isbn)lookupIsbn();
}
async function lookupIsbn(forceExternal=false){
 const isbn=$('isbn').value.trim();if(!isValidIsbn(isbn)){toast('Introduce un ISBN-10 o ISBN-13 válido (comprueba el dígito de control).',true);return;}
 const seq=++state.lookupSeq;state.coverAutoSeq++;state.coverLoadingAdd=false;showActivity('defaultCoverStatus',false);$('saveBook').disabled=true;
 const btn=$('lookupBtn');btn.disabled=true;$('lookupStatus').textContent='Buscando datos bibliográficos del ISBN…';showActivity('lookupStatus',true);$('existingNotice').hidden=true;$('webIsbnSearch').hidden=true;
 try{
  const v=await request('lookup',null,'&isbn='+encodeURIComponent(isbn)+(forceExternal?'&external=1':''));
  if(state.lookupSeq!==seq||$('isbn').value.trim()!==isbn||!$('bookDialog').open)return; // no mezclar lecturas consecutivas
  $('isbn').value=v.isbn13;updateIdentifyContinue();
  if(v.found){
   const existingEdition=state.bookMeta.existingEdition||null;
   fillBook(v.book);state.bookMeta.existingEdition=existingEdition;
   $('lookupStatus').textContent=v.cached?'Metadatos del catálogo. Si faltan datos, prueba las fuentes externas.':'Datos de '+({openlibrary:'Open Library',googlebooks:'Google Books',bne:'Biblioteca Nacional de España'}[v.book.fuente]||'catálogo externo')+'. Comprueba la edición antes de guardar.';
  }else if(forceExternal){
   $('lookupStatus').textContent='Ninguna fuente externa ha encontrado datos para este ISBN. Se conserva la ficha que ya tenías.';
  }else{
   $('lookupStatus').textContent='ISBN válido, pero no se han encontrado metadatos. Puedes escribirlos manualmente o reintentar.';
   fillBook({fuente:'manual'});
  }
  $('retryExternal').hidden=Boolean(v.found);
  // La búsqueda web es manual y no importa ni modifica datos automáticamente.
  // Nunca se añade un ISBN a la ficha si no se ha validado su código de control.
  const webLink=$('webIsbnSearch');
  webLink.href='https://www.google.com/search?q='+encodeURIComponent('"'+v.isbn13+'" libro editorial');
  webLink.hidden=Boolean(v.found);
  if(v.existing.length){
   $('existingNotice').hidden=false;
   $('existingNotice').textContent='Este ISBN ya está en esta biblioteca: '+v.existing.map(x=>x.cantidad+' de '+x.propietario).join(', ')+'. Puedes añadir otro ejemplar sin crear una ficha duplicada.';
   $('saveBook').textContent='Añadir otro ejemplar';
  }else{$('saveBook').textContent='Guardar ejemplar';}
  // Tras encontrar metadatos, mostramos la revisión sin más pulsaciones.
  // Cuando el ISBN es válido pero no hay ficha, también se puede editar manualmente.
  if(addWizardStep===1)setAddWizardStep(2);
  else if(addWizardStep===2)void searchAddCovers(); // Reconsultar metadatos actualiza también las portadas.
  // La lista de hasta cinco portadas se consulta al abrir la revisión.
 }catch(e){if(state.lookupSeq===seq){$('lookupStatus').textContent=e.message;toast(e.message,true);}}
 finally{if(state.lookupSeq===seq){showActivity('lookupStatus',false);btn.disabled=false;if(!state.coverLoadingAdd)$('saveBook').disabled=false;$('addReviewLookupStatus').textContent=$('lookupStatus').textContent;}}
}
function isbnFromScan(text){
 const code=String(text||'').replace(/[^0-9X]/gi,'');
 return (/^(978|979)\d{10}$/.test(code)||/^[0-9]{9}[0-9X]$/i.test(code))?code:null;
}
function acceptScanned(text){
 const code=isbnFromScan(text);
 if(!code)return false;
 stopCamera();showManualIsbn(false);$('isbn').value=code;updateIdentifyContinue();lookupIsbn();return true;
}
function currentVideoTrack(){
 return $('scannerVideo').srcObject?.getVideoTracks?.()[0]||null;
}
async function scanConstraint(property,value){
 const track=state.cameraTrack;
 if(!track||track.readyState!=='live')return;
 // Las capacidades adicionales dependen del hardware/navegador.
 const advanced={};advanced[property]=value;
 try{await track.applyConstraints({advanced:[advanced]});}
 catch(e){toast('Este ajuste no está disponible en esta cámara.',true);}
}
async function configureCameraFeatures(){
 const track=currentVideoTrack();if(!track||!state.scanning)return;
 state.cameraTrack=track;state.cameraTorch=false;
 const cap=typeof track.getCapabilities==='function'?track.getCapabilities():{};
 $('zoomRow').hidden=true;$('scanTorch').hidden=true;
 if(cap.zoom && Number.isFinite(cap.zoom.max) && cap.zoom.max>cap.zoom.min){
  const z=$('scanZoom');z.min=String(cap.zoom.min);z.max=String(cap.zoom.max);z.step=String(cap.zoom.step>0?cap.zoom.step:0.1);
  const base=Number(track.getSettings?.().zoom||cap.zoom.min);
  // Moderado por defecto: más aumento puede degradar el enfoque cercano.
  const target=Math.min(cap.zoom.max,Math.max(cap.zoom.min,base,1.5));
  state.cameraZoom=target;z.value=String(target);$('zoomValue').textContent=target.toFixed(1)+'×';
  $('zoomRow').hidden=false;
  if(target!==base)await scanConstraint('zoom',target);
 }
 if(!state.scanning)return;
 if(cap.torch){$('scanTorch').hidden=false;$('scanTorch').textContent='🔦 Encender luz';}
 if(Array.isArray(cap.focusMode)&&cap.focusMode.includes('continuous')){
  try{await track.applyConstraints({advanced:[{focusMode:'continuous'}]});}catch{}
 }
}
let cameraGuidanceTimers=[];
function clearCameraGuidance(){
 for(const timer of cameraGuidanceTimers)clearTimeout(timer);
 cameraGuidanceTimers=[];
 $('scanHint').textContent='';
 $('scanHint').removeAttribute('data-stage');
}
function startCameraGuidance(){
 clearCameraGuidance();
 const guide=$('scanHint');
 const show=(stage,message)=>{
  if(!state.scanning||$('scanArea').hidden)return;
  guide.dataset.stage=stage;
  guide.textContent=message;
 };
 // Primeros 2 segundos: sin avisos; solo el visor para escanear.
 cameraGuidanceTimers.push(setTimeout(()=>show('focus','Acerca o aleja la cámara para enfocar el código.'),2000));
 cameraGuidanceTimers.push(setTimeout(()=>show('light','Aumenta la luz de la sala.'),6000));
 cameraGuidanceTimers.push(setTimeout(()=>show('manual','Considera introducir manualmente ISBN 💀'),10000));
}
function stopCamera(){
 state.scanning=false;
 clearCameraGuidance();
 try{state.controls?.stop();}catch{}state.controls=null;state.cameraTrack=null;
 const video=$('scannerVideo');try{video.srcObject?.getTracks().forEach(t=>t.stop());}catch{}video.srcObject=null;
 $('scanArea').hidden=true;$('scanBtn').disabled=false;
 $('scanBtn').setAttribute('aria-expanded','false');
 $('scanTorch').hidden=true;$('zoomRow').hidden=true;
}
async function scanCamera(){
 // Cambiar a cámara cierra primero la entrada manual de ISBN.
 hideManualIsbn();
 if(!window.ZXingBrowser){toast('El lector no ha cargado. Comprueba la conexión.',true);return;}
 if(!navigator.mediaDevices?.getUserMedia){toast('La cámara requiere HTTPS (o localhost) y permisos.',true);return;}
 $('scanArea').hidden=false;$('scanBtn').disabled=true;state.scanning=true;
 $('scanBtn').setAttribute('aria-expanded','true');
 startCameraGuidance();
 try{
  // Un lector 1D reduce trabajo: los ISBN impresos usan códigos de barras lineales.
  const Reader=ZXingBrowser.BrowserMultiFormatOneDReader||ZXingBrowser.BrowserMultiFormatReader;
  const reader=new Reader();
  const controls=await reader.decodeFromConstraints({video:{facingMode:{ideal:'environment'},width:{ideal:1920},height:{ideal:1080},frameRate:{ideal:24}},audio:false},$('scannerVideo'),(result,error,ctrl)=>{
   if(!result||!state.scanning)return;
   const code=isbnFromScan(result.getText());
   if(!code)return;
   // Evita procesar varias lecturas seguidas del mismo ISBN.
   state.scanning=false;try{ctrl.stop();}catch{}acceptScanned(code);
  });
  if(state.scanning){state.controls=controls;await configureCameraFeatures();}
  else controls.stop();
 }catch(e){stopCamera();toast('No se ha podido abrir la cámara: '+e.message,true);}
}
async function scanPhoto(file){
 if(!file)return;
 if(!window.ZXingBrowser){toast('El lector no ha cargado. Comprueba la conexión.',true);return;}
 if(!file.type.startsWith('image/')){toast('Selecciona una imagen.',true);return;}
 stopCamera();$('lookupStatus').textContent='Leyendo fotografía...';
 const objectUrl=URL.createObjectURL(file);
 try{
  const Reader=ZXingBrowser.BrowserMultiFormatOneDReader||ZXingBrowser.BrowserMultiFormatReader;
  const result=await new Reader().decodeFromImageUrl(objectUrl);
  if(!acceptScanned(result.getText()))throw Error('La fotografía no contiene un ISBN reconocible.');
 }catch(e){$('lookupStatus').textContent='No se ha podido leer el ISBN de la foto. Acerca el código, evita reflejos o introdúcelo manualmente.';}
 finally{URL.revokeObjectURL(objectUrl);}
}
/** Edición unificada. Los datos bibliográficos son comunes; los borradores pertenecen a cada ejemplar. */
function metadataCopyById(id){return state.selectedBook?.ejemplares?.find(c=>Number(c.id)===Number(id))||null;}
function saveCurrentCopyDraft(){
 const id=state.activeCopyId,copy=metadataCopyById(id);
 if(!copy || !canManage(copy))return;
 const f=$('metadataForm');
 state.copyDrafts[id]={id:Number(id),ubicacion:f.elements.copy_ubicacion.value,
  notas:f.elements.copy_notas.value,estado_lectura:f.elements.copy_estado_lectura.value,
  propietario_usuario_id:Number(f.elements.copy_owner.value)||Number(copy.propietario_usuario_id)};
}
function loadMetadataCopy(id){
 const copy=metadataCopyById(id);if(!copy)return;
 state.activeCopyId=Number(id);
 const canEdit=canManage(copy),draft=state.copyDrafts[id]||copy,form=$('metadataForm');
 const title=copy.propietario_nombre||'Propietario desconocido';
 $('metadataCopySelect').value=String(copy.id);
 $('metadataCopyProvenance').textContent='Ejemplar #'+copy.id+' · Propietario: '+title+' · Registrado por: '+copy.registrado_por_nombre+' · '+String(copy.creado_en).slice(0,10)+(copy.prestamo_id?' · Prestado a '+copy.prestado_a:'');
 const ownerSelected=Number(draft.propietario_usuario_id);
 const memberExists=state.members.some(m=>Number(m.id)===ownerSelected);
 $('metadataCopyOwner').innerHTML=(memberExists?'':`<option value="${ownerSelected}">${esc(title)} (ya no es miembro)</option>`)+ownerOptions(ownerSelected);
 $('metadataOwnerRow').hidden=!admin()||!canEdit;
 for(const [name,value] of [['copy_ubicacion',draft.ubicacion||''],['copy_notas',draft.notas||''],['copy_estado_lectura',draft.estado_lectura||'pendiente'],['copy_owner',ownerSelected]]){
  form.elements[name].value=String(value);
  form.elements[name].disabled=!canEdit || (name==='copy_owner'&&!admin());
 }
 $('metadataDeleteCopy').hidden=!canEdit;
 $('metadataCopyReadOnly').hidden=canEdit;
}
// v0.2.44 · Vista de préstamos accesible desde Cuenta, sin diálogos flotantes.
let loansView='active',loansPage=1,loansGeneration=0;
function loanDate(value){
 if(!value||!/^\d{4}-\d{2}-\d{2}$/.test(String(value)))return '';
 const [y,m,d]=String(value).split('-');return `${d}/${m}/${y}`;
}
function loanItemMarkup(item){
 const cover=safeUrl(item.portada_url);
 const overdue=!item.fecha_devolucion && !!item.fecha_prevista && Number(item.vencido)===1;
 const title=esc(item.titulo||'Libro sin título');
 const status=item.fecha_devolucion?'Devuelto':overdue?'Vencido':'En préstamo';
 return `<article class="loan-record" data-loan-id="${Number(item.id)}">
   <div class="loan-record-cover">${cover?`<img src="${esc(cover)}" alt="Portada de ${title}" loading="lazy" referrerpolicy="no-referrer">`:'<span aria-hidden="true">▤</span>'}</div>
   <div class="loan-record-content">
     <div class="loan-record-heading"><h3>${title}</h3><span class="loan-status ${overdue?'loan-overdue':item.fecha_devolucion?'loan-returned':'loan-active'}">${status}</span></div>
     <p class="loan-record-owner">A: <strong>${esc(item.prestado_a)}</strong></p>
     <p class="muted small-text">${esc(item.biblioteca_nombre)} · Ejemplar #${Number(item.ejemplar_id)}</p>
     <div class="loan-dates"><span>Prestado: ${loanDate(item.fecha_prestamo)}</span>${item.fecha_devolucion?`<span>Devuelto: ${loanDate(item.fecha_devolucion)}</span>`:item.fecha_prevista?`<span>Previsto: ${loanDate(item.fecha_prevista)}</span>`:'<span>Sin fecha prevista</span>'}</div>
   </div>
   ${item.fecha_devolucion?'':`<button class="button outline small loan-return-btn" type="button" data-return-loan="${Number(item.ejemplar_id)}" data-library-id="${Number(item.biblioteca_id)}" data-title="${title}">Registrar devolución</button>`}
  </article>`;
}
async function loadLoansPanel(){
 if(activeAppPage!=='loans')return;
 const gen=++loansGeneration;
 const status=$('loansStatus');status.textContent='Consultando préstamos…';showActivity('loansStatus',true);
 $('loansTabActive').classList.toggle('is-active',loansView==='active');$('loansTabActive').setAttribute('aria-pressed',String(loansView==='active'));
 $('loansTabHistory').classList.toggle('is-active',loansView==='history');$('loansTabHistory').setAttribute('aria-pressed',String(loansView==='history'));
 try{
  const v=await request('loans_overview',null,'&estado='+encodeURIComponent(loansView)+'&pagina='+loansPage);
  if(gen!==loansGeneration || activeAppPage!=='loans')return;
  $('loansActiveCount').textContent=Number(v.counts?.active||0);
  $('loansOverdueCount').textContent=Number(v.counts?.overdue||0);
  $('loansHistoryCount').textContent=Number(v.counts?.history||0);
  const items=v.items||[];
  $('loansList').innerHTML=items.map(loanItemMarkup).join('');
  status.textContent=items.length?'':loansView==='active'?'No tienes préstamos activos.':'Todavía no hay devoluciones registradas.';
  $('loansPrev').hidden=v.page<=1;$('loansNext').hidden=v.page>=v.pages;
  $('loansPages').textContent=v.total?`Página ${v.page} de ${v.pages}`:'';
 }catch(err){if(gen!==loansGeneration)return;$('loansList').replaceChildren();status.textContent='No se han podido cargar los préstamos: '+err.message;$('loansPrev').hidden=true;$('loansNext').hidden=true;$('loansPages').textContent='';}
 finally{if(gen===loansGeneration)showActivity('loansStatus',false);}
}
function openLoansPanel(){
 if(!navigateAppPage('loans'))return;
 loansView='active';loansPage=1;loadLoansPanel();
}
function openLoanForBook(book){
 if(!book||!canWrite())return;
 const copies=book.ejemplares.filter(canManage);
 if(!copies.length)return;
 state.loanCopies=copies;
 const available=copies.filter(c=>!c.prestamo_id);
 const ordered=available.concat(copies.filter(c=>c.prestamo_id));
 $('loanCopySelect').innerHTML=ordered.map(c=>`<option value="${Number(c.id)}">#${Number(c.id)} · ${esc(c.propietario_nombre)} · ${c.prestamo_id?'Prestado':'Disponible'}</option>`).join('');
 $('loanTitle').textContent=book.titulo;
 $('loanForm').reset();$('loanCopySelect').value=String(ordered[0].id);
 refreshLoanCopy();$('loanDialog').showModal();markDialogClean('loanDialog');
}
function refreshLoanCopy(){
 const copy=state.loanCopies.find(c=>Number(c.id)===Number($('loanCopySelect').value));
 if(!copy)return;
 state.selected=copy;
 const returning=!!copy.prestamo_id;
 $('loanStartFields').hidden=returning;
 $('loanForm').elements.prestado_a.required=!returning;
 $('loanSubmit').textContent=returning?'Registrar devolución':'Registrar préstamo';
 $('loanCopyStatus').textContent=returning?'Prestado a '+copy.prestado_a+'. Se registrará la devolución de este ejemplar.':'Ejemplar disponible. Se prestará únicamente esta copia.';
}
function openMetadata(book){if(!book)return;state.selectedBook=book;
 const canEdit=canWrite(),f=$('metadataForm');
 for(const k of ['titulo','autores','editorial','anio_publicacion','descripcion','paginas']){
  f.elements[k].value=book[k]||'';f.elements[k].disabled=!canEdit;
 }
 state.genreSelections.Meta=(book.generos||[]).map(g=>Number(g.id)).slice(0,3);renderGenrePicker('Meta');updatePersonalPicker('Meta',book.valoracion_personal||0);
 state.copyDrafts={};state.activeCopyId=null;
 const copies=book.ejemplares||[];
 $('metadataCopySelect').innerHTML=copies.map(c=>`<option value="${Number(c.id)}">#${Number(c.id)} · ${esc(c.propietario_nombre)}${canManage(c)?'':' · Solo lectura'}</option>`).join('');
 const selected=copies.find(canManage)||copies[0];if(selected)loadMetadataCopy(selected.id);
 pendingMetadataSuggestions=null;showPagesDiagnostic('Meta',null);
 $('metadataSuggestions').hidden=true;$('metadataSuggestionRows').replaceChildren();
 $('metadataRefresh').hidden=!book.isbn13||!canEdit;
 $('metadataRefreshStatus').textContent=!canEdit?'Puedes consultar esta ficha. Solo los miembros con permiso pueden modificarla.':book.isbn13?'Puedes recuperar datos de fuentes externas, revisarlos y después guardar.':'La ficha no tiene ISBN para buscar automáticamente.';
 $('metadataSave').hidden=!canEdit;
 $('coverSearchMeta').hidden=!canEdit;
 clearCoverChoices('Meta');showCurrentMetadataCover(book.portada_url||'');
 if(!navigateAppPage('details'))return;resetEditorBaseline('metadataDialog');returnToEdition=Number(book.edicion_id);
}
async function refreshMetadataForEdition(){
 const edition=state.selectedBook, lib=state.libraryId;
 if(!edition?.isbn13 || !canWrite())return;
 const btn=$('metadataRefresh');btn.disabled=true;
 $('metadataRefreshStatus').textContent='Buscando datos de la edición y completando los campos que falten…';
 $('metadataSuggestions').hidden=true;$('metadataSuggestionRows').replaceChildren();pendingMetadataSuggestions=null;
 try{
  const v=await request('lookup',null,'&isbn='+encodeURIComponent(edition.isbn13)+'&external=1');
  if(state.selectedBook?.edicion_id!==edition.edicion_id||state.libraryId!==lib||!$('metadataDialog').open)return;
  if(!v.found){$('metadataRefreshStatus').textContent='No se han encontrado registros bibliográficos. Puedes completar los campos manualmente.';return;}
  showPagesDiagnostic('Meta',v.book);
  const f=$('metadataForm'),fields=[['titulo','Título'],['autores','Autor(es)'],['editorial','Editorial'],['anio_publicacion','Año de edición'],['paginas','Páginas'],['descripcion','Descripción']];
  pendingMetadataSuggestions={};
  for(const [key,label] of fields){
   const candidate=String(v.book[key]??'').trim();if(!candidate)continue;
   const current=String(f.elements[key].value??'').trim();
   if(current===candidate)continue;
   pendingMetadataSuggestions[key]=candidate;
   const row=document.createElement('label');row.className='metadata-suggestion-row';
   const box=document.createElement('input');box.type='checkbox';box.dataset.field=key;box.checked=!current;
   const content=document.createElement('span');const val=document.createElement('strong');val.textContent=label+': '+(candidate.length>230?candidate.slice(0,230)+'…':candidate);
   const source=document.createElement('small');source.className='muted';
   const origin=v.book.fuentes_campos?.[key]||v.book.fuente||'fuente externa';
   source.textContent='Fuente: '+origin+(current?' · Tu dato actual se conservará si no lo marcas.':' · Campo vacío');
   content.append(val,document.createElement('br'),source);row.append(box,content);$('metadataSuggestionRows').append(row);
  }
  const count=Object.keys(pendingMetadataSuggestions).length;
  $('metadataSuggestions').hidden=count===0;
  $('metadataRefreshStatus').textContent=count
   ?`Hay ${count} propuestas para revisar. Marca los campos deseados, aplícalos al formulario y guarda la ficha.`
   :'Los campos existentes ya coinciden con la información recuperada o no hay otros datos fiables disponibles.';
 }catch(e){$('metadataRefreshStatus').textContent=e.message;}
 finally{btn.disabled=false;}
}
function applyMetadataSuggestions(){
 if(!pendingMetadataSuggestions)return;
 const form=$('metadataForm');let applied=0;
 $('metadataSuggestionRows').querySelectorAll('input[type="checkbox"]:checked').forEach(input=>{
  const key=input.dataset.field;
  if(!(key in pendingMetadataSuggestions)||!form.elements[key])return;
  form.elements[key].value=pendingMetadataSuggestions[key];applied++;
 });
 $('metadataRefreshStatus').textContent=applied?`Se han aplicado ${applied} propuestas al formulario. Revisa y pulsa «Guardar ficha».`:'No has seleccionado campos. No se ha modificado la ficha.';
}
async function actionWithRefresh(action,data,msg){await request(action,data);toast(msg);await loadBooks();}
function renderMembers(){
 $('libraryDialogTitle').textContent=state.library.nombre;
 $('libraryRoleText').textContent=admin()?'Administras esta biblioteca. Puedes invitar o retirar miembros.':'Participas en esta biblioteca como '+(state.library.rol==='editor'?'miembro':'lector')+'.';
 $('adminPanel').hidden=!admin();$('invitationLinkArea').hidden=true;
 $('membersList').innerHTML=state.members.map(m=>`<div class="member-row"><span><strong>${esc(m.nombre)}</strong><span class="muted small-text">${esc(m.email)} · ${m.rol==='propietario'?'Administrador':m.rol==='editor'?'Miembro':'Lector'}</span></span>${admin()&&m.rol!=='propietario'?`<button class="button danger-outline small" type="button" data-remove="${Number(m.id)}">Retirar</button>`:''}</div>`).join('');
}
async function showInvitation(){
 if(!state.invitation||!state.user)return;
 try{const v=await request('invite_info',null,'&token='+encodeURIComponent(state.invitation));
  $('inviteText').textContent='Te han invitado a «'+v.invitation.nombre+'». ¿Quieres unirte?';$('inviteBanner').hidden=false;
 }catch(e){toast(e.message,true);state.invitation=null;$('inviteBanner').hidden=true;}
}
// v0.2.22 · administración de usuarios y baja voluntaria
let accountsForAdmin=[];
let selectedAccountId=null;
let accountAdminView=false;
function accountStatus(u){
 if(u.eliminado_en)return '<span class="account-status deleted">Eliminada</span>';
 if(u.bloqueado_en)return '<span class="account-status blocked">Bloqueada</span>';
 if(!u.email_verificado_en)return '<span class="account-status blocked">Sin verificar</span>';
 return '<span class="account-status">Activa</span>';
}
function renderAdminUserList(){
 const visible=accountsForAdmin.filter(u=>$('showDeletedAccounts').checked || !u.eliminado_en);
 $('adminUsersList').innerHTML=visible.length?visible.map(u=>{
  const self=Number(u.id)===Number(state.user?.id);
  const disabled=!!u.eliminado_en;
  return `<section class="admin-user-row" data-id="${Number(u.id)}">
    <div class="row-head"><strong>${esc(u.nombre)}</strong>${accountStatus(u)}</div>
    <div class="muted small-text">${esc(u.email)} · ID ${Number(u.id)} · ${Number(u.bibliotecas_propias)} bibliotecas propias · ${Number(u.ejemplares)} ejemplares</div>
    <div class="account-row-actions">${!disabled?`<button class="button outline small" data-user-details="${Number(u.id)}">Ver y gestionar</button>`:''}
     ${!self&&!disabled?`<button class="button ${u.bloqueado_en?'outline':'danger-outline'} small" data-user-block="${Number(u.id)}" data-block="${u.bloqueado_en?'0':'1'}">${u.bloqueado_en?'Reactivar':'Bloquear acceso'}</button>`:''}</div>
  </section>`;
 }).join(''):'No hay cuentas que mostrar.';
}
async function refreshAdminUsers(){
 const data=await request('admin_users');accountsForAdmin=data.users;renderAdminUserList();
}
async function openAccount(userId=null,adminView=false){
 const id=userId===null?Number(state.user.id):Number(userId);
 const result=await request('account_info',null,'&usuario_id='+encodeURIComponent(id));
 const u=result.account;
 selectedAccountId=id;accountAdminView=!!adminView;
 $('accountDialogTitle').textContent=accountAdminView?'Gestionar cuenta':'Mi cuenta';
 $('accountLibraryActions').hidden=accountAdminView;
 $('accountSessionActions').hidden=accountAdminView;
 $('accountActiveLibraryName').textContent=state.library?.nombre||'Sin biblioteca activa';
 $('accountConfirmEmailRow').hidden=!accountAdminView;
 $('accountDeleteForm').reset();
 const own=u.bibliotecas_propias||[];
 const owned=own.length?own.map(l=>{
  const members=l.miembros_destino||[];
  const needs=Number(l.otros_miembros)>0||Number(l.ejemplares_ajenos)>0;
  const transfer=members.length?`<div class="account-transfer"><select aria-label="Nuevo propietario de ${esc(l.nombre)}" data-library-select="${Number(l.id)}"><option value="">Selecciona el nuevo administrador…</option>${members.map(m=>`<option value="${Number(m.id)}">${esc(m.nombre)} (${esc(m.email)})</option>`).join('')}</select><button type="button" class="button outline small" data-transfer-lib="${Number(l.id)}">Transferir administración</button></div>`:'';
  return `<div class="account-owned-library"><strong>${esc(l.nombre)}</strong><span class="muted small-text">${Number(l.ejemplares)} ejemplares · ${Number(l.otros_miembros)} miembros adicionales</span>
    ${needs?'<span class="account-status blocked">Debes transferir esta biblioteca antes de la baja.</span>':'<span class="muted small-text">Biblioteca exclusiva: se eliminará junto con sus ejemplares y préstamos al dar de baja esta cuenta.</span>'}
    ${transfer}</div>`;
 }).join(''):'<p class="muted small-text">No administra bibliotecas.</p>';
 $('accountDetails').innerHTML=`<div class="account-identity"><div class="account-identity-name"><strong>${esc(u.nombre)}</strong><span class="muted small-text">${esc(u.email)}</span></div>${accountStatus(u)}</div>
 <p class="account-meta muted small-text">${state.libraries.length} bibliotecas activas · ${Number(u.ejemplares)} ejemplares propios · ${Number(u.prestamos_activos||0)} préstamos activos</p>
 `;
 if(Number(u.prestamos_activos||0)>0){$('accountDetails').insertAdjacentHTML('beforeend','<p class="account-status blocked">Esta cuenta tiene préstamos activos. Deben cerrarse antes de la baja.</p>');}
 const isAdminSelf=!adminView && !$('adminUsersBtn').hidden;
 $('accountDeletePanel').hidden=isAdminSelf || !!u.eliminado_en;
 if(isAdminSelf){$('accountDetails').insertAdjacentHTML('beforeend','<p class="muted small-text">La cuenta administradora no puede darse de baja hasta que se designe una nueva cuenta administradora en la configuración del servidor.</p>');}
 $('emailNoticeSection').hidden=adminView;
 $('readerProfileSection').hidden=adminView;
 $('accountActivity').hidden=adminView;
 $('accountLoansShortcut').hidden=adminView;
 $('changePasswordSection').hidden=adminView;
 if(!adminView){$('changePasswordForm').reset();$('avatarInput').value='';await refreshReaderProfile();}
 if(!adminView){try{const prefs=await request('notification_settings');$('emailNoticeOptIn').checked=!!prefs.avisos_email_mensajes;$('newsletterOptIn').checked=!!prefs.newsletter_actualizaciones;}catch(e){$('emailNoticeSection').hidden=true;toast(e.message,true);}}
 $('newsletterAdminSection').hidden=adminView || !$('adminUsersBtn') || $('adminUsersBtn').hidden;
 if(adminView){$('accountDialog').classList.add('admin-overlay-mode');$('accountDialog').showModal();}
 else{$('accountDialog').classList.remove('admin-overlay-mode');if(!navigateAppPage('account'))return;}
 markDialogClean('accountDialog');
 if(!$('newsletterAdminSection').hidden)refreshNewsletterStatus().catch(e=>toast(e.message,true));
}
async function transferFromAccount(button){
 const libId=Number(button.dataset.transferLib);
 const select=$('accountDetails').querySelector(`select[data-library-select="${libId}"]`);
 const userId=Number(select?.value||0);
 if(!userId){toast('Selecciona un miembro para administrar esa biblioteca.',true);return;}
 if(!confirm('¿Transferir definitivamente la administración de esta biblioteca al miembro seleccionado?'))return;
 button.disabled=true;
 try{
  const result=await request('library_transfer',{biblioteca_id:libId,usuario_id:userId});
  toast(result.message);const id=selectedAccountId;const wasAdmin=accountAdminView;
  closeDialog('accountDialog',true);await refreshLibraries();await openAccount(id,wasAdmin);
  if(!$('adminUsersDialog').hidden && $('adminUsersDialog').open)await refreshAdminUsers();
 }catch(e){toast(e.message,true);}finally{button.disabled=false;}
}
function updateBottomNavState(){
 const nav=$('bottomNav');
 if(!nav)return;
 const writable=canWrite();
 nav.hidden=!state.user;
 const addBtn=$('navAddBook');
 if(addBtn){
  addBtn.disabled=!writable;
  addBtn.classList.toggle('is-disabled',!writable);
 }
}
function focusCollectionSearch(){
 const anchor=$('catalogFiltersAnchor');
 const input=$('search');
 if(anchor)anchor.scrollIntoView({behavior:'smooth',block:'start'});
 // No hacer focus() aquí: abre el teclado virtual y cubre el catálogo en móviles.
}
async function sharePrimaryCopyForBook(edicionId){
 const book=currentBook(edicionId);
 if(!book)return;
 const manageable=(book.ejemplares||[]).filter(c=>canManage(c)&&Number(state.library?.propietario_id)===Number(state.user?.id)&&Number(c.propietario_usuario_id)===Number(state.user?.id));
 if(!manageable.length){toast('Solo puedes gestionar la visibilidad de tus propios ejemplares.',true);return;}
 if(manageable.length===1){try{await openShareCopy(Number(manageable[0].id));}catch(err){toast(err.message,true);}return;}
 const details=$('bookGrid').querySelector(`details.book-more[data-edition="${Number(edicionId)}"]`);
 if(details){details.open=true;state.openCardIds.add(Number(edicionId));details.scrollIntoView({behavior:'smooth',block:'nearest'});}
 toast('Este libro tiene varios ejemplares propios. Despliega la ficha y elige cuál quieres compartir u ocultar.');
}
// v0.2.27 · Comunidades federadas. No modificar ejemplares ni metadatos de origen.
function ownedLibraryOptions(selected=null){return state.ownedLibraries.map(l=>`<option value="${Number(l.id)}" ${Number(selected)===Number(l.id)?'selected':''}>${esc(l.nombre)}</option>`).join('');}
async function refreshCommunityList(){
 const v=await request('community_list');state.communities=v.communities||[];state.ownedLibraries=v.owned_libraries||[];
 $('communityCreateLibrary').innerHTML=ownedLibraryOptions(state.libraryId);$('communityJoinLibrary').innerHTML=ownedLibraryOptions(state.libraryId);
 $('createCommunityForm').querySelector('button[type=submit]').disabled=!state.ownedLibraries.length;
 $('communityJoinBtn').disabled=!state.ownedLibraries.length;
 $('communitiesList').innerHTML=state.communities.length?state.communities.map(c=>`<div class="community-summary"><div><strong>${esc(c.nombre)}</strong><div class="muted small-text">${esc(c.biblioteca_nombre)} · ${Number(c.miembros)} bibliotecas · ${Number(c.copias)} ejemplares compartidos ${Number(c.administrador_id)===Number(state.user.id)?'· Administras esta comunidad':''}</div></div><button type="button" class="button outline small" data-open-community="${Number(c.id)}">Ver catálogo →</button></div>`).join(''):'<p class="muted small-text">Todavía no perteneces a ninguna comunidad. Puedes crear una o aceptar una invitación.</p>';
}
function showCommunityOverview(){$('communityJoinSuccess').hidden=true;state.activeCommunityId=null;state.communityOpenCardIds.clear();state.communityRenderedId=null;$('communityJoinSection').hidden=true;$('communityDetail').hidden=true;$('createCommunityForm').hidden=false;$('communitiesList').hidden=false;$('communityIntro').hidden=false;$('communitiesDialogTitle').textContent='Mis comunidades';}
async function openCommunities(){
 await refreshCommunityList();showCommunityOverview();
 if(!navigateAppPage('communities'))return;
 if(state.communityInvite)await showCommunityInvite();
 markDialogClean('communitiesDialog');
}
async function showCommunityInvite(){
 const token=state.communityInvite;if(!token)return;
 try{const v=await request('community_invite_info',null,'&token='+encodeURIComponent(token));
  $('communityJoinName').textContent=v.invitation.nombre;
  $('communityJoinDescription').textContent=v.invitation.descripcion||'';
  $('communityJoinDescription').hidden=!v.invitation.descripcion;
  $('communityJoinSection').hidden=false;
  // Una invitación es una acción focalizada: no mezclarla con crear comunidades ni consultar el catálogo.
  $('communityIntro').hidden=true;
  $('createCommunityForm').hidden=true;
  $('communitiesList').hidden=true;
  $('communityDetail').hidden=true;
  $('communitiesDialogTitle').textContent='Invitación a comunidad';
 }catch(err){state.communityInvite=null;showCommunityOverview();toast(err.message,true);}
}
function communityPrefKey(id=state.activeCommunityId){return `bibliotecapp_community_v027_${Number(state.user?.id)||0}_${Number(id)||0}`;}
function rememberCommunityPrefs(){if(!state.activeCommunityId)return;try{localStorage.setItem(communityPrefKey(),JSON.stringify({q:state.communityQ,genres:state.communityGenres,availability:state.communityAvailability,hideOwn:state.communityHideOwn,sort:state.communitySort,page:state.communityPage,viewMode:state.communityViewMode}));}catch{}}
function restoreCommunityPrefs(){let x={};try{x=JSON.parse(localStorage.getItem(communityPrefKey())||'{}')||{};}catch{}
 state.communityQ=typeof x.q==='string'?x.q.slice(0,120):'';
 state.communityGenres=Array.isArray(x.genres)?x.genres.filter(v=>typeof v==='string').slice(0,40):[];
 state.communityAvailability=['','disponible','prestado'].includes(x.availability)?x.availability:'';
 // v0.2.40: al entrar en un catálogo comunitario se ocultan los ejemplares propios por defecto.
 // Se puede desactivar el filtro durante la visita, pero una nueva entrada vuelve a ocultarlos.
 state.communityHideOwn=true;
 state.communitySort=['recent','title','author'].includes(x.sort)?x.sort:'recent';
 state.communityPage=Number.isInteger(x.page)&&x.page>0?x.page:1;
 state.communityViewMode=x.viewMode==='detailed'?'detailed':'compact';
 state.communityOpenCardIds.clear();state.communityRenderedId=null;
 $('communitySearch').value=state.communityQ;$('communitySort').value=state.communitySort;updateCommunityViewButtons();
}
function renderCommunityFilters(){
 const names=state.communityGenreOptions.map(g=>g.nombre);
 state.communityGenres=state.communityGenres.filter(g=>names.includes(g));
 const genreButton=(g)=>{const color=/^#[0-9a-fA-F]{6}$/.test(g.color)?g.color:'#527968';const active=state.communityGenres.includes(g.nombre);
 return `<button type="button" class="filter-chip ${active?'active':''}" data-community-genre="${esc(g.nombre)}" aria-pressed="${active}"><span class="genre-dot" style="background:${color}"></span><span>${esc(g.nombre)}</span></button>`;};
 $('communityGenreFilters').innerHTML=state.communityGenreOptions.length?state.communityGenreOptions.map(genreButton).join(''):'<span class="muted small-text">Todavía no hay géneros en los ejemplares compartidos.</span>';
 $('communityAvailabilityFilters').querySelectorAll('[data-community-availability]').forEach(b=>{const isActive=b.dataset.communityAvailability===state.communityAvailability;b.classList.toggle('active',isActive);b.setAttribute('aria-pressed',String(isActive));});
 $('communityHideOwn').classList.toggle('active',state.communityHideOwn);$('communityHideOwn').setAttribute('aria-pressed',String(state.communityHideOwn));
 updateCommunityFilterChips();
}
/** v0.2.39: filtros y vistas alineados con el catálogo de la biblioteca personal. */
function updateCommunityFilterChips(){
 const selected=state.communityGenres.map(g=>({type:'genre',value:g,label:g}));
 if(state.communityAvailability)selected.push({type:'availability',label:state.communityAvailability==='disponible'?'Disponibles':'Prestados'});
 if(state.communityHideOwn)selected.push({type:'hide-own',label:'Ocultar mis libros'});
 const number=$('communityActiveFiltersCount');number.textContent=String(selected.length);number.hidden=selected.length===0;
 $('communityActiveFiltersRow').hidden=selected.length===0;
 $('communityActiveFiltersChips').innerHTML=selected.map(x=>`<button type="button" class="selected-filter-chip" data-clear-community="${x.type}" ${x.value?`data-filter-value="${esc(x.value)}"`:''} aria-label="Quitar filtro ${esc(x.label)}">${esc(x.label)} <span aria-hidden="true">×</span></button>`).join('');
}
function setCommunityFiltersExpanded(expanded){
 $('communityAdvancedFilters').hidden=!expanded;
 $('toggleCommunityFilters').setAttribute('aria-expanded',String(!!expanded));
}
function updateCommunityViewButtons(){
 for(const [mode,id] of [['compact','communityViewCompact'],['detailed','communityViewDetailed']]){
  const button=$(id);if(!button)continue;
  const active=state.communityViewMode===mode;
  button.classList.toggle('active',active);button.setAttribute('aria-pressed',String(active));
 }
}
function saveCommunityOpenCards(){
 if(state.communityViewMode!=='compact')return;
 $('communityCatalog').querySelectorAll('details.community-more').forEach(d=>{
  const id=Number(d.dataset.edition);
  if(d.open)state.communityOpenCardIds.add(id);else state.communityOpenCardIds.delete(id);
 });
}
function setCommunityViewMode(mode){
 state.communityViewMode=mode==='detailed'?'detailed':'compact';
 state.communityOpenCardIds.clear();
 $('communityCatalog').classList.toggle('view-detailed',state.communityViewMode==='detailed');
 $('communityCatalog').querySelectorAll('details.community-more').forEach(d=>d.open=state.communityViewMode==='detailed');
 updateCommunityViewButtons();rememberCommunityPrefs();
}
function readerBadge(c){
 const l=c.lector||{nivel:0,nombre:'Lector curioso',compartidos:0};
 const ownerId=Number(c.propietario_id)||0;
 const img=c.tiene_avatar?`<img alt="" loading="lazy" src="avatar.php?usuario_id=${ownerId}"/>`:'📖';
 return `<button type="button" class="reader-mini community-owner-filter" data-global-owner-id="${ownerId}" data-global-owner-name="${esc(c.aportado_por)}" title="Ver los libros de ${esc(c.aportado_por)}" aria-label="Ver todos los libros de ${esc(c.aportado_por)}, nivel ${Number(l.nivel)} ${esc(l.nombre)}"><span class="reader-avatar">${img}</span><span class="reader-mini-info"><strong>${esc(c.aportado_por)}</strong><small title="${Number(l.compartidos)} ejemplares compartidos">Nivel ${Number(l.nivel)} · ${esc(l.nombre)}</small></span></button>`;
}
function communityBookMarkup(b){
 const id=Number(b.edicion_id);
 const cover=safeUrl(b.portada);
 const copiesData=b.copias||[];
 const genres=(b.generos||[]).map(g=>{const color=validGenreColor(g.color);return `<span class="genre-chip" style="--genre-color:${color}"><span class="genre-dot" style="background:${color}"></span>${esc(g.nombre)}</span>`;}).join('')||'<span class="genre-chip" style="--genre-color:#758578">Sin clasificar</span>';
 const metadata=[b.editorial,b.anio_publicacion,b.paginas?`${Number(b.paginas)} págs.`:''].filter(Boolean).map(esc).join(' · ');
 const external=(b.valoraciones||[]).filter(x=>Number.isFinite(Number(x.puntuacion))&&Number(x.puntuacion)>=1&&Number(x.puntuacion)<=5).map(x=>`<div class="rating-row"><span class="rating-source">${esc(x.fuente==='hardcover'?'Hardcover':'Open Library')}</span><span class="rating-data">${ratingStars(Number(x.puntuacion))}<span class="rating-number">${Number(x.puntuacion).toFixed(1).replace('.',',')}/5${x.votos?' · '+Number(x.votos).toLocaleString('es-ES')+' votos':''}</span></span></div>`).join('');
 const ratingBox=`<div class="community-ratings" aria-label="Valoraciones y fuentes externas"><div class="rating-list">${external||'<span class="rating-unavailable">Sin puntuaciones externas almacenadas para esta edición.</span>'}${externalBookLinks(b.isbn13,b.titulo,b.autores)}</div></div>`;
 const availableCount=copiesData.filter(c=>c.disponible).length;
 const loanedCount=copiesData.length-availableCount;
 const availabilityLabel=availableCount?`${availableCount} ${availableCount===1?'disponible':'disponibles'}`:`${loanedCount} ${loanedCount===1?'prestado':'prestados'}`;
 // Cada ejemplar conserva su propia acción de solicitud y la identidad de su aportador.
 const contributionRows=copiesData.map(c=>{
  const mine=Number(c.propietario_id)===Number(state.user?.id);
  const status=c.disponible?'Disponible':'Prestado';
  const statusMarkup=mine
   ?`<span class="availability-pill ${c.disponible?'is-available':'is-loaned'}" title="Tu ejemplar: ${status}"><span class="availability-icon" aria-hidden="true">●</span>${status}</span>`
   :`<button type="button" class="availability-pill availability-action ${c.disponible?'is-available':'is-loaned'}" data-request-copy="${Number(c.ejemplar_id)}" data-copy-owner="${esc(c.aportado_por)}" data-copy-book="${esc(b.titulo)}" title="Solicitar este ejemplar a ${esc(c.aportado_por)}" aria-label="${status}. Solicitar libro a ${esc(c.aportado_por)}"><span class="availability-icon" aria-hidden="true">●</span>${status}</button>`;
  return `<div class="community-contribution" data-community-copy="${Number(c.ejemplar_id)}"><div class="community-contributor-info">${readerBadge(c)}</div><div class="community-contribution-actions">${statusMarkup}</div></div>`;
 }).join('');
 const opinions=copiesData.map(c=>{
  const rating=c.valoracion_propietario!==null&&c.valoracion_propietario!==undefined&&Number(c.valoracion_propietario)>0?
   `<div class="community-owner-rating"><span>Valoración de ${esc(c.aportado_por)}</span><span class="community-star-score">${ratingDisplay(Number(c.valoracion_propietario))}<strong>${Number(c.valoracion_propietario).toFixed(1).replace('.',',')}/5</strong></span></div>`:
   Number(c.publica_opinion)===1?'<span class="muted small-text">Sin valoración personal publicada.</span>':'';
  const note=c.notas_publicas?`<div class="community-owner-note"><strong>Comentario de ${esc(c.aportado_por)}</strong><p>${esc(c.notas_publicas)}</p></div>`:'';
  return rating||note?`<div class="community-opinion"><strong class="community-opinion-owner">${esc(c.aportado_por)}</strong>${rating}${note}</div>`:'';
 }).filter(Boolean).join('');
 const detailed=state.communityViewMode==='detailed'||state.communityOpenCardIds.has(id);
 return `<article class="book-card community-book" data-edition="${id}">
  <div class="card-top"><div class="cover-stack"><button type="button" class="card-cover-link" data-action="community-book-details" data-edition="${id}" aria-label="Ver información de ${esc(b.titulo)}">${cover?`<img class="card-cover" src="${esc(cover)}" loading="lazy" alt="Portada de ${esc(b.titulo)}" referrerpolicy="no-referrer">`:'<div class="card-cover no-cover">Sin portada</div>'}</button><span class="isbn-text card-isbn">${esc(b.isbn13||'Sin ISBN')}</span></div><div class="card-info"><h3><button type="button" class="card-title-link" data-action="community-book-details" data-edition="${id}" aria-label="Ver información de ${esc(b.titulo)}">${esc(b.titulo)}</button></h3><p class="muted small-text card-author">${clickableAuthor(b.autores)}</p><div class="card-labels">${genres}</div></div></div>
  <div class="community-contributions" aria-label="Ejemplares y aportadores">${contributionRows}</div>
  <details class="book-more community-more" data-edition="${id}" ${detailed?'open':''}>
   <summary>Más información y opiniones <span class="book-more-chevron" aria-hidden="true">⌄</span></summary>
   <div class="book-more-content"><p class="card-edition-meta muted small-text">${metadata||'Sin datos adicionales de la edición'}</p>${ratingBox}${opinions?`<div class="community-opinions"><strong>Opiniones de los aportadores</strong>${opinions}</div>`:''}</div>
  </details>
 </article>`;
}

let latestCommunityRequest=0;
async function loadCommunityCatalog(){
 const id=state.activeCommunityId;if(!id)return;
 const n=++latestCommunityRequest;
 const q=state.communityQ;
 const opts='&comunidad_id='+id+'&page='+state.communityPage+'&q='+encodeURIComponent(q)+'&generos_json='+encodeURIComponent(JSON.stringify(state.communityGenres))+'&disponibilidad='+encodeURIComponent(state.communityAvailability)+'&orden='+encodeURIComponent(state.communitySort)+'&ocultar_propios='+(state.communityHideOwn?'1':'0');
 const v=await request('community_catalog',null,opts);
 if(id!==state.activeCommunityId||n!==latestCommunityRequest)return;
 state.communityPage=Number(v.page)||1;rememberCommunityPrefs();
 if(state.communityRenderedId===id)saveCommunityOpenCards();else state.communityOpenCardIds.clear();
 state.communityRenderedId=id;
 $('communityCatalog').innerHTML=(v.items||[]).length?v.items.map(communityBookMarkup).join(''):'<p class="muted small-text">No hay libros compartidos que coincidan con estos filtros.</p>';
 $('communityCatalog').classList.toggle('view-detailed',state.communityViewMode==='detailed');
 $('communityCount').textContent=`${Number(v.total)} ${Number(v.total)===1?'título':'títulos'}`;
 $('communityPagesLabel').textContent=`Página ${Number(v.page)} de ${Number(v.pages)}`;
 $('communityPrev').disabled=v.page<=1;$('communityNext').disabled=v.page>=v.pages;
}
async function refreshCommunityGenres(){
 const v=await request('community_genres',null,'&comunidad_id='+Number(state.activeCommunityId)+'&ocultar_propios='+(state.communityHideOwn?'1':'0'));
 state.communityGenreOptions=v.genres||[];renderCommunityFilters();
}
async function refreshMailboxUnread(){
 if(!state.user)return;
 const v=await request('mailbox_unread');const n=Number(v.unread)||0;
 const label=n>99?'99+':String(n);
 const navBadge=$('navMailboxBadge');
 if(navBadge){navBadge.hidden=n===0;navBadge.textContent=label;}
 const navMailbox=$('navMailbox');
 if(navMailbox)navMailbox.setAttribute('aria-label',n?`Abrir mensajes, ${n} sin leer`:'Abrir mensajes');
}
async function loadMailbox(){
 const v=await request('mailbox_list',null,'&page='+state.mailboxPage);state.mailboxPage=Number(v.page)||1;
 $('mailboxList').innerHTML=(v.items||[]).length?v.items.map(c=>`<button type="button" class="mailbox-thread ${Number(c.id)===Number(state.mailboxThreadId)?'active':''}" data-thread="${Number(c.id)}"><span class="mailbox-thread-top"><strong>${esc(c.interlocutor)}</strong>${Number(c.no_leidos)?`<span class="mailbox-badge">${Number(c.no_leidos)}</span>`:''}</span><span class="mailbox-thread-book">${esc(c.libro)}</span><span class="muted small-text">${esc(c.comunidad)}</span><span class="mailbox-preview">${esc(c.ultimo_mensaje||'')}</span></button>`).join(''):'<p class="muted small-text">No tienes mensajes todavía. Puedes solicitar un libro directamente desde «Libros de la comunidad».</p>';
 $('mailboxPrev').disabled=v.page<=1;$('mailboxNext').disabled=v.page>=v.pages;
 $('mailboxPages').textContent=`${v.total} conversaciones · ${v.page}/${v.pages}`;
 await refreshMailboxUnread();
}
async function openMailbox(threadId=null){
 if(!navigateAppPage('messages'))return;
 await loadMailbox();
 markDialogClean('mailboxDialog');
 if(threadId)await openMailboxThread(threadId);
}
async function openMailboxThread(threadId){
 const v=await request('mailbox_thread',null,'&conversacion_id='+Number(threadId));state.mailboxThreadId=Number(threadId);
 const c=v.conversation;
 const other=Number(c.solicitante_id)===Number(state.user.id)?c.propietario:c.solicitante;
 $('mailboxThreadTitle').innerHTML=`<strong>${esc(other)}</strong><span class="muted small-text">${esc(c.libro)} · ${esc(c.comunidad)}</span>`;
 $('mailboxMessages').innerHTML=(v.messages||[]).map(m=>`<div class="mailbox-message ${Number(m.autor_id)===Number(state.user.id)?'mine':''}"><div class="mailbox-message-author">${esc(m.autor)} · ${esc(m.enviado_en)}</div><p>${esc(m.mensaje)}</p></div>`).join('');
 $('mailboxMessages').scrollTop=$('mailboxMessages').scrollHeight;
 $('mailboxReplyForm').hidden=!c.puede_responder;
 if(!c.puede_responder)$('mailboxMessages').insertAdjacentHTML('beforeend','<p class="muted small-text">Este ejemplar ya no está compartido; puedes consultar la conversación anterior, pero no enviar más mensajes.</p>');
 await loadMailbox();
}
function openMessageCompose(copy,owner,book){
 state.composeCopyId=Number(copy);$('messageComposeInfo').textContent=`Sobre «${book}», ejemplar de ${owner}.`;
 $('messageComposeForm').reset();$('messageComposeDialog').showModal();markDialogClean('messageComposeDialog');
}
async function openCommunityDetail(id){
 const c=state.communities.find(x=>Number(x.id)===Number(id));if(!c)throw Error('Comunidad no encontrada.');
 state.activeCommunityId=Number(id);restoreCommunityPrefs();
 $('communityDetail').hidden=false;$('createCommunityForm').hidden=true;$('communitiesList').hidden=true;$('communityJoinSection').hidden=true;$('communityIntro').hidden=false;$('communitiesDialogTitle').textContent='Mis comunidades';
 $('communityDetailName').textContent=c.nombre;$('communityDetailDescription').textContent=c.descripcion||'';
 await refreshCommunityGenres();
 const m=await request('community_members',null,'&comunidad_id='+Number(id));
 const isAdmin=Number(c.administrador_id)===Number(state.user.id);
 $('communityMembers').innerHTML='<strong>Bibliotecas integrantes</strong>'+m.members.map(member=>`<div class="community-member">${esc(member.nombre)} · ${esc(member.biblioteca_nombre)}${Number(member.es_admin)?' · Administración':''}${isAdmin&&!Number(member.es_admin)?` <button type="button" class="linkbtn small-text" data-remove-community-user="${Number(member.usuario_id)}">Retirar</button>`:''}</div>`).join('');
 $('communityAdminSection').hidden=!isAdmin;$('communityInviteResult').hidden=true;
 const others=m.members.filter(x=>Number(x.usuario_id)!==Number(state.user.id));
 $('communityTransferRow').hidden=!isAdmin||!others.length;$('communityTransferBtn').hidden=!isAdmin||!others.length;
 $('communityTransferSelect').innerHTML=others.map(x=>`<option value="${Number(x.usuario_id)}">${esc(x.nombre)}</option>`).join('');
 $('communityLeaveBtn').textContent=isAdmin?'Abandonar / eliminar (si eres el único miembro)':'Abandonar comunidad';
 await loadCommunityCatalog();
}
async function openShareCopy(copyId){
 const copy=currentCopy(copyId);if(!copy)throw Error('Ejemplar no disponible en esta página.');
 const result=await request('global_share_get',null,'&ejemplar_id='+Number(copyId));
 state.sharingCopyId=Number(copyId);
 $('shareCopyName').textContent=`Ejemplar #${copyId} · ${copy.titulo}. Su visibilidad se aplica a toda BibliotecAPP.`;
 $('shareGlobalToggle').checked=!!result.compartido;
 if(!navigateAppPage('share'))return;markDialogClean('shareCopyDialog');
}
async function refreshReaderProfile(){
 const v=await request('reader_profile');
 const l=v.lector||{nivel:0,nombre:'Lector curioso',compartidos:0,faltan:50};
 $('myReaderLevel').textContent=`Nivel ${Number(l.nivel)} · ${l.nombre}`;
 $('myReaderProgress').textContent=l.siguiente===null?`${Number(l.compartidos)} ejemplares únicos compartidos. ¡Has alcanzado el nivel Erudito!`:`${Number(l.compartidos)} ejemplares compartidos · Faltan ${Number(l.faltan)} para el siguiente nivel.`;
 $('myAvatarPreview').innerHTML=v.tiene_avatar?`<img alt="Tu foto" src="avatar_self.php?v=${Date.now()}">`:'📖';
 $('avatarRemove').hidden=!v.tiene_avatar;
}
function showJoinedCommunity(name){
 const message=`✓ Ya formas parte de «${name}». Puedes explorar el catálogo y elegir después qué ejemplares compartir.`;
 $('communityJoinSuccess').textContent=message;$('communityJoinSuccess').hidden=false;
 $('communityJoinSuccess').scrollIntoView({behavior:'smooth',block:'nearest'});
}
function setupProfileListeners(){
 $('changePasswordForm').onsubmit=async e=>{
  e.preventDefault();const f=e.currentTarget,button=f.querySelector('[type=submit]');button.disabled=true;
  try{const v=await request('password_change',{actual:f.elements.actual.value,nueva:f.elements.nueva.value,confirmar:f.elements.confirmar.value});f.reset();markDialogClean('accountDialog');toast(v.message);}
  catch(err){toast(err.message,true);}finally{button.disabled=false;}
 };
 const chooser=$('avatarChooserDialog'),camera=$('avatarCameraDialog');
 let avatarStream=null;
 const stopAvatarCamera=()=>{
  if(avatarStream){for(const track of avatarStream.getTracks())track.stop();avatarStream=null;}
  const video=$('avatarCameraPreview');if(video){video.pause();video.srcObject=null;}
 };
 const uploadAvatarFile=async file=>{
  if(!file)return;
  if(file.size>10*1024*1024){toast('La imagen no puede superar 10 MB.',true);return;}
  if(!['image/jpeg','image/png','image/webp'].includes(file.type)){toast('Selecciona una imagen JPEG, PNG o WebP.',true);return;}
  $('avatarInput').disabled=true;$('avatarUploadStatus').textContent='Subiendo foto…';
  $('avatarCaptureBtn').disabled=true;
  try{
   const data=new FormData();data.append('avatar',file);
   const r=await fetch('avatar_upload.php',{method:'POST',credentials:'same-origin',headers:{'X-CSRF-Token':window.BIBLIOTECA_CSRF},body:data});
   const v=await r.json();if(!r.ok||!v.ok)throw Error(v.error||'No se pudo subir la imagen.');
   await refreshReaderProfile();markDialogClean('accountDialog');toast('Foto actualizada.');
   stopAvatarCamera();if(camera.open)camera.close();if(chooser.open)chooser.close();
  }catch(err){toast(err.message,true);}
  finally{$('avatarInput').disabled=false;$('avatarCaptureBtn').disabled=false;$('avatarUploadStatus').textContent='';}
 };
 $('avatarChangeBtn').onclick=()=>{if(!chooser.open)chooser.showModal();};
 $('avatarChooserClose').onclick=()=>chooser.close();
 $('avatarChooseFileBtn').onclick=()=>{chooser.close();$('avatarInput').click();};
 $('avatarInput').onchange=async e=>{
  const input=e.currentTarget,file=input.files?.[0];input.value='';await uploadAvatarFile(file);
 };
 $('avatarTakePhotoBtn').onclick=async()=>{
  chooser.close();
  if(!navigator.mediaDevices?.getUserMedia){
   toast('Este navegador no permite abrir la cámara integrada. Utiliza «Elegir imagen».',true);return;
  }
  $('avatarCameraNotice').textContent='Abriendo cámara…';
  if(!camera.open)camera.showModal();
  try{
   stopAvatarCamera();
   avatarStream=await navigator.mediaDevices.getUserMedia({audio:false,video:{facingMode:{ideal:'user'},width:{ideal:1280},height:{ideal:1280}}});
   if(!camera.open){stopAvatarCamera();return;}
   const video=$('avatarCameraPreview');video.srcObject=avatarStream;await video.play();
   $('avatarCameraNotice').textContent='Sitúa tu cara dentro del círculo. Así quedará el avatar.';
   $('avatarCaptureBtn').disabled=false;
  }catch(err){stopAvatarCamera();if(camera.open)camera.close();toast('No se ha podido abrir la cámara. Comprueba los permisos o elige una foto del móvil.',true);}
 };
 $('avatarCaptureBtn').onclick=async()=>{
  const video=$('avatarCameraPreview');if(!avatarStream||!video.videoWidth||!video.videoHeight)return;
  const canvas=document.createElement('canvas');canvas.width=512;canvas.height=512;
  const ctx=canvas.getContext('2d');if(!ctx){toast('No se pudo preparar la foto.',true);return;}
  const side=Math.min(video.videoWidth,video.videoHeight);
  ctx.drawImage(video,(video.videoWidth-side)/2,(video.videoHeight-side)/2,side,side,0,0,512,512);
  const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',0.9));
  if(!blob){toast('No se pudo capturar la fotografía.',true);return;}
  await uploadAvatarFile(new File([blob],'foto-perfil.jpg',{type:'image/jpeg'}));
 };
 $('avatarCameraCancel').onclick=()=>camera.close();
 $('avatarCameraCancel2').onclick=()=>camera.close();
 camera.addEventListener('close',stopAvatarCamera);
 camera.addEventListener('cancel',()=>stopAvatarCamera());
 $('avatarRemove').onclick=async()=>{
  try{await request('avatar_remove',{});await refreshReaderProfile();markDialogClean('accountDialog');toast('Foto eliminada.');}catch(err){toast(err.message,true);}
 };
}

async function refreshNewsletterStatus(){
 const v=await request('newsletter_status');
 $('newsletterDeployStatus').textContent=`v${v.version} · ${v.sent} enviados · ${v.pending} pendientes · ${v.failed} con errores`;
 $('newsletterDeploySend').disabled=v.pending===0;
}
// v0.2.47: comunidad global. Misma tarjeta detallada que el catálogo federado.
const globalView={q:'',genres:[],available:'',reading:'',ownerName:'',hideOwn:true,sort:'title',mode:'compact',page:1,genresAvailable:[],seq:0};
const globalFeed={pages:1,loading:false,error:false};
function globalFilterMarkup(){
 $('globalGenres').innerHTML=globalView.genresAvailable.length?globalView.genresAvailable.map(g=>`<button type="button" class="filter-chip ${globalView.genres.includes(g.nombre)?'active':''}" data-global-genre="${esc(g.nombre)}"><span class="genre-dot" style="--genre-color:${validGenreColor(g.color)}"></span>${esc(g.nombre)}</button>`).join(''):'<span class="muted small-text">Sin géneros asignados.</span>';
 for(const [key,attribute] of [['globalAvailability','globalAvailability'],['globalReading','globalReading']]){
  $(key).querySelectorAll('button').forEach(b=>{const val=b.dataset[key==='globalAvailability'?'globalAvailability':'globalReading'];b.classList.toggle('active',val===(key==='globalAvailability'?globalView.available:globalView.reading));});
 }
 $('globalHideOwn').classList.toggle('active',globalView.hideOwn);$('globalHideOwn').setAttribute('aria-pressed',String(globalView.hideOwn));
 const selected=[...globalView.genres.map(value=>({type:'genre',value,label:value}))];
 if(globalView.available)selected.push({type:'available',label:globalView.available==='disponible'?'Disponibles':'Prestados'});
 if(globalView.reading)selected.push({type:'reading',label:'Estado: '+globalView.reading});
 if(globalView.ownerName)selected.push({type:'owner',label:'Usuario: '+globalView.ownerName});
 if(globalView.hideOwn)selected.push({type:'own',label:'Ocultar mis libros'});
 $('globalFilterCount').textContent=String(selected.length);$('globalFilterCount').hidden=!selected.length;
 $('globalActiveFilters').hidden=!selected.length;
 $('globalFilterChips').innerHTML=selected.map(x=>`<button type="button" class="selected-filter-chip" data-global-clear="${x.type}" data-global-value="${esc(x.value||'')}">${esc(x.label)} ×</button>`).join('');
}
function globalViewButtons(){
 for(const [mode,id] of [['compact','globalCompact'],['detailed','globalDetailed']]){$(id).classList.toggle('active',globalView.mode===mode);$(id).setAttribute('aria-pressed',String(globalView.mode===mode));}
 $('globalCatalog').classList.toggle('view-detailed',globalView.mode==='detailed');
}
async function globalRefreshGenres(){
 const r=await request('global_genres',null,'&ocultar_propios='+(globalView.hideOwn?'1':'0'));
 globalView.genresAvailable=r.genres||[];globalFilterMarkup();
}
function globalFeedStatus(){
 const more=globalView.page<globalFeed.pages;
 $('globalMoreStatus').textContent=globalFeed.error?'No se pudieron cargar más libros.':globalFeed.loading?'Cargando más libros…':more?'Desplázate para ver más libros.':'';
 $('globalRetry').hidden=!globalFeed.error;
}
async function globalLoadBooks({append=false}={}){
 if(append&&(globalFeed.loading||globalView.page>=globalFeed.pages||activeAppPage!=='friends'))return;
 const seq=++globalView.seq;
 const requestedPage=append?globalView.page+1:1;
 globalFeed.loading=true;globalFeed.error=false;globalFeedStatus();
 if(!append)$('globalStatus').textContent='Buscando libros…';
 const params='&page='+requestedPage+'&q='+encodeURIComponent(globalView.q)+'&generos_json='+encodeURIComponent(JSON.stringify(globalView.genres))+'&disponibilidad='+encodeURIComponent(globalView.available)+'&lectura='+encodeURIComponent(globalView.reading)+'&usuario_nombre='+encodeURIComponent(globalView.ownerId?'':globalView.ownerName)+'&usuario_id='+Number(globalView.ownerId||0)+'&orden='+encodeURIComponent(globalView.sort)+'&ocultar_propios='+(globalView.hideOwn?'1':'0');
 try{
  const r=await request('global_catalog',null,params);if(seq!==globalView.seq)return;
  state.communityViewMode=globalView.mode;
  const items=r.items||[];
  if(!append)state.communityOpenCardIds.clear();
  const markup=items.map(communityBookMarkup).join('');
  if(append){if(markup)$('globalCatalog').insertAdjacentHTML('beforeend',markup);}
  else $('globalCatalog').innerHTML=markup||'<div class="friends-empty">No hay libros que coincidan con estos filtros.</div>';
  globalView.page=Number(r.page)||requestedPage;
  globalFeed.pages=Number(r.pages)||1;
  $('globalStatus').textContent='';
  $('globalCount').textContent=Number(r.total).toLocaleString('es-ES')+' títulos';
  globalViewButtons();
 }catch(e){
  if(seq===globalView.seq){globalFeed.error=true;$('globalStatus').textContent='';globalFeedStatus();toast(e.message,true);}
 }finally{
  if(seq===globalView.seq){globalFeed.loading=false;globalFeedStatus();requestAnimationFrame(()=>maybeLoadVisibleFeed('friends'));}
 }
}
async function openGlobalCommunity(){
 if(!navigateAppPage('friends'))return;
 globalView.hideOwn=true;globalView.page=1;globalView.ownerName='';globalView.ownerId=0;globalView.sort='title';
 communityOverviewStale=true;communityOverviewSeq++;restoreCommunityOverview();
 $('globalOwnerName').value='';$('globalSort').value='title';$('globalOwnerSuggestions').hidden=true;
 try{await globalRefreshGenres();await globalLoadBooks();}
 catch(e){$('globalStatus').textContent='No se pudo cargar el catálogo de la comunidad. Comprueba la migración v0.2.47.';toast(e.message,true);}
}
function setupGlobalListeners(){
 $('communityOverviewClose').onclick=()=>setCommunityOverviewVisible(false);
 $('communityOverviewRestore').onclick=()=>setCommunityOverviewVisible(true);
 const update=()=>{globalView.page=1;globalFilterMarkup();globalLoadBooks().catch(e=>toast(e.message,true));};
 let timer,ownerTimer;
 $('globalSearch').oninput=()=>{clearTimeout(timer);globalView.q=$('globalSearch').value.trim();globalView.page=1;timer=setTimeout(()=>globalLoadBooks().catch(e=>toast(e.message,true)),220);};
 let userSuggestSeq=0;
 function hideSuggestions(){const box=$('globalOwnerSuggestions');box.hidden=true;box.replaceChildren();$('globalOwnerName').setAttribute('aria-expanded','false');}
 $('globalOwnerName').oninput=()=>{
  clearTimeout(ownerTimer);const q=$('globalOwnerName').value.trim();globalView.ownerName=q;globalView.ownerId=0;globalView.page=1;globalFilterMarkup();
  const seq=++userSuggestSeq;hideSuggestions();
  ownerTimer=setTimeout(async()=>{
   globalLoadBooks().catch(e=>toast(e.message,true));
   if(q.length<2)return;
   try{const results=await request('global_user_suggest',null,'&q='+encodeURIComponent(q));
    if(seq!==userSuggestSeq||$('globalOwnerName').value.trim()!==q)return;
    const box=$('globalOwnerSuggestions');const users=results.users||[];
    box.innerHTML=users.length?users.map(u=>`<button type="button" role="option" class="global-user-suggestion" data-choose-owner="${Number(u.id)}" data-owner-label="${esc(u.nombre)}">${esc(u.nombre)}</button>`).join(''):'<span class="muted small-text" style="display:block;padding:10px">Ningún usuario encontrado</span>';
    box.hidden=false;$('globalOwnerName').setAttribute('aria-expanded','true');
   }catch(err){hideSuggestions();}
  },250);
 };
 $('globalOwnerSuggestions').onclick=e=>{const btn=e.target.closest('[data-choose-owner]');if(!btn)return;
  ++userSuggestSeq;clearTimeout(ownerTimer);globalView.ownerId=Number(btn.dataset.chooseOwner);globalView.ownerName=btn.dataset.ownerLabel;
  $('globalOwnerName').value=globalView.ownerName;hideSuggestions();update();};
 $('globalOwnerName').onkeydown=e=>{if(e.key==='Escape')hideSuggestions();};
 $('globalOwnerName').onblur=()=>{setTimeout(hideSuggestions,180);};
 $('globalGenres').onclick=e=>{const b=e.target.closest('[data-global-genre]');if(!b)return;const name=b.dataset.globalGenre;globalView.genres=globalView.genres.includes(name)?globalView.genres.filter(x=>x!==name):[...globalView.genres,name];update();};
 $('globalAvailability').onclick=e=>{const b=e.target.closest('[data-global-availability]');if(!b)return;globalView.available=b.dataset.globalAvailability;update();};
 $('globalReading').onclick=e=>{const b=e.target.closest('[data-global-reading]');if(!b)return;globalView.reading=b.dataset.globalReading;update();};
 $('globalHideOwn').onclick=async()=>{globalView.hideOwn=!globalView.hideOwn;globalView.page=1;communityOverviewStale=true;communityOverviewSeq++;if(!$('communityOverview').hidden)void refreshCommunityOverview();await globalRefreshGenres();update();};
 $('globalSort').onchange=()=>{globalView.sort=$('globalSort').value;update();};
 $('globalToggleFilters').onclick=()=>{$('globalAdvancedFilters').hidden=!$('globalAdvancedFilters').hidden;$('globalToggleFilters').setAttribute('aria-expanded',String(!$('globalAdvancedFilters').hidden));};
 $('globalFilterChips').onclick=e=>{const b=e.target.closest('[data-global-clear]');if(!b)return;const type=b.dataset.globalClear;
  if(type==='genre')globalView.genres=globalView.genres.filter(x=>x!==b.dataset.globalValue);
  if(type==='available')globalView.available='';if(type==='reading')globalView.reading='';if(type==='owner'){$('globalOwnerName').value='';globalView.ownerName='';globalView.ownerId=0;$('globalOwnerSuggestions').hidden=true;}
  if(type==='own'){globalView.hideOwn=false;communityOverviewStale=true;communityOverviewSeq++;if(!$('communityOverview').hidden)void refreshCommunityOverview();}
  if(type==='own')globalRefreshGenres().then(update).catch(e=>toast(e.message,true));else update();
 };
 $('globalClearFilters').onclick=()=>{globalView.q='';globalView.genres=[];globalView.available='';globalView.reading='';globalView.ownerName='';globalView.ownerId=0;globalView.hideOwn=true;globalView.sort='title';globalView.page=1;$('globalSearch').value='';$('globalOwnerName').value='';$('globalSort').value='title';$('globalOwnerSuggestions').hidden=true;communityOverviewStale=true;communityOverviewSeq++;if(!$('communityOverview').hidden)void refreshCommunityOverview();globalRefreshGenres().then(update).catch(e=>toast(e.message,true));};
 $('globalCompact').onclick=()=>{globalView.mode='compact';state.communityViewMode='compact';globalViewButtons();$('globalCatalog').querySelectorAll('details.community-more').forEach(d=>d.open=false);};
 $('globalDetailed').onclick=()=>{globalView.mode='detailed';state.communityViewMode='detailed';globalViewButtons();$('globalCatalog').querySelectorAll('details.community-more').forEach(d=>d.open=true);};
 $('globalCatalog').onclick=e=>{
  const owner=e.target.closest('[data-global-owner-id]');
  if(owner){
   const id=Number(owner.dataset.globalOwnerId),name=owner.dataset.globalOwnerName||'';
   if(id>0){
    globalView.ownerId=id;globalView.ownerName=name;
    if(id===Number(state.user?.id)){
     globalView.hideOwn=false;communityOverviewStale=true;communityOverviewSeq++;
     if(!$('communityOverview').hidden)void refreshCommunityOverview();
     void globalRefreshGenres().catch(err=>toast(err.message,true));
    }
    $('globalOwnerName').value=name;$('globalOwnerSuggestions').hidden=true;
    globalView.page=1;globalFilterMarkup();
    globalLoadBooks().catch(err=>toast(err.message,true));
    $('globalOwnerName').scrollIntoView({behavior:'smooth',block:'nearest'});
   }
   return;
  }
  const details=e.target.closest('[data-action="community-book-details"]');if(details){const card=details.closest('.community-book');const panel=card?.querySelector('details.community-more');if(panel){panel.open=true;panel.scrollIntoView({behavior:'smooth',block:'nearest'});}return;}
  const b=e.target.closest('[data-request-copy]');if(b)openMessageCompose(b.dataset.requestCopy,b.dataset.copyOwner,b.dataset.copyBook);
 };
 $('globalRetry').onclick=()=>globalLoadBooks({append:!!$('globalCatalog').querySelector('article.community-book')});
 $('globalClearFiltersAdvanced').onclick=$('globalClearFilters').onclick;
}


// v0.2.52: los lotes se añaden al llegar al final. Nunca hay botones de paginación visibles.
let catalogFeedObserver=null;
function maybeLoadVisibleFeed(which){
 if(!state.user||activeAppPage!==which||document.hidden)return;
 const sentinel=$(which==='books'?'booksMoreSentinel':'globalMoreSentinel');
 if(!sentinel || sentinel.getBoundingClientRect().top>innerHeight+600)return;
 if(which==='books'&&!personalFeed.loading&&!personalFeed.error&&state.page<personalFeed.pages){
  void loadBooks({append:true});
 }else if(which==='friends'&&!globalFeed.loading&&!globalFeed.error&&globalView.page<globalFeed.pages){
  void globalLoadBooks({append:true});
 }
}
let catalogUiFrame=0;
function updateFloatingSearch(){
 const bar=$('floatingCatalogSearch'),input=$('floatingCatalogInput');
 const which=activeAppPage;
 if(!state.user || $('appView').hidden || (which!=='books'&&which!=='friends')){bar.hidden=true;return;}
 const original=$(which==='books'?'search':'globalSearch');
 const source=$(which==='books'?'catalogFiltersAnchor':'globalFiltersAnchor');
 // Mostrar la búsqueda compacta únicamente cuando desaparece toda la tarjeta de filtros.
 const visible=!!source && source.getBoundingClientRect().bottom<=8;
 bar.hidden=!visible;
 if(visible){
  input.setAttribute('aria-label',which==='books'?'Buscar en Mis libros conservando los filtros':'Buscar en Libros de la comunidad conservando los filtros');
  if(document.activeElement!==input && input.value!==original.value)input.value=original.value;
 }
}
function scheduleCatalogUi(){
 if(catalogUiFrame)return;
 catalogUiFrame=requestAnimationFrame(()=>{
  catalogUiFrame=0;updateFloatingSearch();
  maybeLoadVisibleFeed('books');maybeLoadVisibleFeed('friends');
 });
}
function setupCatalogScroll(){
 $('floatingCatalogInput').addEventListener('input',e=>{
  const source=$(activeAppPage==='friends'?'globalSearch':'search');
  if(!source)return;
  source.value=e.target.value;
  source.dispatchEvent(new Event('input',{bubbles:true}));
 });
 $('search').addEventListener('input',e=>{$('floatingCatalogInput').value=e.target.value;});
 $('globalSearch').addEventListener('input',e=>{$('floatingCatalogInput').value=e.target.value;});
 if('IntersectionObserver' in window){
  catalogFeedObserver=new IntersectionObserver(entries=>{
   for(const entry of entries){
    if(!entry.isIntersecting)continue;
    if(entry.target.id==='booksMoreSentinel')maybeLoadVisibleFeed('books');
    if(entry.target.id==='globalMoreSentinel')maybeLoadVisibleFeed('friends');
   }
  },{root:null,rootMargin:'650px 0px',threshold:0});
  catalogFeedObserver.observe($('booksMoreSentinel'));
  catalogFeedObserver.observe($('globalMoreSentinel'));
 }
 window.addEventListener('scroll',scheduleCatalogUi,{passive:true});
 window.addEventListener('resize',scheduleCatalogUi,{passive:true});
 scheduleCatalogUi();
}

function setupListeners(){
 setupCatalogScroll();
 setupAppPages();
 setupProfileListeners();
 $('newsletterDeploySend').onclick=async()=>{
  if(!confirm('¿Enviar las novedades de esta versión a quienes mantienen la suscripción activa? Esta operación remite hasta 5 correos por lote y NO debe ejecutarse antes de completar el despliegue.'))return;
  const btn=$('newsletterDeploySend');btn.disabled=true;
  try{const v=await request('newsletter_dispatch',{confirmar:true});toast(`Lote procesado: ${v.sent_now} enviados, ${v.failed_now} fallidos.`);await refreshNewsletterStatus();}
  catch(e){toast(e.message,true);btn.disabled=false;}
 };
 $('emailNoticeSave').onclick=async()=>{
  const button=$('emailNoticeSave');button.disabled=true;
  try{await request('notification_settings_set',{avisos_email_mensajes:$('emailNoticeOptIn').checked,newsletter_actualizaciones:$('newsletterOptIn').checked});markDialogClean('accountDialog');toast('Preferencia de avisos guardada.');}
  catch(e){toast(e.message,true);}finally{button.disabled=false;}
 };
 $('navMailbox').onclick=()=>{state.mailboxThreadId=null;openMailbox().catch(err=>toast(err.message,true));};
 $('mailboxRefresh').onclick=()=>loadMailbox().catch(err=>toast(err.message,true));
 $('mailboxList').onclick=e=>{const b=e.target.closest('[data-thread]');if(b&&canDiscardEditor('mailboxDialog')){if($('mailboxReplyForm').elements.mensaje)$('mailboxReplyForm').elements.mensaje.value='';markDialogClean('mailboxDialog');openMailboxThread(Number(b.dataset.thread)).catch(err=>toast(err.message,true));}};
 $('mailboxPrev').onclick=()=>{state.mailboxPage=Math.max(1,state.mailboxPage-1);loadMailbox().catch(err=>toast(err.message,true));};
 $('mailboxNext').onclick=()=>{state.mailboxPage++;loadMailbox().catch(err=>toast(err.message,true));};
 $('mailboxReplyForm').onsubmit=async e=>{
  e.preventDefault();const f=e.currentTarget,button=f.querySelector('[type=submit]');if(!state.mailboxThreadId)return;
  button.disabled=true;
  try{await request('mailbox_send',{conversacion_id:state.mailboxThreadId,mensaje:f.elements.mensaje.value.trim()});f.reset();await openMailboxThread(state.mailboxThreadId);markDialogClean('mailboxDialog');toast('Respuesta enviada.');}
  catch(err){toast(err.message,true);}finally{button.disabled=false;}
 };
 $('messageComposeForm').onsubmit=async e=>{
  e.preventDefault();const f=e.currentTarget,button=f.querySelector('[type=submit]');button.disabled=true;
  try{const v=await request('mailbox_send',{ejemplar_id:state.composeCopyId,mensaje:f.elements.mensaje.value.trim()});closeDialog('messageComposeDialog',true);await openMailbox(Number(v.conversacion_id));toast('Mensaje enviado al propietario.');}
  catch(err){toast(err.message,true);}finally{button.disabled=false;}
 };
 $('communitiesList').onclick=async e=>{const b=e.target.closest('[data-open-community]');if(!b)return;try{await openCommunityDetail(Number(b.dataset.openCommunity));}catch(err){toast(err.message,true);}};
 $('createCommunityForm').onsubmit=async e=>{
  e.preventDefault();const f=e.currentTarget;const button=f.querySelector('[type=submit]');button.disabled=true;
  try{const v=await request('community_create',{nombre:f.elements.nombre.value.trim(),descripcion:f.elements.descripcion.value.trim(),biblioteca_id:Number(f.elements.biblioteca_id.value)});f.reset();markDialogClean('communitiesDialog');await refreshCommunityList();await openCommunityDetail(v.id);toast('Comunidad creada. Por ahora no hay libros compartidos.');}
  catch(err){toast(err.message,true);}finally{button.disabled=false;}
 };
 $('communityBack').onclick=async()=>{await refreshCommunityList();showCommunityOverview();};
 $('communityMembers').onclick=async e=>{
  const b=e.target.closest('[data-remove-community-user]');if(!b)return;
  if(!confirm('¿Retirar a este miembro de la comunidad y ocultar inmediatamente sus ejemplares compartidos?'))return;
  try{await request('community_member_remove',{comunidad_id:state.activeCommunityId,usuario_id:Number(b.dataset.removeCommunityUser)});await refreshCommunityList();await openCommunityDetail(state.activeCommunityId);toast('Miembro retirado.');}catch(err){toast(err.message,true);}
 };
 $('communityJoinBtn').onclick=async()=>{
  const button=$('communityJoinBtn');button.disabled=true;
  try{const v=await request('community_join',{token:state.communityInvite,biblioteca_id:Number($('communityJoinLibrary').value)});state.communityInvite=null;$('communityJoinSection').hidden=true;await refreshCommunityList();await openCommunityDetail(v.comunidad_id);showJoinedCommunity(v.comunidad_nombre||$('communityDetailName').textContent);toast('Incorporación confirmada.');}
  catch(err){toast(err.message,true);}finally{button.disabled=false;}
 };
 $('communityCancelJoin').onclick=()=>{state.communityInvite=null;showCommunityOverview();};
 $('communityInviteBtn').onclick=async()=>{
  try{const v=await request('community_invite_create',{comunidad_id:state.activeCommunityId});
   const url=new URL(location.href);url.search='';url.hash='';url.searchParams.set('community_invite',v.token);
   $('communityInviteLink').value=url.href;$('communityInviteResult').hidden=false;toast('Invitación de un solo uso, válida 7 días.');}
  catch(err){toast(err.message,true);}
 };
 $('communityCopyInviteBtn').onclick=async()=>{try{await navigator.clipboard.writeText($('communityInviteLink').value);toast('Enlace copiado.');}catch{$('communityInviteLink').select();toast('Selecciona y copia el enlace.');}};
 $('communityTransferBtn').onclick=async()=>{
  const id=Number($('communityTransferSelect').value);if(!id)return;
  if(!confirm('¿Transferir la administración de esta comunidad?'))return;
  try{await request('community_admin_transfer',{comunidad_id:state.activeCommunityId,usuario_id:id});await refreshCommunityList();await openCommunityDetail(state.activeCommunityId);toast('Administración transferida.');}catch(err){toast(err.message,true);}
 };
 $('communityLeaveBtn').onclick=async()=>{
  if(!confirm('¿Abandonar la comunidad? Se retirarán todos los ejemplares que habías compartido. Si eres el único miembro administrador, la comunidad se eliminará.'))return;
  try{await request('community_leave',{comunidad_id:state.activeCommunityId});await refreshCommunityList();showCommunityOverview();toast('Has abandonado la comunidad.');}catch(err){toast(err.message,true);}
 };
 $('toggleCommunityFilters').onclick=()=>setCommunityFiltersExpanded($('communityAdvancedFilters').hidden);
 $('communityViewCompact').onclick=()=>setCommunityViewMode('compact');
 $('communityViewDetailed').onclick=()=>setCommunityViewMode('detailed');
 $('communityActiveFiltersChips').onclick=e=>{
  const btn=e.target.closest('button[data-clear-community]');if(!btn)return;
  const type=btn.dataset.clearCommunity;
  if(type==='genre')state.communityGenres=state.communityGenres.filter(g=>g!==btn.dataset.filterValue);
  if(type==='availability')state.communityAvailability='';
  if(type==='hide-own')state.communityHideOwn=false;
  state.communityPage=1;renderCommunityFilters();rememberCommunityPrefs();
  refreshCommunityGenres().then(loadCommunityCatalog).catch(err=>toast(err.message,true));
 };
 let communitySearchDebounce;
 $('communitySearch').oninput=()=>{clearTimeout(communitySearchDebounce);state.communityQ=$('communitySearch').value.trim();state.communityPage=1;rememberCommunityPrefs();communitySearchDebounce=setTimeout(()=>loadCommunityCatalog().catch(e=>toast(e.message,true)),220);};
 $('communityGenreFilters').onclick=e=>{const b=e.target.closest('[data-community-genre]');if(!b)return;const g=b.dataset.communityGenre;state.communityGenres=state.communityGenres.includes(g)?state.communityGenres.filter(x=>x!==g):[...state.communityGenres,g];state.communityPage=1;renderCommunityFilters();rememberCommunityPrefs();loadCommunityCatalog().catch(err=>toast(err.message,true));};
 $('communityAvailabilityFilters').onclick=e=>{const b=e.target.closest('[data-community-availability]');if(!b)return;state.communityAvailability=b.dataset.communityAvailability;state.communityPage=1;renderCommunityFilters();rememberCommunityPrefs();loadCommunityCatalog().catch(err=>toast(err.message,true));};
 $('communityHideOwn').onclick=async()=>{state.communityHideOwn=!state.communityHideOwn;state.communityPage=1;renderCommunityFilters();rememberCommunityPrefs();try{await refreshCommunityGenres();await loadCommunityCatalog();}catch(err){toast(err.message,true);}};
 $('communitySort').onchange=()=>{state.communitySort=$('communitySort').value;state.communityPage=1;rememberCommunityPrefs();loadCommunityCatalog().catch(err=>toast(err.message,true));};
 $('communityClearFilters').onclick=()=>{state.communityQ='';state.communityGenres=[];state.communityAvailability='';state.communityHideOwn=true;state.communityPage=1;$('communitySearch').value='';renderCommunityFilters();rememberCommunityPrefs();refreshCommunityGenres().then(loadCommunityCatalog).catch(err=>toast(err.message,true));};
 $('communityClearFiltersAdvanced').onclick=()=>$('communityClearFilters').click();
 $('communityCatalog').onclick=async e=>{
  const owner=e.target.closest('[data-global-owner-id]');
  if(owner){
   await openGlobalCommunity();
   globalView.ownerId=Number(owner.dataset.globalOwnerId);
   globalView.ownerName=owner.dataset.globalOwnerName||'';
   $('globalOwnerName').value=globalView.ownerName;
   globalFilterMarkup();await globalLoadBooks();return;
  }
  const detail=e.target.closest('[data-action="community-book-details"]');
  if(detail){
   const card=detail.closest('.community-book'),panel=card?.querySelector('details.community-more');
   if(panel){panel.open=true;state.communityOpenCardIds.add(Number(detail.dataset.edition));panel.scrollIntoView({behavior:'smooth',block:'nearest'});}
   return;
  }
  const copy=e.target.closest('[data-action="copy-book-search"]');if(copy){await copyBookSearch(copy.dataset.query);return;}
  const b=e.target.closest('[data-request-copy]');if(!b)return;openMessageCompose(b.dataset.requestCopy,b.dataset.copyOwner,b.dataset.copyBook);
 };
 $('communityPrev').onclick=()=>{state.communityPage=Math.max(1,state.communityPage-1);loadCommunityCatalog().catch(e=>toast(e.message,true));};
 $('communityNext').onclick=()=>{state.communityPage++;loadCommunityCatalog().catch(e=>toast(e.message,true));};
 $('shareCopyForm').onsubmit=async e=>{
  e.preventDefault();const btn=e.currentTarget.querySelector('[type=submit]');btn.disabled=true;
  const shared=$('shareGlobalToggle').checked;
  try{await request('global_share_set',{ejemplar_id:state.sharingCopyId,compartido:shared});closeDialog('shareCopyDialog',true);await loadBooks();toast(shared?'Ejemplar compartido con la comunidad.':'Ejemplar oculto para el resto de usuarios.');}
  catch(err){toast(err.message,true);}finally{btn.disabled=false;}
 };
 for(const id of Object.keys(otherDialogBaselines)){
   $(id).addEventListener('cancel',event=>{if(!canDiscardEditor(id))event.preventDefault();else otherDialogBaselines[id]=null;});
   $(id).addEventListener('close',()=>{otherDialogBaselines[id]=null;});
 }
 for(const id of ['bookDialog','metadataDialog']){
  $(id).addEventListener('cancel',event=>{if(!canDiscardEditor(id))event.preventDefault();else editorBaselines[id]=null;});
  $(id).addEventListener('close',()=>{editorBaselines[id]=null;});
 }
 window.addEventListener('beforeunload',event=>{if(anyUnsavedEditor()){event.preventDefault();event.returnValue='';}});
 // Comprobar mensajes sin leer aproximadamente una vez por minuto cuando la pestaña está activa.
 window.setInterval(()=>{if(state.user&&!document.hidden)refreshMailboxUnread().catch(()=>{});},60000);
 document.addEventListener('visibilitychange',()=>{if(state.user&&!document.hidden)refreshMailboxUnread().catch(()=>{});});
 $('toggleAuth').onclick=()=>authMode(!state.register);
 $('togglePasswordVisibility').onclick=()=>{const field=$('authPassword'),btn=$('togglePasswordVisibility');const visible=field.type==='password';field.type=visible?'text':'password';btn.querySelector('.password-eye-open').hidden=visible;btn.querySelector('.password-eye-closed').hidden=!visible;btn.setAttribute('aria-label',visible?'Ocultar contraseña':'Mostrar contraseña');btn.setAttribute('aria-pressed',String(visible));};
 $('authForm').onsubmit=async e=>{
  e.preventDefault();const f=e.currentTarget;
  try {const data={email:f.elements.email.value.trim(),password:f.elements.password.value};
   if(state.register){
    if(!state.invitationValid||!state.signupToken)throw Error('Necesitas una invitación de alta válida.');
    data.nombre=f.elements.nombre.value.trim();data.token=state.signupToken;
    const v=await request('register',data);
    state.signupToken=null;state.invitationValid=false;
    f.reset();resetPasswordVisibility();showVerification(v.email,v.email_sent?'Te hemos enviado el código de verificación.':'Cuenta creada, pero no se pudo enviar el correo. Comprueba SMTP y solicita otro código.');
   }else{
    const v=await request('login',data);
    f.reset();resetPasswordVisibility();await showAuthenticated(v.user);
   }
  }catch(err){
   if(err.code==='EMAIL_NOT_VERIFIED')showVerification(f.elements.email.value.trim(),'Introduce el código que recibiste o solicita uno nuevo.');
   else toast(err.message,true);
  }
 };
 $('verifyForm').onsubmit=async e=>{
  e.preventDefault();const f=e.currentTarget;
  try{const v=await request('verify_email',{email:state.pendingEmail,code:f.elements.code.value.trim()});
   f.reset();await showAuthenticated(v.user);toast('Correo verificado y cuenta activada.');
  }catch(err){toast(err.message,true);}
 };
 $('resendVerifyBtn').onclick=async()=>{
  try{const v=await request('resend_verification',{email:state.pendingEmail});toast(v.message||'Si hay una cuenta pendiente, recibirás otro código.');}
  catch(err){toast(err.message,true);}
 };
 $('backToLoginBtn').onclick=()=>{state.pendingEmail='';authMode(false);$('authInvitationMessage').hidden=false;};
 $('adminUsersBtn').onclick=async()=>{if($('accountDialog').open&&!closeDialog('accountDialog'))return;try{await refreshAdminUsers();$('adminUsersDialog').showModal();}catch(e){toast(e.message,true);}};
 $('refreshUsersBtn').onclick=async()=>{try{await refreshAdminUsers();}catch(e){toast(e.message,true);}};
 $('showDeletedAccounts').onchange=renderAdminUserList;
 $('adminUsersList').onclick=async e=>{
  const details=e.target.closest('[data-user-details]');
  if(details){try{await openAccount(Number(details.dataset.userDetails),true);}catch(err){toast(err.message,true);}return;}
  const block=e.target.closest('[data-user-block]');if(!block)return;
  const target=accountsForAdmin.find(u=>Number(u.id)===Number(block.dataset.userBlock));if(!target)return;
  const shouldBlock=block.dataset.block==='1';
  if(!confirm((shouldBlock?'¿Bloquear el acceso a':'¿Reactivar')+' la cuenta '+target.email+'?'))return;
  block.disabled=true;
  try{const v=await request('admin_account_block',{usuario_id:Number(target.id),bloquear:shouldBlock});toast(v.message);await refreshAdminUsers();}
  catch(err){toast(err.message,true);}finally{block.disabled=false;}
 };
 $('accountDetails').onclick=async e=>{const transfer=e.target.closest('[data-transfer-lib]');if(transfer)await transferFromAccount(transfer);};
 $('accountDeleteForm').onsubmit=async e=>{
  e.preventDefault();const form=e.currentTarget;
  if(!selectedAccountId)return;
  if(form.elements.confirmacion.value.trim()!=='ELIMINAR'){toast('Debes escribir ELIMINAR exactamente.',true);return;}
  if(!confirm('ATENCIÓN: la cuenta será dada de baja definitivamente. Las bibliotecas exclusivas y sus libros y préstamos se eliminarán. ¿Continuar?'))return;
  const button=$('accountDeleteSubmit');button.disabled=true;
  try{
   const data={usuario_id:selectedAccountId,password:form.elements.password.value,confirmacion:'ELIMINAR'};
   if(accountAdminView)data.email_confirmado=form.elements.email_confirmado.value.trim();
   const v=await request('account_delete',data);toast(v.message);
   closeDialog('accountDialog',true);form.reset();
   if(!accountAdminView){location.reload();return;}
   await refreshAdminUsers();
  }catch(err){toast(err.message,true);}finally{button.disabled=false;}
 };
 $('appAdminInviteBtn').onclick=()=>{$('appAdminInviteWhatsappArea').hidden=true;$('appAdminInviteWhatsappLink').value='';$('appAdminInviteDialog').showModal();markDialogClean('appAdminInviteDialog');};
 $('appAdminInviteWhatsappButton').onclick=async()=>{
  const btn=$('appAdminInviteWhatsappButton');btn.disabled=true;
  try{
   const result=await request('registration_invite_whatsapp_create',{});
   const link=result.url;
   if(!/^https:\/\/[^\s]+$/i.test(link))throw Error('El servidor ha generado un enlace incorrecto.');
   const message='Te invito a BibliotecAPP. Abre este enlace para registrarte (válido 7 días y de un solo uso): '+link;
   $('appAdminInviteWhatsappLink').value=link;
   $('appAdminInviteWhatsappShare').href='https://wa.me/?text='+encodeURIComponent(message);
   $('appAdminInviteWhatsappArea').hidden=false;
   toast('Enlace creado. Compártelo por WhatsApp o cópialo.');
  }catch(err){toast(err.message,true);}finally{btn.disabled=false;}
 };
 $('appAdminInviteWhatsappCopy').onclick=async()=>{
  const input=$('appAdminInviteWhatsappLink');
  try{await navigator.clipboard.writeText(input.value);toast('Enlace copiado.');}
  catch{input.select();toast('Selecciona y copia el enlace.');}
 };
 $('appAdminInviteForm').onsubmit=async e=>{
  e.preventDefault();const form=e.currentTarget;const button=form.querySelector('[type=submit]');button.disabled=true;
  try{const result=await request('registration_invite_create',{email:form.elements.email.value.trim()});
   form.reset();closeDialog('appAdminInviteDialog',true);toast(result.message||'Invitación enviada.');
  }catch(err){toast(err.message,true);}finally{button.disabled=false;}
 };
 $('logoutBtn').onclick=async()=>{if(!canDiscardEditor('accountDialog'))return;try{await request('logout',{});location.reload();}catch(e){toast(e.message,true);}};
 $('librarySelect').onchange=async e=>{
  if(['bookDialog','metadataDialog'].some(id=>$(id).open&&!canDiscardEditor(id))){e.target.value=String(state.libraryId);return;}
  for(const id of ['bookDialog','loanDialog','metadataDialog','libraryDialog'])closeDialog(id,true);
  const nextLib=Number(e.target.value);state.genreSelections={Add:[],Meta:[]};await refreshLibraries(nextLib);
 };
 let pendingLibraryAction='';
 function showLibraryDanger(action){
  if(!state.libraryId||state.library?.rol!=='propietario')return;
  pendingLibraryAction=action;
  const reset=action==='library_reset';
  $('libraryDangerTitle').textContent=reset?'Resetear biblioteca':'Borrar biblioteca';
  $('libraryDangerMessage').textContent=reset
   ?`Se retirarán todos los ejemplares de «${state.library.nombre}», sin borrar sus préstamos y mensajes históricos. Escribe RESETEAR y tu contraseña para continuar. No se puede deshacer desde la aplicación.`
   :`La biblioteca «${state.library.nombre}» y todos sus ejemplares desaparecerán de los catálogos activos. Se conservarán registros históricos necesarios. Escribe BORRAR y tu contraseña para confirmar.`;
  $('libraryDangerForm').reset();$('libraryDangerConfirm').placeholder=reset?'RESETEAR':'BORRAR';
  $('libraryDangerDialog').showModal();
 }
 $('libraryResetBtn').onclick=()=>showLibraryDanger('library_reset');
 $('libraryDeleteBtn').onclick=()=>showLibraryDanger('library_delete');
 $('libraryDangerCancel').onclick=$('libraryDangerCancel2').onclick=()=>$('libraryDangerDialog').close();
 $('libraryDangerForm').onsubmit=async e=>{
  e.preventDefault();const action=pendingLibraryAction,lib=state.libraryId;
  const btn=$('libraryDangerSubmit');btn.disabled=true;
  try{const v=await request(action,{biblioteca_id:lib,confirmacion:$('libraryDangerConfirm').value.trim(),password:$('libraryDangerPassword').value});
   $('libraryDangerDialog').close();if(action==='library_delete')await refreshLibraries();else{readingOverviewStale=true;communityOverviewStale=true;await loadBooks();if(!$('readingOverview').hidden)await refreshReadingOverview();}
   if(action==='library_delete'){communityOverviewStale=true;await openAccount();}
   toast(v.message||'Operación completada.');
  }catch(err){toast(err.message,true);}finally{btn.disabled=false;$('libraryDangerPassword').value='';}
 };
 $('createLibraryBtn').onclick=async()=>{
  const name=prompt('Nombre de la nueva biblioteca:');if(name===null)return;
  if($('accountDialog').open&&!closeDialog('accountDialog'))return;
  try{const v=await request('library_create',{nombre:name.trim()});await refreshLibraries(v.id);toast('Biblioteca creada.');}catch(e){toast(e.message,true);}
 };

 $('renameLibraryBtn').onclick=async()=>{
  const name=prompt('Nuevo nombre para esta biblioteca:',state.library.nombre);if(name===null)return;
  try{await request('library_rename',{nombre:name.trim()});const id=state.libraryId;await refreshLibraries(id);renderMembers();toast('Biblioteca renombrada.');}catch(e){toast(e.message,true);}
 };
 $('generateInviteBtn').onclick=async()=>{
  try{const v=await request('invite_create',{});
   const url=new URL(location.href);url.search='';url.hash='';url.searchParams.set('invite',v.token);
   $('invitationLink').value=url.href;$('invitationLinkArea').hidden=false;
   toast('Enlace para un miembro ya registrado (7 días, un solo uso).');
  }catch(e){toast(e.message,true);}
 };
 $('copyInviteBtn').onclick=async()=>{
  try{await navigator.clipboard.writeText($('invitationLink').value);toast('Enlace copiado.');}
  catch{ $('invitationLink').select();toast('Copia el enlace seleccionado.');}
 };
 $('membersList').onclick=async e=>{
  const b=e.target.closest('[data-remove]');if(!b)return;
  const m=state.members.find(x=>Number(x.id)===Number(b.dataset.remove));
  if(!m||!confirm('¿Retirar a '+m.nombre+'? Sus ejemplares seguirán registrados en la biblioteca.'))return;
  try{await request('member_remove',{usuario_id:m.id});await refreshMembers();renderMembers();toast('Miembro retirado.');}catch(err){toast(err.message,true);}
 };
 $('navBooks').onclick=()=>{if(navigateAppPage('books'))focusCollectionSearch();};
 $('navAddBook').onclick=()=>{if(!canWrite())return;if(activeAppPage==='add'){window.scrollTo({top:0,behavior:'smooth'});return;}openAdd();};
 $('navCommunities').onclick=()=>openGlobalCommunity();

 setupGlobalListeners();
 $('navAccount').onclick=async()=>{try{await openAccount();}catch(e){toast(e.message,true);}};
 $('accountLoansBtn').onclick=openLoansPanel;
 $('loansBack').onclick=()=>navigateAppPage('account');
 $('loansTabActive').onclick=()=>{if(loansView==='active')return;loansView='active';loansPage=1;loadLoansPanel();};
 $('loansTabHistory').onclick=()=>{if(loansView==='history')return;loansView='history';loansPage=1;loadLoansPanel();};
 $('loansPrev').onclick=()=>{if(loansPage>1){loansPage--;loadLoansPanel();}};
 $('loansNext').onclick=()=>{loansPage++;loadLoansPanel();};
 $('loansList').onclick=async e=>{
  const button=e.target.closest('button[data-return-loan]');if(!button||button.disabled)return;
  const id=Number(button.dataset.returnLoan),libraryId=Number(button.dataset.libraryId),title=button.dataset.title;
  if(!id||!libraryId||!confirm(`¿Registrar la devolución de «${title}»?`))return;
  button.disabled=true;
  try{
   await request('loan_end',{id},'',libraryId);
   toast('Devolución registrada.');
   await loadLoansPanel();
   if(state.libraryId===libraryId)await loadBooks();
  }catch(err){toast(err.message,true);button.disabled=false;}
 };
 $('acceptInvite').onclick=async()=>{
  try{const v=await request('invite_accept',{token:state.invitation});state.invitation=null;$('inviteBanner').hidden=true;
   await refreshLibraries(v.biblioteca_id);toast('Ya perteneces a la biblioteca compartida.');
  }catch(e){toast(e.message,true);}
 };
 $('dismissInvite').onclick=()=>{state.invitation=null;$('inviteBanner').hidden=true;};
 $('addBtn').onclick=()=>openAdd();$('lookupBtn').onclick=()=>lookupIsbn();$('retryExternal').onclick=()=>lookupIsbn(true);
 $('addIdentifyNext').onclick=()=>lookupIsbn();
 $('showManualIsbn').onclick=()=>showManualIsbn(true);
 $('addWithoutIsbn').onclick=()=>{state.bookMeta.manualNoIsbn=true;$('isbn').value='';updateIdentifyContinue();setAddWizardStep(2);};
 $('addReviewBack').onclick=()=>setAddWizardStep(1);
 $('addReviewNext').onclick=()=>setAddWizardStep(3);
 $('addSaveBack').onclick=()=>setAddWizardStep(2);
 document.querySelectorAll('#bookDialog [data-add-step-button]').forEach(button=>{
  button.onclick=()=>{
   const to=Number(button.dataset.addStepButton);
   if(to<=addWizardStep)setAddWizardStep(to);
   else if(to===addWizardStep+1)setAddWizardStep(to);
  };
 });
 $('metadataRefresh').onclick=refreshMetadataForEdition;
 $('metadataApplySuggestions').onclick=applyMetadataSuggestions;
 $('coverSearchAdd').onclick=()=>searchCovers('Add');
 $('coverSearchMeta').onclick=()=>searchCovers('Meta');
 for(const target of ['Add','Meta']){
  $('coverGoogle'+target).addEventListener('click',()=>updateGoogleCoverLink(target));
  if($('coverUseUrl'+target))$('coverUseUrl'+target).onclick=()=>applyExternalCover(target);
  $('coverUrl'+target).onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();applyExternalCover(target);}};
 }
 // En Añadir libro la URL está siempre visible: pegar una imagen inicia la verificación.
 let addCoverUrlTimer=null;
 const scheduleAddCoverUrl=delay=>{
  clearTimeout(addCoverUrlTimer);
  const field=$('coverUrlAdd');
  if(!field.value.trim()){$('coverUrlStatusAdd').textContent='';return;}
  addCoverUrlTimer=setTimeout(()=>{
   if($('bookDialog').open && addWizardStep===2)void applyExternalCover('Add');
  },delay);
 };
 $('coverUrlAdd').addEventListener('paste',()=>scheduleAddCoverUrl(80));
 $('coverUrlAdd').addEventListener('input',event=>scheduleAddCoverUrl(event.inputType==='insertFromPaste'?80:450));
 for(const target of ['Add','Meta']){
  // Incluso si ya está marcada «Sin portada», pulsarla durante la búsqueda cuenta como decisión explícita.
  $('coverChoices'+target).addEventListener('click',e=>{if(e.target.closest('label.cover-option'))state['coverTouched'+target]=true;});
  $('coverChoices'+target).onchange=e=>{
   const radio=e.target.closest('input[type="radio"]');if(!radio)return;
   state['coverTouched'+target]=true;
   selectCoverUrl(target,radio.value);
  };
 }

 $('isbn').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();lookupIsbn();}};
 $('isbn').oninput=()=>{state.bookMeta.manualNoIsbn=false;updateIdentifyContinue();hideLookupActivities();state.lookupSeq++;state.coverAutoSeq++;state.coverLoadingAdd=false;$('saveBook').disabled=false;clearCoverChoices('Add');state.bookMeta.portada_url='';previewAddCover('');defaultCoverStatus('La portada se mostrará aquí al buscar el ISBN.');$('existingNotice').hidden=true;$('lookupStatus').textContent='';$('retryExternal').hidden=true;$('webIsbnSearch').hidden=true;$('saveBook').textContent='Guardar ejemplar';};
 $('scanBtn').onclick=scanCamera;$('stopScan').onclick=stopCamera;
 $('scanZoom').oninput=e=>{$('zoomValue').textContent=Number(e.target.value).toFixed(1)+'×';};
 $('scanZoom').onchange=e=>{state.cameraZoom=Number(e.target.value);scanConstraint('zoom',state.cameraZoom);};
 $('scanTorch').onclick=async()=>{
  const next=!state.cameraTorch;
  await scanConstraint('torch',next);
  if(state.cameraTrack?.getSettings?.().torch===next){
   state.cameraTorch=next;$('scanTorch').textContent=next?'🔦 Apagar luz':'🔦 Encender luz';
  }
 };
 $('scanPhoto').onchange=async e=>{const file=e.target.files?.[0];e.target.value='';await scanPhoto(file);};
 document.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>closeDialog(b.dataset.close));
 $('bookDialog').addEventListener('close',()=>{hideLookupActivities();stopCamera();state.coverAutoSeq++;state.lookupSeq++;state.coverLoadingAdd=false;});
 $('bookForm').onsubmit=async e=>{
  e.preventDefault();
  if(addWizardStep!==3){
   if(addWizardStep===1)setAddWizardStep(2);
   else setAddWizardStep(3);
   return;
  }
  const f=e.currentTarget;
  const data={isbn:f.elements.isbn.value,titulo:f.elements.titulo.value,autores:f.elements.autores.value,
   editorial:f.elements.editorial.value,anio_publicacion:f.elements.anio_publicacion.value,paginas:f.elements.paginas.value,generos:state.genreSelections.Add,valoracion_personal:personalRatingFromPicker('Add'),
   notas:f.elements.notas.value,ubicacion:f.elements.ubicacion.value,propietario_usuario_id:Number(f.elements.propietario_usuario_id.value),
   descripcion:state.bookMeta.descripcion||'',portada_url:state.bookMeta.portada_url||'',fuente:state.bookMeta.fuente||'manual',
   edicion_id:state.bookMeta.existingEdition||null};
  if(state.coverChoiceAdd!==null)data.portada_elegida=state.coverChoiceAdd;
  $('saveBook').disabled=true;
  try{
   try{await request('add',data);}catch(err){
    if(err.code!=='duplicate_owner')throw err;
    if(!confirm('Este propietario ya tiene una copia registrada. ¿Confirmas que se trata de un segundo ejemplar físico?'))return;
    await request('add',{...data,confirmar_segundo_ejemplar:true});
   }
   toast('Ejemplar registrado.');closeDialog('bookDialog',true);state.page=1;await loadBooks();
  }catch(err){toast(err.message,true);}finally{$('saveBook').disabled=false;}
 };
 $('metadataCopySelect').onchange=e=>{
  saveCurrentCopyDraft();loadMetadataCopy(Number(e.target.value));
 };
 $('metadataDeleteCopy').onclick=async()=>{
  const copy=metadataCopyById(state.activeCopyId);
  if(!copy||!canManage(copy)||!confirm('¿Eliminar este ejemplar? Las copias de otros propietarios permanecerán intactas.'))return;
  try{await request('delete',{id:copy.id});closeDialog('metadataDialog',true);toast('Ejemplar retirado.');await loadBooks({focusId:returnToEdition});}
  catch(err){toast(err.message,true);}
 };
 $('metadataForm').onsubmit=async e=>{
  e.preventDefault();if(!canWrite()||!state.selectedBook)return;
  saveCurrentCopyDraft();const f=e.currentTarget;
  const edition={edicion_id:state.selectedBook.edicion_id,titulo:f.elements.titulo.value,autores:f.elements.autores.value,
   editorial:f.elements.editorial.value,anio_publicacion:f.elements.anio_publicacion.value,paginas:f.elements.paginas.value,generos:state.genreSelections.Meta,valoracion_personal:personalRatingFromPicker('Meta'),descripcion:f.elements.descripcion.value};
  if(state.coverChoiceMeta!==null)edition.portada_elegida=state.coverChoiceMeta;
  const modified=Object.values(state.copyDrafts).filter(d=>{
   const prev=metadataCopyById(d.id);return prev && (String(d.notas)!==String(prev.notas||'')||
    String(d.ubicacion)!==String(prev.ubicacion||'')||String(d.estado_lectura)!==String(prev.estado_lectura||'pendiente')||Number(d.propietario_usuario_id)!==Number(prev.propietario_usuario_id));
  });
  const save=$('metadataSave');save.disabled=true;
  try{
   await request('record_save',{...edition,ejemplares:modified});
   closeDialog('metadataDialog',true);toast('Ficha y ejemplares actualizados.');await loadBooks({focusId:returnToEdition});
  }catch(err){toast(err.message,true);}finally{save.disabled=false;}
 };
 $('loanCopySelect').onchange=refreshLoanCopy;
 $('loanForm').onsubmit=async e=>{
  e.preventDefault();const f=e.currentTarget;
  const copy=state.loanCopies.find(c=>Number(c.id)===Number($('loanCopySelect').value));
  if(!copy)return;
  try{
   if(copy.prestamo_id){await actionWithRefresh('loan_end',{id:copy.id},'Devolución registrada.');}
   else{await actionWithRefresh('loan_start',{id:copy.id,prestado_a:f.elements.prestado_a.value,fecha_prevista:f.elements.fecha_prevista.value},'Préstamo registrado.');}
   closeDialog('loanDialog',true);
  }catch(err){toast(err.message,true);}
 };
 $('bookGrid').addEventListener('error',e=>{
  const img=e.target;
  if(img instanceof HTMLImageElement && img.classList.contains('card-cover')){
   const div=document.createElement('div');div.className='card-cover no-cover';div.textContent='Sin portada';img.replaceWith(div);
  }
 },true);
 $('previewCover').onerror=()=>previewAddCover('');
 $('metadataCover').onerror=()=>showCurrentMetadataCover('');
 $('bookGrid').addEventListener('change',async e=>{
  const sel=e.target.closest('select[data-reading-copy]');if(!sel)return;
  const id=Number(sel.dataset.readingCopy),copy=currentCopy(id),newValue=sel.value;
  if(!copy||!canManage(copy)){sel.value=copy?.estado_lectura||'pendiente';return;}
  const oldValue=copy.estado_lectura||'pendiente';if(newValue===oldValue)return;
  const libId=state.libraryId;sel.disabled=true;
  try{
   await request('copy_reading_set',{id,estado_lectura:newValue});
   if(libId!==state.libraryId)return;
   const current=currentCopy(id);if(current){const source=state.list.find(b=>Number(b.edicion_id)===Number(current.edicion_id));const raw=source?.ejemplares.find(c=>Number(c.id)===id);if(raw)raw.estado_lectura=newValue;}
   sel.classList.remove('reading-'+oldValue);sel.classList.add('reading-'+newValue);
   $('bookGrid').querySelectorAll(`[data-reading-status="${id}"]`).forEach(node=>{node.classList.remove('reading-'+oldValue);node.classList.add('reading-'+newValue);node.textContent='Estado: '+({pendiente:'Pendiente',leyendo:'Leyendo',leido:'Leído'}[newValue]||newValue);});
   toast('Estado de lectura actualizado.');
   if(state.readingFilter){await loadBooks({focusId:current?.edicion_id||null});}
  }catch(err){sel.value=oldValue;toast(err.message,true);}
  finally{sel.disabled=false;}
 });
 $('bookGrid').onclick=async e=>{
  const b=e.target.closest('button[data-action]');if(!b)return;
  const action=b.dataset.action;
  if(action==='share-copy'){try{await openShareCopy(Number(b.dataset.copy));}catch(err){toast(err.message,true);}return;}
  if(action==='copy-book-search'){await copyBookSearch(b.dataset.query);return;}
  if(action==='rate-book' || action==='clear-book-rating'){
   const id=Number(b.dataset.edition),book=currentBook(id);
   if(!book)return;
   const block=b.closest('[data-personal-for]');
   if(!block || block.dataset.saving==='1')return;
   const rating=action==='clear-book-rating'?null:Number(b.dataset.value);
   if(rating!==null && (!(rating>=0.5&&rating<=5) || !Number.isInteger(rating*2)))return;
   block.dataset.saving='1';block.querySelectorAll('button').forEach(button=>button.disabled=true);
   try{
    const libAtStart=state.libraryId;
    const result=await request('personal_rating_set',{edicion_id:id,valoracion_personal:rating});
    if(libAtStart!==state.libraryId)return;
    book.valoracion_personal=result.valoracion_personal;
    const current=$('bookGrid').querySelector(`[data-personal-for="${id}"]`);
    if(current)current.outerHTML=personalRatingCard(book);
    toast(rating===null?'Valoración eliminada.':'Tu valoración se ha guardado.');
    // La valoración también ha marcado como leídos los ejemplares propios.
    await loadBooks({focusId:id});
   }catch(err){toast(err.message,true);block.dataset.saving='0';block.querySelectorAll('button').forEach(button=>button.disabled=false);}
   return;
  }
  if(action==='rating-retry'){
   const id=Number(b.dataset.edition);
   b.disabled=true;
   try{
    const response=await request('ratings',null,'&edicion_id='+encodeURIComponent(id)+'&forzar=1');
    const book=currentBook(id);
    if(book)book.valoraciones=response.valoraciones||{};
    const slot=$('bookGrid').querySelector(`[data-ratings-for="${id}"]`);
    if(slot){slot.innerHTML=ratingsMarkup(response.valoraciones||{},false,book?.isbn13||'',book?.titulo||'',book?.autores||'');slot.title='';}
    if(Object.values(response.valoraciones||{}).every(r=>r.estado==='error'))toast('Las valoraciones no se han podido recuperar. Consulta el motivo junto a cada fuente.',true);
   }catch(err){toast('Valoraciones: '+err.message,true);}
   finally{b.disabled=false;}
   return;
  }
  if(action==='share-book'){await sharePrimaryCopyForBook(Number(b.dataset.edition));return;}
  if(action==='add-copy'){
   const book=currentBook(b.dataset.edition);if(book)openAdd(book.isbn13||'',book);return;
  }
  if(action==='edit-meta'||action==='open-book-details'){openMetadata(currentBook(b.dataset.edition));return;}
  if(action==='loan-book'){openLoanForBook(currentBook(b.dataset.edition));return;}
 };
 $('genreFilterOptions').onclick=e=>{
  const btn=e.target.closest('[data-genre-filter]');if(!btn)return;
  const v=btn.dataset.genreFilter;
  if(v==='unclassified')state.genreUnclassified=!state.genreUnclassified;
  else{const id=Number(v);state.genreIds=state.genreIds.includes(id)?state.genreIds.filter(n=>n!==id):[...state.genreIds,id];}
  state.page=1;renderGenreFilter();saveCollectionPrefs();loadBooks();
 };
 $('readingFilterOptions').onclick=e=>{
  const btn=e.target.closest('[data-reading]');if(!btn)return;
  state.readingFilter=btn.dataset.reading;state.page=1;renderGenreFilter();saveCollectionPrefs();loadBooks();
 };
 $('resetFilters').onclick=clearCatalogFilters;
 $('resetFiltersAdvanced').onclick=clearCatalogFilters;
 $('toggleCatalogFilters').onclick=()=>setCatalogFiltersExpanded($('catalogAdvancedFilters').hidden);
 $('activeFiltersChips').onclick=e=>{
  const btn=e.target.closest('button[data-clear-filter]');if(!btn)return;
  if(btn.dataset.clearFilter==='genre')state.genreIds=state.genreIds.filter(x=>x!==Number(btn.dataset.filterValue));
  if(btn.dataset.clearFilter==='unclassified')state.genreUnclassified=false;
  if(btn.dataset.clearFilter==='reading')state.readingFilter='';
  state.page=1;renderGenreFilter();saveCollectionPrefs();loadBooks();
 };
 $('viewCompact').onclick=()=>setCatalogViewMode('compact');
 $('viewDetailed').onclick=()=>setCatalogViewMode('detailed');
 for(const which of ['Add','Meta']){
  $('genrePicker'+which).onclick=e=>{const btn=e.target.closest('[data-pick-genre]');if(btn)toggleGenre(which,Number(btn.dataset.pickGenre));};
  // Los géneros son un vocabulario fijo desde la v0.2.31.
  $('personalRating'+which).oninput=e=>updatePersonalPicker(which,e.target.value);
 }
 $('savePersonalRating').onclick=async()=>{
  const book=state.selectedBook;if(!book)return;
  const b=$('savePersonalRating');b.disabled=true;
  try{const r=await request('personal_rating_set',{edicion_id:book.edicion_id,valoracion_personal:personalRatingFromPicker('Meta')});book.valoracion_personal=r.valoracion_personal;updateSavedPersonalBaseline('metadataDialog');toast('Tu valoración se ha guardado.');await loadBooks();}
  catch(e){toast(e.message,true);}finally{b.disabled=false;}
 };
 let debounce;$('search').oninput=e=>{clearTimeout(debounce);state.q=e.target.value.trim();state.page=1;saveCollectionPrefs();debounce=setTimeout(()=>loadBooks(),250);};
 $('readingOverviewClose').onclick=()=>setReadingOverviewVisible(false);
 $('readingOverviewRestore').onclick=()=>setReadingOverviewVisible(true);
 $('communityUpdatesClose').onclick=dismissCommunityUpdates;
 $('communityUpdatesDismiss').onclick=dismissCommunityUpdates;
 $('communityUpdatesExplore').onclick=()=>{dismissCommunityUpdates();void openGlobalCommunity();};
 $('communityUpdatesPrev').onclick=()=>$('communityUpdatesCarousel').scrollBy({left:-240,behavior:'smooth'});
 $('communityUpdatesNext').onclick=()=>$('communityUpdatesCarousel').scrollBy({left:240,behavior:'smooth'});
 $('communityUpdatesDialog').addEventListener('close',()=>{void acknowledgeCommunityUpdates();});
 $('booksRetry').onclick=()=>loadBooks({append:!!$('bookGrid').querySelector('article.book-card')});
 $('catalogSort').onchange=e=>{state.sort=e.target.value;state.page=1;saveCollectionPrefs();loadBooks();};
}
(async()=>{setupListeners();setupPwaInstall();try{const v=await request('me');await showAuthenticated(v.user);}catch(e){toast(e.message,true);}})();
