<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Storefront of the profiles selling products: a home page built from the catalog when no
 * home page is attached, and a footer on every tab. Off unless ltple_enable_storefront is on.
 */

class LTPLE_Client_Storefront {

	private $parent;

	var $product_type 	= 'user-product';
	var $post_type 		= 'user-post';

	var $catalogs = array();

	public function __construct ( $parent ) {

		$this->parent = $parent;

		if( get_option('ltple_enable_storefront') !== 'on' ) return;

		add_filter('ltple_profile_home_fallback',array($this,'filter_home'),10,2);

		add_action('ltple_profile_footer',array($this,'render_footer'));

		add_filter('ltple_profile_schema',array($this,'filter_schema'),10,2);

		add_filter('ltple_header_description',array($this,'filter_description'),10,1);
	}

	/**
	 * The home, about, store and posts tabs have no post to describe them
	 */

	public function filter_description($description){

		$profile = $this->parent->profile;

		if( empty($profile->id) || !empty($profile->tabSlug) || !in_array($profile->tab,array('home','about','store','posts'),true) ) return $description;

		$shop = $this->get_shop($profile->id);

		if( empty($shop['bio']) ) return $description;

		$bio = wp_trim_words($shop['bio'],28,'…');

		if( $profile->tab == 'store' && ( $catalog = $this->get_catalog($profile->id) ) && $catalog['total'] > 1 ){

			$bio = sprintf(__('%1$s pieces from %2$s.','live-template-editor-client'),number_format_i18n($catalog['total']),$shop['name']) . ' ' . $bio;
		}
		elseif( $profile->tab == 'posts' ){

			$bio = sprintf(__('Articles by %s.','live-template-editor-client'),$shop['name']) . ' ' . $bio;
		}

		return $bio;
	}

	public function filter_home($html,$user_id){

		return !empty($html) ? $html : $this->get_home($this->get_shop($user_id));
	}

	public function render_footer($profile){

		if( !empty($profile->id) ){

			echo $this->get_footer($this->get_shop($profile->id));
		}
	}

	public function get_shop($user_id){

		$info = get_user_meta($user_id,'store_info',true);

		return array(

			'id' 		=> intval($user_id),
			'name' 		=> ucfirst(wp_strip_all_tags(get_user_meta($user_id,'nickname',true))),
			'bio' 		=> trim(wp_strip_all_tags(get_user_meta($user_id,'description',true))),
			'url' 		=> untrailingslashit($this->parent->profile->get_user_url($user_id)),
			'avatar' 	=> $this->parent->image->get_avatar_url($user_id),
			'address' 	=> $this->get_operator_address() ?: $this->get_address($info),
			'operator' 	=> $this->get_operator_address(),
		);
	}

	/**
	 * Company selling on behalf of every shop, option ltple_storefront_operator with the
	 * same keys as store_info. When set, its address replaces the ones typed by the sellers.
	 */

	public function get_operator_address(){

		return $this->get_address(get_option('ltple_storefront_operator'));
	}

	/**
	 * Address typed by the seller in the store settings
	 */

	public function get_address($info){

		if( !is_array($info) || empty($info['address_1']) || empty($info['city']) ) return array();

		$address = array();

		foreach( array('name','address_1','address_2','zip','city','state','country') as $key ){

			$value = isset($info[$key]) ? trim(wp_strip_all_tags($info[$key])) : '';

			$address[$key] = $value == '-1' ? '' : $value;
		}

		return $address;
	}

	public function get_catalog($user_id){

		if( !isset($this->catalogs[$user_id]) ){

			$query = new WP_Query(array(

				'post_type' 		=> $this->product_type,
				'post_status' 		=> 'publish',
				'author' 			=> $user_id,
				'posts_per_page' 	=> 13,
				'orderby' 			=> array('date' => 'DESC','ID' => 'DESC'),
				'meta_key' 			=> '_thumbnail_id',
			));

			$this->catalogs[$user_id] = array(

				'total' 	=> intval($query->found_posts),
				'products' 	=> $query->posts,
			);
		}

		return $this->catalogs[$user_id];
	}

	public function get_articles($user_id,$number=3){

		return get_posts(array(

			'post_type' 	=> $this->post_type,
			'post_status' 	=> 'publish',
			'author' 		=> $user_id,
			'numberposts' 	=> $number,
		));
	}

	public function get_price($product){

		$price = floatval(get_post_meta($product->ID,'layerPrice',true));

		if( $price <= 0 ) return __('Price on request','live-template-editor-client');

		$currency = strtoupper(get_post_meta($product->ID,'layerCurrency',true));

		return trim(( !empty($currency) ? $currency : 'USD' ) . ' ' . number_format_i18n($price,( floor($price) == $price ? 0 : 2 )));
	}

