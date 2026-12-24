<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class LTPLE_Client_Product extends LTPLE_Client_Object {
	
	/**
	 * The single instance of LTPLE_Client_Settings.
	 * @var 	object
	 * @access  private
	 * @since 	1.0.0
	 */
	private static $_instance = null;

	/**
	 * The main plugin object.
	 * @var 	object
	 * @access  public
	 * @since 	1.0.0
	 */
	public $parent = null;	
	
	var $slug;
	var $id;
	var $agreements;
	
	/**
	 * Constructor function
	 */
	public function __construct ( $parent ) {

		$this->parent = $parent;
		
		add_filter('ltple_loaded', array( $this, 'init_product' ));
		
		add_filter('query_vars', function( $query_vars ){
			
			if(!in_array('id',$query_vars)){
				
				$query_vars[] = 'id';
			}			
			
			if(!in_array('slug',$query_vars)){
				
				$query_vars[] = 'slug';
			}
			
			return $query_vars;
			
		}, 1);
		
		add_filter('template_redirect', array( $this, 'get_url_parameters' ));
	
		add_action('ltple_product_info', array($this,'get_product_info'),0,1 );
		
		add_filter('post_type_link', array( $this, 'get_permalink'),1,2);
	}

	public function get_url_parameters(){

		if( $id = get_query_var('id')){
			
			// redirect old url

			if( $post = get_post($id) ){
				
				$permalink = get_permalink($post);
				
				if( strpos($permalink,$this->parent->urls->current) !== 0 ){
					
					if( !empty($_GET) ){
						
						if( !empty($_GET['ref']) ){
							
							// prevent infinite loop
							
							$permalink = wp_validate_redirect(sanitize_url(urldecode($_GET['ref'])),$permalink);
						}
						else{
						
							$permalink = add_query_arg($_GET, $permalink );
						}
					}
					
					wp_safe_redirect($permalink,301);
					exit;
				}
			}
		}
		
		if( $slug = get_query_var('slug') ){
			
			if( $post = get_page_by_path($slug,OBJECT,'cb-default-layer') ){
				
				$this->set_product($post);
			}
		}
	}
	
	/**
	 * Set the product displayed by the product page, used by the
	 * product url and by addons featuring their own post types
	 * (vector objects) with the product page layout
	 */
	 
	public function set_product($post){
		
		if( empty($post->ID) || !empty($this->id) ) return false;
		
		// set product info
		
		$this->id = $post->ID;
		
		$GLOBALS['post'] = $post;
		
		foreach( $post as $key => $value){
			
			$this->{$key} = $value;
		}
		
		$alt_url = $this->parent->layer->get_preview_image_url($post->ID,'post-thumbnail',$this->parent->assets_url . 'images/default_item.png');
		
		$this->image = $this->parent->layer->get_thumbnail_url($post->ID,'post-thumbnail',$alt_url);

		add_filter('document_title_parts', array($this,'get_title'), 99,1);
	
		add_action('wp_head', array($this, 'get_meta_tags'));
		
		add_filter( 'jetpack_enable_open_graph', '__return_false' );
	
		add_filter('ltple_header_title', array($this,'get_product_title'),10,1);
		
		add_filter('the_seo_framework_title_from_custom_field', array($this,'get_product_title'),10);
		
		add_filter('ltple_header_canonical_url', array($this,'get_product_url'),10);
		
		add_filter('the_seo_framework_rel_canonical_output', '__return_empty_string');
		
		add_filter('get_canonical_url', array($this,'get_product_url'),10);
		
		return true;
	}
	
	public function init_product(){
		
		$this->slug = get_option( $this->parent->_base . 'productSlug' );

		// add rewrite rules

		add_rewrite_rule(
		
			$this->slug . '/([0-9]+)/?$',
			'index.php?pagename=' . $this->slug . '&id=$matches[1]',
			'top'
		);

		add_rewrite_rule(
		
			$this->slug . '/([^/]+)/?$',
			'index.php?pagename=' . $this->slug . '&slug=$matches[1]',
			'top'
		);
	}
	
	public function get_permalink( $post_link, $post ){
		
		if( $post->post_type == 'cb-default-layer' ){
			
			$post_link = $this->parent->urls->home . '/' . $this->slug . '/' . $post->post_name . '/';
		}
					
		return $post_link;
	}
	
	public function get_title( $title ){
		
		$title['title'] = $this->post_title . ' template';
		//$title['page']; 
		//$title['tagline'];
        //$title['site'];
		
		return $title;
	}
	
	public function get_product_ranges($product){
		
		$ranges = array();
		
		if( $layer_plan = $this->parent->plan->get_layer_options($product->ID) ){

			foreach( $layer_plan['taxonomies']['layer-range']['terms'] as $term ){
				
				if($term['has_term']){
					
					$ranges[] = $term['slug'];
				}
			}
		}
		
		return $ranges;
	}
	
	public function get_meta_tags(){
		
		$title 		= wp_strip_all_tags($this->post_title);
		$url 		= get_permalink($this->ID);
		$excerpt 	= wp_trim_words( wp_strip_all_tags( strip_shortcodes( !empty($this->post_excerpt) ? $this->post_excerpt : $this->post_content ), true ), 35, '…' );
		
		if( !empty($excerpt) ){
			
			echo '<meta name="description" content="' . esc_attr($excerpt) . '" />' . PHP_EOL;
		}
		
		// twitter cards

		echo '<meta name="twitter:card" content="' . ( !empty($this->image) ? 'summary_large_image' : 'summary' ) . '" />' . PHP_EOL;
		echo '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . PHP_EOL;
		echo '<meta name="twitter:description" content="' . esc_attr($excerpt) . '" />' . PHP_EOL;
		
		if( !empty($this->image) ){
			
			echo '<meta name="twitter:image" content="' . esc_url($this->image) . '" />' . PHP_EOL;
		}
		
		// opengraph
		
		echo '<meta property="og:url" content="' . esc_url($url) . '" />' . PHP_EOL;
		echo '<meta property="og:type" content="website" />' . PHP_EOL;
		echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . PHP_EOL;
		echo '<meta property="og:description" content="' . esc_attr($excerpt) . '" />' . PHP_EOL;
		
		if( !empty($this->image) ){
			
			echo '<meta property="og:image" content="' . esc_url($this->image) . '" />' . PHP_EOL;
		}
		
		// structured data
		
		$work = array(
		
			'@context' 		=> 'https://schema.org',
			'@type' 		=> 'CreativeWork',
			'name' 			=> $title,
			'url' 			=> $url,
			'datePublished' => mysql2date('c', $this->post_date_gmt . ' +00:00', false),
			'dateModified' 	=> mysql2date('c', $this->post_modified_gmt . ' +00:00', false),
		);
		
		if( !empty($excerpt) ) 		$work['description'] 	= $excerpt;
		if( !empty($this->image) ) 	$work['image'] 			= $this->image;
		
		$list_page = get_page_by_path($this->slug);
		
		$list_name = !empty($list_page) ? wp_strip_all_tags(get_the_title($list_page)) : ucfirst($this->slug);
		
		$breadcrumb = array(
		
			'@context' 	=> 'https://schema.org',
			'@type' 	=> 'BreadcrumbList',
			'itemListElement' => array(
			
				array( '@type' => 'ListItem', 'position' => 1, 'name' => get_bloginfo('name'), 'item' => home_url('/') ),
				array( '@type' => 'ListItem', 'position' => 2, 'name' => $list_name, 'item' => $this->parent->urls->home . '/' . $this->slug . '/' ),
				array( '@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $url ),
			),
		);
		
		foreach( apply_filters('ltple_product_schema',array($work,$breadcrumb),$this) as $schema ){
			
			echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . PHP_EOL;
		}
	}
	
	public function get_product_title($title){
		
		$title = $this->post_title;
		
		return $title;
	}
	
	public function get_product_url(){
		
		$this->parent->canonical_url = get_permalink($this->id);
	
		return $this->parent->canonical_url;
	}	
	
	public function get_agreement_url( $post, $layer_type, $fee=null, $plan=null ){
		
		if( !isset($this->agreements[$post->ID]) ){
			
			$title = $post->post_title;
			
			if( is_null($fee) ){
			
				$fee = get_post_meta($post->ID,'layerPrice',true);
			}

			$options = array();
			
			if( $addon = $this->parent->layer->get_type_addon_range($layer_type) ){
				
				$options[] = $addon->slug;
			}

			$plan_data = array(
				
				'name' 		=> $title,
				'options' 	=> $options,
				'price' 	=> 0,
				'fee' 		=> $fee,
				'currency'	=> '$',
				'items'		=> array($post->ID),
			);
			
			if( !empty($plan) ){
				
				dump($plan);
			}

			$this->agreements[$post->ID] = $this->parent->plan->get_agreement_url($plan_data);
		}
		
		return $this->agreements[$post->ID];
	}	
	
	public function get_checkout_url($post){
		
		$checkout_url = $this->parent->urls->checkout;
		
		$checkout_url = add_query_arg(array(
		
			'output' 	=> 'widget',
			'template' 	=> $post->ID,
		
		),$checkout_url);
		
		return apply_filters('ltple_product_checkout_url',$checkout_url,$post);
	}
	
	public function get_checkout_button($post){
		
		$price = get_post_meta($post->ID,'layerPrice',true);

		$button = '';					

		if($this->parent->plan->user_has_layer( $post ) === true){
			
			//get editor_url

			$quick_start_url = apply_filters('ltple_quick_start_url',$this->parent->urls->edit . '?uri='.$post->ID,$post);
							
			$button.='<a class="btn btn-sm btn-success" href="'. $quick_start_url .'" target="_parent" title="Start editing this template">Start</a>';
		}
		else{
			
			//get checkout button
			
			$checkout_url = $this->get_checkout_url($post);
            
            if( $this->parent->inWidget === true ){
                
                $button.='<a type="button" class="btn btn-sm btn-success" href="'.$checkout_url.'" targer="_self">'.PHP_EOL;
            
                    $button.='<span class="glyphicon glyphicon-shopping-cart" aria-hidden="true"></span> Unlock'.PHP_EOL;
        
                $button.='</a>'.PHP_EOL;
            }
            else{
                
                $checkout_modal = $this->get_modal($checkout_url);
                
                $button.='<button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#'.$checkout_modal['id'].'">'.PHP_EOL;
            
                    $button.='<span class="glyphicon glyphicon-shopping-cart" aria-hidden="true"></span> Unlock'.PHP_EOL;
        
                $button.='</button>'.PHP_EOL;
                
                $button.=$checkout_modal['content'].PHP_EOL;
            }
		}

		return $button;
	}
	
	public function get_product_tabs($product){
		
		$tabs = array();
		
		if( !empty($product->post_content) ){
			
			$tabs[] = array(
				
				'slug'		=> 'description',
				'name'		=> '<i class="far fa-window-maximize"></i> Description',
				'content'	=> $this->get_product_description($product),
			);
		}
		
		if( $installation = $this->parent->layer->get_installation_info($product)){
			
			$tabs[] = array(
				
				'slug'		=> 'installation',
				'name'		=> '<i class="fa fa-cloud-download-alt" aria-hidden="true"></i> Installation',
				'content'	=> $installation,
			);				
		}
		
		if( $blocks = $this->parent->layer->get_blocks_info($product)){
			
			$tabs[] = array(
				
				'slug'		=> 'blocks',
				'name'		=> '<i class="fa fa-cubes" aria-hidden="true"></i> Blocks',
				'content'	=> $blocks,
			);				
		}		

		return apply_filters('ltple_product_tabs',$tabs,$product);
	}
	
	public function get_product_description($product){
		
		$description = '';
		
		if( !empty($product->post_content) ){
			
			$description .= '<div class="col-xs-12 col-sm-8 col-lg-9">';
			
				$description .= apply_filters('the_content',$product->post_content);
			
			$description .= '</div>';
		}

		return $description;
	}
	
	public function get_product_gallery_ids($product){
		
		$ids = array();
		
		if( $id = get_post_thumbnail_id($product) ){
			
			$ids[] = $id;
		}
		
		if( $gallery = get_post_meta($product->ID,'layer-gallery',true) ){
			
			foreach( $gallery as $id ){
				
				$id = intval($id);
				
				if( !in_array($id,$ids) ){
					
					$ids[] = $id;
				}
			}
		}
		
		if( empty($ids) ){
			
			// set alt image
			
			return array(0); 
		}
		
		return $ids;
	}

	public function get_product_image_url($image_id,$size='medium_large'){
		
		$url = $this->parent->assets_url . 'images/default_item.png';
		
		if ($src = wp_get_attachment_image_src( $image_id, $size )){
		
			$url = $src[0];
		}
		
		return $url;
	}
	
	public function get_product_info($product){
		
		echo'<div class="col-xs-12">';
			
			if( $tabs = $this->get_product_tabs($product) ){
				
				echo'<ul class="nav nav-tabs nav-resizable my-3" role="tablist">';
					
					$active=' active';
					
					foreach( $tabs as $tab ){
						
						echo'<li role="presentation" class="nav-item"><a class="nav-link'.$active.'" href="#'.$tab['slug'].'" aria-controls="'.$tab['slug'].'" role="tab" data-toggle="tab" aria-expanded="true">'.$tab['name'].'</a></li>';
					
						$active = '';
					}
					
				echo'</ul>';

				echo'<div class="panel panel-default">';								
				
					echo'<div class="panel-body tab-content" style="font-size:16px;line-height:2em;">';
						
						$class = ' class="tab-pane active"';
						
						foreach( $tabs as $tab ){
							
							echo '<div role="tabpanel"'.$class.' id="'.$tab['slug'].'">';
							
								echo $tab['content'];
								
							echo '</div>';
							
							$class = ' class="tab-pane"';
						}
						
					echo'</div>';
					
				echo'</div>';
			}
			
		echo'</div>';		
	}
	
	/**
	 * Main LTPLE_Client_Product Instance
	 *
	 * Ensures only one instance of LTPLE_Client_Product is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @static
	 * @see LTPLE_Client()
	 * @return Main LTPLE_Client_Product instance
	 */
	public static function instance ( $parent ) {
		
		if ( is_null( self::$_instance ) ) {
			
			self::$_instance = new self( $parent );
		}
		
		return self::$_instance;
		
	} // End instance()

	/**
	 * Cloning is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __clone () {
		_doing_it_wrong( __FUNCTION__, __( 'Cheatin&#8217; huh?' ), $this->parent->_version );
	} // End __clone()

	/**
	 * Unserializing instances of this class is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __wakeup () {
		_doing_it_wrong( __FUNCTION__, __( 'Cheatin&#8217; huh?' ), $this->parent->_version );
	} // End __wakeup()

}
