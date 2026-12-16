<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/reviews.php';
const ATW_ARCHWEB_REV = '31e018c15b58889933fbceb577942b5fbfe20752';
function atw_archweb_manifest(){return [
'4line-logo.png'=>'f0a4267757a257035b7ddb51ab878c0bd7e20cc3','admin.css'=>'a145b27b16449f915a6dbd68df99946e808d1068','admin.html'=>'c572ab35649cb281e41f474434b2d737c56ea828','admin.js'=>'54dffb5e0c97f93bf19d4c338f04bc5f2dad55b8','agbps-auditorium.html'=>'7d714668793496f41c098b20ab2def02a44e028d','anganwadi.svg'=>'4ef1129d31fd10287680146b1209b757fd555fe7','auditorium.svg'=>'45bbe4fc0f2188749622141e6aaf145f4a40750d','avinash-chirania-portrait.webp'=>'a7399300b1d093562a053669b1fc365575b0fc63','bank-interior.svg'=>'910799f7379f9ca297f2dc26d291d71c0078efbd','hero.webp'=>'b936a9c027d44c27afb55c84723986ec544818a1','index.html'=>'8b0cd604749f1a49baa07ab60e412da5f5fdaff9','indian-bank-interior.html'=>'63af072e272fbad5421aae4bb01e57a6c74535ee','model-anganwadi.html'=>'fc599c8780c8c98495924354070af9c757c88d8b','neha-kapoor-portrait.webp'=>'3d56f99db61c80db0c9c11dbafa8c38e7939a88a','rohan-mehta-portrait.webp'=>'3b0f0846189429489219449435b9ae36b7969eaa','site.js'=>'2162a0eb150a0347a8be564814442339fd639885','style.css'=>'1b31848aa2f966dab4711f82ee4ea7ef510453c8','tinsukia-warehouse.html'=>'48949b6eb100dff9b3752a32bb8996756732e514','warehouse.svg'=>'5b2a2291a946f82a43e24ccf78a3d27c3d054ae3'];}
function atw_archweb_ready(){return get_option('atw_archweb_revision')===ATW_ARCHWEB_REV;}
function atw_archweb_asset($name){$v=get_option('atw_archweb_asset_'.md5($name),'');return is_string($v)?base64_decode($v,true):false;}
function atw_archweb_url($name){return add_query_arg(['atw_archweb_file'=>$name,'atw_v'=>in_array($name,['admin.css','admin.js'],true)?'3.2.33':'3.2.36'],home_url('/'));}
function atw_archweb_setup(){
 if(!current_user_can('manage_options')) wp_die('Access denied', '', ['response'=>403]);
 check_admin_referer('atw_archweb_install');
 $files=[];
 foreach(atw_archweb_manifest() as $name=>$sha){
  $data=atw_archweb_asset($name);
  if(!is_string($data)||sha1('blob '.strlen($data)."\0".$data)!==$sha){
   $r=wp_safe_remote_get('https://raw.githubusercontent.com/bizskill17/ArchWeb/'.ATW_ARCHWEB_REV.'/site-assets/'.rawurlencode($name),['timeout'=>20,'limit_response_size'=>2000000]);
   $data=is_wp_error($r)?false:wp_remote_retrieve_body($r);
   if(!is_string($data)||sha1('blob '.strlen($data)."\0".$data)!==$sha){
    $r=wp_safe_remote_get('https://api.github.com/repos/bizskill17/ArchWeb/git/blobs/'.$sha,['timeout'=>20,'limit_response_size'=>2000000,'headers'=>['Accept'=>'application/vnd.github+json']]);
    $j=is_wp_error($r)?null:json_decode(wp_remote_retrieve_body($r),true);
    $data=is_array($j)&&isset($j['content'])?base64_decode($j['content'],true):false;
   }
   if(!is_string($data)||sha1('blob '.strlen($data)."\0".$data)!==$sha) wp_die('Could not download and verify '.esc_html($name).'. Existing website remains unchanged. Return to Firm Website → ArchWeb Setup and retry.');
   update_option('atw_archweb_asset_'.md5($name),base64_encode($data),false);
  }
  $files[$name]=$data;
 }
 update_option('atw_archweb_revision',ATW_ARCHWEB_REV,false);
 wp_safe_redirect(admin_url('admin.php?page=atw-archweb-setup&installed=1'));exit;
}
add_action('admin_post_atw_archweb_install','atw_archweb_setup');
add_action('admin_menu',function(){add_submenu_page('atw-website','ArchWeb Setup','ArchWeb Setup','manage_options','atw-archweb-setup',function(){echo '<div class="wrap"><h1>ArchWeb repository design</h1><p>Source: bizskill17/ArchWeb · '.esc_html(ATW_ARCHWEB_REV).'</p><p>'.(atw_archweb_ready()?'Repository design installed.':'Install the original repository assets to activate the matching design. The previous website remains available until all files verify.').'</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="atw_archweb_install">';wp_nonce_field('atw_archweb_install');submit_button('Download and activate repository design');echo '</form><p><a href="'.esc_url(atw_url('admin')).'">Open website content admin</a></p><p>Previous plugin records are retained separately. Live ChatGPT Sites database changes are not imported.</p></div>';});});
function atw_founder_media_defaults(){return ['image'=>'/avinash-chirania-portrait.webp','videoUrl'=>'https://www.youtube.com/watch?v=gpqa3NF0UZY','showPhoto'=>true,'showVideo'=>true];}
function atw_archweb_defaults(){$v=json_decode(file_get_contents(__DIR__.'/archweb-defaults.json'),true);$v['founder']=array_merge(atw_founder_media_defaults(),$v['founder']);return $v;}
function atw_founder_video_id($url){
 $p=wp_parse_url(trim($url));if(!is_array($p)||!in_array(strtolower($p['scheme']??''),['http','https'],true)||isset($p['user'])||isset($p['pass'])||isset($p['port']))return '';
 $host=strtolower($p['host']??'');$path=trim($p['path']??'','/');$id='';
 if($host==='youtu.be')$id=$path;
 elseif(in_array($host,['youtube.com','www.youtube.com','m.youtube.com','youtube-nocookie.com','www.youtube-nocookie.com'],true)){
  if($path==='watch'){parse_str($p['query']??'',$query);$id=$query['v']??'';}
  elseif(preg_match('~^(?:embed|shorts|live)/([^/]+)$~D',$path,$m))$id=$m[1];
 }
 return is_string($id)&&preg_match('~^[A-Za-z0-9_-]{11}$~D',$id)?$id:'';
}

