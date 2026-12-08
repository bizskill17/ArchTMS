<?php
if (!defined('ABSPATH')) exit;
function atw_reviews_demo(){
 $projects=['AGBPS Auditorium','Indian Bank Interior','Model Anganwadi Centre','PEB Warehouse, Tinsukia'];
 $messages=['Thoughtful space planning, attention to acoustics and a refined approach to auditorium design.','A professional approach to creating functional, comfortable and modern commercial interiors.','A creative approach to designing welcoming, child-friendly and practical learning spaces.','Well-considered industrial planning with a focus on functionality and efficient space utilisation.'];
 $rows=[];foreach($projects as $i=>$project){$rows[]=['name'=>'Sample review '.($i+1),'project'=>$project,'designation'=>'Demo content — not actual client feedback','image'=>'','review'=>$messages[$i],'rating'=>5,'order'=>$i+1,'visible'=>true];}return $rows;
}
function atw_reviews_read(){ $v=get_option('atw_reviews',null); if($v===null||$v===false){$v=atw_reviews_demo();add_option('atw_reviews',$v,'',false);}return is_array($v)?$v:[]; }
function atw_reviews_public(){ $v=array_values(array_filter(atw_reviews_read(),function($r){return !empty($r['visible']);})); usort($v,function($a,$b){return $a['order']<=>$b['order'];});return $v; }
add_action('rest_api_init',function(){
 register_rest_route('atw-archweb/v1','/reviews',[
 ['methods'=>'GET','permission_callback'=>function(){return current_user_can('manage_options');},'callback'=>function(){return rest_ensure_response(atw_reviews_read());}],
 ['methods'=>'POST','permission_callback'=>function(){return current_user_can('manage_options');},'callback'=>function($req){
 $rows=$req->get_json_params();if(!is_array($rows)||count($rows)>100||array_values($rows)!==$rows)return new WP_Error('invalid_reviews','Invalid review list.',['status'=>400]);$out=[];
 foreach($rows as $r){if(!is_array($r))return new WP_Error('invalid_review','Invalid review.',['status'=>400]);foreach(['name','project','designation','image','review'] as $k){if(!isset($r[$k])||!is_string($r[$k]))return new WP_Error('invalid_review','Invalid review fields.',['status'=>400]);}
 $name=sanitize_text_field($r['name']);$review=sanitize_textarea_field($r['review']);$rating=filter_var($r['rating']??null,FILTER_VALIDATE_INT);$order=filter_var($r['order']??null,FILTER_VALIDATE_INT);
 if(!$name||!$review||$rating===false||$rating<1||$rating>5||$order===false||$order<0||$order>9999||!is_bool($r['visible']??null))return new WP_Error('invalid_review','Enter a client name, review, rating (1–5) and valid display order.',['status'=>400]);
 $out[]=['name'=>$name,'project'=>sanitize_text_field($r['project']),'designation'=>sanitize_text_field($r['designation']),'image'=>esc_url_raw($r['image'],['https','http']),'review'=>$review,'rating'=>$rating,'order'=>$order,'visible'=>$r['visible']];}
 update_option('atw_reviews',$out,false);return ['ok'=>true];}]
 ]);
});
function atw_reviews_html(){ $rows=atw_reviews_public();if(!$rows)return '';ob_start(); ?>
<section class="atw-reviews" id="reviews"><div class="wrap"><p class="label"><span></span> Client reviews</p><h2>What our<br><em>clients say.</em></h2><div class="atw-review-track" tabindex="0" aria-label="Client reviews">
<?php foreach($rows as $r): ?><article class="atw-review-card"><p class="atw-review-stars" aria-label="<?php echo esc_attr($r['rating']); ?> out of 5 stars"><?php echo esc_html(str_repeat('★',$r['rating']).str_repeat('☆',5-$r['rating'])); ?></p><blockquote><?php echo esc_html($r['review']); ?></blockquote><div class="atw-review-person"><?php if($r['image']): ?><img src="<?php echo esc_url($r['image']); ?>" alt="" loading="lazy"><?php endif; ?><div><strong><?php echo esc_html($r['name']); ?></strong><?php if($r['designation']): ?><small><?php echo esc_html($r['designation']); ?></small><?php endif; ?><?php if($r['project']): ?><small><?php echo esc_html($r['project']); ?></small><?php endif; ?></div></div></article><?php endforeach; ?></div></div></section>
<?php return ob_get_clean(); }
