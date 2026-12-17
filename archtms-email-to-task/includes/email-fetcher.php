<?php
if(!defined('ABSPATH'))exit;
add_action('rest_api_init',function(){register_rest_route('archtms-email-to-task/v1','/ingest',['methods'=>'POST','permission_callback'=>'aet_webhook_auth','callback'=>'aet_webhook']);});
function aet_webhook_auth($request){
 if(!aet_ready())return new WP_Error('unavailable','ArchTMS unavailable',['status'=>503]);
 $id=absint($request->get_header('x-aet-account'));$token=(string)$request->get_header('x-aet-token');$account=aet_row('accounts',$id);
 if($id!==(int)aet_mailbox()['account_id']||aet_mailbox()['provider']!=='webhook'||!$account||!$account->active||strlen($token)<32||!hash_equals($account->secret_hash,hash('sha256',$token)))return new WP_Error('forbidden','Invalid account credentials',['status'=>403]);
 return true;
}
function aet_webhook($request){
 try{if(strlen($request->get_body())>37000000)throw new RuntimeException('Payload too large.');
 $data=$request->get_json_params();if(!is_array($data))throw new RuntimeException('Invalid JSON.');
 if(strcasecmp((string)($data['mailbox']??''),aet_mailbox()['email'])!==0)throw new RuntimeException('Payload mailbox does not match configured email.');
 $id=aet_ingest(absint($request->get_header('x-aet-account')),$data);
 return rest_ensure_response(['email_id'=>$id,'accepted'=>true]);}
 catch(Throwable $e){return new WP_Error('invalid_email',$e->getMessage(),['status'=>400]);}
}
function aet_is_otp($subject,$body=''){
 $subject=wp_strip_all_tags((string)$subject);
 $body=substr(wp_strip_all_tags((string)$body),0,12000);
 $phrase='\b(?:OTP|one[\s-]*time[\s-]*(?:password|passcode|code|pin)|verification[\s-]*(?:code|passcode)|(?:login|sign[\s-]*in|security|authentication)[\s-]*(?:code|passcode))\b';
 if(preg_match('/'.$phrase.'/i',$subject)&& (preg_match('/\b\d{4,8}\b/',$subject.' '.$body)||preg_match('/\b(?:your|use|enter|valid|expires|verification code|one.time password)\b/i',$subject.' '.$body)))return true;
 return (bool)preg_match('/'.$phrase.'\s*(?:is|:|=|-)?\s*\d{4,8}\b/i',$body);
}
function aet_ingest($account,$data){
 global $wpdb;$a=aet_row('accounts',$account);if($account!==(int)aet_mailbox()['account_id']||!$a||!$a->active)throw new RuntimeException('Configured active mailbox required.');
 $mid=trim((string)($data['message_id']??''));$sender=sanitize_email($data['from']??'');if(!$mid||strlen($mid)>500||!is_email($sender))throw new RuntimeException('Message ID and sender required.');
 $key=hash('sha256',$account.'|'.$mid);$table=aet_table('emails');
 $old=$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE message_key=%s",$key));if($old)return (int)$old;
 $cfg=aet_cfg();$state='Queued';$matches=function($list)use($sender){foreach(preg_split('/[\s,;]+/',strtolower($list),-1,PREG_SPLIT_NO_EMPTY) as $v)if($v===strtolower($sender)||($v[0]==='@'&&substr(strtolower($sender),-strlen($v))===$v))return true;return false;};
 if($matches($cfg['blocked'])||($cfg['allowed']!==''&&!$matches($cfg['allowed'])))$state='Ignored';
 if(aet_is_otp($data['subject']??'',$data['body']??'')){
  $state='OTP Ignored';
  $data['subject']='OTP / verification email';
  $data['body']='';$data['body_html']='';$data['attachments']=[];
 }
 $files=[];foreach((array)($data['attachments']??[]) as $f){if(count($files)>=5)throw new RuntimeException('Maximum 5 attachments.');$name=sanitize_file_name($f['filename']??'');$bytes=base64_decode((string)($f['base64']??''),true);if(!$name||$bytes===false||strlen($bytes)<1||strlen($bytes)>5*1024*1024)throw new RuntimeException('Invalid attachment size.');$ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));$mime='';if($ext==='pdf'&&substr($bytes,0,5)==='%PDF-')$mime='application/pdf';else{$image=@getimagesizefromstring($bytes);$allowed=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp'];if(isset($allowed[$ext])&&($image['mime']??'')===$allowed[$ext])$mime=$allowed[$ext];}if(!$mime)throw new RuntimeException('Unsupported attachment type.');$files[]=['filename'=>$name,'mime'=>$mime,'bytes'=>strlen($bytes),'contents'=>base64_encode($bytes)];}
 $received=aet_now();if(!empty($data['received_at'])){try{$received=(new DateTimeImmutable($data['received_at']))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('Y-m-d H:i:s');}catch(Throwable $e){}}
 aet_storage_upgrade();aet_html_storage_upgrade();
 $wpdb->query('START TRANSACTION');try{
 if(!$wpdb->insert($table,['account_id'=>$account,'message_key'=>$key,'thread_key'=>aet_clean_text(sanitize_text_field($data['thread_id']??''),190),'sender'=>aet_clean_text($sender,255),'subject'=>aet_clean_text(sanitize_text_field($data['subject']??''),255),'body'=>aet_clean_text(wp_strip_all_tags((string)($data['body']??'')),100000),'received_at'=>$received,'state'=>$state]))throw aet_storage_error('Email insert failed');
 $id=(int)$wpdb->insert_id;$html=aet_clean_text((string)($data['body_html']??''),500000);if($html!==''&&!$wpdb->insert(aet_table('email_html'),['email_id'=>$id,'html'=>$html]))throw aet_storage_error('Email formatting save failed');foreach($files as $f){$f['email_id']=$id;if(!$wpdb->insert(aet_table('attachments'),$f))throw aet_storage_error('Attachment save failed');}
 if($wpdb->query('COMMIT')===false)throw new RuntimeException('Commit failed.');
 }catch(Throwable $e){$wpdb->query('ROLLBACK');$old=$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE message_key=%s",$key));if($old)return (int)$old;throw $e;}
 aet_log($id,'Ingested',$state);return $id;
}
