<?php if (!defined('ABSPATH')) { exit; }
$section=atw_section();
$firm=atw_value('firm_name') ?: get_bloginfo('name');
$project=null;
if ($section==='projects' && isset($_GET['project'])) {
    $slug=sanitize_title(wp_unslash($_GET['project']));
    $project=get_page_by_path($slug, OBJECT, 'atw_project');
    if (!$project || $project->post_status!=='publish') { status_header(404); $project=null; }
}
$title=$project ? $project->post_title : (atw_pages()[$section] ?? 'Website');
?><!doctype html><html <?php language_attributes(); ?>><head>
<meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="<?php echo esc_attr(wp_strip_all_tags($section==='home' ? atw_value('intro') : ($project ? $project->post_content : $firm . ' - ' . $title))); ?>">
<title><?php echo esc_html($title . ' | ' . $firm); ?></title>
<link rel="stylesheet" href="<?php echo esc_url(ATW_URL.'assets/site.css'); ?>?v=1.4.0">
<style>:root{--accent:<?php echo esc_html(preg_match('/^#[0-9a-fA-F]{6}$/',atw_value('accent')) ? atw_value('accent') : '#bc744e'); ?>}</style>
</head><body class="public-site"><header class="site-header"><a class="brand" href="<?php echo esc_url(atw_url()); ?>">
<?php if (atw_value('logo') && !atw_value('hide_logo')): ?><img src="<?php echo esc_url(atw_value('logo')); ?>" alt="<?php echo esc_attr($firm); ?>"><?php endif; ?><span><?php echo esc_html($firm); ?></span></a>
<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Toggle navigation"><span aria-hidden="true">☰</span></button><nav id="main-nav" aria-label="Main navigation"><?php foreach (array('home','projects','services','team','about','contact') as $tab): ?><a <?php echo $section===$tab?'aria-current="page"':''; ?> href="<?php echo esc_url(atw_url($tab)); ?>"><?php echo esc_html(atw_pages()[$tab]); ?></a><?php endforeach; ?></nav></header>
<main>
<?php if ($section==='home'): ?>
<section class="hero" <?php if (atw_value('hero')): ?>style="background-image:linear-gradient(90deg,rgba(16,20,24,.76),rgba(16,20,24,.2)),url('<?php echo esc_url(atw_value('hero')); ?>')"<?php endif; ?>>
<div class="container"><p class="eyebrow">Architecture &amp; Interiors</p><h1><?php echo esc_html(atw_value('tagline')); ?></h1><div class="lead"><?php echo wp_kses_post(wpautop(atw_value('intro'))); ?></div></div></section>
<section class="container section studio-intro"><p class="eyebrow">The studio</p><h2>Design with purpose.</h2><div class="prose"><?php echo wp_kses_post(wpautop(atw_value('about'))); ?></div><a class="text-link" href="<?php echo esc_url(atw_url('about')); ?>">Discover our studio →</a></section><section class="container section"><p class="eyebrow">Selected work</p><h2>Projects</h2><div class="cards"><?php foreach (array_slice(atw_records('project'),0,3) as $item): atw_card($item,'project'); endforeach; ?></div><p><a class="text-link" href="<?php echo esc_url(atw_url('projects')); ?>">View all projects →</a></p></section>
<section class="container section"><p class="eyebrow">What we do</p><h2>Our services</h2><div class="cards"><?php foreach (array_slice(atw_records('service'),0,3) as $item): atw_card($item,'service'); endforeach; ?></div></section>
<?php if(atw_value('process')): ?><section class="container section"><h2>Our process</h2><div class="prose"><?php echo wp_kses_post(wpautop(atw_value('process'))); ?></div></section><?php endif; ?>
<?php elseif ($section==='about'): ?><section class="container section narrow"><p class="eyebrow">Our practice</p><h1>About <?php echo esc_html($firm); ?></h1><div class="prose"><?php echo wp_kses_post(wpautop(atw_value('about'))); ?></div></section>
<?php if(atw_value('founder_name') || atw_value('founder_bio')): ?><section class="container section founder"><div><p class="eyebrow">Founder</p><h2><?php echo esc_html(atw_value('founder_name')); ?></h2><div class="prose"><?php echo wp_kses_post(wpautop(atw_value('founder_bio'))); ?></div></div><?php if(atw_value('founder_photo')): ?><img src="<?php echo esc_url(atw_value('founder_photo')); ?>" alt="<?php echo esc_attr(atw_value('founder_name')); ?>"><?php endif; ?></section><?php endif; ?>
<?php if(atw_value('founder_video')): ?><section class="container section founder-video"><?php $video=atw_value('founder_video'); if(preg_match('/\.mp4(?:\?|$)/i',$video)): ?><video controls playsinline preload="metadata" src="<?php echo esc_url($video); ?>"></video><?php else: $embed=wp_oembed_get($video); if($embed): echo $embed; else: ?><a href="<?php echo esc_url($video); ?>">Watch video</a><?php endif; endif; ?></section><?php endif; ?>
<?php elseif ($section==='projects'): ?><section class="container section"><p class="eyebrow">Portfolio</p><?php if ($project): ?><p><a class="text-link" href="<?php echo esc_url(atw_url('projects')); ?>">← All projects</a></p><h1><?php echo esc_html($project->post_title); ?></h1><?php $location=get_post_meta($project->ID,'atw_location',true); if ($location): ?><p class="muted"><?php echo esc_html($location); ?></p><?php endif; if (atw_image($project->ID)): ?><img class="project-photo" src="<?php echo esc_url(atw_image($project->ID)); ?>" alt="<?php echo esc_attr($project->post_title); ?>"><?php endif; ?><div class="prose"><?php echo wp_kses_post(wpautop($project->post_content)); ?></div>
<?php else: ?><h1>Our projects</h1><div class="cards"><?php foreach (atw_records('project') as $item): atw_card($item,'project'); endforeach; ?></div><?php endif; ?></section>
<?php elseif ($section==='services' || $section==='team'): ?><section class="container section"><p class="eyebrow"><?php echo $section==='team'?'People':'Expertise'; ?></p><h1><?php echo esc_html(atw_pages()[$section]); ?></h1><div class="cards"><?php foreach (atw_records($section==='team'?'person':'service') as $item): atw_card($item,$section==='team'?'person':'service'); endforeach; ?></div></section>
<?php elseif ($section==='contact'): ?><section class="container section"><p class="eyebrow">Start a conversation</p><h1>Contact us</h1><div class="contact-layout"><div><p><?php echo esc_html(atw_value('address')); ?></p><p><a href="mailto:<?php echo esc_attr(atw_value('email')); ?>"><?php echo esc_html(atw_value('email')); ?></a></p><p><?php echo esc_html(atw_value('phone')); ?></p></div><form method="post" class="form"><?php wp_nonce_field('atw_contact','atw_nonce'); ?><div class="trap" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<?php $sent=sanitize_key(wp_unslash($_GET['sent'] ?? '')); if ($sent==='yes'): ?><p role="status">Thank you. Your message has been received.</p><?php elseif ($sent): ?><p role="alert">Please check your details or try again shortly.</p><?php endif; ?>
<label>Name<input name="name" required maxlength="150"></label><label>Email<input name="email" type="email" required maxlength="190"></label><label>Phone<input name="phone" maxlength="30"></label><label>Message<textarea name="message" required maxlength="5000" rows="6"></textarea></label><button class="button">Send enquiry</button></form></div></section><?php endif; ?>
</main><footer><div class="container"><span><?php echo esc_html($firm); ?> © <?php echo esc_html(wp_date('Y')); ?></span><a href="<?php echo esc_url(atw_url('contact')); ?>">Get in touch</a></div></footer><script>const toggle=document.querySelector(".menu-toggle"),nav=document.querySelector("#main-nav");toggle.addEventListener("click",()=>{const open=toggle.getAttribute("aria-expanded")==="true";toggle.setAttribute("aria-expanded",String(!open));nav.classList.toggle("is-open",!open);}); document.addEventListener("keydown",e=>{if(e.key==="Escape"){toggle.setAttribute("aria-expanded","false");nav.classList.remove("is-open");}});</script></body></html>
<?php
function atw_card($post,$kind) {
    $url=$kind==='project' ? add_query_arg('project',$post->post_name,atw_url('projects')) : '';
    echo '<article class="card">';
    if (atw_image($post->ID)) { echo ($url ? '<a class="project-image-link" href="'.esc_url($url).'">' : '').'<img loading="lazy" src="'.esc_url(atw_image($post->ID)).'" alt="'.esc_attr($post->post_title).'">'.($url ? '</a>' : ''); }
    echo '<div class="card-body"><h3>'.esc_html($post->post_title).'</h3>';
    if ($kind==='person') { echo '<p class="eyebrow">'.esc_html(get_post_meta($post->ID,'atw_role',true)).'</p>'; }
    echo '<div class="muted">'.esc_html(wp_trim_words(wp_strip_all_tags($post->post_content),25)).'</div>';
    if ($url) { echo '<p><a class="text-link" href="'.esc_url($url).'">View project →</a></p>'; }
    echo '</div></article>';
}
