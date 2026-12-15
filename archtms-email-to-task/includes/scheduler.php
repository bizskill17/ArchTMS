<?php
if(!defined('ABSPATH'))exit;
add_filter('cron_schedules',function($s){$s['aet_five_minutes']=['interval'=>300,'display'=>'Email to Task every five minutes'];return $s;});
add_action('aet_tick',function(){
 if(!aet_ready())return;
 aet_mailbox_cron();
 if(!get_option('aet_processing_enabled',false))return;
 global $wpdb;$cfg=aet_cfg();$last=(int)get_option('aet_last_tick',0);if(time()-$last<max(5,(int)$cfg['interval'])*60)return;
 // Atomic option insert prevents overlapping workers. A crashed worker requires manual reset.
 if(!add_option('aet_worker_lock',time(),'','no'))return;
 try{update_option('aet_last_tick',time(),false);$ids=$wpdb->get_col("SELECT id FROM ".aet_table('emails')." WHERE state='Queued' ORDER BY id LIMIT 3");foreach($ids as $id){try{aet_analyze((int)$id);}catch(Throwable $e){}}}finally{delete_option('aet_worker_lock');}
});
