(function(){
'use strict';
const settings=window.atwAdminDesign||{};
const svgNS='http://www.w3.org/2000/svg';
const paths={home:'M3 11l9-8 9 8M5 10v11h5v-6h4v6h5V10',branding:'M3 4h18v16H3zM3 16l6-6 5 5 3-3 4 4M16 8h.01',projects:'M12 3l9 5-9 5-9-5zM3 12l9 5 9-5M3 16l9 5 9-5',studio:'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 11v6M12 7h.01',services:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',founder:'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21v-2a8 8 0 0 1 16 0v2z',team:'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.2a4 4 0 0 1 0 7.6',reviews:'M12 3l2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3l-5.5 2.9 1-6.2L3 9.6l6.2-.9z',sections:'M3 4h18v16H3zM3 11h18M12 11v9',contact:'M3 5h18v14H3zM3 5l9 8 9-8',logout:'M10 17l5-5-5-5M15 12H3M15 3h6v18h-6'};
function icon(key){const svg=document.createElementNS(svgNS,'svg');svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('width','20');svg.setAttribute('height','20');svg.setAttribute('fill','none');svg.setAttribute('stroke','currentColor');svg.setAttribute('stroke-width','1.65');svg.setAttribute('stroke-linecap','round');svg.setAttribute('stroke-linejoin','round');svg.setAttribute('aria-hidden','true');const p=document.createElementNS(svgNS,'path');p.setAttribute('d',paths[key]||paths.sections);svg.append(p);return svg;}
const labels={home:'Home page',branding:'Logo & branding',projects:'Projects',studio:'About us',about:'About us',services:'Services',founder:'Founder',team:'Team',reviews:'Reviews',sections:'Page sections',contact:'Contact'};
function text(el){return (el.textContent||'').trim().replace(/\s+/g,' ');}
function setLogo(src){const box=document.querySelector('.atw-admin-brand');if(!box)return;if(box.dataset.logo===String(src||''))return;box.dataset.logo=String(src||'');box.replaceChildren();if(src){const image=document.createElement('img');image.alt='Firm logo';image.src=src;image.addEventListener('error',()=>{box.textContent=settings.name||'4Line Architects';},{once:true});box.append(image);}else{box.textContent=settings.name||'4Line Architects';}}
function refreshLogo(){const api=window.atwArchWeb?.api;if(!api)return;fetch(api,{credentials:'same-origin',cache:'no-store'}).then(r=>r.ok?r.json():null).then(data=>{if(!data?.branding)return;const b=data.branding;let src=b.logoData||((b.showLogo||['logo','both'].includes(b.displayMode))?b.logoPath:'');if(src&&!src.startsWith('data:'))src=window.atwArchWeb.map[String(src).replace(/^\//,'')]||src;setLogo(src);}).catch(()=>{});}
function init(){
 const tabs=[...document.querySelectorAll('button[data-tab],a[data-tab]')];if(!tabs.length)return;
 const sidebar=tabs[0].closest('aside,.sidebar,.admin-sidebar')||tabs[0].parentElement.parentElement;sidebar.classList.add('atw-admin-sidebar');
 const original=Array.from(sidebar.querySelectorAll('*')).find(el=>el.children.length===0&&/^studio admin$/i.test(text(el)));let oldBrand=sidebar.querySelector('.sidebar-brand,.admin-brand,.brand');
 if(!oldBrand&&original)oldBrand=original.closest('a')||original.parentElement.parentElement;
 if(oldBrand&&oldBrand!==sidebar&&!tabs.some(t=>oldBrand.contains(t)))oldBrand.hidden=true;
 const brand=document.createElement('div');brand.className='atw-admin-brand';sidebar.prepend(brand);setLogo(settings.logo||'');
 for(const btn of tabs){const key=btn.dataset.tab;const title=labels[key]||text(btn).replace(/^\d+\s*/,'');btn.replaceChildren(icon(key==='about'?'studio':key),document.createTextNode(title));btn.addEventListener('click',()=>{tabs.forEach(t=>t.classList.toggle('atw-selected',t===btn));});}
 const selected=tabs.find(t=>t.matches('.active,.is-active,.current,[aria-selected="true"],[aria-current="page"]'))||tabs[0];selected.classList.add('atw-selected');
 const wrap=document.createElement('div');wrap.className='atw-logout-wrap';const logout=document.createElement('a');logout.className='atw-logout';logout.href=settings.logout;logout.append(icon('logout'),document.createTextNode('Log out'));wrap.append(logout);sidebar.append(wrap);
 for(const el of document.querySelectorAll('h1,h2,p,span,small,div')){if(el.children.length)continue;const t=text(el);if(/^website content$/i.test(t)){el.textContent='Admin Panel';el.classList.add('atw-admin-top-title');}else if(/^(4line architects\s*[·•]\s*guwahati|owner access only|studio admin|content)$/i.test(t)&&!el.closest('#editor')){el.hidden=true;}}
 function simplify(){
  for(const el of document.querySelectorAll('h1,h2,p')){if(el.closest('#editor')||el.children.length)continue;const t=text(el);if(/^make the first impression yours\.?$/i.test(t)){el.textContent='Home page';el.classList.add('atw-admin-page-title');}else if(/^edit the hero text visitors see first\.?$/i.test(t)){el.hidden=true;}}
 }
 simplify();
 const workspace=document.querySelector('.workspace')||document.querySelector('.admin-main');if(workspace)new MutationObserver(simplify).observe(workspace,{subtree:true,childList:true});
 const save=document.querySelector('#save-button');if(save){const statusEl=document.querySelector('#save-status,#status,.save-status,[role=status]');if(statusEl)new MutationObserver(()=>{if(/saved/i.test(text(statusEl)))refreshLogo();}).observe(statusEl,{childList:true,subtree:true,characterData:true});save.addEventListener('click',()=>{setTimeout(refreshLogo,1200);setTimeout(refreshLogo,3500);});}
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();