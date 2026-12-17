<?php
/**
 * Plugin Name: ArchTMS – Email to Task
 * Description: Independent email ingestion, AI task review and creation add-on for ArchTMS.
 * Version: 1.0.19
 * Update URI: https://github.com/bizskill17/ArchTMS/tree/email-to-task/archtms-email-to-task
 * Requires PHP: 7.4
 * Author: BizSkill
 */
if (!defined('ABSPATH')) exit;
define('AET_VERSION','1.0.19');
define('AET_PLUGIN_FILE',__FILE__);
define('AET_DIR',plugin_dir_path(__FILE__));
foreach(['database','email-fetcher','mailbox','ai-analyzer','task-generator','scheduler','screen','updater'] as $file) require AET_DIR.'includes/'.$file.'.php';
add_action('init',function(){if(aet_ready()&&aet_retry_migrate())aet_prune_logs();},20);
function aet_ready(){return defined('BANKA_TMS_APP_VERSION') && version_compare(BANKA_TMS_APP_VERSION,'3.1.18','>=') && function_exists('banka_tms_app_current_user') && function_exists('banka_tms_task_write_attachments');}
function aet_admin(){return aet_ready() && banka_tms_app_is_logged_in() && banka_tms_app_is_admin_user();}
function aet_now(){return (new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');}
function aet_activate($network=false){if($network||!aet_ready())wp_die('Activate ArchTMS 3.1.18 or newer first.');aet_install();if(!wp_next_scheduled('aet_tick'))wp_schedule_event(time()+60,'aet_five_minutes','aet_tick');}
register_activation_hook(__FILE__,'aet_activate');
register_deactivation_hook(__FILE__,function(){wp_clear_scheduled_hook('aet_tick');});
add_action('admin_notices',function(){if(!aet_ready())echo '<div class="notice notice-error"><p>Email to Task requires active ArchTMS 3.1.18 or newer.</p></div>';});
function aet_url($view='dashboard',$args=[]){return add_query_arg(array_merge(['aet'=>$view],$args),home_url('/tms-dashboard/'));}
function aet_nonce(){return hash_hmac('sha256','aet|'.banka_tms_app_current_user_id().'|'.floor(time()/3600).'|'.($_COOKIE['banka_tms_app_session']??''),wp_salt('nonce'));}
function aet_csrf(){if(!hash_equals(aet_nonce(),(string)($_POST['aet_nonce']??'')))throw new RuntimeException('Session expired. Refresh and retry.');}
function aet_field(){echo '<input type="hidden" name="aet_nonce" value="'.esc_attr(aet_nonce()).'">';}
add_action('wp_footer',function(){
 if(!aet_admin()||!is_page()||strpos((string)get_post_field('post_name',get_queried_object_id()),'tms-')!==0)return;
 aet_nav_script();
},99);
function aet_nav_script(){ $links=[];foreach(aet_menu() as $key=>$name)$links[]=[$name,aet_url($key)]; ?>
<script>(function(){const nav=document.querySelector('.banka-tms-nav');if(!nav||document.getElementById('aet-nav'))return;const box=document.createElement('div');box.id='aet-nav';const h=document.createElement('div');h.textContent='EMAIL TO TASK';h.style.cssText='padding:12px 8px 5px;font-size:12px;font-weight:700';box.append(h);for(const [name,url] of <?php echo wp_json_encode($links,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);?>){const a=document.createElement('a');a.className='banka-tms-nav-item';a.href=url;a.textContent='✉  '+name;box.append(a)}nav.append(box)})();</script>
<?php }
function aet_menu(){return ['dashboard'=>'Email Dashboard','inbox'=>'Email Inbox','review'=>'Pending Review','tasks'=>'Generated Tasks','settings'=>'Email Settings','logs'=>'Processing Log'];}
add_action('template_redirect',function(){
 if(!isset($_GET['aet'])||!is_page('tms-dashboard'))return;
 if(!aet_admin())wp_die('Access denied.','',['response'=>403]);
 nocache_headers();if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
 $view=sanitize_key($_GET['aet']);if(!isset(aet_menu()[$view]))wp_die('Unknown view.');
 if($view==='inbox'&&isset($_GET['attachment_id']))aet_attachment_download(absint($_GET['attachment_id']));
 $error='';if($_SERVER['REQUEST_METHOD']==='POST'){try{aet_csrf();aet_handle_post();wp_safe_redirect(aet_url($view,['saved'=>1]),303);exit;}catch(Throwable $e){$error=$e->getMessage();}}
 aet_screen($view,$error);exit;
},-90);
