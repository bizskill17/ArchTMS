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
  $emails=aet_table('emails');$logs=aet_table('logs');
  // Five automatic retries after the initial failure. A retry starts no earlier than five minutes after the last failure or retry.
  $cutoff=(new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->modify('-5 minutes')->format('Y-m-d H:i:s');
  $retry_ids=$wpdb->get_col($wpdb->prepare("SELECT e.id FROM $emails e WHERE e.state='Failed' AND (SELECT COUNT(*) FROM $logs l WHERE l.email_id=e.id AND l.event='Automatic retry') < 5 AND NOT EXISTS (SELECT 1 FROM $logs recent WHERE recent.email_id=e.id AND recent.event IN ('Failed','Automatic retry') AND recent.created_at > %s) ORDER BY e.id LIMIT 3",$cutoff));
  $queued_ids=$wpdb->get_col("SELECT id FROM $emails WHERE state='Queued' ORDER BY id LIMIT 3");
  foreach($retry_ids as $id){try{aet_log((int)$id,'Automatic retry','Retrying failed email; maximum five automatic retries.');aet_analyze((int)$id);}catch(Throwable $e){}}
  foreach($queued_ids as $id){try{aet_analyze((int)$id);}catch(Throwable $e){}}
 }finally{delete_option('aet_worker_lock');}
});
