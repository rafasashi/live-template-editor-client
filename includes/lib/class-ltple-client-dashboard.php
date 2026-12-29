<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class LTPLE_Client_Dashboard {
	
	var $all_boxes;

	private $shortcuts = null;
	
	private $analytics_access = null;
	
	// ids of the boxes in views/analytics.php
	
	private $analytics_boxes = array('image_loads','video_loads','devices','projects','users','countries');
	
	/**
	 * Constructor function
	 */
	public function __construct ( $parent ) {

		$this->parent 	= $parent;
		
		// add dashboard style
		
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 10 );	

		add_action( 'init', array( $this, 'init_dashboard' ), 0 );		
	}
	
	public function init_dashboard () {
		
		if( !is_admin() ){
			
			// add dashboard shortcodes
		
			add_shortcode('ltple-client-dashboard', array( $this , 'render_dashboard' ) );
			
			add_filter('body_class',array($this,'filter_dashboard_classes'),99999,2);
			add_filter('post_class',array($this,'filter_dashboard_classes'),99999,2);
		
			add_filter('ltple_search_pages',array($this,'add_search_pages'),0,1);
			
			//Add Custom API Endpoints
			
			add_action('rest_api_init', function(){
				
				register_rest_route( 'ltple-dashboard/v1', '/search/', array(
					
					'methods' 	=> 'GET',
					'callback' 	=> array($this,'search_pages'),
					'permission_callback' => 'is_user_logged_in', // needs a valid nonce
					'args' 		=> array(
					
						'search' => array(
						
							'required' 			=> true,
							'sanitize_callback' => function($search){
								
								return is_string($search) ? mb_substr(sanitize_text_field($search),0,100) : '';
							},
						),
					),
				));
				
				register_rest_route( 'ltple-dashboard/v1', '/metrics/', array(
					
					'methods' 	=> 'GET',
					'callback' 	=> array($this,'get_metrics_data'),
					'permission_callback' => '__return_true',
				));
				
				register_rest_route( 'ltple-dashboard/v1', '/layout/', array(
					
					'methods' 	=> 'POST',
					'callback' 	=> array($this,'save_layout'),
					'permission_callback' => 'is_user_logged_in', // needs a valid nonce
				));
				
				register_rest_route( 'ltple-dashboard/v1', '/shortcuts/', array(
					
					'methods' 	=> 'POST',
					'callback' 	=> array($this,'save_shortcuts'),
					'permission_callback' => 'is_user_logged_in', // needs a valid nonce
				));
				
				register_rest_route( 'ltple-dashboard/v1', '/preview/(?P<id>[0-9]+)/', array(
					
					'methods' 	=> 'GET',
					'callback' 	=> array($this,'get_template_preview'),
					'permission_callback' => '__return_true',
				));
				
				register_rest_route( 'ltple-dashboard/v1', '/filters/(?P<id>[a-z0-9_-]+)/', array(
					
					'methods' 	=> 'GET',
					'callback' 	=> array($this,'get_widget_filters'),
					'permission_callback' => '__return_true',
				));
				
				register_rest_route( 'ltple-dashboard/v1', '/widget/(?P<id>[a-z0-9_-]+)/', array(
					
					'methods' 	=> 'GET',
					'callback' 	=> array($this,'get_widget_data'),
					'permission_callback' => '__return_true',
				));
				
				if( $this->parent->settings->is_enabled('analytics') ){
					
					register_rest_route( 'ltple-dashboard/v1', '/analytics/', array(
						
						'methods' 	=> 'GET',
						'callback' 	=> array($this,'get_analytics_data'),
						'permission_callback' => '__return_true',
					));
				}
			});
			
			if( $this->parent->settings->is_enabled('analytics') ){
				
				add_action('ltple_dashboard_analytics',array($this,'get_analytics_panel'));
			}
		}	
	}
	
	public function filter_dashboard_classes($classes,$css_class){
				
		if( $this->parent->urls->current_url_in('dashboard') ){
			
			foreach( $classes as $i => $class ){
				
				if( $class == 'page' ){
					
					unset($classes[$i]);
					break;
				}
			}
		}
		
		return $classes;
	}
	
	public function enqueue_styles () {
		
		/*
		if( strpos($this->parent->urls->current, $this->parent->urls->dashboard ) === 0 ){
			
			wp_register_style( $this->parent->_token . '-dashboard', false, array());
			wp_enqueue_style( $this->parent->_token . '-dashboard' );
		
			wp_add_inline_style( $this->parent->_token . '-dashboard', '
			
				
				
			');
		}
		*/
	}
	
	public function get_all_boxes(){
		
		if( is_null($this->all_boxes) ){
		
			$boxes = array();
			
			if( $metrics = $this->get_active_metrics() ){
				
				$boxes['metrics'] = array(
				
					'class'		=> 'col-xs-12 col-sm-12 col-md-8',
					'position'	=> 1,
					'content' 	=> $this->get_metrics_content($metrics),
				);
			}
			
			// default order: bandwidth, saved projects, vaults, new resources, conversations (40, inbox plugin), articles
			
			// boxes with a callback are loaded after the page, then page by page on scroll
			// the callback gets an offset and returns the html with the next offset, see get_widget_data()
			// with search and filters it also gets the searched text and the id of the filter, empty by default
			
			$boxes['last_articles'] = array(
			
				'title' 	=> 'Articles & Docs',
				'position'	=> 50,
				'empty' 	=> 'No articles yet',
				'search' 	=> true,
				'filters' 	=> array(
				
					'post' => 'Articles',
					'docs' => 'Docs',
				),
				'callback' 	=> function( $offset = 0, $search = '', $filter = '' ){
					
					return $this->get_recent_posts( array(
					
						'post_type' 	=> in_array($filter,array('post','docs')) ? $filter : array('post','docs'),
						'numberposts' 	=> 10,
						'offset' 		=> $offset,
						's' 			=> $search,
					));
				},
			);
			
			$boxes['new_templates'] = array(
			
				'title' 	=> 'New Resources',
				'position'	=> 20,
				'empty' 	=> 'No resources yet',
				'search' 	=> true,
				'filters' 	=> function(){
					
					return $this->get_template_types();
				},
				'callback' 	=> function( $offset = 0, $search = '', $filter = '' ){
					
					return $this->get_new_templates(10,$offset,$search,$filter);
				},
			);
			
			$boxes['saved_projects'] = array(
			
				'title' 	=> 'Saved Projects',
				'position'	=> 2,
				'empty' 	=> 'No projects saved yet',
				'search' 	=> true,
				'filters' 	=> function(){
					
					return wp_list_pluck($this->get_project_types(),'name');
				},
				'callback' 	=> function( $offset = 0, $search = '', $filter = '' ){
					
					return $this->get_saved_projects(10,$offset,$search,$filter);
				},
			);
			
			// same condition as the link in the sidebar
			
			if( $this->parent->settings->has_vaults() ){
				
				$boxes['vaults'] = array(
				
					'title' 	=> 'Vaults',
					'position'	=> 10,
					'empty' 	=> 'No vaults yet',
					'search' 	=> true,
					'link' 		=> array(
					
						'url' 	=> $this->parent->urls->dashboard . '?list=folder',
						'title' => 'View all',
					),
					'callback' 	=> function( $offset = 0, $search = '' ){
						
						return $this->get_vaults(10,$offset,$search);
					},
				);
			}
			
			$boxes = apply_filters('ltple_dashboard_boxes',$boxes);
		
			uasort($boxes,function($a,$b){
				
				return $a['position'] - $b['position'];
			});
			
			$this->all_boxes = $this->sort_boxes('dashboard',$boxes);
		}
		
		return $this->all_boxes;
	}
	
	/**
	 * Layout of a panel picked by a user: the order of the boxes and the ones hidden
	 *
	 * Saved as array( 'order' => ids, 'hidden' => ids ), a plain list of ids is the order saved before the hidden boxes.
	 */

	public function get_layout( $panel, $user_id = 0 ){

		$layout = get_user_meta( !empty($user_id) ? $user_id : $this->parent->user->ID, $this->parent->_base . $panel . '_order', true );

		if( !is_array($layout) ){

			$layout = array();
		}
		elseif( !isset($layout['order']) && !isset($layout['hidden']) ){

			$layout = array( 'order' => $layout );
		}

		return array(

			'order' 	=> !empty($layout['order']) && is_array($layout['order']) ? array_values(array_filter($layout['order'],'is_string')) : array(),
			'hidden' 	=> !empty($layout['hidden']) && is_array($layout['hidden']) ? array_values(array_filter($layout['hidden'],'is_string')) : array(),
		);
	}

	/**
	 * Apply the positions picked by the current user, the boxes added since then come last
	 *
	 * The boxes the user hid get 'hidden' => true, get_widget_box() renders them hidden.
	 */

	public function sort_boxes( $panel, $boxes ){

		$layout = $this->get_layout($panel);

		if( !empty($layout['order']) ){

			$boxes = array_merge( array_intersect_key( array_flip($layout['order']), $boxes ), $boxes );
		}

		foreach( $layout['hidden'] as $id ){

			if( isset($boxes[$id]) && is_array($boxes[$id]) ){

				$boxes[$id]['hidden'] = true;
			}
		}

		return $boxes;
	}
	
	/**
	 * Save the positions of the boxes picked by the current user, for the dashboard or another panel
	 *
	 * Either the order or the hidden boxes or both, the one not sent is kept. An empty string as hidden shows them all.
	 */

	public function save_layout( $rest ){

		$panel 	= $rest['panel'];
		$order 	= $rest['order'];
		$hidden = $rest['hidden'];

		// the box ids of the other panels, add-ons register theirs with the ltple_dashboard_panels filter

		$panels = (array) apply_filters('ltple_dashboard_panels',array(

			'analytics' => $this->analytics_boxes,
		));

		if( $panel == 'dashboard' ){

			$ids = array_keys($this->get_all_boxes());
		}
		elseif( is_string($panel) && !empty($panels[$panel]) && is_array($panels[$panel]) ){

			$ids = $panels[$panel];
		}
		else{

			return new WP_Error('invalid_panel','Invalid panel',array('status'=>400));
		}
		
		if( is_null($order) && is_null($hidden) ){

			return new WP_Error('invalid_layout','Invalid layout',array('status'=>400));
		}

		$layout = $this->get_layout( $panel, get_current_user_id() );

		if( !is_null($order) ){

			if( !is_array($order) ){

				return new WP_Error('invalid_order','Invalid order',array('status'=>400));
			}

			$order = array_values( array_intersect( array_unique( array_filter($order,'is_string') ), $ids ) );

			if( empty($order) ){

				return new WP_Error('invalid_order','Invalid order',array('status'=>400));
			}

			$layout['order'] = $order;
		}

		if( !is_null($hidden) ){

			// jQuery leaves an empty array out, an empty string is sent instead

			if( $hidden === '' ){

				$hidden = array();
			}
			elseif( !is_array($hidden) ){

				return new WP_Error('invalid_hidden','Invalid hidden boxes',array('status'=>400));
			}

			$layout['hidden'] = array_values( array_intersect( array_unique( array_filter($hidden,'is_string') ), $ids ) );
		}

		update_user_meta( get_current_user_id(), $this->parent->_base . $panel . '_order', $layout );

		return $layout;
	}
	
	/**
	 * Services that can be pinned to the navbar, in the order they are shown until the user picks their own
	 *
	 * id => title, url, icon, default (pinned until the user picks their own).
	 * Add-ons can register theirs with the ltple_navbar_shortcuts filter.
	 */
	 
	public function get_shortcuts(){
		
		if( !is_null($this->shortcuts) ) return $this->shortcuts;
		
		$urls = $this->parent->urls;
		
		$shortcuts = array(
			
			'dashboard' => array(
			
				'title' 	=> 'Dashboard',
				'url' 		=> $urls->dashboard,
				'icon' 		=> 'glyphicon glyphicon-dashboard',
				'default' 	=> true,
			),
		);
		
		if( !empty($urls->inbox) ){
			
			$shortcuts['inbox'] = array(
			
				'title' 	=> 'Inbox',
				'url' 		=> $urls->inbox,
				'icon' 		=> 'fa fa-comments',
				'default' 	=> true,
			);
		}
		
		if( $this->parent->settings->has_vaults() ){
			
			$shortcuts['vaults'] = array(
			
				'title' 	=> 'Vaults',
				'url' 		=> $urls->dashboard . '?list=folder',
				'icon' 		=> 'fa fa-lock',
				'default' 	=> true,
			);
		}
		
		// uploaded images turned off in the Media settings: the add-ons pin their own sections of the library
		
		if( $this->parent->settings->has_uploaded_images() ){
			
			$shortcuts['media'] = array(
			
				'title' 	=> 'Media',
				'url' 		=> $this->parent->media->get_library_url(),
				'icon' 		=> 'fas fa-icons',
				'default' 	=> true,
			);
		}
		
		if( $this->parent->settings->is_enabled('analytics') ){
			
			$shortcuts['analytics'] = array(
			
				'title' 	=> 'Analytics',
				'url' 		=> $urls->dashboard . '?tab=analytics',
				'icon' 		=> 'fas fa-chart-line',
				'default' 	=> false,
			);
		}
		
		if( !empty($urls->domains) ){
			
			$shortcuts['domain'] = array(
			
				'title' 	=> 'My Domain',
				'url' 		=> $urls->domains,
				'icon' 		=> 'fa fa-globe',
				'default' 	=> false,
			);
		}
		
		if( class_exists('LTPLE_Manager') ){
			
			$shortcuts['organization'] = array(
			
				'title' 	=> 'Organization',
				'url' 		=> $urls->dashboard . '?tab=manage-users',
				'icon' 		=> 'fas fa-sitemap',
				'default' 	=> false,
			);
		}
		
		if( !empty($urls->profile) ){
			
			$shortcuts['profile'] = array(
			
				'title' 	=> 'Profile',
				'url' 		=> $urls->profile,
				'icon' 		=> 'fa fa-user-circle',
				'default' 	=> false,
			);
		}
		
		$this->shortcuts = array();
		
		foreach( (array) apply_filters('ltple_navbar_shortcuts',$shortcuts) as $id => $shortcut ){
			
			if( is_string($id) && preg_match('/^[a-z0-9_-]+$/',$id) && !empty($shortcut['title']) && !empty($shortcut['url']) ){
				
				$this->shortcuts[$id] = array_merge(array('icon'=>'fa fa-link','default'=>false),$shortcut);
			}
		}
		
		return $this->shortcuts;
	}
	
	/**
	 * Ids of the shortcuts the user pinned, in the order they picked, the defaults until they save their own
	 */
	 
	public function get_user_shortcuts( $user_id ){
		
		$shortcuts = $this->get_shortcuts();
		
		$key = $this->parent->_base . 'navbar_shortcuts';
		
		if( metadata_exists('user',$user_id,$key) ){
			
			$ids = get_user_meta($user_id,$key,true);
			
			return is_array($ids) ? array_values(array_intersect($ids,array_keys($shortcuts))) : array();
		}
		
		return array_keys(array_filter($shortcuts,function($shortcut){
			
			return !empty($shortcut['default']);
		}));
	}
	
	public function save_shortcuts( $rest ){
		
		$ids = $rest['shortcuts'];
		
		if( is_null($ids) || $ids === '' ){
			
			$ids = array(); // jQuery sends no key for an empty array
		}
		
		if( !is_array($ids) ){
			
			return new WP_Error('invalid_shortcuts','Invalid shortcuts',array('status'=>400));
		}
		
		// the order sent is the one of the bar
		
		$ids = array_values(array_intersect(array_unique(array_filter($ids,'is_string')),array_keys($this->get_shortcuts())));
		
		update_user_meta( get_current_user_id(), $this->parent->_base . 'navbar_shortcuts', $ids );
		
		return array( 'shortcuts' => $ids );
	}
	
	/**
	 * Id of the shortcut of the current page: the longest url it starts with, the one with the most matching query args first
	 */
	 
	public function get_current_shortcut(){
		
		$current = wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/');
		
		$current_path = trailingslashit(isset($current['path']) ? $current['path'] : '/');
		
		$current_args = array();
		
		if( !empty($current['query']) ) parse_str($current['query'],$current_args);
		
		$found = null;
		
		$best = -1;
		
		foreach( $this->get_shortcuts() as $id => $shortcut ){
			
			$url = wp_parse_url($shortcut['url']);
			
			$path = trailingslashit(isset($url['path']) ? $url['path'] : '/');
			
			if( $path === '/' || strpos($current_path,$path) !== 0 ) continue;
			
			$args = array();
			
			if( !empty($url['query']) ) parse_str($url['query'],$args);
			
			foreach( $args as $name => $value ){
				
				if( !isset($current_args[$name]) || $current_args[$name] !== $value ) continue 2;
			}
			
			$score = count($args) * 10000 + strlen($path);
			
			if( $score > $best ){
				
				$best = $score;
				
				$found = $id;
			}
		}
		
		return $found;
	}
	
	public function get_navbar_shortcuts(){
		
		$shortcuts = $this->get_shortcuts();
		
		$pinned = $this->get_user_shortcuts($this->parent->user->ID);
		
		// the pinned ones first, in the order picked by the user
		
		$shortcuts = array_merge(array_flip($pinned),$shortcuts);
		
		$current = $this->get_current_shortcut();
		
		// all of them are in the bar, the ones not pinned hidden, so the checkboxes show them at once; set_nav_shortcuts() in client-ui.js tucks the overflow under the caret
		
		$html = '<div class="nav-shortcuts" data-save="' . esc_url($this->parent->urls->api . 'ltple-dashboard/v1/shortcuts/') . '" data-nonce="' . esc_attr(wp_create_nonce('wp_rest')) . '">';
			
			$html .= '<div class="nav-shortcut-list">';
			
				foreach( $shortcuts as $id => $shortcut ){
					
					$html .= '<a class="btn btn-sm nav-link-btn nav-shortcut' . ( $id === $current ? ' is-current' : '' ) . '" data-shortcut="' . esc_attr($id) . '" href="' . esc_url($shortcut['url']) . '" title="' . esc_attr($shortcut['title']) . '"' . ( $id === $current ? ' aria-current="page"' : '' ) . ( !in_array($id,$pinned,true) ? ' hidden' : '' ) . '>';
						
						$html .= '<i class="' . esc_attr($shortcut['icon']) . '" aria-hidden="true"></i>';
						
						$html .= '<span class="nav-label">' . esc_html($shortcut['title']) . '</span>';
					
					$html .= '</a>';
				}
			
			$html .= '</div>';
			
			$html .= '<div class="nav-more" hidden>';
				
				$html .= '<button type="button" class="btn btn-sm nav-link-btn nav-more-toggle" title="See more" aria-label="See more shortcuts" aria-haspopup="true" aria-expanded="false"><i class="fas fa-caret-down" aria-hidden="true"></i><i class="fas fa-ellipsis-v" aria-hidden="true"></i></button>';
				
				$html .= '<ul class="nav-more-menu nav-menu" hidden></ul>';
			
			$html .= '</div>';
			
			$html .= '<div class="nav-edit">';
				
				$html .= '<button type="button" class="btn btn-sm nav-link-btn nav-edit-toggle" title="Edit shortcuts" aria-label="Edit shortcuts" aria-haspopup="true" aria-expanded="false"><i class="fas fa-plus" aria-hidden="true"></i></button>';
				
				$html .= '<div class="nav-edit-menu nav-menu" hidden>';
					
					$html .= '<div class="nav-menu-head">Shortcuts</div>';
					
					foreach( $shortcuts as $id => $shortcut ){
						
						$html .= '<label class="nav-edit-item"><input type="checkbox" value="' . esc_attr($id) . '"' . ( in_array($id,$pinned,true) ? ' checked' : '' ) . '><i class="' . esc_attr($shortcut['icon']) . '" aria-hidden="true"></i> ' . esc_html($shortcut['title']) . '<span class="nav-grip" title="Drag to move" aria-hidden="true"><i class="fas fa-grip-vertical"></i></span></label>';
					}
				
				$html .= '</div>';
			
			$html .= '</div>';
		
		$html .= '</div>';
		
		return $html;
	}
	
	/**
	 * One page of a single dashboard box
	 *
	 * The next offset is false on the last page. A callback returning a string has only one page.
	 */
	 
	public function get_widget_data( $rest ){
		
		if( empty($this->parent->user->ID) ){
			
			return new WP_Error('user_not_found','User not found',array('status'=>401));
		}
		
		$boxes = $this->get_all_boxes();
		
		$id = $rest['id'];
		
		if( empty($boxes[$id]['callback']) ){
			
			return new WP_Error('widget_not_found','Widget not found',array('status'=>404));
		}
		
		$offset = absint($rest['offset']);
		
		$search = !empty($boxes[$id]['search']) && is_string($rest['search']) ? mb_substr(sanitize_text_field($rest['search']),0,100) : '';
		
		$filter = !empty($boxes[$id]['filters']) && is_string($rest['filter']) ? sanitize_key($rest['filter']) : '';
		
		$data = call_user_func($boxes[$id]['callback'],$offset,$search,$filter);
		
		if( !is_array($data) ){
			
			$data = array( 'html' => $data, 'next' => false );
		}
		
		if( empty($data['html']) && empty($data['next']) && $offset == 0 ){
			
			$message = !empty($boxes[$id]['empty']) ? $boxes[$id]['empty'] : 'Nothing to display yet';
			
			$data['html'] = '<i style="color:#bbb;">' . ( $search !== '' || $filter !== '' ? 'No results found' : $message ) . '</i>';
		}
		
		return array(
		
			'html' => (string) $data['html'],
			'next' => !empty($data['next']) ? intval($data['next']) : false,
		);
	}
	
	/**
	 * Preview modal of a template, the same as in the gallery
	 */
	 
	public function get_template_preview( $rest ){
		
		if( empty($this->parent->user->ID) ){
			
			return new WP_Error('user_not_found','User not found',array('status'=>401));
		}
		
		$post = get_post(intval($rest['id']));
		
		if( empty($post->ID) || $post->post_type != 'cb-default-layer' || $post->post_status != 'publish' ){
			
			return new WP_Error('template_not_found','Template not found',array('status'=>404));
		}
		
		// same condition as the template page
		
		if( $this->parent->layer->get_layer_visibility($post) == 'assigned' && !$this->parent->plan->user_has_layer($post) ){
			
			return new WP_Error('template_not_found','Template not found',array('status'=>404));
		}
		
		$layer = LTPLE_Editor::instance()->get_layer($post);
		
		if( !$modal = $this->parent->layer->get_modal($layer,'Preview') ){
			
			return new WP_Error('preview_not_found','Preview not found',array('status'=>404));
		}
		
		return $modal;
	}
	
	/**
	 * Types to filter a dashboard box, loaded when the menu is opened
	 */
	 
	public function get_widget_filters( $rest ){
		
		if( empty($this->parent->user->ID) ){
			
			return new WP_Error('user_not_found','User not found',array('status'=>401));
		}
		
		$boxes = $this->get_all_boxes();
		
		$id = $rest['id'];
		
		if( empty($boxes[$id]['filters']) ){
			
			return new WP_Error('widget_not_found','Widget not found',array('status'=>404));
		}
		
		$filters = $boxes[$id]['filters'];
		
		if( is_callable($filters) ){
			
			$filters = call_user_func($filters);
		}
		
		// a list to keep the order in javascript
		
		$list = array();
		
		foreach( $filters as $filter => $name ){
			
			$list[] = array( 'id' => (string) $filter, 'name' => html_entity_decode($name,ENT_QUOTES,'UTF-8') );
		}
		
		return array( 'filters' => $list );
	}
	
	/**
	 * Layer types having public templates
	 */
	 
	private function get_template_types(){
		
		$types = array();
		
		foreach( $this->parent->layer->get_layer_types() as $type ){
			
			if( $type->visibility == 'anyone' && $type->count > 0 ){
				
				$types[$type->term_id] = $type->name;
			}
		}
		
		natcasesort($types);
		
		return $types;
	}
	
	/**
	 * Layer types of the projects of the current user, with the ids of the projects
	 *
	 * The type is the one of the default layer, same as the label in get_saved_projects()
	 */
	 
	public function get_project_types(){
		
		global $wpdb;
		
		$types = array();
		
		$post_types = array_keys($this->parent->layer->get_user_storage_types($this->parent->user->ID));
		
		if( empty($post_types) ){
			
			return $types;
		}
		
		$rows = $wpdb->get_results( $wpdb->prepare(
		
			"SELECT p.ID, m.meta_value AS default_id FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'defaultLayerId'
			WHERE p.post_author = %d AND p.post_status IN ('publish','draft')
			AND p.post_type IN (" . implode(',',array_fill(0,count($post_types),'%s')) . ")",
			
			array_merge(array($this->parent->user->ID),$post_types)
		));
		
		_prime_post_caches( array_unique( array_map('intval',wp_list_pluck($rows,'default_id')) ) );
		
		foreach( $rows as $row ){
			
			$type = $this->parent->layer->get_layer_type(intval($row->default_id));
			
			if( !empty($type->name) ){
				
				$id = !empty($type->term_id) ? $type->term_id : sanitize_title($type->name);
				
				if( !isset($types[$id]) ){
					
					$types[$id] = array( 'name' => $type->name, 'output' => !empty($type->output) ? $type->output : '', 'ids' => array() );
				}
				
				$types[$id]['ids'][] = intval($row->ID);
			}
		}
		
		uasort($types,function($a,$b){
			
			return strcasecmp($a['name'],$b['name']);
		});
		
		return $types;
	}
	
	/**
	 * Get a page of posts and the offset of the next one
	 */
	 
	private function get_feed_posts( $args ){
		
		$number = $args['numberposts'];
		$offset = !empty($args['offset']) ? $args['offset'] : 0;
		
		// one more post tells if there is a next page
		
		$posts = get_posts( array_merge($args,array( 'numberposts' => $number + 1 )) );
		
		return array(
		
			'posts' => array_slice($posts,0,$number),
			'next' 	=> count($posts) > $number ? $offset + $number : false,
		);
	}
	
	public function enqueue_widgets_script(){
		
		wp_register_script( $this->parent->_token . '-dashboard', esc_url( $this->parent->assets_url ) . 'js/dashboard.js', array('jquery','jquery-ui-sortable','jquery-touch-punch'), $this->parent->_version, true );
		
		wp_localize_script( $this->parent->_token . '-dashboard', 'ltpleDashboard', array(
		
			'url' 		=> $this->parent->urls->api . 'ltple-dashboard/v1/widget/',
			'preview' 	=> $this->parent->urls->api . 'ltple-dashboard/v1/preview/',
			'filters' 	=> $this->parent->urls->api . 'ltple-dashboard/v1/filters/',
			'layout' 	=> $this->parent->urls->api . 'ltple-dashboard/v1/layout/',
			'nonce' 	=> wp_create_nonce('wp_rest'),
			'loader' 	=> $this->parent->assets_url . '/loader.gif',
		));
		
		wp_enqueue_script( $this->parent->_token . '-dashboard' );
	}
	
	public function get_active_metrics(){
		
		$metrics = array();

		if( $this->parent->settings->is_enabled('bandwidth') ){
			
			$metrics['bandwidth'] = array(
			
				'name'	=> 'Bandwidth',
				'icon'	=> 'fas fa-cloud',
			);
		}
		
		if( 1==2 ){
			
			$metrics['clicks'] = array(
			
				'name'	=> 'Clicks',
				'icon' 	=> 'fas fa-mouse-pointer',
			);
			
			$metrics['revenues'] = array(
			
				'name'	=> 'Revenues',

				'icon' 	=> 'fas fa-money-bill-wave',
				//'icon' 	=> 'fas fa-university',
				//'icon' 	=> 'fas fa-piggy-bank',
				//'icon' 	=> 'fas fa-coins',
			);
		}
		
		return $metrics;
	}

	/**
	 * Request the statistics of the current user from the server
	 */
	 
	private function get_server_stats( $route ){
		
		// admins see the whole platform, the others the account holding their plan
		
		$is_admin = user_can($this->parent->user,'administrator');
		
		$user = $this->parent->user;
		
		if( !$is_admin ){
			
			$user_plan = $this->parent->plan->get_user_plan_info( $user->ID );
			
			if( $user_plan['holder'] != $user->ID ){
				
				$user = get_user_by('id',$user_plan['holder']);
			}
		}
		
		$api_url = add_query_arg(array(
		
			'_' 	=> time(),
			//'du'	=> $_SERVER['HTTP_HOST'],
			'user' 	=> $this->parent->ltple_encrypt_uri($user->user_email),
		
		),$this->parent->server->url . '/' . rest_get_url_prefix() . '/ltple-subscription/v1/' . $route . '/' . ( $is_admin ? 'all' : 'user' ) );

		return wp_remote_get( $api_url, array(
			
			'timeout'   => 30,
			'headers' 	=> array(
				
				'X-Forwarded-Server' => $_SERVER['HTTP_HOST'],
			)
		));
	}
	
	/**
	 * Get the accounts the current user can see in the analytics panel
	 *
	 * Everything for the admins and the editors, all the accounts of a shared plan for its owner,
	 * their own account for the others.
	 */
	 
	private function get_analytics_access(){
		
		if( is_null($this->analytics_access) ){
			
			$user = $this->parent->user;
			
			$holder_id = $this->parent->plan->get_license_holder_id($user->ID);
			
			$this->analytics_access = array(
			
				'all' 		=> user_can($user,'administrator') || user_can($user,'editor'),
				'holder' 	=> $holder_id,
				'users' 	=> $holder_id == $user->ID ? $this->parent->plan->get_license_users($user->ID) : array($user->ID),
			);
		}
		
		return $this->analytics_access;
	}
	
	private function get_server_analytics(){
		
		$access = $this->get_analytics_access();
		
		$holder = !$access['all'] ? get_user_by('id',$access['holder']) : $this->parent->user;
		
		// the holder gives the billing month, the users the accounts to count
		
		$body = array(
		
			'user' => $this->parent->ltple_encrypt_str( !empty($holder->user_email) ? $holder->user_email : $this->parent->user->user_email ),
		);
		
		if( $access['all'] ){
			
			// manual refresh
			
			if( !empty($_GET['refresh']) && user_can($this->parent->user,'administrator') ){
				
				$body['refresh'] = 1;
			}
		}
		else{
			
			$emails = array();
			
			foreach( $access['users'] as $user_id ){
				
				if( $user = get_user_by('id',$user_id) ){
					
					$emails[] = $user->user_email;
				}
			}
			
			$body['users'] = $this->parent->ltple_encrypt_str(json_encode($emails));
		}
		
		// the list of users can be too long for an url
		
		return wp_remote_post( $this->parent->server->url . '/' . rest_get_url_prefix() . '/ltple-subscription/v1/analytics/' . ( $access['all'] ? 'all' : 'user' ), array(
			
			'timeout'   => 30,
			'body' 		=> $body,
			'headers' 	=> array(
				
				'X-Forwarded-Server' => $_SERVER['HTTP_HOST'],
			)
		));
	}
	
	/**
	 * Data of all the widgets of the analytics panel
	 */
	 
	public function get_analytics_data( $rest = NULL ){
		
		if( empty($this->parent->user->ID) ){
			
			return new WP_Error('user_not_found','User not found',array('status'=>401));
		}
		
		$response = $this->get_server_analytics();
		
		$data = !is_wp_error($response) && wp_remote_retrieve_response_code($response) == 200 ? json_decode(wp_remote_retrieve_body($response),true) : null;
		
		if( empty($data['loads']) ){
			
			return new WP_Error('analytics_unavailable','Analytics unavailable',array('status'=>503));
		}
		
		// project names
		
		foreach( $data['projects'] as $i => $project ){
			
			$post = get_post(intval($project['name']));
			
			$data['projects'][$i]['name'] = ( !empty($post->post_title) ? $post->post_title : 'Project' ) . ' - #' . intval($project['name']);
		}
		
		// user names, without their email
		
		$users = array();
		
		if( !empty($data['users']) ){
			
			foreach( $data['users'] as $item ){
				
				$user = !empty($item['email']) ? get_user_by('email',$item['email']) : false;
				
				$users[] = array(
				
					'name' 	=> ( !empty($user->display_name) ? $user->display_name : 'User' ) . ' - #' . intval($item['id']),
					'loads' => intval($item['loads']),
				);
			}
		}
		
		$data['users'] = $users;
		
		if( !user_can($this->parent->user,'administrator') ){
			
			unset($data['import_error']);
		}
		
		return $data;
	}
	
	public function get_analytics_panel(){
		
		wp_register_script('chart-js', esc_url( $this->parent->assets_url ) . 'js/chart.min.js', array('jquery'),'4.3.0');
		
		wp_register_script( $this->parent->_token . '-analytics', esc_url( $this->parent->assets_url ) . 'js/analytics.js', array('jquery','chart-js',$this->parent->_token . '-client-ui'), $this->parent->_version, true );
		
		wp_localize_script( $this->parent->_token . '-analytics', 'ltpleAnalytics', array(
		
			'url' 		=> $this->parent->urls->api . 'ltple-dashboard/v1/analytics/',
			'color' 	=> $this->parent->settings->mainColor,
			'minimum' 	=> 100,
		));
		
		wp_enqueue_script( $this->parent->_token . '-analytics' );
		
		$this->enqueue_widgets_script();
		
		$access = $this->get_analytics_access();
		
		$has_users = $access['all'] || count($access['users']) > 1;
		
		include( $this->parent->views . '/analytics.php' );
	}
	
	public function get_metrics_data( $rest = NULL ){
		
		$metrics = array();
		
		if( !empty($this->parent->user->ID) ){
			
			$response = $this->get_server_stats('metrics');
			
			if( !$error = is_wp_error($response) ){
				
				$body = wp_remote_retrieve_body($response);
				
				$metrics = json_decode($body,true);
				
				if( !empty($metrics) ){
					
					foreach( $metrics as $slug => $chart ){
						
						if( !empty($chart['data']['datasets']) ){
							
							foreach( $chart['data']['datasets'] as $i => $dataset ){
								
								$dataset['borderColor']		= $this->parent->settings->mainColor;
								$dataset['backgroundColor']	= $this->parent->settings->mainColor.'24';
								$dataset['tension']			= 0.4;
								$dataset['fill']			= true;
								
								$metrics[$slug]['data']['datasets'][$i] = $dataset;
							}
						}
					}
				}
				else{
					
					$metrics['message'] = 'Empty response';
				}
			}
			else{
				
				$metrics = rest_convert_error_to_response($response);
			}
		}
		else{
			
			$metrics['message'] = 'User not found';
		}
		
		return $metrics;
	}
	
	public function get_metrics_content($metrics){
		
		$content = '';
		
		if( !empty($metrics) ){
			
			wp_register_script('chart-js', esc_url( $this->parent->assets_url ) . 'js/chart.min.js', array('jquery'),'4.3.0');
			wp_enqueue_script('chart-js' );
	
			wp_register_script( $this->parent->_token . '-metrics', '', array('jquery','chart-js',$this->parent->_token . '-client-ui') );
			wp_enqueue_script( $this->parent->_token . '-metrics' );
			wp_add_inline_script( $this->parent->_token . '-metrics',";(function($){
				
				$(document).ready(function(){
					
					$.ajaxQueue({
									
						type 		: 'GET',
						url  		: '".$this->parent->urls->api."ltple-dashboard/v1/metrics/',
						cache		: false,
						beforeSend	: function(){
							
							
						},
						error: function(jqXHR,textStatus,errorThrown) {
							
							/*
							$.notify( 'Error ' + jqXHR.status, {
								
								className: 'error',
								position: 'top center'
							});
							*/
						},
						success: function(data) {
							
							if (typeof data === 'string' || data instanceof String){
								
								try {
									
									data = JSON.parse(data);
								}
								catch(e){
									
									data = JSON.parse(JSON.stringify(data));
								}
							}
							
							$.each(data,function(name,chart){
								
								if( $('#' + name + 'Chart').length > 0 ){
									
									var ctx = document.getElementById(name+'Chart').getContext('2d');
						
									new Chart(ctx,{
										
										type	: 'line',
										data	: chart.data,
										options	: {
											responsive: true,
											scales: {
												x: {
													
													ticks: {
														
														maxTicksLimit: Math.ceil(chart.data.labels.length/7),
														callback: function(val, index) {
															
															var label = this.getLabelForValue(val);
															
															var day = new Date(label).getDay();
															
															if( day === 1 ) {
																
																 // is monday
																 
																var arr = label.split('-');
																
																return arr[2] + '/' + arr[1];
															}
															
															return '';
														}
													}
												},
												y: {
													
													beginAtZero	: true,
													title: {
														display	: true,
														text	: chart.data.y.title
													}
												}
											},
											plugins: {
												
												legend: {
													
													display: false
												}
											}
										}
									});
									
									$('#' + name + 'Total').empty().append( parseFloat(chart.totals.curr_mth).toFixed(2) + ' GB');
									
									$('#' + name + 'Chart').parent().css('backgroundImage','');
								}
							});
							
							/*
							$.notify( 'Success', {
								
								className: 'success',
								position: 'top center'
							});
							*/
						},
						complete: function(){
							
							
						}
					});
					
				}); 
					
			})(jQuery);");
			
			$content .= '<div id="metric-totals">';
			
				$active = true;
				
				$count = count($metrics);
				
				foreach( $metrics as $slug => $metric ){
					
					$content .= '<div class="col-xs-'.( 12/$count ).'" style="padding: 0px 10px 0 0;">';
				
						$content .= '<div class="bs-callout bs-callout-' . ( $active ? 'primary' : 'default' ) . '" style="position:relative;overflow:hidden;height:80px;margin:0 0 5px 0;padding: 10px;">';
								
							$content .= '<h4 style="padding:0 0 5px 0;font-size:12px;font-weight:600;text-transform:uppercase;">';
								
								$content .= $metric['name'];
							
							$content .= '</h4>';
							
							$content .= '<div id="'.$slug.'Total" style="font-size:20px;height:23px;">';
								
								$content .= '<img src="'.$this->parent->assets_url . '/loader.gif" style="height:17px;width:17px;">';
							
							$content .= '</div>';
							
							$content .= '<div style="font-size:10px;color:#aaa;padding-top:5px;">';
							
								$content .= 'Current period balance';
							
							$content .= '</div>';
							
							if( !empty($metric['icon']) ){
							
								$content .= '<i class="'.$metric['icon'].'" style="position:absolute;bottom:15px;right:20px;font-size:45px;color:#eee;"></i>';
							}
							
						$content .= '</div>';
						
					$content .= '</div>';
					
					$active = false;
				}
				
			$content .= '</div>';
		
			$content .= '<div id="metric-charts">';
				
				$content .= '<div class="col-xs-12" style="padding:0;overflow:hidden;height:200px;background-position:center center;background-repeat:no-repeat;background-image:url(' . $this->parent->assets_url . '/loader.gif);">';
					
					foreach( $metrics as $slug => $metric ){
					
						$content .= '<canvas id="'.$slug.'Chart" style="max-height:200px;width:100%;"></canvas>';
					}
					
				$content .= '</div>';
				
			$content .= '</div>';
		}
		
		return $content;
	}
	
	public function render_dashboard(){
		
		ob_start();

		include($this->parent->views . '/navbar.php');
		
		if($this->parent->user->loggedin){

			if( !empty($_REQUEST['list']) ){
				
				add_action('ltple_list_sidebar',array($this,'get_sidebar'),10,3);
				
				include( $this->parent->views . '/list.php' );
			}
			else{
				
				add_action('ltple_dashboard_sidebar',array($this,'get_sidebar'),10,3);
				
				include($this->parent->views . '/dashboard.php');
			}
		}
		else{
			
			echo $this->parent->login->get_form();
		}
		
		return ob_get_clean();
	}
	
	public function get_widget_box( $box, $id = '' ){
		
		$title 		= !empty($box['title']) ? $box['title'] : false;
		$content 	= !empty($box['content']) ? $box['content'] : '';
		$is_async 	= !empty($id) && !empty($box['callback']);
		$class		= !empty($box['class']) ? $box['class'] : 'col-xs-12 col-sm-12 col-md-4';
		
		$widget_box = '';
		
		// hidden by the user, see sort_boxes()

		$widget_box .= '<div class="' . $class . ( !empty($id) ? ' dashboard-box" data-box="' . esc_attr($id) : '' ) . '"' . ( !empty($box['hidden']) ? ' hidden' : '' ) . ' style="padding: 4px 8px !important;">';
			
			$widget_box .= '<div class="panel panel-default" style="padding:8px;margin-bottom:8px;position:relative;">';
				
				// dragged by this icon only: the rest of the box scrolls the page on a phone, see dashboard.js
				
				$handle = !empty($id) ? '<span class="dashboard-grip" title="Drag to move" aria-hidden="true"><i class="fas fa-grip-vertical"></i></span>' : '';
				
				if( !empty($handle) && empty($title) ){
					
					$widget_box .= '<span class="dashboard-handle dashboard-handle-corner">' . $handle . '</span>';
				}
				
				if( !empty($title) ){
					
					$has_search 	= $is_async && !empty($box['search']);
					$has_filters 	= $is_async && !empty($box['filters']);
					
					$loader = '<img class="widget-loader" src="' . $this->parent->assets_url . '/loader.gif" alt="Loading" style="width:14px;height:14px;margin:-2px 0 0 8px;">';
					
					$widget_box .= '<div class="widget-header">';
					
					$widget_box .= '<h4 style="border-bottom:1px solid #eee;padding:5px 0 10px 0;color:#888;font-size:12px;font-weight:600;text-transform:uppercase;">';
						
						// replaced by the name of the selected filter, see dashboard.js
						
						$widget_box .= $handle . ( $has_filters ? '<span class="widget-name">' . $title . '</span>' : $title );
						
						if( $is_async ){
							
							$widget_box .= $loader;
						}
						
						if( $has_search ){
							
							$widget_box .= '<button type="button" class="widget-button widget-search-open" style="float:right;margin-left:12px;" title="Search" aria-label="Search in ' . esc_attr($title) . '"><i class="fas fa-search" aria-hidden="true"></i></button>';
						}
						
						if( $has_filters ){
							
							$widget_box .= '<button type="button" class="widget-button widget-filter-open" style="float:right;margin-left:12px;" title="Filter" aria-label="Filter ' . esc_attr($title) . ' by type" aria-expanded="false"><i class="fas fa-filter" aria-hidden="true"></i></button>';
						}
						
						if( !empty($box['link']) ){
							
							$widget_box .= '<a href="' . esc_url($box['link']['url']) . '" style="float:right;text-transform:none;">' . esc_html($box['link']['title']) . '</a>';
						}
						
					$widget_box .= '</h4>';
					
					if( $has_filters ){
						
						$widget_box .= '<div class="widget-filters" style="display:none;"></div>';
					}
					
					if( $has_search ){
						
						// covers the title while searching, see dashboard.js
						
						$widget_box .= '<div class="widget-search" style="display:none;">';
						
							$widget_box .= '<i class="fas fa-search" aria-hidden="true"></i>';
							
							$widget_box .= '<input type="text" maxlength="100" autocomplete="off" placeholder="Search in ' . esc_attr($title) . '" aria-label="Search in ' . esc_attr($title) . '">';
							
							$widget_box .= $loader;
							
							$widget_box .= '<button type="button" class="widget-button widget-search-close" title="Close" aria-label="Close the search"><i class="fas fa-times" aria-hidden="true"></i></button>';
						
						$widget_box .= '</div>';
					}
					
					$widget_box .= '</div>';
				}
				
				$widget_box .= '<div class="panel-body"' . ( $is_async ? ' data-widget="' . esc_attr($id) . '" aria-busy="true"' : '' ) . ' style="padding:0 !important;height:'.( !empty($title) ? 250 : 288 ).'px !important;overflow-x:hidden !important;overflow-y:auto !important;">';
					
					if( $is_async ){
						
						$widget_box .= '<div style="padding-top:110px;text-align:center;"><img src="' . $this->parent->assets_url . '/loader.gif" alt="" style="width:20px;height:20px;"></div>';
					}
					elseif(!empty($content)){
					
						$widget_box .= $content;
					}
					
				$widget_box .= '</div>';
				
			$widget_box .= '</div>';
			
		$widget_box .= '</div>';
		
		return $widget_box;
	}
	
	public function get_recent_posts( $args = array()){
		
		$default_args = array(
			
			'post_type' 	=> 'post',
			'numberposts' 	=> 5,
			'post_status' 	=> 'publish',
			'orderby' 		=> array( 'date' => 'DESC', 'ID' => 'DESC' ), // same order on every page
		);
		
		$args = array_merge($default_args,$args);
		
		$recent_posts = '';
		
		$feed = $this->get_feed_posts($args);
		
		if( $posts = $feed['posts'] ){
		
			foreach( $posts as $post ){
				
				$permalink = get_permalink($post);
				
				$recent_posts .= '<div class="media">';
				
					$recent_posts .= '<div class="media-left">';
						
						$recent_posts .= '<div class="media-object" style="width:50px;">';
							
							$recent_posts .= '<a href="'. $permalink . '/">';
								
								$thumbnail_url = get_the_post_thumbnail($post->ID, array(50,50));
								
								if( empty($thumbnail_url) ){
									
									$thumbnail_url = '<div style="background-image:url('.$this->parent->assets_url . 'images/default_item.png);background-size:cover;background-repeat:no-repeat;background-position:center center;width: 50px;height: 50px;display:block;"></div>';
								}
								
								$recent_posts .= $thumbnail_url;
						
							$recent_posts .='</a>';													
							
						$recent_posts .= '</div>';
						
					$recent_posts .= '</div>';
					
					$recent_posts .= '<div class="media-body">';
				
						$recent_posts .= '<a href="'.$permalink.'">';
						
							$recent_posts .= wp_trim_words($post->post_title,5,'...');
							
							$recent_posts .= '<br>';
							
							$recent_posts .= '<span class="label" style="color:' . $this->parent->settings->mainColor . ';border:1px solid ' . $this->parent->settings->mainColor . ';font-size:10px;">'.ucfirst($post->post_type).'</span>';
						
						$recent_posts .= '</a>';
					
					$recent_posts .= '</div>';
					
				$recent_posts .= '</div>';
			}
		}

		return array( 'html' => $recent_posts, 'next' => $feed['next'] );
	}
	
	public function get_new_templates( $number = 10, $offset = 0, $search = '', $filter = '' ){
		
		$new_templates = '';
		
		// get included type
		
		$layer_types = get_terms( 'layer-type', array(
		
			'fields' 		=> 'ids', 
			'hide_empty' 	=> false,
			'meta_query' 	=> array(
			
				array(
					'key' 			=> 'visibility',
					'value' 		=> 'anyone',
					'compare' 		=> '=',
				)
			),
		));	

		if( $filter !== '' ){
			
			$layer_types = array_intersect($layer_types,array(intval($filter)));
		}
		
		// get included ranges
		
		$layer_ranges = get_terms( 'layer-range', array(
		
			'fields' 		=> 'ids', 
			'hide_empty' 	=> false
		));

		$feed = $this->get_feed_posts(array(
						
			'post_type' 	=> 'cb-default-layer',
			'post_status' 	=> array('publish'),
			'numberposts' 	=> $number,
			'offset' 		=> $offset,
			's' 			=> $search,
			'search_columns' => array('post_title'), // the content is html code
			'orderby' 		=> array( 'date' => 'DESC', 'ID' => 'DESC' ),
			'meta_query' 	=> array(
			
				array(
					'key' 			=> 'layerVisibility',
					'value' 		=> 'assigned',
					'compare' 		=> '!=',
				)
			),
			'tax_query' => array(
				array(
					'taxonomy' => 'layer-type',
					'terms'    => $layer_types,
					'operator' => 'IN'
				),
				array(
					'taxonomy' => 'layer-range',
					'terms'    => $layer_ranges,
					'operator' => 'IN'
				)
			)
		));
		
		if( $posts = $feed['posts'] ){
		
			foreach( $posts as $post ){
				
				// get edit url
				
				$permalink = get_permalink($post);

				// get image url
				
				$alt_url = $this->parent->layer->get_thumbnail_url($post->ID,'thumbnail',$this->parent->assets_url . 'images/default_item.png');
				
				$image_url = $this->parent->layer->get_preview_image_url($post->ID,'thumbnail',$alt_url);
				
				// get layer type
				
				$layer_type = $this->parent->layer->get_layer_type($post->ID);
				
				// get content
				
				$new_templates .= '<div class="media">';
				
					$new_templates .= '<div class="media-left">';
						
						$new_templates .= '<div class="media-object" style="width:50px;">';
							
							$new_templates .= '<a href="'. $permalink . '">';
						
								$new_templates .= '<div style="background-image:url('.$image_url.');background-size:cover;background-repeat:no-repeat;background-position:center center;width: 50px;height:50px;display:block;"></div>';
						
							$new_templates .='</a>';													
							
						$new_templates .= '</div>';
						
					$new_templates .= '</div>';
					
					$new_templates .= '<div class="media-body">';
				
						$new_templates .= '<a href="'.$permalink.'">';
						
							$new_templates .= wp_trim_words($post->post_title,5,'...');
							
							$new_templates .= '<br><span class="label" style="color:' . $this->parent->settings->mainColor . ';border:1px solid ' . $this->parent->settings->mainColor . ';font-size:10px;">' . $layer_type->name . '</span>';
						
						$new_templates .= '</a>';
						
					$new_templates .= '</div>';
					
					// the preview opens in a modal, see dashboard.js
					
					$actions = array();
					
					if( !$this->parent->layer->is_app_output($layer_type->output) ){
						
						$actions[] = array( 'Preview', 'fa-eye', $permalink, 'data-preview="' . $post->ID . '"' );
					}
					
					$actions[] = array( 'Start', 'fa-play', apply_filters('ltple_quick_start_url',$this->parent->urls->edit . '?uri=' . $post->ID,$post) );
					
					$new_templates .= $this->get_item_actions($post->post_title,$actions);
					
				$new_templates .= '</div>';
			}
		}

		return array( 'html' => $new_templates, 'next' => $feed['next'] );
	}	
	
	public function get_saved_projects( $number = 10, $offset = 0, $search = '', $filter = '' ){
		
		$saved_projects = '';
		
		$project_ids = array();
		
		if( $filter !== '' ){
			
			$types = $this->get_project_types();
			
			$project_ids = !empty($types[$filter]['ids']) ? $types[$filter]['ids'] : array(0);
		}
		
		$feed = $this->get_feed_posts(array(
			
			'post_type' 	=> array_keys($this->parent->layer->get_user_storage_types($this->parent->user->ID)),
			'author' 		=> $this->parent->user->ID,
			'post__in' 		=> $project_ids,
			'numberposts' 	=> $number,
			'offset' 		=> $offset,
			's' 			=> $search,
			'search_columns' => array('post_title'), // the content is html code
			'post_status' 	=> array('publish','draft'),
			'orderby' 		=> array( 'modified' => 'DESC', 'ID' => 'DESC' ),
		));
		
		if( $posts = $feed['posts'] ){
		
			foreach( $posts as $post ){
				
				// get edit url
				
				$edit_url = $this->parent->urls->get_edit_url($post->ID);
				
				// get default id
				
				$default_id = $this->parent->layer->get_default_id($post->ID);
				
				// get image url
				
				$image_url = get_the_post_thumbnail($post->ID, array(50,50));
				
				if( empty($image_url) ){
					
					$image_url = get_the_post_thumbnail($default_id, array(50,50));
				
					if( empty($image_url) ){
						
						$image_url = '<div style="background-image:url('.$this->parent->assets_url . 'images/default_item.png);background-size:cover;background-repeat:no-repeat;background-position:center center;width: 50px;height: 50px;display:block;"></div>';
					}
				}
				
				// get layer type
				
				$layer_type = $this->parent->layer->get_layer_type($default_id);
				
				// get content
				
				$saved_projects .= '<div class="media">';
				
					$saved_projects .= '<div class="media-left">';
						
						$saved_projects .= '<div class="media-object" style="width:50px;">';
							
							$saved_projects .= '<a href="'. $edit_url . '">';
						
								$saved_projects .= $image_url;
						
							$saved_projects .='</a>';													
							
						$saved_projects .= '</div>';
						
					$saved_projects .= '</div>';
					
					$saved_projects .= '<div class="media-body">';
				
						$saved_projects .= '<a href="'.$edit_url.'">';
						
							$saved_projects .= wp_trim_words($post->post_title,5,'...') . ( $post->post_status == 'draft' ? ' <span class="label" style="background:#d8d6d6;padding:2px 5px;font-size:10px;border-radius:20px;">draft</span>' : '' );
							
							if( !empty($layer_type->name) ){
							
								$saved_projects .= '<br><span class="label" style="color:' . $this->parent->settings->mainColor . ';border: 1px solid ' . $this->parent->settings->mainColor . ';font-size:10px;">' . $layer_type->name . '</span>';
						
							}
						
						$saved_projects .= '</a>';
						
					$saved_projects .= '</div>';
					
					// settings page, then the editor
					
					$actions = array( array( 'Settings', 'fa-cog', $edit_url ) );
					
					if( LTPLE_Editor::instance()->is_editable($post->ID) ){
						
						$actions[] = array( 'Edit', 'fa-pen', $this->parent->urls->edit . '?uri=' . $post->ID );
					}
					
					$saved_projects .= $this->get_item_actions($post->post_title,$actions);
					
				$saved_projects .= '</div>';
			}
		}

		return array( 'html' => $saved_projects, 'next' => $feed['next'] );
	}
		
	/**
	 * Buttons displayed on the right of a widget item on mouse over
	 */
	 
	private function get_item_actions( $title, $actions ){
		
		$buttons = '<div class="widget-actions">';
		
			foreach( $actions as $action ){
				
				list($name,$icon,$url) = $action;
				
				$attributes = !empty($action[3]) ? ' ' . $action[3] : '';
				
				$buttons .= '<a href="' . esc_url($url) . '"' . $attributes . ' title="' . $name . '" aria-label="' . esc_attr($name . ' ' . $title) . '"><i class="fas ' . $icon . '" aria-hidden="true"></i> <span>' . $name . '</span></a>';
			}
		
		$buttons .= '</div>';
		
		return $buttons;
	}
	
	public function get_vaults( $number = 10, $offset = 0, $search = '' ){
		
		$vaults = '';
		
		$media = $this->parent->media;
		
		$default_id = $media->get_media_library_id($this->parent->user);
		
		if( empty($default_id) ){
			
			return $vaults;
		}
		
		$feed = $this->get_feed_posts( array_merge($media->get_user_folder_args($default_id),array(
		
			'post__not_in' 	=> array($default_id), // the media library has its own link
			'numberposts' 	=> $number,
			'offset' 		=> $offset,
			's' 			=> $search,
			'search_columns' => array('post_title'),
			'orderby' 		=> array( 'modified' => 'DESC', 'ID' => 'DESC' ),
		)));
		
		$icons = array(
		
			'Private' 	=> 'fa-lock',
			'Public' 	=> 'fa-globe',
			'Protected' => 'fa-key',
		);
		
		$color = $this->parent->settings->mainColor;
		
		// folder of the vaults page
		
		$svg = '<svg viewBox="4 8 40 32" class="storage-icon" aria-hidden="true">';
		
			$svg .= '<path class="storage-icon-bg" d="M40 12H22l-4-4H8c-2.2 0-4 1.8-4 4v8h40v-4c0-2.2-1.8-4-4-4z"/>';
			$svg .= '<path class="storage-icon-fg" d="M40 12H8c-2.2 0-4 1.8-4 4v20c0 2.2 1.8 4 4 4h32c2.2 0 4-1.8 4-4V16c0-2.2-1.8-4-4-4z"/>';
		
		$svg .= '</svg>';
		
		if( $offset == 0 && $search === '' ){
			
			// the link is replaced by the dialog when it is in the page, see dashboard.js
			
			$vaults .= '<a class="media widget-new" href="' . esc_url($this->parent->urls->dashboard . '?list=folder') . '" data-dialog="#quickStartStorage">';
			
				$vaults .= '<div class="media-left">';
				
					$vaults .= '<div class="media-object storage storage-new" style="width:50px;padding:5px;background:none;box-shadow:none;--storage-color:' . esc_attr($color) . ';">';
					
						$vaults .= $svg . '<i class="fas fa-plus storage-key" aria-hidden="true" style="font-size:16px;"></i>';
					
					$vaults .= '</div>';
				
				$vaults .= '</div>';
				
				$vaults .= '<div class="media-body">';
				
					$vaults .= 'New vault<br><small>Share your files behind a password</small>';
				
				$vaults .= '</div>';
			
			$vaults .= '</a>';
		}
		
		foreach( $feed['posts'] as $post ){
			
			$url = esc_url( $media->get_folder_url($post,$default_id) );
			
			$status = $media->get_folder_status($post->ID);
			
			$vaults .= '<div class="media">';
			
				$vaults .= '<div class="media-left">';
					
					$vaults .= '<div class="media-object storage" style="width:50px;background:none;box-shadow:none;--storage-color:' . esc_attr($color) . ';">';
						
						$vaults .= '<a href="' . $url . '" tabindex="-1" aria-hidden="true" style="display:block;padding:5px;">';
						
							$vaults .= $svg;
						
						$vaults .= '</a>';
						
					$vaults .= '</div>';
					
				$vaults .= '</div>';
				
				$vaults .= '<div class="media-body">';
				
					$vaults .= '<a href="' . $url . '">';
						
						$vaults .= esc_html( wp_trim_words(ucfirst($post->post_title),5,'...') );
						
						$vaults .= '<br><span class="label" style="color:' . $color . ';border:1px solid ' . $color . ';font-size:10px;"><i class="fas ' . $icons[$status] . '" aria-hidden="true"></i> ' . $status . '</span>';
					
					$vaults .= '</a>';
				
				$vaults .= '</div>';
				
				$vaults .= $this->get_item_actions($post->post_title,array(
				
					array( 'Settings', 'fa-cog', $this->parent->urls->get_edit_url($post->ID) ),
					array( 'Browse', 'fa-folder-open', $media->get_folder_url($post,$default_id) ),
				));
				
			$vaults .= '</div>';
		}
		
		return array( 'html' => $vaults, 'next' => $feed['next'] );
	}
	
	/**
	 * Compact sidebar of the panels (dashboard, profile, domains, account), the same look as the one of the inbox
	 */
	public function get_sidebar_attributes($class=''){
		
		return ' class="' . esc_attr(trim('nav-compact ' . $class)) . '" style="' . esc_attr($this->get_nav_style()) . '"';
	}
	
	/**
	 * Colors of the theme for the navbar and the sidebar, see client-ui.css
	 */
	public function get_nav_style(){
		
		$settings = $this->parent->settings;
		
		$is_color = '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i';
		
		$background = !empty($settings->navbarColor) ? trim($settings->navbarColor) : '';
		
		if( !preg_match($is_color,$background) ){
			
			$background = '#2c3e50';
		}
		
		$main = !empty($settings->mainColor) ? trim($settings->mainColor) : '';
		
		if( !preg_match($is_color,$main) ){
			
			$main = '#333';
		}
		
		// text readable over the background
		
		$hex = ltrim($background,'#');
		
		if( strlen($hex) == 3 ){
			
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		
		$is_dark = ( hexdec(substr($hex,0,2)) * 299 + hexdec(substr($hex,2,2)) * 587 + hexdec(substr($hex,4,2)) * 114 ) / 1000 < 150;
		
		$style = '--nav-background:' . $background . ';';
		$style .= '--nav-main:' . $main . ';';
		$style .= '--nav-color:' . ( $is_dark ? '#e9edf0' : '#333' ) . ';';
		$style .= '--nav-hover:' . ( $is_dark ? 'rgba(255,255,255,.12)' : 'rgba(0,0,0,.07)' ) . ';';
		$style .= '--nav-line:' . ( $is_dark ? 'rgba(255,255,255,.35)' : 'rgba(0,0,0,.25)' ) . ';';
		
		return $style;
	}
	
	/**
	 * Pages found by the search of the sidebar. The add-ons register theirs with the filter ltple_search_pages:
	 * title, url, icon, section and keywords, under the same conditions as their links in the sidebars
	 */
	public function add_search_pages($pages){
		
		$storage_count = $this->parent->layer->count_layers_by_storage();
		
		$pages[] = array(
		
			'title' 	=> 'Overview',
			'url' 		=> $this->parent->urls->dashboard,
			'icon' 		=> 'glyphicon glyphicon-dashboard',
			'section' 	=> 'Dashboard',
			'keywords' 	=> array('home', 'start', 'widgets', 'summary', 'recent'),
		);
		
		$pages[] = array(
		
			'title' 	=> 'Media Library',
			'url' 		=> $this->parent->media->get_library_url(),
			'icon' 		=> 'fas fa-icons',
			'section' 	=> 'Dashboard',
			'keywords' 	=> array('images', 'pictures', 'photos', 'videos', 'files', 'upload', 'gallery', 'bookmarks'),
		);
		
		if( $this->parent->settings->has_vaults() ){
			
			$pages[] = array(
			
				'title' 	=> 'Vaults',
				'url' 		=> $this->parent->urls->dashboard . '?list=folder',
				'icon' 		=> 'fa fa-lock',
				'section' 	=> 'Dashboard',
				'keywords' 	=> array('storage', 'folders', 'drive', 'files', 'documents', 'private files', 'share', 'password protected'),
			);
			
		}
		
		if( $this->parent->settings->is_enabled('analytics') ){
			
			$pages[] = array(
			
				'title' 	=> 'Analytics',
				'url' 		=> $this->parent->urls->dashboard . '?tab=analytics',
				'icon' 		=> 'fas fa-chart-line',
				'section' 	=> 'Dashboard',
				'keywords' 	=> array('statistics', 'stats', 'traffic', 'visitors', 'views', 'charts', 'metrics', 'reports'),
			);
			
		}
		
		if( !empty($storage_count['user-layer']) ){
			
			$pages[] = array(
			
				'title' 	=> 'Templates',
				'url' 		=> $this->parent->urls->dashboard . '?list=user-layer',
				'icon' 		=> 'glyphicon glyphicon-scissors',
				'section' 	=> 'Edit',
				'keywords' 	=> array('designs', 'projects', 'layouts', 'editor', 'html'),
			);
			
		}
		
		if( !empty($storage_count['user-psd']) ){
			
			$pages[] = array(
			
				'title' 	=> 'Image Designs',
				'url' 		=> $this->parent->urls->dashboard . '?list=user-psd',
				'icon' 		=> 'glyphicon glyphicon-picture',
				'section' 	=> 'Edit',
				'keywords' 	=> array('psd', 'photoshop', 'graphics', 'banners', 'pictures', 'editor'),
			);
			
		}
		
		$pages[] = array(
		
			'title' 	=> 'Profile Settings',
			'url' 		=> $this->parent->urls->profile,
			'icon' 		=> 'fa fa-user-circle',
			'section' 	=> 'Profile',
			'keywords' 	=> array('general info', 'name', 'nickname', 'avatar', 'picture', 'photo', 'description', 'bio', 'about me'),
		);
		
		$pages[] = array(
		
			'title' 	=> 'Privacy Settings',
			'url' 		=> $this->parent->urls->profile . '?tab=privacy-settings',
			'icon' 		=> 'fa fa-user-shield',
			'section' 	=> 'Profile',
			'keywords' 	=> array('visibility', 'public', 'private', 'hide', 'who can contact me'),
		);
		
		if( !empty($this->parent->apps->list) ){
			
			$pages[] = array(
			
				'title' 	=> 'Social Accounts',
				'url' 		=> $this->parent->urls->profile . '?tab=social-accounts',
				'icon' 		=> 'fa fa-share-alt',
				'section' 	=> 'Profile',
				'keywords' 	=> array('networks', 'links', 'twitter', 'instagram', 'facebook', 'youtube', 'tiktok', 'connect'),
			);
			
		}
		
		$pages[] = array(
		
			'title' 	=> 'Billing Info',
			'url' 		=> $this->parent->urls->account . '?tab=billing-info',
			'icon' 		=> 'fas fa-credit-card',
			'section' 	=> 'Account',
			'keywords' 	=> array('payment', 'card', 'invoice', 'subscription', 'money', 'address', 'renew', 'cancel'),
		);
		
		$pages[] = array(
		
			'title' 	=> 'Plan Details',
			'url' 		=> $this->parent->urls->account . '?tab=plan-details',
			'icon' 		=> 'fas fa-list-alt',
			'section' 	=> 'Account',
			'keywords' 	=> array('subscription', 'license', 'upgrade', 'limits', 'usage', 'quota', 'price'),
		);
		
		if( !empty($this->parent->account->get_notification_fields()) ){
			
			$pages[] = array(
			
				'title' 	=> 'Email Notifications',
				'url' 		=> $this->parent->urls->account . '?tab=email-notifications',
				'icon' 		=> 'fas fa-bell',
				'section' 	=> 'Account',
				'keywords' 	=> array('alerts', 'newsletter', 'unsubscribe', 'mails', 'preferences'),
			);
			
		}
		
		$pages[] = array(
		
			'title' 	=> 'Reset Password',
			'url' 		=> wp_lostpassword_url(),
			'icon' 		=> 'fas fa-key',
			'section' 	=> 'Account',
			'keywords' 	=> array('change password', 'forgot password', 'login', 'security', 'credentials'),
		);
		
		return $pages;
	}
	
	public function search_pages($request){
		
		$results = array();
		
		foreach( $this->match_pages( apply_filters('ltple_search_pages',array()), $request['search'] ) as $page ){
			
			$results[] = array(
			
				'title' 	=> $page['title'],
				'url' 		=> esc_url_raw($page['url']),
				'icon' 		=> !empty($page['icon']) ? $page['icon'] : 'fas fa-file',
				'section' 	=> !empty($page['section']) ? $page['section'] : '',
			);
		}
		
		$response = rest_ensure_response( array( 'pages' => $results ) );
		
		$response->header('Cache-Control','no-store, private');
		
		return $response;
	}
	
	/**
	 * Best pages for a search, from the title, the keywords then the section: the ones with every word,
	 * otherwise with a typo in the search, otherwise with some of the words
	 */
	public function match_pages($pages,$search,$limit = 8){
		
		$split = function($text){
			
			return preg_split('/[^\p{L}\p{N}]+/u',mb_strtolower(remove_accents((string) $text)),-1,PREG_SPLIT_NO_EMPTY);
		};
		
		$words = array_slice($split($search),0,10);
		
		// words of a sentence, "how to change my password" for instance
		
		$useful = array_values(array_diff($words,array('a','an','the','my','i','me','to','of','for','in','on','and','or','is','do','how','where','can','page')));
		
		$words = !empty($useful) ? $useful : $words;
		
		if( empty($words) ){
			
			return array();
		}
		
		$results = $this->score_pages($pages,$words,$split);
		
		if( empty($results['full']) ){
			
			$typos = $this->score_pages($pages,$words,$split,true);
			
			$results = !empty($typos['full']) || empty($results['partial']) ? $typos : $results;
		}
		
		$results = !empty($results['full']) ? $results['full'] : $results['partial'];
		
		usort($results,function($a,$b){
			
			return $a['score'] == $b['score'] ? $a['order'] - $b['order'] : ( $a['score'] < $b['score'] ? 1 : -1 );
		});
		
		return array_slice($results,0,$limit);
	}
	
	private function score_pages($pages,$words,$split,$typos = false){
		
		$search = implode(' ',$words);
		
		$full = $partial = array();
		
		foreach( array_values($pages) as $i => $page ){
			
			if( empty($page['title']) || empty($page['url']) ){
				
				continue;
			}
			
			$title = $split($page['title']);
			
			$keywords = !empty($page['keywords']) ? array_map($split,(array) $page['keywords']) : array();
			
			$section = !empty($page['section']) ? $split($page['section']) : array();
			
			$score = $found = 0;
			
			foreach( $words as $word ){
				
				$best = 10 * $this->match_word($word,$title,$typos);
				
				// a single letter would match almost every keyword
				
				if( strlen($word) > 1 ){
					
					foreach( $keywords as $keyword ){
						
						$best = max($best,6 * $this->match_word($word,$keyword,$typos));
					}
					
					$best = max($best,2 * $this->match_word($word,$section,$typos));
				}
				
				$score += $best;
				
				$found += $best > 0 ? 1 : 0;
			}
			
			if( $found < 1 ){
				
				continue;
			}
			
			// the whole search
			
			$name = implode(' ',$title);
			
			if( $name === $search ){
				
				$score += 20;
			}
			elseif( strpos($name,$search) === 0 ){
				
				$score += 10;
			}
			elseif( in_array($words,$keywords,true) ){
				
				$score += 8;
			}
			
			$page['order'] = $i;
			$page['score'] = $score;
			
			if( $found == count($words) ){
				
				$full[] = $page;
			}
			else{
				
				$partial[] = $page;
			}
		}
		
		return array( 'full' => $full, 'partial' => $partial );
	}
	
	/**
	 * From 0 to 1: same word, beginning, inside, or with a typo
	 */
	private function match_word($word,$candidates,$typos = false){
		
		$best = 0;
		
		$length = strlen($word);
		
		foreach( $candidates as $candidate ){
			
			if( $candidate === $word ){
				
				return 1;
			}
			
			$position = strpos($candidate,$word);
			
			if( $position === 0 ){
				
				$best = max($best,.8);
			}
			elseif( $position !== false && $length > 2 ){
				
				$best = max($best,.5);
			}
			elseif( $typos && $best < .35 && $length > 3 ){
				
				// also while the word is being typed
				
				$allowed = $length > 5 ? 2 : 1;
				
				if( min( levenshtein($word,$candidate), levenshtein($word,substr($candidate,0,$length)) ) <= $allowed ){
					
					$best = .35;
				}
			}
		}
		
		return $best;
	}
	
	/**
	 * Search of a page at the top of a compact sidebar: the dashboard and the web settings, see set_compact_sidebar() in client-ui.js
	 */
	
	public function get_find_page(){
		
		$html = '<li class="nav-find"><label><i class="fas fa-search" aria-hidden="true"></i><input type="search" maxlength="100" autocomplete="off" placeholder="Find a page..." aria-label="Find a page" data-url="' . esc_url($this->parent->urls->api . 'ltple-dashboard/v1/search/') . '" data-nonce="' . wp_create_nonce('wp_rest') . '"></label></li>';
		
		$html .= '<li class="nav-not-found" role="status" hidden>No results found</li>';
		
		return $html;
	}
	
	public function get_sidebar( $sidebar, $currentTab = 'home', $output = '' ){
			
		$storage_count = $this->parent->layer->count_layers_by_storage();
		
		// manage section
		
		$manage_section = '<li class="gallery_type_title">Manage</li>';
		
		$manage_section .= '<li'.( $currentTab == 'home' ? ' class="active"' : '' ).'><a href="' . $this->parent->urls->dashboard . '"><span class="glyphicon glyphicon-dashboard"></span> Overview</a></li>';
		
        // the media library doesn't depend on the file manager plugin, only its uploaded images and the vaults

        $manage_section .= '<li><a href="' . esc_url($this->parent->media->get_library_url()) . '"><span class="fas fa-icons"></span> Media Library</a></li>';

        if( $this->parent->settings->has_vaults() ){

            $manage_section .= '<li'.( ( $currentTab == 'folder' ) ? ' class="active"' : '' ).'><a href="' . $this->parent->urls->dashboard . '?list=folder"><span class="fa fa-lock"></span> Vaults <span class="badge pull-right" style="background: #0061ff;font-size:10px;margin-top:3px;"><i class="fa fa-star" style="margin:0;color:#fff;"></i></span></a></li>';
        }

		if( $this->parent->settings->is_enabled('analytics') ){
			
			$manage_section .= '<li'.( ( $currentTab == 'analytics' ) ? ' class="active"' : '' ).'><a href="' . $this->parent->urls->dashboard . '?tab=analytics"><span class="fas fa-chart-line"></span> Analytics</a></li>';
		}

		$manage_section = apply_filters('ltple_dashboard_manage_sidebar',$manage_section,$currentTab,$output);
		
		if( !empty($manage_section) ){
			
			$sidebar .= '<li class="gallery_type_title gallery_head">Dashboard</li>';
			
			$sidebar .= $this->get_find_page();
			
			$sidebar .= $manage_section;
		}
		
		// edit section 
		
		$edit_section = '';
		
		if( !empty($storage_count['user-layer']) ){
		
			$edit_section .= '<li'.( ( $currentTab == 'user-layer' ) ? ' class="active"' : '' ).'><a href="' . $this->parent->urls->dashboard . '?list=user-layer"><span class="glyphicon glyphicon-scissors"></span> Templates</a></li>';
		}
		
		if( !empty($storage_count['user-psd']) ){
		
			$edit_section .= '<li'.( ( $currentTab == 'user-psd' ) ? ' class="active"' : '' ).'><a href="' . $this->parent->urls->dashboard . '?list=user-psd"><span class="glyphicon glyphicon-picture"></span> Image Designs</a></li>';
		}
		
		$edit_section = apply_filters('ltple_dashboard_design_sidebar',$edit_section,$currentTab,$output);
		
		if( !empty($edit_section) ){
			
			$sidebar .= '<li class="gallery_type_title">Edit</li>';
			
			$sidebar .= $edit_section;
		}
		
		// deploy section
		
		$deploy_section = apply_filters('ltple_dashboard_deploy_sidebar','',$currentTab,$output);
		
		if( !empty($deploy_section) ){

			$sidebar .= '<li class="gallery_type_title">Deploy</li>';
			
			$sidebar .= $deploy_section;
		}
		
		return $sidebar;
	}
	
	/**
	 * Main LTPLE_Client_Dashboard Instance
	 *
	 * Ensures only one instance of LTPLE_Client_Dashboard is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @static
	 * @see LTPLE_Client()
	 * @return Main LTPLE_Client_Dashboard instance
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
