<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class LTPLE_Client_Media extends LTPLE_Client_Object {
	
	var $parent;
    var $slug;
	var $type;
    var $path;
	var $per_page = 15;
	
	/**
	 * Constructor function
	 */
	public function __construct ( $parent ) {
		
		$this->parent = $parent;

		// add query vars
		
		add_filter('query_vars', array( $this, 'add_query_vars'), 1);		
		
		add_action('posts_search', array( $this, 'search_media_where'),10,2 );
		
		// add media url
		
		add_filter( 'ltple_urls', array( $this, 'get_panel_url'));
		
		// add url parameters
		
		add_filter( 'template_redirect', array( $this, 'get_url_parameters'));

		// the SEO of the tabs of the media library (their title, description, canonical url, robots, breadcrumbs), after the tab is known

		add_action( 'template_redirect', array( $this, 'init_seo'), 20);

		// the public tabs in the sitemap of WordPress

		add_action( 'wp_sitemaps_init', array( $this, 'add_sitemap'));

		// no list of vaults when the vaults are disabled
		
		add_action( 'template_redirect', function(){
			
			if( isset($_REQUEST['list']) && sanitize_title($_REQUEST['list']) == 'folder' && !$this->parent->settings->has_vaults() && $this->parent->urls->current_url_in('dashboard') ){
				
				wp_safe_redirect($this->parent->urls->dashboard);
				exit;
			}
		});		
		
		// add style
		
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 10 );
		
		// add scripts
		
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 10 );	
		
		// add media shortcode
		
		add_shortcode('ltple-client-media', array( $this , 'render_media_library' ) );
		
		add_action( 'rest_api_init', function () {
			
			register_rest_route( 'ltple-media/v1', '/user-images', array(
				
				'methods' 	=> 'GET',
				'callback' 	=> array($this,'get_uploaded_images'),
				'permission_callback' => '__return_true',
			));
			
			register_rest_route( 'ltple-media/v1', '/external-images', array(
				
				'methods' 	=> 'GET',
				'callback' 	=> array($this,'get_external_images'),
				'permission_callback' => '__return_true',
			) );
			
			register_rest_route( 'ltple-media/v1', '/image-library', array(
				
				'methods' 	=> 'GET',
				'callback' 	=> array($this,'get_default_images'),
				'permission_callback' => '__return_true',
			) );
            
            if( $this->parent->settings->has_vaults() ){

                register_rest_route( 'ltple-list/v1', '/folder/', array(
                    
                    'methods' 	=> 'GET',
                    'callback' 	=> array($this,'get_user_folder_rows'),
                    'permission_callback' => '__return_true',
                ));	

                register_rest_route( 'ltple-storage/v1', '/passwords/', array(
				
                    'methods' 	=> 'GET',
                    'callback' 	=> array($this,'get_storage_rest_passwords'),
                    'permission_callback' => '__return_true',
                ));

                register_rest_route( 'ltple-identity/v1', '/generate/', array(
				
                    'methods' 	=> 'POST',
                    'callback' 	=> array($this,'generate_rest_identity'),
                    'permission_callback' => '__return_true',
                ));
            }
		});

        add_filter('ltple_default_template_link',array($this,'filter_storage_link'),10,2);
        
        add_filter('ltple_storage_link',array($this,'filter_storage_link'),10,2);
        
        add_filter('ltple_create_folder_slug', function($slug) {

            return dechex(time().rand(10,99));
        });

        // the folders are named vaults in the dashboard of the client
        
        add_filter('post_type_labels_folder',function($labels){
            
            if( !is_admin() ){
                
                $labels->name           = 'Vaults';
                $labels->singular_name  = 'Vault';
            }
            
            return $labels;
        });

        add_filter('ltple_list_folder_menu',function($menu){

            return '<li role="presentation" class="active"><a href="' . $this->parent->urls->current . '" role="tab">Vaults</a></li>';
        });

        add_filter('ltple_list_folder_menu',function($menu){

            $menu = '<li role="presentation" class="active"><a href="' . $this->parent->urls->current . '" role="tab">Vaults</a></li>';

            if( $default_id = $this->get_media_library_id($this->parent->user) ){
                
                $menu .= '<button data-toggle="dialog" data-target="#quickStartStorage" class="btn btn-sm btn-success">+ New</button>';
         
                $menu .= $this->get_create_folder_dialog($default_id);
            }

            return $menu;
        });

        add_filter('ltple_list_folder_new_modal',function($has_modal){
            
            return false;

        },10,1);

        add_action('ltple_create_folder', function($folder_id, $default_id) {
                    
            $folder = get_post($folder_id);
            
            if( !empty($folder->post_author) ){

                $args = array(
                    
                    'domain' => get_option('lfm_cf_cdn_domain',false),
                    'region' => get_option('lfm_s3_region',false),
                    'bucket' => get_option('lfm_s3_bucket',false),
                );

                if( !empty($args['domain']) && !empty($args['region']) && !empty($args['bucket']) ){
                    
                    if( $folder_id = $this->create_user_folder(intval($folder->post_author),$folder,$args,true) ){
                        
                        update_post_meta($folder->ID, 'lfm_access', 'password');
                        
                        $this->generate_folder_identity($folder);
                    }
                }
            }

            return $folder_id;

        }, 10, 2);

        add_filter('s3_file_manager_s3_settings_fields', function($fields){
            
            $fields[] = array(

                'id'            => 's3_region',
                'label'         => __( 'Bucket Region', 'live-template-editor-client' ),
                'type'          => 'select',
                'options'       => S3_File_Manager::get_region_options(),
                'description'   => 'Default S3 Bucket Region',
            );
            
            $fields[] = array(

                'id'            => 's3_bucket',
                'label'         => __( 'Bucket Name', 'live-template-editor-client' ),
                'type'          => 'text',
                'description'   => 'Default S3 Bucket Name',
            );

            return $fields;

        },10,1);

        add_filter('lfm_load_files_proxy_php', function($is_proxied,$folder){

            if( 1==2 ){ // using signed cookies instead
                
                $default_id = $this->get_media_library_id($folder->post_author);
                
                if( $folder->ID != $default_id ){
                    
                    $cdn_domain = apply_filters('rew_server_url',get_option('lfm_cf_cdn_domain',false));
            
                    $folder_domain = apply_filters('rew_server_url',get_post_meta($folder->ID,'lfm_domain',true));

                    if( !empty($cdn_domain) && !empty($folder_domain) ){
                        
                        if( $cdn_domain == $folder_domain ){

                            $is_proxied = true;
                        }
                    }
                }
            }

            return $is_proxied;

        },10,2);

        // no access to the private files once the plan of the owner has expired

        add_filter('s3_file_manager_allow_signed_cookies',function($allowed,$folder_id){

            if( $allowed && $folder = get_post($folder_id) ){

                $allowed = $this->parent->plan->get_user_license_remaining_days((int) $folder->post_author) > 0;
            }

            return $allowed;

        },10,2);

        add_filter('lfm_style_hue',function($hue){
            
            if( !empty($this->parent->settings->navbarHue) ){
                
                $hue = $this->parent->settings->navbarHue;
            }
            
            return $hue;
            
        },10,1);

        // dark theme with the colors of the navbar and the sidebar
        
        add_filter('lfm_style_dark_color',function($color){
            
            if( !empty($this->parent->settings->navbarColor) ){
                
                $color = $this->parent->settings->navbarColor;
            }
            
            return $color;
            
        },10,1);

        add_filter('lfm_style_primary_color',function($color){
            
            if( !empty($this->parent->settings->mainColor) ){
                
                $color = $this->parent->settings->mainColor;
            }
            
            return $color;
            
        },10,1);

        // folders like the ones of the vaults, see .storage-icon
        
        add_filter('lfm_style_folder_color',function($color){
            
            if( !empty($this->parent->settings->mainColor) ){
                
                $color = $this->parent->settings->mainColor;
            }
            
            return $color;
            
        },10,1);

        add_filter('lfm_file_url_path',function($url,$folder_id,$is_dir){
            
            if( !empty($url) && !$is_dir ){

                if( $folder = get_post($folder_id) ){
                    
                    $user_id = (int) $folder->post_author;
                    
                    if( apply_filters('ltple_folder_requires_license',true,$folder_id) && $this->parent->plan->get_user_license_remaining_days($user_id) <= 0 ){

                        return $this->parent->assets_url . 'images/service-expired.svg';
                    }
                }
            }
            
            // the private files need the cookies of the current server: keep its domain in dev
            
            $cdn_domain = get_option('lfm_cf_cdn_domain',false);
            
            if( !empty($cdn_domain) && $cdn_domain == get_post_meta($folder_id,'lfm_domain',true) ){
                
                return $url;
            }
            
            return apply_filters('rew_prod_url',$url);
            
        },999999,3);
	}

    public function filter_storage_link($url,$layer){
        
        if( is_numeric($layer) ){
    
            $layer = get_post($layer);
        }

        if( !empty($layer->post_type) && $layer->post_type == 'folder' ){

            $url = str_replace(trailingslashit($this->parent->urls->primary),trailingslashit($this->parent->urls->media),$url);
        }

        return $url;
    }
	
    public function get_folder_info($folder_id=0){
        
        if( !empty($folder_id) ){
            
            return array(
                
                'root'      => trailingslashit(LFM_Path::document_root($folder_id)),
                'path'      => get_post_meta($folder_id,'lfm_path',true),
                'access'    => get_post_meta($folder_id,'lfm_access',true),
                'domain'    => get_post_meta($folder_id,'lfm_domain',true),
                'bucket'    => get_post_meta($folder_id,'sfm_bucket',true),
                'region'    => get_post_meta($folder_id,'sfm_region',true),
            );
        }
        
    }

    /**
     * Query of the folders of the current user stored with the media library
     */
     
    public function get_user_folder_args($default_id){
        
        // the folders with a page of their own are left out by their add-on
        
        return apply_filters('ltple_user_folder_args',array(

            'post_type'         => 'folder',
            'post_status'       => array('publish'),
            'author'            => $this->parent->user->ID,
            'parent'            => 0,
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    
                    'key'     => 'sfm_bucket',
                    'value'   => get_post_meta($default_id,'sfm_bucket', true),
                    'compare' => '='
                ),
                array(
                    
                    'key'     => 'sfm_region',
                    'value'   => get_post_meta($default_id,'sfm_region', true),
                    'compare' => '='
                ),
                array(
                    
                    'key'     => 'lfm_path',
                    'value'   => '',
                    'compare' => '!='
                ),
            ),
        ),$default_id);
    }
    
    /**
     * Dialog to create a vault, opened by the buttons targeting #quickStartStorage
     */
     
    public function get_create_folder_dialog($default_id){
        
        $dialog = '<div style="display:none;text-align:center;" id="quickStartStorage" title="Create Vault">';
            
            $dialog .= '<p style="margin:10px 10px 0;width:230px;text-align:left;font-size:13px;"><i class="fas fa-lock" aria-hidden="true"></i> Share your files behind a password</p>';
            
            $dialog .= '<form style="padding:10px;width:250px;" target="_self" action="' . apply_filters('rew_post_request_url',$this->parent->urls->editor . '?uri='.$default_id).'" method="post">';
                
                $dialog .= '<div style="padding-bottom:10px;display:block;text-align:left;">';

                    $dialog .='<label>Name</label>';
                    
                    $dialog .= '<div class="input-group">';
                        
                        $dialog .= $this->parent->admin->display_field( array(
                
                            'type'				=> 'text',
                            'id'				=> 'postTitle',
                            'required' 			=> true,
                            'description'		=> '',
                            'style'				=> '',
                            
                        ),false,false);
                        
                        $dialog .= '<div class="input-group-btn">';
                            
                            $dialog .= '<button data-toggle="action" data-refresh="self" class="btn btn-primary btn-sm" type="button">Start</button>';
                            
                            $dialog .= '<input type="hidden" name="postAction" value="save" />';
                            
                            $dialog .= '<input type="hidden" name="postContent" value="" />';

                            $dialog .= '<input type="hidden" name="ref" value="' . urlencode(str_replace($this->parent->request->proto,'',$this->parent->urls->current)) .'" />';
                            
                        $dialog .= '</div>';
                        
                    $dialog .= '</div>';
                    
                $dialog .= '</div>';

            $dialog .= '</form>';	

        $dialog .= '</div>';
        
        return $dialog;
    }
    
    public function get_folder_status($folder_id){
        
        $access = get_post_meta($folder_id,'lfm_access',true);
        
        if( $access == 'anyone' ){

            return 'Public';
        }
        elseif( $access == 'password' ){

            return 'Protected';
        }
        
        return 'Private';
    }
    
    public function get_user_folder_rows($request) {
		
		$folder_rows = [];
        
        $default_id = $this->get_media_library_id($this->parent->user);
        
        $post_type = get_post_type_object('folder');

		if( $folders = get_posts( array_merge($this->get_user_folder_args($default_id),array(
            
            'posts_per_page' => -1,
            
        )))){

			foreach( $folders as $folder ){
				
				$alt_url = $this->parent->assets_url . 'images/default_item.png';

                $status = $folder->ID == $default_id ? 'Private' : $this->get_folder_status($folder->ID);

                $type = $folder->ID == $default_id ? 'Editor Contents' : 'File Sharing';
                
                $file_types = $folder->ID == $default_id ? 'Images' : 'Images, Audios, Videos';
				
                $row = [];
				
				$row['preview'] 	= '<div style="height:100px;width:100px;background:url(' . $alt_url . ');background-size:cover;background-repeat:no-repeat;background-position:center center;width:100%;display:inline-block;"></div>';
				$row['name'] 		= ucfirst($folder->post_title);
				$row['type'] 		= $type;
                $row['file-types'] 	= $file_types;
                $row['status'] 		= $status;
				$row['action'] 	    = $this->get_folder_action_buttons($folder,$default_id);
				
				// for the desktop view
				
				$row['id'] 		= $folder->ID;
				$row['url'] 	= $this->get_folder_url($folder,$default_id);
				$row['edit'] 	= $folder->ID != $default_id ? $this->parent->urls->edit . '?uri=' . $folder->ID . '&action=edit' : '';
				$row['remove'] 	= $folder->ID != $default_id ? $this->get_folder_remove_dialog($folder) : '';

				$folder_rows[] = $row;
			}
		}
		
		return $folder_rows;
	}

    public function get_folder_url($folder,$default_id){
        
        return $folder->ID != $default_id ? apply_filters('ltple_storage_link',get_permalink($folder->ID),$folder) : $this->parent->urls->media;
    }

    public function get_folder_remove_dialog($folder){
        
        $dialog = '<div style="display:none;text-align:center;" id="quickRemoveStorage' . $folder->ID . '" title="Remove Vault #' . $folder->ID . '">';
            
            $dialog .=  '<div class="alert alert-danger">Are you sure you want to delete this vault?</div>';						

            $dialog .=  '<a data-toggle="action" data-refresh="self" style="margin:10px;" class="btn btn-xs btn-danger" href="' . $this->parent->urls->edit . '?uri=' . $folder->ID . '&postAction=delete&confirmed">Delete permanently</a>';
            
        $dialog .= '</div>';

        return $dialog;
    }

    public function get_folder_action_buttons($folder,$default_id,$target='_self'){
        
        $permalink = $this->get_folder_url($folder,$default_id);

        $action = '<a target="_self" href="' . $permalink . '" class="btn btn-sm" target="_blank">Browse</a>';
        
        if( $folder->ID != $default_id ){
            
            $action .= '<a target="_self" href="' . $this->parent->urls->edit . '?uri=' . $folder->ID . '&action=edit" class="btn btn-sm btn-success" target="_self">Edit</a>';

            $action .= '<button data-toggle="dialog" data-target="#quickRemoveStorage' . $folder->ID . '" class="btn btn-sm btn-danger">Delete</button>';

            $action .= $this->get_folder_remove_dialog($folder);
        }

		return $action;
	}

    public function generate_rest_identity( $rest = null ) {

        if( !empty($_REQUEST['uri']) ){

            $folder_id = intval($_REQUEST['uri']);

            $folder = get_post($folder_id);
               
            if( $this->parent->plan->user_has_layer( $folder ) ){

                if( $this->generate_folder_identity($folder) ){

                    $this->parent->exit_message('Login successfully created!',200);
                }
            }
        }

        $this->parent->exit_message('Error creating login...',404);
    }

    public function generate_folder_username($folder){

        return dechex( rand(10,99) . $folder->post_author . time() );
    }

    public function generate_folder_password(){

        return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'),0,10);
    }

    public function generate_folder_identity($folder,$username=null){

        if( !empty($folder->ID) ){
            
            $username = !empty($username) ? $username : $this->generate_folder_username($folder);

            $password = $this->generate_folder_password();
            
            $identity_id = wp_insert_post([

                'post_title'   => $username,
                'post_type'    => 'identity',
                'post_status'  => 'publish',
                'post_author'  => intval($folder->post_author),
            ]);

            if( !is_wp_error($identity_id) && $identity_id ) {
                
                update_post_meta($identity_id, 'lfm_folder', $folder->ID);

                update_post_meta($identity_id, 'lfm_password', $password);

                return $identity_id;
            }
        }

        return false;
    }
        

    public function get_storage_rest_passwords( $rest = null ) {
            
        $items = [];
            
        if( !empty($_REQUEST['uri']) ){
            
            $folder_id = intval($_REQUEST['uri']);

            $folder = get_post($folder_id);
               
            if( $this->parent->plan->user_has_layer( $folder ) ){

                $paged = !empty($_REQUEST['page']) ? intval($_REQUEST['page']) : 1;
                
                $per_page = 100;

                if( $passwords = get_posts([

                    'post_type'      => 'identity',
                    'posts_per_page' => $per_page,
                    //'paged'          => $paged,
                    'author'         => intval($folder->post_author),
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'meta_query'     => [
                        [
                            'key'     => 'lfm_folder',
                            'value'   => $folder->ID,
                            'compare' => '=',
                        ],
                        [
                            'key'     => 'lfm_password',
                            'value'   => '',
                            'compare' => '!=',
                        ],
                    ],
                ]) ){

                    foreach( $passwords as $password ){
                        
                        $items[]['password'] = $this->get_storage_password_item($password,$folder);
                    }
                }
                else{
                    
                    $items[]['password'] = '<div class="vault-passwords-empty">No login yet. Create one to share this vault.</div>';
                }
            }
        }
            
        return $items;
    }

    public function get_storage_password_item($password,$folder){
        
        $id = $password->ID;

        $fields = array(

            'Username' => $password->post_title,
            'Password' => get_post_meta($id,'lfm_password',true),
        );

        $link = apply_filters('ltple_share_storage_link',get_permalink($folder->ID),$folder);

        // text to send to the visitor

        $message = 'Link: ' . $link;

        $item = '<div class="vault-password">';

            foreach( $fields as $label => $value ){

                $field_id = 'vault_' . strtolower($label) . '_' . $id;

                $message .= PHP_EOL . $label . ': ' . $value;

                $item .= '<div class="vault-password-field">';

                    $item .= '<label for="' . $field_id . '">' . $label . '</label>';

                    $item .= '<div class="vault-password-value">';

                        $item .= '<input type="text" readonly value="' . esc_attr($value) . '" id="' . $field_id . '">';

                        $item .= '<button type="button" title="Copy" aria-label="Copy the ' . strtolower($label) . '" data-toggle="copy" data-id="#' . $field_id . '"><i class="fas fa-copy" aria-hidden="true"></i></button>';

                    $item .= '</div>';

                $item .= '</div>';
            }

            $item .= '<div class="vault-password-field vault-password-date">';

                $item .= '<label>Created</label>';

                $item .= '<div>' . esc_html(get_the_date('',$password)) . '</div>';

            $item .= '</div>';

            $item .= '<div class="vault-password-actions">';

                $item .= '<textarea hidden id="vault_login_' . $id . '">' . esc_textarea($message) . '</textarea>';

                $item .= '<button type="button" class="btn btn-sm btn-success" title="Copy the link, the username and the password" data-toggle="copy" data-id="#vault_login_' . $id . '">Copy login</button>';

                $item .= '<button type="button" class="btn btn-sm btn-danger" data-toggle="dialog" data-target="#quickRemovePassword' . $id . '">Remove</button>';

                $item .= '<div style="display:none;" id="quickRemovePassword' . $id . '" title="Remove login">';

                    $item .= '<div class="messageConsole" style="width:265px;">';

                        $item .= '<div class="alert alert-danger">The person using <b>' . esc_html($fields['Username']) . '</b> will no longer be able to log in to this vault.</div>';

                        $item .= '<div style="text-align:center;">';

                            $item .= '<a data-toggle="action" data-refresh="self" style="margin:10px;" class="btn btn-xs btn-danger" href="' . $this->parent->urls->edit . '?uri=' . $id . '&postAction=delete&confirmed">Remove login</a>';

                        $item .= '</div>';

                    $item .= '</div>';

                $item .= '</div>';

            $item .= '</div>';

        $item .= '</div>';

        return $item;
    }

	public function add_query_vars( $query_vars ){
		
		if( !in_array('media',$query_vars) ){
		
			$query_vars[] = 'media';
		}

		if( !in_array('path',$query_vars) ){
		
			$query_vars[] = 'path';
		}

		return $query_vars;	
	}
	
	public function is_media_query($query){
		
		if ( $query->get('post_type') == 'attachment' ) {
			
			return true;
		}
		
		return false;
	}
	
	public function search_media_where( $where, $query ) {
		
		if ( $query->is_search && $this->is_media_query($query) ) {

			global $wpdb;
			
			$search_term = $query->get('s');
			
			$like = '%' . $wpdb->esc_like( $search_term ) . '%';
			
			$where = 'AND (';
			 
				//search title
				
				$where .= "($wpdb->posts.post_title LIKE %s)";

				//search excerpt
				
				$where .= " OR ($wpdb->posts.post_excerpt LIKE %s)";
			 
				//search name
				
				$where .= " OR ($wpdb->posts.post_name LIKE %s)";
				
				//search att file
				
				$where .= " OR ($wpdb->postmeta.meta_key = '_wp_attached_file' AND $wpdb->postmeta.meta_value LIKE %s)";

				add_filter('posts_join', array($this,'search_media_join'),10,2);
				
			$where .= ')';
			
			$where = $wpdb->prepare($where,$like,$like,$like,$like);
		}
	 
		return $where;
	}
	
	public function search_media_join($join,$query){
		
		if( $this->is_media_query($query) && empty($join) ){
			
			global $wpdb;
		
			$join = "LEFT JOIN $wpdb->postmeta ON ($wpdb->postmeta.post_ID = $wpdb->posts.ID)";
		}
		
		return $join;
	}
	
	public function get_panel_url(){
		
		$this->slug = get_option( $this->parent->_base . 'mediaSlug' );
		
		// add rewrite rules

        add_rewrite_rule(
            
            $this->slug . '/([^/]+)(?:/(.*))?/?$',
            'index.php?pagename=' . $this->slug . '&media=$matches[1]&path=$matches[2]',
            'top'
        );
	}
	
	public function get_url_parameters(){

		// get media type
        
		if( !$this->type = get_query_var('media') ){
			
			$this->type = 'user-images';
		}

		if( !$this->path = get_query_var('path') ){

			$this->path = '';
		}

		// uploaded images turned off: the library opens on its first section

		if( $this->type == 'user-images' && !$this->show_uploaded_images() && $this->is_media_page() ){

			$query = !empty($_SERVER['QUERY_STRING']) ? '?' . wp_unslash($_SERVER['QUERY_STRING']) : '';

			wp_safe_redirect($this->get_library_url() . $query);
			exit;
		}
	}

	/**
	 * Uploaded images turned off in the Media settings are still listed by the image pickers
	 * (messages, image fields, editor), which open the library with output=widget&section=images
	 */

	public function show_uploaded_images(){

		if( $this->parent->settings->has_uploaded_images() ){

			return true;
		}

		$section = !empty($_GET['section']) && is_string($_GET['section']) ? sanitize_title($_GET['section']) : '';

		return $this->parent->inWidget && in_array($section,array('images','user-images'),true);
	}

	/**
	 * The SEO of the tabs of the media library, hard coded pages of one WordPress page (media/<type>/)
	 *
	 * type => title (of the document and the h1), description, private (the tabs of a user: never indexed).
	 * Add-ons give theirs with the ltple_media_seo_pages filter. A tab is indexed when it is open to the
	 * visitors (ltple_show_media_library), not private, in the default output and not a path of a vault.
	 */

	public function get_seo_pages(){

		return (array) apply_filters('ltple_media_seo_pages',array(

			'image-library' 	=> array(

				'title' 		=> 'Default Images',
				'description' 	=> 'Default images ready to use in your designs: pick one and add it to a template in the online editor.',
			),
			'user-images' 		=> array( 'title' => 'Uploaded Images', 'private' => true ),
			'external-images' 	=> array( 'title' => 'External Images', 'private' => true ),
			'user-payment-urls' => array( 'title' => 'Payment Links', 'private' => true ),
			'browse' 			=> array( 'title' => 'Vaults', 'private' => true ),
		));
	}

	public function get_tab_url( $type ){

		// the url of the media page is not set in every request (e.g. the sitemaps): from its slug then

		$base = !empty($this->parent->urls->media) ? $this->parent->urls->media : home_url('/' . trim((string) get_option($this->parent->_base . 'mediaSlug','media'),'/') . '/');

		return trailingslashit(trailingslashit($base) . $type);
	}

	public function is_public_tab( $type, $page = null ){

		if( is_null($page) ){

			$pages = $this->get_seo_pages();

			$page = isset($pages[$type]) ? $pages[$type] : array();
		}

		return empty($page['private']) && apply_filters('ltple_show_media_library',false,$type);
	}

	/**
	 * The SEO of the current tab: title, description, url, index
	 */

	public function get_seo( $type ){

		$pages = $this->get_seo_pages();

		$page = isset($pages[$type]) ? $pages[$type] : array();

		$output = isset($_GET['output']) ? sanitize_key($_GET['output']) : 'default';

		return array(

			'title' 		=> !empty($page['title']) ? $page['title'] : ucwords(str_replace(array('-','_'),' ',$type)),
			'description' 	=> !empty($page['description']) ? $page['description'] : '',
			'url' 			=> $this->get_tab_url($type),
			'index' 		=> $this->is_public_tab($type,$page) && !$this->parent->inWidget && $output === 'default' && empty($this->path) && get_query_var('media') !== '',
		);
	}

	public function is_media_page(){

		return !empty($this->slug) && !is_admin() && ( get_query_var('pagename') === $this->slug || is_page($this->slug) );
	}

	public function init_seo(){

		if( !$this->is_media_page() ){

			return;
		}

		$seo = $this->get_seo($this->type);

		$page_id = get_queried_object_id();

		add_filter('ltple_header_title',function($title) use($seo){

			return $seo['title'];

		},20,1);

		add_filter('ltple_header_description',function($description) use($seo){

			return $seo['description'] !== '' ? $seo['description'] : $description;

		},20,1);

		// og:url (the canonical of core is the request path, see the get_canonical_url filter of the site)

		add_filter('ltple_header_canonical_url',function($url) use($seo){

			return $seo['url'];

		},20,1);

		// the h1 of the page (the title of the WordPress page in the loop)

		add_filter('the_title',function($title,$id = 0) use($seo,$page_id){

			return ( $page_id && intval($id) === $page_id && in_the_loop() ) ? esc_html($seo['title']) : $title;

		},20,2);

		if( !$seo['index'] ){

			add_filter('wp_robots',function($robots){

				$robots['noindex'] = true;

				$robots['follow'] = true;

				unset($robots['max-image-preview']);

				return $robots;

			},99,1);

			return;
		}

		// a public tab: not an app screen (LTPLE_Client::is_noindex_request() keeps the other ones of the media library out)

		add_filter('ltple_is_noindex_request','__return_false',20);

		// the breadcrumbs and a CollectionPage in the JSON-LD of the theme

		add_filter('ltple_theme_breadcrumbs',function($crumbs) use($seo){

			$crumbs[] = array( $seo['title'], $seo['url'] );

			return $crumbs;

		},10,1);

		add_filter('ltple_theme_jsonld_graph',function($graph) use($seo){

			$home_url = home_url('/');

			$node = array(

				'@type' 	=> 'CollectionPage',
				'@id' 		=> $seo['url'] . '#webpage',
				'url' 		=> $seo['url'],
				'name' 		=> $seo['title'],
				'isPartOf' 	=> array( '@type' => 'WebSite', '@id' => $home_url . '#website', 'url' => $home_url, 'name' => get_bloginfo('name') ),
				'inLanguage'=> str_replace('_','-',get_locale()),
			);

			if( $seo['description'] !== '' ){

				$node['description'] = $seo['description'];
			}

			$graph[] = $node;

			return $graph;

		},10,1);
	}

	/**
	 * The public tabs of the media library in the sitemap of WordPress (wp-sitemap-medialibrary-1.xml)
	 */

	public function add_sitemap( $sitemaps ){

		if( !class_exists('WP_Sitemaps_Provider') ){

			return;
		}

		$urls = array();

		foreach( $this->get_seo_pages() as $type => $page ){

			if( $this->is_public_tab($type,$page) ){

				$urls[] = array( 'loc' => $this->get_tab_url($type) );
			}
		}

		if( empty($urls) ){

			return;
		}

		$sitemaps->registry->add_provider('medialibrary',new class($urls) extends WP_Sitemaps_Provider {

			private $urls;

			public function __construct( $urls ){

				$this->name 		= 'medialibrary';

				$this->object_type 	= 'medialibrary';

				$this->urls 		= $urls;
			}

			public function get_url_list( $page_num, $object_subtype = '' ){

				return $page_num == 1 ? $this->urls : array();
			}

			public function get_max_num_pages( $object_subtype = '' ){

				return 1;
			}
		});
	}

	public function get_style(){
		
		// vertical tab styling

		$style = '.pgheadertitle{display:none;}.tabs-left,.tabs-right{border-bottom:none;padding-top:2px}.tabs-left{border-right:0px solid #ddd}.tabs-right{border-left:0px solid #ddd}.tabs-left>li,.tabs-right>li{float:none;margin-bottom:2px}.tabs-left>li{margin-right:-1px}.tabs-right>li{margin-left:-1px}.tabs-left>li.active>a,.tabs-left>li.active>a:focus,.tabs-left>li.active>a:hover{border-left: 5px solid #F86D18;border-top:0;border-right:0;border-bottom:0; }.tabs-right>li.active>a,.tabs-right>li.active>a:focus,.tabs-right>li.active>a:hover{border-bottom:0px solid #ddd;border-left-color:transparent}.tabs-left>li>a{border-radius:4px 0 0 4px;margin-right:0;display:block}.tabs-right>li>a{border-radius:0 4px 4px 0;margin-right:0}.sideways{margin-top:50px;border:none;position:relative}.sideways>li{height:20px;width:120px;margin-bottom:100px}.sideways>li>a{border-bottom:0px solid #ddd;border-right-color:transparent;text-align:center;border-radius:4px 4px 0 0}.sideways>li.active>a,.sideways>li.active>a:focus,.sideways>li.active>a:hover{border-bottom-color:transparent;border-right-color:#ddd;border-left-color:#ddd}.sideways.tabs-left{left:-50px}.sideways.tabs-right{right:-50px}.sideways.tabs-right>li{-webkit-transform:rotate(90deg);-moz-transform:rotate(90deg);-ms-transform:rotate(90deg);-o-transform:rotate(90deg);transform:rotate(90deg)}.sideways.tabs-left>li{-webkit-transform:rotate(-90deg);-moz-transform:rotate(-90deg);-ms-transform:rotate(-90deg);-o-transform:rotate(-90deg);transform:rotate(-90deg)}';
		
		$style .= 'span.htitle, .captionicons, .colorarea, .mainthemebgcolor, .dropdown-menu>li>a:hover, .dropdown-menu>li>a:focus, .dropdown-menu>.active>a:hover, .dropdown-menu>.active>a:focus, .icon-box-top i:hover, .grey-box-icon:hover .fontawesome-icon.circle-white, .grey-box-icon.active .fontawesome-icon.circle-white, .active i.fontawesome-icon, .widget_tag_cloud a, .tagcloud a, #back-top a:hover span, .add-on, #commentform input#submit, .featured .wow-pricing-per, .featured .wow-pricing-cost, .featured .wow-pricing-button .wow-button, .buttoncolor, ul.social-icons li, #skill i, .btn-primary, .pagination .current, .ui-tabs-active, .totop, .totop:hover, .btn-primary:hover, .btn-primary:focus, .btn-primary:active, .btn-primary.active, .open .dropdown-toggle.btn-primary {background-color: #F86D18;border: 1px solid #FF5722;}';
	
		$style .= '
			
			.fixed-table-body{
				
				background-color:#142635!important;
			}			
			
			.table {
				
				float:left!important;
			}
			.table {
				
				width:100%!important;
			}
			
			#previewContainer {
				
				height: 100vh;
				overflow-y: scroll;
				overflow-x: hidden;
				display:none;
				float:right;
				text-align: center;
			}
			
			@media (min-width: 768px) {
				
				.table {
					
					width:60%!important;
				}
				
				#previewContainer {
					
					display:inline-block;
					width:40%;
				}
			}
			

			.table td {
			
				padding: 4px!important;
			}

			.table .panel {
			
				cursor: pointer!important;
			}
			
			.table .panel.selectedItem {
				
				outline: 1px solid rgb(86, 180, 239)!important;
				box-shadow: 0px 1px 3px rgba(0, 0, 0, 0.05) inset, 0px 0px 7px rgba(82, 168, 236, 0.6)!important;
			}
			
			/* dialog of the uploader */
			
			.uppy-Root .uppy-Dashboard-browse {
				
				color: ' . ( !empty($this->parent->settings->mainColor) ? $this->parent->settings->mainColor : '#1269cf' ) . ';
			}
			
			.uppy-Dashboard--modal {
				
				z-index: 1056;
			}
			
			#previewWrapper {
				
				margin: 10px;
			}
			
			.media-preview {

				display:none!important;
			}

			#previewInfo {

				display:none;
				text-align:left;
				padding:15px;
				background:#fff;
				color:#333;
				font-size:14px;
				line-height:1.5;
				border-radius:4px;
				box-shadow:0 1px 3px rgba(0,0,0,0.3);
			}

			#previewInfo h1, #previewInfo h2, #previewInfo h3, #previewInfo h4, #previewInfo b {

				color:#222;
			}

			#previewInfo td {

				padding:4px 8px 4px 0;
				color:#333;
			}

			#previewToolbar{
				
				position: absolute;
				bottom: 0;
				width: 100%;
				color: #eee;
				text-align: left;
				padding: 10px;
				background: #142635d9;
			}
			
			#previewContainer img {

				width: auto;
				background-repeat: repeat;
				background-image: url("data:image/jpeg;base64,/9j/4AAQSkZJRgABAQED6APoAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/2wBDAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAARCAAQABADAREAAhEBAxEB/8QAFgABAQEAAAAAAAAAAAAAAAAACQAK/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/EABQBAQAAAAAAAAAAAAAAAAAAAAD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwDfwA/wQEAB/9k=");
			}
		';
		
		return $style;
	}
	
	public function get_script(){
		
		$script = ';(function($){
            
            function dispatch_event(name,detail){
                
                const event = new CustomEvent(name,{
                    
                    detail: detail
                });
                
                window.dispatchEvent(event);
            }
            
			function set_image_preview($previewItem){
				
				if( typeof $previewItem == typeof undefined ){
					
					$previewItem = $(".table .panel:first");
					
					if( !$previewItem.length ) return;
				}
				
				if( typeof $previewItem != typeof undefined ){

					// items that are not images (e.g. repositories) carry the content of their preview in a hidden .media-preview

					var previewHtml = $previewItem.find(".media-preview").first().html();

					var previewSrc = $previewItem.contents().find("img").attr("data-image");

					$(".selectedItem").removeClass("selectedItem");

					$previewItem.addClass("selectedItem");

					if( $("#previewContainer").length == 0 ){

						var html = "<div id=\"previewContainer\">";

							html += "<div id=\"previewWrapper\">";

								html += "<img id=\"previewImg\" />";

								html += "<div id=\"previewInfo\"></div>";

							html += "</div>";

						html += "</div>";

						$(html).insertAfter(".table");
					}

					$("#previewContainer").attr("data-selector",$previewItem.parent().closest("[id]").attr("id"));

					if( typeof previewHtml != typeof undefined ){

						$("#previewImg").attr("src","").hide();

						$("#previewInfo").html(previewHtml).show();
					}
					else{

						$("#previewInfo").empty().hide();

						$("#previewImg").attr("src","").attr("src",previewSrc).show();
					}
				}
				else if( $("#previewContainer").length > 0 ){

					var previewSelector = $("#previewContainer").attr("data-selector");

					$(".selectedItem").removeClass("selectedItem");

					$("#" + previewSelector + " .panel").first().addClass("selectedItem");
				}
			}
			
			function set_table_media(){';
				
				if( $this->parent->inWidget && $this->parent->modalId ){
				
					// TODO make this implementation global removing dialogs & modals from client-ui
				
					$script .= 'if ( window.self !== window.top ) {
							
						$(".table .insert_media").off();
						
						$(".table .insert_media").on("click",function(){
							
							var modalIframe = $( "#' . $this->parent->modalId . '", window.parent.document);
							
							if( modalIframe.length > 0 ){
								
								modalIframe.hide();
								
								if( typeof modalIframe.attr("data-callback") != typeof undefined ){
									
									var args = {};
									
									$(modalIframe).each(function() {
										
										$.each(this.attributes, function() {

											if( this.name.startsWith("data-") ) {
												
												args[this.name.substring(5)] = this.value;
											}
										});
									});
									
									var callback = modalIframe.attr("data-callback");
									
									window.parent.editorCallbacks[callback]($(this).attr("data-src"),args);
								}
							}
						});
							
					}' . PHP_EOL;
				}
				
				$script .= 'dispatch_event("ltple.set.links");' . PHP_EOL;
				
			$script .= '
			
			}
			
			$(document).ready(function(){
		
				$("#saveImageForm button").click(function() {
					
					$(this).attr("disabled","disabled").empty();
					
					$(this).append( \'<svg style="height:4px;margin-bottom:2px;" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 53 12" enable-background="new 0 0 0 0" xml:space="preserve"><circle fill="#EEEEEE" stroke="none" cx="6" cy="6" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.1"></animate></circle><circle fill="#EEEEEE" stroke="none" cx="26" cy="6" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.2"></animate></circle><circle fill="#EEEEEE" stroke="none" cx="46" cy="6" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.3"></animate></circle></svg>\');
					
					this.closest("form").submit();
				});
				
				$("#connectNewApp button").click(function() {
					
					this.closest("form").submit();
				});
				
				$("#importAppImages button").click(function() {
					
					this.closest("form").submit();
				});
		
				$(".table").on("load-success.bs.table", function(e) {
					
					set_table_media();
					set_image_preview();
					
					$(".table .panel").on("click",function(){
						
						set_image_preview($(this));
					});
				});
				
				$(".table").on("page-change.bs.table", function(e) {
					
					set_table_media();
					set_image_preview();
					
					$(".table .panel").on("click",function(){
						
						set_image_preview($(this));
					});
				});
				
				$(".table").on("refresh.bs.table", function(e) {
					
					// added again with the new items, if any
					
					$("#previewContainer").remove();
				});
			});	
		
		})(jQuery);' . PHP_EOL;
		
		return $script;
	}
	
	/**
	 * Dialog to upload images, with Uppy from the file manager. It is loaded on the first click
	 */
	public function get_upload_script(){
		
		return <<<'JS'
;(function($){
	
	var uppy = null;
	
	function load_uploader(assets){
		
		var style = $('<link rel="stylesheet">').attr('href',assets + 'css/uppy.css').appendTo('head');
		
		return new Promise(function(resolve,reject){
			
			var script = document.createElement('script');
			
			script.src = assets + 'js/uppy.min.js';
			
			script.onload = resolve;
			
			script.onerror = function(){
				
				style.remove();
				
				reject();
			};
			
			document.head.appendChild(script);
		});
	}
	
	function is_success(response){
		
		try{ return !!JSON.parse(response).success; } catch(e){ return false; }
	}
	
	function get_uploader(settings){
		
		var uploader = new Uppy.Uppy({
			
			autoProceed : true,
			restrictions : {
				
				maxFileSize : settings.max_size || null,
				allowedFileTypes : settings.types.map(function(type){ return '.' + type; })
			}
			
		}).use(Uppy.Dashboard,{
			
			closeModalOnClickOutside : true,
			animateOpenClose : false,
			proudlyDisplayPoweredByUppy : false,
			showProgressDetails : true,
			locale : {
				
				strings : {
					
					dropPasteFiles : 'Drop images here or %{browseFiles}',
					browseFiles : 'select them'
				}
			}
		});
		
		if( settings.protocol === 's3-multipart' ){
			
			uploader.use(Uppy.AwsS3Multipart,{ companionUrl : settings.endpoint });
		}
		else{
			
			uploader.use(Uppy.XHRUpload,{
				
				endpoint : settings.endpoint,
				validateStatus : function(status,response){ return is_success(response); },
				getResponseError : function(response){
					
					try{ return new Error(JSON.parse(response).error); } catch(e){ return new Error('Upload failed'); }
				}
			});
		}
		
		uploader.on('complete',function(result){
			
			if( !result.successful.length ) return;
			
			$('.table').bootstrapTable('refresh');
			
			// the errors stay in the dialog
			
			if( !result.failed.length ){
				
				var dashboard = uploader.getPlugin('Dashboard');
				
				if( dashboard.isModalOpen() ) dashboard.closeModal();
				
				uploader.cancelAll();
			}
		
		}).on('dashboard:modal-closed',function(){
			
			// an upload in progress goes on
			
			var in_progress = uploader.getFiles().some(function(file){
				
				return file.progress && file.progress.uploadStarted && !file.progress.uploadComplete && !file.error;
			});
			
			if( !in_progress ) uploader.cancelAll();
		});
		
		return uploader;
	}
	
	function open_uploader(settings){
		
		uppy = uppy || get_uploader(settings);
		
		// in the folder of the filter
		
		var folder = decodeURIComponent($('#media-folder').val() || '');
		
		uppy.setMeta({ dir : folder });
		
		var note = settings.types.join(', ').toUpperCase();
		
		if( settings.max_size ) note += ' up to ' + Math.round(settings.max_size / 100000) / 10 + ' MB';
		
		if( folder ) note += ', in the folder ' + folder;
		
		uppy.getPlugin('Dashboard').setOptions({ note : note });
		
		uppy.getPlugin('Dashboard').openModal();
	}
	
	$(document).on('click','[data-uploader]',function(){
		
		var $button = $(this), settings = $button.data('uploader');
		
		if( window.Uppy ){
			
			open_uploader(settings);
			
			return;
		}
		
		$button.prop('disabled',true);
		
		load_uploader(settings.assets).then(function(){
			
			open_uploader(settings);
		
		}).catch(function(){
			
			alert('The uploader could not be loaded, please try again.');
		
		}).then(function(){
			
			$button.prop('disabled',false);
		});
	});

})(jQuery);
JS;
	}
	
	public function enqueue_styles () {
		
		if( strpos($this->parent->urls->current, $this->parent->urls->media ) === 0 ){
			
			wp_register_style( $this->parent->_token . '-media', false, array());
			wp_enqueue_style( $this->parent->_token . '-media' );
		
			wp_add_inline_style( $this->parent->_token . '-media', $this->get_style());
		}
	}
	
	public function enqueue_scripts () {
		
		if( strpos($this->parent->urls->current, $this->parent->urls->media ) === 0 ){
			
			wp_register_script( $this->parent->_token . '-media', '', array( 'jquery' ) );
			wp_enqueue_script( $this->parent->_token . '-media' );
		
			wp_add_inline_script( $this->parent->_token . '-media', $this->get_script());
			
			wp_add_inline_script( $this->parent->_token . '-media', $this->get_upload_script());
		}
	}
	
	public function render_media_library(){
		
		ob_start();
		
		do_action('ltple_before_media');
		
		if( apply_filters('ltple_show_media_library',false,$this->type) || $this->parent->user->loggedin ){
            
            $iframe_src = false;

            if( $this->type == 'user-images' && !$this->parent->inWidget ){
                
                $iframe_src = $this->get_browser_url($this->parent->user->ID);
            }
            elseif( $this->type == 'browse' && !empty($this->path) ){
                
                $parts = explode('/', trim($this->path, '/'));

                $folder_slug = array_shift($parts);

                $folder_path = !empty($parts) ? implode('/', $parts) : '';

                $folders = get_posts([

                    'post_type'      => 'folder',
                    'name'           => $folder_slug,
                    'author'         => $this->parent->user->ID,
                    'posts_per_page' => 1,
                    'post_status'    => 'publish',
                ]);
                
                $folder = !empty($folders) ? $folders[0] : null;

                if( !empty($folder) ){
                    
                    $iframe_src = $this->get_browser_url($this->parent->user->ID,$folder->ID);
                }
            }
            elseif( $this->parent->user->loggedin && $folder_id = intval(apply_filters('ltple_media_tab_folder',0,$this->type)) ){
                
                // a tab of an add-on opening a folder of the user in the file manager, on the subfolder of the url (?subfolder)
                
                $folder_path = (string) apply_filters('ltple_media_tab_folder_path',$this->get_query_folder_path(),$folder_id,$this->type);
                
                $iframe_src = $this->get_browser_url($this->parent->user->ID,$folder_id,$folder_path);
            }

            if( !empty($iframe_src) ){

                echo'<iframe data-src="'.$iframe_src.'" style="' . esc_attr($this->parent->dashboard->get_nav_style()) . 'background-color:color-mix(in srgb, var(--nav-background) 70%, black);border:0;width:100%;height:calc(100vh - 50px);position:absolute;top:50px;bottom:0;right:0;left:0;background-image:url('.$this->parent->assets_url . '/images/loader.svg);background-position:center center;background-repeat:no-repeat;"></iframe>';
            }   
            else{
           
                include($this->parent->views . '/navbar.php');
            
                include($this->parent->views . '/media.php');

                do_action('ltple_media');
            }
		}
		else{
			
			echo $this->parent->login->get_form();
		}
		
		return ob_get_clean();
	}
    
    /**
     * The subfolder in the url of a tab, as in the file manager: the first argument without a value
     * (media/vector-exports/?12-title), '' without
     */
     
    public function get_query_folder_path(){
        
        $query = !empty($_SERVER['QUERY_STRING']) ? (string) wp_unslash($_SERVER['QUERY_STRING']) : '';
        
        $path = explode('&',$query)[0];
        
        if( $path === '' || strpos($path,'=') !== false ){
            
            return '';
        }
        
        $path = trim(wp_check_invalid_utf8(rawurldecode($path)),'/');
        
        // inside the folder only
        
        if( preg_match('/[\x00-\x1f\\\\]/',$path) || array_intersect(explode('/',$path),array('','.','..')) ){
            
            return '';
        }
        
        return $path;
    }
    
    public function get_browser_url($user, $folder_id = 0, $folder_path = '') {
        
        if( is_numeric($user) ){
        
            $user = get_user_by('id',$user);
        }
        
        if( !empty($user->ID) ){
            
            if( empty($folder_id) ){
                
                $folder_id = $this->get_media_library_id($user);
            }

            if( !empty($folder_id) ){
                
                if( $url = get_permalink($folder_id) ){
                    
                    $args = array(

                        'no_cache'  => 'true',
                        '_'         => time(),

                    );
                    
                    if( $folder_path !== '' && strpos($url,'?') === false ){
                        
                        // the file manager reads the subfolder in the first argument, without a value
                        
                        return $url . '?' . implode('/',array_map('rawurlencode',explode('/',$folder_path))) . '&' . http_build_query($args);
                    }
                    
                    return add_query_arg($args,$url);
                }
            }
        }
        
        return false;
    }

    public function get_media_library_id($user){
        
        if( is_numeric($user) ){

            $user = get_user_by('id',$user);
        }

        if( !empty($user->ID) ){
            
            $folder_id = (int) get_user_meta($user->ID,'lfm_default_id', true);
            
            if( !empty($folder_id) ){
                
                $folder = get_post($folder_id);
            }
            
            if( empty($folder->ID) ){
                
                if( $args = $this->remote_get_media_info($user->user_email) ){
                    
                    if( $folder_id = $this->create_user_folder($user,'Media Library',$args,false) ){
                    
                        update_user_meta($user->ID,'lfm_default_id',$folder_id);
                    }
                }
            }

            return $folder_id;
        }
    }

    public function create_user_folder($user,$folder,$args,$is_private){
        
        $folder_id = null;

        if( is_numeric($user) ){

            $user = get_user_by('id',$user);
        }

        if( !empty($user->ID) ){
            
            $key = md5($user->user_email);

            if( is_string($folder) ){

                $folder_id = wp_insert_post(array(
                
                    'post_title'  => $folder,
                    'post_name'   => apply_filters('ltple_create_folder_slug',$folder),
                    'post_status' => 'publish',
                    'post_type'   => 'folder',
                    'post_author' => $user->ID,
                ));
            }
            elseif(

                !empty($folder->ID) && 
                !empty($folder->post_author) &&
                intval($folder->post_author) == $user->ID
            ){

                $folder_id = $folder->ID;
            }

            if( !empty($folder_id) && !is_wp_error($folder_id) ){
                
                $path = ( $is_private ? 'private/' : '' ) . $key . '/' . $folder_id;
                
                $access = $is_private ? 'password' : 'owner';

                update_post_meta($folder_id, 'lfm_path',$path);
                update_post_meta($folder_id, 'lfm_access', $access);
                
                if( !empty($args['domain']) ){
                
                    update_post_meta($folder_id, 'lfm_domain', sanitize_text_field($args['domain']));
                }
                
                if( !empty($args['bucket']) && !empty($args['region']) ){
                
                    update_post_meta($folder_id, 'sfm_bucket', sanitize_text_field($args['bucket']));
                    update_post_meta($folder_id, 'sfm_region', sanitize_title($args['region']));
                }
            }
        }

        return $folder_id;
    }
    
    public function remote_get_media_info($user_email=''){
		
		if( !empty($user_email) && !is_plugin_active( 'live-template-editor-server/live-template-editor-server.php' ) ){
			
			$api_url = $this->parent->server->url . '/' . rest_get_url_prefix() . '/ltple-subscription/v1/media?_=' . time();
			
			$api_url .= '&user=' . $this->parent->ltple_encrypt_uri($user_email);

			$response = wp_remote_get( $api_url, array(
				
				'timeout'   => 10,
				'headers' 	=> array(
					
					'X-Forwarded-Server' => $_SERVER['HTTP_HOST']
				)
			));
			
			if( is_array($response) && !empty($response['body']) ){
				
				$body = json_decode($response['body'],true);
				
				if( !empty($body['data']) ){
					
					$data = $this->parent->ltple_decrypt_str($body['data']);
					
					if( !empty($data) ){
						
						$info = json_decode($data,true);
						
						if( is_array($info) ){
							
							// no default domain on the distribution: the server sends the id of the user alone (3.)
							
							if( !empty($info['bucket']) && ( empty($info['domain']) || substr($info['domain'],-1) === '.' ) ){
								
								$info['domain'] = (string) get_option('lfm_cf_cdn_domain','');
							}
							
							return $info;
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
	 * Link of the media library in the dashboard: the uploaded images come from the file manager plugin,
	 * without it or when they are turned off the library opens on its first section, same order as its sidebar
	 */
	
	public function get_library_url(){
		
		$slug = 'image-library';
		
		if( class_exists('LFM') && $this->parent->settings->has_uploaded_images() ){
			
			$slug = 'user-images';
		}
		else{
			
			foreach( $this->get_external_providers() as $app ){
				
				if( $app->slug != 'url' && in_array('images',$app->types) ){
					
					$slug = 'external-images';
					
					break;
				}
			}
			
			// the sections of the add-ons come before the images
			
			$slug = apply_filters('ltple_media_library_type',$slug);
		}
		
		return $this->parent->urls->media . $slug . '/';
	}
	
	public function get_external_providers(){
						
		$apps = [];				

		$item = new stdClass();
		$item->name 	= 'Urls';
		$item->slug 	= 'url';
		$item->types 	= ['images'];
		$item->pro 		= false;
		
		$apps[] = $item;

		if( !empty($this->parent->apps->list) ){
			
			$apps = array_merge($apps,$this->parent->apps->list);
		}

		return $apps;		
	}
	
	public function get_image_counts(){
		
		global $wpdb;
		
		$post_types = array(
			
			'default-image',
			'user-image',
		);
		
		$where = '';
		$where .= ' AND ' .$wpdb->posts . ".post_type IN('".implode("','",$post_types)."')";
		//$where .= ' AND ' .$wpdb->posts . ".post_status IN ('publish','closed')";
		
		// sql
		
		$sql  = ' SELECT SQL_CALC_FOUND_ROWS COUNT(ID) as count, post_type';
		$sql .= ' FROM ' . $wpdb->posts;
		$sql .= ' WHERE 1=1 ' . $where;
		$sql .= ' GROUP BY post_type';
		
		$counts = array();
		
		if( $results = $wpdb->get_results($sql) ){
			
			foreach( $results as $result ){
				
				$counts[$result->post_type] = intval($result->count);
			}
		}
		
		return $counts;
	}
	
	public function get_default_images($rest = NULL){
		
		$default_images = [];
		
		$slug = 'image-library';
		
		$args =  array( 
		
			'post_type' 		=> 'default-image',
			'posts_per_page' 	=> $this->per_page,
			'paged'				=> ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : ( !empty($_GET['page']) ? intval($_GET['page']) : 1 ),		
		);
		
		if( !empty($_GET['s']) ){
			
			$args['s'] = sanitize_text_field($_GET['s']);
		}
		
		if( !empty($_GET['filter']) ){
			
			parse_str($_GET['filter'],$filter);
			
			if(!empty($filter['image-type'])){
				
				$args['tax_query'] = array(
					
					'relation' => 'AND',
				);
				
				foreach( $filter as $taxonomy => $terms ){
					
					$args['tax_query'][] = array(
					
						'taxonomy' 	=> $taxonomy,
						'field' 	=> 'slug',
						'terms' 	=> $terms,
					);
				}
			}
		}
		
		$q = new WP_Query($args);

		while ( $q->have_posts() ) : $q->the_post(); 
			
			global $post;

			$image_type = wp_get_object_terms($post->ID,'image-type');
			
			$image_type = isset( $image_type[0]->slug ) ? $image_type[0]->slug : '';
			
			$item = array(
				
				'item' => $this->get_image_item($post,$slug),
				'type' => $image_type,
			);
				
			$default_images[] = $item;

		endwhile; wp_reset_query();	
		
		return $default_images;
	}

	/**
	 * Images listed in the media library
	 */
	public function get_library_types(){
		
		return array('jpg','jpeg','png','gif','webp','bmp');
	}
	
	/**
	 * Settings of the uploader of the file manager for the media library of the current user,
	 * the same as the ones of Local_File_Manager::init_conf(). Returns false without file manager
	 */
	public function get_uploader_settings(){
		
		$user = $this->parent->user;
		
		if( empty($user->ID) || !class_exists('LFM') || !function_exists('local_file_manager') ){
			
			return false;
		}
		
		$folder = get_post( (int) $this->get_media_library_id($user->ID) );
		
		if( empty($folder->ID) || $folder->post_type != 'folder' || intval($folder->post_author) != $user->ID ){
			
			return false;
		}
		
		$user = get_user_by('id',$user->ID);
		
		// only the images displayed in the list
		
		$types = array_intersect(apply_filters('lfm_upload_allowed_file_types',array('jpeg','jpg','png','gif','bmp','svg'),$user,$folder),$this->get_library_types());
		
		$protocol = apply_filters('lfm_upload_protocol','http');
		
		$sizes = array( apply_filters('lfm_upload_max_filesize',8,$user) * 1000000 );
		
		if( $protocol == 'http' ){
			
			$sizes[] = wp_max_upload_size();
		}
		
		$sizes = array_filter($sizes);
		
		return array(
		
			'assets' 	=> parse_url(local_file_manager()->assets_url,PHP_URL_PATH),
			'endpoint' 	=> '/' . rest_get_url_prefix() . '/local-file-manager/v1/' . $folder->ID . '/upload',
			'protocol' 	=> $protocol,
			'types' 	=> array_values($types),
			'max_size' 	=> !empty($sizes) ? (int) min($sizes) : 0,
		);
	}
	
	/**
	 * Folders at the root of the media library of a user
	 */
	public function get_library_folders($user_id){
		
		$folders = [];
		
		$folder_id = class_exists('LFM') ? (int) get_user_meta($user_id,'lfm_default_id',true) : 0;
		
		if( $folder_id > 0 ){
			
			$folder = $this->get_folder_info($folder_id);
			
			if( !empty($folder['path']) ){
				
				foreach( (array) LFM::glob(trailingslashit($folder['root'] . $folder['path']) . '*',true) as $dir ){
					
					$name = LFM::basename($dir);
					
					// reserved by the file manager
					
					if( $name !== '' && strpos($name,'_files') !== 0 ){
						
						$folders[] = $name;
					}
				}
				
				natcasesort($folders);
			}
		}
		
		return array_values($folders);
	}
	
	/**
	 * Folder selected in the filter of the uploaded images, encoded in the form
	 */
	public function get_filtered_folder(){
		
		if( empty($_GET['filter']) || !is_string($_GET['filter']) ){
			
			return '';
		}
		
		parse_str(wp_unslash($_GET['filter']),$filter);
		
		$folder = !empty($filter['media-folder']) && is_string($filter['media-folder']) ? rawurldecode($filter['media-folder']) : '';
		
		// name of a folder, never a path out of the library
		
		return preg_match('#[/\\\\\x00*?]|^\.+$#',$folder) ? '' : $folder;
	}
	
	public function get_uploaded_images($rest = NULL){
            
        // Get user images
        $user_images = [];
        $user_id = $this->parent->user->ID;
        
        if ( $user_id > 0 ) {
            
            $page = get_query_var('paged') ? get_query_var('paged') : ( !empty($_GET['page']) ? intval($_GET['page']) : 1 );

            $per_page = !empty($this->per_page) ? intval($this->per_page) : 20;
                
            $search = !empty($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
                    
            if ( class_exists('LFM') ) {
                
                $folder_id = (int) get_user_meta($user_id, 'lfm_default_id', true);
                
                $folder = $this->get_folder_info($folder_id);
                
                $path = trailingslashit($folder['root'] . $folder['path']); 

                $subfolder = $this->get_filtered_folder();
                
                $files = (array) LFM::glob($path . ( $subfolder !== '' ? $subfolder . '/' : '' ) . '*',false,'date_desc');
                
                if( $subfolder === '' && !LFM::has_proto($path) ){
                    
                    // local files are not listed recursively
                    
                    foreach( $this->get_library_folders($user_id) as $name ){
                        
                        $files = array_merge($files,(array) LFM::glob($path . $name . '/*',false,'date_desc'));
                    }
                }

                $types = $this->get_library_types();
                
                $images = array_filter($files, function($file) use ($types) {
                    
                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    
                    return in_array($ext, $types);
                });

                if ( !empty($search) ) {
                    
                    $images = array_filter($images, function($file) use ($search) {
                        
                        return stripos(basename($file), $search) !== false;
                    });
                }

                // Pagination setup
                
                $total    = count($images);
                $offset   = ($page - 1) * $per_page;
                
                $files = array_slice($images,$offset,$per_page);
                
                foreach( $files as $file_path ){
                    
                    $relpath = substr($file_path,strlen($path));
                    
                    $image_url = LFM_File::get_url_path($file_path,$folder_id,false);
                    
                    $thumb_url = $this->parent->urls->api . 'local-file-manager/v1/'.$folder_id.'/file/?file='.urlencode($relpath).'&resize=320';
                    
                    $image = (object) array(
                    
                        'ID'    => 0,
                        'url'   => $image_url,
                        'thumb' => $thumb_url,
                    );
                    
                    $user_images[]['item'] = $this->get_image_item($image,'file-manager');
                }
            } 
            else {
                
                $args = array(
                    'post_type'       => 'attachment',
                    'post_mime_type'  => 'image',
                    'post_status'     => 'inherit',
                    'posts_per_page'  => $per_page,
                    'paged'           => $page,
                    'author'          => $user_id,
                );
                
                if ( !empty($search) ) {
                    
                    $args['s'] = $search;
                }
                
                $meta_key = $this->parent->_base . 'upload_source';
                $slug = 'user-images';
                $source = 'upload';
                
                $args['meta_query'] = array(
                    'relation' => 'OR',
                    array(
                        'key' 		=> $meta_key,
                        'value' 	=> $source,
                        'compare' 	=> '='
                    ),
                    array(
                        'key' 		=> $meta_key,
                        'compare' 	=> 'NOT EXISTS'
                    ),
                );

                $query_images = new WP_Query( $args );
                
                foreach ( $query_images->posts as $image ) {
                    
                    if ( $image->post_mime_type != 'image/vnd.adobe.photoshop' ) {
                        
                        $user_images[]['item'] = $this->get_image_item($image, $slug);
                    }
                }
            }
        }

        return $user_images;
    }

	
	public function get_external_images($rest = NULL){
		
		//get user images
		
		$user_images = [];
		
		$user_id = $this->parent->user->ID;
		
		$slug = 'external-images';
		
		if( $user_id  > 0 ){
			
			//-------------------get images from apps------------------------
			
			$args =  array(
			
				'post_type' 		=> 'user-image', 
				'posts_per_page' 	=> $this->per_page,
				'paged'				=> ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : ( !empty($_GET['page']) ? intval($_GET['page']) : 1 ),
				'author' 			=> $user_id,
			);
				
			if( !empty($_GET['s']) ){
				
				$args['s'] = sanitize_text_field($_GET['s']);
			}

			$q = new WP_Query($args);
			
			while ( $q->have_posts() ) : $q->the_post(); 
				
				global $post;

				$item = array(
					
					'item' => $this->get_image_item($post,$slug),
				);
				
				$user_images[]= $item;
				
			endwhile; wp_reset_query();					
		}

		return $user_images;
	}	
	
	public function get_image_item($image,$slug){
		
		$thumb_url = false;
		
        if( $slug == 'file-manager' ){
			
			$image_url = $image->url;
            
            $thumb_url = $image->thumb;
		}
		elseif( $slug == 'user-images' ){
			
			if( $src = wp_get_attachment_image_src($image->ID,'medium')){
				
				$thumb_url = $src[0];
			}
			
			$image_url = wp_get_attachment_url( $image->ID );
		}
		elseif( $slug == 'image-library' ){
			
			$image_url = $image->post_content;
		}
		else{
			
			$image_url = $image->post_content;
		}

		//get item
		
		$item='';
		
		$item.='<div class="' . implode( ' ', get_post_class("",$image->ID) ) . '" id="post-' . $image->ID . '">';
			
			$item.='<div class="panel panel-default">';
				
				if(!$this->parent->inWidget ){
					
					if( $slug != 'image-library' ){
					
						$item.='<a data-toggle="action" data-refresh="self" class="btn-xs btn-danger" href="' . $this->parent->urls->media . $slug . '/?'.( $slug == 'user-images' ? 'att' : 'uri' ).'=' . $image->ID . '&imgAction=delete" style="padding: 0px 5px;position: absolute;top: 12px;right: 12px;font-weight: bold;">x</a>';
					}
				}						
				
				$item.='<div class="media_wrapper">';
				
					$item.= '<img loading="lazy" class="lazy" data-original="' . ( !empty($thumb_url) ? $thumb_url : $image_url ) . '" data-image="' . $image_url . '" />';
				
				$item.='</div>'; //thumb_wrapper						
				
				if($this->parent->inWidget){
					
					$item.='<div class="panel-body" style="padding:10px">';
						
						$item.='<div class="text-right">';

							$item.='<button class="btn-sm btn-primary insert_media" data-src="' . $image_url . '">Insert</button>';

						$item.='</div>';							
						
					$item.='</div>'; //panel-body
				}
				else{
					
					$item.='<div class="panel-body" style="padding:10px 0 10px 10px;">';
						
						$item.='<div class="pull-left" style="width: calc(100% - 40px) !important;">';

							$item.='<input style="width:100%;padding:4px;background:#fbfbfb;" type="text" value="' . $image_url . '" disabled="disabled" />';

						$item.='</div>';
						
						$item.='<div class="pull-right" style="padding:3px 0px;width:40px;text-align:center;">';
							
							$item.='<div class="dropup">';
							
								$item.='<button class="glyphicon glyphicon-option-vertical dropdown-toggle" style="border:none;background:transparent;padding:5px;border-radius:30px;" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="true" aria-hidden="true"></button>';

								$item.='<ul class="dropdown-menu dropdown-menu-right" style="background:#fff;">';
									
									$item.='<li style="position:relative;">';
										
										$item.='<a class="open-url" href="#open-url" data-target="'.$image_url.'"><span class="glyphicon glyphicon-open pull-right" aria-hidden="true"></span> New Tab</a>';
										
									$item.='</li>';
									
									if( $this->parent->settings->is_enabled('image_editor') ){

										$item.='<li style="position:relative;">';
										
											$item.='<a href="' . $this->parent->urls->edit . '?uri=' . $image->ID . '&quick"><span class="glyphicon glyphicon-pencil pull-right" aria-hidden="true"></span> Image Editor</a>';
										
										$item.='</li>';
									}
									
									$item.='<li style="position:relative;">';
										
										$item.='<a class="copy-url" href="#copy-url" data-target="'.$image_url.'"><span class="glyphicon glyphicon-copy pull-right" aria-hidden="true"></span> Copy URL</a>';
										
									$item.='</li>';
									
								$item.='</ul>';

							$item.='</div>';
							
						$item.='</div>';	

					$item.='</div>'; //panel-body					
					
				}

			$item.='</div>';
			
			// get keywords
			
			$taxonomies = array();
			
			if( $slug == 'user-images' ){
			
				//$taxonomies[] = 'image-tag';
			}
			elseif( $slug == 'image-library' ){
				
				$taxonomies[] = 'image-type';
			}
			elseif( $slug == 'external-images' ){
				
				$taxonomies[] = 'app-type';
			}
			
			if( !empty($taxonomies) ){
				
				$item.='<div class="item-keywords" style="display:hidden;">';
								
					if( $terms = wp_get_object_terms($image->ID,$taxonomies) ){
						
						foreach( $terms as $term ){
							
							$item.= '<span>' . $term->name . '</span> ';
						}
					}
					
				$item.='</div>';
			}

		$item.='</div>';
		
		return $item;	
	}
	
	public function get_user_bookmarks($user_id){
		
		$bookmarks = [];
		
		if( $user_id  > 0 ){
			
			//get user apps
			
			$q = new WP_Query( array( 
				
				'post_type' 		=> 'user-bookmark', 
				'posts_per_page' 	=> $this->per_page,
				'paged'				=> ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : ( !empty($_GET['page']) ? intval($_GET['page']) : 1 ), 
				'author' 			=> $user_id 
			));
			
			while ( $q->have_posts() ) : $q->the_post(); 
				
				global $post;
				$bookmark = $post;

				$media_url = $this->parent->urls->media . '?uri=' . $bookmark->ID;

				//get permalink
				
				$permalink = get_permalink($bookmark);
				
				//get post_title
				
				$bookmark_title = the_title('','',false);
				
				//get terms
				
				$terms = wp_get_object_terms( $bookmark->ID, 'app-type' );
				
				//get bookmark_provider
				
				$bookmark_provider = $terms[0]->slug;

				//get item
				
				$item='';
				
				$item.='<div class="col-xs-2 col-sm-2 col-lg-1">';

					$item.='<img style="max-width:45px;margin:10px auto;" loading="lazy" class="lazy" data-original="' . $this->parent->assets_url . '/images/payment.png" />';
						
				$item.='</div>';

				$item.='<div class="col-xs-8 col-sm-8 col-lg-9">';

					$item.='<b style="overflow:hidden;width:100%;height:25px;display:block;">' . $bookmark_title . '</b>';
					
					$item.='<input style="width:100%;padding:2px 10px;" type="text" value="'. $bookmark->post_content .'" />';

				$item.='</div>';
				
				$item.='<div class="col-xs-2 col-sm-2 col-lg-2" style="margin-top:10px;">';
				
					if($this->parent->inWidget){

						$item.='<button style="display:inline-block;margin-top:5px;" class="btn-sm btn-primary insert_media" data-src="'.$bookmark->post_content.'">Insert</button>';
					}
					else{
					
						$item.='<a class="btn-xs btn-danger" href="' . $this->parent->urls->media . 'user-payment-urls/?id='. $bookmark->ID . '&action=deleteBookmark&app='.$bookmark_provider . '" style="padding: 0px 5px;position: absolute;top: 11px;right: 25px;font-weight: bold;">x</a>';
					}
				
				$item.='</div>';
				
				//merge item
				
				$bookmarks[$bookmark_provider][]=$item;
				
			endwhile; wp_reset_query();					
		}		
		
		return $bookmarks;
	}
	
	public function get_image_table($type){

		//output Tab panes
		  
		echo'<div class="tab-content" style="margin-top:20px;">';
			
			echo'<div role="tabpanel" class="tab-pane active" id="' . $type . '">';
				
				// get table fields
				
				echo'<div style="margin:-20px 0px -15px 0px;">';
					
					$fields = array(
						
						array(

							'field' 	=> 'item',
							'sortable' 	=> 'false',
							'content' 	=> '',
						),					
					);
				
					// get table of results
                    
					$this->parent->api->get_table(
						
						$this->parent->urls->api . 'ltple-media/v1/' . $type . '?' . http_build_query($_REQUEST, '', '&amp;'), 
						apply_filters('ltple_media_' . $type . '_fields',$fields), 
						$trash		= false,
						$export		= false,
						$search		= true,
						$toggle		= false,
						$columns	= false,
						$header		= true,
						$pagination	= 'scroll',
						$form		= false,
						$toolbar 	= 'toolbar',
						$card		= 4,
						$itemHeight	= 255, 
						$fixedHeight= true, 
						$echo		= true,
						$pageSize	= $this->per_page
					);

				echo'</div>';
				
			echo'</div>';
					
		echo'</div>';		
	}
}  