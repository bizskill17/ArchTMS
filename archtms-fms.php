<?php
/**
 * Plugin Name: ArchTMS - Flow Management System
 * Description: Independent project workflow add-on for ArchTMS.
 * Version: 1.0.89
 * Requires PHP: 7.4
 * Author: BizSkill
 */
if (!defined('ABSPATH')) exit;
function afms_ready(){return defined('BANKA_TMS_APP_URL') && function_exists('banka_tms_app_current_user') && function_exists('banka_tms_app_is_admin_user');}
function afms_table($n){global $wpdb;return $wpdb->prefix.'archfms_'.$n;}
function afms_activate($network=false){global $wpdb;if($network || !afms_ready()) wp_die('Activate ArchTMS first. FMS requires an active compatible ArchTMS installation on this site.');require_once ABSPATH.'wp-admin/includes/upgrade.php';$c=$wpdb->get_charset_collate();foreach(['templates'=>'name varchar(190) NOT NULL, structure longtext NOT NULL, active tinyint NOT NULL DEFAULT 1','flows'=>'project_id bigint unsigned NOT NULL, structure longtext NOT NULL, revision bigint unsigned NOT NULL DEFAULT 1, closed tinyint NOT NULL DEFAULT 0, UNIQUE KEY project_id (project_id)'] as $n=>$cols){$t=afms_table($n); $cols=str_replace(', ',",\n",$cols);dbDelta("CREATE TABLE $t (\nid bigint unsigned NOT NULL AUTO_INCREMENT,\n$cols,\nPRIMARY KEY  (id)\n) ENGINE=InnoDB $c;");if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($t)))!==$t)wp_die('Unable to initialize FMS storage.');}add_option('archfms_enabled','0');}
register_activation_hook(__FILE__,'afms_activate');
function afms_url($view='flows',$args=[]){if($view==='projects')return add_query_arg(array_merge(['archfms_context'=>'projects'],$args),home_url('/tms-sites/'));return add_query_arg(array_merge(['archfms'=>$view],$args),home_url('/tms-dashboard/'));}
function afms_admin(){return afms_ready() && banka_tms_app_is_admin_user(banka_tms_app_current_user());}
function afms_enabled(){return afms_ready() && get_option('archfms_enabled','0')==='1';}
function afms_nonce(){return hash_hmac('sha256','archfms|'.banka_tms_app_current_user_id().'|'.floor(time()/3600).'|'.($_COOKIE['banka_tms_app_session']??''),wp_salt('nonce'));}
function afms_check(){if(!hash_equals(afms_nonce(),(string)($_POST['afms_nonce']??'')))wp_die('Session expired. Refresh and retry.',403);}
function afms_field(){echo '<input type="hidden" name="afms_nonce" value="'.esc_attr(afms_nonce()).'">';}
function afms_projects(){global $wpdb;return $wpdb->get_results("SELECT id,project_name,address FROM {$wpdb->prefix}banka_tms_projects ORDER BY project_name",OBJECT_K);}
function afms_users(){ $r=[];foreach(banka_tms_app_get_users() as $u)if($u->active)$r[$u->ID]=$u->display_name;return $r;}
function afms_read($row){$s=json_decode($row->structure??'[]',true);if(!is_array($s))return [];foreach($s as &$m){foreach($m['steps'] as &$x){unset($x['approver']);if(($x['status']??'')==='Approval Pending'){$x['status']='Pending';$x['completed']='';}}unset($x);}unset($m);return $s;}
function afms_clean($raw,$live=false){$users=afms_users();$out=[];if(!is_array($raw)||count($raw)>100)throw new Exception('Invalid milestones.');foreach($raw as $m){$name=sanitize_text_field($m['name']??'');if(!$name||empty($m['steps'])||!is_array($m['steps'])||count($m['steps'])>100)throw new Exception('Each milestone needs a name and tasks.');$steps=[];foreach($m['steps'] as $s){$n=sanitize_text_field($s['name']??'');if(!$n)throw new Exception('Task name required.');$a=absint($s['assignee']??0);if($a&&!isset($users[$a]))throw new Exception('Select an active employee.');$date=$live?sanitize_text_field($s['due']??''):'';if($date&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))))throw new Exception('Invalid due date.');$steps[]=['name'=>$n,'assignee'=>$a,'days'=>min(3650,absint($s['days']??0)),'due'=>$date,'status'=>'Pending','remarks'=>'','completed'=>''];}$out[]=['name'=>$name,'steps'=>$steps];}if(!$out)throw new Exception('Add at least one milestone.');return $out;}
function afms_stats($s){$a=['milestones'=>count($s),'done_m'=>0,'total'=>0,'done'=>0,'overdue'=>0];foreach($s as $m){$all=true;foreach($m['steps'] as $x){$a['total']++;if($x['status']==='Completed')$a['done']++;else{$all=false;if($x['due']&&$x['due']<current_time('Y-m-d'))$a['overdue']++;}}if($all)$a['done_m']++;}return $a;}
function afms_row($kind,$id){global $wpdb;$t=afms_table($kind);return $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d",$id));}
function afms_visible($s){if(afms_admin())return true;$id=(int)banka_tms_app_current_user_id();foreach($s as $m)foreach($m['steps'] as $x)if($id===(int)$x['assignee'])return true;return false;}
add_action('wp_footer',function(){if(!afms_ready()||!is_page()||!banka_tms_app_current_user())return;$slug=get_post_field('post_name',get_queried_object_id());if(strpos($slug,'tms-')!==0)return;afms_nav_script($slug);if(afms_enabled())afms_scroll_script();},99);
function afms_menu(){
 $items=['dashboard'=>['Dashboard','▦'],'projects'=>['Projects','⌂'],'flows'=>['Milestones','☷'],'tasks'=>['Tasks','☑'],'missing'=>['Missing','◇'],'templates'=>['Project Templates','▤']];
 if(!afms_admin())unset($items['templates'],$items['projects']);return $items;
}
function afms_project_context(){return is_page('tms-sites')&&isset($_GET['archfms_context'])&&$_GET['archfms_context']==='projects'&&afms_enabled()&&afms_admin();}
add_action('wp_head',function(){if(!afms_project_context())return;?><style>
#banka-tms-sidebar>.banka-tms-nav:not(.afms-project-context-nav){display:none!important}
#banka-tms-sidebar>.afms-project-context-nav{display:flex;flex-direction:column;flex:1;min-height:0;overflow:auto;padding:5px 0}
#banka-tms-sidebar .afms-project-context-heading{font-size:12px;font-weight:700;padding:13px 8px 6px;margin-top:10px;border-top:1px solid #e5e7eb;color:#192233}
#banka-tms-sidebar .afms-project-context-nav .banka-tms-nav-item{display:flex;align-items:center;gap:12px;padding:12px 13px;min-height:40px}
#banka-tms-sidebar .afms-project-context-nav .banka-tms-nav-item.active{background:linear-gradient(100deg,#3269e6,#793bd5);color:#fff;font-weight:600}
#banka-tms-sidebar .afms-project-context-nav .banka-tms-nav-icon{width:19px;flex:none;text-align:center}
</style><?php },99);
function afms_project_context_nav(){if(!afms_project_context())return;$links=[];foreach(afms_menu() as $key=>$item)$links[]=['key'=>$key,'label'=>$item[0],'href'=>afms_url($key),'icon'=>$item[1]];?>
<script>(function(){
 const sidebar=document.getElementById('banka-tms-sidebar');if(!sidebar||sidebar.querySelector('.afms-project-context-nav'))return;
 const links=<?php echo wp_json_encode($links,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);?>;
 const nav=document.createElement('nav');nav.className='banka-tms-nav afms-project-context-nav';nav.setAttribute('aria-label','FMS – Flow Management System');
 const heading=document.createElement('div');heading.className='afms-project-context-heading';heading.textContent='FMS – Flow Management System';nav.append(heading);
 for(const item of links){const a=document.createElement('a');a.className='banka-tms-nav-item'+(item.key==='projects'?' active':'');a.href=item.href;if(item.key==='projects')a.setAttribute('aria-current','page');const icon=document.createElement('span');icon.className='banka-tms-nav-icon';icon.setAttribute('aria-hidden','true');icon.textContent=item.icon;const text=document.createElement('span');text.textContent=item.label;a.append(icon,text);nav.append(a);}
 const footer=sidebar.querySelector('.banka-tms-sidebar-footer');sidebar.insertBefore(nav,footer||null);
})();</script><?php }
function afms_nav_script($slug){if(afms_project_context()){afms_project_context_nav();return;}if(in_array($slug,['tms-users','tms-designations','tms-categories','tms-project-types','tms-project-categories','tms-sites','tms-task-master'],true))return;$enabled=afms_enabled();$admin=afms_admin();if(!$enabled&&!$admin)return;$links=[];if($enabled){foreach(afms_menu() as $key=>$item)$links[]=[$item[0],afms_url($key),$item[1]];} $settings=$admin&&$slug==='tms-settings';?>
<script>(function(){const nav=document.querySelector('.banka-tms-nav:not(.banka-tms-masters-nav):not([hidden])');const links=<?php echo wp_json_encode($links,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);?>;if(nav&&links.length&&!document.getElementById('afms-nav')){const box=document.createElement('div');box.id='afms-nav';const h=document.createElement('div');h.textContent='FMS – Flow Management System';h.style.cssText='font-size:12px;font-weight:700;padding:12px 8px 5px';box.append(h);for(const [label,url,icon] of links){const a=document.createElement('a');a.className='banka-tms-nav-item';a.href=url;const i=document.createElement("span");i.className="banka-tms-nav-icon";i.setAttribute("aria-hidden","true");i.textContent=icon;const t=document.createElement("span");t.textContent=label;a.append(i,t);box.append(a);}nav.append(box);}<?php if($settings):?>const section=document.querySelector('.banka-tms-settings-page');if(section){const a=document.createElement('a');a.href=<?php echo wp_json_encode(afms_url('settings'));?>;a.textContent='FMS – Add-on Settings';a.style.cssText='display:inline-block;padding:12px;margin:10px 0;background:#eaf0ff;border-radius:8px;color:#233b75';section.prepend(a);}<?php endif;?>})();</script><?php }
add_action('template_redirect',function(){if(!isset($_GET['archfms'])||!is_page('tms-dashboard')||!afms_ready())return;nocache_headers();if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);banka_tms_app_require_login();$view=sanitize_key($_GET['archfms']);$legacy=['mine'=>'tasks','approvals'=>'tasks','overdue'=>'tasks','progress'=>'dashboard','pending'=>'tasks','upcoming'=>'tasks'];if(isset($legacy[$view])&&$_SERVER['REQUEST_METHOD']!=='POST'){wp_safe_redirect(afms_url($legacy[$view],in_array($view,['pending','upcoming'],true)?['mode'=>$view]:[]));exit;}if(isset($legacy[$view]))$view=$legacy[$view];if(!in_array($view,['flows','templates','settings','dashboard','projects','tasks','missing'],true))wp_die('Unknown view.');if(($view==='settings'||$view==='templates')&&!afms_admin())wp_die('Access denied.',403);if($view!=='settings'&&!afms_enabled())wp_die('FMS is disabled.');if($view==='projects'){if(!afms_admin())wp_die('Access denied.',403);wp_safe_redirect(afms_url('projects'));exit;}if($view==='templates'&&isset($_GET['download_excel'])&&$_SERVER['REQUEST_METHOD']==='GET'){require_once __DIR__.'/template-excel.php';afms_template_excel(absint($_GET['download_excel']));exit;}if($view==='templates'&&isset($_GET['download_pdf'])&&$_SERVER['REQUEST_METHOD']==='GET'){afms_template_pdf(absint($_GET['download_pdf']));exit;}if($view==='flows'&&isset($_GET['download_excel'])&&$_SERVER['REQUEST_METHOD']==='GET'){require_once __DIR__.'/template-excel.php';afms_flow_excel(absint($_GET['download_excel']));exit;}if($view==='flows'&&isset($_GET['download_pdf'])&&$_SERVER['REQUEST_METHOD']==='GET'){afms_flow_pdf(absint($_GET['download_pdf']));exit;}$error='';if($_SERVER['REQUEST_METHOD']==='POST'){afms_check();$autosave=$view==='missing'&&($_POST['afms_autosave']??'')==='1';try{$result=afms_post($view);if($autosave)wp_send_json_success($result);$target=sanitize_key($_POST['op']??'')==='save_as_template'?'templates':$view;wp_safe_redirect(afms_url($target,$target==='tasks'?array_merge(afms_report_filters(),['mode'=>sanitize_key($_GET['mode']??'pending')]):[]),303);exit;}catch(Exception $e){if($autosave)wp_send_json_error(['message'=>$e->getMessage()],400);$error=$e->getMessage();}}require __DIR__.'/screen.php';exit;},-100);
function afms_post($view){global $wpdb;$op=sanitize_key($_POST['op']??'');$id=absint($_POST['record']??0);$admin=afms_admin();if($view==='settings'&&$admin&&$op==='enable'){update_option('archfms_enabled',empty($_POST['enabled'])?'0':'1');return;}if(!afms_enabled())throw new Exception('Disabled.');$t=afms_table('templates');$f=afms_table('flows');if($admin&&$view==='templates'&&$op==='toggle'){$r=afms_row('templates',$id);if(!$r)throw new Exception('Template missing.');if($wpdb->update($t,['active'=>1-(int)$r->active],['id'=>$id])===false)throw new Exception('Save failed.');return;}
if($admin&&$view==='flows'&&$op==='edit_flow'){
$r=afms_row('flows',$id);if(!$r||$r->closed)throw new Exception('Only active flows can be edited.');
if((int)$r->revision!==absint($_POST['revision']??0))throw new Exception('Flow changed. Refresh and retry.');
$raw=json_decode(wp_unslash($_POST['structure']??'[]'),true);$s=afms_clean($raw,true);$old=afms_read($r);$seen=[];
foreach($s as $mi=>&$m){foreach($m['steps'] as $si=>&$x){$key=$raw[$mi]['steps'][$si]['origin']??'';if($key==='')continue;if(!is_string($key)||!preg_match('/^\d+:\d+$/D',$key)||isset($seen[$key]))throw new Exception('Invalid task reference.');$seen[$key]=true;[$a,$b]=array_map('intval',explode(':',$key));if(!isset($old[$a]['steps'][$b]))throw new Exception('Invalid existing task.');$prev=$old[$a]['steps'][$b];if($prev['status']!=='Pending'){foreach(['name','assignee','days','due'] as $k)if((string)$x[$k]!==(string)$prev[$k])throw new Exception('Completed tasks cannot be changed.');}foreach(['status','remarks','completed'] as $k)$x[$k]=$prev[$k];$x['history']=$prev['history']??[];}unset($x);}unset($m);
foreach($old as $a=>$m)foreach($m['steps'] as $b=>$x)if(($x['status']!=='Pending'||!empty($x['remarks'])||!empty($x['history']))&&!isset($seen[$a.':'.$b]))throw new Exception('Tasks with activity cannot be removed.');
$stats=afms_stats($s);$ok=$wpdb->update($f,['structure'=>wp_json_encode($s),'closed'=>(int)($stats['done']===$stats['total']),'revision'=>(int)$r->revision+1],['id'=>$id,'revision'=>$r->revision]);if($ok!==1)throw new Exception('Flow changed or save failed. Refresh and retry.');return;}
if($admin&&in_array($op,['save_template','create_flow','save_as_template'],true)){if(($op==='save_template'&&$view!=='templates')||($op!=='save_template'&&$view!=='flows'))throw new Exception('Invalid action.');$raw=json_decode(wp_unslash($_POST['structure']??'[]'),true);if($op==='save_as_template'&&$id){$r=afms_row('flows',$id);if(!$r)throw new Exception('Flow missing.');$raw=afms_read($r);} $s=afms_clean($raw,$op==='create_flow');if($op==='create_flow'){$pid=absint($_POST['project']??0);if(!isset(afms_projects()[$pid]))throw new Exception('Select an existing project.');if($wpdb->insert($f,['project_id'=>$pid,'structure'=>wp_json_encode($s)])===false)throw new Exception('Unable to create flow; a project can have only one flow.');}else{$name=sanitize_text_field(wp_unslash($_POST['afms_template_name']??''));if(!$name)throw new Exception('Template name required.');$data=['name'=>$name,'structure'=>wp_json_encode($s)];$ok=$op==='save_template'&&$id&&afms_row('templates',$id)?$wpdb->update($t,$data,['id'=>$id]):$wpdb->insert($t,$data);if($ok===false)throw new Exception('Unable to save template.');}return;}
if($view==='missing'&&$op==='edit_missing'){
 $r=afms_row('flows',$id);if(!$r||$r->closed)throw new Exception('Flow is closed or missing.');
 if((int)$r->revision!==absint($_POST['revision']??0))throw new Exception('Flow changed. Refresh and retry.');
 $s=afms_read($r);$mi=absint($_POST['milestone']??0);$si=absint($_POST['step']??0);
 if(!isset($s[$mi]['steps'][$si]))throw new Exception('Task missing.');
 $x=&$s[$mi]['steps'][$si];$uid=(int)banka_tms_app_current_user_id();$users=afms_users();
 if($x['status']!=='Pending'||(!$admin&&(int)$x['assignee']!==$uid))throw new Exception('Action not permitted.');
 $missing=afms_missing_fields($x,$users);if(!$missing)throw new Exception('No missing details remain.');
 $changes=[];
 if(in_array('Assignee',$missing,true)&&isset($_POST['assignee'])&&$_POST['assignee']!==''){if(!$admin)throw new Exception('Only an administrator can assign tasks.');$a=absint($_POST['assignee']??0);if(!$a||!isset($users[$a]))throw new Exception('Select an active employee.');$x['assignee']=$a;$changes[]='Assignee: '.$users[$a];}
 if(in_array('Due Date',$missing,true)&&isset($_POST['due'])&&$_POST['due']!==''){$date=sanitize_text_field(wp_unslash($_POST['due']??''));if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))throw new Exception('Enter a valid due date.');$x['due']=$date;$changes[]='Due Date: '.date('d/m/Y',strtotime($date));}
 if(!$changes)throw new Exception('Select a missing value to save.');$remaining=afms_missing_fields($x,$users);
 $actor=banka_tms_app_current_user();$x['history'][]=['at'=>function_exists('banka_tms_ist_mysql')?banka_tms_ist_mysql():current_time('mysql'),'by'=>$users[$uid]??($actor->display_name??'User'),'from'=>'Pending','to'=>'Pending','event'=>'missing_details','remarks'=>'Missing details updated: '.implode('; ',$changes)];
 unset($x);$ok=$wpdb->update($f,['structure'=>wp_json_encode($s),'revision'=>(int)$r->revision+1],['id'=>$id,'revision'=>$r->revision]);if($ok!==1)throw new Exception('Flow changed or save failed. Refresh and retry.');return ['revision'=>(int)$r->revision+1,'missing'=>$remaining];
}
if(in_array($view,['flows','tasks'],true)&&$op==='step'){$r=afms_row('flows',$id);if(!$r||$r->closed)throw new Exception('Flow is closed or missing.');if((int)$r->revision!==absint($_POST['revision']??0))throw new Exception('Flow changed. Refresh and retry.');$s=afms_read($r);$mi=absint($_POST['milestone']??0);$si=absint($_POST['step']??0);if(!isset($s[$mi]['steps'][$si]))throw new Exception('Task missing.');$x=&$s[$mi]['steps'][$si];$uid=(int)banka_tms_app_current_user_id();$action=sanitize_key($_POST['step_action']??'');$before=$x['status'];$remarks=trim(sanitize_textarea_field(wp_unslash($_POST['remarks']??'')));if($remarks==='')throw new Exception('Remarks are required.');if($action==='pending'&&($admin||(int)$x['assignee']===$uid)&&$before==='Pending'){$x['status']='Pending';}elseif($action==='submit'&&($admin||(int)$x['assignee']===$uid)&&$x['status']==='Pending'){$x['status']='Completed';}else throw new Exception('Action not permitted.');$x['remarks']=$remarks;$x['completed']=$x['status']==='Completed'?current_time('mysql'):'';$actor=banka_tms_app_current_user();$names=afms_users();$x['history'][]=['at'=>function_exists('banka_tms_ist_mysql')?banka_tms_ist_mysql():current_time('mysql'),'by'=>$names[$uid]??($actor->display_name??'User'),'from'=>$before,'to'=>$x['status'],'remarks'=>$x['remarks']];unset($x);$stats=afms_stats($s);$ok=$wpdb->update($f,['structure'=>wp_json_encode($s),'closed'=>(int)($stats['done']===$stats['total']),'revision'=>(int)$r->revision+1],['id'=>$id,'revision'=>$r->revision]);if($ok!==1)throw new Exception('Flow changed. Refresh and retry.');return;}throw new Exception('Action not permitted.');}

