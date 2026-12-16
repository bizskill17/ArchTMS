<?php
/**
 * Plugin Name: Architecture Firm Website
 * Description: Standalone architectural practice website and administrator content panel.
 * Version: 3.2.39
 */
if (!defined('ABSPATH')) { exit; }

define('ATW_DIR', plugin_dir_path(__FILE__));
define('ATW_URL', plugin_dir_url(__FILE__));

function atw_pages() {
    return array('home' => 'Home', 'about' => 'About Us', 'projects' => 'Work', 'services' => 'Services', 'team' => 'Team', 'contact' => 'Contact', 'admin' => 'Website Admin');
}
function atw_url($section = 'home') {
    $id = (int) get_option('atw_page_' . $section, 0);
    return $id && get_post_status($id) === 'publish' ? get_permalink($id) : home_url('/');
}
function atw_activate() {
    if (get_option('atw_previous_front', null) === null) {
        update_option('atw_previous_front', array('show_on_front'=>get_option('show_on_front'),'page_on_front'=>get_option('page_on_front')));
    }
    foreach (atw_pages() as $key=>$title) {
        $existing_id=(int) get_option('atw_page_' . $key, 0);
        if ($existing_id && get_post_type($existing_id)==='page') { continue; }
        $slug=$key==='home'?'firm-home':($key==='admin'?'admin':$key);
        if (get_page_by_path($slug)) { $slug='arch-firm-' . $slug; }
        $id=wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_name'=>$slug,'post_title'=>$title,'post_content'=>''));
        if (!is_wp_error($id)) { update_option('atw_page_' . $key, $id); }
    }
    $home=(int) get_option('atw_page_home', 0);
    if ($home) { update_option('show_on_front', 'page'); update_option('page_on_front', $home); }
    if (get_option('atw_config', null) === null) {
        update_option('atw_config', array('firm_name'=>get_bloginfo('name'),'tagline'=>'Architecture shaped around people and place','intro'=>'Thoughtful spaces for living, working and gathering.','about'=>'Tell visitors about your practice, approach and people.','email'=>get_option('admin_email'),'phone'=>'','address'=>'','logo'=>'','hero'=>'','accent'=>'#bc744e'));
    }
}
register_activation_hook(__FILE__, 'atw_activate');
// Rename only the plugin-owned admin page; never overwrite another page.
function atw_migrate_admin_slug() {
    $id=(int) get_option('atw_page_admin',0);
    $page=$id ? get_post($id) : null;
    if (!$page || $page->post_type!=='page' || $page->post_name==='admin') return;
    if (!in_array($page->post_name,array('website-admin','arch-firm-website-admin','arch-firm-admin'),true)) return;
    $other=get_page_by_path('admin',OBJECT,'page');
    if ($other && (int)$other->ID!==$id) return;
    wp_update_post(array('ID'=>$id,'post_name'=>'admin'),true);
}
add_action('init','atw_migrate_admin_slug',20);
add_action('template_redirect',function(){
    $id=(int)get_option('atw_page_admin',0);
    if (!$id || get_post_field('post_name',$id)!=='admin') return;
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET',array('GET','HEAD'),true)) return;
    $path=untrailingslashit((string)wp_parse_url($_SERVER['REQUEST_URI'] ?? '',PHP_URL_PATH));
    $old=untrailingslashit((string)wp_parse_url(home_url('/website-admin/'),PHP_URL_PATH));
    if ($path===$old && !get_page_by_path('website-admin',OBJECT,'page')) {
        nocache_headers(); wp_safe_redirect(get_permalink($id),301); exit;
    }
},-1);

register_deactivation_hook(__FILE__, function () {
    $previous=get_option('atw_previous_front', array());
    if (get_option('show_on_front')==='page' && (int) get_option('page_on_front')===(int) get_option('atw_page_home')) {
        update_option('show_on_front', $previous['show_on_front'] ?? 'posts');
        update_option('page_on_front', (int) ($previous['page_on_front'] ?? 0));
    }
    delete_option('atw_previous_front');
});
add_action('admin_menu', function () {
    add_menu_page('Website Admin', 'Firm Website', 'manage_options', 'atw-website', function () {
        wp_safe_redirect(atw_url('admin'));
        exit;
    }, 'dashicons-admin-home', 26);
});

