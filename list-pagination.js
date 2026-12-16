(function(){
  function setup(id, placeholder){
    const table=document.getElementById(id);if(!table||!table.tBodies.length)return;
    let rows=[],items=[];
    const bar=document.createElement('div');bar.className='afms-list-controls';
    const existingSearch=id==='afms-missing-list'?document.getElementById('afms-missing-search'):id==='afms-report-list'?document.getElementById('afms-task-search'):null;const search=existingSearch||document.createElement('input');search.type='search';search.placeholder=placeholder;search.setAttribute('aria-label',placeholder);search.autocomplete='off';
    const sizeLabel=document.createElement('label');sizeLabel.textContent='Rows per page ';
    const size=document.createElement('select');size.setAttribute('aria-label','Rows per page');[10,25,50,100].forEach(n=>{const option=document.createElement('option');option.value=String(n);option.textContent=String(n);size.appendChild(option)});sizeLabel.appendChild(size);if(!existingSearch)bar.append(search);
    const pager=document.createElement('nav');pager.className='afms-list-pagination';pager.setAttribute('aria-label','Table pages');
    const summary=document.createElement('span'),buttons=document.createElement('div');buttons.append(sizeLabel);pager.append(summary,buttons);
    const container=table.closest('.scroll');if(id==='afms-report-list'||id==='afms-missing-list'){if(!existingSearch)container.insertBefore(bar,table);container.appendChild(pager)}else{const tabs=container.parentNode.querySelector('.tabs');if(tabs){tabs.classList.add('afms-flow-tabs-search');tabs.appendChild(bar)}else container.parentNode.insertBefore(bar,container);container.after(pager)}
    const empty=document.createElement('p');empty.className='afms-list-empty';empty.textContent='No matching records.';empty.hidden=true;pager.before(empty);
    let page=1;const projectFilter=id==='afms-missing-list'?document.getElementById('afms-missing-project'):null;
    function searchable(row){return Array.from(row.cells).slice(0,id==='afms-flow-list'?8:id==='afms-missing-list'?7:9).map(cell=>{const clone=cell.cloneNode(true);clone.querySelectorAll('select').forEach(n=>{const original=cell.querySelector('select');n.replaceWith(document.createTextNode(original?.selectedOptions[0]?.textContent||''))});clone.querySelectorAll('dialog,form,button').forEach(n=>n.remove());return clone.textContent}).join(' ').toLocaleLowerCase()}
    let indexed=[];function refresh(){rows=Array.from(table.tBodies[0].rows);items=rows.filter(row=>!row.classList.contains('afms-report-group'));indexed=items.map(row=>({row,text:searchable(row)}));render()}
    function render(){
      const query=search.value.trim().toLocaleLowerCase();const project=projectFilter?.value||'';const filtered=indexed.filter(item=>(!project||item.row.dataset.project===project)&&item.text.includes(query));const count=Number(size.value),pages=Math.max(1,Math.ceil(filtered.length/count));page=Math.min(page,pages);
      const first=(page-1)*count;const visibleRows=filtered.slice(first,first+count).map(item=>item.row);
      rows.forEach(row=>{row.hidden=true});visibleRows.forEach((row,index)=>{row.hidden=false;const serial=row.querySelector('.afms-list-serial');if(serial)serial.textContent=String(first+index+1)});
      if(id==='afms-report-list'||id==='afms-missing-list'){
        let group=null,groupHasVisible=false;
        rows.forEach(row=>{if(row.classList.contains('afms-report-group')){if(group)group.hidden=!groupHasVisible;group=row;groupHasVisible=false}else if(!row.hidden){groupHasVisible=true}});
        if(group)group.hidden=!groupHasVisible;
      }
      empty.hidden=filtered.length!==0||(items.length===0&&id!=='afms-missing-list');empty.textContent=items.length?'No matching records.':'No missing task details.';
      summary.textContent=filtered.length?`${first+1}–${Math.min(first+count,filtered.length)} of ${filtered.length}`:'0 records';buttons.replaceChildren(sizeLabel);
      function button(label,target,disabled,current){const b=document.createElement('button');b.type='button';b.textContent=label;b.disabled=disabled;if(current)b.setAttribute('aria-current','page');b.addEventListener('click',()=>{page=target;render()});buttons.appendChild(b)}
      button('Previous',page-1,page<=1,false);
      for(let n=1;n<=pages;n++){if(pages>7&&n!==1&&n!==pages&&Math.abs(n-page)>2)continue;button(String(n),n,false,n===page)}
      button('Next',page+1,page>=pages,false);
    }
    search.addEventListener('input',()=>{page=1;render()});size.addEventListener('change',()=>{page=1;render()});if(projectFilter)projectFilter.addEventListener('change',()=>{page=1;render()});table.addEventListener('afms:refresh',refresh);refresh();
  }
  function init(){setup('afms-flow-list','Search project flows');setup('afms-report-list','Search project, milestone or task');setup('afms-missing-list','Search missing tasks')}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
