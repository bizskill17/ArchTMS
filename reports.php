<?php if(!defined('ABSPATH'))exit;
$uid=(int)banka_tms_app_current_user_id();
$today=function_exists('banka_tms_ist_date')?banka_tms_ist_date('Y-m-d'):current_time('Y-m-d');
$mode=$view==='tasks'?sanitize_key($_GET['mode']??'pending'):'pending';if(!in_array($mode,['all','pending','upcoming'],true))$mode='pending';
$tot=['Active Flows'=>0,'Closed Flows'=>0,'Pending'=>0,'Upcoming'=>0];$rows=[];$allRows=[];
foreach($flows as $r){
 $tot[$r->closed?'Closed Flows':'Active Flows']++;
 foreach(afms_read($r) as $mi=>$m)foreach($m['steps'] as $si=>$x){
  $visible=$admin||(int)($x['assignee']??0)===$uid;
  if(!$visible)continue;
  $completed=($x['status']??'')==='Completed';$due=$x['due']??'';
  $bucket=$due!==''&&$due>$today?'Upcoming':'Pending';
  if(!$completed)$tot[$bucket]++;
  $allRows[]=[$r,$m['name'],$x,$mi,$si];
  if($view!=='tasks')continue;
  if($mode==='all'||(!$completed&&$mode===strtolower($bucket)))$rows[]=[$r,$m['name'],$x,$mi,$si];
 }
}
usort($rows,function($a,$b){return strcmp($a[2]['due']?:'9999-12-31',$b[2]['due']?:'9999-12-31');});
$filters=afms_report_filters();
$choices=['project'=>[],'milestone'=>[],'assignee'=>[],'status'=>[]];
$values=function($row){[$r,$m,$x]=$row;return ['project'=>(string)$r->project_id,'milestone'=>$m,'assignee'=>(string)($x['assignee']??0),'status'=>$x['status']];};
foreach($allRows as $row){$v=$values($row);foreach($v as $k=>$key){$choices[$k][$key]=$k==='project'?$label((int)$key):($k==='assignee'?((int)$key?$name((int)$key):'Unassigned'):$key);}}
foreach($choices as &$opts)natcasesort($opts);unset($opts);
$rows=array_values(array_filter($rows,function($row)use($filters,$values){foreach($values($row) as $k=>$v)if(isset($filters[$k])&&(string)$filters[$k]!== (string)$v)return false;$due=$row[2]['due'];return (!isset($filters['from'])||$due>=$filters['from'])&&(!isset($filters['to'])||$due<=$filters['to']);}));
$group=$filters['group']??($view==='tasks'?'project':'');$ordinaryFilters=array_diff_key($filters,['group'=>true]);$group_key=function($row)use($group,$values){return $group==='due'?$row[2]['due']:($values($row)[$group]??'');};
$group_label=function($key)use($group,$choices){return $group==='due'?($key?date('d/m/Y',strtotime($key)):'No due date'):($choices[$group][$key]??$key);};
$counts=[];if($group){foreach($rows as $row){$key=$group_key($row);$counts[$key]=($counts[$key]??0)+1;}usort($rows,function($a,$b)use($group_key,$group_label,$group){$ka=$group_key($a);$kb=$group_key($b);$cmp=$group==='due'?strcmp($ka,$kb):strnatcasecmp($group_label($ka),$group_label($kb));return $cmp?: (strcmp($ka,$kb)?:strcmp($a[2]['due'],$b[2]['due']));});}
if($view==='dashboard'){$dashboardProjects=[];foreach($flows as $f)$dashboardProjects[(int)$f->project_id]=$label($f->project_id);natcasesort($dashboardProjects);
$selectedProject=isset($_GET['project'])&&is_string($_GET['project'])?absint($_GET['project']):0;if(!isset($dashboardProjects[$selectedProject]))$selectedProject=0;
}
?><div class="afms-report-heading afms-page-header<?php if($view==='dashboard')echo ' afms-analytics-heading';?>"><?php afms_menu_toggle();?><h1><?php echo $e(afms_menu()[$view][0]);?></h1>
<?php if($view==='dashboard'):?>
 <div class="afms-trend-filter" aria-label="Progress trend date range">
  <span>Trend dates</span>
  <label><span class="afms-analytics-sr">From date</span><input id="afms-trend-from" type="date" value="<?php echo esc_attr(substr($today,0,7).'-01');?>" max="<?php echo esc_attr($today);?>"></label>
  <span aria-hidden="true">–</span>
  <label><span class="afms-analytics-sr">To date</span><input id="afms-trend-to" type="date" value="<?php echo esc_attr($today);?>" max="<?php echo esc_attr($today);?>"></label>
 </div>