add_action('init', function () {
    foreach (array('project'=>'Portfolio Projects','service'=>'Services','person'=>'Team Members','enquiry'=>'Enquiries') as $key=>$label) {
        register_post_type('atw_' . $key, array('label'=>$label,'public'=>false,'show_ui'=>false,'supports'=>array('title','editor','page-attributes'),'exclude_from_search'=>true));
    }
});

function atw_section() {
    if (!is_page()) { return ''; }
    foreach (atw_pages() as $key=>$unused) {
        if (get_queried_object_id() === (int) get_option('atw_page_' . $key, 0)) { return $key; }
    }
    return '';
}
function atw_admin_user() {
    return is_user_logged_in() ? wp_get_current_user() : false;
}
function atw_can_edit() {
    return current_user_can('manage_options');
}
function atw_config() { return (array) get_option('atw_config', array()); }
function atw_value($key) { $c=atw_config(); return (string) ($c[$key] ?? ''); }
function atw_records($type, $status='publish') {
    return get_posts(array('post_type'=>'atw_'.$type,'post_status'=>$status,'numberposts'=>-1,'orderby'=>'menu_order title','order'=>'ASC'));
}
function atw_image($post_id) { return (string) get_post_meta($post_id, 'atw_image', true); }

add_action('template_redirect', function () {
    $section = atw_section();
    if (!$section) { return; }
    if ($section === 'admin') {
        nocache_headers();
        if (!atw_admin_user()) { wp_safe_redirect(function_exists('atw_firm_login_url')?atw_firm_login_url():wp_login_url(atw_url('admin'))); exit; }
        if (!atw_can_edit()) { wp_die('Only a WordPress administrator can manage the website.', 'Access denied', array('response'=>403)); }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { atw_handle_admin_post(); }
    } elseif ($section === 'contact' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        atw_handle_contact_post();
    }
    if (!defined('DONOTCACHEPAGE') && $section === 'admin') { define('DONOTCACHEPAGE', true); }
});
add_filter('template_include', function ($template) {
    $section=atw_section();
    if (!$section) { return $template; }
    return ATW_DIR . 'templates/' . ($section === 'admin' ? 'admin.php' : 'public.php');
}, 9999);

