<?php $ltple = LTPLE_Client::instance();  ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

    <head>

		<meta charset="<?php bloginfo( 'charset' ); ?>">

		<meta name="robots" content="noindex">

		<title><?php echo esc_html( wp_strip_all_tags( single_post_title('',false) ) ); ?></title>
	
		<style>
		
			img {
				
				width:100%;
				height:auto;
			}
		
		</style>	
			
	</head>
    
	<body style="padding:0;margin:0;display:inline-block;width:100%;text-align:center;">
		
		<?php 
		
		if ( have_posts() ) : while ( have_posts() ) : the_post();
			
			$post_id = get_the_ID();
			
			$alt_url = $ltple->layer->get_thumbnail_url($post_id,'full');
			
			echo '<img src="' . esc_url($ltple->layer->get_preview_image_url($post_id,'full',$alt_url)) . '" alt="' . esc_attr( wp_strip_all_tags( get_the_title($post_id) ) ) . '">';
			

		endwhile; endif;
	?>
	
    </body>
</html>