<?php endif;?></div>
<?php if($view==='dashboard'):
$projectRows=[];
foreach($flows as $flow){
 if($selectedProject && (int)$flow->project_id!==$selectedProject)continue;
 $structure=afms_read($flow);$all=0;$completed=0;$completionDates=[];$active=[];$incomplete=[];$next=[];
 foreach($structure as $milestone){
  $steps=isset($milestone['steps'])&&is_array($milestone['steps'])?$milestone['steps']:[];
  $total=count($steps);$done=0;
  foreach($steps as $step){
   if(($step['status']??'')==='Completed'){
    $done++;
    // Use actual recorded completion dates only; do not infer them from due dates.
    $completionDate=substr((string)($step['completed']??''),0,10);
    if(!afms_valid_due($completionDate)){
     $history=is_array($step['history']??null)?$step['history']:[];
     foreach(array_reverse($history) as $entry){
      if(!is_array($entry)||($entry['to']??'')!=='Completed')continue;
      $candidate=substr((string)($entry['at']??''),0,10);
      if(afms_valid_due($candidate)){$completionDate=$candidate;break;}
     }
    }
    if(afms_valid_due($completionDate)&&$completionDate<=$today)$completionDates[]=$completionDate;
    continue;
   }
   $next[]=$step;
  }
  $all+=$total;$completed+=$done;
  if($total && $done<$total){
   $entry=['name'=>(string)($milestone['name']??'Milestone'),'done'=>$done,'total'=>$total];
   $incomplete[]=$entry;
   if($done>0)$active[]=$entry;
  }
 }
 // Show every milestone already underway, or the first incomplete milestone when none has begun.
 if(!$active && $incomplete)$active=[$incomplete[0]];
 usort($next,function($a,$b){$da=$a['due']??'';$db=$b['due']??'';return strcmp($da?:'9999-12-31',$db?:'9999-12-31');});
 $projectRows[]=['flow'=>$flow,'name'=>$label($flow->project_id),'done'=>$completed,'total'=>$all,'completion_dates'=>$completionDates,'milestones'=>$active,'next'=>$next[0]['name']??'Completed'];
}
usort($projectRows,function($a,$b){return strnatcasecmp($a['name'],$b['name']);});
?>
<section id="afms-analytics" class="afms-analytics" data-today="<?php echo esc_attr($today);?>" aria-label="Project analytics">
 <div class="afms-analytics-kpis">
  <?php foreach([
   'total'=>['Total Projects','<path d="M3 7h7l2 2h9v11H3z"/><path d="M3 7V5h7l2 2h7v2"/>'],
   'progress'=>['In Progress','<path d="m9 5 11 7-11 7z" fill="currentColor"/>'],
   'completed'=>['Completed','<path d="m5 12 4 4L19 6"/>'],
   'not-started'=>['Not Started','<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>']
  ] as $key=>$stat):?>
   <div class="afms-analytics-kpi afms-kpi-<?php echo esc_attr($key);?>">
    <span class="afms-analytics-symbol" aria-hidden="true"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo $stat[1];?></svg></span>
    <div><strong data-kpi="<?php echo esc_attr($key);?>">–</strong><span><?php echo $e($stat[0]);?></span></div>
   </div>
  <?php endforeach;?>
 </div>
 <div class="afms-analytics-charts">
  <section class="afms-analytics-card" aria-labelledby="afms-overall-title">
   <h2 id="afms-overall-title">Overall Project Progress</h2>
   <div class="afms-analytics-pie-layout">
    <div class="afms-analytics-donut" id="afms-overall-donut" role="img" aria-label="Overall task completion">
     <div><strong id="afms-overall-percent">–</strong><span>Overall Progress</span></div>
    </div>
    <div class="afms-analytics-legend" id="afms-overall-legend"></div>
   </div>
  </section>
  <section class="afms-analytics-card" aria-labelledby="afms-trend-title">
   <h2 id="afms-trend-title">Project Progress Trend</h2>
   <div id="afms-trend-graph" class="afms-trend-graph"></div>
   <p id="afms-trend-note" class="afms-analytics-note" aria-live="polite"></p>
  </section>
  <section class="afms-analytics-card" aria-labelledby="afms-status-title">
   <h2 id="afms-status-title">Project Status</h2>
   <div class="afms-analytics-pie-layout">
    <div class="afms-analytics-pie" id="afms-status-pie" role="img" aria-label="Project status breakdown"></div>
    <div class="afms-analytics-legend" id="afms-status-legend"></div>
   </div>
   <p class="afms-analytics-note">Status based on completed tasks.</p>
  </section>
 </div>
 <noscript><p>Enable JavaScript to view project analytics.</p></noscript>
