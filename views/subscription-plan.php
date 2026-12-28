<?php

$ltple = LTPLE_Client::instance();

if( !empty($_GET['output']) && $_GET['output'] == 'widget' ){

	get_header();

	echo do_shortcode( '[subscription-plan id="' . $post->ID . '" widget="true"]' );

	get_footer();

	return;
}

// header styles: the same as the single post header of the blog, in the accent of the theme or the main color

add_action( 'wp_enqueue_scripts', function() use( $ltple ){

	$color = !empty($ltple->settings->mainColor) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i',trim($ltple->settings->mainColor)) ? trim($ltple->settings->mainColor) : '#333';

	wp_register_style( $ltple->_token . '-plan-header', false, array() );
	wp_enqueue_style( $ltple->_token . '-plan-header' );

	wp_add_inline_style( $ltple->_token . '-plan-header', '

		.plan-page{
			--plan-accent:var(--ltple-accent,' . $color . ');
		}
		.plan-page .plan-header{
			padding:48px 0 28px;
			background:linear-gradient(180deg, rgba(24, 47, 66, 0.05), rgba(24, 47, 66, 0));
		}
		.plan-page .plan-meta{
			display:flex;
			flex-wrap:wrap;
			align-items:center;
			gap:10px 16px;
			margin:0 0 16px;
			font-size:.85rem;
			line-height:1.4;
			color:#5f6b76;
		}
		.plan-page .plan-terms{
			display:flex;
			flex-wrap:wrap;
			gap:6px;
		}
		.plan-page .plan-terms a,
		.plan-page .plan-terms span{
			display:inline-block;
			padding:4px 12px;
			border-radius:999px;
			background:var(--plan-accent);
			color:#fff;
			font-size:.72rem;
			font-weight:600;
			letter-spacing:.06em;
			text-transform:uppercase;
			text-decoration:none;
			transition:opacity .15s ease;
		}
		.plan-page .plan-terms a:hover,
		.plan-page .plan-terms a:focus{
			opacity:.85;
			color:#fff;
		}
		.plan-page .plan-terms .plan-current{
			background:#fff;
			color:var(--plan-accent);
			box-shadow:inset 0 0 0 1px var(--plan-accent);
		}
		.plan-page .plan-info{
			display:flex;
			flex-wrap:wrap;
			align-items:baseline;
			gap:4px 8px;
		}
		.plan-page .plan-info-price{
			font-size:1.05rem;
			font-weight:700;
			color:#1b2430;
		}
		.plan-page .plan-info-sep{
			opacity:.5;
		}
		.plan-page .plan-info a{
			color:inherit;
			font-weight:600;
			text-decoration:none;
		}
		.plan-page .plan-info a:hover,
		.plan-page .plan-info a:focus{
			color:var(--plan-accent);
		}
		.plan-page #plan_title{
			position:relative;
			margin:0;
			padding:0 0 20px;
			font-size:clamp(1.75rem, 1.2rem + 2.4vw, 2.9rem);
			font-weight:800;
			line-height:1.15;
			letter-spacing:-.02em;
			color:#1b2430;
			overflow-wrap:break-word;
		}
		.plan-page #plan_title:after{
			content:"";
			position:absolute;
			left:0;
			bottom:0;
			width:64px;
			height:4px;
			border-radius:2px;
			background:var(--plan-accent);
		}
		.plan-page #plan_thumb{
			padding-bottom:8px;
		}
		.plan-page #plan_thumb img{
			display:block;
			width:100%;
			height:auto;
			border-radius:12px;
			box-shadow:0 10px 30px -12px rgba(0, 0, 0, .35);
		}
		@media (max-width: 767px){
			.plan-page .plan-header{
				padding:28px 0 20px;
			}
		}
	');
});

get_header();

$plan = $ltple->plan->get_plan_info($post);

$title = wp_strip_all_tags($post->post_title);

// commercial info above the title: the plan pill, the price, a link to compare the plans

$plans_url = !empty($ltple->urls->plans) ? $ltple->urls->plans : '';

$info_items = array();

if( !empty($plan['price_tag']) ){

	$info_items[] = '<span class="plan-info-price">' . esc_html( !empty($plan['price_tags']) ? implode( ' ' . __( 'or', 'live-template-editor-client' ) . ' ', $plan['price_tags'] ) : $plan['price_tag'] ) . '</span>';
}

// what the plan includes besides the price (team seats, license of the exports...): the add-ons add theirs with the ltple_plan_info_items filter

$info_items = apply_filters( 'ltple_plan_info_items', $info_items, $plan );

if( !empty($plans_url) ){

	$info_items[] = '<a href="' . esc_url($plans_url) . '">' . esc_html__( 'Compare plans', 'live-template-editor-client' ) . '</a>';
}

echo '<article class="plan-page" id="plan-' . $post->ID . '">';

	echo '<header class="plan-header">';

		echo '<div class="container">';

			echo '<div class="plan-meta">';

				echo '<div class="plan-terms">';

					echo '<span>' . esc_html__( 'Subscription plan', 'live-template-editor-client' ) . '</span>';

					if( !empty($plan['user_has_plan']) ){

						echo '<span class="plan-current">' . esc_html__( 'Your plan', 'live-template-editor-client' ) . '</span>';
					}

				echo '</div>';

				if( !empty($info_items) ){

					echo '<div class="plan-info">' . implode( '<span class="plan-info-sep" aria-hidden="true">&middot;</span>', $info_items ) . '</div>';
				}

			echo '</div>';

			echo '<h1 id="plan_title">' . esc_html($title) . '</h1>';

		echo '</div>';

	echo '</header>';

	if( has_post_thumbnail($post) ){

		echo '<div id="plan_thumb">';

			echo '<div class="container">';

				echo get_the_post_thumbnail( $post, 'full', array(

					'alt'           => $title,
					'sizes'         => '(min-width: 1200px) 1140px, 100vw',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'decoding'      => 'async',
				));

			echo '</div>';

		echo '</div>';
	}

	echo '<div class="container">';

		echo '<div id="plan_description" class="entry-content panel-body mt-4">';

			echo apply_filters( 'the_content', $post->post_content);

		echo '</div>';

		echo do_shortcode( '[subscription-plan id="' . $post->ID . '" thumb="true"]' );

	echo '</div>';

echo '</article>';

get_footer();
