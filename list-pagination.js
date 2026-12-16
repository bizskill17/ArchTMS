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
    const groupSelect=id==='afms-report-list'?document.getElementById('afms-task-group'):null;
    const groupStorage='archfms:tasks:group:v2';
    if(groupSelect){try{const saved=sessionStorage.getItem(groupStorage);if(saved!==null&&['','due','assignee','project','milestone'].includes(saved))groupSelect.value=saved}catch(e){}}
    function grouping(item,key){
      const row=item.row,cells=row.cells;
      if(key==='due'){const date=row.dataset.groupDue||'';const parts=date.split('-');return {key:date,label:date?parts.reverse().join('/'):'No due date',order:date||'9999-12-31'}}
      if(key==='assignee'){const name=cells[4].textContent.trim();return {key:row.dataset.groupAssignee||'0',label:name||'Unassigned',order:name||'\uffff'}}
      if(key==='project'){const name=cells[1].textContent.trim();return {key:row.dataset.groupProject||'',label:name||'No project',order:name||'\uffff'}}
      const name=row.dataset.groupMilestone||'';return {key:name,label:name||'No milestone',order:name||'\uffff'};
    }
    function searchable(row){return Array.from(row.cells).slice(0,id==='afms-flow-list'?8:id==='afms-missing-list'?7:9).map(cell=>{const clone=cell.cloneNode(true);clone.querySelectorAll('select').forEach(n=>{const original=cell.querySelector('select');n.replaceWith(document.createTextNode(original?.selectedOptions[0]?.textContent||''))});clone.querySelectorAll('dialog,form,button').forEach(n=>n.remove());return clone.textContent}).join(' ').toLocaleLowerCase()}
    let indexed=[];function refresh(){rows=Array.from(table.tBodies[0].rows);items=rows.filter(row=>!row.classList.contains('afms-report-group'));indexed=items.map(row=>({row,text:searchable(row)}));render()}
    function render(){
      const query=search.value.trim().toLocaleLowerCase();const project=projectFilter?.value||'';const filtered=indexed.filter(item=>(!project||item.row.dataset.project===project)&&item.text.includes(query));const groupKey=groupSelect?.value||'';
      const groups=new Map();
      if(groupKey){filtered.forEach(item=>{const g=grouping(item,groupKey);if(!groups.has(g.key))groups.set(g.key,{...g,count:0});groups.get(g.key).count++});filtered.sort((a,b)=>{const ga=grouping(a,groupKey),gb=grouping(b,groupKey);return ga.order.localeCompare(gb.order,undefined,{numeric:true,sensitivity:'base'})||ga.key.localeCompare(gb.key)||((a.row.dataset.groupDue||'9999-12-31').localeCompare(b.row.dataset.groupDue||'9999-12-31'))})}
      const count=Number(size.value),pages=Math.max(1,Math.ceil(filtered.length/count));page=Math.min(page,pages);
      const first=(page-1)*count;const visibleRows=filtered.slice(first,first+count).map(item=>item.row);
      rows.forEach(row=>{row.hidden=true});visibleRows.forEach((row,index)=>{row.hidden=false;const serial=row.querySelector('.afms-list-serial');if(serial)serial.textContent=String(first+index+1)});
      if(groupSelect){
        const tbody=table.tBodies[0];tbody.querySelectorAll('.afms-report-group').forEach(row=>row.remove());
        let last=null;
        for(const row of visibleRows){
          if(groupKey){const g=grouping({row},groupKey);if(last!==g.key){last=g.key;const heading=document.createElement('tr');heading.className='afms-report-group';const cell=document.createElement('td');cell.colSpan=table.tHead.rows[0].cells.length;cell.append(document.createTextNode(g.label));const countLabel=document.createElement('span');countLabel.textContent='('+groups.get(g.key).count+' tasks)';cell.append(countLabel);heading.append(cell);tbody.append(heading)}}
          tbody.append(row);
        }
      }
      if(!groupSelect&&(id==='afms-report-list'||id==='afms-missing-list')){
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
    search.addEventListener('input',()=>{page=1;render()});size.addEventListener('change',()=>{page=1;render()});if(projectFilter)projectFilter.addEventListener('change',()=>{page=1;render()});if(groupSelect)groupSelect.addEventListener('change',()=>{try{sessionStorage.setItem(groupStorage,groupSelect.value)}catch(e){}page=1;render()});table.addEventListener('afms:refresh',refresh);refresh();
  }
  function init(){setup('afms-flow-list','Search project flows');setup('afms-report-list','Search project, milestone or task');setup('afms-missing-list','Search missing tasks')}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