</section>
<link rel="stylesheet" href="<?php echo esc_url(plugins_url('dashboard-analytics.css',__FILE__));?>?ver=1.0.91">
<section class="card afms-project-progress-panel">
 <h2>Project Progress</h2>
 <div class="afms-progress-controls"><label for="afms-progress-search">Search projects <input id="afms-progress-search" type="search" placeholder="Search project or milestone"></label></div>
 <div class="scroll"><table id="afms-project-progress-table" class="afms-project-progress-table"><thead><tr><th scope="col">S. No.</th><th scope="col"><button type="button" data-sort="name">Project <span aria-hidden="true">↕</span></button></th><th scope="col"><button type="button" data-sort="overall">Overall Progress <span aria-hidden="true">↕</span></button></th><th scope="col"><button type="button" data-sort="milestone">Active Milestones <span aria-hidden="true">↕</span></button></th><th scope="col"><button type="button" data-sort="next">Next Action <span aria-hidden="true">↕</span></button></th></tr></thead><tbody>
 <?php foreach($projectRows as $project): $overall=$project['total']?round(100*$project['done']/$project['total']):0; ?>
 <tr class="afms-progress-row" tabindex="0" data-href="<?php echo esc_url(afms_url('flows',['record'=>$project['flow']->id]));?>" data-name="<?php echo esc_attr($project['name']);?>" data-overall="<?php echo (int)$overall;?>" data-task-total="<?php echo (int)$project['total'];?>" data-task-completed="<?php echo (int)$project['done'];?>" data-completion-dates="<?php echo esc_attr(implode(',',$project['completion_dates']));?>" data-milestone="<?php echo esc_attr(implode(' ',array_column($project['milestones'],'name')));?>" data-next="<?php echo esc_attr($project['next']);?>" aria-label="Open <?php echo esc_attr($project['name']);?> workflow">
  <td class="afms-progress-serial"></td>
  <td><a href="<?php echo esc_url(afms_url('flows',['record'=>$project['flow']->id]));?>"><?php echo $e($project['name']);?></a></td>
  <td><div class="afms-project-progress-value"><div class="afms-project-progress-track" role="progressbar" aria-label="<?php echo esc_attr($project['name'].' overall progress');?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int)$overall;?>"><span style="width:<?php echo (int)$overall;?>%"></span></div><strong><?php echo (int)$overall;?>%</strong></div></td>
  <td><?php if($project['milestones']):foreach($project['milestones'] as $milestone):$percent=round(100*$milestone['done']/$milestone['total']);?><div class="afms-project-milestone"><span><?php echo $e($milestone['name']);?></span><div class="afms-project-progress-track" role="progressbar" aria-label="<?php echo esc_attr($milestone['name'].' progress');?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int)$percent;?>"><span style="width:<?php echo (int)$percent;?>%"></span></div><strong><?php echo (int)$percent;?>%</strong></div><?php endforeach;else:?>Completed<?php endif;?></td>
  <td><a href="<?php echo esc_url(afms_url('flows',['record'=>$project['flow']->id]));?>"><?php echo $e($project['next']);?></a></td>
 </tr><?php endforeach;?>
 </tbody></table></div>
 <div id="afms-progress-empty" class="afms-progress-empty" hidden>No matching projects.</div>
 <div id="afms-progress-pagination" class="afms-progress-pagination" aria-label="Project progress pages"><span id="afms-progress-range"></span><div><label for="afms-progress-page-size">Rows per page <select id="afms-progress-page-size"><option value="10">10</option><option value="25">25</option><option value="50">50</option></select></label><button type="button" id="afms-progress-prev">Previous</button><span id="afms-progress-pages"></span><button type="button" id="afms-progress-next">Next</button></div></div>
 <?php if(!$projectRows):?><p>No project flows yet.</p><?php endif;?>
