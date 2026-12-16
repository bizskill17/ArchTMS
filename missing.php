<?php if(!defined('ABSPATH'))exit;
$missingRows=[];$uid=(int)banka_tms_app_current_user_id();
foreach($flows as $flow){if($flow->closed)continue;foreach(afms_read($flow) as $mi=>$milestone)foreach(($milestone['steps']??[]) as $si=>$task){
 if(($task['status']??'')!=='Pending')continue;
 if(!$admin&&(int)($task['assignee']??0)!==$uid)continue;
 $fields=afms_missing_fields($task,$users);
 if($fields)$missingRows[]=['flow'=>$flow,'milestone'=>$milestone['name'],'task'=>$task,'mi'=>$mi,'si'=>$si,'fields'=>$fields];
}}
usort($missingRows,function($a,$b)use($label){return strnatcasecmp($label($a['flow']->project_id),$label($b['flow']->project_id));});
?><div class="afms-page-header"><?php afms_menu_toggle();?><h1>Missing</h1><span id="afms-missing-status" role="status" aria-live="polite" class="afms-missing-status"></span></div>
<div class="card scroll afms-report-table"><table id="afms-missing-list"><thead><tr><th class="afms-h-serial">SL</th><th>Project</th><th>Milestone</th><th>Task</th><th>Assignee</th><th>Missing</th></tr></thead><tbody>
<?php foreach($missingRows as $i=>$entry):$flow=$entry['flow'];$task=$entry['task'];$form='afms-missing-form-'.$flow->id.'-'.$entry['mi'].'-'.$entry['si'];$missingAssignee=in_array('Assignee',$entry['fields'],true);$missingDue=in_array('Due Date',$entry['fields'],true);?><tr><td class="afms-list-serial"><?php echo $i+1;?></td><td><?php echo $e($label($flow->project_id));?></td><td><?php echo $e($entry['milestone']);?></td><td><?php echo $e($task['name']);?></td>
<td class="afms-missing-assignee"><?php if($missingAssignee&&$admin):?><select name="assignee" form="<?php echo esc_attr($form);?>" aria-label="<?php echo esc_attr('Assignee for '.$task['name']);?>"><option value="">Select Assignee</option><?php foreach($users as $id=>$employee):?><option value="<?php echo (int)$id;?>"><?php echo $e($employee);?></option><?php endforeach;?></select><?php else:echo $e($users[$task['assignee']]??'');endif;?></td>
<td class="afms-missing-fields"><span><?php echo $e(implode(', ',$entry['fields']));?></span><?php if($missingDue):?><input type="date" name="due" form="<?php echo esc_attr($form);?>" aria-label="<?php echo esc_attr('Due date for '.$task['name']);?>"><?php endif;?>
<form id="<?php echo esc_attr($form);?>" method="post" action="<?php echo esc_url(afms_url('missing'));?>"><?php afms_field();?><input type="hidden" name="op" value="edit_missing"><input type="hidden" name="record" value="<?php echo (int)$flow->id;?>"><input type="hidden" name="revision" value="<?php echo (int)$flow->revision;?>"><input type="hidden" name="milestone" value="<?php echo (int)$entry['mi'];?>"><input type="hidden" name="step" value="<?php echo (int)$entry['si'];?>">
</form></td></tr><?php endforeach;?></tbody></table></div>
<style>
#afms-missing-list td,#afms-missing-list th{padding:6px 8px;vertical-align:middle}
#afms-missing-list .afms-missing-assignee{min-width:160px;width:190px}
#afms-missing-list .afms-missing-assignee select,#afms-missing-list .afms-missing-assignee .afms-searchable-select,#afms-missing-list .afms-missing-assignee .afms-select-button{width:100%;min-width:0}
#afms-missing-list .afms-missing-fields input{display:block;width:140px;margin-top:4px;padding:4px}
.afms-missing-status{font-size:12px;color:#17683a;margin-left:auto;white-space:normal}.afms-missing-status.is-error{color:#b42318}#afms-missing-list[aria-busy="true"]{opacity:.8}
#afms-missing-list form{margin:0}
</style>

<script>
(function(){
 const table=document.getElementById('afms-missing-list'),status=document.getElementById('afms-missing-status');
 if(!table||!status)return;
 let busy=false;
 function message(text,error=false){status.textContent=text;status.classList.toggle('is-error',error)}
 table.addEventListener('change',async event=>{
  const field=event.target;
  if(!field.matches('select[name="assignee"],input[name="due"]')||!field.value||busy)return;
  const form=field.form,row=field.closest('tr');if(!form||!row)return;
  if(!field.checkValidity()){field.reportValidity();return}
  const payload=new FormData(form),name=field.name,value=field.value,caption=field.selectedOptions?field.selectedOptions[0].textContent:value;
  payload.delete(name==='assignee'?'due':'assignee');
  payload.set('afms_autosave','1');
  const flow=payload.get('record');
  busy=true;table.setAttribute('aria-busy','true');message('Saving…');
  // Let the searchable dropdown finish its own change handler before disabling interaction.
  await Promise.resolve();table.inert=true;
  try{
   const res=await fetch(form.action,{method:'POST',body:payload,credentials:'same-origin',headers:{'Accept':'application/json'}});
   let result;try{result=await res.json()}catch(e){throw new Error('Unable to confirm save. Refresh and retry.')}
   if(!res.ok||!result.success)throw new Error(result.data?.message||'Unable to save. Please retry.');
   for(const other of table.querySelectorAll('form')){if(other.elements.record.value===flow)other.elements.revision.value=String(result.data.revision)}
   const remaining=result.data.missing;
   if(!remaining.length){row.remove()}
   else{
    if(name==='assignee')row.querySelector('.afms-missing-assignee').textContent=caption;
    else field.remove();
    row.querySelector('.afms-missing-fields span').textContent=remaining.join(', ');
   }
   table.dispatchEvent(new Event('afms:refresh'));
   message('Saved successfully');
  }catch(e){
   field.value='';field.dispatchEvent(new Event('change',{bubbles:true}));message(e.message,true);
  }finally{busy=false;table.inert=false;table.removeAttribute('aria-busy')}
 });
})();
</script>
