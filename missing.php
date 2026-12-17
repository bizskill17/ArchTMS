<?php if(!defined('ABSPATH'))exit;
$missingRows=[];$uid=(int)banka_tms_app_current_user_id();$today=function_exists('banka_tms_ist_date')?banka_tms_ist_date('Y-m-d'):current_time('Y-m-d');
foreach($flows as $flow){if($flow->closed)continue;foreach(afms_read($flow) as $mi=>$milestone)foreach(($milestone['steps']??[]) as $si=>$task){
 if(($task['status']??'')!=='Pending')continue;
 // Match the Tasks > Pending view: future-dated tasks belong to Upcoming.
 $due=$task['due']??'';if(afms_valid_due($due)&&$due>$today)continue;
 if(!$admin&&(int)($task['assignee']??0)!==$uid)continue;
 $fields=afms_missing_fields($task,$users);
 if($fields)$missingRows[]=['flow'=>$flow,'milestone'=>$milestone['name'],'task'=>$task,'mi'=>$mi,'si'=>$si,'fields'=>$fields];
}}
usort($missingRows,function($a,$b)use($label){return strnatcasecmp($label($a['flow']->project_id),$label($b['flow']->project_id));});
$missingProjects=[];foreach($missingRows as $entry){$pid=(int)$entry['flow']->project_id;$missingProjects[$pid]=$label($pid);}natcasesort($missingProjects);
?><div class="afms-page-header afms-missing-header"><?php afms_menu_toggle();?><h1>Missing</h1><div class="afms-missing-toolbar"><input type="search" id="afms-missing-search" placeholder="Search missing tasks" aria-label="Search missing tasks" autocomplete="off"><div class="afms-missing-project-filter"><select id="afms-missing-project" aria-label="Filter by project"><option value="">All Projects</option><?php foreach($missingProjects as $pid=>$projectLabel):?><option value="<?php echo (int)$pid;?>"><?php echo $e($projectLabel);?></option><?php endforeach;?></select></div><button type="button" id="afms-missing-save" class="afms-missing-save" disabled>Save</button></div><span id="afms-missing-status" role="status" aria-live="polite" class="afms-missing-status"></span></div>
<div class="card scroll afms-report-table afms-missing-card"><table id="afms-missing-list"><thead><tr><th class="afms-h-serial">SL</th><th>Project</th><th>Milestone</th><th>Task</th><th>Assignee</th><th>Due Date</th><th>Missing</th></tr></thead><tbody>
<?php foreach($missingRows as $i=>$entry):$flow=$entry['flow'];$task=$entry['task'];$form='afms-missing-form-'.$flow->id.'-'.$entry['mi'].'-'.$entry['si'];$missingAssignee=in_array('Assignee',$entry['fields'],true);$missingDue=in_array('Due Date',$entry['fields'],true);?><tr data-project="<?php echo (int)$flow->project_id;?>"><td class="afms-list-serial"><?php echo $i+1;?></td><td><?php echo $e($label($flow->project_id));?></td><td><?php echo $e($entry['milestone']);?></td><td><?php echo $e($task['name']);?></td>
<td class="afms-missing-assignee"><?php if($missingAssignee&&$admin):?><select name="assignee" form="<?php echo esc_attr($form);?>" aria-label="<?php echo esc_attr('Assignee for '.$task['name']);?>"><option value="">Select Assignee</option><?php foreach($users as $id=>$employee):?><option value="<?php echo (int)$id;?>"><?php echo $e($employee);?></option><?php endforeach;?></select><?php else:echo $e($users[$task['assignee']]??'');endif;?></td>
<td class="afms-missing-due"><?php if($missingDue):?><input type="date" name="due" form="<?php echo esc_attr($form);?>" aria-label="<?php echo esc_attr('Due date for '.$task['name']);?>" title="Select missing due date"><?php else:echo $e(date('d/m/Y',strtotime($task['due'])));endif;?></td>
<td class="afms-missing-fields"><span class="afms-missing-tag"><?php echo $e(implode(', ',$entry['fields']));?></span>
<form id="<?php echo esc_attr($form);?>" method="post" action="<?php echo esc_url(afms_url('missing'));?>"><?php afms_field();?><input type="hidden" name="op" value="edit_missing"><input type="hidden" name="record" value="<?php echo (int)$flow->id;?>"><input type="hidden" name="revision" value="<?php echo (int)$flow->revision;?>"><input type="hidden" name="milestone" value="<?php echo (int)$entry['mi'];?>"><input type="hidden" name="step" value="<?php echo (int)$entry['si'];?>">
</form></td></tr><?php endforeach;?></tbody></table></div>
<style>
#afms-missing-list td,#afms-missing-list th{padding:6px 8px;vertical-align:middle}
#afms-missing-list .afms-missing-assignee{min-width:160px;width:190px}
#afms-missing-list .afms-missing-assignee select,#afms-missing-list .afms-missing-assignee .afms-searchable-select,#afms-missing-list .afms-missing-assignee .afms-select-button{width:100%;min-width:0}
#afms-missing-list .afms-missing-due{width:145px;min-width:135px}
#afms-missing-list .afms-missing-due input{display:block;width:100%;min-width:120px;padding:6px;font-size:13px}
#afms-missing-list .afms-missing-fields{white-space:normal;min-width:85px}
.afms-missing-status{font-size:12px;color:#17683a;margin-left:auto;white-space:normal}.afms-missing-status.is-error{color:#b42318}#afms-missing-list[aria-busy="true"]{opacity:.8}
#afms-missing-list form{margin:0}
.afms-missing-save{min-width:85px;font-weight:600;background:#3654ea;color:white;padding:8px 16px}
.afms-missing-save:disabled{opacity:.45;cursor:default}
#afms-missing-list tr.afms-unsaved td{background:#fffbeb}
#afms-missing-list tr.afms-save-error td{background:#fff0f0}
.afms-missing-header{gap:10px;flex-wrap:wrap;align-items:center}
.afms-missing-toolbar{display:flex;align-items:center;gap:10px;flex:1 1 420px;min-width:0}
#afms-missing-search{flex:1 1 180px;width:100%;min-width:80px;max-width:500px;height:36px;padding:7px 10px;background:linear-gradient(110deg,#fff,#faf9ff);border:1px solid #d6d8ed;border-radius:5px}
.afms-missing-project-filter{flex:1 1 230px;max-width:320px;min-width:100px}
.afms-missing-toolbar .afms-missing-save{flex:0 0 auto;margin-left:auto;height:36px}
.afms-missing-header .afms-missing-status{flex:1 0 100%;text-align:right;margin:0}
.afms-missing-header .afms-missing-status:empty{display:none}
.afms-missing-project-filter select,.afms-missing-project-filter .afms-searchable-select,.afms-missing-project-filter .afms-select-button{width:100%;min-width:0}
.afms-missing-project-filter .afms-select-button{background:linear-gradient(110deg,#fff,#f3efff);border-color:#c9c8f2;color:#273667}
.afms-missing-card{background:linear-gradient(125deg,#fff 55%,#f8f6ff);border-color:#dcdff1;box-shadow:0 3px 14px #384d9010}
#afms-missing-list thead tr{background:linear-gradient(105deg,#3269e6 0%,#5354d9 52%,#793bd5 100%)}
main #afms-missing-list thead th{background:transparent!important;color:#fff!important;border-color:#ffffff36!important;font-weight:600;padding:8px}
#afms-missing-list tbody tr:nth-child(even):not(.afms-unsaved):not(.afms-save-error) td{background:#f8f8fe}
#afms-missing-list tbody tr:not(.afms-unsaved):not(.afms-save-error):hover td{background:#eef0ff}
#afms-missing-list .afms-missing-tag{display:inline-block;background:linear-gradient(110deg,#fff4e5,#fdf0fa);color:#875329;border:1px solid #efd8d2;border-radius:5px;padding:4px 6px;font-size:12px;line-height:1.35}
.afms-missing-save{background:linear-gradient(105deg,#3269e6,#793bd5);box-shadow:0 2px 6px #6555d52b}
.afms-missing-card .afms-list-controls input{background:linear-gradient(110deg,#fff,#faf9ff);border-color:#d6d8ed}
@media(max-width:720px){.afms-missing-toolbar{flex-basis:100%;gap:6px}.afms-missing-toolbar .afms-missing-save{min-width:58px;padding:6px 10px}.afms-missing-project-filter{min-width:85px}#afms-missing-search{min-width:65px}}

</style>

<script>
(function(){
 const table=document.getElementById('afms-missing-list'),status=document.getElementById('afms-missing-status'),save=document.getElementById('afms-missing-save');
 if(!table||!status||!save)return;
 let busy=false;
 const selector='select[name="assignee"],input[name="due"]';
 function message(text,error=false){status.textContent=text;status.classList.toggle('is-error',error)}
 function pending(){
  return Array.from(table.querySelectorAll('form')).filter(form=>Array.from(form.elements).some(field=>field.matches(selector)&&field.value));
 }
 function sync(showCount=true){
  const rows=pending(),set=new Set(rows);
  for(const form of table.querySelectorAll('form')){const row=form.closest('tr');row.classList.toggle('afms-unsaved',set.has(form));if(!set.has(form))row.classList.remove('afms-save-error')}
  save.disabled=busy||!rows.length;
  if(showCount)message(rows.length?rows.length+' unsaved task'+(rows.length===1?'':'s'):'');
 }
 table.addEventListener('change',event=>{if(event.target.matches(selector)&&!busy)sync()});
 table.addEventListener('submit',event=>{event.preventDefault();if(!busy&&!save.disabled)save.click()});
 window.addEventListener('beforeunload',event=>{if(busy||pending().length){event.preventDefault();event.returnValue=''}});
 save.addEventListener('click',async()=>{
  if(busy)return;
  const forms=pending();if(!forms.length)return;
  for(const form of forms)for(const field of form.elements)if(field.matches(selector)&&field.value&&!field.checkValidity()){message('Enter a valid value before saving.',true);return}
  busy=true;save.disabled=true;save.textContent='Saving…';table.setAttribute('aria-busy','true');table.inert=true;
  let saved=0,failed=0;const errors=[];
  try{
   for(const form of forms){
    const row=form.closest('tr'),payload=new FormData(form),flow=payload.get('record');
    const assignee=Array.from(form.elements).find(f=>f.name==='assignee');
    const due=Array.from(form.elements).find(f=>f.name==='due');
    const caption=assignee?.selectedOptions[0]?.textContent;
    payload.set('afms_autosave','1');
    message('Saving '+(saved+failed+1)+' of '+forms.length+' tasks…');
    try{
     const res=await fetch(form.action,{method:'POST',body:payload,credentials:'same-origin',headers:{'Accept':'application/json'}});
     let result;try{result=await res.json()}catch(e){throw new Error('Unable to confirm save. Refresh before retrying.')}
     if(!res.ok||!result.success)throw new Error(result.data?.message||'Unable to save. Please retry.');
     for(const other of table.querySelectorAll('form'))if(other.elements.record.value===flow)other.elements.revision.value=String(result.data.revision);
     const remaining=result.data.missing;
     if(!remaining.length)row.remove();
     else{
      if(assignee?.value&&!remaining.includes('Assignee'))row.querySelector('.afms-missing-assignee').textContent=caption;
      if(due?.value&&!remaining.includes('Due Date')){const parts=due.value.split('-');row.querySelector('.afms-missing-due').textContent=parts[2]+'/'+parts[1]+'/'+parts[0]}
      row.querySelector('.afms-missing-fields span').textContent=remaining.join(', ');
      row.classList.remove('afms-save-error');
     }
     saved++;
    }catch(e){failed++;row.classList.add('afms-save-error');errors.push(e.message)}
   }
   table.dispatchEvent(new Event('afms:refresh'));
   message(failed?(saved+' saved, '+failed+' not saved. '+[...new Set(errors)].join(' ')):(saved+' task'+(saved===1?'':'s')+' saved successfully.'),failed>0);
  }finally{busy=false;table.inert=false;table.removeAttribute('aria-busy');save.textContent='Save';sync(false)}
 });
 sync();
})();
</script>
