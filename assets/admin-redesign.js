(function(){
'use strict';
const settings=window.atwAdminDesign||{};
const svgNS='http://www.w3.org/2000/svg';
const paths={home:'M3 11l9-8 9 8M5 10v11h5v-6h4v6h5V10',branding:'M3 4h18v16H3zM3 16l6-6 5 5 3-3 4 4M16 8h.01',projects:'M12 3l9 5-9 5-9-5zM3 12l9 5 9-5M3 16l9 5 9-5',studio:'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 11v6M12 7h.01',services:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',founder:'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21v-2a8 8 0 0 1 16 0v2z',team:'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.2a4 4 0 0 1 0 7.6',reviews:'M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3l-5.5 2.9 1-6.2L3 9.6l6.2-.9z',sections:'M3 4h18v16H3zM3 11h18M12 11v9',contact:'M3 5h18v14H3zM3 5l9 8 9-8',logout:'M10 17l5-5-5-5M15 12H3M15 3h6v18h-6'};
function icon(key){const svg=document.createElementNS(svgNS,'svg');svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('width','20');svg.setAttribute('height','20');svg.setAttribute('fill','none');svg.setAttribute('stroke','currentColor');svg.setAttribute('stroke-width','1.65');svg.setAttribute('stroke-linecap','round');svg.setAttribute('stroke-linejoin','round');svg.setAttribute('aria-hidden','true');const p=document.createElementNS(svgNS,'path');p.setAttribute('d',paths[key]||paths.sections);svg.append(p);return svg;}
const labels={home:'Home Page',branding:'Logo & Branding',projects:'Projects',studio:'About Us',about:'About Us',services:'Services',founder:'Founder',team:'Teams',reviews:'Reviews',sections:'Page Sections',contact:'Contact'};
function text(el){return (el.textContent||'').trim().replace(/\s+/g,' ');}
function setLogo(src,mode,name){
 const box=document.querySelector('.atw-admin-brand');if(!box)return;
 name=String(name||settings.name||'4Line Architects');mode=['logo','name','both'].includes(mode)?mode:(src?'both':'name');
 if(!src)mode='name';
 const key=JSON.stringify([src,mode,name]);if(box.dataset.logo===key)return;box.dataset.logo=key;box.replaceChildren();
 if(mode!=='name'&&src){const image=document.createElement('img');image.alt=name;image.src=src;image.addEventListener('error',()=>{image.remove();if(!box.querySelector('.atw-admin-brand-name')){const label=document.createElement('span');label.className='atw-admin-brand-name';label.textContent=name;box.append(label);}},{once:true});box.append(image);}
 if(mode!=='logo'){const label=document.createElement('span');label.className='atw-admin-brand-name';label.textContent=name;box.append(label);}
}
function refreshLogo(){const api=window.atwArchWeb?.api;if(!api)return;fetch(api,{credentials:'same-origin',cache:'no-store'}).then(r=>r.ok?r.json():null).then(data=>{if(!data?.branding)return;const b=data.branding;let src=b.logoData||b.logoPath||'';if(src&&!src.startsWith('data:'))src=window.atwArchWeb.map[String(src).replace(/^\//,'')]||src;setLogo(src,b.displayMode||((b.showLogo&&src)?'both':'name'),b.name||b.firmName||b.logoAlt||settings.name);}).catch(()=>{});}
function init(){
 const tabs=[...document.querySelectorAll('button[data-tab],a[data-tab]')];if(!tabs.length)return;
 const sidebar=tabs[0].closest('aside,.sidebar,.admin-sidebar')||tabs[0].parentElement.parentElement;sidebar.classList.add('atw-admin-sidebar');
 // Remove the legacy branding block even if its CSS overrides the hidden attribute.
 const oldBlocks=new Set();
 for(const el of sidebar.querySelectorAll('*')){
  if(el.children.length||!/^studio\s*admin$/i.test(text(el)))continue;
  let block=el;
  while(block.parentElement&&block.parentElement!==sidebar&&!tabs.some(t=>block.parentElement.contains(t)))block=block.parentElement;
  oldBlocks.add(block);
 }
 for(const el of sidebar.querySelectorAll('.sidebar-brand,.admin-brand,.brand'))if(!tabs.some(t=>el.contains(t)))oldBlocks.add(el);
 for(const block of oldBlocks){block.style.setProperty('display','none','important');block.setAttribute('aria-hidden','true');}
 // Hide legacy footer labels and duplicate public-site link; keep the new logout and top preview.
 for(const el of sidebar.querySelectorAll('a,p,span,small,div,footer')){
  const t=text(el).replace(/^[\s←→•●◀]+/,'').trim();
  if(!/^(owner access only|view website)$/i.test(t))continue;
  let block=el;
  while(block.parentElement&&block.parentElement!==sidebar&&!tabs.some(tab=>block.parentElement.contains(tab))){
   const parentText=text(block.parentElement);
   if(!/^(?:[\s←→•●◀]*(?:owner access only|view website)[\s←→•●◀]*)+$/i.test(parentText))break;
   block=block.parentElement;
  }
  block.classList.add('atw-legacy-footer');block.style.setProperty('display','none','important');
 }
 const brand=document.createElement('div');brand.className='atw-admin-brand';sidebar.prepend(brand);setLogo(settings.logo||'',settings.mode,settings.name);
 for(const btn of tabs){const key=btn.dataset.tab;const title=labels[key]||text(btn).replace(/^\d+\s*/,'');btn.replaceChildren(icon(key==='about'?'studio':key),document.createTextNode(title));btn.addEventListener('click',()=>{tabs.forEach(t=>t.classList.toggle('atw-selected',t===btn));});}
 const selected=tabs.find(t=>t.matches('.active,.is-active,.current,[aria-selected="true"],[aria-current="page"]'))||tabs[0];selected.classList.add('atw-selected');
 const nav=document.createElement('div');nav.className='atw-admin-nav';tabs[0].parentElement.insertBefore(nav,tabs[0]);for(const btn of tabs)nav.append(btn);
 const wrap=document.createElement('div');wrap.className='atw-logout-wrap';const logout=document.createElement('a');logout.className='atw-logout';logout.href=settings.logout;logout.append(icon('logout'),document.createTextNode('Log out'));wrap.append(logout);sidebar.append(wrap);
 for(const el of document.querySelectorAll('h1,h2,p,span,small,div')){if(el.children.length)continue;const t=text(el);if(/^website content$/i.test(t)){el.textContent='Admin Panel';el.classList.add('atw-admin-top-title');}else if(/^(4line architects\s*[·•]\s*guwahati|owner access only|studio admin|content)$/i.test(t)&&!el.closest('#editor')){el.style.setProperty('display','none','important');}}
 // Use the same source of truth for sidebar labels and main view headings.
 const workspace=document.querySelector('.workspace')||document.querySelector('.admin-main');
 function simplify(){
  if(!workspace)return;
  // Presentation only: keep form fields, saved content and operational messages intact.
  for(const el of workspace.querySelectorAll('#panel-description,#panel-kicker')){
   el.classList.add('atw-redundant-copy');
  }
  const editorRoot=workspace.querySelector('#editor')||document.querySelector('#editor');
  if(editorRoot){
   for(const action of editorRoot.querySelectorAll('button,a')){
    if(action.classList.contains('atw-logo-remove')||!/^remove logo from site$/i.test(text(action)))continue;
    action.classList.add('atw-logo-remove');
    const preview=action.closest('.logo-preview');
    if(preview){
     const group=action.parentElement;
     if(group!==preview&&!group.querySelector('img'))group.classList.add('atw-logo-actions');
    }
    action.textContent='Remove Logo';
    action.setAttribute('aria-label','Remove logo from site');
   }

   for(const heading of editorRoot.querySelectorAll('h1,h2,h3,h4')){
    const el=heading.nextElementSibling;
    if(!el||!el.matches('p,small,.description,.subtitle,.section-description,.card-description')||el.matches('[role],[aria-live],[id],[data-path],.upload-hint,.project-image-status,.error,.notice,.validation,.required,.hint'))continue;
    if(el.querySelector('input,textarea,select,button,a,label,[role],[aria-live]'))continue;
    const copy=text(el);
    if(!copy||/required|must|maximum|minimum|up to|MB\b|KB\b|pixels?|dimensions?|JPG|JPEG|PNG|WebP|MP4|error|invalid|failed|warning|cannot|could not|upload limit|file size|format|permission|access denied|delete|irreversible/i.test(copy))continue;
    el.classList.add('atw-redundant-copy');
    heading.classList.add('atw-compact-heading');
   }
   for(const el of editorRoot.querySelectorAll('p,small,span')){
    if(el.children.length||el.closest('label,[role],[aria-live]'))continue;
    if(/^(the main introduction at the top of the homepage\.?|choose how the brand appears in the header and footer\.?|this choice applies to both the header and footer\.?)$/i.test(text(el)))el.classList.add('atw-redundant-copy');
   }
  }
  const current=tabs.find(t=>t.classList.contains('atw-selected'))||tabs[0];
  const title=labels[current.dataset.tab]||text(current);
  const candidates=Array.from(workspace.querySelectorAll('h1,h2')).filter(el=>!el.closest('#editor')&&!el.classList.contains('atw-admin-top-title')&&!/^admin panel$/i.test(text(el)));
  const heading=candidates.find(el=>el.tagName==='H1')||candidates[0];
  if(heading){if(text(heading)!==title)heading.textContent=title;heading.classList.add('atw-admin-page-title');}
  for(const el of workspace.querySelectorAll('p,span,small')){
   if(el.closest('#editor')||el.children.length)continue;
   const t=text(el);
   if(/^edit the hero text visitors see first\.?$/i.test(t))el.hidden=true;
   if(heading&&el.compareDocumentPosition(heading)&Node.DOCUMENT_POSITION_FOLLOWING&&t.toLowerCase()===title.toLowerCase())el.hidden=true;
  }
 }
 document.title='Admin Panel · '+(settings.name||'4Line Architects');
 simplify();
 const tabStorageKey='atw-admin-active-tab:'+location.pathname.replace(/\/$/,'');
 let rememberedTab='';
 try{rememberedTab=sessionStorage.getItem(tabStorageKey)||'';}catch(e){}
 for(const tab of tabs)tab.addEventListener('click',()=>{
  try{sessionStorage.setItem(tabStorageKey,tab.dataset.tab);}catch(e){}
  simplify();requestAnimationFrame(simplify);
 });
 const restoreTab=tabs.find(tab=>tab.dataset.tab===rememberedTab);
 if(restoreTab&&restoreTab!==selected)restoreTab.click();
 if(workspace)new MutationObserver(simplify).observe(workspace,{subtree:true,childList:true,characterData:true});
 // Keep the status node available to the existing save code, but show only transient feedback.
 for(const link of document.querySelectorAll('a'))if(/^preview site$/i.test(text(link))&&!link.closest('#editor'))link.style.setProperty('display','none','important');
 const save=document.querySelector('#save-button');
 const editor=document.querySelector('#editor');
 if(save&&editor&&!save.closest('.atw-bottom-save')){
  const actions=document.createElement('div');actions.className='atw-bottom-save';
  // Move the existing button, preserving its ID, listeners and disabled state.
  if(save.form&& !save.form.contains(editor)){if(!save.form.id)save.form.id='atw-original-save-form';save.setAttribute('form',save.form.id);}
  editor.insertAdjacentElement('afterend',actions);actions.append(save);
 }
 const statusEl=document.querySelector('#save-status,#status,.save-status')||Array.from(document.querySelectorAll('span,small,p,div')).find(el=>!el.children.length&&!el.closest('#editor')&&/^(all changes saved|saved\s*[·•]\s*site updated)$/i.test(text(el)))||document.querySelector('[role=status]');
 if(statusEl){
  statusEl.style.setProperty('display','none','important');
  const toast=document.createElement('div');toast.className='atw-save-toast';toast.setAttribute('role','status');toast.setAttribute('aria-live','polite');toast.hidden=true;document.body.append(toast);
  let timer,requested=false;
  new MutationObserver(()=>{const message=text(statusEl);if(!message)return;
   if(/saved/i.test(message)&&!/unsaved|not saved|saving/i.test(message)){refreshLogo();if(!requested)return;toast.textContent='Changes saved successfully';toast.classList.remove('atw-toast-error');}
   else if(/error|failed|unable|invalid|could not|please|not saved|unsaved/i.test(message)&&requested){toast.textContent=message;toast.classList.add('atw-toast-error');}
   else return;
   requested=false;toast.hidden=false;clearTimeout(timer);timer=setTimeout(()=>{toast.hidden=true;},3500);
  }).observe(statusEl,{childList:true,subtree:true,characterData:true});
  if(save)save.addEventListener('click',()=>{requested=true;});
 }
 if(save)save.addEventListener('click',()=>{setTimeout(refreshLogo,1200);setTimeout(refreshLogo,3500);});
}
function initAndReveal(){try{init();}finally{if(typeof window.atwRevealAdmin==='function')window.atwRevealAdmin();}}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initAndReveal,{once:true});else initAndReveal();
})();