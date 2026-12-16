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
<div class="card scroll afms-report-table"><table id="afms-missing-list"><thead><tr><th class="afms-h-serial">SL</th><th>Project</th><th>Milestone</th><th>Task</th><th>Missing</th><th>Action</th></tr></thead><tbody>
<?php foreach($missingRows as $i=>$entry):$flow=$entry['flow'];$task=$entry['task'];$dialog='afms-missing-'.$flow->id.'-'.$entry['mi'].'-'.$entry['si'];?><tr><td class="afms-list-serial"><?php echo $i+1;?></td><td><?php echo $e($label($flow->project_id));?></td><td><?php echo $e($entry['milestone']);?></td><td><?php echo $e($task['name']);?></td><td><?php echo $e(implode(', ',$entry['fields']));?></td><td>
<button type="button" class="afms-icon-action afms-icon-edit" title="Edit missing details" aria-label="Edit missing details" onclick="document.getElementById('<?php echo esc_attr($dialog);?>').showModal()"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 4 4 4M4 20l4-1 12-12a2.8 2.8 0 0 0-4-4L4 15z"/></svg></button>
<dialog class="afms-update-dialog" id="<?php echo esc_attr($dialog);?>"><div class="bar"><h2>Edit Missing Details</h2><button type="button" class="secondary" aria-label="Close" onclick="this.closest('dialog').close()">×</button></div><p><?php echo $e($label($flow->project_id).' / '.$entry['milestone'].' / '.$task['name']);?></p>
<form method="post" action="<?php echo esc_url(afms_url('missing'));?>"><?php afms_field();?><input type="hidden" name="op" value="edit_missing"><input type="hidden" name="record" value="<?php echo (int)$flow->id;?>"><input type="hidden" name="revision" value="<?php echo (int)$flow->revision;?>"><input type="hidden" name="milestone" value="<?php echo (int)$entry['mi'];?>"><input type="hidden" name="step" value="<?php echo (int)$entry['si'];?>">
<?php if(in_array('Assignee',$entry['fields'],true)):?><label>Assignee <select name="assignee" required><option value="">Select employee</option><?php foreach($users as $id=>$employee):?><option value="<?php echo (int)$id;?>"><?php echo $e($employee);?></option><?php endforeach;?></select></label><?php endif;?>
<?php if(in_array('Due Date',$entry['fields'],true)):?><label>Due Date <input type="date" name="due" required></label><?php endif;?>
<div class="bar" style="justify-content:flex-end"><button type="button" class="secondary" onclick="this.closest('dialog').close()">Cancel</button><button type="submit">Save</button></div></form></dialog></td></tr><?php endforeach;?></tbody></table><?php if(!$missingRows):?><p>No missing task details.</p><?php endif;?></div>