function afms_scroll_script(){?><script src="<?php echo esc_url(plugins_url('sidebar-scroll.js', __FILE__));?>?ver=1.0.3"></script><?php }

function afms_step_history($x){$history=array_values(array_filter(is_array($x['history']??null)?$x['history']:[],function($h){return is_array($h)&&($h['event']??'')!=='missing_details'&&strpos((string)($h['remarks']??''),'Missing details updated: ')!==0;}));echo '<div class="afms-history">';if(!$history){echo '<p class="muted">No recorded updates yet.</p>';}else{echo '<div class="scroll"><table><thead><tr><th class="afms-h-date">Date &amp; Time</th><th class="afms-h-assignee">Updated By</th><th class="afms-h-status">Previous Status</th><th class="afms-h-status">New Status</th><th class="afms-h-remarks">Remarks</th></tr></thead><tbody>';foreach(array_reverse($history) as $h){echo '<tr>';foreach(['at','by','from','to','remarks'] as $k){$v=$h[$k]??'';if(in_array($k,['from','to'],true)&&$v==='Approval Pending')$v='Pending';if($k==='at'&&$v)$v=date('d/m/Y H:i:s',strtotime($v));echo '<td>'.esc_html($v).'</td>';}echo '</tr>';}echo '</tbody></table></div>';}echo '</div>';}