</section>
<style>
.afms-project-progress-panel{padding:20px 22px;margin-top:18px}.afms-project-progress-panel h2{margin:0;color:#17253e;font-size:24px}.afms-project-progress-subtitle{margin:6px 0 18px;color:#526178}.afms-project-progress-table{width:100%;border-collapse:collapse}.afms-project-progress-table th{text-align:left;background:#eef1f8;color:#17253e;font-size:13px}.afms-project-progress-table th,.afms-project-progress-table td{padding:13px 12px;border-bottom:1px solid #e2e7f0;vertical-align:middle}.afms-project-progress-table th:nth-child(1){width:7%}.afms-project-progress-table th:nth-child(2){width:23%}.afms-project-progress-table th:nth-child(3){width:22%}.afms-project-progress-table th:nth-child(4){width:32%}.afms-project-progress-table th:nth-child(5){width:16%}.afms-project-progress-table td a{color:#17253e;font-weight:600;text-decoration:none}.afms-project-progress-table td a:hover{text-decoration:underline}.afms-project-progress-value,.afms-project-milestone{display:flex;align-items:center;gap:12px}.afms-project-milestone+.afms-project-milestone{margin-top:8px}.afms-project-milestone>span{min-width:130px;max-width:190px;flex:1}.afms-project-progress-value strong,.afms-project-milestone strong{min-width:36px;text-align:right;font-size:13px}.afms-project-progress-track{height:11px;border-radius:9px;background:#e3e7ee;overflow:hidden;flex:1;min-width:65px}.afms-project-progress-track>span{display:block;height:100%;background:#10a99b;border-radius:9px}.afms-project-progress-note{font-size:12px;color:#65728a;margin:15px 0 0}@media(max-width:900px){.afms-project-progress-table{min-width:760px}.afms-project-progress-panel{padding:16px}}
.afms-progress-controls{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 12px}.afms-progress-controls label{font-size:12px;color:#526178}.afms-progress-controls input,.afms-progress-controls select{display:block;margin-top:4px;padding:7px 9px;border:1px solid #cbd5e1;border-radius:5px;background:white;min-width:100px}.afms-progress-controls input{width:min(500px,65vw);min-width:300px;max-width:100%}.afms-progress-pagination select{padding:6px;border:1px solid #ccd5e5;border-radius:5px;background:#fff}.afms-progress-pagination label{white-space:nowrap}.afms-project-progress-table th button{border:0;background:none;color:inherit;font:inherit;font-weight:700;cursor:pointer;padding:0;text-align:left}.afms-project-progress-table th button:hover{text-decoration:underline}.afms-progress-row{cursor:pointer}.afms-progress-row[hidden]{display:none!important}.afms-progress-row:hover td{background:#f3f7ff}.afms-progress-row:focus-visible{outline:2px solid #345ef2;outline-offset:-2px}.afms-progress-serial{font-weight:600;color:#526178}.afms-progress-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 0 0;font-size:13px;color:#526178}.afms-progress-pagination>div{display:flex;align-items:center;gap:6px}.afms-progress-pagination button{padding:6px 9px;background:#fff;border:1px solid #ccd5e5;border-radius:5px;color:#263955;cursor:pointer}.afms-progress-pagination button[disabled]{opacity:.45;cursor:default}.afms-progress-pagination button[aria-current=page]{background:#345ef2;color:white}.afms-progress-empty{padding:16px;text-align:center;color:#526178}
</style>
<script>
(function(){
 const table=document.getElementById('afms-project-progress-table');if(!table)return;
 const body=table.tBodies[0],all=Array.from(body.rows),search=document.getElementById('afms-progress-search'),size=document.getElementById('afms-progress-page-size'),range=document.getElementById('afms-progress-range'),pages=document.getElementById('afms-progress-pages'),prev=document.getElementById('afms-progress-prev'),next=document.getElementById('afms-progress-next'),empty=document.getElementById('afms-progress-empty');
 let page=1,sort='name',direction=1;
 function render(){const q=search.value.trim().toLocaleLowerCase();const matched=all.filter(r=>(r.dataset.name+' '+r.dataset.milestone+' '+r.dataset.next).toLocaleLowerCase().includes(q));matched.sort((a,b)=>{let result=sort==='overall'?Number(a.dataset.overall)-Number(b.dataset.overall):(a.dataset[sort]||'').localeCompare(b.dataset[sort]||'',undefined,{numeric:true,sensitivity:'base'});return direction*result});const count=Number(size.value),totalPages=Math.max(1,Math.ceil(matched.length/count));page=Math.min(page,totalPages);const start=(page-1)*count,visible=matched.slice(start,start+count);all.forEach(r=>r.hidden=true);matched.forEach(r=>body.appendChild(r));visible.forEach((r,i)=>{r.hidden=false;r.querySelector('.afms-progress-serial').textContent=String(start+i+1)});empty.hidden=matched.length!==0;range.textContent=matched.length?`${start+1}–${Math.min(start+count,matched.length)} of ${matched.length} projects`:'0 projects';prev.disabled=page<=1;next.disabled=page>=totalPages;pages.replaceChildren();for(let n=1;n<=totalPages;n++){if(totalPages>7&&Math.abs(n-page)>2&&n!==1&&n!==totalPages)continue;const button=document.createElement('button');button.type='button';button.textContent=String(n);button.setAttribute('aria-label','Page '+n);if(n===page)button.setAttribute('aria-current','page');button.addEventListener('click',()=>{page=n;render()});pages.appendChild(button)}}
 search.addEventListener('input',()=>{page=1;render()});size.addEventListener('change',()=>{page=1;render()});prev.addEventListener('click',()=>{if(page>1){page--;render()}});next.addEventListener('click',()=>{page++;render()});table.querySelectorAll('th button[data-sort]').forEach(button=>button.addEventListener('click',()=>{const key=button.dataset.sort;direction=sort===key?-direction:1;sort=key;table.querySelectorAll('th').forEach(th=>th.removeAttribute('aria-sort'));button.closest('th').setAttribute('aria-sort',direction===1?'ascending':'descending');page=1;render()}));body.addEventListener('click',event=>{const row=event.target.closest('.afms-progress-row');if(row&&!event.target.closest('a,button'))window.location.assign(row.dataset.href)});body.addEventListener('keydown',event=>{if((event.key==='Enter'||event.key===' ')&&event.target.classList.contains('afms-progress-row')){event.preventDefault();window.location.assign(event.target.dataset.href)}});render();
})();
</script>
<script src="<?php echo esc_url(plugins_url('dashboard-analytics.js',__FILE__));?>?ver=1.0.91"></script>
<?php else:?><dialog id="afms-filter-drawer" class="afms-filter-drawer" aria-labelledby="afms-filter-title"><div class="afms-filter-header"><h2 id="afms-filter-title">Filters</h2><button type="button" class="secondary" aria-label="Close filters" onclick="document.getElementById('afms-filter-drawer').close()">×</button></div><form method="get" action="<?php echo esc_url(home_url('/tms-dashboard/'));?>" class="card afms-report-filters" onchange="if(event.target.matches('select,input[type=date]')){this.elements.drawer.value='1';this.requestSubmit()}"><input type="hidden" name="archfms" value="<?php echo esc_attr($view);?>"><input type="hidden" name="mode" value="<?php echo esc_attr($mode);?>"><input type="hidden" name="drawer" value="1"><?php foreach(['project'=>'Project','milestone'=>'Milestone','assignee'=>'Assignee','status'=>'Status'] as $k=>$caption):?><label><?php echo $e($caption);?><select name="<?php echo esc_attr($k);?>"><option value="">All</option><?php foreach($choices[$k] as $key=>$caption2):?><option value="<?php echo esc_attr($key);?>" <?php selected((string)($filters[$k]??''),(string)$key);?>><?php echo $e($caption2);?></option><?php endforeach;?></select></label><?php endforeach;foreach(['from'=>'Due Date From','to'=>'Due Date To'] as $k=>$caption):?><label><?php echo $e($caption);?><input type="date" name="<?php echo esc_attr($k);?>" value="<?php echo esc_attr($filters[$k]??'');?>"></label><?php endforeach;?><input type="hidden" name="group" value="<?php echo esc_attr($group);?>"><div class="afms-filter-actions"><a class="btn secondary" href="<?php echo esc_url(afms_url($view,array_merge(['mode'=>$mode,'drawer'=>1],$group?['group'=>$group]:[])));?>">Clear</a></div></form></dialog><script>function afmsOpenFilters(){const d=document.getElementById('afms-filter-drawer');if(!d.open)d.showModal();document.getElementById('afms-filter-toggle').setAttribute('aria-expanded','true')} (function(){const d=document.getElementById('afms-filter-drawer');d.addEventListener('close',function(){document.getElementById('afms-filter-toggle').setAttribute('aria-expanded','false');const url=new URL(window.location.href);url.searchParams.delete('drawer');history.replaceState(null,'',url.toString())});d.addEventListener('click',function(e){if(e.target===d){const r=d.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)d.close()}});<?php if(isset($_GET['drawer'])&&$_GET['drawer']==='1'):?>afmsOpenFilters();<?php endif;?>})();</script><div class="card scroll afms-report-table"><div class="afms-task-toolbar"><input type="search" id="afms-task-search" placeholder="Search project, milestone or task" aria-label="Search tasks" autocomplete="off"><div class="afms-task-mode-control"><label for="afms-task-view">Status</label><select id="afms-task-view" aria-label="Status" onchange="window.location.assign(this.value)"><?php foreach(['all'=>'All','pending'=>'Pending','upcoming'=>'Upcoming'] as $key=>$caption):?><option value="<?php echo esc_url(afms_url('tasks',array_merge($filters,['mode'=>$key])));?>" <?php selected($mode,$key);?>><?php echo $e($caption);?></option><?php endforeach;?></select></div><div class="afms-task-group-control"><label for="afms-task-group">Group By</label><select id="afms-task-group" aria-label="Group by"><option value="">None</option><?php foreach(['due'=>'Due Date','assignee'=>'Assignee','project'=>'Project','milestone'=>'Milestone'] as $key=>$caption):?><option value="<?php echo esc_attr($key);?>" <?php selected($group,$key);?>><?php echo $e($caption);?></option><?php endforeach;?></select></div><button type="button" class="afms-filter-toggle <?php echo $ordinaryFilters?'has-filters':'';?>" id="afms-filter-toggle" aria-label="Filters" title="Filters" aria-controls="afms-filter-drawer" aria-expanded="false" onclick="afmsOpenFilters()"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h18l-7 8v7l-4 2v-9z"/></svg><?php if($ordinaryFilters):?><span><?php echo count($ordinaryFilters);?></span><?php endif;?></button><?php if($ordinaryFilters):?><a class="afms-clear-filter" href="<?php echo esc_url(afms_url($view,array_merge(['mode'=>$mode],$group?['group'=>$group]:[])));?>" title="Clear filters" aria-label="Clear filters"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h18l-7 8v7l-4 2v-9z"/><path d="m16 15 6 6m0-6-6 6"/></svg></a><?php endif;?></div>
<style>
.afms-task-toolbar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 12px}
main #afms-report-list tr.afms-report-group td{background:linear-gradient(100deg,#e6edff,#eee6ff)!important;color:#32418a!important;font-weight:700;padding:8px 10px;text-align:left;border-color:#d0d8f1}
main #afms-report-list tr.afms-report-group span{font-weight:400;color:#58658a;margin-left:6px}
.afms-task-toolbar #afms-task-search{flex:1 1 220px;min-width:120px;max-width:500px;height:36px;padding:7px 10px}
.afms-task-mode-control,.afms-task-group-control{display:flex;align-items:center;gap:7px;white-space:nowrap}
.afms-task-toolbar .afms-task-mode-control label,.afms-task-toolbar .afms-task-group-control label{margin:0;flex:0 0 auto;font-size:13px;font-weight:600;color:#334155}
.afms-task-mode-control{flex:0 1 190px;min-width:145px}
.afms-task-mode-control>.afms-searchable-select,.afms-task-group-control>.afms-searchable-select,.afms-task-mode-control>select,.afms-task-group-control>select{flex:1 1 0;min-width:0}
.afms-task-mode-control select,.afms-task-mode-control .afms-searchable-select,.afms-task-mode-control .afms-select-button{width:100%;min-width:0;height:36px}
.afms-task-group-control{flex:0 1 225px;min-width:170px}
.afms-task-group-control select,.afms-task-group-control .afms-searchable-select,.afms-task-group-control .afms-select-button{width:100%;min-width:0;height:36px}
.afms-task-toolbar .afms-filter-toggle,.afms-task-toolbar .afms-clear-filter{height:36px;min-width:36px;display:inline-flex;align-items:center;justify-content:center;margin:0}
</style><table id="afms-report-list"><thead><tr><th class="afms-h-serial">SL</th><th class="afms-h-project">Project</th><th class="afms-h-milestone">Milestone</th><th class="afms-h-step">Task</th><th class="afms-h-assignee">Assignee</th><th class="afms-h-date">Due Date</th><th class="afms-h-status">Status</th><th class="afms-h-date">Update Date &amp; Time</th><th class="afms-h-remarks">Remarks</th><th class="afms-h-action">Action</th></tr></thead><tbody><?php $row_number=0;foreach($rows as $row):[$r,$m,$x,$mi,$si]=$row;$history_id='afms-history-'.$r->id.'-'.$mi.'-'.$si;?><tr class="afms-history-row" data-group-due="<?php echo esc_attr(afms_valid_due($x['due']??null)?$x['due']:'');?>" data-group-assignee="<?php echo (int)($x['assignee']??0);?>" data-group-project="<?php echo (int)$r->project_id;?>" data-group-milestone="<?php echo esc_attr($m);?>" tabindex="0" aria-label="View task record history" onclick="if(!event.target.closest('button,a,input,textarea,select,dialog'))document.getElementById('<?php echo esc_attr($history_id);?>').showModal()" onkeydown="if(event.target===this&&(event.key==='Enter'||event.key===' ')){event.preventDefault();document.getElementById('<?php echo esc_attr($history_id);?>').showModal()}"><td class="afms-list-serial"><?php echo ++$row_number;?></td><td><?php echo $e($label($r->project_id));?></td><td><?php echo $e($m);?></td><td><?php echo $e($x['name']);?></td><td><?php echo $e($users[$x['assignee']]??'');?></td><td><?php echo $x['due']?$e(date('d/m/Y',strtotime($x['due']))):'';?></td><td><?php echo $e($x['status']);?></td><td><?php echo $e(afms_last_update($x));?></td><td class="afms-latest-remarks"><?php echo $e($x['remarks']??''); ?></td><td><?php $dialog='afms-update-'.$r->id.'-'.$mi.'-'.$si;$can_pending=$x['status']==='Pending'&&($admin||(int)$x['assignee']===$uid);?><button type="button" class="afms-icon-action afms-icon-update" title="Update" aria-label="Update" onclick="document.getElementById('<?php echo esc_attr($dialog);?>').showModal()"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="m7 12 3 3 7-7"/></svg></button><dialog class="afms-update-dialog" id="<?php echo esc_attr($dialog);?>"><div class="bar"><h2>Update Task</h2><button type="button" class="secondary" onclick="this.closest('dialog').close()">×</button></div><p><?php echo $e($x['name']);?></p><p>Current status: <strong><?php echo $e($x['status']);?></strong></p><?php if($can_pending):?><form method="post" action="<?php echo esc_url(afms_url($view,array_merge($filters,['mode'=>$mode])));?>"><?php afms_field();?><input type="hidden" name="op" value="step"><input type="hidden" name="record" value="<?php echo (int)$r->id;?>"><input type="hidden" name="revision" value="<?php echo (int)$r->revision;?>"><input type="hidden" name="milestone" value="<?php echo (int)$mi;?>"><input type="hidden" name="step" value="<?php echo (int)$si;?>"><label>Remarks <span style="color:#b42351">*</span><textarea name="remarks" rows="2" required oninput="this.setCustomValidity(this.value.trim()?'':'Remarks are required.')"></textarea></label><div>Status</div><div class="afms-status-buttons"><button class="afms-pending" name="step_action" value="pending">Pending</button><button class="afms-completed" name="step_action" value="submit">Completed</button></div></form><?php else:?><p class="muted">You cannot change this task's status.</p><?php endif;?></dialog><dialog class="afms-update-dialog" id="<?php echo esc_attr($history_id);?>"><div class="bar"><h2>Task History</h2><button type="button" class="secondary" onclick="this.closest('dialog').close()">×</button></div><p><?php echo $e($x['name']);?></p><?php afms_step_history($x);?></dialog></td></tr><?php endforeach;?></tbody></table><?php if(!$rows):?><p>No matching tasks.</p><?php endif;?></div><?php endif;?>

<style>.afms-task-mode{margin:14px 0}.afms-task-mode label{max-width:230px;font-size:12px;color:#526178}.afms-task-mode select{display:block;width:200px;margin-top:5px}</style>
