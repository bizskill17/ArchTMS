<?php
if(!defined('ABSPATH'))exit;
function aet_table($name){global $wpdb;return $wpdb->prefix.'archtms_et_'.$name;}
function aet_install(){global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$charset=$wpdb->get_charset_collate();
$schemas=[
'accounts'=>"name varchar(190) NOT NULL, provider varchar(20) NOT NULL DEFAULT 'webhook', active tinyint NOT NULL DEFAULT 1, secret_hash char(64) NOT NULL DEFAULT ''",
'emails'=>"account_id bigint unsigned NOT NULL, message_key char(64) NOT NULL, thread_key varchar(190) NOT NULL DEFAULT '', sender varchar(255) NOT NULL, subject varchar(255) NOT NULL, body longtext NOT NULL, received_at datetime NOT NULL, state varchar(24) NOT NULL DEFAULT 'Queued', error_text text NULL, UNIQUE KEY message_key (message_key), KEY state (state)",
'analysis'=>"email_id bigint unsigned NOT NULL, candidate_no int unsigned NOT NULL, payload longtext NOT NULL, state varchar(24) NOT NULL DEFAULT 'Pending Review', UNIQUE KEY candidate (email_id,candidate_no), KEY state (state)",
'task_links'=>"analysis_id bigint unsigned NOT NULL, email_id bigint unsigned NOT NULL, task_id bigint unsigned NOT NULL, created_at datetime NOT NULL, UNIQUE KEY analysis_id (analysis_id), UNIQUE KEY task_id (task_id)",
'rules'=>"project_id bigint unsigned NOT NULL, category varchar(150) NOT NULL DEFAULT '', owner_id bigint unsigned NOT NULL, assignee_id bigint unsigned NOT NULL, UNIQUE KEY rule_match (project_id,category)",
'project_aliases'=>"project_id bigint unsigned NOT NULL, alias varchar(190) NOT NULL, UNIQUE KEY alias (alias)",
'attachments'=>"email_id bigint unsigned NOT NULL, filename varchar(255) NOT NULL, mime varchar(50) NOT NULL, bytes int unsigned NOT NULL, contents longtext NOT NULL, KEY email_id (email_id)",
'logs'=>"email_id bigint unsigned NOT NULL DEFAULT 0, event varchar(60) NOT NULL, detail text NULL, created_at datetime NOT NULL, KEY email_id (email_id)"
];foreach($schemas as $name=>$cols){$table=aet_table($name);$cols=str_replace(', ' ,",\n",$cols); // do not split composite indexes
$cols=str_replace("(email_id,\ncandidate_no)","(email_id,candidate_no)",$cols);
$cols=str_replace("(project_id,\ncategory)","(project_id,category)",$cols);
dbDelta("CREATE TABLE $table (\nid bigint unsigned NOT NULL AUTO_INCREMENT,\n$cols,\nPRIMARY KEY  (id)\n) ENGINE=InnoDB $charset;");
if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))!==$table)throw new RuntimeException('Email to Task storage setup failed: '.$name);}
add_option('aet_config',['mode'=>'manual','model'=>'gemini-2.5-flash','days'=>3,'billable'=>0,'actor'=>0,'interval'=>5,'allowed'=>'','blocked'=>'']);}
function aet_storage_upgrade(){
 global $wpdb;if(get_option('aet_schema_version')==='1.0.4')return;
 aet_install();
 // dbDelta alone does not upgrade existing table encodings. Gmail may contain emoji.
 $tables=['emails','attachments','analysis','logs'];
 foreach($tables as $name){
  $table=aet_table($name);
  $row=$wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS LIKE %s',$wpdb->esc_like($table)));
  if(!$row)throw new RuntimeException('Email storage table missing: '.$name);
  if(strpos((string)$row->Collation,'utf8mb4_')!==0){
   if($wpdb->query("ALTER TABLE ".$table." CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")===false)throw new RuntimeException('Email storage encoding upgrade failed: '.$name);
  }
 }
 update_option('aet_schema_version','1.0.4',false);
}
function aet_clean_text($value,$limit){
 $value=wp_check_invalid_utf8((string)$value,true);
 if(function_exists('mb_strcut'))return mb_strcut($value,0,$limit,'UTF-8');
 $value=substr($value,0,$limit);while($value!==''&&!preg_match('//u',$value))$value=substr($value,0,-1);return $value;
}
function aet_storage_error($operation){
 global $wpdb;$error=(string)$wpdb->last_error;
 // Avoid copying SQL, email content or credentials into logs and REST responses.
 $kind='database rejected the record';
 if(preg_match('/incorrect string value|invalid utf|character set/i',$error))$kind='unsupported character encoding';
 elseif(preg_match('/data too long/i',$error))$kind='field length exceeded';
 elseif(preg_match('/unknown column|doesn.t exist|no such table/i',$error))$kind='database schema mismatch';
 elseif(preg_match('/packet|server has gone away/i',$error))$kind='database packet or connection limit';
 elseif(preg_match('/denied|permission/i',$error))$kind='database permissions';
 elseif(preg_match('/duplicate/i',$error))$kind='duplicate key';
 return new RuntimeException($operation.': '.$kind.'.');
}
function aet_cfg(){return wp_parse_args(get_option('aet_config',[]),['mode'=>'manual','model'=>'gemini-2.5-flash','days'=>3,'billable'=>0,'actor'=>0,'interval'=>5,'allowed'=>'','blocked'=>'']);}
function aet_html_storage_upgrade(){
 global $wpdb;if(get_option('aet_html_schema_version')==='1')return;
 require_once ABSPATH.'wp-admin/includes/upgrade.php';$table=aet_table('email_html');$charset=$wpdb->get_charset_collate();
 dbDelta("CREATE TABLE $table (
id bigint unsigned NOT NULL AUTO_INCREMENT,
email_id bigint unsigned NOT NULL,
html longtext NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY email_id (email_id)
) ENGINE=InnoDB $charset;");
 if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))!==$table)throw new RuntimeException('Unable to initialize email formatting storage.');
 update_option('aet_html_schema_version','1',false);
}
function aet_safe_email_html($html){
 $allowed=['p'=>[],'br'=>[],'div'=>[],'span'=>[],'strong'=>[],'b'=>[],'em'=>[],'i'=>[],'u'=>[],'s'=>[],'blockquote'=>[],'ul'=>[],'ol'=>[],'li'=>[],'h1'=>[],'h2'=>[],'h3'=>[],'h4'=>[],'hr'=>[],'table'=>[],'thead'=>[],'tbody'=>[],'tr'=>[],'td'=>['colspan'=>true,'rowspan'=>true],'th'=>['colspan'=>true,'rowspan'=>true],'a'=>['href'=>true,'title'=>true]];
 return wp_kses((string)$html,$allowed,['http','https','mailto']);
}
function aet_retry_option($id){return 'aet_retry_state_'.(int)$id;}
function aet_retry_migrate(){
 global $wpdb;if(get_option('aet_retry_state_migrated_v1'))return true;
 $logs=aet_table('logs');$rows=$wpdb->get_results("SELECT email_id, SUM(event='Automatic retry') AS attempts, MAX(CASE WHEN event IN ('Failed','Automatic retry') THEN created_at END) AS last_at FROM $logs WHERE email_id>0 AND event IN ('Failed','Automatic retry') GROUP BY email_id");
 if($wpdb->last_error)return false;
 foreach($rows as $row){$id=(int)$row->email_id;if(get_option(aet_retry_option($id),null)!==null)continue;$at=0;if($row->last_at){try{$at=(new DateTimeImmutable($row->last_at,new DateTimeZone('Asia/Kolkata')))->getTimestamp();}catch(Throwable $e){$at=time();}}add_option(aet_retry_option($id),['attempts'=>(int)$row->attempts,'last_at'=>$at],'','no');}
 update_option('aet_retry_state_migrated_v1',1,false);return true;
}
function aet_prune_logs(){global $wpdb;$table=aet_table('logs');$cutoff=$wpdb->get_var("SELECT id FROM $table ORDER BY id DESC LIMIT 1 OFFSET 19");if($cutoff)$wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id < %d",$cutoff));}
function aet_log($id,$event,$detail=''){
 global $wpdb;if(!aet_retry_migrate())return;
 if((int)$id>0&&$event==='Failed'){$state=get_option(aet_retry_option($id),['attempts'=>0,'last_at'=>0]);if(!is_array($state))$state=['attempts'=>0];$state['last_at']=time();update_option(aet_retry_option($id),$state,false);}
 $wpdb->insert(aet_table('logs'),['email_id'=>(int)$id,'event'=>sanitize_text_field($event),'detail'=>substr(sanitize_textarea_field($detail),0,2000),'created_at'=>aet_now()]);aet_prune_logs();
}

function aet_row($table,$id){global $wpdb;return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.aet_table($table).' WHERE id=%d',$id));}
function aet_users(){ $out=[];foreach(banka_tms_app_get_users() as $u)if(!empty($u->active))$out[(int)$u->ID]=$u;return $out;}
function aet_projects(){global $wpdb;return $wpdb->get_results("SELECT id,project_name,project_code,client_name,address FROM {$wpdb->prefix}banka_tms_projects ORDER BY project_name",OBJECT_K);}
function aet_categories(){global $wpdb;return $wpdb->get_col("SELECT name FROM {$wpdb->prefix}banka_tms_categories ORDER BY name");}
function aet_encrypt($value){if(!function_exists('openssl_encrypt'))throw new RuntimeException('OpenSSL is required.');$iv=random_bytes(12);$tag='';$data=openssl_encrypt($value,'aes-256-gcm',hash('sha256',wp_salt('auth').'aet',true),OPENSSL_RAW_DATA,$iv,$tag);if($data===false)throw new RuntimeException('Encryption failed.');return base64_encode($iv.$tag.$data);}
function aet_key(){if(defined('ARCHTMS_ET_GEMINI_KEY'))return ARCHTMS_ET_GEMINI_KEY;$raw=base64_decode((string)get_option('aet_gemini_secret',''),true);if(!$raw||strlen($raw)<29)return '';return openssl_decrypt(substr($raw,28),'aes-256-gcm',hash('sha256',wp_salt('auth').'aet',true),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16))?:'';}