function afms_last_update($x){$history=$x['history']??[];if(!is_array($history)||!$history)return '';$last=end($history);$at=$last['at']??'';if(!is_string($at)||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$at))return '';return substr($at,8,2).'/'.substr($at,5,2).'/'.substr($at,0,4).' '.substr($at,11);}

function afms_valid_due($date){return is_string($date)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)&&checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4));}
function afms_missing_fields($x,$users){$fields=[];if(empty($x['assignee'])||!isset($users[(int)$x['assignee']]))$fields[]='Assignee';if(!afms_valid_due($x['due']??null))$fields[]='Due Date';return $fields;}
function afms_missing_step_fields($s){$a=['assign'=>0,'due'=>0];$users=afms_users();foreach($s as $m)foreach($m['steps'] as $x){if($x['status']==='Completed')continue;$fields=afms_missing_fields($x,$users);if(in_array('Assignee',$fields,true))$a['assign']++;if(in_array('Due Date',$fields,true))$a['due']++;}return $a;}

function afms_report_filters(){$out=[];foreach(['project','milestone','assignee','status','from','to','group'] as $key){$raw=$_GET[$key]??'';if(!is_string($raw))continue;$v=sanitize_text_field(wp_unslash($raw));if($v!=='')$out[$key]=$v;}foreach(['from','to'] as $k)if(isset($out[$k])&&!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$out[$k]))unset($out[$k]);if(isset($out['group'])&&!in_array($out['group'],['project','milestone','assignee','due'],true))unset($out['group']);return $out;}