	public function get_image($post,$size='medium_large',$eager=false){

		$id = get_post_thumbnail_id($post);

		$url = $id ? wp_get_attachment_image_url($id,$size) : '';

		if( empty($url) ) return '';

		return '<img src="' . esc_url($url) . '" alt="' . esc_attr(wp_strip_all_tags($post->post_title)) . '" ' . ( $eager ? 'fetchpriority="high"' : 'loading="lazy"' ) . ' decoding="async">';
	}

	public function get_title($post){

		return esc_html(trim(wp_strip_all_tags(html_entity_decode($post->post_title,ENT_QUOTES,'UTF-8'))));
	}

	public function get_card($product){

		$html = '<a class="lsf-card" href="' . esc_url(get_permalink($product)) . '">';

			$html .= '<span class="lsf-media">' . $this->get_image($product) . '</span>';

			$html .= '<span class="lsf-card-title">' . $this->get_title($product) . '</span>';

			$html .= '<span class="lsf-price">' . esc_html($this->get_price($product)) . '</span>';

		return $html . '</a>';
	}

	public function get_home($shop){

		$catalog = $this->get_catalog($shop['id']);

		if( empty($catalog['products']) ) return '';

		$products 	= $catalog['products'];
		$store 		= $shop['url'] . '/store/';
		$cover 		= array_shift($products);
		$latest 	= array_slice($products,0,8);
		$spotlight 	= !empty($products[8]) ? $products[8] : $cover;

		// hero

		$html = '<div class="lsf"><section class="lsf-hero"><div class="lsf-hero-text">';

			$html .= '<h1>' . esc_html($shop['name']) . '</h1>';

			if( !empty($shop['bio']) ){

				$html .= '<p>' . esc_html(wp_trim_words($shop['bio'],45,'…')) . '</p>';
			}

			$html .= '<p class="lsf-actions"><a class="lsf-btn" href="' . esc_url($store) . '">' . esc_html(sprintf(_n('View the piece','Shop all %s pieces',$catalog['total'],'live-template-editor-client'),number_format_i18n($catalog['total']))) . '</a>';

			$html .= '<a class="lsf-link" href="' . esc_url($shop['url'] . '/contact/') . '">' . esc_html__('Ask a question','live-template-editor-client') . '</a></p>';

		$html .= '</div><a class="lsf-hero-media" href="' . esc_url(get_permalink($cover)) . '">' . $this->get_image($cover,'large',true);

			$html .= '<span class="lsf-tag">' . $this->get_title($cover) . ' <b>' . esc_html($this->get_price($cover)) . '</b></span>';

		$html .= '</a></section>';

		// latest products

		if( !empty($latest) ){

			$html .= '<section class="lsf-section"><div class="lsf-head"><h2>' . esc_html__('From the collection','live-template-editor-client') . '</h2>';

			$html .= '<a class="lsf-link" href="' . esc_url($store) . '">' . esc_html__('View all','live-template-editor-client') . '</a></div><div class="lsf-grid">';

				foreach( $latest as $product ){

					$html .= $this->get_card($product);
				}

			$html .= '</div></section>';
		}

		// spotlight, large catalogs only

		if( $spotlight !== $cover ){

			$text = !empty($spotlight->post_excerpt) ? $spotlight->post_excerpt : preg_replace('#<table.*?</table>#is','',$spotlight->post_content);

			$html .= '<section class="lsf-spot"><div class="lsf-spot-media">' . $this->get_image($spotlight,'large') . '</div><div class="lsf-spot-text">';

				$html .= '<h2>' . $this->get_title($spotlight) . '</h2>';

				$html .= '<p>' . esc_html(wp_trim_words(wp_strip_all_tags(strip_shortcodes($text)),45,'…')) . '</p>';

				$html .= '<p class="lsf-price">' . esc_html($this->get_price($spotlight)) . '</p>';

				$html .= '<a class="lsf-btn" href="' . esc_url(get_permalink($spotlight)) . '">' . esc_html__('View details','live-template-editor-client') . '</a>';

			$html .= '</div></section>';
		}

		// articles

		if( $articles = $this->get_articles($shop['id']) ){

			$html .= '<section class="lsf-section"><div class="lsf-head"><h2>' . esc_html__('From the journal','live-template-editor-client') . '</h2>';

			$html .= '<a class="lsf-link" href="' . esc_url($shop['url'] . '/posts/') . '">' . esc_html__('All articles','live-template-editor-client') . '</a></div><div class="lsf-journal">';

				foreach( $articles as $article ){

					$html .= '<a class="lsf-card" href="' . esc_url(get_permalink($article)) . '"><span class="lsf-media lsf-wide">' . $this->get_image($article) . '</span>';

					$html .= '<span class="lsf-card-title">' . $this->get_title($article) . '</span></a>';
				}

			$html .= '</div></section>';
		}

		return $html . '</div>' . $this->get_style();
	}