function atw_uploaded_image($name) {
    if (empty($_FILES[$name]['name'])) { return ''; }
    if ((int) ($_FILES[$name]['size'] ?? 0) > 5 * 1024 * 1024) { return new WP_Error('image_size', 'Image must be smaller than 5 MB.'); }
    $allowed = array('image/jpeg','image/png','image/webp');
    $check = wp_check_filetype_and_ext($_FILES[$name]['tmp_name'], $_FILES[$name]['name']);
    if (!in_array($check['type'] ?? '', $allowed, true)) { return new WP_Error('image_type', 'Upload a JPG, PNG or WebP image.'); }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $upload = wp_handle_upload($_FILES[$name], array('test_form'=>false,'mimes'=>array('jpg|jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp')));
    return !empty($upload['error']) ? new WP_Error('upload', $upload['error']) : esc_url_raw($upload['url']);
}
function atw_admin_redirect($message, $error=false) {
    wp_safe_redirect(add_query_arg(array('notice'=>$message,'error'=>$error ? 1 : 0), atw_url('admin'))); exit;
}
function atw_handle_admin_post() {
    if (!atw_can_edit()) { wp_die('Access denied', '', array('response'=>403)); }
    check_admin_referer('atw_edit', 'atw_nonce');
    $action = sanitize_key(wp_unslash($_POST['atw_action'] ?? ''));
    if ($action === 'settings') {
        $old=atw_config();
        $new=array();
        foreach (array('firm_name','tagline','email','phone','address','accent','founder_name') as $key) {
            $new[$key]=sanitize_text_field(wp_unslash($_POST[$key] ?? ''));
        }
        if (!is_email($new['email'])) { atw_admin_redirect('Enter a valid email address.', true); }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $new['accent'])) { $new['accent']='#bc744e'; }
        foreach (array('intro','about','founder_bio','process') as $key) { $new[$key]=wp_kses_post(wp_unslash($_POST[$key] ?? '')); }
        foreach (array('logo','hero','founder_photo') as $key) {
            $new[$key]=esc_url_raw(wp_unslash($_POST[$key] ?? ''));
            $uploaded=atw_uploaded_image($key.'_file');
            if (is_wp_error($uploaded)) { atw_admin_redirect($uploaded->get_error_message(), true); }
            if ($uploaded) { $new[$key]=$uploaded; }
            if (!isset($_POST[$key]) && !$uploaded) { $new[$key]=$old[$key] ?? ''; }
        }
        $new['founder_video']=esc_url_raw(wp_unslash($_POST['founder_video'] ?? ''));
        $new['hide_logo']=empty($_POST['hide_logo']) ? '' : '1';
        update_option('atw_config', array_merge($old,$new));
        atw_admin_redirect('Website settings saved.');
    }
    $kind=sanitize_key(wp_unslash($_POST['kind'] ?? ''));
    if (!in_array($kind, array('project','service','person'), true)) { atw_admin_redirect('Invalid content type.', true); }
    $id=absint($_POST['id'] ?? 0);
    if ($id && get_post_type($id) !== 'atw_'.$kind) { atw_admin_redirect('Invalid record.', true); }
    if ($action === 'delete') {
        if (!$id) { atw_admin_redirect('Invalid record.', true); }
        wp_trash_post($id);
        atw_admin_redirect('Record moved to trash.');
    }
    if ($action !== 'save') { atw_admin_redirect('Invalid action.', true); }
    $title=sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
    if ($title === '') { atw_admin_redirect('A title is required.', true); }
    $status = !empty($_POST['published']) ? 'publish' : 'draft';
    $data=array('post_type'=>'atw_'.$kind,'post_status'=>$status,'post_title'=>$title,'post_content'=>wp_kses_post(wp_unslash($_POST['description'] ?? '')),'menu_order'=>intval($_POST['sort_order'] ?? 0));
    if ($id) { $data['ID']=$id; }
    $image=atw_uploaded_image('image_file');
    if (is_wp_error($image)) { atw_admin_redirect($image->get_error_message(), true); }
    $saved=wp_insert_post($data, true);
    if (is_wp_error($saved)) { atw_admin_redirect($saved->get_error_message(), true); }
    if (!$image) { $image=esc_url_raw(wp_unslash($_POST['image'] ?? '')); }
    update_post_meta($saved, 'atw_image', $image);
    if ($kind === 'project') { update_post_meta($saved, 'atw_location', sanitize_text_field(wp_unslash($_POST['location'] ?? ''))); }
    if ($kind === 'person') { update_post_meta($saved, 'atw_role', sanitize_text_field(wp_unslash($_POST['role'] ?? ''))); }
    atw_admin_redirect('Content saved.');
}
function atw_handle_contact_post() {
    if (!empty($_POST['website'])) { wp_safe_redirect(add_query_arg('sent','yes',atw_url('contact'))); exit; }
    if (!isset($_POST['atw_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['atw_nonce'])), 'atw_contact')) { wp_die('Please refresh the page and try again.', '', array('response'=>403)); }
    $name=sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    $email=sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $phone=sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
    $message=sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
    if (!$name || !is_email($email) || !$message || strlen($message)>5000) { wp_safe_redirect(add_query_arg('sent','invalid',atw_url('contact'))); exit; }
    $fingerprint=hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt('nonce'));
    if (get_transient('atw_contact_'.$fingerprint)) { wp_safe_redirect(add_query_arg('sent','wait',atw_url('contact'))); exit; }
    set_transient('atw_contact_'.$fingerprint, 1, MINUTE_IN_SECONDS);
    $id=wp_insert_post(array('post_type'=>'atw_enquiry','post_status'=>'private','post_title'=>$name,'post_content'=>$message), true);
    if (is_wp_error($id)) { wp_safe_redirect(add_query_arg('sent','failed',atw_url('contact'))); exit; }
    update_post_meta($id, 'atw_email', $email); update_post_meta($id, 'atw_phone', $phone);
    wp_mail(atw_value('email'), 'New website enquiry', "Name: {$name}\nEmail: {$email}\nPhone: {$phone}\n\n{$message}", array('Reply-To: '.$email));
    wp_safe_redirect(add_query_arg('sent','yes',atw_url('contact'))); exit;
}

require_once __DIR__ . "/archweb-replica.php";
