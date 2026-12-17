<?php
if(!defined('ABSPATH'))exit;
function aet_create_task($candidate_id,$p,$automatic=false){
 global $wpdb;$cfg=aet_cfg();$users=aet_users();$projects=aet_projects();$cats=aet_categories();$c=aet_row('analysis',$candidate_id);if(!$c||$c->state!=='Pending Review')throw new RuntimeException('Candidate is not pending review.');
 $pid=absint($p['project_id']??0);$owner=absint($p['owner_id']??0);$assignee=absint($p['assignee_id']??0);$category=sanitize_text_field($p['category']??'');$title=substr(sanitize_text_field($p['title']??''),0,255);$date=$p['due_date']??'';$priority=$p['priority']??'Medium';$actor=$automatic?(int)$cfg['actor']:(int)banka_tms_app_current_user_id();
 if(!$title||!isset($projects[$pid],$users[$owner],$users[$assignee],$users[$actor])||!in_array($category,$cats,true)||!aet_valid_date($date)||!in_array($priority,['Low','Medium','High'],true))throw new RuntimeException('Select valid project, category, owner, assignee and due date that is today or later; configure active automation user.');
 if($automatic&&!banka_tms_app_is_admin_user($users[$actor]))throw new RuntimeException('Automation user must be an admin.');
 $email=aet_row('emails',$c->email_id);if(!$email)throw new RuntimeException('Email missing.');
 $source='aet-'.hash('sha256',$email->message_key.'|'.$c->candidate_no);$source=substr($source,0,64);$tasks=$wpdb->prefix.'banka_tms_tasks';$analysis=aet_table('analysis');$links=aet_table('task_links');
 $project=banka_tms_normalize_selected_project($projects[$pid]->project_name.($projects[$pid]->address?' ('.$projects[$pid]->address.')':''));$now=aet_now();
 $wpdb->query('START TRANSACTION');try{
 $locked=$wpdb->get_row($wpdb->prepare("SELECT * FROM $analysis WHERE id=%d FOR UPDATE",$candidate_id));if(!$locked||$locked->state!=='Pending Review')throw new RuntimeException('Candidate already handled.');
 $task_id=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $tasks WHERE source_task_id=%s",$source));
 if(!$task_id){$data=['title'=>$title,'description'=>substr(sanitize_textarea_field($p['notes']??'')."\n\nEmail: ".$email->subject."\nFrom: ".$email->sender,0,60000),'remarks'=>'','status'=>'Not Yet Started','assignee_id'=>$assignee,'owner_id'=>$owner,'category_name'=>$category,'priority_name'=>$priority,'due_date'=>$date,'project_name'=>$project,'created_by'=>$actor,'created_at'=>$now,'updated_at'=>$now,'billable'=>(int)!empty($p['billable']),'source_task_id'=>$source];
 if(!$wpdb->insert($tasks,$data))throw new RuntimeException('Core task insert failed.');$task_id=(int)$wpdb->insert_id;
 $files=$wpdb->get_results($wpdb->prepare("SELECT filename,mime,bytes,contents FROM ".aet_table('attachments')." WHERE email_id=%d ORDER BY id LIMIT 5",$email->id),ARRAY_A);
 foreach($files as $file){$file['task_id']=$task_id;$file['activity_id']=0;if(!$wpdb->insert(banka_tms_task_attachment_table(),$file))throw new RuntimeException('Task attachment copy failed.');}
 if(!banka_tms_insert_action_log(['task_id'=>$task_id,'task_title'=>$title,'action_name'=>'Created','remarks'=>'Created from email.','owner_names'=>$users[$owner]->display_name,'assignee_names'=>$users[$assignee]->display_name,'project_name'=>$project,'created_at'=>$now],false))throw new RuntimeException('Core activity log failed.');
 }
 if(!$wpdb->insert($links,['analysis_id'=>$candidate_id,'email_id'=>$email->id,'task_id'=>$task_id,'created_at'=>$now]))throw new RuntimeException('Task mapping failed.');
 if($wpdb->update($analysis,['state'=>'Created','payload'=>wp_json_encode($p)],['id'=>$candidate_id])!==1)throw new RuntimeException('Candidate update failed.');
 $remaining=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $analysis WHERE email_id=%d AND state='Pending Review'",$email->id));if(!$remaining)$wpdb->update(aet_table('emails'),['state'=>'Processed'],['id'=>$email->id]);
 if($wpdb->query('COMMIT')===false)throw new RuntimeException('Task commit failed.');
 }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
 aet_log($email->id,'Task Created','Task #'.$task_id);
 if(function_exists('banka_tms_notify_new_task')){try{$result=banka_tms_notify_new_task($task_id);aet_log($email->id,'Notification attempted','See ArchTMS Notification Log.');}catch(Throwable $e){aet_log($email->id,'Notification failed','Task retained; check notification settings.');}}
 return $task_id;
}