function afms_template_pdf($id){
 if(!afms_admin()||!afms_enabled())wp_die('Access denied.',403);
 $r=afms_row('templates',$id);if(!$r)wp_die('Template not found.',404);
 if(!class_exists('Banka_TMS_Simple_PDF'))wp_die('The ArchTMS PDF engine is unavailable. Please update the main ArchTMS plugin.');
 $pdf=new Banka_TMS_Simple_PDF();$users=afms_users();$structure=afms_read($r);$stats=afms_stats($structure);
 $blue=[54,94,170];$ink=[32,48,71];$grid=[203,210,226];$widths=[46,510,198];$y=0;$page=0;
 $page_header=function()use($pdf,$r,$stats,$blue,$ink,&$y,&$page){
   if($page)$pdf->new_page();$page++;
   $pdf->text(44,550,'ArchTMS | Workflow Template',18,true,$blue);
   $pdf->text(44,530,'Milestones: '.$stats['milestones'].'   |   Tasks: '.$stats['total'].'   |   '.($r->active?'Active':'Inactive'),10,false,$ink);
   $pdf->line(44,519,798,519,$blue);$y=507;
   foreach($pdf->wrap($r->name,740,13) as $line){if($y<90)break;$pdf->text(44,$y,$line,13,true,$ink);$y-=17;}
   $y-=10;$pdf->text(44,27,'FMS - Flow Management System',8,false,$ink);$pdf->text(751,27,'Page '.$page,8,false,$ink);
 };
 $table_header=function()use($pdf,$widths,$blue,&$y){$x=44;foreach(['No.','Task','Assignee'] as $i=>$caption){$pdf->rect($x,$y-24,$widths[$i],24,$blue,[255,255,255]);$pdf->text($x+6,$y-15,$caption,10,true,[255,255,255]);$x+=$widths[$i];}$y-=24;};
 $page_header();
 foreach($structure as $mi=>$m){
   $titleLines=$pdf->wrap(($mi+1).'. '.$m['name'],735,12);
   $heading=function($continuation=false)use($pdf,$titleLines,$ink,&$y,$page_header,$table_header){
     if($continuation)$pdf->text(44,$y,'Milestone continued',11,true,$ink);
     else{foreach($titleLines as $line){if($y<90)$page_header();$pdf->text(44,$y,$line,12,true,$ink);$y-=15;}}
     if($continuation)$y-=15;$y-=5;$table_header();
   };
   if($y<105+15*count($titleLines))$page_header();$heading();
   foreach($m['steps'] as $si=>$x){
     $values=[(string)($si+1),$x['name'],$users[$x['assignee']]??''];$sets=[];$max=1;
     foreach($values as $i=>$v){$sets[$i]=$pdf->wrap($v,($widths[$i]-12)*0.82,9);$max=max($max,count($sets[$i]));}
     $offset=0;while($offset<$max){$available=(int)floor(($y-44-10)/12);if($available<1){$page_header();$heading(true);continue;}$take=min($max-$offset,$available);$h=max(24,$take*12+10);if($y-$h<44){$page_header();$heading(true);continue;}
     $left=44;foreach($widths as $i=>$w){$pdf->rect($left,$y-$h,$w,$h,$si%2?[245,248,252]:[255,255,255],$grid);$ty=$y-13;foreach(array_slice($sets[$i],$offset,$take) as $line){$pdf->text($left+6,$ty,$line,9,false,$ink);$ty-=12;}$left+=$w;}$y-=$h;$offset+=$take;}
   }$y-=18;
 }
 $pdf->output('Template-'.sanitize_file_name($r->name).'.pdf');
}

