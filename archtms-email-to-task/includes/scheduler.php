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
 try{
  update_option('aet_last_tick',time(),false);
  $emails=aet_table('emails');
  if(!aet_retry_migrate())return;
  aet_prune_logs();
  // Retry state is stored separately from the 20-entry processing log.
  $retry_ids=[];$offset=0;
  do{
   $failed=$wpdb->get_col($wpdb->prepare("SELECT id FROM $emails WHERE state='Failed' ORDER BY id LIMIT 100 OFFSET %d",$offset));$offset+=100;
   foreach($failed as $id){$state=get_option(aet_retry_option($id),['attempts'=>0,'last_at'=>0]);if(!is_array($state))continue;if((int)($state['attempts']??0)>=5||time()-(int)($state['last_at']??0)<300)continue;$retry_ids[]=(int)$id;if(count($retry_ids)>=3)break;}
  }while(count($failed)===100&&count($retry_ids)<3);
  $queued_ids=$wpdb->get_col("SELECT id FROM $emails WHERE state='Queued' ORDER BY id LIMIT 3");
  foreach($retry_ids as $id){try{$state=get_option(aet_retry_option($id),['attempts'=>0,'last_at'=>0]);$state['attempts']=(int)($state['attempts']??0)+1;$state['last_at']=time();update_option(aet_retry_option($id),$state,false);aet_log($id,'Automatic retry','Retry '.$state['attempts'].' of 5.');aet_analyze($id);}catch(Throwable $e){}}
  foreach($queued_ids as $id){try{aet_analyze((int)$id);}catch(Throwable $e){}}
 }finally{delete_option('aet_worker_lock');}
});
