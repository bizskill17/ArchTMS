/* ArchTMS searchable dropdowns – native selects remain the source of truth. */
(function($){
  'use strict';
  if (!$) return;
  $(function(){
    const controls = new Map();
    let active = null, serial = 0;
    const ordered = new Set(['banka-tms-filter-status','quick-update-status','task-status','task-priority','banka-tms-filter-priority','user-role','banka-tms-task-group-by']);
    const panel = document.createElement('div');
    panel.className = 'banka-tms-searchable-select-panel banka-tms-search-panel-v319';
    panel.hidden = true;
    const search = document.createElement('input');
    search.type='search'; search.placeholder='Search options...'; search.autocomplete='off';
    search.className='banka-tms-searchable-select-search'; search.setAttribute('aria-label','Search options');
    const tools = document.createElement('div'); tools.className='banka-tms-select-tools-v319';
    const all=document.createElement('button'), clear=document.createElement('button');
    all.type=clear.type='button'; all.textContent='Select All'; clear.textContent='Clear';
    tools.append(all,clear);
    const list=document.createElement('div'); list.className='banka-tms-searchable-select-options'; list.id='banka-tms-search-list-v319'; list.setAttribute('role','listbox');
    panel.append(search,tools,list); document.body.append(panel);
    function disabled(o){return o.disabled||(o.parentElement.tagName==='OPTGROUP'&&o.parentElement.disabled);}
    function sync(c){
      const s=c.select, values=Array.from(s.selectedOptions).filter(o=>!s.multiple||o.value!=='');
      const label=values.length>1?values.length+' selected':values.length===1?values[0].textContent.trim():(s.dataset.multiPlaceholder||'Select an option...');
      if(c.label.textContent!==label)c.label.textContent=label;
      c.button.disabled=s.matches(':disabled');
      c.button.setAttribute('aria-required',String(s.required));
      c.button.setAttribute('aria-label',((s.getAttribute('aria-label')||s.labels?.[0]?.querySelector('span')?.textContent||s.name||'Select option')+' : '+label));
      // Native validation remains intact; proxy mirrors visibility of the original field.
      const hidden=s.hidden||s.style.display==='none';
      c.wrapper.hidden=hidden;
    }
    function position(){
      if(!active)return;
      const b=active.button;
      if(!b.isConnected||!b.getClientRects().length||b.disabled){close();return;}
      const r=b.getBoundingClientRect();
      if(r.bottom<0||r.top>innerHeight){close();return;}
      const w=Math.min(Math.max(r.width,180),innerWidth-16);
      const below=innerHeight-r.bottom-8, above=r.top-8, up=below<200&&above>below;
      panel.style.width=w+'px'; panel.style.left=Math.max(8,Math.min(r.left,innerWidth-w-8))+'px';
      panel.style.top=up?'auto':r.bottom+4+'px';
      panel.style.bottom=up?innerHeight-r.top+4+'px':'auto';
      panel.style.maxHeight=Math.max(90,Math.min(320,up?above:below))+'px';
    }
    function render(){
      if(!active)return;
      const c=active,s=c.select,q=search.value.trim().toLocaleLowerCase();
      list.replaceChildren(); tools.hidden=!s.multiple;
      list.setAttribute('aria-multiselectable',String(s.multiple));
      let opts=Array.from(s.options).filter(o=>!o.hidden&&(!s.multiple||o.value!==''));
      if(!ordered.has(s.id)&&!s.hasAttribute('data-keep-order')&&!s.classList.contains('banka-tms-pagination-size')){
        opts=opts.map((o,i)=>({o,i})).sort((a,b)=>{
          if(a.o.value===''||b.o.value==='')return a.o.value===''?(b.o.value===''?a.i-b.i:-1):1;
          return a.o.text.localeCompare(b.o.text,undefined,{sensitivity:'base'})||a.i-b.i;
        }).map(x=>x.o);
      }
      for(const o of opts){
        const text=o.textContent.trim();
        if(q&&!text.toLocaleLowerCase().includes(q))continue;
        const b=document.createElement('button');
        b.type='button'; b.className='banka-tms-searchable-select-option'+(o.selected?' selected':'');
        b.textContent=text; b.disabled=disabled(o); b.dataset.index=String(o.index);
        b.setAttribute('role','option'); b.setAttribute('aria-selected',String(o.selected)); b.tabIndex=-1;
        list.append(b);
      }
      if(!list.children.length){const empty=document.createElement('div');empty.className='banka-tms-select-empty-v319';empty.textContent='No matching options';list.append(empty);}
      position();
    }
    function close(focus=false){
      if(!active)return;
      const c=active;active=null;panel.hidden=true;
      c.wrapper.classList.remove('open');c.button.setAttribute('aria-expanded','false');
      if(focus&&c.button.isConnected)c.button.focus({preventScroll:true});
    }
    function open(c){
      if(c.select.matches(':disabled'))return;
      if(active===c){close(true);return;}
      close();active=c; c.wrapper.classList.add('open');c.button.setAttribute('aria-expanded','true');
      search.value='';panel.hidden=false;render();search.focus({preventScroll:true});
    }
    function change(c){
      $(c.select).trigger('change');sync(c);
      if(active===c){if(c.select.multiple)render();else close(true);}
    }
    list.addEventListener('click',e=>{
      const b=e.target.closest('button[data-index]');
      if(!b||b.disabled||!active)return;
      const c=active,o=c.select.options[Number(b.dataset.index)];
      if(!o||disabled(o))return;
      if(c.select.multiple)o.selected=!o.selected;else c.select.selectedIndex=o.index;
      change(c);
    });
    all.addEventListener('click',()=>{if(!active)return;const c=active;for(const o of c.select.options)if(o.value!==''&&!disabled(o)&&!o.hidden)o.selected=true;change(c);});
    clear.addEventListener('click',()=>{if(!active)return;const c=active;for(const o of c.select.options)if(!disabled(o))o.selected=false;change(c);});
    search.addEventListener('input',render);
    panel.addEventListener('keydown',e=>{
      if(e.key==='Escape'){e.preventDefault();close(true);return;}
      if(e.key==='Tab'){close();return;}
      const opts=Array.from(list.querySelectorAll('button:not(:disabled)'));
      if(!opts.length)return;
      const i=opts.indexOf(document.activeElement);
      if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();opts[i<0?(e.key==='ArrowDown'?0:opts.length-1):(i+(e.key==='ArrowDown'?1:-1)+opts.length)%opts.length].focus();}
      if(e.key==='Enter'&&e.target===search){e.preventDefault();opts[0].click();}
    });
    document.addEventListener('click',e=>{if(active&&!panel.contains(e.target)&&!active.wrapper.contains(e.target))close();});
    document.addEventListener('scroll',position,true);window.addEventListener('resize',position);
    function enhance(s){
      if(controls.has(s)||s.closest('#wpadminbar')||s.closest('[data-archfms],#archfms-root,[data-aet-root]'))return;
      // A select with size>1 is an actual listbox rather than a dropdown.
      if(s.size>1&&!s.multiple)return;
      const wrapper=document.createElement('div');wrapper.className=s.multiple?'banka-tms-multi-select':'banka-tms-searchable-select';
      if(s.classList.contains('banka-tms-pagination-size'))wrapper.classList.add('banka-tms-search-pagination-v319');
      const button=document.createElement('button');button.type='button';
      button.className=s.multiple?'banka-tms-multi-select-button':'banka-tms-searchable-select-button';
      button.id='banka-tms-select-v319-'+(++serial);button.setAttribute('aria-haspopup','listbox');button.setAttribute('aria-expanded','false');button.setAttribute('aria-controls',list.id);
      const label=document.createElement('span');const arrow=document.createElement('b');arrow.textContent='⌄';arrow.setAttribute('aria-hidden','true');button.append(label,arrow);
      s.before(wrapper);wrapper.append(s,button);s.classList.add('banka-tms-native-select-hidden');s.tabIndex=-1;
      const c={select:s,wrapper,button,label};controls.set(s,c);
      button.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();open(c);});
      button.addEventListener('keydown',e=>{if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();open(c);}});
      s.addEventListener('invalid',()=>{if(button.getClientRects().length)button.focus();});
      s.addEventListener('focus',()=>{if(button.getClientRects().length)button.focus();});
      $(s).on('change.archtmsSearch',()=>{sync(c);if(active===c)render();});
      const observer=new MutationObserver(()=>{sync(c);if(active===c)render();});
      observer.observe(s,{childList:true,subtree:true,attributes:true,characterData:true,attributeFilter:['disabled','selected','hidden','style','required','label','value']});
      c.observer=observer;sync(c);
    }
    function scan(root){if(root.nodeType!==1&&root.nodeType!==9)return;if(root.matches?.('select'))enhance(root);root.querySelectorAll('select').forEach(enhance);}
    scan(document);
    const mo=new MutationObserver(records=>{
      for(const r of records)for(const node of r.addedNodes)if(node.nodeType===1&&!panel.contains(node))scan(node);
      for(const [s,c] of controls){if(!s.isConnected){if(active===c)close();c.observer.disconnect();controls.delete(s);}else sync(c);}
    });
    mo.observe(document.body,{childList:true,subtree:true});
    // Existing modal code sometimes assigns .val() without firing change.
    // Synchronize labels and disabled state after those programmatic updates.
    setInterval(()=>{for(const c of controls.values())sync(c);if(active)position();},250);
  });
})(window.jQuery);