function atw_archweb_social_defaults($v){
 if(is_array($v)&&isset($v['founder'])&&is_array($v['founder']))$v['founder']=array_merge(atw_founder_media_defaults(),$v['founder']);
 if(is_array($v)&&isset($v['contact'])&&is_array($v['contact']))$v['contact']=array_merge(['linkedin'=>'','instagram'=>'','facebook'=>'','whatsapp'=>''],$v['contact']);return $v;
}
function atw_archweb_content(){return atw_archweb_social_defaults(get_option('atw_archweb_content',atw_archweb_defaults()));}
function atw_archweb_social_url($value,$key){
 $value=trim($value);if($value==='')return '';
 $hosts=['linkedin'=>'linkedin.com','instagram'=>'instagram.com','facebook'=>'facebook.com'];$host=$hosts[$key];
 if(preg_match('~^(?:www\.)?'.preg_quote($host,'~').'/~i',$value))$value='https://'.$value;
 if(!preg_match('~^https?://~i',$value)){
  $value=ltrim($value,'@');if(!preg_match('~^[a-zA-Z0-9._-]+(?:/[a-zA-Z0-9._-]+)?$~D',$value))return '';
  if($key==='linkedin'&&strpos($value,'/')===false)$value='in/'.$value;
  $value='https://www.'.$host.'/'.$value;
 }
 $parts=wp_parse_url($value);$actual=strtolower($parts['host']??'');
 if(!in_array($actual,[$host,'www.'.$host,'m.'.$host],true)||isset($parts['user'])||isset($parts['pass'])||isset($parts['port'])||empty(trim($parts['path']??'','/')))return '';
 return esc_url_raw($value,['https','http']);
}
function atw_archweb_whatsapp_number($value){
 $value=trim($value);if($value==='')return '';
 if(!preg_match('~^\+?[0-9 ()-]+$~D',$value))return '';
 $digits=preg_replace('/\D/','',$value);
 if(substr($digits,0,2)==='00')$digits=substr($digits,2);
 elseif(substr($value,0,1)!=='+'){
  if(strlen($digits)===11&&$digits[0]==='0')$digits=substr($digits,1);
  if(strlen($digits)===10)$digits='91'.$digits;
 }
 return preg_match('/^[1-9][0-9]{7,14}$/D',$digits)?$digits:'';
}
function atw_archweb_clean($value,$key=''){
 if(is_array($value)){ $out=[];foreach($value as $k=>$v){$out[$k]=atw_archweb_clean($v,(string)$k);}return $out; }
 if(is_bool($value))return $value;
 if(!is_string($value))return '';
 if($key==='videoUrl'){ $id=atw_founder_video_id($value);return $id?'https://www.youtube.com/watch?v='.$id:''; }
 if($key==='whatsapp')return atw_archweb_whatsapp_number($value);
 if(in_array($key,['linkedin','instagram','facebook'],true))return atw_archweb_social_url($value,$key);
 if($key==='logoData')return preg_match('~^data:image/webp;base64,[A-Za-z0-9+/=]+$~D',$value)&&strlen($value)<=400000?$value:'';
 if(in_array($key,['image','href','logoPath'],true)){if(preg_match('~^(?:https?://|/[^/]|#[A-Za-z0-9_-]+$)~i',$value)||preg_match('~^[a-zA-Z0-9_-]+\.(?:html|svg|webp|png|jpe?g)$~D',$value))return preg_match('~^[a-zA-Z0-9_-]+\.(?:html|svg|webp|png|jpe?g)$~D',$value)?$value:esc_url_raw($value);return '';}
 return sanitize_textarea_field($value);
}
function atw_archweb_shape($value,$default){if(!is_array($default))return is_bool($default)?is_bool($value):is_string($value);if(!is_array($value))return false;if(array_values($default)===$default){if(!$default)return count($value)<=100&&array_values($value)===$value&&count(array_filter($value,function($v){return is_array($v)&&isset($v['title'],$v['eyebrow'],$v['body'])&&is_string($v['title'])&&is_string($v['eyebrow'])&&is_string($v['body']);}))===count($value);if(count($value)>100||array_values($value)!==$value)return false;foreach($value as $v)if(!atw_archweb_shape($v,$default[0]))return false;return true;}foreach($default as $k=>$v)if(!array_key_exists($k,$value)||!atw_archweb_shape($value[$k],$v))return false;return true;}
add_action('rest_api_init',function(){register_rest_route('atw-archweb/v1','/content',[
 ['methods'=>'GET','permission_callback'=>'__return_true','callback'=>function(){return rest_ensure_response(atw_archweb_content());}],
 ['methods'=>'POST','permission_callback'=>function(){return current_user_can('manage_options');},'callback'=>function($r){$v=atw_archweb_social_defaults($r->get_json_params());if(strlen($r->get_body())>450000||!atw_archweb_shape($v,atw_archweb_defaults()))return new WP_Error('invalid_content','Content is invalid or too large.',['status'=>400]);if(trim($v['founder']['videoUrl'])!==''&&!atw_founder_video_id($v['founder']['videoUrl']))return new WP_Error('invalid_founder_video','Enter a valid YouTube video URL.',['status'=>400]);foreach(['linkedin','instagram','facebook'] as $network){if(trim($v['contact'][$network])!==''&&atw_archweb_social_url($v['contact'][$network],$network)==='')return new WP_Error('invalid_social','Please enter a valid '.ucfirst($network).' profile URL or ID.',['status'=>400]);}if(trim($v['contact']['whatsapp'])!==''&&atw_archweb_whatsapp_number($v['contact']['whatsapp'])==='')return new WP_Error('invalid_whatsapp','Please enter a valid WhatsApp number with country code.',['status'=>400]);update_option('atw_archweb_content',atw_archweb_clean($v),false);return ['ok'=>true];}]
]);});
// Store project uploads in the WordPress Media Library, not in the content JSON.
add_action('rest_api_init',function(){register_rest_route('atw-archweb/v1','/project-image',[
 'methods'=>'POST','permission_callback'=>function(){return current_user_can('manage_options')&&current_user_can('upload_files');},
 'callback'=>function($r){$files=$r->get_file_params();$f=$files['image']??null;
 if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>8*1024*1024)return new WP_Error('invalid_image','Choose an image up to 8 MB.',['status'=>400]);
 $allowed=['image/jpeg','image/png','image/webp'];$actual=wp_get_image_mime($f['tmp_name']);
 if(!in_array($actual,$allowed,true))return new WP_Error('invalid_image','Choose a JPG, PNG or WebP image.',['status'=>400]);
 require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';require_once ABSPATH.'wp-admin/includes/image.php';
 $id=media_handle_upload('image',0,[],['test_form'=>false,'mimes'=>['jpg|jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp']]);
 if(is_wp_error($id))return $id;$url=wp_get_attachment_url($id);if(!$url)return new WP_Error('upload_failed','Image URL unavailable.',['status'=>500]);return ['url'=>$url,'id'=>$id];
 }]);});
