'use strict';
(function(){
function parseCsv(source){
 const text=source.replace(/^\uFEFF/,'');const rows=[];let row=[],field='',quoted=false,afterQuote=false;
 for(let i=0;i<text.length;i++){
  const ch=text[i];
  if(quoted){if(ch==='"'){if(text[i+1]==='"'){field+='"';i++}else{quoted=false;afterQuote=true}}else field+=ch;continue}
  if(afterQuote&&ch!==','&&ch!=='\r'&&ch!=='\n')throw Error('Invalid characters after a quoted CSV field.');
  if(ch==='"'){if(field!=='')throw Error('Unexpected quote in CSV field.');quoted=true;continue}
  if(ch===','){row.push(field);field='';afterQuote=false;continue}
  if(ch==='\r'||ch==='\n'){if(ch==='\r'&&text[i+1]==='\n')i++;row.push(field);rows.push(row);row=[];field='';afterQuote=false;continue}
  field+=ch;
 }
 if(quoted)throw Error('Unclosed quoted CSV field.');
 if(field!==''||row.length||afterQuote){row.push(field);rows.push(row)}
 return rows.filter(r=>r.some(v=>v.trim()!==''));
}
function dateValue(v){v=v.trim();if(!v)return '';let m=v.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);if(m)v=m[3]+'-'+m[2]+'-'+m[1];m=v.match(/^(\d{4})-(\d{2})-(\d{2})$/);if(!m)throw Error('Due Date must be dd/mm/yyyy or yyyy-mm-dd.');const y=Number(m[1]),mo=Number(m[2]),d=Number(m[3]);const leap=y%4===0&&(y%100!==0||y%400===0);const days=[31,leap?29:28,31,30,31,30,31,31,30,31,30,31];if(!y||mo<1||mo>12||d<1||d>days[mo-1])throw Error('Invalid Due Date.');return v}
function encodeField(v){let s=String(v??'');if(/^[\t\r\n ]*[=+\-@]/.test(s)||/^[\t\r\n]/.test(s))s="'"+s;return '"'+s.replace(/"/g,'""')+'"'}
function decodeField(v){return /^'[\t\r\n ]*[=+\-@]|^'[\t\r\n]/.test(v)?v.slice(1):v}
function nameKey(value){return String(value??'').normalize('NFKD').replace(/\p{M}/gu,'').toLowerCase().replace(/[^\p{L}\p{N}]+/gu,'')}
function editDistance(a,b){const x=Array.from(a),y=Array.from(b);let prev=Array.from({length:y.length+1},(_,i)=>i),before=null;for(let i=1;i<=x.length;i++){const next=[i];for(let j=1;j<=y.length;j++){let v=Math.min(prev[j]+1,next[j-1]+1,prev[j-1]+(x[i-1]===y[j-1]?0:1));if(i>1&&j>1&&x[i-1]===y[j-2]&&x[i-2]===y[j-1])v=Math.min(v,before[j-2]+1);next[j]=v}before=prev;prev=next}return prev[y.length]}
function resolveAssignee(value,users){
 const v=String(value??'').trim();if(!v||v==='0')return {id:0,kind:'blank'};
 if(/^\d+$/.test(v))return Object.prototype.hasOwnProperty.call(users,v)?{id:Number(v),kind:'exact'}:{id:0,kind:'unmatched'};
 const entries=Object.entries(users);const exact=entries.filter(([,n])=>String(n).trim().toLowerCase()===v.toLowerCase());if(exact.length===1)return {id:Number(exact[0][0]),kind:'exact'};if(exact.length>1)return {id:0,kind:'unmatched'};
 const key=nameKey(v);if(!key)return {id:0,kind:'unmatched'};
 const normalized=entries.map(([id,n])=>({id:Number(id),key:nameKey(n)})).filter(e=>e.key);
 const same=normalized.filter(e=>e.key===key);if(same.length===1)return {id:same[0].id,kind:'fuzzy'};if(same.length>1||key.length<5||key.length>150)return {id:0,kind:'unmatched'};
 const ranked=normalized.filter(e=>e.key.length<=150).map(e=>{const distance=editDistance(key,e.key),length=Math.max(key.length,e.key.length);return {id:e.id,distance,score:1-distance/length,length}}).sort((a,b)=>b.score-a.score||a.distance-b.distance);
 const best=ranked[0],second=ranked[1];if(best&&best.distance<=(best.length>=10?2:1)&&best.score>=0.83&&(!second||best.score-second.score>=0.12))return {id:best.id,kind:'fuzzy'};
 return {id:0,kind:'unmatched'};
}
function importCsv(source,users,existing,editing){
 const rows=parseCsv(source);if(rows.length<2)throw Error('CSV has no task rows.');
 const normalize=s=>s.trim().toLowerCase().replace(/[_-]+/g,' ').replace(/\s+/g,' ');
 const aliases={'milestone name':'milestone','task name':'task','target date':'due date','assignee id':'assignee','task ref':'task reference'};
 const columns=rows.shift().map(s=>{const key=normalize(s);return aliases[key]||key});
 if(new Set(columns).size!==columns.length)throw Error('Duplicate CSV column names.');
 if(!columns.includes('milestone')||!columns.includes('task'))throw Error('CSV needs Milestone and Task columns.');
 const allowed=['milestone','task','assignee','due date','task reference'];for(const c of columns)if(!allowed.includes(c))throw Error('Unknown CSV column: '+c);
 if(rows.length>10000)throw Error('CSV exceeds 10,000 tasks.');
 const data=editing?JSON.parse(JSON.stringify(existing)):[];
 const seenRefs=new Set(),names=new Map();
 for(const m of data){if(!names.has(m.name))names.set(m.name,[]);names.get(m.name).push(m)}
 const refs=new Map();for(const m of data)for(const t of m.steps)if(t.origin)refs.set(t.origin,{m,t});
 let fuzzy=0,unmatched=0;const assigneeCache=new Map();
 function assignee(v){const key=String(v??'').trim();if(!assigneeCache.has(key))assigneeCache.set(key,resolveAssignee(key,users));const result=assigneeCache.get(key);if(result.kind==='fuzzy')fuzzy++;if(result.kind==='unmatched')unmatched++;return result.id}
 let added=0,updated=0;
 for(let i=0;i<rows.length;i++){try{
  const row=rows[i];if(row.length!==columns.length)throw Error('Wrong number of columns.');
  const obj=Object.fromEntries(columns.map((key,index)=>[key,decodeField(row[index]).trim()]));
  if(!obj.milestone||!obj.task)throw Error('Milestone and Task are required.');
  const ref=obj['task reference']||'';
  if(editing&&ref){
   if(seenRefs.has(ref)||!refs.has(ref))throw Error('Duplicate or unknown Task Reference: '+ref);seenRefs.add(ref);
   const {m,t}=refs.get(ref);if(m.name!==obj.milestone)throw Error('Existing task cannot be moved to another milestone by CSV.');
   const due=columns.includes('due date')?dateValue(obj['due date']):t.due||'';
   if(t.status&&t.status!=='Pending'){if(t.name!==obj.task||(t.due||'')!==due)throw Error('Completed tasks cannot be changed.');continue}
   const a=columns.includes('assignee')?assignee(obj.assignee):Number(t.assignee||0);
   if(t.name!==obj.task||Number(t.assignee||0)!==a||(t.due||'')!==due){t.name=obj.task;t.assignee=a;t.due=due;updated++}continue;
  }
  if(ref)throw Error('Task Reference is only valid for the original existing workflow. Clear it to import into a new workflow.');
  const a=assignee(obj.assignee||''),due=dateValue(obj['due date']||'');
  let candidates=names.get(obj.milestone)||[];if(candidates.length>1)throw Error('Milestone name is ambiguous.');
  let m=candidates[0];if(!m){m={name:obj.milestone,steps:[]};data.push(m);names.set(obj.milestone,[m])}
  if(editing&&m.steps.some(t=>t.name===obj.task))throw Error('Task already exists; use its downloaded Task Reference to update it.');
  m.steps.push({name:obj.task,assignee:a,due,days:0,status:'Pending',remarks:'',completed:''});added++;
 }catch(e){throw Error('CSV data row '+(i+2)+': '+e.message)}}
 if(data.length>100||data.some(m=>m.steps.length>100))throw Error('Maximum 100 milestones and 100 tasks per milestone.');
 return {data,added,updated,fuzzy,unmatched};
}
function exportCsv(data,users,editing){
 const header=['Milestone','Task','Assignee','Due Date','Task Reference'];const rows=[header];
 for(const m of data)for(const t of m.steps){const id=String(t.assignee||0),name=users[id]||'',unique=name&&Object.values(users).filter(x=>String(x).trim().toLowerCase()===String(name).trim().toLowerCase()).length===1;
 const date=t.due||'',formatted=/^\d{4}-\d{2}-\d{2}$/.test(date)?date.split('-').reverse().join('/'):date;
 rows.push([m.name,t.name,id==='0'?'':unique?name:id,formatted,editing?t.origin||'':'']);}
 return '\uFEFF'+rows.map(row=>row.map(encodeField).join(',')).join('\r\n')+'\r\n';
}
function initialize(opts){
 const {input,users,getData,setData,editing}=opts;const status=document.getElementById('afms-csv-status');
 const show=(msg,error=false)=>{status.hidden=false;status.textContent=msg;status.classList.toggle('is-error',error)};
 document.querySelectorAll('[data-afms-csv]').forEach(btn=>btn.addEventListener('click',()=>{
  if(btn.dataset.afmsCsv==='upload'){input.click();return}
  const blob=new Blob([exportCsv(getData(),users,editing)],{type:'text/csv;charset=utf-8;'});const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download='archtms-milestones.csv';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
 }));
 input.addEventListener('change',async()=>{const file=input.files[0];if(!file)return;input.value='';try{
  if(!/\.csv$/i.test(file.name)||file.size>2*1024*1024)throw Error('Choose a CSV file no larger than 2 MB.');
  const source=await file.text();const current=getData();const next=importCsv(source,users,current,editing);
  if(!editing&&current.length&&!confirm('Replace the current unsaved milestone structure with this CSV?'))return;
  setData(next.data);show(next.added+' task(s) imported, '+next.updated+' updated. '+(next.fuzzy?next.fuzzy+' assignee(s) matched approximately. ':'')+(next.unmatched?next.unmatched+' unmatched or ambiguous assignee(s) left blank. ':'')+'Review the form and click Save Project Workflow.');
 }catch(e){show(e.message,true)}});
}
window.afmsCsv=initialize;
})();
