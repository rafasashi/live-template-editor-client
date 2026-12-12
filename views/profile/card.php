<?php 

$ltple = LTPLE_Client::instance();

if (ob_get_level()){

    ob_clean();
}


// get site name

$site_name = ucfirst(get_bloginfo('name'));

// get site logo

$site_logo = ( !empty($ltple->settings->options->logo_url) ? $ltple->settings->options->logo_url : $ltple->assets_url . 'images/home.png' );

// get site icon

$site_icon = get_site_icon_url(512,WP_CONTENT_URL .  '/favicon.jpeg');

// get page title

$title = wp_strip_all_tags($ltple->profile->name);

// get description

$description = wp_trim_words( wp_strip_all_tags( get_user_meta($ltple->profile->id, 'description', true) ), 50, '…' );

if( empty($description) ){
    
    $description = sprintf( __('%1$s on %2$s','live-template-editor-client'), $title, $site_name );
}

$canonical_url = $ltple->profile->get_canonical_url();

$sitemap_url = trailingslashit($ltple->urls->home) . 'wp-sitemap.xml';
$feed_url 	 = trailingslashit($ltple->urls->home) . 'feed/';

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
	<head>
		
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		
		<title><?php echo esc_html($title . ' • ' . $site_name); ?></title>
		
		<link rel="icon" href="<?php echo esc_url($site_icon); ?>" />
		
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.2.0/css/font-awesome.min.css">
		
		<?php if( function_exists('wp_robots') ) wp_robots(); ?>
		
		<link rel="canonical" href="<?php echo esc_url($canonical_url); ?>" />
		
		<meta name="description" content="<?php echo esc_attr($description); ?>" />
		<meta name="author" content="<?php echo esc_attr($title); ?>" />
		
		<meta property="og:site_name" content="<?php echo esc_attr($site_name); ?>" />
		<meta property="og:locale" content="<?php echo esc_attr(get_locale()); ?>" />
		<meta property="og:type" content="profile" />
		<meta property="og:title" content="<?php echo esc_attr($title); ?>" />
		<meta property="og:description" content="<?php echo esc_attr($description); ?>" />
		<meta property="og:url" content="<?php echo esc_url($canonical_url); ?>" />
		
		<meta name="twitter:card" content="summary" />
		<meta name="twitter:title" content="<?php echo esc_attr($title); ?>" />
		<meta name="twitter:description" content="<?php echo esc_attr($description); ?>" />
		
		<link rel="sitemap" href="<?php echo esc_url($sitemap_url); ?>" type="application/xml" />
		<link rel="alternate" href="<?php echo esc_url($feed_url); ?>"  type="application/rss+xml" title="RSS Feed" />
		
		<?php echo $ltple->profile->get_profile_schema($description); ?>
		
		<style><?php echo $ltple->profile->get_card_style(); ?></style>
	
	</head>
	<body>
	<?php wp_body_open(); ?>
		<div id="wrapper">
		
		  <div id="content">
		  
			<a id="logo" href="<?php echo $ltple->urls->primary; ?>">
			
				<img src="<?php echo esc_url($site_logo); ?>" alt="<?php echo esc_attr($site_name); ?>">
			
			</a>		  
					  
			<div id="card">
			  <div id="front">
				<div id="arrow"><i class="fa fa-arrow-left"></i></div>
				<div id="top-pic"></div>
				<div id="avatar"></div>
				<div id="info-box">
				  <div class="info">
					<h1><?php echo esc_html($ltple->profile->name); ?></h1>
					
					<h2>
						
						<?php

							echo'<span class="fa fa-star" aria-hidden="true"></span>'; 
							
							if( $ltple->settings->is_enabled('ranking') ){
							
								echo $ltple->stars->get_count($ltple->profile->id);
							}
							
						?>
					
					</h2>
					
				  </div>
				</div>
				<div id="social-bar">
				  <a href="javascript:void" class="more-info">
					<i class="fa fa-user"></i> Flip
				  </a>
				</div>
			  </div>
			  <div id="back">
				<div class="back-info">
					<h3>About</h3>
					<p><?php echo $description; ?></p>
					<a href="<?php echo $ltple->profile->url . '/about/'; ?>">Read More</a>
				</div>
				<div id="social-bar">
				
				  <a href="javascript:void" class="more-info">
					<i class="fa fa-undo"></i>
				  </a>
				</div>
			  </div>
			</div>
			<div id="background">
			  <div id="background-image"></div>
			</div>
		  </div>
		</div>
	
		<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/2.1.3/jquery.min.js"></script>
	
		<script>

			$(window).load(function(){
				
			  $('#wrapper').addClass('loaded');
			})

			$('.more-info').click(function(){
				
			  $("#card").toggleClass('flip');
			  $('#arrow').remove();
			});
			
			$('#background').click(function(){
				
			  $('#card').removeClass('flip');
			})
		
		</script>
	
	</body>
</html>

<?php exit; ?>