function atw_archweb_link($v){$parts=explode('#',$v,2);$file=ltrim($parts[0],'/');$fragment=isset($parts[1])?'#'.$parts[1]:'';if($v==='/')return atw_url('home');if($file==='index.html')return atw_url('home').$fragment;if(isset(atw_archweb_manifest()[$file]))return atw_archweb_url($file).$fragment;return $v;}
// Render the saved brand before any browser-side script or REST request.
function atw_archweb_render_branding($html,$branding){
 $branding=is_array($branding)?$branding:[];
 $logoData=$branding['logoData']??'';
 $logoPath=$branding['logoPath']??'';
 $mode=$branding['displayMode']??((!empty($branding['showLogo'])&&($logoData||$logoPath))?'both':'name');
 if(!in_array($mode,['both','logo','name'],true))$mode='name';
 $source='';$uploaded=false;
 if($mode!=='name'){
  if(is_string($logoData)&&strlen($logoData)<=400000&&preg_match('~^data:image/webp;base64,[A-Za-z0-9+/=]+$~D',$logoData)){$source=$logoData;$uploaded=true;}
  elseif(is_string($logoPath)&&$logoPath!==''){$source=esc_url(atw_archweb_link($logoPath),['http','https']);}
 }
 if(!$source&&$mode==='logo')$mode='name';
 $alt=esc_attr($branding['logoAlt']??'4Line Architects');
 $inner=$source?'<img class="brand-logo'.($uploaded?' custom-logo-image':'').'" src="'.esc_attr($source).'" alt="'.$alt.'" decoding="sync" fetchpriority="high">':'';
 if($mode!=='logo')$inner.='<span class="brand-name-one-line">4Line Architects</span>';
 $html=preg_replace_callback('~<a\b([^>]*\bclass="brand"[^>]*)>.*?</a>~s',function($m)use($inner,$source){return '<a'.str_replace('class="brand"','class="brand'.($source?' has-custom-logo':'').'"',$m[1]).'>'.$inner.'</a>';},$html);
 $html=preg_replace_callback('~(<div\s+class="footer-brand"[^>]*>\s*<a\b[^>]*>).*?(</a>)~s',function($m)use($inner){return $m[1].$inner.$m[2];},$html);
 return $html;
}

// Use native WordPress authentication and nonce checks; customize only the firm login flow.
function atw_firm_login_url(){return trailingslashit(atw_url('admin')).'login/';}
// Clean entry URL renders the native login screen; credential POSTs and recovery
// continue to use the native WordPress endpoint and its security integrations.
add_action('wp_loaded',function(){
 $method=$_SERVER['REQUEST_METHOD']??'GET';
 if(!in_array($method,['GET','HEAD'],true))return;
 $path=untrailingslashit((string)wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH));
 $target=untrailingslashit((string)wp_parse_url(atw_firm_login_url(),PHP_URL_PATH));
 if($path!==$target)return;
 if(is_user_logged_in()&&current_user_can('manage_options')){nocache_headers();wp_safe_redirect(atw_url('admin'));exit;}
 $_GET['atw_firm_login']=$_REQUEST['atw_firm_login']='1';
 $_GET['redirect_to']=$_REQUEST['redirect_to']=atw_url('admin');
 $_GET['action']=$_REQUEST['action']='login';
 global $pagenow,$error,$interim_login,$action,$user_login,$redirect_to,$errors,$wp_error;
 $pagenow='wp-login.php';
 nocache_headers();
 require ABSPATH.'wp-login.php';
 exit;
},99);

function atw_is_firm_login(){
 if(isset($_REQUEST['atw_firm_login'])&&$_REQUEST['atw_firm_login']==='1')return true;
 $redirect=isset($_REQUEST['redirect_to'])&&is_string($_REQUEST['redirect_to'])?wp_unslash($_REQUEST['redirect_to']):'';
 if(!$redirect)return false;
 $target=wp_parse_url($redirect);$admin=wp_parse_url(atw_url('admin'));
 return is_array($target)&&is_array($admin)&&untrailingslashit($target['path']??'')===untrailingslashit($admin['path']??'')&&(!isset($target['host'])||strcasecmp($target['host'],$admin['host']??'')===0);
}
add_action('login_enqueue_scripts',function(){
 if(!atw_is_firm_login())return;
 wp_enqueue_style('atw-firm-login',ATW_URL.'assets/firm-login.css',[],'3.2.30');
 $branding=atw_archweb_content()['branding']??[];
 $name=$branding['name']??$branding['firmName']??$branding['logoAlt']??'4Line Architects';
 $src='';
 if(!empty($branding['logoData'])&&strlen($branding['logoData'])<=400000&&preg_match('~^data:image/webp;base64,[A-Za-z0-9+/=]+$~D',$branding['logoData']))$src=$branding['logoData'];
 elseif(!empty($branding['logoPath']))$src=esc_url_raw(atw_archweb_link($branding['logoPath']),['http','https']);
 if($src)wp_add_inline_style('atw-firm-login','body.login h1 a{background-image:url("'.str_replace(['"','\\',"\r","\n"],['%22','%5C','',''],$src).'")!important;color:transparent!important}');
 else wp_add_inline_style('atw-firm-login','body.login h1 a{background:none!important;color:#263127!important;text-indent:0!important;font-size:24px!important;font-weight:700!important;line-height:1.3!important;height:auto!important;min-height:50px!important}');
},20);
add_filter('login_headerurl',function($url){return atw_is_firm_login()?atw_url('home'):$url;});
add_filter('login_headertext',function($text){if(!atw_is_firm_login())return $text;$b=atw_archweb_content()['branding']??[];return $b['name']??$b['firmName']??$b['logoAlt']??'4Line Architects';});
add_filter('login_title',function($title,$original){return atw_is_firm_login()?'Admin Login · 4Line Architects':$title;},10,2);
add_action('login_form',function(){if(atw_is_firm_login())echo '<input type="hidden" name="atw_firm_login" value="1">';});
add_action('login_footer',function(){
 if(!atw_is_firm_login())return;
 echo '<script>(function(){var form=document.getElementById("loginform");if(form&&!document.querySelector(".atw-login-heading")){var heading=document.createElement("h2");heading.className="atw-login-heading";heading.textContent="Admin Login";form.parentNode.insertBefore(heading,form);}var back=document.querySelector("#backtoblog a");if(back)back.textContent="Back to Website";})();</script>';
});

