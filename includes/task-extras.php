<?php
if (!defined('ABSPATH')) exit;

function banka_tms_task_extra_columns() {
    return array('due_time'=>'TIME NULL','billable'=>'TINYINT(1) NOT NULL DEFAULT 0','billing_status'=>"VARCHAR(30) NOT NULL DEFAULT ''",'billing_invoice_no'=>"VARCHAR(100) NOT NULL DEFAULT ''",'billing_updated_by'=>'BIGINT UNSIGNED NULL','billing_updated_at'=>'DATETIME NULL');
}
function banka_tms_task_attachment_table() {
    global $wpdb; return $wpdb->prefix.'banka_tms_task_attachments';
}
function banka_tms_task_extra_values($old=null) {
    $time=isset($_POST['due_time'])?sanitize_text_field(wp_unslash($_POST['due_time'])):substr((string)($old->due_time??''),0,5);
    if($time!==''&&!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time))wp_send_json_error(array('message'=>'Please enter a valid time.'),422);
    $billable=isset($_POST['billable'])?sanitize_text_field(wp_unslash($_POST['billable'])):(string)($old->billable??0);
    if(!in_array($billable,array('0','1'),true))wp_send_json_error(array('message'=>'Invalid Billable value.'),422);
    return array('due_time'=>$time===''?null:$time.':00','billable'=>(int)$billable);
}
function banka_tms_task_attachment_map($ids) {
    global $wpdb; $table=banka_tms_task_attachment_table();$map=array();
    $ids=array_values(array_unique(array_filter(array_map('absint',$ids))));
    foreach(array_chunk($ids,300) as $chunk){
        $placeholders=implode(',',array_fill(0,count($chunk),'%d'));
        $rows=$wpdb->get_results($wpdb->prepare("SELECT id,task_id,filename,mime FROM {$table} WHERE activity_id=0 AND task_id IN ({$placeholders}) ORDER BY id",$chunk),ARRAY_A);
        foreach((array)$rows as $row)$map[(int)$row['task_id']][]=$row;
    }
    return $map;
}
function banka_tms_task_attachment_url($id,$preview=false) {
    $args=array('action'=>'banka_tms_task_attachment_download','attachment_id'=>(int)$id);
    if($preview)$args['preview']='1';
    return add_query_arg($args,admin_url('admin-ajax.php'));
}
function banka_tms_task_attachment_meta($id) {
    global $wpdb; $t=banka_tms_task_attachment_table();
    return $wpdb->get_results($wpdb->prepare("SELECT id,filename,mime,bytes FROM {$t} WHERE task_id=%d AND activity_id=0 ORDER BY id",$id),ARRAY_A);
}
function banka_tms_task_prepare_attachments($id=0) {
    $existing=$id?banka_tms_task_attachment_meta($id):array();
    if(!is_array($existing))wp_send_json_error(array('message'=>'Unable to read existing attachments.'),500);
    $removed=array_values(array_unique(array_map('absint',(array)($_POST['remove_attachments']??array()))));
    $removed=array_values(array_intersect($removed,array_map('intval',array_column($existing,'id'))));
    $uploads=array(); $limit=min(5*1024*1024,wp_max_upload_size());
    foreach(array('task_pdfs','task_photos') as $field) {
        if(empty($_FILES[$field]))continue;
        $f=$_FILES[$field]; if(!is_array($f['name']))wp_send_json_error(array('message'=>'Invalid attachments.'),422);
        foreach($f['name'] as $i=>$filename) {
            $error=(int)($f['error'][$i]??UPLOAD_ERR_NO_FILE);if($error===UPLOAD_ERR_NO_FILE)continue;
            $tmp=$f['tmp_name'][$i]??'';$size=(int)($f['size'][$i]??0);
            if($error!==UPLOAD_ERR_OK||!is_uploaded_file($tmp)||$size<1||$size>$limit)wp_send_json_error(array('message'=>'Upload failed. Each file must be within the server limit (maximum 5 MB).'),422);
            $filename=sanitize_file_name($filename);$ext=strtolower(pathinfo($filename,PATHINFO_EXTENSION));$mime='';
            if($field==='task_pdfs'&&$ext==='pdf'&&file_get_contents($tmp,false,null,0,5)==='%PDF-')$mime='application/pdf';
            if($field==='task_photos'){$image=wp_get_image_mime($tmp);$allowed=array('jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif');if(isset($allowed[$ext])&&$image===$allowed[$ext])$mime=$image;}
            if(!$mime)wp_send_json_error(array('message'=>'Select valid PDF files or JPG, PNG, WEBP or GIF photos.'),422);
            $uploads[]=array('filename'=>$filename,'mime'=>$mime,'bytes'=>$size,'tmp'=>$tmp);
        }
    }
    if(count($existing)-count($removed)+count($uploads)>5)wp_send_json_error(array('message'=>'A maximum of 5 PDF/photo attachments per task is allowed.'),422);
    return array($uploads,$removed);
}
function banka_tms_task_write_attachments($id,$changes,$activity_id=0) {
    global $wpdb;$t=banka_tms_task_attachment_table();
    foreach($changes[1] as $remove)if($wpdb->delete($t,array('task_id'=>$id,'id'=>$remove,'activity_id'=>(int)$activity_id))===false)return false;
    foreach($changes[0] as $upload){$contents=file_get_contents($upload['tmp']);if($contents===false)return false;unset($upload['tmp']);$upload['task_id']=$id;$upload['activity_id']=(int)$activity_id;$upload['contents']=base64_encode($contents);if($wpdb->insert($t,$upload)===false)return false;}
    return true;
}
function banka_tms_attachments_by_activity_ids($ids) {
    global $wpdb;$table=banka_tms_task_attachment_table();$map=array();
    $ids=array_values(array_unique(array_filter(array_map('absint',$ids))));
    foreach(array_chunk($ids,300) as $chunk){
        $placeholders=implode(',',array_fill(0,count($chunk),'%d'));
        $rows=$wpdb->get_results($wpdb->prepare("SELECT id,activity_id,filename,mime FROM {$table} WHERE activity_id IN ({$placeholders}) ORDER BY id",$chunk),ARRAY_A);
        if(!is_array($rows))return null;
        foreach($rows as $row){$row['url']=banka_tms_task_attachment_url($row['id']);$map[(int)$row['activity_id']][]=$row;}
    }
    return $map;
}
function banka_tms_activity_attachment_map($task_id) {
    global $wpdb;$t=banka_tms_task_attachment_table();$map=array();
    $rows=$wpdb->get_results($wpdb->prepare("SELECT id,activity_id,filename,mime,bytes FROM {$t} WHERE task_id=%d AND activity_id>0 ORDER BY id",$task_id),ARRAY_A);
    if(!is_array($rows))return false;
    foreach($rows as $row){$row['url']=banka_tms_task_attachment_url($row['id']);$map[(int)$row['activity_id']][]=$row;}
    return $map;
}
function banka_tms_task_attachment_access($id) {
    global $wpdb;$user=banka_tms_app_current_user();$task=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}banka_tms_tasks WHERE id=%d",$id));
    return $user&&$task&&banka_tms_app_user_can_access_task($task,$user);
}
function banka_tms_task_attachment_list() {
    banka_tms_app_check_ajax_nonce();$id=absint($_POST['task_id']??0);
    if(!banka_tms_task_attachment_access($id))wp_send_json_error(array('message'=>'Access denied.'),403);
    $rows=banka_tms_task_attachment_meta($id);
    if(!is_array($rows))wp_send_json_error(array('message'=>'Unable to load attachments.'),500);
    foreach($rows as &$row)$row['url']=add_query_arg(array('action'=>'banka_tms_task_attachment_download','attachment_id'=>(int)$row['id']),admin_url('admin-ajax.php'));unset($row);
    wp_send_json_success($rows);
}
function banka_tms_task_attachment_download() {
    global $wpdb;$id=absint($_GET['attachment_id']??0);$t=banka_tms_task_attachment_table();
    $row=$wpdb->get_row($wpdb->prepare("SELECT task_id,filename,mime,bytes FROM {$t} WHERE id=%d",$id));
    if(!$row||!banka_tms_task_attachment_access((int)$row->task_id))wp_die('Access denied.','',array('response'=>403));
    $data=base64_decode((string)$wpdb->get_var($wpdb->prepare("SELECT contents FROM {$t} WHERE id=%d",$id)),true);
    if($data===false||strlen($data)!==(int)$row->bytes)wp_die('File unavailable.','',array('response'=>500));
    $allowed=array('application/pdf','image/jpeg','image/png','image/webp','image/gif');
    if(!in_array($row->mime,$allowed,true))wp_die('Unsupported file type.','',array('response'=>415));
    $inline=isset($_GET['preview'])&&$_GET['preview']==='1';
    nocache_headers();header('Cache-Control: private, no-store, max-age=0');header('X-Content-Type-Options: nosniff');header('Content-Type: '.$row->mime);header('Content-Disposition: '.($inline?'inline':'attachment').'; filename="'.sanitize_file_name($row->filename).'"');header('Content-Length: '.strlen($data));echo $data;exit;
}
foreach(array('banka_tms_task_attachment_list','banka_tms_task_attachment_download') as $fn){add_action('wp_ajax_'.$fn,$fn);add_action('wp_ajax_nopriv_'.$fn,$fn);}

