<?php
if(!defined('ABSPATH'))exit;
/** Update this add-on only; never install a repository archive directly. */
function aet_update_meta(){
 $cache=get_site_transient('aet_update_meta_v2');
 if(is_array($cache))return $cache;
 $url='https://api.github.com/repos/bizskill17/ArchTMS/commits/email-to-task';
 $r=wp_safe_remote_get($url,['timeout'=>12,'redirection'=>0,'headers'=>['Accept'=>'application/vnd.github+json','User-Agent'=>'ArchTMS-Email-to-Task']]);
 if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return [];
 $data=json_decode(wp_remote_retrieve_body($r),true);$sha=$data['sha']??'';
 if(!is_string($sha)||!preg_match('/^[a-f0-9]{40}$/D',$sha))return [];
 $r=wp_safe_remote_get('https://raw.githubusercontent.com/bizskill17/ArchTMS/'.$sha.'/archtms-email-to-task/archtms-email-to-task.php',['timeout'=>12,'redirection'=>0,'limit_response_size'=>32768]);
 if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return [];
 $body=wp_remote_retrieve_body($r);
 if(!preg_match('/^\s*\*\s*Version:\s*([0-9]+\.[0-9]+\.[0-9]+)\s*$/m',$body,$m)||strpos($body,'Plugin Name: ArchTMS')===false||strpos($body,'Email to Task')===false)return [];
 $meta=['version'=>$m[1],'sha'=>$sha,'package'=>'https://codeload.github.com/bizskill17/ArchTMS/zip/'.$sha];
 set_site_transient('aet_update_meta_v2',$meta,30*MINUTE_IN_SECONDS);
 return $meta;
}
function aet_update_item(){
 $meta=aet_update_meta();
 if(empty($meta['version'])||!version_compare($meta['version'],AET_VERSION,'>'))return false;
 return (object)['id'=>'https://github.com/bizskill17/ArchTMS/tree/email-to-task/archtms-email-to-task','slug'=>'archtms-email-to-task','plugin'=>plugin_basename(AET_PLUGIN_FILE),'new_version'=>$meta['version'],'url'=>'https://github.com/bizskill17/ArchTMS/tree/email-to-task/archtms-email-to-task','package'=>$meta['package'],'requires_php'=>'7.4'];
}
add_filter('pre_set_site_transient_update_plugins',function($value){
 if(!is_object($value))return $value;
 $key=plugin_basename(AET_PLUGIN_FILE);$item=aet_update_item();
 if($item)$value->response[$key]=$item;else unset($value->response[$key]);
 return $value;
});
add_filter('update_plugins_github.com',function($update,$plugin_data,$plugin_file,$locales){
 if($plugin_file!==plugin_basename(AET_PLUGIN_FILE))return $update;
 return aet_update_item();
},10,4);
add_filter('auto_update_plugin',function($update,$item){
 if(is_object($item)&&($item->plugin??'')===plugin_basename(AET_PLUGIN_FILE))return get_option('aet_auto_updates','1')==='1';
 return $update;
},10,2);
add_filter('upgrader_source_selection',function($source,$remote_source,$upgrader,$extra){
 // Scope to exact installed add-on basename. A repository ZIP is never a valid
 // installation source until its isolated subfolder is copied and verified.
 if(($extra['plugin']??'')!==plugin_basename(AET_PLUGIN_FILE))return $source;
 global $wp_filesystem;
 if(!$wp_filesystem)return new WP_Error('aet_fs','Unable to access update filesystem.');
 $source=trailingslashit($source);$nested=$source.'archtms-email-to-task/';
 if(!$wp_filesystem->is_dir($nested))return new WP_Error('aet_package','Update package is missing the Email to Task directory.');
 $main=$nested.'archtms-email-to-task.php';$body=$wp_filesystem->get_contents($main);
 if(!$body||strpos($body,'Plugin Name: ArchTMS')===false||strpos($body,'Email to Task')===false||!preg_match('/^\s*\*\s*Version:\s*([0-9]+\.[0-9]+\.[0-9]+)\s*$/m',$body,$v)||!version_compare($v[1],AET_VERSION,'>'))return new WP_Error('aet_version','Invalid or non-newer add-on package.');
 foreach(['includes/database.php','includes/mailbox.php','includes/updater.php','assets/style.css'] as $f)if(!$wp_filesystem->is_file($nested.$f))return new WP_Error('aet_incomplete','Incomplete add-on update package.');
 $target=trailingslashit($remote_source).dirname(plugin_basename(AET_PLUGIN_FILE)).'/';
 if($wp_filesystem->exists($target))return new WP_Error('aet_collision','Update staging directory already exists.');
 $copy=copy_dir($nested,$target);
 if(is_wp_error($copy))return $copy;
 // WordPress derives the destination directory from the returned staging path.
 return $target;
},10,4);
add_action('upgrader_process_complete',function($upgrader,$extra){
 if(($extra['type']??'')==='plugin'&&in_array(plugin_basename(AET_PLUGIN_FILE),(array)($extra['plugins']??($extra['plugin']??[])),true))delete_site_transient('aet_update_meta_v2');
},10,2);