add_filter('login_redirect',function($redirect,$requested,$user){if(atw_is_firm_login()&&$user instanceof WP_User&&user_can($user,'manage_options'))return atw_url('admin');return $redirect;},10,3);
add_filter('logout_redirect',function($redirect,$requested,$user){return atw_is_firm_login()?atw_firm_login_url():$redirect;},10,3);
function atw_admin_redesign($html){
 // Set the browser title in the original HTML before first paint.
 $html=preg_replace('~<title\b[^>]*>.*?</title>~is','<title>Admin Panel · 4Line Architects</title>',$html,1);
 $branding=atw_archweb_content()['branding']??[];
 $logo='';
 if(!empty($branding['logoData'])&&preg_match('~^data:image/webp;base64,[A-Za-z0-9+/=]+$~D',$branding['logoData']))$logo=$branding['logoData'];
 elseif(!empty($branding['logoPath']))$logo=atw_archweb_link($branding['logoPath']);
 $mode=$branding['displayMode']??((!empty($branding['showLogo'])&&$logo)?'both':'name');
 $settings=['logo'=>$logo,'mode'=>$mode,'logout'=>html_entity_decode(wp_logout_url(atw_url('admin')),ENT_QUOTES,'UTF-8'),'name'=>$branding['name']??$branding['firmName']??$branding['logoAlt']??'4Line Architects'];
 // Gate the first paint until the admin redesign has initialized; fail open if its script cannot load.
 $style='<style>html.atw-admin-loading body{visibility:hidden!important}</style><script>(function(){var root=document.documentElement;root.classList.add("atw-admin-loading");window.atwRevealAdmin=function(){root.classList.remove("atw-admin-loading");};window.setTimeout(window.atwRevealAdmin,4000);})();</script><link rel="stylesheet" href="'.esc_url(ATW_URL.'assets/admin-redesign.css?v=3.2.38').'">';
 $script='<script>window.atwAdminDesign='.wp_json_encode($settings,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';</script><script defer src="'.esc_url(ATW_URL.'assets/admin-redesign.js?v=3.2.40').'"></script>';
 return str_replace(['</head>','</body>'],[$style.'</head>',$script.'</body>'],$html);
}

function atw_founder_media_render($html,$f){
 $image=!empty($f['showPhoto'])?esc_url(atw_archweb_link($f['image']??'')):'';
 $id=!empty($f['showVideo'])?atw_founder_video_id($f['videoUrl']??''):'';
 return preg_replace_callback('~(<section\b[^>]*\bid=["\x27]founder["\x27][^>]*>)(.*?)(</section>)~is',function($m)use($image,$id,$f){
  $body=$m[2];
  $body=preg_replace_callback('~<figure\b[^>]*class="founder-photo"[^>]*>.*?</figure>~is',function($photo)use($image,$f){
   if(!$image)return '';
   return '<figure class="founder-photo"><img src="'.$image.'" alt="'.esc_attr($f['name']??'Founder').'" loading="lazy"></figure>';
  },$body,1);
  $body=preg_replace_callback('~<div\b[^>]*class="founder-video"[^>]*>\s*<button\b.*?</button>\s*</div>~is',function($video)use($id){
   if(!$id)return '';
   $out=preg_replace('~data-video-id="[^"]*"~','data-video-id="'.esc_attr($id).'"',$video[0]);
   $out=preg_replace('~https://img\.youtube\.com/vi/[^/"\s]+/~','https://img.youtube.com/vi/'.$id.'/',$out);
   return $out;
  },$body,1);
  if(!$image||!$id)$body=str_replace('class="wrap founder-grid"','class="wrap founder-grid'.(!$image?' atw-no-founder-photo':'').(!$id?' atw-no-founder-video':'').'"',$body);
  return $m[1].$body.$m[3];
 },$html,1);
}
function atw_archweb_render($name){
 $html=atw_archweb_asset($name);if(!is_string($html))return;
 $html=preg_replace_callback('~\b(href|src)="([^"]*)"~',function($m){return $m[1].'="'.esc_attr(atw_archweb_link($m[2])).'"';},$html);
 $html=str_replace('<!--ADMIN_LINK-->','',$html);
 if($name==='index.html'){
  $html=atw_founder_media_render($html,atw_archweb_content()['founder']);
  $reviews=atw_reviews_html();if($reviews){$html=str_replace('<a href="#contact">Contact</a>','<a href="#reviews">Reviews</a><a href="#contact">Contact</a>',$html);$html=str_replace('</main>',$reviews.'</main>',$html);$html=str_replace('</head>','<link rel="stylesheet" href="'.esc_url(ATW_URL.'assets/reviews.css?v=3.2.13').'"></head>',$html);$html=str_replace('</body>','<script defer src="'.esc_url(ATW_URL.'assets/reviews.js?v=3.2.13').'"></script></body>',$html);}
 }
 if($name==='admin.html'){$html=str_replace('<button type="button" data-tab="sections"><span>08</span>','<button type="button" data-tab="reviews"><span>08</span> Reviews</button><button type="button" data-tab="sections"><span>09</span>',$html);$html=str_replace('data-tab="contact"><span>09</span>','data-tab="contact"><span>10</span>',$html);}

 if($name==='index.html'){$html=preg_replace('~(<span class="project-type">)(?:Consultancy|Drawing) record\s*·\s*~u','$1',$html);}
 if($name==='index.html'){$html=preg_replace('~<a class="project" href="[^"]*">(.*?)</a>~s','<div class="project">$1</div>',$html);}
 // Detail pages share the same persistent navigation and mobile menu behaviour.
 if($name!=='index.html'&&$name!=='admin.html'){
  $html=str_replace('<div class="nav-links">','<button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-navigation"><span></span><span></span><span></span></button><div class="nav-links" id="mobile-navigation">',$html);
  $html=str_replace('</head>','<script src="'.esc_url(atw_archweb_url('site.js')).'" defer></script></head>',$html);
 }

 // Public labels and contact layout only; keep the existing anchors and contact links.
 if($name!=='admin.html'){
  $html=preg_replace('~(<a\b[^>]*>)\s*Work\s*(</a>)~i','$1Projects$2',$html);
  // Replace the label inside the services section even when it contains a decorative span.
  $html=preg_replace_callback('~(<section\b[^>]*\bid=["\x27]services["\x27][^>]*>)(.*?)(</section>)~is',function($m){return $m[1].preg_replace('~\bWhat\s+we\s+do\b~i','Services',$m[2],1).$m[3];},$html);
  $html=preg_replace('~(<(?:p|span|div)\b[^>]*>(?:\s*<span\b[^>]*>\s*</span>)?\s*)What\s+we\s+do(\s*</(?:p|span|div)>)~i','$1Services$2',$html);
 }
 // Move the actual save control in server-rendered admin HTML before scripts bind events.
 if($name==='admin.html'){
  if(preg_match('~<button\b[^>]*\bid=["\x27]save-button["\x27][^>]*>.*?</button>~is',$html,$save)){
   // The original editor is an empty render target; keep the save button outside it.
   if(preg_match('~<([a-z][a-z0-9]*)\b[^>]*\bid=["\x27]editor["\x27][^>]*>\s*</\1>~is',$html)){
    $html=str_replace($save[0],'',$html);
    $html=preg_replace_callback('~<([a-z][a-z0-9]*)\b[^>]*\bid=["\x27]editor["\x27][^>]*>\s*</\1>~is',function($m)use($save){return $m[0].'<div class="atw-bottom-save">'.$save[0].'</div>';},$html,1);
   }
  }
 }
 if($name==='admin.html')$html=atw_admin_redesign($html);
 if($name!=='admin.html'){$content=atw_archweb_content();$html=atw_archweb_render_branding($html,$content['branding']??[]);}
 $html=str_replace('<a href="#home">Back to top</a>','<a class="footer-top-arrow" href="#home" aria-label="Back to top" title="Back to top"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20V4M5 11l7-7 7 7"/></svg></a>',$html);
 $map=[];foreach(atw_archweb_manifest() as $file=>$hash)$map[$file]=atw_archweb_link($file);
 $projectAssets=['auditorium.svg'=>'project-agbps-auditorium.png','bank-interior.svg'=>'project-indian-bank-interior.png','anganwadi.svg'=>'project-model-anganwadi.png','warehouse.svg'=>'project-peb-warehouse.png'];
 foreach($projectAssets as $old=>$new){$url=ATW_URL.'assets/'.$new;$map[$old]=$url;$map[$new]=$url;}
 $config=['api'=>rest_url('atw-archweb/v1/content'),'reviewsApi'=>rest_url('atw-archweb/v1/reviews'),'uploadApi'=>rest_url('atw-archweb/v1/project-image'),'nonce'=>wp_create_nonce('wp_rest'),'map'=>$map,'home'=>$name==='index.html','serviceImages'=>array_map(function($v){return ATW_URL.'assets/service-'.$v.'.svg';},['architecture','interior','renovation','consultation']),'projectImages'=>['AGBPS Auditorium'=>ATW_URL.'assets/project-agbps-auditorium.png','Indian Bank Interior'=>ATW_URL.'assets/project-indian-bank-interior.png','Model Anganwadi Centre'=>ATW_URL.'assets/project-model-anganwadi.png','PEB Warehouse, Tinsukia'=>ATW_URL.'assets/project-peb-warehouse.png']];
 $html=str_replace('</head>','<script>window.atwArchWeb='.wp_json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).';</script></head>',$html);
 if($name==='index.html'){$projectInitial=['auditorium.svg'=>ATW_URL.'assets/project-agbps-auditorium.png','bank-interior.svg'=>ATW_URL.'assets/project-indian-bank-interior.png','anganwadi.svg'=>ATW_URL.'assets/project-model-anganwadi.png','warehouse.svg'=>ATW_URL.'assets/project-peb-warehouse.png'];foreach($projectInitial as $from=>$to){$html=str_replace('src="'.esc_attr(atw_archweb_link($from)).'"','src="'.esc_url($to).'"',$html);$html=str_replace('src="'.esc_attr($from).'"','src="'.esc_url($to).'"',$html);}}
header('Content-Type: text/html; charset=UTF-8');nocache_headers();echo $html;exit;
}
add_action('template_redirect',function(){if(!atw_archweb_ready())return;
 if(isset($_GET['atw_archweb_file'])){$file=sanitize_file_name(wp_unslash($_GET['atw_archweb_file']));if(!isset(atw_archweb_manifest()[$file])||in_array($file,['index.html','admin.html'],true)){status_header(404);exit;}
 if(substr($file,-5)==='.html'){atw_archweb_render($file);return;}
 $data=atw_archweb_asset($file);if(!is_string($data)){status_header(404);exit;}
 $ext=pathinfo($file,PATHINFO_EXTENSION);$mimes=['css'=>'text/css; charset=UTF-8','js'=>'application/javascript; charset=UTF-8','png'=>'image/png','webp'=>'image/webp','svg'=>'image/svg+xml'];
 if($ext==='css')$data=preg_replace_callback('~url\(([^)]+)\)~',function($m){$v=trim($m[1],"\"' ");return 'url("'.atw_archweb_link($v).'")';},$data);
 if($file==='style.css')$data.="\n/* 2.5.0: section background contrast, service images, branded social icons, realistic project thumbnails */\n#services.services{background:#F4F1E9}\n#studio.studio{background:#DCE3D5}\n.service-grid .service-thumbnail{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;margin:0 0 18px;background:#e8e6da}.service-grid article{min-width:0}.service-grid article>span{display:none}.service-grid article>h3{margin-top:0}\n.footer-social{display:flex;align-items:center;gap:14px;margin-top:14px}.footer-social a{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border:0;border-radius:0;letter-spacing:normal!important;text-decoration:none!important;transition:transform .15s ease,opacity .15s ease}.footer-social a:hover{background:none;opacity:.92;transform:translateY(-1px)}.footer-social svg{display:block;width:28px;height:28px}.footer-social .social-linkedin svg{filter:drop-shadow(0 1px 1px rgba(0,0,0,.12))}.footer-social .social-instagram svg,.footer-social .social-facebook svg{filter:drop-shadow(0 1px 1px rgba(0,0,0,.12))}.footer-top-arrow{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;flex:none;border:1px solid currentColor;border-radius:50%;align-self:flex-start;text-decoration:none!important}.footer-top-arrow:hover{background:#ffffff20}.footer-top-arrow svg{display:block;width:22px;height:22px}\n";
 if($file==='style.css')$data.="\n.team-card .team-role{font-weight:700}.projects .project-type{font-weight:700}.projects .project{cursor:default}.projects .project:hover img{filter:none}.portfolio-image-note{font-size:.8rem;color:#626b52;margin:16px 0 0}\n";
 if($file==='style.css')$data.=<<<'CSS'

/* Premium ivory footer with dark olive back-to-top button. */
footer,.site-footer{background:#F7F5F0!important;color:#302B24!important}
footer :is(.footer-brand,.footer-contact),.site-footer :is(.footer-brand,.footer-contact),footer :is(.footer-brand,.footer-contact) :is(a,p,span,small,strong,h2,h3,h4,label),.site-footer :is(.footer-brand,.footer-contact) :is(a,p,span,small,strong,h2,h3,h4,label){color:#302B24!important;opacity:1}
footer .footer-top-arrow,.site-footer .footer-top-arrow{background:#526347!important;color:#FFFFFF!important;border-color:#526347!important;opacity:1}
footer .footer-top-arrow svg,.site-footer .footer-top-arrow svg,footer .footer-top-arrow svg path,.site-footer .footer-top-arrow svg path{color:#FFFFFF!important;stroke:#FFFFFF!important;fill:none!important;opacity:1}
footer .footer-top-arrow:hover,.site-footer .footer-top-arrow:hover,footer .footer-top-arrow:focus-visible,.site-footer .footer-top-arrow:focus-visible{background:#39492F!important;border-color:#39492F!important;color:#FFFFFF!important}
/* The original ArchWeb heading is generated by the address pseudo-element. */
footer#contact .footer-contact::before{content:"CONTACT US"!important;color:#000000!important;-webkit-text-fill-color:#000000!important;opacity:1!important;font-size:13px!important;font-weight:600!important;letter-spacing:1px!important}
/* Contact details on separate rows, with icons that survive dynamic text updates. */
footer .footer-contact{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:8px!important;align-content:start}
footer .footer-contact>a[href^="tel:"],footer .footer-contact>a[href^="mailto:"]{display:flex!important;align-items:center;gap:9px;grid-column:1!important;justify-self:start;overflow-wrap:anywhere;max-width:100%}
footer .footer-contact>a[href^="tel:"]::before,footer .footer-contact>a[href^="mailto:"]::before{content:"";display:inline-block;width:17px;height:17px;flex:0 0 17px;background-color:currentColor;mask-size:contain;mask-repeat:no-repeat;mask-position:center;-webkit-mask-size:contain;-webkit-mask-repeat:no-repeat;-webkit-mask-position:center}
footer .footer-contact>a[href^="tel:"]::before{mask-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' d='M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.7 3a2 2 0 0 1-.6 2.1L8 10a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.6l3 .7a2 2 0 0 1 1.7 2z'/%3E%3C/svg%3E")}
footer .footer-contact>a[href^="mailto:"]::before{mask-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect x='3' y='5' width='18' height='14' rx='2' fill='none' stroke='black' stroke-width='2'/%3E%3Cpath d='m3 7 9 6 9-6' fill='none' stroke='black' stroke-width='2'/%3E%3C/svg%3E")}
footer .footer-contact>span,footer .footer-contact>.footer-social{grid-column:1!important}
/* Collapse founder media spaces only when hidden. */
.founder-grid.atw-no-founder-photo,.founder-grid.atw-no-founder-video{grid-template-areas:none!important;grid-auto-rows:auto!important;align-items:start}
.founder-grid.atw-no-founder-photo{grid-template-columns:minmax(0,1fr)!important}
.founder-grid.atw-no-founder-photo>*{grid-area:auto!important;grid-column:1!important;grid-row:auto!important;max-width:100%}
.founder-grid.atw-no-founder-video .founder-continuation{grid-area:auto!important;grid-column:1/-1!important;grid-row:auto!important}
/* Team: three equal-width profiles per desktop row, responsive on smaller screens. */
#team .team-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;width:100%!important;max-width:none!important;gap:24px!important}
#team .team-grid .team-card{min-width:0;width:100%;max-width:none}
#team .team-grid .team-card img{display:block;width:100%;object-fit:cover}
@media(max-width:900px){#team .team-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:580px){#team .team-grid{grid-template-columns:minmax(0,1fr)!important}}
/* 2.6.0: persistent public navigation; keep section targets below the header. */
html{scroll-padding-top:112px}
.hero nav,.detail-hero nav{position:fixed;top:0;left:0;right:0;width:100%;z-index:1000;min-height:104px;padding:16px 6%;background:#c8d1c0;color:#263127;border:0;box-shadow:0 2px 14px #0002}
.hero nav .nav-links,.detail-hero nav .nav-links{max-width:none}
.hero nav .menu-toggle,.detail-hero nav .menu-toggle{color:#263127}
.hero nav .nav-links a,.detail-hero nav .nav-links a{color:#263127;border-color:#26312733}
.hero nav .nav-links a:hover,.detail-hero nav .nav-links a:hover{color:#43563d;text-decoration:underline;text-underline-offset:5px}
@media(min-width:751px){.hero .hero-content{padding-top:max(125px,112px)}}
@media(max-width:750px){
 html{scroll-padding-top:76px}
 .hero{padding-top:76px}
 .hero nav,.detail-hero nav{position:fixed;top:0;left:0;right:0;min-height:76px;padding:12px 6%;display:grid;grid-template-columns:44px minmax(0,1fr);column-gap:12px;align-items:center}
 .hero nav .menu-toggle,.detail-hero nav .menu-toggle{grid-column:1;grid-row:1}
 .hero nav .brand,.detail-hero nav .brand{grid-column:2;grid-row:1;justify-self:end;margin-left:0}
 .hero nav .nav-links,.detail-hero nav .nav-links{position:absolute;top:100%;left:0;right:0;grid-column:auto;grid-row:auto;background:#c8d1c0;padding:12px 6% 16px;box-shadow:0 10px 20px #0003;max-height:calc(100vh - 76px);max-height:calc(100dvh - 76px);overflow-y:auto;overscroll-behavior:contain}
 .hero nav .nav-links.is-open,.detail-hero nav .nav-links.is-open{display:flex}
}
CSS;
 if($file==='admin.css')$data.=<<<'CSS'

.admin-shell,.admin-main,.workspace,#editor,.item-card,.editor-card,.field-grid,.field{min-width:0;box-sizing:border-box}
.field-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.field.full{grid-column:1/-1}
#editor img.project-image-preview,#editor .logo-preview img{display:block;width:240px;max-width:100%;height:135px;max-height:135px;object-fit:contain;object-position:left center;margin:8px 0;border:1px solid #d9dcd2;background:#f3f3ed}
#editor input,#editor textarea{max-width:100%;min-width:0;box-sizing:border-box}.project-image-upload{margin:8px 0}.project-image-status{display:block;font-size:.85rem;color:#505c46}
@media(max-width:650px){.field-grid{grid-template-columns:minmax(0,1fr)}}
CSS;
 if($ext==='js'){$data=str_replace('fetch("/api/content"','fetch(window.atwArchWeb.api',$data);$data=str_replace('"content-type":"application/json"','"content-type":"application/json","X-WP-Nonce":window.atwArchWeb.nonce',$data);$data=str_replace('location.pathname !== "/" && location.pathname !== "/index.html"','!window.atwArchWeb.home',$data);$data=str_replace('const projects = document.querySelectorAll("[data-category]");','',$data);$data=str_replace('for (const project of projects)','for (const project of document.querySelectorAll("[data-category]"))',$data);$data=str_replace(['image.src=logoSource','link.href=project.href||"#contact"','image.src=project.image||""','image.src=person.image||""','esc(currentLogo)'],['image.src=atwResolve(logoSource)','link.href=atwResolve(project.href||"#contact")','image.src=atwProjectImage(project.image||"",project.name)','image.src=atwResolve(person.image||"")','esc(atwResolve(currentLogo))'],$data);if($file==='site.js'){
 // Branding already exists in the delivered HTML; do not rebuild it asynchronously.
 $data=preg_replace('~^[ \t]*for\(const brand of document\.querySelectorAll\("\.brand,\.footer-brand>a"\)\)\{[^\r\n]*\}\s*$~m','',$data,1);

 $data=str_replace('setText(document.querySelector(".footer-contact span"),content.contact.address);','setText(document.querySelector(".footer-contact span"),content.contact.address);atwSocial(content.contact);',$data);
 $data.=<<<'JS'

function atwSocial(contact){
 const footer=document.querySelector('.footer-contact');if(!footer)return;
 footer.querySelector('.footer-social')?.remove();
 const row=document.createElement('div');row.className='footer-social';
 const icons={
  linkedin:`<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="1" y="1" width="22" height="22" rx="3.2" fill="#0A66C2"/><circle cx="6.2" cy="8" r="1.35" fill="#fff"/><rect x="5.05" y="10.05" width="2.3" height="7.9" fill="#fff" rx=".45"/><path d="M10 10.05h2.2v1.08c.58-.86 1.46-1.32 2.7-1.32 2.33 0 3.6 1.4 3.6 4.06v4.08h-2.36v-3.71c0-1.27-.45-2.13-1.69-2.13-1.08 0-1.77.73-2.06 1.43-.11.27-.14.64-.14 1.01v3.4H10z" fill="#fff"/></svg>`,
  instagram:`<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><defs><linearGradient id="atwInstaGrad" x1="0%" y1="100%" x2="100%" y2="0%"><stop offset="0%" stop-color="#F58529"/><stop offset="35%" stop-color="#FEDA77"/><stop offset="60%" stop-color="#DD2A7B"/><stop offset="85%" stop-color="#8134AF"/><stop offset="100%" stop-color="#515BD4"/></linearGradient></defs><rect x="1.5" y="1.5" width="21" height="21" rx="5.3" fill="url(#atwInstaGrad)"/><rect x="6.35" y="6.35" width="11.3" height="11.3" rx="3.25" fill="none" stroke="#fff" stroke-width="1.8"/><circle cx="12" cy="12" r="3.05" fill="none" stroke="#fff" stroke-width="1.8"/><circle cx="17.25" cy="6.95" r="1.15" fill="#fff"/></svg>`,
  whatsapp:`<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#25D366" d="M12 1a11 11 0 0 0-9.6 16.4L1 23l5.8-1.5A11 11 0 1 0 12 1Z"/><path fill="#fff" d="M8.4 6.1c-.5-.2-1.1 0-1.5.5-1.8 2 .1 5.6 2.1 7.6 2 2 5.7 4 7.7 2.1.5-.4.7-1 .5-1.5l-2.6-1.3c-.4-.2-.7 0-.9.3l-.8 1c-1.9-.8-3.3-2.2-4.1-4.1l1-.8c.3-.2.5-.5.3-.9L8.4 6.1Z"/></svg>`,
  facebook:`<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="11" fill="#1877F2"/><path d="M13.45 20v-6.15h2.2l.33-2.56h-2.53V9.66c0-.74.2-1.25 1.27-1.25h1.36V6.12c-.24-.03-1.04-.1-1.99-.1-1.97 0-3.32 1.2-3.32 3.42v1.85H8.55v2.56h2.22V20z" fill="#fff"/></svg>`
 };
 for(const [key,label] of [['linkedin','LinkedIn'],['instagram','Instagram'],['facebook','Facebook'],['whatsapp','WhatsApp']]){
  if(!contact[key])continue;let url;try{url=new URL(key==='whatsapp'?'https://wa.me/'+contact[key]:contact[key]);if(!['https:','http:'].includes(url.protocol))continue;}catch{continue;}
  const a=document.createElement('a');a.href=url.href;a.target='_blank';a.rel='noopener noreferrer';a.setAttribute('aria-label',label);a.title=label;a.className='social-'+key;
  a.innerHTML=icons[key];row.append(a);
 }
 if(row.childElementCount)footer.append(row);
}
JS;
  $data=str_replace('type.textContent=project.type;', 'type.textContent=String(project.type||"").replace(/^(?:Consultancy|Drawing) record\s*·\s*/i, "");',$data);
  $data=str_replace('const link=document.createElement("a");link.className="project";link.href=atwResolve(project.href||"#contact");','const link=document.createElement("div");link.className="project";', $data);
  $data=str_replace('if(custom&&Array.isArray(content.customSections))','if(custom&&Array.isArray(content.customSections))',$data);
  $data=str_replace('const aboutTitle =',"atwPortfolioNote();\n  const aboutTitle =",$data);
 $data=str_replace('article.append(number,h,p);return article;', 'const image=atwServiceImage(item.title,item.image);if(image)article.append(image);article.append(number,h,p);return article;', $data);
 $data=<<<'JS'
function atwPortfolioNote(){
 const grid=document.querySelector(".projects");if(!grid)return;
 grid.parentElement.querySelector(".portfolio-image-note")?.remove();

}
function atwProjectImage(value,title){
 const raw=String(value||"");
 const map=window.atwArchWeb.map||{};
 const fallbacks=window.atwArchWeb.projectImages||{};
 const fallback=fallbacks[String(title||"").trim()]||"";
 let key=raw.replace(/^\//,"");
 try{const u=new URL(raw,location.href);const legacy=u.searchParams.get("atw_archweb_file");if(legacy)key=legacy;}catch{}
 if(Object.prototype.hasOwnProperty.call(map,key))return map[key];
 if(!raw)return fallback;
 return atwResolve(raw);
}
function atwServiceImage(title,custom){
 const key=String(title||"").trim().toLowerCase();
 const keys=["architecture","interior design","renovation & adaptation","design consultation"];
 const index=keys.indexOf(key);
 const src=custom?atwResolve(custom):(window.atwArchWeb.serviceImages[index]||"");
 if(!src)return null;
 const image=document.createElement("img");image.className="service-thumbnail";image.src=src;image.alt="";image.loading="lazy";image.decoding="async";return image;
}
for(const card of document.querySelectorAll('.projects .project')){
 const title=card.querySelector('.project-name')?.textContent||'';
 const image=card.querySelector('img');
 if(image)image.src=atwProjectImage(image.getAttribute('src')||'',title);
}
atwPortfolioNote();
for(const card of document.querySelectorAll(".service-grid article")){const image=atwServiceImage(card.querySelector("h3")?.textContent);if(image)card.prepend(image);}
JS
 . "\n".$data;
 }
 if($file==='admin.js'){
 $data=str_replace('function render(){','function render(){if(activeTab==="reviews"){atwReviewsRender();return;}',$data);
 $data=str_replace('async function saveContent(success="Saved · site updated"){','async function saveContent(success="Saved · site updated"){if(activeTab==="reviews")return atwSaveReviews();',$data);
 $data=str_replace('body:JSON.stringify(content)','body:JSON.stringify(Object.fromEntries(Object.entries(content).filter(([key])=>key!=="reviews")))',$data);
 $data=str_replace(['${input("Detail page link",`projects.${i}.href`,x.href)}','+input("Detail page link",`projects.${i}.href`,x.href)'],'',$data);
 $data=str_replace('input("Image path or URL",`projects.${i}.image`,x.image)','atwImageUpload(x,i,"projects","Project image")',$data);
 $data=str_replace('Manage project cards, categories, image paths, and detail page links.','Manage project cards, categories and images.',$data);
 $data=str_replace('async function saveContent(success="Saved · site updated"){','async function saveContent(success="Saved · site updated"){if(atwUploadPending){status.textContent="Please finish the image upload first.";return;}',$data);
 $data.=<<<'JS'

function atwImageUpload(item,i,group,label){
 const index=["architecture","interior design","renovation & adaptation","design consultation"].indexOf(String(item.title||"").trim().toLowerCase());
 const src=atwResolve(item.image||"")||(group==="services"?window.atwArchWeb.serviceImages[index]:group==="projects"?window.atwArchWeb.projectImages[item.name]:"");
 return `<div class="field full"><label>${esc(label)}</label>${src?`<img class="project-image-preview" src="${esc(src)}" alt="Current image">`:''}<input class="project-image-upload" type="file" accept="image/jpeg,image/png,image/webp" data-project-upload="${i}" data-image-group="${group}" aria-label="Upload ${esc(label)}"><small class="upload-hint">JPG, PNG or WebP · Maximum 8 MB.</small><span class="project-image-status" role="status"></span></div>`;
}
let atwUploadPending=false;
editor.addEventListener('change',async event=>{
 const el=event.target;if(!el.matches('[data-project-upload]')||atwUploadPending)return;
 const file=el.files?.[0];if(!file)return;
 const group=el.dataset.imageGroup; if(!["projects","services","team","reviews"].includes(group))return; const project=content[group][Number(el.dataset.projectUpload)];if(!project)return;
 const msg=el.parentElement.querySelector('.project-image-status');
 if(file.size>8*1024*1024||!['image/jpeg','image/png','image/webp'].includes(file.type)){msg.textContent='Choose a JPG, PNG or WebP image up to 8 MB.';return;}
 const btn=document.querySelector('#save-button');atwUploadPending=true;btn.disabled=true;el.disabled=true;msg.textContent='Uploading…';
 try{const form=new FormData();form.append('image',file);const response=await fetch(window.atwArchWeb.uploadApi,{method:'POST',headers:{'X-WP-Nonce':window.atwArchWeb.nonce},body:form});const result=await response.json();if(!response.ok||!result.url)throw new Error(result.message||'Upload failed');if(!content[group].includes(project))throw new Error('Item was removed before upload completed.');project.image=result.url;status.textContent='Image uploaded · Save changes';if(activeTab===group)render();}
 catch(e){msg.textContent=e.message||'Upload failed';}finally{atwUploadPending=false;btn.disabled=false;el.disabled=false;}
});
JS;
 }
 if($file==='admin.js')$data.="\n".file_get_contents(__DIR__.'/assets/reviews-admin.js');
 if($file==='admin.js')$data.="\n".file_get_contents(__DIR__.'/assets/founder-media-admin.js');
 if($file==='admin.js')$data=str_replace('input("Office address","contact.address",content.contact.address,true,true)', 'input("Office address","contact.address",content.contact.address,true,true)+input("LinkedIn ID or profile URL","contact.linkedin",content.contact.linkedin||"")+input("Instagram ID or profile URL","contact.instagram",content.contact.instagram||"")+input("Facebook ID or profile URL","contact.facebook",content.contact.facebook||"")+input("WhatsApp No.","contact.whatsapp",content.contact.whatsapp||"")', $data);
 if($file==='admin.js')$data=str_replace('input("Portrait image path or URL",`team.${i}.image`,x.image)','atwImageUpload(x,i,"team","Portrait image")',$data);
 if($file==='admin.js')$data=str_replace('input("Description",`services.${i}.description`,x.description,true,true)', 'atwImageUpload(x,i,"services","Service image")+input("Description",`services.${i}.description`,x.description,true,true)', $data);
 $data='const atwResolve=v=>window.atwArchWeb.map[String(v||"").replace(/^\\//,"")]||v;' . "\n".$data;}
 header('Content-Type: '.$mimes[$ext]);header('X-Content-Type-Options: nosniff');echo $data;exit;
 }
 $section=atw_section();if(!$section)return;if($section==='admin'){if(!is_user_logged_in()){wp_safe_redirect(atw_firm_login_url());exit;}if(!current_user_can('manage_options'))wp_die('Access denied','',['response'=>403]);atw_archweb_render('admin.html');}
 if($section==='home')atw_archweb_render('index.html');
 $anchors=['about'=>'studio','projects'=>'work','services'=>'services','team'=>'team','contact'=>'contact'];if(isset($anchors[$section])){wp_safe_redirect(atw_url('home').'#'.$anchors[$section]);exit;}
},0);