add_action('wp_ajax_banka_tms_update_billing','banka_tms_update_billing');
add_action('wp_ajax_nopriv_banka_tms_update_billing','banka_tms_update_billing');
function banka_tms_update_billing(){
    if(!banka_tms_app_is_logged_in())wp_send_json_error(array('message'=>'Please sign in again.'),401);
    banka_tms_app_check_ajax_nonce();
    global $wpdb;
    $id=absint($_POST['task_id']??0);
    $status=sanitize_text_field(wp_unslash($_POST['billing_status']??''));
    $invoice=sanitize_text_field(wp_unslash($_POST['invoice_no']??''));
    if(!in_array($status,array('Billed','Not Billed'),true))wp_send_json_error(array('message'=>'Select a billing status.'),422);
    if(trim($invoice)==='')wp_send_json_error(array('message'=>'Enter invoice number.'),422);
    if(strlen($invoice)>100)wp_send_json_error(array('message'=>'Invoice number is too long.'),422);
    $table=$wpdb->prefix.'banka_tms_tasks';
    $task=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id=%d",$id));
    if(!$task||!banka_tms_app_user_can_access_task($task,banka_tms_app_current_user()))wp_send_json_error(array('message'=>'Access denied.'),403);
    $updated=$wpdb->query($wpdb->prepare("UPDATE {$table} SET billing_status=%s,billing_invoice_no=%s,billing_updated_by=%d,billing_updated_at=%s WHERE id=%d AND status='Completed' AND billable=1 AND TRIM(COALESCE(billing_status,''))=''", $status,$invoice,banka_tms_app_current_user_id(),banka_tms_ist_mysql(),$id));
    if($updated!==1)wp_send_json_error(array('message'=>'Task is no longer pending billing or the update failed. Refresh and retry.'),409);
    wp_send_json_success(array('message'=>'Billing updated.'));
}

/**
 * Short PDF links for external task notifications. No public file sharing:
 * use the same session and task authorization as the existing download route.
 */
function banka_tms_task_pdf_short_url($id) {
    return home_url('/p/'.absint($id));
}
add_action('parse_request','banka_tms_handle_short_pdf',0);
function banka_tms_handle_short_pdf($wp) {
    $request=trim((string)($wp->request??''),'/');
    if(!preg_match('~^p/([1-9][0-9]{0,18})$~D',$request,$matches))return;
    global $wpdb;
    $id=absint($matches[1]);
    nocache_headers();
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    $table=banka_tms_task_attachment_table();
    $row=$wpdb->get_row($wpdb->prepare("SELECT task_id,mime FROM {$table} WHERE id=%d",$id));
    if(!$row||$row->mime!=='application/pdf'||!banka_tms_task_attachment_access((int)$row->task_id)){
        wp_die('Access denied. Please sign in to ArchTMS with an authorized account.','',array('response'=>403));
    }
    $_GET['attachment_id']=$id;
    $_GET['preview']='1';
    banka_tms_task_attachment_download();
    exit;
}
