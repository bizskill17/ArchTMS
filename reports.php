<?php if(!defined('ABSPATH'))exit;
$uid=(int)banka_tms_app_current_user_id();
$today=function_exists('banka_tms_ist_date')?banka_tms_ist_date('Y-m-d'):current_time('Y-m-d');
$pending_label=$admin?'All Pending Steps':'My Pending Steps';
$tot=['Active Flows'=>0,'Closed Flows'=>0,$pending_label=>0,'Pending Approvals'=>0,'Overdue Steps'=>0];$rows=[];$progress=[];
foreach($flows as $r){
 $tot[$r->closed?'Closed Flows':'Active Flows']++;
 foreach(afms_read($r) as $m){$total=count($m['steps']);$done=0;foreach($m['steps'] as $x){
  if($x['status']==='Completed'){$done++;continue;}if($r->closed)continue;
  $mine=($admin||(int)$x['assignee']===$uid) && $x['status']==='Pending';
  $approval=$x['status']==='Approval Pending'&&($admin||(int)$x['approver']===$uid);
  $overdue=!empty($x['due'])&&$x['due']<$today&&($admin||(int)$x['assignee']===$uid||(int)$x['approver']===$uid);
  if($mine)$tot[$pending_label]++;if($approval)$tot['Pending Approvals']++;if($overdue)$tot['Overdue Steps']++;
  if(($view==='mine'&&$mine)||($view==='approvals'&&$approval)||($view==='overdue'&&$overdue))$rows[]=[$r,$m['name'],$x];
 }$progress[]=[$r,$m['name'],$total,$done];}
}
?><h1><?php echo $e(afms_menu()[$view][0]);?></h1>
<?php if($view==='dashboard'):?><div class="stats"><?php $links=['Active Flows'=>afms_url(),'Closed Flows'=>afms_url('flows',['closed'=>1]),$pending_label=>afms_url('mine'),'Pending Approvals'=>afms_url('approvals'),'Overdue Steps'=>afms_url('overdue')];foreach($tot as $k=>$v):?><a class="stat" style="text-decoration:none;color:inherit" href="<?php echo esc_url($links[$k]);?>"><?php echo $e($k);?><strong><?php echo (int)$v;?></strong></a><?php endforeach;?></div><div class="card"><a class="btn" href="<?php echo esc_url(afms_url('progress'));?>">View Project Progress</a></div>
<?php elseif($view==='progress'):?><div class="card scroll"><table><thead><tr><th>Project</th><th>Milestone</th><th>Total Steps</th><th>Completed</th><th>Pending</th><th>Progress</th><th>Action</th></tr></thead><tbody><?php foreach($progress as [$r,$m,$total,$done]):?><tr><td><?php echo $e($label($r->project_id));?></td><td><?php echo $e($m);?></td><td><?php echo (int)$total;?></td><td><?php echo (int)$done;?></td><td><?php echo (int)($total-$done);?></td><td><?php echo $total?round(100*$done/$total):0;?>%</td><td><a href="<?php echo esc_url(afms_url('flows',['record'=>$r->id]));?>">View</a></td></tr><?php endforeach;?></tbody></table><?php if(!$progress):?><p>No project flows yet.</p><?php endif;?></div>
<?php else:?><div class="card scroll"><table><thead><tr><th>Project</th><th>Milestone</th><th>Step</th><th>Assignee</th><th>Approver</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($rows as [$r,$m,$x]):?><tr><td><?php echo $e($label($r->project_id));?></td><td><?php echo $e($m);?></td><td><?php echo $e($x['name']);?></td><td><?php echo $e($name($x['assignee']));?></td><td><?php echo $x['approver']?$e($name($x['approver'])):'—';?></td><td><?php echo $x['due']?$e(date('d/m/Y',strtotime($x['due']))):'—';?></td><td><?php echo $e($x['status']);?></td><td><a href="<?php echo esc_url(afms_url('flows',['record'=>$r->id]));?>">Open Flow</a></td></tr><?php endforeach;?></tbody></table><?php if(!$rows):?><p>No matching steps.</p><?php endif;?></div><?php endif;?>