	public function get_footer($shop){

		$catalog = $this->get_catalog($shop['id']);

		if( empty($catalog['products']) || empty($shop['name']) ) return '';

		$html = '<section class="lsf lsf-footer" aria-label="' . esc_attr($shop['name']) . '"><div class="lsf-foot-about">';

			$html .= '<div class="lsf-foot-brand"><img src="' . esc_url($shop['avatar']) . '" alt="" width="56" height="56" loading="lazy"><strong>' . esc_html($shop['name']) . '</strong></div>';

			if( !empty($shop['bio']) ){

				$html .= '<p>' . esc_html(wp_trim_words($shop['bio'],45,'…')) . '</p>';
			}

			if( $address = $shop['address'] ){

				$lines = array_filter(array(( $shop['operator'] ? sprintf(__('Sold by %s','live-template-editor-client'),$address['name']) : $address['name'] ),$address['address_1'],$address['address_2'],( $address['state'] ? $address['city'] . ', ' . trim($address['state'] . ' ' . $address['zip']) : trim($address['zip'] . ' ' . $address['city']) ),$address['country']));

				$html .= '<address>' . implode('<br>',array_map('esc_html',$lines)) . '</address>';
			}

		$html .= '</div><nav aria-label="' . esc_attr__('Shop','live-template-editor-client') . '"><h2>' . esc_html__('Shop','live-template-editor-client') . '</h2><ul>';

			$html .= '<li><a href="' . esc_url($shop['url'] . '/store/') . '">' . esc_html__('All products','live-template-editor-client') . '</a></li>';
			$html .= '<li><a href="' . esc_url($shop['url'] . '/about/') . '">' . esc_html__('About','live-template-editor-client') . '</a></li>';
			$html .= '<li><a href="' . esc_url($shop['url'] . '/contact/') . '">' . esc_html__('Contact','live-template-editor-client') . '</a></li>';

		$html .= '</ul></nav>';

		$html .= $this->get_footer_list(__('Latest products','live-template-editor-client'),array_slice($catalog['products'],0,5));

		$html .= $this->get_footer_list(__('Journal','live-template-editor-client'),$this->get_articles($shop['id']));

		return $html . '</section>' . $this->get_style();
	}

	private function get_footer_list($title,$posts){

		if( empty($posts) ) return '';

		$html = '<nav aria-label="' . esc_attr($title) . '"><h2>' . esc_html($title) . '</h2><ul>';

		foreach( $posts as $post ){

			$html .= '<li><a href="' . esc_url(get_permalink($post)) . '">' . $this->get_title($post) . '</a></li>';
		}

		return $html . '</ul></nav>';
	}

	/**
	 * A shop is a business, not a person
	 */

	public function filter_schema($schema,$profile){

		if( empty($schema['mainEntity']) || empty($profile->id) ) return $schema;

		$catalog = $this->get_catalog($profile->id);

		if( empty($catalog['products']) ) return $schema;

		$schema['mainEntity']['@type'] = 'Organization';

		if( !empty($schema['mainEntity']['image']) ){

			$schema['mainEntity']['logo'] = $schema['mainEntity']['image'];
		}

		$shop = $this->get_shop($profile->id);

		if( $address = $shop['address'] ){

			$schema['mainEntity']['address'] = array_filter(array(

				'@type' 			=> 'PostalAddress',
				'streetAddress' 	=> trim($address['address_1'] . ' ' . $address['address_2']),
				'addressLocality' 	=> $address['city'],
				'addressRegion' 	=> $address['state'],
				'postalCode' 		=> $address['zip'],
				'addressCountry' 	=> $address['country'],
			));

			if( !empty($shop['operator']['name']) ){

				$schema['mainEntity']['parentOrganization'] = array(

					'@type' 	=> 'Organization',
					'name' 		=> $shop['operator']['name'],
					'address' 	=> $schema['mainEntity']['address'],
				);
			}
		}

		return $schema;
	}

	var $styled = false;

