<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class LTPLE_Client_Plan {
	
	var $parent;
	var $key;
	var $subscribed;
	var $data;
	var $options;
	var $message;
	
	var $subscription_plans	= array();
	var $remaining_days     = array();

	var $license_holders	= array();
	var $license_users		= array();
	
	var $user_plans			= array();
	var $user_usage			= array();
	
	var $layer_options		= array();
	var $layerOptions 		= NULL;
	
	var $buttons 			= array();
	var $shortcode 			= '';
	var $iframe_height		= 500;

	/**
	 * Constructor function
	 */
	public function __construct ( $parent ) {

		$this->parent 	= $parent;
		
		$this->parent->register_post_type( 'subscription-plan','Subscription Plans','Subscription Plan', '', array(

			'public' 				=> true,
			'publicly_queryable' 	=> true,
			'exclude_from_search' 	=> true,
			'show_ui' 				=> true,
			'show_in_menu'		 	=> 'subscription-plan',
			'show_in_nav_menus' 	=> true,
			'query_var' 			=> true,
			'can_export' 			=> true,
			'rewrite' 				=> array('slug'=>'plan'),
			'capability_type' 		=> 'post',
			'has_archive' 			=> false,
			'hierarchical' 			=> false,
			'show_in_rest' 			=> false,
			//'supports' 			=> array( 'title', 'editor', 'author', 'excerpt', 'comments', 'thumbnail','page-attributes' ),
			'supports' 				=> array( 'title', 'editor', 'excerpt', 'thumbnail'),
			'menu_position' 		=> 5,
			'menu_icon' 			=> 'dashicons-admin-post',
		));
		
		$this->parent->register_post_type( 'user-plan','User Plans','User Plans', '', array(

			'public' 				=> false,
			'publicly_queryable' 	=> false,
			'exclude_from_search' 	=> true,
			'show_ui' 				=> true,
			'show_in_menu' 			=> false,
			'show_in_nav_menus' 	=> false,
			'query_var' 			=> true,
			'can_export'			=> true,
			'rewrite' 				=> false,
			'capability_type' 		=> 'post',
			'has_archive' 			=> false,
			'hierarchical' 			=> false,
			'show_in_rest' 			=> false,
			//'supports' 			=> array( 'title', 'editor', 'author', 'excerpt', 'comments', 'thumbnail' ),
			'supports' 				=> array('title'),
			'menu_position' 		=> 5,
			'menu_icon' 			=> 'dashicons-admin-post'
		));
		
		add_action( 'add_meta_boxes', function(){
		
			$this->parent->admin->add_meta_box (
			
				'plan_options',
				__( 'Plan & pricing', 'live-template-editor-client' ), 
				array('subscription-plan'),
				'advanced'
			);
			
			$this->parent->admin->add_meta_box (
				
				'userPlanValue',
				__( 'Plan Info', 'live-template-editor-client' ), 
				array('user-plan'),
				'advanced'
			);
		});
		
		add_action( 'ltple_newsletter_meta_box_email_series',function($post_types){
			
			$post_types[] = 'subscription-plan';
			
			return $post_types;
			
		},10,1);
		
		add_action( 'rest_api_init', function () {
			 
			register_rest_route( 'ltple-plan/v1', '/deliver', array(
				
				'methods' 	=> 'POST',
				'callback' 	=> array($this,'deliver_plans'),
				'permission_callback' => '__return_true',
			) );

			register_rest_route( 'ltple-plans/v1', '/list', array(
				
				'methods' 	=> 'GET',
				'callback' 	=> array($this,'get_plans_list'),
				'permission_callback' => '__return_true',
			) );
		} );
		
		add_action('restrict_manage_posts', array($this, 'add_manage_plan_actions'),10,2 );
		
		add_filter('user-plan_custom_fields', array( $this, 'add_user_plan_fields' ));		
		
		add_action('init', array( $this, 'init_plan' ));
		
		add_action('ltple_plan_delivered', array( $this, 'schedule_plan_emails' ),10,2);
	
		add_action('admin_init', array( $this, 'handle_bulk_actions' ));
	
		add_filter('ltple_plan_table_services', array( $this, 'add_plan_table_services' ),0,2);

		add_filter('ltple_plan_table_extra', array( $this, 'add_plan_table_license' ),20,2);

		add_filter('ltple_plan_info_items', array( $this, 'add_plan_info_license' ),20,2);

        add_filter('lfm_upload_allowed_file_types', function($file_types, $user, $folder) {

            $default_id = $this->parent->media->get_media_library_id($user);

            if ($default_id != $folder->ID) {

                // video formats

                $video_types = ['mp4', 'm4v', 'm4p', 'webm', 'ogv', 'mkv', 'avi', 'mov', 'wmv'];

                foreach ($video_types as $type) {

                    if (!in_array($type, $file_types)) {

                        $file_types[] = $type;
                    }
                }

                // audio formats

                $audio_types = ['mp3', 'wav', 'ogg', 'flac', 'aac', 'm4a', 'wma', 'aiff', 'alac'];

                foreach ($audio_types as $type) {

                    if (!in_array($type, $file_types)) {

                        $file_types[] = $type;
                    }
                }
            }

            return $file_types;

        },10,3);

        add_filter('lfm_upload_max_filesize', function($max_file_size,$user){
                
            $plan = $this->get_user_plan_info($user->ID); 
    
            if( isset($plan['info']['max_file_size']) ){

                $max_file_size = $plan['info']['max_file_size'];
            }
            else{

                $max_file_size = 0;
            }

            return $max_file_size;

        },10,2);
    }

	public function init_plan(){
		
		if( !is_admin() ){
		
			add_shortcode('subscription-plan', array( $this, 'render_subscription_plan' ) );

            add_shortcode('subscription-plans-table', array( $this, 'render_plans_table' ) );
		}
		else{

			// add user taxonomy custom fields
			
			add_action( 'show_user_profile', array( $this, 'show_user_plan_and_pricing' ),21,1 );
			add_action( 'edit_user_profile', array( $this, 'show_user_plan_and_pricing' ),21,1 );
			
			// save user taxonomy custom fields
			
			add_action( 'personal_options_update', array( $this, 'save_custom_user_taxonomy_fields' ) );
			add_action( 'edit_user_profile_update', array( $this, 'save_custom_user_taxonomy_fields' ) );
			
			// add subscription-plan
			
			add_filter('subscription-plan_custom_fields', array( $this, 'get_subscription_plan_fields' ));	
							
			add_filter('manage_subscription-plan_posts_columns', array( $this, 'set_subscription_plan_columns'),99999999);
			add_action('manage_subscription-plan_posts_custom_column', array( $this, 'add_subscription_plan_column_content'), 10, 2);
			add_filter('nav_menu_css_class', array( $this, 'change_subscription_plan_menu_classes'), 10,2 );		
		}
	}
	
	// Add user plan data custom fields

	public function add_user_plan_fields(){
		
		$fields=[];
		
		$user_plan  = get_post();

		if( !empty($user_plan->post_author) ){
		
			$layer_plan = $this->get_user_plan_info( intval($user_plan->post_author) );
			$fields[]=array(
			
				"metabox" =>
				
					array('name'	=>"userPlanValue"),
					'id'			=>	"userPlanValue",
					'label'			=>	"",
					'type'			=>	'plan_value',
					'plan'			=>	$layer_plan,
					'placeholder'	=>	"Plan Value",
					'description'	=>	''
			);
		}
		
		return $fields;
	}
	
	public function add_manage_plan_actions($post_type,$which){
		
		if( $post_type == 'subscription-plan' ){
			
			$options = array( -1 => 'Select a range' );
			
			if( $types = $this->parent->layer->get_layer_types() ){

				foreach( $types as $type ){
					
					if( !empty($type->ranges) ){
						
						foreach( $type->ranges as $range ){
							
							$options[$type->name][$range['slug']] = $range['name'];
						}
					}
				}
				
				$layer_range = isset($_REQUEST['layer_range']) ? sanitize_title($_REQUEST['layer_range']) : '';
				
				echo'<div style="float:right;">';
				
					echo $this->parent->admin->display_field( array(
						
						'id'		=> 'layer_range',
						'type'		=> 'select',
						'options'	=> $options,
						'data'		=> $layer_range,
						
					), false, false ); 
					
					echo '<input type="submit" name="layer_range_action" id="post-query-submit" class="button" value="Add">';
				
				echo '</div>';
			}
		}
		
		return $post_type;
	}	
	
	public function handle_bulk_actions(){
		
		// get the action
		
		$wp_list_table = _get_list_table('WP_Posts_List_Table');
		$action = $wp_list_table->current_action();
		$sendback = '';

		switch($action){
		
			default:
				
				if( !empty($_REQUEST['post']) && !empty($_REQUEST['layer_range_action']) && !empty($_REQUEST['layer_range']) ){
					
					$posts = $_REQUEST['post'];
					
					if( $layer_range = sanitize_title($_REQUEST['layer_range']) ){
						
						$action = sanitize_title($_REQUEST['layer_range_action']);
						
						if( $action == 'add' ){
							
							foreach( $posts as $post_id ){
								
								$post_id = intval($post_id);
								
								if( !$options = get_post_meta($post_id,'plan_options',true) ){
									
									$options = array();
								}
								
								if( is_array($options) && !in_array($layer_range,$options) ){
									
									$options[] = $layer_range;
									
									update_post_meta($post_id,'plan_options',$options);
								}
							}
							
							add_action('admin_notices',function(){

								echo'<div class="notice notice-success">';
								
									echo'<p>';
									
										echo'Range succesfully added';
										
									echo'</p>';
									
								echo'</div>';
							});
						}
						elseif( $action == 'remove' ){
							
							// TODO
						}
					}
				}
				
			return;
		}
	}	
	
	public function set_subscription_plan_columns($columns){

		// Remove description, posts, wpseo columns
		
		$columns = [];
		
		$columns['cb'] 			= '<input type="checkbox" />';
		$columns['title'] 		= 'Title';
		$columns['price'] 		= 'Price';
		$columns['shortcode'] 	= 'Shortcode';
		//$columns['date'] 		= 'Date';
		$columns['thumb'] 		= 'Cover';
		
		return $columns;		
	}
	
	public function get_thumb_url($post_id){
		
		$thumb_url = get_the_post_thumbnail_url($post_id);
		
		if( empty($thumb_url) ){

			$thumb_url = $this->parent->assets_url . 'images/plan_background.jpg';
		}

		return $thumb_url;
	}
	
	public function add_subscription_plan_column_content($column_name, $post_id){
		
		if($column_name === 'price') {
			
			$plan = $this->get_plan_info($post_id);
			
			if( !empty($plan['price_tag']) ){
				
				echo $plan['price_tag'];
			}
		}	
		elseif($column_name === 'shortcode') {
			
			echo '<input style="width:200px;" type="text" name="shortcode" value="[subscription-plan id=\'' . $post_id . '\']" ' . disabled( true, true, false ) . ' />';
		}	
		elseif($column_name == 'thumb') {
			
			$thumb_url = $this->get_thumb_url($post_id);
			
			echo '<div style="width:250px;">';
				
				echo '<img loading="lazy" src="'.$thumb_url.'" style="width:100%;" />';
			
			echo '</div>';
		}		
	}
	
	public function parse_agreement_url( $plan, $period = 'month' ){

		$plan_data = array(

			'name' => $plan['title']
		);

		$is_yearly = ( $period == 'year' && !empty($plan['info']['yearly_price_amount']) );
		
		$period_action = !empty($plan['period_actions'][$period]) ? $plan['period_actions'][$period] : ( isset($plan['action']) ? $plan['action'] : 'subscribe' );
		
		if( !empty($plan['id']) ){
			
			$plan_data['id'] = $plan['id'];
		}		
		
		if( !empty($plan['options']) ){
			
			$plan_data['options'] = $plan['options'];
		}		
		
		if( !empty($plan['info']['total_price_amount']) ){
			
			$plan_data['price'] = $plan['info']['total_price_amount'];
		}
		
		if( !empty($plan['info']['total_fee_amount']) ){
			
			$plan_data['fee'] = $plan['info']['total_fee_amount'];
		}
		
		if( !empty($plan['info']['total_price_currency']) ){
			
			$plan_data['currency'] = $plan['info']['total_price_currency'];
		}
		
		if( !empty($plan['info']['total_price_period']) ){

			$plan_data['period'] = $plan['info']['total_price_period'];
		}

		if( $is_yearly ){

			$plan_data['price'] 	= $plan['info']['yearly_price_amount'];

			$plan_data['period'] 	= 'year';

			if( $period_action == 'switch' ){
				
				// a monthly subscriber moves the running subscription to yearly
				
				$plan_data['switch'] = 'year';
			}
		}
		
		if( $period_action == 'renewal' ){
			
			// monthly or a lower plan from the renewal of the running subscription
			
			$plan_data['change'] = 'renewal';
		}

		if( !empty($plan['info']['total_fee_period']) ){
			
			$plan_data['fperiod'] = $plan['info']['total_fee_period'];
		}
		
		if( !empty($plan['info']['total_storage']) ){
			
			$plan_data['storage'] = array('templates' => $plan['info']['total_storage'] );
		}

		if( !empty($plan['upgrade']) && !in_array( $period_action, array('switch','renewal') ) && $period == ( !empty($plan['upgrade_period']) ? $plan['upgrade_period'] : 'month' ) ){

			// the upgrade amounts are in the user's own billing period, the only one offered to an upgrading yearly subscriber

			$plan_data['upgrade'] = $plan['upgrade'];
		}

		if( !empty($plan['endpoint_url']) ){
			
			$plan_data['endpoint'] = $plan['endpoint_url'];
		}
		
		if( !empty($plan['back_url']) ){
			
			$plan_data['back'] = $plan['back_url'];
		}
		
		if( !empty($plan['items']) ){
			
			$plan_data['items'] = $plan['items'];
		}
		
		$agreement_url 	= $this->get_agreement_url($plan_data);	
		
		return $agreement_url;
	}
	
	/**
	 * Signature of the plan sent to the checkout, with the key shared with the server:
	 * the visitor can't change the price or the period of a signed plan
	 */

	public function get_plan_signature( $plan_key, $encoded_data ){

		if( empty($this->parent->client->key) ) return '';

		return hash_hmac( 'sha256', $plan_key . '|' . $encoded_data, md5( $this->parent->client->key ) );
	}

	public function get_agreement_url( $data ){
		
		//get plan_data
		
		$plan_data =array(
		
			'id' 		=> '',
			'name' 		=> '',
			'options' 	=> array(),
			'price' 	=> 0,
			'fee' 		=> 0,
			'currency' 	=> '$',
			'period' 	=> 'month',
			'fperiod' 	=> 'once',
			'storage' 	=> array('templates' => 0 ),
			'subscriber'=> $this->parent->user->user_email,
			'client'	=> $this->parent->client->url,
			'endpoint'	=> '',
			'back'		=> '',
			'meta' 		=> array(),
			'upgrade' 	=> array(),
			'items'		=> array(),
			'sponsored'	=> '',
		);
		
		if( !empty($data) ){
			
			foreach( $plan_data as $k => $v ){
				
				if( isset($data[$k]) ){
					
					$value = $data[$k];
					
					if( $k == 'options' ){
						
						sort($value);
					}
					/*
					elseif( $k == 'storage' ){
						
						ksort($value);
					}
					*/
					
					$plan_data[$k] = $value;
				}
			}
		}
		
		// only sent when set, the other plans keep the same data
		
		if( !empty($data['switch']) ){
			
			$plan_data['switch'] = 'year';
		}
		
		if( !empty($data['change']) ){
			
			$plan_data['change'] = 'renewal';
		}

		$plan_data = esc_attr( json_encode( $plan_data ) );

		$plan_key = md5( 'plan' . $plan_data . $this->parent->_time . $this->parent->user->user_email );

		$encoded_data = $this->parent->base64_urlencode($plan_data);

		//get agreement url

		$agreement_url = add_query_arg(array(

			'pk' => $plan_key,
			'pd' => $encoded_data,
			'ps' => $this->get_plan_signature($plan_key,$encoded_data),
			'du' => parse_url($this->parent->urls->primary,PHP_URL_HOST),
			'_'	 => $this->parent->_time,

		),$this->parent->server->url . '/agreement/');

		return $agreement_url;
	}
	
	/**
	 * Whether the plan gives access to a range (gallery) of a layer type
	 */

	public function plan_has_range( $plan, $range ){

		if( isset($plan['options'][0]) && in_array( $range['slug'], $plan['options'] ) ){

			return true;
		}
		elseif( isset( $plan['taxonomies'][$range['taxonomy']]['terms'][$range['slug']]['has_term'] ) && $plan['taxonomies'][$range['taxonomy']]['terms'][$range['slug']]['has_term'] === true ){

			return true;
		}

		return false;
	}

	/**
	 * The galleries of the plan, as the Resources section of the plan page lists them:
	 * [ slug => { name, count, has_access, storage } ], storage being the saved projects allowed in its layer type
	 */

	public function get_plan_ranges( $plan ){

		$ranges = array();

		if( !empty($plan['info']['total_storage']) ){

			foreach( $this->parent->layer->get_layer_types() as $type ){

				if( empty($type->ranges) || !isset($plan['info']['total_storage'][$type->name]) ) continue;

				foreach( $type->ranges as $range ){

					if( $range['count'] > 0 && ( empty($type->addon) || $type->addon->term_id != $range['term_id'] ) ){

						$ranges[$range['slug']] = array(

							'name' 			=> $range['name'],
							'count' 		=> intval(apply_filters('ltple_plan_range_count',$range['count'],$range)),
							'has_access' 	=> $this->plan_has_range($plan,$range),
							'storage' 		=> intval($plan['info']['total_storage'][$type->name]),
						);
					}
				}
			}
		}

		return $ranges;
	}

	/**
	 * What the plan allows with the exports: personal use, selling the products made from them, or selling the designs too
	 */

	public function get_export_licenses(){

		return array(

			'personal' 	=> array(

				'label' 	=> __( 'Personal use', 'live-template-editor-client' ),
				'short' 	=> __( 'Personal use', 'live-template-editor-client' ),
				'text' 		=> __( 'Use your exports for yourself, your family and gifts. Selling them, or what you make from them, is not included.', 'live-template-editor-client' ),
			),
			'products' 	=> array(

				'label' 	=> __( 'Commercial license: sell products', 'live-template-editor-client' ),
				'short' 	=> __( 'Sell products', 'live-template-editor-client' ),
				'text' 		=> __( 'Sell the physical items you make from your exports: cut, engraved, printed, painted or sewn products, and work for your clients. The digital files themselves are not for sale.', 'live-template-editor-client' ),
			),
			'designs' 	=> array(

				'label' 	=> __( 'Commercial license: sell products and designs', 'live-template-editor-client' ),
				'short' 	=> __( 'Sell products & designs', 'live-template-editor-client' ),
				'text' 		=> __( 'Sell the physical items you make from your exports, and sell your exported designs as digital files (PNG, SVG, DXF). Reselling the elements of the library on their own, or as a pack, is not included.', 'live-template-editor-client' ),
			),
		);
	}

	public function get_plan_export_license( $plan ){

		$licenses = $this->get_export_licenses();

		$license = !empty($plan['id']) ? get_post_meta($plan['id'],'export_license',true) : '';

		return isset($licenses[$license]) ? $license : '';
	}

	public function add_plan_table_license( $table, $plan ){

		if( $license = $this->get_plan_export_license($plan) ){

			$licenses = $this->get_export_licenses();

			$table .= '<div class="plan_section">' . esc_html__( 'License', 'live-template-editor-client' ) . '</div>';

			$table .= '<table id="plan_export_license" class="table table-striped">';

				$table .= '<tr><th>' . esc_html__( 'Use of your exports', 'live-template-editor-client' ) . '</th></tr>';

				$table .= '<tr><td><b>' . esc_html($licenses[$license]['label']) . '</b><br>' . esc_html($licenses[$license]['text']) . ( ( $terms = get_page_by_path('terms') ) ? ' <a href="' . esc_url(get_permalink($terms) . '#export-license') . '">' . esc_html__( 'See the terms', 'live-template-editor-client' ) . '</a>' : '' ) . '</td></tr>';

			$table .= '</table>';
		}

		return $table;
	}

	public function add_plan_info_license( $items, $plan ){

		if( ( $license = $this->get_plan_export_license($plan) ) && $license != 'personal' ){

			$licenses = $this->get_export_licenses();

			$items[] = '<span>' . esc_html($licenses[$license]['label']) . '</span>';
		}

		return $items;
	}

	public function get_plan_table( $plan, $usage = null ){

		// get layer types
		
		$layer_types = $this->parent->layer->get_layer_types();
		
		// get headers
		
		$headers = array(
		
			'resources'	=> '<i class="fas fa-cubes"></i> Resources',
		);
		
		// get resources
		
		$resources = array();
		
		if( !empty($plan['info']['total_storage']) ){
			
			foreach( $layer_types as $type ){

				$row ='';

				foreach( $plan['info']['total_storage'] as $storage_unit => $total_storage_amount ){
					
					$ranges = array();
					
					if( !empty($type->ranges) ){
						
						foreach( $type->ranges as $range ){
							
							if( $range['count'] > 0 ){
								
								if( empty($type->addon) || $type->addon->term_id != $range['term_id'] ){
								
									$ranges[] = $range;
								}
							}
						}
					}
					
					if( $type->name == $storage_unit && !empty($ranges) ){
						
						// get section
						
						$section = $type->gallery_section->name;
						
						// get header
						
						$row .='<tr>';
						
							$row .='<th style="width:40%;">';
							
								$row .= $storage_unit;

							$row .='</th>';
							
							$row .='<th style="width:20%;text-align:center;">';
							
								$row .= '<div data-html="true" data-toggle="popover" data-bs-toggle="popover" data-placement="bottom" data-bs-placement="bottom" data-trigger="hover" data-bs-trigger="hover" data-title="Access" data-bs-title="Access" data-content="Access to the range of resources within the ' . $storage_unit . ' gallery" data-bs-content="Access to the range of resources within the ' . $storage_unit . ' gallery">';
									
									$row .= 'Access';
								
									$row .= ' <i class="fas fa-question-circle" style="font-size:13px;"></i>';
								
								$row .='</div>';

							$row .='</th>';	
							
							$row .='<th style="width:20%;text-align:center;">';
								
								$row .= '<div data-html="true" data-toggle="popover" data-bs-toggle="popover" data-placement="bottom" data-bs-placement="bottom" data-trigger="hover" data-bs-trigger="hover" data-title="Resources" data-bs-title="Resources" data-content="The amount of ' . $this->parent->layer->get_storage_name($type->storage) . 's' . ' included in the range of resources" data-bs-content="The amount of ' . $this->parent->layer->get_storage_name($type->storage) . 's' . ' included in the range of resources">';
									
									//$row .= $this->parent->layer->get_storage_name($type->storage) . 's';
									
									$row .= 'Resources';
									
									$row .= ' <i class="fas fa-question-circle" style="font-size:13px;"></i>';
								
								$row .='</div>';

							$row .='</th>';

							$row .='<th style="width:20%;text-align:center;">';
								
								$row .= '<div data-html="true" data-toggle="popover" data-bs-toggle="popover" data-placement="bottom" data-bs-placement="bottom" data-trigger="hover" data-bs-trigger="hover" data-title="Storage" data-bs-title="Storage" data-content="The amount of saved ' . $this->parent->layer->get_storage_name($type->storage) . 's' . ' allowed by the plan" data-bs-content="The amount of saved ' . $this->parent->layer->get_storage_name($type->storage) . 's' . ' allowed by the plan">';
								
									$row .= 'Storage';
									
									$row .= ' <i class="fas fa-question-circle" style="font-size:13px;"></i>';
								
								$row .='</div>';
							
							$row .='</th>';
							
						$row .='</tr>';						
						
						// get ranges
						
						foreach( $ranges as $i => $range ){
							
							$preview_url = add_query_arg(array(
								
								'layer[default_storage]' => $type->storage,
								'gallery' 	=> $type->slug,
								'range' 	=> $range['slug'],
								'output' 	=> 'widget',
							
							),$this->parent->urls->editor);

							$modal_id='modal_'.md5($preview_url);

							$has_access = $this->plan_has_range($plan,$range);
							
							$row .='<tr>';
							
								$row .='<td class="p-0">';

									$row .='<div class="p-3" style="cursor:pointer;" type="button" data-bs-toggle="modal" data-toggle="modal" data-target="#'.$modal_id.'" data-bs-target="#'.$modal_id.'">';
										
										$row .='<b>';
											
											$row .= $range['name'];
											
										$row .='</b>';

										$row.='<i class="fas fa-eye pull-right hidden-xs" style="color:#b5b5b5;"></i>'.PHP_EOL;

										$row.='<div class="modal fade" id="'.$modal_id.'" tabindex="-1" role="dialog">'.PHP_EOL;
											
											$row.='<div class="modal-dialog modal-full" role="document">'.PHP_EOL;
												
												$row.='<div class="modal-content">'.PHP_EOL;
												
													$row.='<div class="modal-header">'.PHP_EOL;
														
														$row.='<h4 class="modal-title text-left">Gallery</h4>'.PHP_EOL;
													
														$row.='<button type="button" class="close m-0 p-0 border-0 bg-transparent" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>'.PHP_EOL;
														
													$row.='</div>'.PHP_EOL;
													
													$row.= '<iframe data-src="'.$preview_url.'" style="width:100%;position:relative;bottom:0;border:0;height:calc( 100vh - 40px);overflow:hidden;"></iframe>';											
													
												$row.='</div>'.PHP_EOL;
												
											$row.='</div>'.PHP_EOL;
											
										$row.='</div>'.PHP_EOL;
									
									$row.='</div>'.PHP_EOL;
									
								$row .='</td>';
								
								$row .='<td style="vertical-align:middle;text-align:center;">';
									
									if( $has_access ){
										
										$row .= '<span class="far fa-check-circle" style="font-size:30px;color:#3dd643;" aria-hidden="true"></span>';
									}											
									else{
										
										$row .= '<span class="far fa-times-circle" style="font-size:30px;color:#ec3344;" aria-hidden="true"></span>';
									}

								$row .='</td>';
								
								$row .='<td style="vertical-align:middle;text-align:center;">';

									$row .='<span class="badge">';
									
										$row .= $this->parent->gallery->get_badge_count(apply_filters('ltple_plan_range_count',$range['count'],$range));
									
									$row .= '</span>';
									
								$row .='</td>';
								
								if( $i == 0 ){
									
									$row .='<td rowspan="' . count($ranges) . '" style="text-align:center;background:#efefef;vertical-align:middle;">';

										if( $total_storage_amount > 0 ){
											
											$row .= '<span class="badge">';
											
												if( is_array($usage) ){
													
													$storage_usage = isset($usage[$storage_unit]) ? $usage[$storage_unit] : 0;
													
													$row .= $storage_usage .' / ' . $total_storage_amount;
												}
												else{
												
													$row .= $total_storage_amount;
												}
												
											$row .= '</span>';
										}
										else if( $has_access ){
											
											$row .= '<span class="badge">';
											
												$row .= 'N/A';
											
											$row .= '</span>';
										}
										else{
											
											$row .= '<span class="badge">0</span>';
										}
										
									$row .='</td>';
								}
							
							$row .='</tr>';
						}
					}
				}
				
				if( !empty($section) && !empty($row) ){
				
					$resources['resources'][$section][] = $row;
				}
			}
		}
		
		$resources = apply_filters('ltple_plan_table_resources',$resources,$plan);
		
		// get table
		
		$table = '<div id="plan_table">'.PHP_EOL;
			
			if( $services = apply_filters('ltple_plan_table_services','',$plan) ){
				
				$table .= '<h2><i class="fas fa-server"></i> Cloud Services</h2>';

				$table .= $services;
			}
			
			$table .= '<div id="plan_storage" style="display:block;">';				
				
				foreach( $resources as $resource => $sections ){
					
					$table .= '<h2>' . $headers[$resource] . '</h2>';
				
					foreach( $sections as $section => $rows ){
						
						$md5 = md5($section);
						
						$table .= '<a data-toggle="collapse" data-bs-toggle="collapse" data-target="#section_'.$md5.'" data-bs-target="#section_'.$md5.'" class="plan_section">';
						
							$table .= $section . ' <i class="fas fa-angle-down pull-right" style="font-size:25px;"></i>';
						
						$table .= '</a>';
						
						$table .= '<div id="section_'.$md5.'" class="panel-collapse collapse">';
				
							$table .='<table class="table table-striped">';
							
							foreach( $rows as $row ){
			
								$table .= $row;
							}
							
							$table .='</table>';
							
						$table .= '</div>';
					}
				}

			$table .= '</div>';
			
			if( $extra = apply_filters('ltple_plan_table_extra','',$plan) ){
				
				$table .= '<h2><i class="far fa-gem"></i> Extra Features</h2>';

				$table .= $extra;
			}

		$table .= '</div>'.PHP_EOL;

		return $table;
	}

	public function add_plan_table_services($table,$plan){

		if( $this->parent->settings->is_enabled('bandwidth') ){
			
			$total_bandwidth = isset( $plan['info']['total_bandwidth'] ) ? $plan['info']['total_bandwidth'] : 0;
			
            $total_disk_space = isset( $plan['info']['total_disk_space'] ) ? $plan['info']['total_disk_space'] : 0;
                
            $max_file_size = isset( $plan['info']['max_file_size'] ) ? $plan['info']['max_file_size'] : 0;
        
            $file_types = isset( $plan['info']['file_types'] ) ? $plan['info']['file_types'] : array();

			if( $total_bandwidth > 0 && !empty($file_types) ){

				$md5 = md5(rand());

                $rowspan = count($file_types);
				
				$table .='<a data-toggle="collapse" data-bs-toggle="collapse" data-target="#section_'.$md5.'" data-bs-target="#section_'.$md5.'" class="plan_section">Hosting <i class="fas fa-angle-down pull-right" style="font-size:25px;"></i></a>';
				
				$table .= '<div id="section_'.$md5.'" class="panel-collapse">';
					
					$table .= '<table id="plan_licenses" class="table table-striped">';
                        
                        $table .= '<tr>';
                    
                            $table .= '<th style="width:40%;">';	
                                
                                $table .= 'Media Storage';
                                
                            $table .= '</th>';

                            $table .= '<th style="width:20%;text-align:center;">';

                                $table .= '<div data-html="true" data-toggle="popover" data-bs-toggle="popover" data-placement="bottom" data-bs-placement="bottom" data-trigger="hover" data-bs-trigger="hover" data-title="Upload" data-bs-title="Upload" data-content="Upload capability and access rights" data-bs-content="Upload capability and access rights" data-bs-original-title="" title="">Upload <i class="fas fa-question-circle" style="font-size:13px;"></i></div>';
                            
                            $table .= '</th>';

                            $table .= '<th style="width:20%;text-align:center;">';							
                    
                                $table .= '<div data-html="true" data-toggle="popover" data-bs-toggle="popover" data-placement="bottom" data-bs-placement="bottom" data-trigger="hover" data-bs-trigger="hover" data-title="Bandwidth" data-bs-title="Bandwidth" data-content="Monthy bandwidth usage limit" data-bs-content="Monthy bandwidth usage limit" data-original-title="" title="">Bandwidth <i class="fas fa-question-circle" style="font-size:13px;"></i></div>';
                                
                            $table .= '</th>';	
                            
                            $table .= '<th style="width:20%;text-align:center;">';							
                    
                                $table .= '<div data-html="true" data-toggle="popover" data-bs-toggle="popover" data-placement="bottom" data-bs-placement="bottom" data-trigger="hover" data-bs-trigger="hover" data-title="Disk Space" data-bs-title="Disk Space" data-content="The total disk space allowed by the plan" data-bs-content="The total disk space allowed by the plan" data-original-title="" title="">Disk Space <i class="fas fa-question-circle" style="font-size:13px;"></i></div>';
                                
                            $table .= '</th>';
                            
                        $table .= '</tr>';
                              
                        $i = 0;

                        foreach( $file_types as $file_type ){
                            
                            $table .= '<tr>';
                        
                                $table .= '<td>';	
                                    
                                    $table .= '<b>';
                                    
                                        $table .= $file_type['name'];
                                    
                                    $table .= '</b>';
                                    
                                $table .= '</td>';

                                $table .= '<td style="text-align:center;">';							
                        
                                    if( $file_type['has_access'] === true ){
										
										$table .= '<span class="far fa-check-circle" style="font-size:30px;color:#3dd643;" aria-hidden="true"></span>';
									}											
									else{
										
										$table .= '<span class="far fa-times-circle" style="font-size:30px;color:#ec3344;" aria-hidden="true"></span>';
									}
                                    
                                $table .= '</td>';	

                                if( $i === 0 ){

                                    $table .= '<td rowspan="'.$rowspan.'" style="text-align:center;vertical-align:middle;background:#efefef;">';							
                            
                                        $table .= '<span class="badge">'.$total_bandwidth.' GB</span>';
                                        
                                    $table .= '</td>';	
                                    
                                    $table .= '<td rowspan="'.$rowspan.'" style="text-align:center;vertical-align:middle;">';							
                            
                                        $table .= '<span class="badge">'.$total_disk_space.' GB</span>';

                                    $table .= '</td>';
                                }

                            $table .= '</tr>';

                            ++$i;
                        }

					$table .= '</table>';
					
				$table .= '</div>';
			}
		}
		
		return $table;
	}
	
	public function render_subscription_plan( $atts ){
		
		$atts = shortcode_atts( array(
		
			'id'		 	=> NULL,
			'widget' 		=> 'false',
			'button' 		=> NULL,
			'attributes' 	=> true
			
		), $atts, 'subscription-plan' );		
		
		if( !is_null($atts['id']) && is_numeric($atts['id']) ){
			
			$plan_id = intval($atts['id']);
			
			$total_price_amount 	= 0;
			$total_fee_amount 		= 0;
			$total_price_period		= 'month';
			$total_fee_period		= 'once';
			$total_price_currency	= '$';
			
			$option_name = 'plan_options';
			
			if( $plan = $this->get_plan_info($plan_id) ){
				
				//get plan options
				
				$plan_options = $plan['options'];

				// get total_price_amount & total_storage
				
				$total_price_amount = $plan['info']['total_price_amount'];	
				$total_fee_amount 	= $plan['info']['total_fee_amount'];	
				$total_storage 		= $plan['info']['total_storage'];
				
				// user has plan

				$user_has_plan = isset($plan['user_has_plan']) ? $plan['user_has_plan'] : false;
				
				// user plan upgrade

				$plan_upgrade = $plan['upgrade'];
				
				$total_upgrade = 0;
				
				if(!empty($plan_upgrade)){
					
					foreach($plan_upgrade['now'] as $option => $value){
						
						$total_upgrade += $value;
					}
				}
				
				// get action

				$action = isset($plan['action']) ? $plan['action'] : 'subscribe';				
				
				//get agreement url	

				$agreement_url = $plan['agreement_url'];
				
				if( !empty($_GET['period']) && is_string($_GET['period']) && !empty($plan['agreement_urls'][$_GET['period']]) ){
					
					// the checkout modal of the chosen period
					
					$agreement_url = $plan['agreement_urls'][$_GET['period']];
				}
				
				//get subscription plan

				$shortcode = '';
				
				if( $message = $this->parent->session->get_user_data('message') ){ 
				
					//output message
				
					$shortcode .= $message;
				}						
				elseif( !empty($this->message) ){ 
				
					//output message
				
					$shortcode .= $this->message;
				}	
				
				if( !is_null($atts['widget']) && $atts['widget']==='true' ){
					
					$shortcode .= '<div class="modal-body" style="padding:0px;">'.PHP_EOL;
					
						$shortcode .= '<iframe sandbox="allow-scripts allow-top-navigation allow-forms allow-same-origin" src="'.$agreement_url.'" style="position:relative;width:100%;bottom: 0;border:0;height:' . ($this->iframe_height - 10 ) . 'px;overflow: hidden;"></iframe>';													
				
					$shortcode .= '</div>';
				}
				else{		

					$shortcode .='<div id="plan_form">';
						
						// Output iframe
						
						if( $atts['attributes'] === true ){
							
							$shortcode .= $this->get_plan_table($plan);
						
							$shortcode .='<hr style="display:block;"></hr>';
						}
						
						$periods = !empty($plan['periods']) ? $plan['periods'] : array('month');
						
						if( count($periods) > 1 ){
							
							// monthly / yearly choice: radios before the price and the buttons so that css shows the chosen period, also without javascript
							
							$shortcode .= $this->get_billing_switch_style();
							
							foreach( $periods as $i => $period ){
								
								$shortcode .= '<input type="radio" class="ltple-billing-input ltple-billing-input-' . $period . '" name="ltple_billing_' . $plan_id . '" id="ltple_billing_' . $plan_id . '_' . $period . '" value="' . $period . '"' . ( $i === 0 ? ' checked="checked"' : '' ) . '/>';
							}
						}
						
						$shortcode .= '<div id="plan_price">';
							
							if( count($periods) > 1 ){
								
								$shortcode .= '<div class="ltple-billing-switch" role="group" aria-label="' . esc_attr__( 'Billing period', 'live-template-editor-client' ) . '">';
								
									$shortcode .= '<label for="ltple_billing_' . $plan_id . '_month">' . esc_html__( 'Monthly', 'live-template-editor-client' ) . '</label>';
								
									$shortcode .= '<label for="ltple_billing_' . $plan_id . '_year">' . esc_html__( 'Yearly', 'live-template-editor-client' );
									
										if( $saving = $this->get_yearly_saving_label() ){
											
											$shortcode .= ' <small>' . esc_html($saving) . '</small>';
										}
										
									$shortcode .= '</label>';
								
								$shortcode .= '</div>';
							}
							
							foreach( $periods as $period ){
								
								$shortcode .= '<div class="ltple-billing-period' . ( count($periods) > 1 ? ' ltple-billing-' . $period : '' ) . '">';

									$shortcode .= $plan['price_tags'][$period];
									
									if( $period == 'year' && !empty($plan['info']['yearly_price_amount']) ){
										
										$shortcode .= '<div class="ltple-billing-note">';
										
											$shortcode .= sprintf( esc_html__( '%s / month billed yearly', 'live-template-editor-client' ), $plan['info']['total_price_currency'] . number_format( $plan['info']['yearly_price_amount'] / 12, 2 ) );
											
										$shortcode .= '</div>';
									}
									
								$shortcode .= '</div>';
							}
							
						$shortcode .= '</div>';
						
						$shortcode .= '</br>';
						
						$shortcode .= '<div id="plan_button" ' . ( !empty($plan_content) ? 'style="padding-bottom:40px;"' : '' ) . '>';				
							
							$shortcode .='<span class="payment-errors"></span>'.PHP_EOL;

							if( $action == 'unlocked' ){
								
								$shortcode .='<a class="btn btn-info btn-lg" href="' . $this->parent->urls->current . '">'.PHP_EOL;
							
									$shortcode .='Unlocked'.PHP_EOL;
							
								$shortcode .='</a>'.PHP_EOL;
							}
							elseif( empty($this->parent->user->ID) || $this->parent->user->plan['holder'] == $this->parent->user->ID ){
								
								if( !empty($this->buttons[$plan_id]) && count($periods) == 1 && $periods[0] == 'month' ){
									
									$shortcode .= reset($this->buttons[$plan_id]).PHP_EOL;
								}
								else{
									
									// the modals stay out of the hidden period blocks
									
									$modals = '';
									
									foreach( $periods as $period ){
										
										$checkout = $this->get_plan_checkout_button( $plan, $period, $atts );
										
										$shortcode .= count($periods) > 1 ? '<div class="ltple-billing-period ltple-billing-' . $period . '">' . $checkout['button'] . '</div>' : $checkout['button'];
										
										$modals .= $checkout['modal'];
									}
									
									$shortcode .= $modals;
								}
							}
							else{
								
								$shortcode .='via manager account'.PHP_EOL;
							}
							
						$shortcode .='</div>'.PHP_EOL;
					$shortcode .='</div>'.PHP_EOL;	
				}
			}
		}		
		
		return $shortcode;
	}
	
	/**
	 * The checkout button of a plan for one billing period, and its modal (kept apart, out of the hidden period blocks)
	 */

	public function get_plan_checkout_button( $plan, $period, $atts ){

		$plan_id 		= $plan['id'];
		$action 		= isset($plan['action']) ? $plan['action'] : 'subscribe';
		$agreement_url 	= !empty($plan['agreement_urls'][$period]) ? $plan['agreement_urls'][$period] : $plan['agreement_url'];

		$total_price_amount 	= $plan['info']['total_price_amount'];
		$total_fee_amount 		= $plan['info']['total_fee_amount'];
		$total_price_currency 	= $plan['info']['total_price_currency'];

		$period_action = !empty($plan['period_actions'][$period]) ? $plan['period_actions'][$period] : $action;
		
		$is_switch 	= ( $period_action == 'switch' );
		$is_renewal = ( $period_action == 'renewal' );

		$modal_id = 'modal_'.md5($agreement_url);

		$button = '';

		if( $period_action == 'renew' ){

			$button .='<button type="button" class="btn btn-success btn-lg" data-toggle="modal" data-bs-toggle="modal" data-target="#'.$modal_id.'" data-bs-target="#'.$modal_id.'">'.PHP_EOL;

				$button .= ucfirst($action).PHP_EOL;

			$button .='</button>'.PHP_EOL;
		}
		else{

			$button .='<button type="button" class="btn btn-primary btn-lg" data-toggle="modal" data-bs-toggle="modal" data-target="#'.$modal_id.'" data-bs-target="#'.$modal_id.'">'.PHP_EOL;

				if( $is_switch ){
					
					$button .= esc_html__( 'Switch to yearly', 'live-template-editor-client' ).PHP_EOL;
				}
				elseif( $is_renewal ){
					
					$button .= ( !empty($plan['user_has_plan']) && $period == 'month' ? esc_html__( 'Switch to monthly at renewal', 'live-template-editor-client' ) : esc_html__( 'Change at renewal', 'live-template-editor-client' ) ).PHP_EOL;
				}
				elseif(!empty($atts['button'])){

					$button .= ucfirst($atts['button']).PHP_EOL;
				}
				elseif($total_price_amount == 0 && $total_fee_amount == 0 ){

					$button .='Start'.PHP_EOL;
				}
				elseif($total_price_amount == 0 && $total_fee_amount > 0 ){

					$button .='Order'.PHP_EOL;
				}
				elseif( $action == 'upgrade' ){

					$button .='Upgrade'.PHP_EOL;
				}
				else{

					$button .='Subscribe'.PHP_EOL;
				}

			$button .='</button>'.PHP_EOL;
		}

		$modal ='<div class="modal fade" id="'.$modal_id.'" tabindex="-1" role="dialog">'.PHP_EOL;

			$modal .='<div class="modal-dialog modal-lg" role="document">'.PHP_EOL;

				$modal .='<div class="modal-content">'.PHP_EOL;

					$modal .='<div class="modal-header">'.PHP_EOL;

						$modal .= '<h4 class="modal-title">';

							$modal .= $plan['title'];

							if( $total_price_amount > 0 && $action != 'upgrade' ){

								if( $period == 'year' ){

									$modal .= ' (' . $plan['info']['yearly_price_amount'] . $total_price_currency.' / year)'.PHP_EOL;
								}
								else{

									$modal .= ' (' . $total_price_amount . $total_price_currency.' / '.$plan['info']['total_price_period'].')'.PHP_EOL;
								}
							}

						$modal .= '</h4>'.PHP_EOL;

						$modal .='<button type="button" class="close m-0 p-0 border-0 bg-transparent" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>'.PHP_EOL;

					$modal .='</div>'.PHP_EOL;

					if( $this->parent->user->loggedin ){

						$modal .= '<iframe sandbox="allow-scripts allow-top-navigation allow-forms allow-same-origin" data-src="' . get_permalink( $plan_id ) . '?output=widget' . ( $period != $plan['periods'][0] ? '&period=' . $period : '' ) . '" style="width: 100%;position:relative;top:0px;margin-bottom:-20px;bottom: 0;border:0;height:'.$this->iframe_height . 'px;overflow: hidden;"></iframe>';
					}
					else{

						$modal .='<div class="modal-body">'.PHP_EOL;

							$modal .= '<div style="font-size:20px;padding:20px;margin:0px;" class="alert alert-warning">';

								$modal .= 'You need to log in first...';

								$modal .= '<div class="pull-right">';

									$modal .= '<a style="margin:0 2px;" class="btn-lg btn-success" href="' . wp_login_url( 'http://'.$_SERVER['SERVER_NAME'].$_SERVER['REQUEST_URI'] ) . '">Login</a>';

									$modal .= '<a style="margin:0 2px;" class="btn-lg btn-info" href="'. wp_login_url( 'http://'.$_SERVER['SERVER_NAME'].$_SERVER['REQUEST_URI'] ) .'&action=register">Register</a>';

								$modal .= '</div>';

							$modal .= '</div>';

						$modal .='</div>'.PHP_EOL;
					}

				$modal .='</div>'.PHP_EOL;

			$modal .='</div>'.PHP_EOL;

		$modal .='</div>'.PHP_EOL;

		return array(

			'button' 	=> $button,
			'modal' 	=> $modal,
		);
	}

	/**
	 * Css of the monthly / yearly choice: the checked radio shows its price and its button
	 */

	public function get_billing_switch_style(){

		static $done = false;

		if( $done ) return '';

		$done = true;

		return '<style>
			.ltple-billing-input{position:absolute;opacity:0;width:1px;height:1px;pointer-events:none;}
			.ltple-billing-switch{display:inline-flex;margin-bottom:12px;border:1px solid #d0d5dd;border-radius:30px;padding:3px;font-size:14px;}
			.ltple-billing-switch label{margin:0;padding:6px 16px;border-radius:30px;cursor:pointer;font-weight:600;}
			.ltple-billing-switch small{font-weight:400;opacity:.8;}
			.ltple-billing-input-month:checked ~ #plan_price label[for$="_month"],
			.ltple-billing-input-year:checked ~ #plan_price label[for$="_year"]{background:#222;color:#fff;}
			.ltple-billing-input:focus-visible ~ #plan_price .ltple-billing-switch{outline:2px solid #3858e9;outline-offset:2px;}
			.ltple-billing-year{display:none;}
			.ltple-billing-input-year:checked ~ #plan_price .ltple-billing-month,
			.ltple-billing-input-year:checked ~ #plan_button .ltple-billing-month{display:none;}
			.ltple-billing-input-year:checked ~ #plan_price .ltple-billing-year,
			.ltple-billing-input-year:checked ~ #plan_button .ltple-billing-year{display:block;}
			.ltple-billing-note{font-size:14px;opacity:.75;}
		</style>';
	}

    /**
     * [subscription-plans-table]: the rows are in the html, so that the visitors without javascript,
     * the crawlers and the ai agents read the plans (the api /ltple-plans/v1/list/ returns the same rows)
     */

    public function render_plans_table($atts){

        $items = $this->get_plans_list(null);

        $fields = $this->get_plans_table_fields($items);

        if( empty($items) ) return '';

        // the styles in the html of the shortcode: a style enqueued from the content comes after the head, and the
        // css combiner of the sites leaves it out (the table had no style, nor its mobile cards)

        $css = '

            .ltple-plans-table-wrap{
                overflow-x:auto;
                margin:0 0 20px 0;
            }
            .ltple-plans-table{
                width:100%;
                border-collapse:collapse;
                background:transparent;
            }
            .ltple-plans-table th,
            .ltple-plans-table td{
                padding:12px 10px;
                vertical-align:middle;
                border-bottom:1px solid #e5e5e5;
                text-align:left;
            }
            .ltple-plans-table thead th{
                font-weight:700;
                white-space:nowrap;
            }
            .ltple-plans-table tbody th a{
                font-weight:700;
            }
            .ltple-plans-table small{
                opacity:.75;
            }
            /* mobile: each plan a card, as the card view of the list tables (get_table): the preview and the name
               on top, then a line per column, its name on the left (data-label) */

            @media (max-width: 767px){
                .ltple-plans-table,
                .ltple-plans-table tbody,
                .ltple-plans-table tr,
                .ltple-plans-table tbody th,
                .ltple-plans-table tbody td{
                    display:block;
                    width:100%;
                }
                .ltple-plans-table thead{
                    display:none;
                }
                .ltple-plans-table tbody tr{
                    display:flex;
                    flex-wrap:wrap;
                    align-items:center;
                    margin:0 0 10px 0;
                    background-color:#fff !important;
                    border:1px solid #e5e5e5;
                    border-radius:4px;
                    overflow:hidden;
                }
                .ltple-plans-table tbody th,
                .ltple-plans-table tbody td{
                    display:flex;
                    gap:4px 10px;
                    padding:8px 12px;
                    border-top:none !important;
                    border-bottom:1px solid #f0f0f0;
                    background:transparent !important;
                    overflow-wrap:anywhere;
                    word-break:break-word;
                }
                .ltple-plans-table tbody tr > :last-child{
                    border-bottom:none;
                }
                .ltple-plans-table tbody td[data-label]::before{
                    content:attr(data-label);
                    flex:0 0 35%;
                    max-width:35%;
                    font-size:12px;
                    color:#888;
                }
                .ltple-plans-table tbody td > *{
                    flex:1 1 0;
                    min-width:0;
                }
                .ltple-plans-table tbody td.ltple-plans-preview{
                    flex:0 0 auto;
                    width:auto;
                    padding:8px 0 8px 12px;
                    border-bottom:none;
                }
                .ltple-plans-table tbody td.ltple-plans-preview div[style*="background"]{
                    width:80px !important;
                    height:80px !important;
                    background-size:cover !important;
                    background-position:center center !important;
                    border-radius:4px;
                    display:block !important;
                }
                .ltple-plans-table tbody th{
                    flex:1 1 0;
                    width:auto;
                    min-width:0;
                    border-bottom:none;
                    font-size:16px;
                }
                .ltple-plans-table tbody th + td{
                    border-top:1px solid #f0f0f0 !important;
                }
                .ltple-plans-table tbody td ul{
                    white-space:normal !important;
                }
            }
        ';

        $shortcode = '<style id="ltple-plans-table-css">' . trim(preg_replace('/\s+/',' ',$css)) . '</style>';

        $shortcode .= '<div class="ltple-plans-table-wrap">';

            $shortcode .= '<table class="table table-striped ltple-plans-table">';

                $shortcode .= '<thead><tr>';

                foreach( $fields as $field ){

                    $class = $field['field'] == 'preview' ? ' class="ltple-plans-preview"' : '';

                    $shortcode .= '<th scope="col"' . $class . '>' . ( $field['field'] == 'preview' ? '<span class="sr-only">' . esc_html__( 'Preview', 'live-template-editor-client' ) . '</span>' : esc_html($field['content']) ) . '</th>';
                }

                $shortcode .= '</tr></thead>';

                $shortcode .= '<tbody>';

                foreach( $items as $item ){

                    $shortcode .= '<tr>';

                    foreach( $fields as $field ){

                        $value = isset($item[$field['field']]) ? $item[$field['field']] : '';

                        if( $field['field'] == 'preview' ){

                            $shortcode .= '<td class="ltple-plans-preview">' . $value . '</td>';
                        }
                        elseif( $field['field'] == 'name' ){

                            $shortcode .= '<th scope="row">' . $value . '</th>';
                        }
                        else{

                            $shortcode .= '<td data-label="' . esc_attr($field['content']) . '">' . ( $value !== '' ? $value : '&ndash;' ) . '</td>';
                        }
                    }

                    $shortcode .= '</tr>';
                }

                $shortcode .= '</tbody>';

            $shortcode .= '</table>';

        $shortcode .= '</div>';

        // below the table: what every plan includes, from the add-ons (ltple_plans_table_after)

        $shortcode .= apply_filters('ltple_plans_table_after','',$items);

        return $shortcode;
    }

	/**
	 * Columns of the plans table: the add-ons add their own with the ltple_plans_table_fields filter,
	 * placed by position, and a column that no plan has a value for is left out
	 */

    public function get_plans_table_fields( $items=array() ){

        $fields = array(

            array(

                'field' 	=> 'preview',
                'sortable' 	=> 'false',
                'content' 	=> '',
                'position'  => 0,
            ),
            array(

                'field' 		=> 'name',
                'sortable' 		=> 'true',
                'content' 		=> 'Name',
                'filter-control'=> 'input',
                'position'      => 10,
            ),
            array(

                'field' 		=> 'price',
                'sortable' 		=> 'true',
                'sorter'        => 'numericSorter',
                'content' 		=> 'Price',
                'filter-control'=> 'input',
                'position'      => 20,
            ),
            array(

                'field' 		=> 'library',
                'sortable' 		=> 'true',
                'sorter'        => 'numericSorter',
                'content' 		=> __( 'Library', 'live-template-editor-client' ),
                'filter-control'=> 'input',
                'position'      => 30,
            ),
            array(

                'field' 		=> 'saved-projects',
                'sortable' 		=> 'true',
                'sorter'        => 'numericSorter',
                'content' 		=> __( 'Saved Projects', 'live-template-editor-client' ),
                'filter-control'=> 'input',
                'position'      => 40,
            ),
            array(

                'field' 		=> 'export-license',
                'sortable' 		=> 'true',
                'content' 		=> __( 'Use of Exports', 'live-template-editor-client' ),
                'filter-control'=> 'input',
                'position'      => 75,
            ),
        );

        if( $this->parent->settings->is_enabled('bandwidth') ){

            $fields[] = array(

                'field' 		=> 'bandwidth',
                'sortable' 		=> 'true',
                'sorter'        => 'numericSorter',
                'content' 		=> 'Bandwidth',
                'filter-control'=> 'input',
                'position'      => 60,
            );
        }

        if( $this->parent->settings->has_media_library() ){

            $fields[] = array(

                'field' 		=> 'file-types',
                'sortable' 		=> 'true',
                'content' 		=> 'File Types',
                'filter-control'=> 'input',
                'position'      => 70,
            );

            $fields[] = array(

                'field' 		=> 'disk-space',
                'sortable' 		=> 'true',
                'sorter'        => 'numericSorter',
                'content' 		=> 'Disk Space',
                'filter-control'=> 'input',
                'position'      => 80,
            );

            $fields[] = array(

                'field' 		=> 'max-file-size',
                'sortable' 		=> 'true',
                'sorter'        => 'numericSorter',
                'content' 		=> 'Max File Size',
                'filter-control'=> 'input',
                'position'      => 90,
            );
        }

        $fields = apply_filters('ltple_plans_table_fields',$fields);

        // order by position, the ones without position at the end in the order they were added

        foreach( $fields as $i => $field ){

            $fields[$i]['order'] = array( isset($field['position']) ? intval($field['position']) : PHP_INT_MAX, $i );
        }

        usort($fields,function($a,$b){

            return $a['order'] <=> $b['order'];
        });

        // leave out the columns that no plan has a value for

        $columns = array();

        foreach( $fields as $field ){

            unset($field['order'],$field['position']);

            if( $field['field'] != 'preview' && !empty($items) ){

                $has_value = false;

                foreach( $items as $item ){

                    if( isset($item[$field['field']]) && $item[$field['field']] !== '' ){

                        $has_value = true;

                        break;
                    }
                }

                if( !$has_value ) continue;
            }

            $columns[] = $field;
        }

        return $columns;
    }

	/**
	 * Rows of the plans table: the add-ons fill in their own columns with the ltple_plans_table_item filter,
	 * a cell is left empty when the plan has none of it
	 */

    public function get_plans_list($rest){

        $items = [];

        if( $plans = $this->get_subscription_plans() ){

            // cheapest first: the monthly price, then the one-time fee

            uasort($plans,function($a,$b){

                return array( floatval($a['info']['total_price_amount']), floatval($a['info']['total_fee_amount']) ) <=> array( floatval($b['info']['total_price_amount']), floatval($b['info']['total_fee_amount']) );
            });

            $licenses = $this->get_export_licenses();

            foreach( $plans as $plan ){

                $url = $plan['info_url'];

                $name = '<a href="'.$url.'">' . $plan['title'] . '</a>';

                $thumb_url = $this->parent->plan->get_thumb_url($plan['id']);

                $item = array(

                    'preview'   => '<a href="'.$url.'" aria-hidden="true" tabindex="-1"><div style="background:url(' . $thumb_url . ');background-size:contain;background-repeat:no-repeat;background-position:top center;width:100px;height:65px;display:inline-block;"></div></a>',
                    'name'      => $name,
                    'price'     => implode( ' ' . __( 'or', 'live-template-editor-client' ) . ' ', $plan['price_tags'] ),
                );

                if( !empty($plan['price_tags']['year']) ){

                    // also apart for the api readers

                    $item['price_year'] = $plan['price_tags']['year'];
                }

                // library: the designs of the galleries the plan opens

                $count      = 0;
                $storage    = array();

                foreach( $this->get_plan_ranges($plan) as $range ){

                    if( $range['has_access'] ){

                        $count += $range['count'];

                        if( $range['storage'] > 0 ){

                            $storage[] = $range['storage'];
                        }
                    }
                }

                $item['library'] = '';

                if( $count > 0 ){

                    $item['library'] = sprintf( __( '%s designs', 'live-template-editor-client' ), $this->parent->gallery->get_badge_count($count) );
                }

                // saved projects: the storage of each gallery

                $item['saved-projects'] = '';

                if( !empty($storage) ){

                    $min = min($storage);
                    $max = max($storage);

                    $item['saved-projects'] = sprintf( __( '%s per gallery', 'live-template-editor-client' ), $min == $max ? $max : $min . '–' . $max );
                }

                // use of exports

                $license = $this->get_plan_export_license($plan);

                $item['export-license'] = !empty($license) ? $licenses[$license]['short'] : '';

                if( $this->parent->settings->is_enabled('bandwidth') ){

                    $item['bandwidth'] = !empty($plan['info']['total_bandwidth']) ? $plan['info']['total_bandwidth'] . ' GB' : '';
                }

                if( $this->parent->settings->has_media_library() ){

                    $file_types = array();

                    // the file types of the column, { key : { name, has_access } }: an add-on can replace them

                    $plan_file_types = apply_filters('ltple_plan_file_types',!empty($plan['info']['file_types']) ? $plan['info']['file_types'] : array(),$plan);

                    if( !empty($plan_file_types) && is_array($plan_file_types) ){

                        foreach( $plan_file_types as $file_type ){

                            if( $file_type['has_access'] === true ){

                                $file_types[] = $file_type['name'];
                            }
                        }
                    }

                    $item['file-types']     = implode(', ',$file_types);
                    $item['disk-space']     = !empty($plan['info']['total_disk_space']) ? $plan['info']['total_disk_space'] . ' GB' : '';
                    $item['max-file-size']  = !empty($plan['info']['max_file_size']) ? $plan['info']['max_file_size'] . ' MB' : '';
                }

                $items[] = apply_filters('ltple_plans_table_item',$item,$plan);
            }
        }

        return $items;
    }

	public function get_layer_taxonomies_options(){
		
		if( is_null($this->layerOptions) ){
			
			//get custom taxonomies
			
			$taxonomies = $this->get_plan_taxonomies();

			// get custom taxonomies options
			
			$this->layerOptions = [];
			
			foreach( $taxonomies as $taxonomy ){
			
				//get custom taxonomy terms
				
				$terms = get_terms( array(
						
					'taxonomy' 		=> $taxonomy['taxonomy'],
					'hide_empty' 	=> false,
				));

				foreach($terms as $term){
					
					// get term options
					
					$term->options = $this->parent->layer->get_options( $term->taxonomy, $term );				

					// add to array
					
					$this->layerOptions[$taxonomy['name']][] = $term;
				}
			}
		}

		return 	$this->layerOptions;	
	}
	
	public function get_subscription_plan_fields($fields){
		
		global $post;
		
		if( !empty($post->ID) ){
			
			$plan = $this->get_plan_info($post->ID);
			
			if( !empty($plan['price_tag']) ){
				
				$fields[] = array(

					'metabox' =>
						array('name'	=> 'plan_options'),
						'type'			=> 'html',
						'id'			=> 'plan_total',
						'label'			=> '',
						'data'			=> '<div style="font-size:23px;text-align:right;padding:0 10px;margin-bottom:-30px;">' . implode( ' or ', $plan['price_tags'] ) . '</div>',
						'description'	=> ''
				);
			}
		}
		
		$fields[] = array(

			'metabox' =>
				array('name'	=> 'plan_options'),
				'type'			=> 'checkbox_multi_plan_options',
				'id'			=> 'plan_options',
				'label'			=> '',
				'options'		=> $this->get_layer_taxonomies_options(),
				'description'	=> ''
		);

		$license_options = array( '' => __( 'Not stated', 'live-template-editor-client' ) );

		foreach( $this->get_export_licenses() as $license => $info ){

			$license_options[$license] = $info['label'];
		}

		$fields[] = array(

			'metabox' =>
				array('name'	=> 'plan_options'),
				'type'			=> 'select',
				'id'			=> 'export_license',
				'label'			=> __( 'Use of exports', 'live-template-editor-client' ),
				'options'		=> $license_options,
				'description'	=> __( 'Shown in the plans table and on the plan page', 'live-template-editor-client' ),
		);

		return $fields;
	}
	
	
	public function sum_total_price_amount( &$total_price_amount=0, $options, $period='month'){
		
		if($period == $options['price_period']){
			
			$total_price_amount = $total_price_amount + floatval($options['price_amount']);
		}
		elseif($period == 'month'){
			
			if($options['price_period'] == 'day'){
				
				$total_price_amount = $total_price_amount + ( 30 * floatval($options['price_amount']) );
			}
			elseif($options['price_period'] == 'year'){
				
				$total_price_amount = $total_price_amount + (  floatval($options['price_amount']) / 12 );
			}
		}
		
		return $total_price_amount;
	}
	
	public function sum_total_storage( &$total_storage=[], $options){
		
		if( !empty($options['storage']) ){
			
			foreach( $options['storage'] as $storage_unit => $storage_amount ){
			
				$storage_amount = round(intval($storage_amount),0);
				
				if(!isset($total_storage[$storage_unit])){
					
					$total_storage[$storage_unit] = $storage_amount;
				}
				else{
					
					$total_storage[$storage_unit] = $total_storage[$storage_unit] + $storage_amount;
				}
				
				//dump($total_storage);
			}
		}
		
		return $total_storage;
	}

	public function sum_total_bandwidth( &$total_bandwidth, $options ){
		
		if( isset($options['bandwidth_amount']) ){
			
			$total_bandwidth = $total_bandwidth + $options['bandwidth_amount'];
		}
		
		return $total_bandwidth;
	}

	public function sum_total_disk_space( &$total_disk_space, $options ){
		
		if( isset($options['disk_space']) ){
			
			$total_disk_space = $total_disk_space + $options['disk_space'];
		}
		
		return $total_disk_space;
	}

	public function get_max_file_size( $max_file_size, $options ){
		
		if( isset($options['max_file_size']) && $options['max_file_size'] > $max_file_size ){
			
			$max_file_size = $options['max_file_size'];
		}
		
		return $max_file_size;
	}

	public function is_parent_in_plan($user_plan_id, $taxonomy, $parent_id){
		
		// check parent
		
		$in_plan = is_object_in_term( $user_plan_id, $taxonomy, $parent_id );
		
		if( !$in_plan && $parent_id > 0 ){
			
			// check parent of parent
			
			while( !$in_plan && $parent_id > 0 ){
				
				$parent = get_term($parent_id);
				
				$parent_id = $parent->parent;
				
				if( $parent_id > 0 ){
				
					$in_plan = is_object_in_term( $user_plan_id, $taxonomy, $parent_id );
				}
			}
		}

		return $in_plan;
	}
	
	public function show_user_plan_and_pricing( $user, $context='admin-dashboard' ) {
		
		if( current_user_can( 'administrator' ) ){
				
			$user_plan_id = $this->get_user_plan_id( $user->ID, true );
			
			$taxonomies = $this->get_layer_taxonomies_options();
			
			$user_plan_options = array();
			
			foreach ( $taxonomies as $taxonomy => $terms ) {	
			
				foreach ( $terms as $term ) {
					
					if( is_object_in_term( $user_plan_id, $term->taxonomy, $term->term_id ) ){
						
						$user_plan_options[] = $term->slug;
					}
				}
			}			

			$user_plan = $this->get_user_plan_info( $user->ID );
			
			$period_end = $this->get_license_period_end($user->ID,false);
			
			$days = floor($this->get_license_remaining_days( $period_end ));

			echo '<h2>' . __( 'Plan & Pricing', 'live-template-editor-client' ) . '</h2>';
				
			echo '<table class="form-table">';
			
				echo '<tr>';
					
					echo '<th>';
						
						echo 'Current Plan';
							
					echo '</th>';
					
				echo '</tr>';
				
				echo '<tr>';
					
					echo '<table class="form-table wp-list-table widefat fixed striped table-view-list">';
					
						echo '<tr>';
						
						// period
							
							echo '<td style="width:25%">';
								
								echo $days . ' ' . ( ($days == 1 || $days == -1) ? 'day' : 'days' ) ;
								
							echo '</td>';
							
							// total price
							
							echo '<td style="width:25%">';
								
								if( $user_plan['info']['total_fee_amount'] > 0 ){
									
									echo htmlentities(' ').round($user_plan['info']['total_fee_amount'], 2).$user_plan['info']['total_price_currency'].' '.$user_plan['info']['total_fee_period'];
									echo '<br>+';
								}
				
								if( $this->get_user_billing_period($user->ID) == 'year' ){

									echo $this->get_yearly_price($user_plan['info']['total_price_amount']).$user_plan['info']['total_price_currency'].' / year';
								}
								else{

									echo round($user_plan['info']['total_price_amount'], 2).$user_plan['info']['total_price_currency'].' / '.$user_plan['info']['total_price_period'];
								}

							echo '</td>';	
							
							// total storage
							
							echo '<td style="width:25%">';
								
								if( !empty($user_plan['info']['total_storage']) ){

									foreach( $user_plan['info']['total_storage'] as $storage_unit => $storage_amount ){
										
										if( $storage_amount > 0 ){
											
											echo '+'.$storage_amount.' '.$storage_unit . '<br>';
										}
										elseif( $storage_amount < 0 ){
											
											echo $storage_amount . ' ' . $storage_unit . '<br>';
										}
									}							
								}
								
							echo '</td>';								
							
							echo '<td style="width:25%">';

								// get addon options total
							
								echo apply_filters('ltple_api_layer_plan_option_total','',$user_plan);
							
							echo '</td>';
						
						echo '</tr>';
						
					echo '</table>';

				echo '</tr>';
			
			echo '</table>';
			
			echo $this->parent->admin->display_field( array(
			
				'type'			=> 'checkbox_multi_plan_options',
				'id'			=> $this->parent->_base . 'user_plan_options',
				'options'		=> $taxonomies,
				'data'			=> $user_plan_options,
				'description'	=> ''
			));
		}	
	}
	
	public function get_plan_taxonomies(){
		
		$taxonomies=[];
		
		$taxonomies[] = array(
			
			'name'			=> 'Ranges',
			'taxonomy'		=> 'layer-range',
			'hierarchical' 	=> true
		);
		
		$taxonomies[] = array(
			
			'name'			=> 'Options',
			'taxonomy'		=> 'account-option',
			'hierarchical' 	=> false
		);

		return $taxonomies;
	}
	
	public function get_plans_by_options( $options = array(), $relation = 'AND' ){
		
		$plans = array();
		
		if( !empty($options) ){
		
			if( $subscription_plans = $this->get_subscription_plans() ){
				
				foreach( $subscription_plans as $plan ){
					
					$in_plan = $relation == 'AND' ? true : false;
					
					foreach( $options as $option ){
						
						if( !in_array($option,$plan['options']) ){
							
							if( $relation == 'AND' ){
							
								$in_plan = false;
								break;
							}
						}
						elseif( $relation == 'OR' ){
							
							$in_plan = true;
							break;
						}
					}
					
					if($in_plan){
					
						$plans[] = $plan;
					}
				}
			}
		}
		
		if( !empty($plans) ){
		
			// order by count
			
			$counts = array();
			
			foreach( $plans as $key => $plan ){
				
				$counts[$key] = $plan['info']['total_price_amount'] + $plan['info']['total_fee_amount'];
			}
			
			array_multisort($counts, SORT_ASC, $plans);
		}

		return $plans;		
	}
	
	public function get_plans_by_id( $layer_id ){
		
		$plans = array();
		
		if( !empty($layer_id) ){

			// get layer type
			
			$layer_type = null;
			
			if( $terms = wp_get_post_terms($layer_id,'layer-type') ){
				
				$layer_type = $terms[0]->slug;
			}

			if( !empty($layer_type) ){
				
				// get layer range
				
				$layer_range = null;
				
				if( $terms = wp_get_post_terms($layer_id,'layer-range') ){
					
					$layer_range = $terms[0]->slug;
				}
				
				// get layer price
				
				$layer_price = intval(get_post_meta($layer_id,'layerPrice',true));
						
				if( $layer_price > 0 ){
					
					$plan = array();
					
					$plan['title'] = 'Template (without editor)';
					
					$plan['info']['total_price_currency'] 	= '$';
					
					$plan['info']['total_price_amount'] 	= 0;
					
					$plan['info']['total_fee_amount'] 	= $layer_price;
					
					$plan['info']['total_fee_period'] 	= 'once';
					
					$plan['price_tag'] = $this->get_price_tag($plan);
					
					$plan['items'] = array($layer_id);
					
					$plan['endpoint_url'] = $this->parent->urls->account .'?tab=billing-info';
					
					$plan['back_url'] = $this->parent->urls->current;
					
					$plan['info_url'] = get_permalink($layer_id);
							
					$plan['agreement_url'] = $this->parse_agreement_url($plan);
					
					$plan['action'] = 'buy';
					
					$plans[] = $plan;				
				}
						
				if( !empty($layer_range) ){
					
					$plans = array_merge($plans,$this->get_plans_by_options(array($layer_range)));
				}
			}
		}
		
		if( !empty($plans) ){
		
			// order by count
			
			$counts = array();
			
			foreach( $plans as $key => $plan ){
				
				$counts[$key] = $plan['info']['total_price_amount'] + $plan['info']['total_fee_amount'] + ( $plan['info']['total_fee_amount'] * 0.0000000001 );
			}
			
			array_multisort($counts, SORT_ASC, $plans);
		}

		return $plans;		
	}
	
	public function flush_user_plan($user_id){
		
		if( $plan_id = $this->get_user_plan_id( $user_id, true ) ){
			
			wp_delete_post( $plan_id, true );
		}
		
		delete_user_meta($user_id, $this->parent->_base . 'user_plan_options');
		delete_user_meta($user_id, $this->parent->_base . 'period_end');
		delete_user_meta($user_id, $this->parent->_base . 'period_checked');

		update_user_meta( $user_id , 'has_subscription', 'false');
	
		return true;
	}
	
	public function get_user_plan_id( $user_id, $create=false, $tax_query = array() ){	
	
		// get user plan id
	
		$q = get_posts(array(
		
			'author'      	=> $user_id,
			'post_type'  	=> 'user-plan',
			'post_status' 	=> 'publish',
			'numberposts' 	=> 1,
			'tax_query' 	=> $tax_query
		));
		
		if(!empty($q)){
			
			$user_plan_id = $q[0]->ID;
		}		
		elseif($create===true){
			
			$user_plan_id = wp_insert_post(array(
			
			  'post_title'   	 => wp_strip_all_tags( 'user_' . $user_id ),
			  'post_status'   	=> 'publish',
			  'post_type'  	 	=> 'user-plan',
			  'post_author'   	=> $user_id
			));
		}
		else{
			
			$user_plan_id = 0;
		}
		
		return $user_plan_id;
	}

	public function remote_get_periods($user_email='',$bust=false){
		
		if( is_plugin_active( 'live-template-editor-server/live-template-editor-server.php' ) ) return false;

		$api_url = $this->parent->server->url . '/' . rest_get_url_prefix() . '/ltple-subscription/v1/periods';
		
		$args = array();
		
		if( !empty($user_email) ){
			
			$args[] = 'user=' . $this->parent->ltple_encrypt_uri($user_email);
		}
		
		if( $bust ){
			
			$args[] = '_=' . time();
		}
		
		if( !empty($args) ){
			
			$api_url .= '?' . implode('&',$args);
		}

		$response = wp_remote_get( $api_url, array(
		
			'timeout' => 10,
			'headers' => array( 'X-Forwarded-Server' => $_SERVER['HTTP_HOST'] ),
		));

		if( is_array($response) && !empty($response['body']) ){
			
			$body = json_decode($response['body'],true);
			
			if( !empty($body['data']) ){
				
				$periods = json_decode($this->parent->ltple_decrypt_str($body['data']),true);
				
				if( is_array($periods) ) return $periods;   // [] = valid "no license"
			}
		}
		
		return false; // real failure
	}

	public function get_period_check_ttl($period_end){
		
		$remaining = $period_end - time();
		
		if( $period_end <= 0 ){
			
			$ttl = DAY_IN_SECONDS;                          // never subscribed
		}
		elseif( $remaining > 0 ){
			
			$ttl = min( WEEK_IN_SECONDS, $remaining );      // valid: nothing to learn before expiry
		}
		elseif( $remaining > -3 * DAY_IN_SECONDS ){
			
			$ttl = HOUR_IN_SECONDS;                         // just expired, renewal likely
		}
		else{
			
			$ttl = DAY_IN_SECONDS;                          // long expired
		}
		
		return apply_filters('ltple_period_check_ttl',$ttl,$period_end);
	}

	public function refresh_license_period($user_id, $force=false){

		$holder_id = $this->get_license_holder_id($user_id);
		$email     = $this->get_license_holder_email($holder_id);
		
		if( empty($email) ) return 0;

		$current = intval(get_user_meta($holder_id,$this->parent->_base.'period_end',true));
		$checked = intval(get_user_meta($holder_id,$this->parent->_base.'period_checked',true));
		$ttl     = $this->get_period_check_ttl($current);

		if( !$force && $checked && ( time() - $checked ) < $ttl ) return $current;

		// stampede lock (forced calls, e.g. right after payment, are never blocked by it)
		
		$lock = 'ltple_pl_' . md5($email);
		
		if( !$force && get_transient($lock) ) return $current;
		
		set_transient($lock,1,30);

		$periods = $this->remote_get_periods($email,$force);

		delete_transient($lock);

		if( $periods === false ){
			
			// failure: back off 5 min instead of retrying on every request
			
			update_user_meta($holder_id,$this->parent->_base.'period_checked', time() - $ttl + 300);
			
			return $current;
		}

		$end = isset($periods[$email]) ? intval($periods[$email]) : 0;
		
		// also stamps period_checked
		
		$this->parent->users->update_user_period($holder_id,$end); 

		return $end;
	}

	public function get_license_period_end($user_id,$refresh=true){
		
		$period_end = 0;
		
		if( $user_id = $this->get_license_holder_id($user_id) ){
			
			if( $refresh === true ){
				
				$this->refresh_license_period($user_id);
			}
			
			$period_end = intval(get_user_meta( $user_id, $this->parent->_base . 'period_end', true ));
		}
		
		return $period_end;
	}

	public function remote_update_image_urls(){
		
		if( $ids = $this->remote_get_ids() ){
			
			$updated = array();
			
			foreach( $ids as $email => $id ){
				
				//if( $email != 'abc' ) continue;
				
				if( $user = get_user_by('email',$email) ){
					
					if( $projects = get_posts(array(
					
						'author' 		=> $user->ID,
						'post_type' 	=> 'user-layer',
						/*
						'meta_query' 	=> array(array(
						   
						   'key' 		=> 'layerContent',
						   'value' 		=> 'd3gsv4xtxd08bd.cloudfront.net',
						   'compare' 	=> 'LIKE',
						)),
						*/
						
					))){
						
						foreach( $projects as $project ){
						
							$content = get_post_meta($project->ID,'layerContent',true);
							
							$new_content = str_replace('d3gsv4xtxd08bd.cloudfront.net',$id.'.my.domain',$content);
							
							if( $content != $new_content ){
								
								update_post_meta($project->ID,'layerContent',$new_content);
							
								$updated[$project->ID]=$id.'.my.domain';
							}
						}
					}
				}
			}
		}
		dump($updated);
		exit;		
	}
	
	public function remote_get_ids($user_email=''){
		
		if( !is_plugin_active( 'live-template-editor-server/live-template-editor-server.php' ) ){
			
			$api_url = $this->parent->server->url . '/' . rest_get_url_prefix() . '/ltple-subscription/v1/ids?_=' . time();
			
			if(!empty($user_email)){
				
				$api_url .= '&user=' . $this->parent->ltple_encrypt_uri($user_email);
			}
			
			$response = wp_remote_get( $api_url, array(
				
				'timeout'   => 10,
				'headers' => array(
					
					'X-Forwarded-Server' => $_SERVER['HTTP_HOST']
				)
			));
			
			if( is_array($response) && !empty($response['body']) ){
				
				$body = json_decode($response['body'],true);
				
				if( !empty($body['data']) ){
					
					$ids = $this->parent->ltple_decrypt_str($body['data']);
					
					if( !empty($ids) ){
						
						$ids = json_decode($ids,true);
						
						if( !empty($ids) && is_array($ids) ){
							
							return $ids;							
						}
					}
				}
			}
			else{
				
				//dump($response);
			}
		}
		
		return false;
	}

	/**
	 * Nothing to pay, now or later
	 */

	public function is_free_plan( $plan ){
		
		return floatval($plan['price'] ?? 0) <= 0 && floatval($plan['fee'] ?? 0) <= 0 && empty($plan['upgrade']) && empty($plan['switch']) && empty($plan['change']);
	}
	
	/**
	 * Whether a free plan is still free on this site. Only the subscription plans have an id to check,
	 * the signature of the order is the proof for the others
	 */

	public function is_free_plan_offered( $plan ){
		
		if( empty($plan['id']) || !is_numeric($plan['id']) ) return true;
		
		$post = get_post( intval($plan['id']) );
		
		if( empty($post->ID) || $post->post_type != 'subscription-plan' || $post->post_status != 'publish' ) return false;
		
		$options = get_post_meta( $post->ID, 'plan_options', true );
		
		$price = $fee = 0;
		
		if( !empty($options) && is_array($options) ){
			
			// same sums as get_plan_info(), which also needs the plan of the user
			
			foreach( $this->get_layer_taxonomies_options() as $terms ){
				
				foreach( $terms as $term ){
					
					if( in_array($term->slug,$options) ){
						
						$fee 	= $this->sum_total_price_amount( $fee, $term->options, 'once' );
						$price 	= $this->sum_total_price_amount( $price, $term->options, 'month' );
					}
				}
			}
		}
		
		return $price <= 0 && $fee <= 0;
	}
	
	/**
	 * Delivers an order of the server once: the return from the checkout and the cron of the server both ask for it
	 */

	public function deliver_order( $order_id, $plan, $user ){
		
		$key = $this->parent->_base . 'delivered_orders';
		
		if( in_array( strval($order_id), get_user_meta($user->ID,$key) ) ) return true;
		
		if( !$this->deliver_plan($plan,$user) ) return false;
		
		add_user_meta( $user->ID, $key, strval($order_id) );
		
		return true;
	}

	public function update_user(){
		
		// get plan subscription
		
		if( !empty( $this->parent->user->ID ) && isset($_GET['pk']) && isset($_GET['pd']) && isset($_GET['pv']) ){

			$plan_data = sanitize_text_field($_GET['pd']);
			$plan_data = $this->parent->base64_urldecode($plan_data);

			$this->key 			= sanitize_text_field($_GET['pk']);
			$this->subscribed 	= sanitize_text_field($_GET['pv']);	
			
			$message = '';
			
			// subscribed plan data
			
			if( $this->key == md5('plan' . $plan_data . $this->parent->_time . $this->parent->user->user_email ) && $this->subscribed == md5('subscribed'.$_GET['pd'] . $this->parent->_time . $this->parent->user->user_email ) ){
				
				// anyone can make this url: the server says if the order is paid and what it contains
				
				$order = $this->parent->conversions->remote_get_order($this->key,10);
				
				$status = !empty($order['status']) && !empty($order['id']) && !empty($order['plan']) ? $order['status'] : 'pending';
				
				if( $status == 'free' && ( empty($order['signed']) || !$this->is_free_plan($order['plan']) || !$this->is_free_plan_offered($order['plan']) ) ){
					
					$status = 'refused';
				}
				
				$this->data = in_array($status,array('paid','free'),true) ? $order['plan'] : array();
				
				if( $status == 'refused' ){
					
					$message .= '<div class="alert alert-warning">This plan is not available anymore, please reload the plan page...</div>';
				}
				elseif( empty($this->data) ){
					
					// not confirmed yet: the server delivers the plan by itself once it is paid
					
					$requested = json_decode(html_entity_decode($plan_data),true);
					
					if( !empty($requested['price']) && floatval($requested['price']) > 0 && empty($requested['switch']) ){
						
						// only sent once the server says the order is paid
						
						$this->parent->conversions->queue_plan($this->parent->user->ID,$this->key,$this->parent->_time);
					}
					
					$message .= '<div class="alert alert-info">Your payment is being confirmed. Once it is, your plan is activated automatically within a few minutes, you don\'t need to pay again.</div>';
				}
				
				if(!empty($this->data['name'])){
					
					// TODO deliver to sponsored
					
					if( !empty($this->data['subscriber']) ){
						
						$user = get_user_by('email',$this->data['subscriber']);
					}
					
					if( !empty($user) ){
						
						do_action('ltple_update_user_plan',$user);
					
						// an order already delivered is not delivered again: the url of an old one would give its plan back
						
						if( !empty($order['delivered']) || $this->deliver_order($order['id'],$this->data,$user) ){
							
							if( $this->data['price'] > 0 ){
								
								// update period end (forced refresh, right after payment)
								
								$this->parent->users->remote_update_period($user->ID);
								
								// conversion, sent once the payment is confirmed (a switch is charged without going through the gateway)
								
								if( empty($this->data['switch']) ){
									
									$this->parent->conversions->queue_plan($this->parent->user->ID,$this->key,$this->parent->_time);
								}
								
								// store message
								
								$message .= '<div class="alert alert-success">';
									
									$message .= 'Congratulations, you have successfully subscribed to <b>'.esc_html($this->data['name']).'</b>!';

								$message .= '</div>';
							}
							else{
								
								$message .= '<div class="alert alert-success">';
									
									$message .= 'Congratulations, you have successfully upgraded to <b>'.esc_html($this->data['name']).'</b>!';

								$message .= '</div>';						
							}
						}
					}
					elseif( $this->data['fee'] > 0 ){
						
						$message .= '<div class="alert alert-success">';
							
							$message .= 'Thanks for your contribution to <b>'.esc_html($this->data['name']).'</b>!';

						$message .= '</div>';								
						
						do_action('ltple_one_time_payment');			
					}
				}
			}
			else{
				
				$message .= '<div class="alert alert-warning">';
									
					$message .= 'Wrong plan request...';
			
				$message .= '</div>';
			}
			
			$this->parent->session->update_user_data('message',$message);
			
			// bypass iframe redirection issue
			
			echo'<script>top.location="'.$this->parent->urls->dashboard.'";</script>';
			exit;
		}
	}
	
	public function deliver_plan($plan, $user = null ){
		
		if( !empty($plan['subscriber']) ){
			
			if( is_null($user) ){
			
				$user = get_user_by('email',$plan['subscriber']);
			}
			
			if( !empty($user->ID) ){
				
				$user_id = $user->ID;
				
				// add plan options
				
				if( !empty($plan['options']) ){
					
					$taxonomies 			= $this->get_layer_taxonomies_options();
					$all_updated_terms 		= [];
					
					foreach( $taxonomies as $taxonomy => $terms ) {
						
						$update_terms 		= [];
						$update_taxonomy 	= '';
						
						foreach($terms as $i => $term){

							if ( in_array( $term->slug, $plan['options'] ) ) {
								
								$update_terms[]		= $term->term_id;
								$update_taxonomy 	= $term->taxonomy;
								$all_updated_terms[] = $term->slug;
							}
						}

						// update current user custom taxonomy
						
						$user_plan_id = $this->get_user_plan_id( $user_id, true );
						
						$append = false;

						if( $plan['price'] == 0 || !empty($plan['upgrade']) ){
							
							// demo, upgrade or donation case
							
							$append = true;
						}

						$response = wp_set_object_terms( $user_plan_id, $update_terms, $update_taxonomy, $append );

						clean_object_term_cache( $user_plan_id, $update_taxonomy );
					}
				}
				
				// billing period of the paid subscription (an upgrade keeps the period of the subscription)

				if( !empty($plan['price']) && floatval($plan['price']) > 0 && !empty($plan['period']) ){ // only the checkouts send a period, not the plans set by hand in the admin

					if( $user_plan_id = $this->get_user_plan_id( $user_id, true ) ){

						update_post_meta( $user_plan_id, 'billing_period', $plan['period'] == 'year' ? 'year' : 'month' );
					}
				}

				// add plan items

				if( !empty($plan['items']) ){

					foreach( $plan['items'] as $item_id ){
						
						wp_set_object_terms( $item_id, $plan['subscriber'], 'user-contact', true );
					
						clean_object_term_cache( $item_id, 'user-contact' );
					}
				}				
				
				// hook triggers
				
				if( !empty($plan['id']) ){
					
					// trigger stars
					
					if( intval($plan['price']) > 0 ){
						
						do_action('ltple_paid_plan_subscription',$user);
					}
					else{
						
						do_action('ltple_free_plan_subscription',$user);
					}
					
					// trigger plan subscribed
					
					do_action('ltple_plan_subscribed',$plan,$user);
				}
				
				// trigger plan delivered
				
				do_action('ltple_plan_delivered',$plan,$user);
				
				return true;
			}
		}

		return false;		
	}
	
	public function deliver_plans(){
		
		$delivered_plans = array();
		
		// without a key anyone can encrypt the plans
		
		if( !empty($_POST['data']) && !empty($this->parent->client->key) ){
		
			$plans = json_decode($this->parent->ltple_decrypt_str($_POST['data']),true);
		
			if( !empty($plans) ){
				
				foreach( $plans as $id => $plan ){
					
					$delivered_plans[$id] = false;
					
					$plan = json_decode($plan,true);

					if( !empty($plan['subscriber']) && ( !$this->is_free_plan($plan) || $this->is_free_plan_offered($plan) ) ){
					
						$plan['subscriber'] = str_replace(' ','+',$plan['subscriber']);

						if( $user = get_user_by( 'email', $plan['subscriber'] ) ){
					
							if( $this->deliver_order( $id, $plan, $user ) ){
								
								$delivered_plans[$id] = true;
							}
						}
					}
				}
			}
		}
		
		return [ 'data' => $this->parent->ltple_encrypt_str(json_encode($delivered_plans)) ];		
	}	
	
	public function schedule_plan_emails($plan,$user){
		
		if( !is_admin() ){
		
			//send admin notification
			
			if( !empty($plan['price']) || !empty($plan['fee']) ){
				
				if( defined('MASTER_ADMIN_EMAIL') ){
					
					wp_mail(MASTER_ADMIN_EMAIL, 'Plan edited on checkout - user id ' . $user->ID, 'New plan' . PHP_EOL . '--------------' . PHP_EOL . print_r($plan,true) . PHP_EOL . 'Server request' . PHP_EOL . '--------------' . PHP_EOL . print_r($_SERVER,true). PHP_EOL  . 'Data request' . PHP_EOL . '--------------' . PHP_EOL . print_r($_REQUEST,true) . PHP_EOL);
				}
			} 
			
			if( !empty($plan['id']) ){
			
				// schedule email series

				do_action('ltple_schedule_plan_emails',$plan['id'],$user);
			}
		}		
	}

	public function bulk_update_user_plan($users,$plan_id){
		
		if( $plan = $this->get_plan_info($plan_id) ){
			
			$plan_delivred = false;
			
			foreach( $users as $user_id){
			
				// get user
				
				if( $user = get_user_by('id',$user_id) ){
					
					// set plan
					
					$plan['subscriber'] = $user->user_email;
					$plan['upgrade'] 	= true;
					$plan['price'] 		= $plan['info']['total_price_amount'];
					
					// deliver plan
					
					if( $this->deliver_plan($plan,$user) ) {
						
						// update periods
						
						$this->parent->users->remote_update_period($user_id);
					}
				}
			}
		}
	}
	
	public function bulk_update_user_range($users,$term_id){
		
		if( !empty($users) ){
			
			$taxonomy = 'layer-range';
			
			foreach( $users as $user_id ){
				
				// update current user custom taxonomy

				if( $user_plan_id = $this->parent->plan->get_user_plan_id( $user_id, true, array(
					
					/*
					array(
						'taxonomy' 	=> $taxonomy,
						'terms' 	=> $term_id,
						'field' 	=> 'id',
						'operator' 	=> 'NOT IN',
					),
					*/ // not working....
					
				))){
					
					if( !is_object_in_term( $user_plan_id, $taxonomy, $term_id ) ){
						
						$response = wp_set_object_terms( $user_plan_id, array($term_id), $taxonomy, true );
						
						clean_object_term_cache( $user_plan_id, $taxonomy );
					}
				}
			}
		}
	}
	
	public function bulk_update_user_option($users,$term_id){
			
		if( !empty($users) ){
			
			$taxonomy = 'account-option';
			
			foreach( $users as $user_id ){
				
				// update current user custom taxonomy
				
				if( $user_plan_id = $this->parent->plan->get_user_plan_id( $user_id, true ) ){
				
					$response = wp_set_object_terms( $user_plan_id, array($term_id), $taxonomy, true );

					clean_object_term_cache( $user_plan_id, $taxonomy );
				}
			}
		}
	}
	
	public function get_plan_info($post){

		$plan_id = is_numeric($post) ? $post : $post->ID;
		
		if( !isset($this->subscription_plans[$plan_id]) ){
			
			$plan = false;
			
			if( is_numeric($post) )
				
				$post = get_post($post);
				
			if( $post->post_type == 'subscription-plan' && $post->post_status == 'publish' ){
				
				$plan = array();
						
				$plan_id 		= $post->ID;
				$plan_title		= $post->post_title;
				$plan_content	= $post->post_content;
				$options 		= get_post_meta( $plan_id, 'plan_options', true );
				
				$plan['id'] 		= $plan_id;
				$plan['title'] 		= $plan_title;
				$plan['content']	= $plan_content;
				$plan['options'] 	= $options;
				
				// plan info
				
				$plan['info']['total_price_amount'] 	= 0;
				$plan['info']['total_fee_amount'] 		= 0;
				$plan['info']['total_price_period'] 	= 'month';
				$plan['info']['total_fee_period'] 		= 'once';
				$plan['info']['total_price_currency']	= '$';

                if( $this->parent->settings->is_enabled('bandwidth') ){

                    $plan['info']['total_bandwidth']    = 0;
                }

                if( $this->parent->settings->has_media_library() ){

                    $plan['info']['total_disk_space']   = 0;
                    $plan['info']['max_file_size']      = 0;
                    $plan['info']['file_types']         = array(

                        'images' => array(
                            
                            'name'          => 'Images',
                            'has_access'    => true,
                        ),
                        'videos' => array(
                            
                            'name'          => 'Videos',
                            'has_access'    => true,
                        ),
                    );
                }

				if( $taxonomies = $this->get_layer_taxonomies_options() ){
						
					foreach( $taxonomies as $taxonomy => $terms ){
						
						foreach( $terms as $term ){
							
							if( !empty($options) && in_array($term->slug,$options) ){
							
								// sum values
							
								$plan['info']['total_fee_amount']	= $this->sum_total_price_amount( $plan['info']['total_fee_amount'], $term->options, $plan['info']['total_fee_period'] );
								$plan['info']['total_price_amount'] = $this->sum_total_price_amount( $plan['info']['total_price_amount'], $term->options, $plan['info']['total_price_period'] );
								$plan['info']['total_storage'] 		= $this->sum_total_storage( $plan['info']['total_storage'], $term->options);
								
								if( $this->parent->settings->is_enabled('bandwidth') ){
									
									$plan['info']['total_bandwidth'] = $this->sum_total_bandwidth( $plan['info']['total_bandwidth'], $term->options);
                                }

                                if( $this->parent->settings->has_media_library() ){

                                    $plan['info']['total_disk_space'] = $this->sum_total_disk_space( $plan['info']['total_disk_space'], $term->options);
                                    
                                    $plan['info']['max_file_size'] = $this->get_max_file_size( $plan['info']['max_file_size'], $term->options);
                                }
								
								$plan = apply_filters('ltple_subscription_plan_info',$plan,$term->options);								

								// add children terms
								
								if( $children = get_term_children( $term->term_id, $term->taxonomy) ){
							
									foreach( $children as $child_id ){
										
										$child = get_term_by( 'id', $child_id, $term->taxonomy );
										
										if( !in_array($child->slug,$plan['options']) ){
										
											$plan['options'][] = $child->slug;
										
											$child_options = $this->parent->layer->get_options($term->taxonomy,$child);
									
											$plan['info']['total_storage'] = $this->sum_total_storage( $plan['info']['total_storage'], $child_options);
											
											if( $this->parent->settings->is_enabled('bandwidth') ){
												
												$plan['info']['total_bandwidth'] = $this->sum_total_bandwidth( $plan['info']['total_bandwidth'], $child_options);
											}
											
											$plan = apply_filters('ltple_subscription_plan_info',$plan,$child_options);
										}
									}
								}
							}
						}
					}
				}
			
				$plan['upgrade'] = array();

				$plan['action'] = 'subscribe';

				$plan['user_has_plan'] = false;

				// billing periods: a yearly subscriber stays yearly, the others choose when yearly billing is on

				$user_period = $this->parent->user->loggedin ? $this->get_user_billing_period( $this->parent->user->ID ) : 'month';

				$plan['periods'] = array('month');

				if( $plan['info']['total_price_amount'] > 0 ){

					if( $user_period == 'year' ){
						
						// yearly first, monthly from the renewal
						
						$plan['periods'] = array('year','month');
					}
					elseif( $this->is_yearly_enabled() ){

						$plan['periods'] = array('month','year');
					}
				}

				$plan['info']['yearly_price_amount'] = in_array('year',$plan['periods']) ? $this->get_yearly_price( $plan['info']['total_price_amount'] ) : 0;

				$is_paying = $this->parent->user->loggedin && $this->user_has_paid_subscription( $this->parent->user->ID );
				
				// the upgrade amounts are in the period of the user's subscription
				
				$plan['upgrade_period'] = $user_period;

				if( $this->parent->user->loggedin ){

					// user has plan

					$plan['user_has_plan'] = $this->user_has_plan( $plan_id );

					// plan upgrade

					$total_upgrade = 0;

					if( $plan_upgrade = $this->user_plan_upgrade( $plan_id ) ){

						if( $user_period == 'year' && !empty($plan_upgrade['total']) ){

							// yearly subscription: the difference of the yearly prices, the server charges it for the days left

							$new_yearly = $this->get_yearly_price( $plan_upgrade['total'] );

							$diff = $new_yearly - $this->get_yearly_price( $this->parent->user->plan['info']['total_price_amount'] );

							$plan_upgrade = $diff > 0 ? array( 'now' => array( 'year' => $diff ), 'total' => $new_yearly ) : array();
						}

						if( !empty($plan_upgrade['now']) ){

							foreach($plan_upgrade['now'] as $option => $value){

								$total_upgrade += $value;
							}
						}
					}
					
					if( $total_upgrade > 0 ){
					
						$plan['upgrade'] = $plan_upgrade;
					}

					// plan action
					
					if( $plan['info']['total_price_amount'] == 0 && $plan['info']['total_fee_amount'] == 0 && $plan['user_has_plan'] === true ){
						
						$plan['action'] = 'unlocked';
					}
					elseif( $plan['info']['total_price_amount'] > 0 ){
					
						if( $plan['user_has_plan'] === true ){
							
							$plan['action'] = 'renew';
						}
						elseif( $total_upgrade > 0 ){
							
							$plan['action'] = 'upgrade';
						}
					}
					elseif( $plan['info']['total_fee_amount'] > 0 ){
						
						$plan['action'] = 'order';
					}
				}
				
				// action by period for a paying subscriber: yearly now (switch), monthly or a lower plan at the renewal
				
				$plan['period_actions'] = array();
				
				foreach( $plan['periods'] as $period ){
					
					$period_action = $plan['action'];
					
					if( $is_paying && $plan['info']['total_price_amount'] > 0 ){
						
						if( $period != $user_period ){
							
							$period_action = $period == 'year' ? 'switch' : 'renewal';
						}
						elseif( !in_array( $plan['action'], array('upgrade','renew','unlocked') ) ){
							
							// a lower plan in the same period
							
							$period_action = 'renewal';
						}
					}
					
					$plan['period_actions'][$period] = $period_action;
				}
				
				//price tags, by period: price_tag is the one of the first period (monthly unless the user pays yearly)

				$plan['price_tags'] = array();

				foreach( $plan['periods'] as $period ){

					$plan['price_tags'][$period] = $period == 'year' ? $this->get_yearly_price_tag($plan) : $this->get_price_tag($plan);
				}

				$plan['price_tag'] = $plan['price_tags'][$plan['periods'][0]];

				// plan urls

				$plan['endpoint_url'] 	= $this->parent->urls->account .'?tab=billing-info';

				$plan['back_url'] 	 	= $this->parent->urls->current;

				$plan['info_url'] 	 	= get_post_permalink($plan_id);

				$plan['agreement_urls'] = array();

				foreach( $plan['periods'] as $period ){

					$plan['agreement_urls'][$period] = $this->parse_agreement_url($plan,$period);
				}

				$plan['agreement_url'] 	= $plan['agreement_urls'][$plan['periods'][0]];
			}
		
			$this->subscription_plans[$plan_id] = $plan;
		}
		
		return $this->subscription_plans[$plan_id];
	}
	
	public function get_subscription_plans(){	
		
		$plans = array();
		
		if( $posts = get_posts( array(
		
			'post_type' 	=> 'subscription-plan',
			'post_status' 	=> 'publish',
			'numberposts' 	=> -1,
		)) ){

			foreach( $posts as $post ){
				
				$plans[$post->ID] = $this->get_plan_info($post);
			}
		}
		
		return $plans;
	}
	
	public function get_price_tag($plan){
		
		$price_tag = '';
		
		if( $plan['info']['total_price_amount'] == 0 && $plan['info']['total_fee_amount'] == 0 ){
			
			$price_tag .= $plan['info']['total_price_currency'] . '0' . ' / ' . $plan['info']['total_price_period'];
		}
		else{
			
			if( $plan['info']['total_price_amount'] > 0 ){
				
				$price_tag .= $plan['info']['total_price_currency'] . $plan['info']['total_price_amount'] . ' / ' . $plan['info']['total_price_period'];
			
				if( $plan['info']['total_fee_amount'] > 0 ){
					
					$price_tag .= ' + ';
				}
			}
			
			if( $plan['info']['total_fee_amount'] > 0 ){
				
				$price_tag .= $plan['info']['total_price_currency'] . $plan['info']['total_fee_amount'] . ' ' . $plan['info']['total_fee_period'];
			}
		}

		return $price_tag;
	}

	/**
	 * Yearly billing: one switch and one discount for the whole site (Settings > Plans),
	 * the monthly price stays the base price of every plan
	 */

	public function is_yearly_enabled(){

		return $this->parent->settings->is_enabled('yearly');
	}

	public function get_yearly_discount(){

		$discount = get_option( $this->parent->_base . 'yearly_discount', '' );

		$discount = ( $discount === '' || $discount === false ) ? 16.67 : floatval($discount);

		return max( 0, min( 100, $discount ) );
	}

	/**
	 * 12 months of the monthly price minus the yearly discount, rounded to the whole currency unit
	 */

	public function get_yearly_price( $monthly_price ){

		$monthly_price = floatval($monthly_price);

		if( $monthly_price <= 0 ) return 0;

		return round( $monthly_price * 12 * ( 1 - $this->get_yearly_discount() / 100 ) );
	}

	/**
	 * "2 months free" when the discount is a whole number of months, "save 15%" otherwise
	 */

	public function get_yearly_saving_label(){

		$discount = $this->get_yearly_discount();

		if( $discount <= 0 ) return '';

		$months = 12 * $discount / 100;

		if( abs( $months - round($months) ) < 0.01 && round($months) >= 1 ){

			$months = intval(round($months));

			return sprintf( _n( '%s month free', '%s months free', $months, 'live-template-editor-client' ), $months );
		}

		return sprintf( __( 'save %s%%', 'live-template-editor-client' ), round($discount) );
	}

	public function get_yearly_price_tag( $plan ){

		$price_tag = '';

		if( !empty($plan['info']['yearly_price_amount']) ){

			$price_tag .= $plan['info']['total_price_currency'] . $plan['info']['yearly_price_amount'] . ' / year';

			if( $plan['info']['total_fee_amount'] > 0 ){

				$price_tag .= ' + ' . $plan['info']['total_price_currency'] . $plan['info']['total_fee_amount'] . ' ' . $plan['info']['total_fee_period'];
			}
		}

		return $price_tag;
	}

	/**
	 * The billing period of the user's current paid subscription: 'year' or 'month' (also when there is none)
	 */

	public function get_user_billing_period( $user_id ){

		static $periods = array();

		if( empty($user_id) ) return 'month';

		if( !isset($periods[$user_id]) ){

			$periods[$user_id] = 'month';

			if( $holder_id = $this->get_license_holder_id($user_id) ){

				if( $user_plan_id = $this->get_user_plan_id($holder_id) ){

					if( get_post_meta( $user_plan_id, 'billing_period', true ) === 'year' && $this->get_license_period_end($holder_id,false) > time() ){

						$periods[$user_id] = 'year';
					}
				}
			}
		}

		return $periods[$user_id];
	}

	/**
	 * Whether the user pays a subscription that is still running
	 */

	public function user_has_paid_subscription( $user_id ){

		if( empty($user_id) ) return false;

		$user_plan = $this->get_user_plan_info($user_id);

		return !empty($user_plan['info']['total_price_amount']) && $this->get_license_period_end($user_id,false) > time();
	}
	
	public function get_layer_plan( $item_id, $select = 'min' ){
		
		$amount = array(
		
			'amount'	=> null,
			'currency'	=> null,
		);
		
		if( $layer_range = $this->parent->layer->get_layer_range($item_id) ){
			
			if( $plans = $this->get_plans_by_options( array(
				
				$layer_range->slug
				
			))){
			
				$i = $select == 'max' ? array_key_last($plans) : 0;
				
				if( isset($plans[$i]['info']['total_price_amount']) ){
					
					$amount['amount'] 	= $plans[$i]['info']['total_price_amount'];
					$amount['currency'] = $plans[$i]['info']['total_price_currency'];	
				}
			}
		}

		return $amount;
	}
	
	public function get_layer_options( $item_id ){	
		
		if( !isset($this->layer_options[$item_id]) ){
			
			$this->layer_options[$item_id] = array(
			
				'id' => $item_id,
			);
			
			if( $plan_taxonomies = $this->get_plan_taxonomies() ){
				
				foreach($plan_taxonomies as $i => $t){
					
					$taxonomy 		 = $t['taxonomy'];
					$taxonomy_name 	 = $t['name'];
					$is_hierarchical = $t['hierarchical'];
					
					$this->layer_options[$item_id]['taxonomies'][$taxonomy]['taxonomy']			= $taxonomy;
					$this->layer_options[$item_id]['taxonomies'][$taxonomy]['name']				= $taxonomy_name;
					$this->layer_options[$item_id]['taxonomies'][$taxonomy]['is_hierarchical']	= $is_hierarchical;
					$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms']			= [];
					
					$terms = get_terms( $taxonomy, array( 'hide_empty' => false ) );
					
					if ( !empty($terms) ) {
						
						foreach ( $terms as $term ) {						

							$term_slug = $term->slug;
							
							$has_term = $in_term = is_object_in_term( $item_id, $taxonomy, $term->term_id );

							if($is_hierarchical === true && $term->parent > 0 && $has_term === false ){
								
								$parent_id = $term->parent;
								
								while( $parent_id > 0 ){
									
									if($has_term === false){
										
										foreach($terms as $parent){
											
											if( $parent->term_id == $parent_id ){
												
												$has_term = is_object_in_term( $item_id, $taxonomy, $parent->term_id );
												
												$parent_id = $parent->parent;
												
												break;
											}
										}								
									}
									else{
										
										break;
									}
								}					
							}
							
							// push terms
						
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["slug"]			= $term_slug;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["name"]			= $term->name;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["term_id"]			= $term->term_id;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["term_group"]		= $term->term_group;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["term_taxonomy_id"]= $term->term_taxonomy_id;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["taxonomy"]		= $term->taxonomy;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["description"]	 	= $term->description;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["parent"]			= $term->parent;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["count"]			= $term->count;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["filter"]			= $term->filter;
							$this->layer_options[$item_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["has_term"]		= $has_term;					
						}
					}
				}
			}
		}
		
		return $this->layer_options[$item_id];	
	}
	
	public function get_license_holder_id($user_id){
		
		if( !isset($this->license_holders[$user_id]) ){
		
			$this->license_holders[$user_id] = apply_filters('ltple_license_holder_id',$user_id); 
		}
		
		return $this->license_holders[$user_id];
	}
	
	public function get_license_key($str){
		
		return implode('-', str_split(strtoupper(md5($str)), 4));
	}
	
	public function get_license_remaining_days($period_end){
		
		$remaining_days = 0;
		
		if( !empty($period_end) ){
			
			$remaining_days = ceil( ($period_end - time()) / (60 * 60 * 24) );	
			
			if( $remaining_days == 0 || $remaining_days == -0 ){
				
				$remaining_days = 0.1; // one day margin for client side services
			}
		}
		
		return $remaining_days;
	}
	
    public function get_user_license_remaining_days($user_id){
        
        if( !isset($this->remaining_days[$user_id]) ){

            if( $period_end = $this->get_license_period_end( $user_id ) ){
                
                $remaining_days = floor($this->get_license_remaining_days( $period_end ));
            }
            else{

                $remaining_days = 0;
            }

            $this->remaining_days[$user_id] = $remaining_days;
        }

        return $this->remaining_days[$user_id];
    }

	public function get_license_holder_email($user){
		
		$license_holder_email = null;
		
		if( is_numeric($user) ){
			
			$user = get_user_by('id',$user);
		}
		
		if( !empty($user->ID) ){
			
			$license_holder_id = $this->get_license_holder_id($user->ID);
		
			if( $license_holder_id == $user->ID ){
				
				$license_holder_email = $user->user_email;
			}
			elseif( $license_holder = get_userdata($license_holder_id) ){
				
				$license_holder_email = $license_holder->user_email;
			}
		}
		
		return strtolower($license_holder_email);
	}

	public function get_license_users($holder_id){
		
		if( !isset($this->license_users[$holder_id]) ){

			$this->license_users[$holder_id] = apply_filters('ltple_license_users',array($holder_id)); 
		}
		
		return $this->license_users[$holder_id];
	}

	public function get_user_plan_info( $user_id = 0 ){	
		
		if( empty($user_id) ){
			
			$user_id = $this->parent->user->ID;
		}

		// get license holder id
		
		$user_id = $this->get_license_holder_id($user_id);
		
		if( !isset($this->user_plans[$user_id]) ){
		
			$user_plan_id = $this->get_user_plan_id( $user_id );
			
			$taxonomies = $this->get_plan_taxonomies();

			$this->user_plans[$user_id] = [];
			
			$this->user_plans[$user_id]['id'] = $user_plan_id;
			
			$this->user_plans[$user_id]['holder'] = $user_id;
			
			$this->user_plans[$user_id]['options'] = array();
			
			$this->user_plans[$user_id]['info']['total_price_amount'] 	= 0;
			$this->user_plans[$user_id]['info']['total_fee_amount'] 	= 0;
			$this->user_plans[$user_id]['info']['total_bandwidth'] 		= 0;
            $this->user_plans[$user_id]['info']['total_disk_space'] 	= 0;
			$this->user_plans[$user_id]['info']['max_file_size'] 	    = 0;

			$this->user_plans[$user_id]['info']['total_price_period'] 	= 'month';
			$this->user_plans[$user_id]['info']['total_fee_period'] 	= 'once';
			$this->user_plans[$user_id]['info']['total_price_currency'] = '$';
			
			foreach($taxonomies as $i => $t){
				
				$taxonomy 		 = $t['taxonomy'];
				$taxonomy_name 	 = $t['name'];
				$is_hierarchical = $t['hierarchical'];
				
				$this->user_plans[$user_id]['taxonomies'][$taxonomy]['taxonomy']		= $taxonomy;
				$this->user_plans[$user_id]['taxonomies'][$taxonomy]['name']			= $taxonomy_name;
				$this->user_plans[$user_id]['taxonomies'][$taxonomy]['is_hierarchical']	= $is_hierarchical;
				$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms']			= [];
				
				$terms = get_terms( $taxonomy, array( 'hide_empty' => false ) );
				
				if ( !empty($terms) ) {
					
					foreach ( $terms as $term ) {						

						$term_slug = $term->slug;
						
						$has_term = $in_term = false;
						
						if($user_plan_id > 0 ){
							
							$has_term = $in_term = is_object_in_term( $user_plan_id, $taxonomy, $term->term_id );
						
							if($is_hierarchical === true && $term->parent > 0 && $has_term === false ){
								
								$parent_id = $term->parent;
								
								while( $parent_id > 0 ){
									
									if($has_term === false){
										
										foreach($terms as $parent){
											
											if( $parent->term_id == $parent_id ){
												
												$has_term = is_object_in_term( $user_plan_id, $taxonomy, $parent->term_id );

												$parent_id = $parent->parent;
												
												break;
											}
										}								
									}
									else{
										
										break;
									}
								}					
							}						
						}
						
						// push terms
					
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["slug"]			= $term_slug;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["name"]			= $term->name;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["term_id"]		= $term->term_id;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["name"]			= $term->name;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["term_group"]		= $term->term_group;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["term_taxonomy_id"]= $term->term_taxonomy_id;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["taxonomy"]		= $term->taxonomy;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["description"]	= $term->description;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["parent"]			= $term->parent;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["count"]			= $term->count;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["filter"]			= $term->filter;
						$this->user_plans[$user_id]['taxonomies'][$taxonomy]['terms'][$term_slug]["has_term"]		= $has_term;
						
						if( $has_term === true ){
							
							$options = $this->parent->layer->get_options( $taxonomy, $term );
                            
							if( empty($term->parent) || !$this->is_parent_in_plan( $user_plan_id, $taxonomy, $term->parent ) ){
							
								
								$this->user_plans[$user_id]['info']['total_fee_amount']	 	= $this->sum_total_price_amount( $this->user_plans[$user_id]['info']['total_fee_amount'], $options, $this->user_plans[$user_id]['info']['total_fee_period'] );
								$this->user_plans[$user_id]['info']['total_price_amount'] 	= $this->sum_total_price_amount( $this->user_plans[$user_id]['info']['total_price_amount'], $options, $this->user_plans[$user_id]['info']['total_price_period'] );
							}
							
							$this->user_plans[$user_id]['info']['total_storage'] = $this->sum_total_storage( $this->user_plans[$user_id]['info']['total_storage'], $options);
							
							if( $this->parent->settings->is_enabled('bandwidth') ){
								
								$this->user_plans[$user_id]['info']['total_bandwidth'] = $this->sum_total_bandwidth( $this->user_plans[$user_id]['info']['total_bandwidth'], $options);
							}

							if( $this->parent->settings->has_media_library() ){

                                $this->user_plans[$user_id]['info']['total_disk_space'] = $this->sum_total_disk_space( $this->user_plans[$user_id]['info']['total_disk_space'], $options);
                                
                                $this->user_plans[$user_id]['info']['max_file_size'] = $this->get_max_file_size( $this->user_plans[$user_id]['info']['max_file_size'], $options);
                            }
							
							if( $taxonomy == 'account-option' ){
							
								do_action('ltple_user_plan_option_total',$user_id,$options);
							}
							
							$this->user_plans[$user_id]['options'] = array_merge($this->user_plans[$user_id]['options'],$options);
						}					
					}
				}
			}
			
			// get stored user plan value
			
			$user_plan_value = intval( get_post_meta( $user_plan_id, 'userPlanValue',true ) );
			
			// compare it with current value
			
			if( empty($user_plan_value) || $this->user_plans[$user_id]['info']['total_price_amount'] != $user_plan_value ){

				update_post_meta( $user_plan_id, 'userPlanValue', $this->user_plans[$user_id]['info']['total_price_amount'] );
			}
			
			do_action('ltple_user_plan_info',$user_id);
		}
		
		return $this->user_plans[$user_id];	
	}
	
	public function get_user_plan_usage( $user_id ){	
		
		$user_id = $this->get_license_holder_id($user_id);
		
		$users = $this->get_license_users($user_id);
		
		if( !isset($this->user_usage[$user_id]) ){
			
			$storage_types = $this->parent->layer->get_storage_types();
			
			if( $projects = get_posts(array(
				
				'post_type' 	=> array_keys($storage_types),
				'author__in' 	=> $users,
				'numberposts'	=> -1,
				//'fields'		=> 'ids',
				'post_status'	=> array('publish','draft'),
				
			))){
				
				foreach( $projects as $project ){
					
					$project->type = $this->parent->layer->get_layer_type($project);
					
					if( !empty($project->type->name) ){
					
						if( !isset($this->user_usage[$user_id][$project->type->name]) ){
							
							$this->user_usage[$user_id][$project->type->name] = 1;
						}
						else{
							
							++$this->user_usage[$user_id][$project->type->name];
						}
					}
				}
			}
			else{
				
				$this->user_usage[$user_id] = null;
			}
		}

		return $this->user_usage[$user_id];
	}
	
	public function remaining_storage_amount($defaultLayer){
		
		if( $this->parent->user->loggedin){
		
			$user_plan = $this->get_user_plan_info($this->parent->user->ID);
			
			if( !empty($user_plan['info']['total_storage']) ){

				if( is_numeric($defaultLayer) ){
					
					$defaultLayer = get_post($defaultLayer);
				}
				
				if( !empty($defaultLayer) ){
				
					$layer_type = $this->parent->layer->get_layer_type($defaultLayer);
					
					if( !empty($user_plan['info']['total_storage'][$layer_type->name]) ){
						
						$total_storage = $user_plan['info']['total_storage'][$layer_type->name];
						
						$plan_usage = $this->get_user_plan_usage( $this->parent->user->ID );
						
						if( isset($plan_usage[$layer_type->name]) ){
							
							return $total_storage - $plan_usage[$layer_type->name];
						}
						else{
							
							return $total_storage;
						}				
					}
				}
			}
		}
		
		return 0;
	}
		
	public function user_has_layer( $item ){
		
		$user_has_layer = false;
		
		if( $this->parent->user->loggedin ){
			
			$item_id = 0;
			
			if( is_numeric($item) ){
				
				$item_id = intval($item);
				
				$item = get_post($item_id);
			}
			elseif( !empty($item->ID) ){
				
				$item_id = $item->ID;
			}				
			
			if( $item_id > 0 ){
				
				if( $item->post_type == 'cb-default-layer' ){
					
					if( 1==1 || !$this->parent->user->can_edit ){
						
						if( has_term( $this->parent->user->user_email, 'user-contact', $item_id ) ){
								
							$user_has_layer = true;
						}
						else{
							
							// get layer plan
							
							$layer_plan = $this->get_layer_options( $item_id );
					
							foreach($layer_plan['taxonomies'] as $taxonomy => $tax){

								foreach($tax['terms'] as $term_slug => $term){
									
									if( $term['has_term']===true ){
										
										$user_has_layer = true;
										
										if( !isset( $this->parent->user->plan['taxonomies'][$taxonomy]['terms'][$term_slug] ) ){
											
											$user_has_layer = false;
											break 2;
										}
										elseif( $this->parent->user->plan['taxonomies'][$taxonomy]['terms'][$term_slug]['has_term'] !== $term['has_term'] ){
											
											$user_has_layer = false;
											break 2;
										}				
									}
								}		
							}
						}
					}
					else{
						
						$user_has_layer = true;
					}
				}
				elseif( $item->post_type == 'default-image' ){
					
					$user_has_layer = true;
				}
				elseif( intval($item->post_author) == $this->parent->user->ID ){
					
					$user_has_layer = true;
				}
				elseif( is_admin() ){
					
					$user_has_layer = true;
				}
				
				$user_has_layer = apply_filters('ltple_user_has_layer',$user_has_layer,$item);
			}
		}

		return $user_has_layer;
	}	
	
	public function user_has_options( $options = array() ){
		
		$user_has_options = false;
		
		if( !empty($options) ){
		
			if( !empty($this->parent->user->plan['taxonomies']) && !empty($options) ){

				foreach($this->parent->user->plan['taxonomies'] as $taxonomy => $tax ){
					
					$user_has_options = true;

					foreach( $options as $option ){
						
						if( isset($tax['terms'][$option]['has_term']) && $tax['terms'][$option]['has_term'] !== true ){
							
							$user_has_options = false;
							break 2;
						}
					}
				}
			}
		}
		
		return $user_has_options;
	}	
	
	public function user_has_plan( $plan_id ){
		
		$user_has_plan = false;
	
		if( !empty($this->parent->user->plan['taxonomies']) ){
			
			$plan_options = get_post_meta( $plan_id, 'plan_options', true );
						
			if(!empty($plan_options)){
				
				$plan_options = array_flip($plan_options);
			
				foreach($this->parent->user->plan['taxonomies'] as $taxonomy => $tax){
					
					foreach($tax['terms'] as $term_slug => $term){

						if(isset($plan_options[$term_slug])){
							
							$user_has_plan = true;

							if( $term['has_term']!==true ){
								
								$user_has_plan = false;
								break 2;
							}
						}
					}			
				}
			}
		}

		return $user_has_plan;
	}

	public function user_plan_upgrade( $plan_id ){
		
		$plan_upgrade = [];
		
		if( $this->parent->user->plan['info']['total_price_amount'] > 0 && !empty($this->parent->user->plan['taxonomies'])){
			
			$total_price_amount = $this->parent->user->plan['info']['total_price_amount'];
			
			$plan_options = get_post_meta( $plan_id, 'plan_options', true );	
			
			if(!empty($plan_options)){
				
				// get new_plan_options

				$plan_options = array_flip($plan_options);
				
				$is_ancestor_upgrade = false;
				
				foreach($this->parent->user->plan['taxonomies'] as $taxonomy => $tax){
					
					foreach($tax['terms'] as $term_slug => $new_term){
						
						if( isset($plan_options[$term_slug]) && $new_term['has_term'] !== true ){
							
							// get new term value
							
							$new_term_value = 0;
							
							$new_term_options = $this->parent->layer->get_options( $taxonomy, $new_term );
							
							if( $new_term_options['price_period'] == 'month' ){
								
								$new_term_value = $new_term_options['price_amount'];
								
								if( $new_term_options['price_amount'] > 0 ){
									
									// get  term value
									
									foreach($this->parent->user->plan['taxonomies'][$taxonomy]['terms'] as $curr_term){
										
										if( $curr_term['has_term'] === true ){
											
											if(term_is_ancestor_of( $new_term['term_id'], $curr_term['term_id'], $taxonomy)){
												
												$is_ancestor_upgrade = true;
												
												break;
											}
										}
									}

									if( $is_ancestor_upgrade ){
									
										$new_term_value = $new_term_options['price_amount'] - $this->parent->user->plan['info']['total_price_amount'];
										
										if( $new_term_value <= 0 ){
											
											$new_term_value = $new_term_options['price_amount'];
										}
									}
								}
							}
							
							$total_price_amount += $new_term_value;
		
							$plan_upgrade['now'][$new_term['slug']] = $new_term_value;
							$plan_upgrade['total'] = $total_price_amount;
						}
					}			
				}
			}	
		}

		return $plan_upgrade;
	}
	
	public function get_price_periods(){
		
		$periods=[];
		//$periods['day']	= 'day';
		$periods['month']	= 'month';
		$periods['year']	= 'year';
		$periods['once']	= 'once';
		
		return $periods;
	}
	
	public function get_storage_units(){
		
		$units=[];
		$units['templates']='templates';
		//$units['octet']='octet';
		
		return $units;
	}
	
	public function get_layer_price_fields( $taxonomy_name, $args = [] ){
		
		//get periods
		
		$periods = $this->get_price_periods();
		
		//get price_amount
		
		$price_amount = 0;
		
		if(isset($args['price_amount'])){
			
			$price_amount=$args['price_amount'];
		}

		//get price_period
		
		$price_period = '';
		
		if(isset($args['price_period'])&&is_string($args['price_period'])){
			
			$price_period=$args['price_period'];
		}
		
		//get price_fields
		
		$price_fields='';

		$price_fields.='<div class="input-group">';

			$price_fields.='<span class="input-group-addon" style="color: #fff;padding: 5px 10px;background: #9E9E9E;">$</span>';
			
			$price_fields.='<input type="number" step="0.1" min="-10000" max="10000" placeholder="0" name="'.$taxonomy_name.'-price-amount" id="'.$taxonomy_name.'-price-amount" style="width:80px;" value="'.$price_amount.'"/>';
			
			$price_fields.='<span> / </span>';
			
			$price_fields.='<select name="'.$taxonomy_name.'-price-period" id="'.$taxonomy_name.'-price-period">';
				
				foreach($periods as $k => $v){
					
					$selected='';
					
					if($k == $price_period){
						
						$selected='selected';
					}
					elseif($price_period=='' && $k=='month'){
						
						$selected='selected';
					}
					
					$price_fields.='<option value="'.$k.'" '.$selected.'> '.$v.' </option>';
				}
				
			$price_fields.='</select>';					
			
		$price_fields.='</div>';
		
		$price_fields.='<p class="description">The '.str_replace(array('-','_'),' ',$taxonomy_name).' price used in table pricing & plans </p>';
		
		return $price_fields;
	}
	
	public function get_layer_storage_fields( $taxonomy_name, $args = [] ){

		//get storage units
		
		$storage_units = array( '-1' => 'none' );
		
		$types = get_terms( array(
				
			'taxonomy' 		=> 'layer-type',
			'orderby' 		=> 'name',
			'order' 		=> 'ASC',
			'hide_empty'	=> false, 
		));
		
		if( !empty($types) ){
				
			foreach( $types as $type ){
				
				$storage_units[$type->term_id] = $type->name;
			}
		}
		
		//get storage_amount
		
		$storage_amount = 0;
		
		if(isset($args['storage_amount'])){
			
			$storage_amount=$args['storage_amount'];
		}

		//get storage_unit
		
		$storage_unit = -1;
		
		if( isset($args['storage_unit']) && is_numeric($args['storage_unit']) ){
			
			$storage_unit = intval($args['storage_unit']);
		}
		
		// get storage field
	
		$storage_field = '';
		
		$storage_field.='<div class="input-group">';

			$storage_field.='<span class="input-group-addon" style="color: #fff;padding: 5px 10px;background: #9E9E9E;">+</span>';
			
			$storage_field.='<input type="number" step="1" min="-10000" max="10000" placeholder="0" name="'.$taxonomy_name.'-storage-amount" id="'.$taxonomy_name.'-storage-amount" style="width: 50px;" value="'.$storage_amount.'"/>';
			
			$storage_field.='<select name="range_type" id="'.$taxonomy_name.'-range-type">';
				
				foreach($storage_units as $k => $v){
					
					$selected='';
					
					if( $k == $storage_unit ){
						
						$selected='selected';
					}
					
					$storage_field.='<option value="'.$k.'" '.$selected.'> '.$v.' </option>';
				}
				
			$storage_field.='</select>';				
			
		$storage_field.='</div>';
		
		$storage_field.='<p class="description">The amount of template storage</p>';
		
		return $storage_field;		
	}
	
	public function get_account_storage_fields( $taxonomy_name, $args = [] ){
		
		//get storage units
		
		$storage_units = array();
		
		$types = get_terms( array(
				
			'taxonomy' 		=> 'layer-type',
			'orderby' 		=> 'name',
			'order' 		=> 'ASC',
			'hide_empty'	=> false, 
		));
		
		if( !empty($types) ){
				
			foreach( $types as $type ){
				
				$storage_units[$type->term_id] = $type->name;
			}
		}
		
		// get storage field
	
		$storage_field = '';
		
		foreach( $storage_units as $storage_id => $storage_unit ){
			
			$storage_amount = 0;
			
			if( isset($args[$storage_id]) && is_numeric($args[$storage_id]) ){
				
				$storage_amount = $args[$storage_id];
			}
			
			$storage_field.='<div class="input-group" style="margin-bottom:5px;display:-webkit-box;width:fit-content;">';
			
				$storage_field.='<span class="input-group-addon" style="color:#fff;padding:6px 10px;background:#9E9E9E;">+</span>';
				
				$storage_field.='<input type="number" step="1" min="-10000" max="10000" placeholder="0" name="account_storages['.$storage_id.']" style="width:80px;" value="'.$storage_amount.'"/>';
				
				$storage_field.='<span class="input-group-addon" style="padding:6px 10px;">'.$storage_unit.'</span>';
		
			$storage_field.='</div>';
		}			

		$storage_field.='<p class="description">The amount of template storage</p>';
		
		return $storage_field;		
	}
	
	public function save_custom_user_taxonomy_fields( $user_id ) {
		
		if ( !current_user_can( 'administrator', $user_id ) )
			return false;		
		
		if( isset($_POST[$this->parent->_base . 'user_plan_options']) ){
			
			$all_updated_terms = [];
			
			if( !empty($_POST[$this->parent->_base . 'user_plan_options']) ){
				
				$taxonomies = $this->get_layer_taxonomies_options();
				
				if( !empty($taxonomies) ){
					
					$user_plan_id = $this->get_user_plan_id( $user_id );
					
					foreach($taxonomies as $taxonomy => $terms ){

						$term_ids = [];
						
						foreach( $terms as $term ){
							
							if( in_array($term->slug,$_POST[$this->parent->_base . 'user_plan_options'])){
								
								$term_ids[] = $term->term_id;
								
								$all_updated_terms[] = $term->name;				
							}
						}
						
						wp_set_object_terms( $user_plan_id, $term_ids, $term->taxonomy );

						clean_object_term_cache( $user_plan_id, $term->taxonomy );				
					}
				}
			}
		}
	}
	
	public function unlock_output_request( $for = '+1 hour' ){

		//get plan_data
		
		$plan_data 				 = [];
		$plan_data['name'] 		 = 'unlock output';
		$plan_data['for'] 		 = $for;

		//get agreement url				
		
		$agreement_url = $this->get_agreement_url($plan_data);

		$reponse = wp_remote_post($agreement_url);

		if( !empty($reponse['body']) ){

			$message = '<div class="alert alert-success"><b>Congratulations</b> you have successfully unlocked the output for '.$for.'</div>';
		}
		else{
			
			$message = '<div class="alert alert-warning">Error unlocking the output...</div>';
		}
		
		$this->parent->session->update_user_data('message',$message);
		
		if( !empty($_GET['ref']) ){
			
			wp_redirect( $this->parent->request->proto . $_GET['ref'] );
			exit;
		}
	}
	
	/**
	 * Main LTPLE_Client_Plan Instance
	 *
	 * Ensures only one instance of LTPLE_Client_Plan is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @static
	 * @see LTPLE_Client()
	 * @return Main LTPLE_Client_Plan instance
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