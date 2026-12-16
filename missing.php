<?php if(!defined('ABSPATH'))exit;
$missingRows=[];$uid=(int)banka_tms_app_current_user_id();
foreach($flows as $flow){if($flow->closed)continue;foreach(afms_read($flow) as $mi=>$milestone)foreach(($milestone['steps']??[]) as $si=>$task){
 if(($task['status']??'')!=='Pending')continue;
 if(!$admin&&(int)($task['assignee']??0)!==$uid)continue;
 $fields=afms_missing_fields($task,$users);
 if($fields)$missingRows[]=['flow'=>$flow,'milestone'=>$milestone['name'],'task'=>$task,'mi'=>$mi,'si'=>$si,'fields'=>$fields];
}}
usort($missingRows,function($a,$b)use($label){return strnatcasecmp($label($a['flow']->project_id),$label($b['flow']->project_id));});
?><div class="afms-page-header"><?php afms_menu_toggle();?><h1>Missing</h1><span id="afms-missing-status" role="status" aria-live="polite" class="afms-missing-status"></span><button type="button" id="afms-missing-save" class="afms-missing-save" disabled>Save</button></div>
<div class="card scroll afms-report-table"><table id="afms-missing-list"><thead><tr><th class="afms-h-serial">SL</th><th>Project</th><th>Milestone</th><th>Task</th><th>Assignee</th><th>Due Date</th><th>Missing</th></tr></thead><tbody>
<?php foreach($missingRows as $i=>$entry):$flow=$entry['flow'];$task=$entry['task'];$form='afms-missing-form-'.$flow->id.'-'.$entry['mi'].'-'.$entry['si'];$missingAssignee=in_array('Assignee',$entry['fields'],true);$missingDue=in_array('Due Date',$entry['fields'],true);?><tr><td class="afms-list-serial"><?php echo $i+1;?></td><td><?php echo $e($label($flow->project_id));?></td><td><?php echo $e($entry['milestone']);?></td><td><?php echo $e($task['name']);?></td>
<td class="afms-missing-assignee"><?php if($missingAssignee&&$admin):?><select name="assignee" form="<?php echo esc_attr($form);?>" aria-label="<?php echo esc_attr('Assignee for '.$task['name']);?>"><option value="">Select Assignee</option><?php foreach($users as $id=>$employee):?><option value="<?php echo (int)$id;?>"><?php echo $e($employee);?></option><?php endforeach;?></select><?php else:echo $e($users[$task['assignee']]??'');endif;?></td>
<td class="afms-missing-due"><?php if($missingDue):?><input type="date" name="due" form="<?php echo esc_attr($form);?>" aria-label="<?php echo esc_attr('Due date for '.$task['name']);?>" title="Select missing due date"><?php else:echo $e(date('d/m/Y',strtotime($task['due'])));endif;?></td>
<td class="afms-missing-fields"><span><?php echo $e(implode(', ',$entry['fields']));?></span>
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