	public function get_style(){

		if( $this->styled ) return '';

		$this->styled = true;

		return '<style id="ltple-storefront">
		.lsf{--ink:#1f1b18;--mute:#6b625b;--line:#e6dfd8;--soft:#f6f2ed;--main:{{ theme.css.navbar_color }};color:var(--ink);font-size:16px;line-height:1.6;text-align:left}
		.lsf *{box-sizing:border-box}
		.lsf a{color:inherit;text-decoration:none}
		.lsf h1,.lsf h2{color:var(--ink);line-height:1.12;letter-spacing:-.02em;margin:0;text-wrap:balance;text-transform:none}
		.lsf h1{font-size:clamp(34px,5.2vw,68px);font-weight:600}
		.lsf h2{font-size:clamp(24px,2.8vw,36px);font-weight:600}
		.lsf p{margin:0;line-height:1.65}
		.lsf img{display:block;width:100%;height:100%;object-fit:cover}
		.lsf-hero{display:grid;grid-template-columns:1fr 1fr;min-height:min(78vh,720px);background:var(--soft)}
		.lsf-hero-text{display:flex;flex-direction:column;justify-content:center;gap:24px;padding:clamp(28px,6vw,96px)}
		.lsf-hero-text p{max-width:52ch;color:var(--mute);font-size:17px}
		.lsf-hero-media{position:relative;display:block;overflow:hidden;min-height:340px;background:#fff}
		.lsf-hero-media img{position:absolute;inset:0;object-fit:contain;padding:4%}
		.lsf-tag{position:absolute;left:20px;bottom:20px;max-width:calc(100% - 40px);background:#fff;border:1px solid var(--line);border-radius:6px;padding:10px 14px;font-size:14px}
		.lsf-tag b{margin-left:8px;white-space:nowrap}
		.lsf-hero-text .lsf-actions{display:flex;flex-wrap:wrap;align-items:center;gap:24px;font-size:16px}
		.lsf a.lsf-btn{display:inline-block;background:var(--main);color:#fff;border-radius:6px;padding:13px 26px;font-weight:600}
		.lsf a.lsf-btn:hover{filter:brightness(1.2)}
		.lsf a.lsf-link{color:var(--ink);text-decoration:underline;text-underline-offset:5px}
		.lsf a:focus-visible{outline:3px solid var(--main);outline-offset:3px}
		.lsf-section{max-width:1360px;margin:0 auto;padding:clamp(40px,6vw,88px) clamp(16px,3vw,40px)}
		.lsf-head{display:flex;justify-content:space-between;align-items:baseline;gap:20px;margin-bottom:28px}
		.lsf-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:32px 20px}
		.lsf-journal{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px}
		.lsf-card{display:flex;flex-direction:column}
		.lsf-media{display:block;aspect-ratio:4/5;overflow:hidden;background:var(--soft);border-radius:6px;margin-bottom:12px}
		.lsf-media.lsf-wide{aspect-ratio:3/2}
		.lsf-wide img{object-position:50% 15%}
		.lsf-media img{transition:transform .5s ease}
		.lsf-card:hover img{transform:scale(1.04)}
		.lsf-card-title{font-weight:500;line-height:1.4}
		.lsf-price{color:var(--mute);font-variant-numeric:tabular-nums}
		.lsf-spot{display:grid;grid-template-columns:1.1fr 1fr;background:var(--soft)}
		.lsf-spot-media{height:clamp(320px,46vw,620px);background:#fff}
		.lsf-spot-media img{object-fit:contain}
		.lsf-spot-text{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:18px;padding:clamp(28px,5vw,80px)}
		.lsf-footer{display:grid;grid-template-columns:minmax(260px,1.7fr) repeat(auto-fit,minmax(170px,1fr));gap:36px;padding:52px clamp(16px,4vw,56px);border-top:1px solid var(--line);background:#fff;font-size:15px}
		.lsf-foot-about p,.lsf address{color:var(--mute);max-width:46ch}
		.lsf address{font-style:normal;margin:14px 0 0}
		.lsf-foot-brand{display:flex;align-items:center;gap:14px;margin-bottom:14px;font-size:18px}
		.lsf-foot-brand img{width:56px;height:56px;border-radius:50%}
		.lsf-footer h2{font-size:15px;letter-spacing:0;margin-bottom:10px}
		.lsf-footer ul{list-style:none;margin:0;padding:0}
		.lsf-footer li{padding:4px 0;color:var(--mute)}
		.lsf-footer li a:hover{text-decoration:underline}
		@media(max-width:860px){.lsf-hero,.lsf-spot{grid-template-columns:1fr}.lsf-hero-media{order:-1;min-height:92vw}.lsf-grid,.lsf-journal{grid-template-columns:repeat(2,minmax(0,1fr))}.lsf-footer{grid-template-columns:1fr 1fr}.lsf-foot-about{grid-column:1/-1}}
		@media(prefers-reduced-motion:reduce){.lsf-media img{transition:none}}
		</style>';
	}
}
