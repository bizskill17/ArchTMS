<?php if(!defined('ABSPATH'))exit;
$missingRows=[];$uid=(int)banka_tms_app_current_user_id();
foreach($flows as $flow)foreach(afms_read($flow) as $milestone)foreach(($milestone['steps']??[]) as $task){
 if(($task['status']??'')==='Completed')continue;
 if(!$admin&&(int)($task['assignee']??0)!==$uid&&(int)($task['approver']??0)!==$uid)continue;
 $fields=[];if(empty($task['assignee']))$fields[]='Assignee';if(empty($task['due']))$fields[]='Due Date';if(empty($task['approver']))$fields[]='Approver';
 if($fields)$missingRows[]=['flow'=>$flow,'milestone'=>$milestone['name'],'task'=>$task['name'],'fields'=>$fields];
}
usort($missingRows,function($a,$b)use($label){return strnatcasecmp($label($a['flow']->project_id),$label($b['flow']->project_id));});
?><div class="afms-page-header"><?php afms_menu_toggle();?><h1>Missing</h1></div>
<div class="card scroll afms-report-table"><table id="afms-missing-list"><thead><tr><th class="afms-h-serial">SL</th><th>Project</th><th>Milestone</th><th>Task</th><th>Missing</th><th>Action</th></tr></thead><tbody>
<?php foreach($missingRows as $i=>$entry):?><tr><td class="afms-list-serial"><?php echo $i+1;?></td><td><?php echo $e($label($entry['flow']->project_id));?></td><td><?php echo $e($entry['milestone']);?></td><td><?php echo $e($entry['task']);?></td><td><?php echo $e(implode(', ',$entry['fields']));?></td><td><a href="<?php echo esc_url(afms_url('flows',['record'=>$entry['flow']->id]));?>">View Milestones</a></td></tr><?php endforeach;?></tbody></table><?php if(!$missingRows):?><p>No missing task details.</p><?php endif;?></div>