function afms_flow_pdf($id){
 if(!afms_enabled())wp_die('Access denied.',403);
 $r=afms_row('flows',$id);if(!$r)wp_die('Project flow not found.',404);$structure=afms_read($r);if(!afms_visible($structure))wp_die('Access denied.',403);$projects=afms_projects();$project=$projects[$r->project_id]->project_name??'Project flow';
 if(!class_exists('Banka_TMS_Simple_PDF'))wp_die('The ArchTMS PDF engine is unavailable. Please update the main ArchTMS plugin.');
 $pdf=new Banka_TMS_Simple_PDF();$users=afms_users();$structure=afms_read($r);$stats=afms_stats($structure);
 $blue=[54,94,170];$ink=[32,48,71];$grid=[203,210,226];$widths=[30,220,110,76,80,106,132];$y=0;$page=0;
 $page_header=function()use($pdf,$r,$project,$stats,$blue,$ink,&$y,&$page){
   if($page)$pdf->new_page();$page++;
   $pdf->text(44,550,'ArchTMS | Project Flow',18,true,$blue);
   $pdf->text(44,530,'Milestones: '.$stats['milestones'].'   |   Tasks: '.$stats['total'].'   |   '.($r->closed?'Closed':'Active').'   |   Completed: '.$stats['done'].'/'.$stats['total'],10,false,$ink);
   $pdf->line(44,519,798,519,$blue);$y=507;
   foreach($pdf->wrap($project,740,13) as $line){if($y<90)break;$pdf->text(44,$y,$line,13,true,$ink);$y-=17;}
   $y-=10;$pdf->text(44,27,'FMS - Flow Management System',8,false,$ink);$pdf->text(751,27,'Page '.$page,8,false,$ink);
 };
 $table_header=function()use($pdf,$widths,$blue,&$y){$x=44;foreach(['No.','Task','Assignee','Due Date','Status','Updated','Remarks'] as $i=>$caption){$pdf->rect($x,$y-24,$widths[$i],24,$blue,[255,255,255]);$pdf->text($x+5,$y-15,$caption,9,true,[255,255,255]);$x+=$widths[$i];}$y-=24;};
 $page_header();
 foreach($structure as $mi=>$m){
   $titleLines=$pdf->wrap(($mi+1).'. '.$m['name'],735,12);
   $heading=function($continuation=false)use($pdf,$titleLines,$ink,&$y,$page_header,$table_header){
     if($continuation)$pdf->text(44,$y,'Milestone continued',11,true,$ink);
     else{foreach($titleLines as $line){if($y<90)$page_header();$pdf->text(44,$y,$line,12,true,$ink);$y-=15;}}
     if($continuation)$y-=15;$y-=5;$table_header();
   };
   if($y<105+15*count($titleLines))$page_header();$heading();
   foreach($m['steps'] as $si=>$x){
     $values=[(string)($si+1),$x['name'],$users[$x['assignee']]??'',empty($x['due'])?'':date('d/m/Y',strtotime($x['due'])),$x['status']??'',afms_last_update($x),$x['remarks']??''];$sets=[];$max=1;
     foreach($values as $i=>$v){$sets[$i]=$pdf->wrap($v,($widths[$i]-10)*0.82,8);$max=max($max,count($sets[$i]));}
     $offset=0;while($offset<$max){$available=(int)floor(($y-44-10)/12);if($available<1){$page_header();$heading(true);continue;}$take=min($max-$offset,$available);$h=max(24,$take*12+10);if($y-$h<44){$page_header();$heading(true);continue;}
     $left=44;foreach($widths as $i=>$w){$pdf->rect($left,$y-$h,$w,$h,$si%2?[245,248,252]:[255,255,255],$grid);$ty=$y-13;foreach(array_slice($sets[$i],$offset,$take) as $line){$pdf->text($left+5,$ty,$line,8,false,$ink);$ty-=12;}$left+=$w;}$y-=$h;$offset+=$take;}
   }$y-=18;
 }
 $pdf->output('Project-Flow-'.sanitize_file_name($project).'.pdf');
}
