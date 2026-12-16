<?php if(!defined('ABSPATH'))exit;
$missingRows=[];$uid=(int)banka_tms_app_current_user_id();
foreach($flows as $flow){if($flow->closed)continue;foreach(afms_read($flow) as $mi=>$milestone)foreach(($milestone['steps']??[]) as $si=>$task){
 if(($task['status']??'')!=='Pending')continue;
 if(!$admin&&(int)($task['assignee']??0)!==$uid)continue;
 $fields=afms_missing_fields($task,$users);
 if($fields)$missingRows[]=['flow'=>$flow,'milestone'=>$milestone['name'],'task'=>$task,'mi'=>$mi,'si'=>$si,'fields'=>$fields];
}}
usort($missingRows,function($a,$b)use($label){return strnatcasecmp($label($a['flow']->project_id),$label($b['flow']->project_id));});
?><div class="afms-page-header"><?php afms_menu_toggle();?><h1>Missing</h1></div>
<div class="card scroll afms-report-table"><table id="afms-missing-list"><thead><tr><th class="afms-h-serial">SL</th><th>Project</th><th>Milestone</th><th>Task</th><th>Assignee</th><th>Missing</th><th>Action</th></tr></thead><tbody>
<?php foreach($missingRows as $i=>$entry):$flow=$entry['flow'];$task=$entry['task'];$form='afms-missing-form-'.$flow->id.'-'.$entry['mi'].'-'.$entry['si'];$missingAssignee=in_array('Assignee',$entry['fields'],true);$missingDue=in_array('Due Date',$entry['fields'],true);?><tr><td class="afms-list-serial"><?php echo $i+1;?></td><td><?php echo $e($label($flow->project_id));?></td><td><?php echo $e($entry['milestone']);?></td><td><?php echo $e($task['name']);?></td>
<td class="afms-missing-assignee"><?php if($missingAssignee&&$admin):?><select name="assignee" form="<?php echo esc_attr($form);?>" aria-label="<?php echo esc_attr('Assignee for '.$task['name']);?>" required><option value="">Select Assignee</option><?php foreach($users as $id=>$employee):?><option value="<?php echo (int)$id;?>"><?php echo $e($employee);?></option><?php endforeach;?></select><?php else:echo $e($users[$task['assignee']]??'');endif;?></td>
<td class="afms-missing-fields"><span><?php echo $e(implode(', ',$entry['fields']));?></span><?php if($missingDue):?><input type="date" name="due" form="<?php echo esc_attr($form);?>" aria-label="<?php echo esc_attr('Due date for '.$task['name']);?>" required><?php endif;?></td>
<td><form id="<?php echo esc_attr($form);?>" method="post" action="<?php echo esc_url(afms_url('missing'));?>"><?php afms_field();?><input type="hidden" name="op" value="edit_missing"><input type="hidden" name="record" value="<?php echo (int)$flow->id;?>"><input type="hidden" name="revision" value="<?php echo (int)$flow->revision;?>"><input type="hidden" name="milestone" value="<?php echo (int)$entry['mi'];?>"><input type="hidden" name="step" value="<?php echo (int)$entry['si'];?>">
<button type="submit" class="afms-missing-save" title="Save missing details"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg> Save</button></form></td></tr><?php endforeach;?></tbody></table><?php if(!$missingRows):?><p>No missing task details.</p><?php endif;?></div>
<style>
#afms-missing-list td,#afms-missing-list th{padding:6px 8px;vertical-align:middle}
#afms-missing-list .afms-missing-assignee{min-width:160px;width:190px}
#afms-missing-list .afms-missing-assignee select,#afms-missing-list .afms-missing-assignee .afms-searchable-select,#afms-missing-list .afms-missing-assignee .afms-select-button{width:100%;min-width:0}
#afms-missing-list .afms-missing-fields input{display:block;width:140px;margin-top:4px;padding:4px}
#afms-missing-list .afms-missing-save{display:inline-flex;align-items:center;gap:4px;padding:6px 9px;white-space:nowrap;background:#e5f6ea;color:#17683a;border:1px solid #b8ddc4;border-radius:5px;font-size:12px}
#afms-missing-list form{margin:0}
</style>
