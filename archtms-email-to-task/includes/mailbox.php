<?php
if(!defined('ABSPATH'))exit;
function aet_mailbox(){return wp_parse_args(get_option('aet_mailbox',[]),['email'=>'','provider'=>'gmail','host'=>'','interval'=>5,'auto'=>0,'account_id'=>0,'secret'=>'','start'=>0,'from_date'=>'']);}
function aet_mailbox_today(){return (new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');}
function aet_mailbox_date_start($date){
 if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))||$date>aet_mailbox_today())throw new RuntimeException('Select a valid From Date, not later than today (IST).');
 return (new DateTimeImmutable($date.' 00:00:00',new DateTimeZone('Asia/Kolkata')))->getTimestamp();
}
function aet_mailbox_password($m){$raw=base64_decode((string)$m['secret'],true);if(!$raw||strlen($raw)<29||!function_exists('openssl_decrypt'))return '';return openssl_decrypt(substr($raw,28),'aes-256-gcm',hash('sha256',wp_salt('auth').'aet',true),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16))?:'';}
function aet_mailbox_fresh_option($key,$default=false){wp_cache_delete($key,'options');return get_option($key,$default);}
function aet_mailbox_stop(){
 $m=aet_mailbox();$m['auto']=0;update_option('aet_mailbox',$m,false);update_option('aet_mailbox_stop_requested',1,false);
 $lock=aet_mailbox_fresh_option('aet_mailbox_lock');$started=(int)explode(':',(string)$lock)[0];
 if($lock&&$started>0&&time()-$started>1800){delete_option('aet_mailbox_lock');update_option('aet_mailbox_status',['ok'=>true,'message'=>'Automatic fetch paused; an old fetch lock was cleared.','at'=>aet_now()],false);}
 elseif($lock)update_option('aet_mailbox_status',['ok'=>true,'message'=>'Automatic fetch paused. Stopping the current fetch; wait briefly before saving.','at'=>aet_now()],false);
 else update_option('aet_mailbox_status',['ok'=>true,'message'=>'Automatic fetch paused. You can edit settings.','at'=>aet_now()],false);
}
function aet_mailbox_cancelled($token){return (string)aet_mailbox_fresh_option('aet_mailbox_lock')!==(string)$token || (bool)aet_mailbox_fresh_option('aet_mailbox_stop_requested');}
function aet_mailbox_save(){
 global $wpdb;$old=aet_mailbox();$email=strtolower(sanitize_email(wp_unslash($_POST['mailbox_email']??'')));$provider=sanitize_key($_POST['mailbox_provider']??'gmail');$password=trim((string)wp_unslash($_POST['mailbox_password']??''));
 if(!is_email($email)||!in_array($provider,['gmail','outlook','imap','webhook'],true))throw new RuntimeException('Enter a valid mailbox and provider.');
 $host=$provider==='gmail'?'imap.gmail.com':($provider==='outlook'?'outlook.office365.com':strtolower(trim(sanitize_text_field($_POST['mailbox_host']??''))));
 if($provider==='webhook')$host='';
 if($provider!=='webhook'&&!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',$host))throw new RuntimeException('Enter a valid IMAP server hostname.');
 $changed=$email!==$old['email']||$provider!==$old['provider']||$host!==$old['host'];
 $from_date=sanitize_text_field(wp_unslash($_POST['mailbox_from_date']??aet_mailbox_today()));
 $start=aet_mailbox_date_start($from_date);
 $date_changed=$start!==(int)$old['start'];
 if(aet_mailbox_fresh_option('aet_mailbox_lock'))throw new RuntimeException('Mailbox fetch is running or stopping. Save the settings again after it completes.');
 $secret=$changed?'':$old['secret'];if($password!=='')$secret=aet_encrypt($password);
 if($provider==='webhook'&&$password!==''&&strlen($password)<32)throw new RuntimeException('Webhook token must contain at least 32 random characters.');
 $auto=!empty($_POST['mailbox_auto'])?1:0;if($provider!=='webhook'&&$auto&&!$secret)throw new RuntimeException('Save mailbox credentials before enabling fetching.');
 if($provider==='webhook'&&!$secret)throw new RuntimeException('Enter a random webhook token.');
 $table=aet_table('accounts');$id=(int)$old['account_id'];
 if(!$id||$changed||!aet_row('accounts',$id)){
 if(!$wpdb->insert($table,['name'=>$email,'provider'=>$provider,'active'=>0,'secret_hash'=>$provider==='webhook'?hash('sha256',$password):'']))throw new RuntimeException('Mailbox save failed.');$id=(int)$wpdb->insert_id;
 }elseif($provider==='webhook'&&$password!==''){if($wpdb->update($table,['secret_hash'=>hash('sha256',$password)],['id'=>$id])===false)throw new RuntimeException('Token update failed.');}
 if($wpdb->query("UPDATE $table SET active=0")===false||$wpdb->update($table,['active'=>1],['id'=>$id])===false)throw new RuntimeException('Unable to activate selected mailbox.');
 update_option('aet_mailbox',['email'=>$email,'provider'=>$provider,'host'=>$host,'interval'=>max(5,min(1440,absint($_POST['mailbox_interval']??5))),'auto'=>$auto,'account_id'=>$id,'secret'=>$secret,'start'=>$start,'from_date'=>$from_date],false);
 delete_option('aet_mailbox_stop_requested');
 if($changed||$password!=='')delete_option('aet_mailbox_status');
 if($changed||$date_changed){delete_option('aet_mailbox_last_fetch');delete_option('aet_mailbox_cursor');}
}
function aet_mailbox_open($m){
 if(!function_exists('imap_open'))throw new RuntimeException('PHP IMAP extension is not enabled on this server. Enable it in Hostinger or use the secure webhook provider.');
 if(!$m['email']||!$m['account_id']||$m['provider']==='webhook')throw new RuntimeException('Save a direct IMAP mailbox first.');
 $pass=aet_mailbox_password($m);if(!$pass)throw new RuntimeException('Save the mailbox app password first.');
 $host=$m['host'];if(!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',$host))throw new RuntimeException('Invalid mail hostname.');
 $ips=gethostbynamel($host);if(!$ips)throw new RuntimeException('Mail server DNS lookup failed.');
 foreach($ips as $ip)if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))throw new RuntimeException('Mail server must use public IP addresses.');
 imap_timeout(IMAP_OPENTIMEOUT,15);imap_timeout(IMAP_READTIMEOUT,20);
 $conn=@imap_open('{'.$host.':993/imap/ssl/validate-cert}INBOX',$m['email'],$pass,OP_READONLY,1,['DISABLE_AUTHENTICATOR'=>'GSSAPI']);
 if(!$conn){imap_errors();throw new RuntimeException('Mailbox authentication failed. Check app password, IMAP access and provider authentication policy.');}
 return $conn;
}
function aet_mailbox_test(){
 $m=aet_mailbox();if($m['provider']==='webhook')throw new RuntimeException('Webhook connection is verified when a trusted forwarding agent successfully delivers an email.');
 try{$conn=aet_mailbox_open($m);imap_close($conn);update_option('aet_mailbox_status',['ok'=>true,'message'=>'Connection successful','at'=>aet_now()],false);}
 catch(Throwable $e){update_option('aet_mailbox_status',['ok'=>false,'message'=>$e->getMessage(),'at'=>aet_now()],false);throw $e;}
}
function aet_mailbox_text($v){return function_exists('iconv_mime_decode')?(iconv_mime_decode((string)$v,ICONV_MIME_DECODE_CONTINUE_ON_ERROR,'UTF-8')?:$v):$v;}
function aet_mailbox_decode($raw,$enc){if((int)$enc===3)return base64_decode($raw,true);if((int)$enc===4)return quoted_printable_decode($raw);return $raw;}
function aet_mailbox_parts($conn,$uid,$part,$num,&$plain,&$html,&$files){
 if(!empty($part->parts)){foreach($part->parts as $i=>$child)aet_mailbox_parts($conn,$uid,$child,$num===''?(string)($i+1):$num.'.'.($i+1),$plain,$html,$files);return;}
 $name='';$charset='UTF-8';foreach(array_merge((array)($part->parameters??[]),(array)($part->dparameters??[])) as $v){$k=strtolower($v->attribute??'');if(in_array($k,['name','filename'],true))$name=aet_mailbox_text($v->value);if($k==='charset')$charset=$v->value;}
 $type=(int)($part->type??0);$sub=strtolower($part->subtype??'');$size=(int)($part->bytes??0);
 if($name){if(count($files)>=5||$size>7*1024*1024||!preg_match('/\.(pdf|jpe?g|png|webp|gif)$/i',$name))return;}
 elseif($type!==0||!in_array($sub,['plain','html'],true)||$size>1000000)return;
 $raw=$num===''?imap_body($conn,$uid,FT_UID|FT_PEEK):imap_fetchbody($conn,$uid,$num,FT_UID|FT_PEEK);if($raw===false)return;$raw=aet_mailbox_decode($raw,$part->encoding??0);if($raw===false)return;
 if($name){if(strlen($raw)<=5*1024*1024&&strlen($raw)>0)$files[]=['filename'=>$name,'base64'=>base64_encode($raw)];return;}
 if(strcasecmp($charset,'UTF-8')!==0&&function_exists('iconv')){$converted=@iconv($charset,'UTF-8//IGNORE',$raw);if($converted!==false)$raw=$converted;}
 if($sub==='html')$html.="\n".$raw;else $plain.="\n".$raw;
}
function aet_mailbox_fetch(){
 $token=time().':'.wp_generate_uuid4();if(!add_option('aet_mailbox_lock',$token,'','no'))throw new RuntimeException('Mailbox fetch already running.');
 $m=aet_mailbox();
 $conn=null;$count=0;$stopped=false;try{
 aet_storage_upgrade();
 $conn=aet_mailbox_open($m);$status=imap_status($conn,'{'.$m['host'].':993/imap/ssl/validate-cert}INBOX',SA_UIDVALIDITY|SA_UIDNEXT);if(!$status||empty($status->uidvalidity))throw new RuntimeException('Unable to read mailbox state.');
 $cursor=get_option('aet_mailbox_cursor',[]);$validity=(int)$status->uidvalidity;
 if((int)($cursor['validity']??0)!==$validity||(int)($cursor['start']??0)!==(int)$m['start']||(int)($cursor['account_id']??0)!==(int)$m['account_id'])$cursor=['validity'=>$validity,'uid'=>0,'start'=>(int)$m['start'],'account_id'=>(int)$m['account_id']];
 $uids=imap_search($conn,'SINCE "'.gmdate('d-M-Y',(int)$m['start']-86400).'"',SE_UID)?:[];sort($uids,SORT_NUMERIC);
 foreach($uids as $uid){if(aet_mailbox_cancelled($token)){$stopped=true;break;}if($uid<=(int)$cursor['uid'])continue;if($count>=20)break;
 $over=imap_fetch_overview($conn,(string)$uid,FT_UID);$o=$over[0]??null;if(!$o)throw new RuntimeException('Could not read message metadata.');
 $received=(int)($o->udate??0);if($received&&$received<(int)$m['start']){$cursor['uid']=$uid;update_option('aet_mailbox_cursor',$cursor,false);continue;}
 global $wpdb;$message_key=hash('sha256',(int)$m['account_id'].'|imap:'.$validity.':'.$uid);
 if($wpdb->get_var($wpdb->prepare("SELECT id FROM ".aet_table('emails')." WHERE message_key=%s",$message_key))){$cursor['uid']=$uid;update_option('aet_mailbox_cursor',$cursor,false);continue;}
 $from=imap_rfc822_parse_adrlist($o->from??'','');$sender=isset($from[0]->mailbox,$from[0]->host)?$from[0]->mailbox.'@'.$from[0]->host:'';
 if(!is_email($sender)){aet_log(0,'Mailbox skipped','Invalid sender for UID '.$uid);$cursor['uid']=$uid;update_option('aet_mailbox_cursor',$cursor,false);continue;}
 $structure=imap_fetchstructure($conn,$uid,FT_UID);if(!$structure)throw new RuntimeException('Unable to read message body.');
 $plain='';$html='';$files=[];aet_mailbox_parts($conn,$uid,$structure,'',$plain,$html,$files);
 if(aet_mailbox_cancelled($token)){$stopped=true;break;}
 try{aet_ingest((int)$m['account_id'],['message_id'=>'imap:'.$validity.':'.$uid,'from'=>$sender,'subject'=>aet_mailbox_text($o->subject??''),'body'=>trim($plain)!==''?$plain:html_entity_decode(wp_strip_all_tags($html),ENT_QUOTES,'UTF-8'),'body_html'=>$html,'received_at'=>gmdate('c',$received?:time()),'attachments'=>$files]);}catch(Throwable $e){throw new RuntimeException('Email UID '.(int)$uid.': '.$e->getMessage());}
 $count++;if(aet_mailbox_cancelled($token)){$stopped=true;break;}
 $cursor['uid']=$uid;update_option('aet_mailbox_cursor',$cursor,false);
 }
 if(aet_mailbox_cancelled($token))$stopped=true;update_option('aet_mailbox_last_fetch',time(),false);update_option('aet_mailbox_status',['ok'=>true,'message'=>($stopped?'Fetch stopped: ':'Fetch completed: ').$count.' emails','at'=>aet_now()],false);aet_log(0,$stopped?'Mailbox stopped':'Mailbox fetch',$count.' emails imported');
 }catch(Throwable $e){update_option('aet_mailbox_status',['ok'=>false,'message'=>$e->getMessage(),'at'=>aet_now()],false);aet_log(0,'Mailbox fetch failed',$e->getMessage());throw $e;}finally{if($conn)imap_close($conn);if((string)aet_mailbox_fresh_option('aet_mailbox_lock')===(string)$token)delete_option('aet_mailbox_lock');}
}
function aet_mailbox_cron(){$m=aet_mailbox();if(!$m['auto']||!$m['account_id']||$m['provider']==='webhook')return;if(time()-(int)get_option('aet_mailbox_last_fetch',0)<$m['interval']*60)return;update_option('aet_mailbox_last_fetch',time(),false);try{aet_mailbox_fetch();}catch(Throwable $e){}}
function aet_mailbox_screen(){
 $m=aet_mailbox();$status=get_option('aet_mailbox_status',[]);?>
 <details open><summary>Email Account Configuration</summary><?php aet_form('mailbox_save');?><div class="fields">
 <?php aet_input('Email Address','mailbox_email',$m['email'],'email');?>
 <label>Email Provider<?php aet_select('mailbox_provider',['gmail'=>'Gmail / Google Workspace','outlook'=>'Outlook (IMAP where permitted)','imap'=>'Other IMAP','webhook'=>'Secure Webhook / External Agent'],$m['provider']);?></label>
 <?php aet_input('IMAP hostname (Other IMAP only)','mailbox_host',$m['host']);?><label>App password / webhook token (blank retains existing)<input type="password" name="mailbox_password" value="" autocomplete="new-password"><small><?php echo aet_mailbox_password($m)?'Credential saved':'No credential saved';?></small></label>
 <label>From Date (IST)<input type="date" name="mailbox_from_date" value="<?php echo esc_attr($m['from_date']?:aet_mailbox_today());?>" max="<?php echo esc_attr(aet_mailbox_today());?>" required></label>
 <?php aet_input('Fetch Interval (Minutes)','mailbox_interval',$m['interval'],'number');?>
 <label>Auto Fetch Active<input type="checkbox" name="mailbox_auto" value="1" <?php checked($m['auto']);?>></label></div>
 <p><a href="https://support.google.com/accounts/answer/185833" target="_blank" rel="noopener noreferrer">How to create a Google App Password</a> &nbsp; | &nbsp; <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer">Create App Password</a><br><strong>App Name:</strong> ArchTMS Email to Task</p>
 <button>Save Email Settings</button></form>
 <?php aet_button('mailbox_stop',0,'Stop Auto Fetch / Stop Current Fetch');?>
 <p><strong>Connection Status:</strong> <?php echo esc_html($status['message']??'Not tested');?> <?php echo esc_html($status['at']??'');?> IST</p>
 <?php if($m['account_id']&&$m['provider']!=='webhook'){aet_button('mailbox_test',0,'Test Connection');aet_button('mailbox_fetch',0,'Fetch Now');}
 if($m['provider']==='webhook'):?><p>Endpoint: <code><?php echo esc_html(rest_url('archtms-email-to-task/v1/ingest'));?></code></p><p>Account ID: <?php echo (int)$m['account_id'];?>. Use X-AET-Account and X-AET-Token headers and include the configured email in the JSON mailbox field.</p><?php endif;?>
 </details><?php
}
