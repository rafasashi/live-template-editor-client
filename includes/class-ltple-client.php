<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class LTPLE_Client {

	/**
	 * The single instance of LTPLE_Client.
	 * @var 	object
	 * @access  private
	 * @since 	1.0.0
	 */
	private static $_instance = null;
	
	public $filesystem = null;
	
	/**
	 * Settings class object
	 * @var     object
	 * @access  public
	 * @since   1.0.0
	 */
	public $settings = null;

	/**
	 * The version number.
	 * @var     string
	 * @access  public
	 * @since   1.0.0
	 */
	public $_version;

	/**
	 * The token.
	 * @var     string
	 * @access  public
	 * @since   1.0.0
	 */
	public $_token;
	public $_base;
	
	public $_time;

	/**
	 * The main plugin file.
	 * @var     string
	 * @access  public
	 * @since   1.0.0
	 */
	public $file;

	/**
	 * The main plugin directory.
	 * @var     string
	 * @access  public
	 * @since   1.0.0
	 */
	public $dir;

	/**
	 * The plugin assets directory.
	 * @var     string
	 * @access  public
	 * @since   1.0.0
	 */
	public $assets_dir;

	/**
	 * The plugin assets URL.
	 * @var     string
	 * @access  public
	 * @since   1.0.0
	 */
	public $assets_url;
    
    public $views;

	/**
	 * Suffix for Javascripts.
	 * @var     string
	 * @access  public
	 * @since   1.0.0
	 */

	public $server;
	public $theme;
	public $user;
	public $layer;
	public $message;
	public $dialog;
	public $canonical_url;
	public $is_noindex = null;
	public $triggers;
	public $inWidget;
	public $modalId;
	
	/**
	 * Constructor function.
	 * @access  public
	 * @since   1.0.0
	 * @return  void
	 */
	 
	public function __construct ( $file = '', $version = '1.0.0' ) {
		
		$this->_version = $version;
		$this->_token 	= 'ltple';
		$this->_base 	= 'ltple_';
		$this->dialog 	= new stdClass();	
		
		if( isset($_GET['_']) && is_numeric($_GET['_']) ){
			
			$this->_time = intval($_GET['_']);
		}
		else{
			
			$this->_time = time();
		}

		$this->message = '';
		
		// Load plugin environment variables
		
		$this->file 		= $file;
		$this->dir 			= dirname( $this->file );
		$this->views   		= trailingslashit( $this->dir ) . 'views';
        
		$this->assets_dir 	= trailingslashit( $this->dir ) . 'assets';
		$this->assets_url 	= esc_url( trailingslashit( plugins_url( '/assets/', $this->file ) ) );
		
		$this->inWidget = ( ( isset($_GET['output']) && $_GET['output'] == 'widget' ) ? true : false );
		
		$this->modalId  = ( ( $this->inWidget && !empty($_GET['modal']) && is_string($_GET['modal']) ) ? $_GET['modal'] : false );
		
		add_filter('shutdown',array( $this , 'handle_error' ));
		
		register_activation_hook( $this->file, array( $this, 'install' ) );
		
		// Handle localisation
		
		$this->load_plugin_textdomain();
	
		add_action('init', array( $this, 'load_localisation' ), 0 );		
				
		$this->filesystem   = new LTPLE_Client_File_System( $this );
		$this->settings     = new LTPLE_Client_Settings( $this );

		$this->client 		= new LTPLE_Client_Client( $this );
		
		$this->request 		= new LTPLE_Client_Request( $this );
		$this->email 		= new LTPLE_Client_Email( $this );
		$this->session 		= new LTPLE_Client_Session( $this );
		$this->triggers		= new LTPLE_Client_Triggers( $this );
								
		$this->urls 		= new LTPLE_Client_Urls( $this );

		$this->stars 		= new LTPLE_Client_Ranking( $this ); // TODO rename stars with ranking
		$this->login 		= new LTPLE_Client_Login( $this );
		$this->rights 		= new LTPLE_Client_Rights( $this );
		
		// Load API for generic admin functions
		
		$this->admin 	= new LTPLE_Client_Admin_API( $this );
		$this->cron 	= new LTPLE_Client_Cron( $this );

		$this->api 		= new LTPLE_Client_Json_API( $this );
		$this->server 	= new LTPLE_Client_Server( $this );
		
		$this->checkout = new LTPLE_Client_Checkout( $this );
		
		$this->dashboard = new LTPLE_Client_Dashboard( $this );

		$this->editor 	= new LTPLE_Client_Editor( $this );
		
		$this->websocket = new LTPLE_Client_Websocket( $this );
	
		$this->media 	= new LTPLE_Client_Media( $this );
		 
		$this->apps 	= new LTPLE_Client_Apps( $this );
		
		$this->gallery 	= new LTPLE_Client_Gallery( $this );
		
		$this->layer 	= new LTPLE_Client_Layer( $this );
		$this->tutorials = new LTPLE_Client_Tutorials( $this );
		
		$this->plan 	= new LTPLE_Client_Plan( $this );
		$this->product 	= new LTPLE_Client_Product( $this );

		$this->image 	= new LTPLE_Client_Image( $this );

		$this->bookmark = new LTPLE_Client_Bookmark( $this );
		
		$this->conversions = new LTPLE_Client_Conversions( $this );

		$this->users 	= new LTPLE_Client_Users( $this );
		$this->programs = new LTPLE_Client_Programs( $this );
		$this->channels = new LTPLE_Client_Channels( $this );
		$this->network 	= new LTPLE_Client_Network( $this );			
		$this->account 	= new LTPLE_Client_Account( $this );
		$this->profile 	= new LTPLE_Client_Profile( $this );
		$this->storefront = new LTPLE_Client_Storefront( $this );
		
		$this->extension = new LTPLE_Client_Extension( $this );
					
		$this->update = new LTPLE_Client_Update( $this );

		if( is_admin() ) {		
		
			add_action('init', array( $this, 'init_backend' ));
		}
		else{
			
			add_action('init', array( $this, 'init_frontend' ));
		}
		
		add_action('ltple_editor_action', array( $this,'do_editor_action'),99999999 );
		
		add_action('update_post_metadata', array( $this,'check_post_metadata'),99999999,5 );
        
        add_action('ltple_duplicated_layer_status',function($layer_status,$layer){
            
            if( $layer->post_type == 'cb-default-layer' ){
                
                $layer_status = $layer->post_status;
            }
            
            return $layer_status;
            
        },10,2);

	} // End __construct ()
	
	public function handle_error(){

		if( $error = error_get_last() ) {

			$skip_type = array(
			
				E_USER_DEPRECATED,
                E_DEPRECATED,
			);
			
			$skip_message = array(
				
				'Unknown: file created in the system',
				'ftp_chmod(): SITE CHMOD command failed.',
				'ftp_chdir(): Failed to change directory.',
				'Undefined property: WP_Post::$filter',
				'Incorrect APP1 Exif Identifier Code',
			);
			
			$skip_file = array(
			
				WP_PLUGIN_DIR . '/live-template-editor-app-twitter/vendor/abraham/twitteroauth/src/SignatureMethod.php',
			); 
			
			if( !in_array($error['type'],$skip_type) && !in_array($error['message'],$skip_message) && !in_array($error['file'],$skip_file) ){

				$error['url'] 	= ( is_ssl() ? home_url('','https') : home_url() ) . $_SERVER['REQUEST_URI'];
				
				$error['user'] 	= get_current_user_id();

				wp_mail( get_option('admin_email'),'debugging LTPLE Client error',print_r($error,true));				
			}
		}
	}
	
	private function ltple_get_secret_iv(){
		
		//$secret_iv = md5( $this->user_agent . $this->user_ip );
		//$secret_iv = md5( $this->user_ip );
		$secret_iv = md5( 'another-secret' );	

		return $secret_iv;
	}	
	
	public function ltple_encrypt_str($string, $secret_key = ''){
		
		$string = is_array($string) ? json_encode($string) : $string;
		
		$output = false;

		$encrypt_method = "AES-256-CBC";
		
		if( empty($secret_key) ){
		
			$secret_key = md5( $this->client->key );
		}
		
		$secret_iv = $this->ltple_get_secret_iv();
		
		// hash
		$key = hash('sha256', $secret_key);
		
		// iv - encrypt method AES-256-CBC expects 16 bytes - else you will get a warning
		$iv = substr(hash('sha256', $secret_iv), 0, 16);

		$output = openssl_encrypt($string, $encrypt_method, $key, 0, $iv);
		$output = $this->base64_urlencode($output);

		return $output;
	}
	
	public function ltple_decrypt_str($string, $secret_key = ''){
		
		$output = false;

		$encrypt_method = "AES-256-CBC";
		
		if( empty($secret_key) ){
			
			$secret_key = md5( $this->client->key );
		}
		
		$secret_iv = $this->ltple_get_secret_iv();

		// hash
		$key = hash( 'sha256', $secret_key);
		
		// iv - encrypt method AES-256-CBC expects 16 bytes - else you will get a warning
		$iv = substr( hash( 'sha256', $secret_iv ), 0, 16);

		$output = openssl_decrypt($this->base64_urldecode($string), $encrypt_method, $key, 0, $iv);

		return $output;
	}
	
	public function ltple_encrypt_uri($uri,$len=250,$separator='/'){
		
		$uri = wordwrap($this->ltple_encrypt_str($uri),$len,$separator,true);
		
		return $uri;
	}
	
	public function ltple_decrypt_uri($uri,$separator='/'){
		
		$uri = $this->ltple_decrypt_str(str_replace($separator,'',$uri));
		
		return $uri;
	}
	
	public function base64_urlencode($inputStr=''){

		return strtr(base64_encode($inputStr), '+/=', '-_,');
	}

	public function base64_urldecode($inputStr=''){

		return base64_decode(strtr($inputStr, '-_,', '+/='));
	}
	
	public function output_message(){
	
		if(!empty($this->message)){ 

			//output message

			echo $this->message;
		}
		
		echo $this->session->get_user_data('message');
	}
	
	public function exit_alert($message,$code=200){
		
		$class = $code < 400 ? 'success' : 'alert';
		
		http_response_code($code);
		
		$this->message = '<div class="alert alert-' . $class . '">';
			
			$this->message .= $message;
		
		$this->message .= '</div>';
		
		include( $this->views . '/message.php' );
		
		exit;
	}
	
	public function exit_message($message,$code=200,$data=array()){
		
		if( is_string($message) ){
			
			$data['message'] = $message;
		}
		else{
			
			$data = array_merge($data,$message);
		}
		
		http_response_code($code);

		echo json_encode($data);
		
		exit;
	}
	
	public function is_noindex_request(){

		if( !isset($this->is_noindex) ){

			$is_noindex = false;

			$current = $this->urls->current;

			if( !empty($_GET['preview']) ){

				// editor and wordpress previews

				$is_noindex = true;
			}
			elseif( strpos($current, $this->urls->home . '/preview/') === 0 ){

				// template previews duplicate the product pages

				$is_noindex = true;
			}
			elseif( is_singular(array('default-element','screenshot','user-theme')) ){

				$is_noindex = true;
			}
			elseif( !empty($this->urls->profile) && strpos($current, $this->urls->profile) === 0 && empty($this->profile->id) ){

				// profile settings, not a public profile

				$is_noindex = true;
			}
			else{

				// app screens

				foreach( array('account','apps','checkout','dashboard','editor','login','media','domains','inbox') as $slug ){

					if( !empty($this->urls->{$slug}) && is_string($this->urls->{$slug}) && strpos($current, $this->urls->{$slug}) === 0 ){

						$is_noindex = true;

						break;
					}
				}
			}

			$this->is_noindex = apply_filters('ltple_is_noindex_request', $is_noindex);
		}

		return $this->is_noindex;
	}

	public function filter_wp_robots( $robots ){

		if( $this->is_noindex_request() ){

			$robots['noindex'] = true;

			unset($robots['max-image-preview']);
		}

		return $robots;
	}

	public function init_frontend(){

		// Load frontend JS & CSS

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 99999 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 10 );

		// robots directives

		add_filter( 'wp_robots', array( $this, 'filter_wp_robots' ), 20 );

		add_action( 'login_enqueue_scripts', array( $this, 'get_login_logo' ) );
		add_filter( 'login_headerurl', array( $this, 'get_login_logo_url' ) );
		
		add_filter( 'login_headertext', array( $this, 'get_login_header_text' ) );

		// add editor shortcodes
		
		add_shortcode('ltple-client-editor', array( $this , 'render_templates_gallery' ) );
		
		// add apps shortcodes
		
		add_shortcode('ltple-client-apps', array( $this , 'render_apps_panel' ) );		

		// navbar of the dashboard above the docs of rew-docs, its menu button opens and closes their sidebar, see set_sidebar() in client-ui.js

		add_action('rew_docs_before_layout', array( $this , 'render_docs_navbar' ) );

		add_action('template_redirect', array( $this , 'enqueue_docs_compat' ) );

		// navbar of the dashboard above the forum pages of bbpress, the content filter added once the loop starts:
		// the theme compat of bbpress removes all the filters of the content in template_include

		add_action('loop_start', function($query){

			if( $query->is_main_query() && $this->is_forum() && !has_filter('the_content', array( $this , 'render_forum_navbar' )) ){

				add_filter('the_content', array( $this , 'render_forum_navbar' ), 99999 );
			}
		});
		
		add_action('ltple_message', array( $this, 'output_message') );	
		
		// add footer
        
		add_action('wp_footer', array( $this, 'get_footer') );
		
        // forum pages of bbpress and the ranking panel: the footerbottom of the theme without its footer widgets

        add_filter('ltple_show_footer_widgets', function($show){

            return ( $this->is_forum() || $this->urls->current_url_in('ranking') ) ? false : $show;
        });

        add_action('ltple_show_theme_footer', function($show){
           
           if( $this->inWidget || $this->urls->current_url_in('editor') || $this->urls->current_url_in('media') || $this->urls->current_url_in('dashboard') || $this->urls->current_url_in('account') ){
               
                $show = false;
           }
           elseif( $this->urls->current_url_in('profile') && empty($this->profile->id) ){
               
                // settings of the profile, not the public ones
                
                $show = false;
           }
           
            return $show;
           
       },10,1);
       
		// Custom default layer template
		
		add_filter('ltple_layer_template', array( $this, 'filter_template_path'),1,2 );
	
		// get current user

		$this->set_current_user();
		
		// loaded hook
		
		do_action( 'ltple_loaded');
	}
	
	public function in_ui(){
		
		if( $this->profile->id > 0 && LTPLE_Editor::get_framework('css') == 'bootstrap-4' )
			
			return false;

		global $post;
		
		if( !empty($post->post_type) && $post->post_type == 'default-element' )
			
			return false;

		return apply_filters('ltple_in_ui',true);
	}
	
	public function get_current_user(){
		
		return  $this->set_current_user();
	}

	public function set_current_user($user_id=null){
		
		if( !isset($this->user->plan) ){
			
			if( !empty($user_id) ){
				
				$this->user = get_user_by( 'id',$user_id);
				
				if( !empty($this->user->ID) ){
					
					wp_set_current_user($this->user->ID);
				}
			}
			elseif( $this->request->is_remote ){

				$this->user = get_user_by( 'id', $this->ltple_decrypt_str($_SERVER['HTTP_X_FORWARDED_USER']));
			
				if( !empty($this->user->ID) ){
					
					wp_set_current_user($this->user->ID);
				}
				else{
					
					$this->exit_message('Wrong remote request...',404);				
				}			
			}
			else{
				
				$this->user = wp_get_current_user();
			}
			
			$this->user->loggedin = is_user_logged_in();		
			
			if( $this->user->loggedin ){

				// get is admin
				
				$this->user->is_admin = current_user_can( 'administrator', $this->user->ID );
				
				// get is editor
				
				if( $this->user->is_admin ){	
				
					$this->user->can_edit = true;	
				}
				else{
				
					$this->user->can_edit = current_user_can( 'editor', $this->user->ID );			
				}
				
				// get user last seen
				
				$this->user->last_seen = intval( get_user_meta( $this->user->ID, 'ltple__last_seen',true) );
								
				
				// get user notification settings
				
				$this->user->notify = $this->users->get_user_notification_settings( $this->user->ID );

				// get user last user agent
				
				$this->user->last_uagent = get_user_meta( $this->user->ID, $this->_base . '_last_uagent',true);
							
				// get user stars
				
				$this->user->stars = $this->stars->get_count($this->user->ID);
						
				// get user ref id
				
				$this->user->refId = $this->ltple_encrypt_uri( 'RI-' . $this->user->ID );	
				
				// get user referent
				
				$this->user->referredBy = get_user_meta( $this->user->ID, $this->_base . 'referredBy', false );

				// get user rights
				
				//$this->user->rights = json_decode( get_user_meta( $this->user->ID, $this->_base . 'user-rights',true) );

				//get user layer
				
				if( $this->layer->type != 'cb-default-layer' ){
					
					$this->user->layer = get_post($this->layer->id);
				}
				
				// user programs
				
				$this->user->programs = json_decode( get_user_meta( $this->user->ID, $this->_base . 'user-programs',true) );
			
				// get user connected apps
				
				$this->user->apps = $this->apps->getUserApps($this->user->ID);		
				
				// get user marketing channel
				
				$terms = wp_get_object_terms( $this->user->ID, 'marketing-channel' );
				$this->user->channel = ( ( !isset($terms->errors) && isset($terms[0]->slug) ) ? $terms[0]->slug : '');

				// get user plan

				$this->user->plan = $this->plan->get_user_plan_info( $this->user->ID );
				
				if( !empty($this->user->plan['holder']) ){
					
					// get user has layer
					
					$this->user->has_layer 	= $this->plan->user_has_layer( $this->layer->id );
					
					// get period end
					
					$this->user->period_end = $this->plan->get_license_period_end( $this->user->ID );
					
					// get remaining days
					
					$this->user->remaining_days = $this->plan->get_license_remaining_days( $this->user->period_end );
				}			
			
				do_action('ltple_user_loaded');
			}
			else{

				add_action('after_password_reset', array($this,'redirect_password_reset'));
			}
		}
		
		return apply_filters('ltple_current_user',$this->user);
	}	
	
	public function redirect_password_reset($user){

		// set current user
		
		$this->user = wp_set_current_user( $user->ID );
		$this->user->loggedin = true;
		
		// set auth cookie
		
		wp_set_auth_cookie($user->ID, true);
		
		// redirect
		
		if( !empty($_GET['redirect_to']) ){
			
			$url = $_GET['redirect_to'];
		}
		elseif( !empty($_POST['redirect_to']) ){
			
			$url = $_POST['redirect_to'];
		}
		elseif( !$url = $this->session->get_user_data('redirect_to',$user->ID) ){
			
			$url = $this->urls->home;
		}
		
        wp_redirect( $url );
        exit;		
	}

	public function init_backend(){	
	
		// Load admin JS & CSS
		
		add_action('admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ), 10, 1 );
		add_action('admin_enqueue_scripts', array( $this, 'admin_enqueue_styles' ), 10, 1 );
		
		add_action('ltple_editor_admin_enqueue_scripts', array( $this, 'ui_enqueue_styles' ), 10, 1 );
		
		add_action('admin_head', array($this, 'custom_admin_dashboard_css'));
		
		add_filter('page_row_actions', array($this, 'filter_post_type_row_actions'), 10, 2 );
		add_filter('post_row_actions', array($this, 'filter_post_type_row_actions'), 10, 2 );
		add_filter('tag_row_actions', array($this, 'filter_taxonomy_row_actions'), 10, 2 );
		
		// add user-image
	
		add_filter('manage_user-image_posts_columns', array( $this, 'set_user_image_columns'));
		add_action('manage_user-image_posts_custom_column', array( $this, 'add_user_image_column_content'), 10, 2);
				
		//get current user
		
		$this->user = wp_get_current_user();
		
		// get is admin
		
		$this->user->is_admin = current_user_can( 'administrator', $this->user->ID );

		// get is editor
			
		if( $this->user->is_admin ){	
			
			$this->user->can_edit = true;	
		}
		else{
			
			$this->user->can_edit = current_user_can( 'editor', $this->user->ID );
		}
		
		// get user rights
		
		$this->user->rights = json_decode( get_user_meta( $this->user->ID, $this->_base . 'user-rights',true) );
		
		// set user role
		
		if( $this->user->can_edit && !current_user_can( 'list_users', $this->user->ID ) ){
		
			// get user role

			$edit_editor = get_role('editor'); // Get the user role
			
			// let editor manage users
			
			$edit_editor->add_cap('list_users');
			$edit_editor->add_cap('edit_users');
			//$edit_editor->add_cap('promote_users');
			//$edit_editor->add_cap('create_users');
			//$edit_editor->add_cap('add_users');
			//$edit_editor->add_cap('delete_users');

		}		
				
		// get user stars
		
		$this->user->stars = $this->stars->get_count($this->user->ID);		

		//Removes the leftover 'Visual Editor', 'Keyboard Shortcuts' and 'Toolbar' options.

		add_action( 'admin_head', function () {
				
			ob_start( function( $subject ) {
				
				$subject = preg_replace( '#<h[0-9]>' . __("Personal Options") . '</h[0-9]>.+?/table>#s', '', $subject, 1 );
				return $subject;
			});
		});
		
		add_action( 'admin_footer', function(){
			
			ob_end_flush();
		});		
		
		if(strpos($_SERVER['SCRIPT_NAME'],'user-edit.php') > 0 && isset($_REQUEST['user_id']) ){
				
			// get editedUser data
			
			$this->editedUser 			= get_userdata(intval($_REQUEST['user_id']));
			$this->editedUser->rights   = json_decode( get_user_meta( $this->editedUser->ID, $this->_base . 'user-rights',true) );
			$this->editedUser->stars 	= $this->stars->get_count($this->editedUser->ID);
		}
		else{
			
			$this->editedUser = $this->user;
		}
		
		do_action( 'ltple_user_loaded' );
		
		do_action( 'ltple_admin_loaded' );
		
		do_action( 'ltple_loaded' );
	}
	
	public function custom_admin_dashboard_css() {
		
		echo '<style>';

			echo '.displaying-num {  
				background-color: #3858e9;
				display: inline;
				padding: .2em .6em .3em;
				font-size: 90%;
				font-weight: 700;
				line-height: 1;
				color: #fff;
				text-align: center;
				white-space: nowrap;
				vertical-align: baseline;
				border-radius: .25em;
			}';		
			
		echo '</style>';
	}	
	
	public function filter_post_type_row_actions( $actions, $post ){

		// add editor actions
		
		if( $editor_actions = apply_filters('ltple_admin_editor_actions',array(), $post) ){
			
			$layer = LTPLE_Editor::instance()->get_layer($post);
					
			foreach( $editor_actions as $slug => $name ){
				
				if( $this->layer->is_html_output($layer->output) ){
					
					if( $slug == 'refresh-preview' ){
						
						$source = get_preview_post_link($post->ID);
						
						$action = '<div id="action-buttons-' . $post->ID . '">';

							$action .= '<a href="#refreshPreview" data-id="' . $post->ID . '" data-title="preview for ' . $post->post_title . '" data-source="' . $source . '" data-toggle="dialog" data-target="#actionConsole" class="screenshot-button">';
								
								$action .= $name;
								 
							$action .= '</a>';

						$action .= '</div>';

						$actions[$slug] = $action;
					}
				}
			}
		}

		return $actions;
	}
	
	public function filter_taxonomy_row_actions( $actions, $term ){
	
		return $actions;
	}		

	public function change_subscription_plan_menu_classes($classes, $item){
		
		$post = get_post();
		
		if( get_post_type($post) == 'subscription-plan' ){
			
			$page = get_page_by_path('editor');

			if($page->ID == get_post_meta( $item->ID, '_menu_item_object_id', true )){
				
				$classes = str_replace( 'menu-item-'.$item->ID, 'menu-item-'.$item->ID.' current-menu-item', $classes ); // add the current_page_parent class to the page you want
			}
			else{
				
				$classes = str_replace( array('current-menu-item','current_page_parent'), '', $classes ); // remove all current_page_parent classes			
			}
		}
		
		return $classes;
	}

	public function get_app_types(){
		
		return apply_filters('ltple_app_types',array(
		
			'networks'  => [],
			'images'	=> [],
			'videos' 	=> [],
			'blogs' 	=> [],
			'payment' 	=> [],
			'streaming' => [],
		));
	}
	
	public function set_user_image_columns($columns){

		// Remove description, posts, wpseo columns
		$columns = [];
		
		$columns['cb'] 					= '<input type="checkbox" />';
		$columns['title'] 				= 'Title';
		$columns['author'] 				= 'Author';
		$columns['taxonomy-app-type'] 	= 'App';
		$columns['image'] 				= 'Image';
		$columns['date'] 				= 'Date';

		return $columns;		
	}
	
	public function add_user_image_column_content($column_name, $post_id){

		if($column_name === 'image') {
			
			$post = get_post($post_id);
			
			echo '<img loading="lazy" src="' . $post->post_content . '" style="width:100px;" />';
		}
		
		return $column_name;
	}
	
	public function filter_template_path( $path, $layer ){
		
        if( $layer->post_type == 'folder' ){
            
            return $path;
        }
        elseif( $this->urls->current_url_in('editor') ){
            
            // the api doc (/{editor}/api/) is displayed with bootstrap 5,
            // the editor and the gallery with bootstrap 3
            
            $framework = $this->editor->is_api_doc() ? 'bootstrap-5' : 'bootstrap-3';
            
            add_filter('ltple_css_framework',function() use($framework){
                        
                return $framework;
                
            },99999999,1);
            
            if( $framework == 'bootstrap-5' ){
                
                $this->editor->enqueue_bootstrap_5_compat();
            }
            
            // TODO include gallery.php
        }
        elseif( $this->urls->current_url_in('product') || $this->urls->is_product_page($layer) ){
            
            add_filter('ltple_css_framework',function($framework){
                
                return 'bootstrap-4';
                
            },99999999,1);
            
            add_action( 'wp_enqueue_scripts',function(){

                // styles

                wp_register_style( $this->_token . '-product', false, array());
                wp_enqueue_style( $this->_token . '-product' );
            
                wp_add_inline_style( $this->_token . '-product', '
                    
                    #product_detail {
                        
                        padding: 0px;
                        margin: 0px;
                        font-size: 15px;
                        display:inline-block;
                        width: 100%;
                        min-height:600px;
                    }
                    
                    #product_wrap {
                        
                        padding: 20px 0 0 0;
                    }
                    
                    .carousel-control-prev, .carousel-control-next{
                        
                        color:#888;
                    }
                    
                    #product_gallery, #product_preview{

                        height:600px;
                        overflow:hidden;
                    }
                    
                    #product_gallery .media{
                        
                        opacity:0.5;
                        cursor:pointer;
                        cursor: pointer;
                        border-radius: 100px !important;
                        overflow: hidden;
                        padding: 0!important;
                    }
                    
                    #product_gallery .media:hover{
                        
                        opacity:1;
                    }
                    
                    #product_gallery .media.active{
                        
                        opacity:1;
                    }
                    
                    #product_preview .product-image {
                        
                        min-height:600px;
                        height: auto;
                        width: 100%;
                        overflow: hidden;
                        margin-bottom:1000px;
                        border-radius: 20px;
                        position: relative;
                    }
                    
                    #product_preview .product-view {
                        
                        position:absolute;
                        font-size: 18px;
                        height: 40px;
                        width: 40px;
                        padding: 8px;
                        color: #555;
                        cursor: pointer;
                        text-align: center;
                        z-index: 200;
                        position: absolute;
                        top:0;
                        right:18px;
                        background: #fff;
                        border-radius: 25px;
                        box-shadow: rgb(50 50 93 / 25%) 0px 2px 5px -1px, rgb(0 0 0 / 30%) 0px 1px 3px -1px;
                    }
                    
                    @media (max-width: 767px) {
                        
                        #product_preview {
                            
                            height: calc( 100vh - 200px );
                        }
                        
                        #product_preview .product-image {
                            
                            min-height: calc( 100vh - 200px );
                        }
                    }
                    
                    #product_preview .product-image img {
                        
                        max-height: 90%;
                        max-width: 90%;
                        width: auto;
                        height: auto;
                        position: absolute;
                        top: 0;
                        bottom: 0;
                        left: 0;
                        right: 0;
                        margin: auto;
                        border-radius:25px;
                        padding: 0 !important;
                        box-shadow:rgb(50 50 93 / 25%) 0px 13px 27px -5px, rgb(0 0 0 / 30%) 0px 8px 16px -8px;
                        background:#fff;
                    }
                    
                    #product_preview .gallery-prev, #product_preview .gallery-next {
                        
                        font-size: 23px;
                        height: 50px;
                        width: 50px;
                        padding: 8px;
                        color: #555;
                        cursor: pointer;
                        text-align: center;
                        z-index: 200;
                        position: absolute;
                        top:50%;
                        background: #fff;
                        border-radius: 25px;
                        box-shadow: rgb(50 50 93 / 25%) 0px 2px 5px -1px, rgb(0 0 0 / 30%) 0px 1px 3px -1px;
                    }
                    
                    #product_preview .gallery-prev{
                    
                        left: 15px;
                    }
                    
                    #product_preview .gallery-next{
                        
                        right:15px;
                    }
                    
                    #product_preview .gallery-prev:hover, #product_preview .gallery-next:hover {
                        
                        color: #888;
                    }
                    
                    #product_features .fa {
                    
                        color: ' . $this->settings->mainColor . ';
                        margin: 0 10px 0 -10px;
                    }
                ');
                
                // scripts
                
                wp_register_script( $this->_token . '-store', esc_url( $this->assets_url ) . 'js/store-ui.js', array( 'jquery' ), $this->_version );
                wp_enqueue_script( $this->_token . '-store' );

            },10 );
            
            if( !empty($this->product->ID) ){
                
                if( $this->product->post_status == 'publish' ){
                
                    $path = $this->views . '/product.php';
                }
                else{

                    global $wp_query;

                    $wp_query->set_404();

                    status_header(404);

                    nocache_headers();

                    $path = get_404_template();
                }
            }
            else{
                
                $path = apply_filters('ltple_product_page_path',$this->views . '/products.php',$layer);
            }            
        }
        else{
            
            $layer_type = $this->layer->get_layer_type($layer);
            
            if( !empty($layer_type->output) ){
                
                if( $this->layer->is_default($layer) && empty($_GET['action']) ){
                    
                    if( strpos($this->urls->current,$this->urls->home . '/preview/') !== 0 || $this->layer->has_preview($layer->output) ){
                        
                        if( $this->layer->is_html_output($layer->output) && $layer->output != 'web-app' ){
                        
                            $show_layer = false;
                        
                            $visibility = $this->layer->get_layer_visibility($layer);
                            
                            if( $visibility == 'anyone' ){
                                
                                $show_layer = true;
                            }
                            elseif( $visibility == 'registered' && $this->user->loggedin ){
                                
                                $show_layer = true;
                            }
                            elseif( $this->plan->user_has_layer( $layer ) === true ){
                                
                                $show_layer = true;
                            }
                            elseif( $this->user->can_edit ){
                                
                                $show_layer = true;
                            }
                            
                            if( $show_layer ){
                                
                                if( $tab = apply_filters('ltple_preview_profile_tab',false,$this->layer->get_layer_type($layer)) ){
                                    
                                    if( $this->user->loggedin ){
                                        
                                        $user_id = $this->user->ID;
                                    }
                                    else{
                                        
                                        $user_id = $layer->post_author;
                                    }
                                    
                                    $this->profile->set_profile($user_id,$tab,$layer->post_name,false);
                                    
                                    return $this->views . '/profile.php';					
                                }
                                else{
                                    
                                    if( $layer->post_type == 'default-element' ) {
                                        
                                        add_filter('ltple_css_framework',function($framework){
                                            
                                            return 'bootstrap-4';
                                            
                                        },99999999,1);
                                    }
                                    
                                    return $this->views . '/layer.php';
                                }
                            }
                        }
                    }
                    
                    return $this->views . '/preview.php';
                }
                elseif( $this->layer->is_hosted_output($layer_type->output) ){
                    
                    return apply_filters('ltple_'. $layer_type->storage . '_template_path',$path);
                }
                elseif( $this->user->loggedin ){
                    
                    if( $this->user->is_admin || intval($layer->post_author ) == $this->user->ID ){
                    
                        return $this->views . '/layer.php';
                    }
                    else{
                        
                        $this->exit_message('You don\'t have access to this template...',404);	
                    }
                }
                else{
                    
                    $this->exit_message('Sign in to access this template...',404);
                }
            }
            elseif( file_exists($this->views.'/'.$layer->post_type.'.php') ){
                
                $path = $this->views.'/'.$layer->post_type.'.php';
            }
        }
		
		return $path;
	}
	
	public function disable_theme() {
		
		return false;
	}

	public function get_header(){

		// resolve the post this request is about: an explicit layer (profile, preview, hosted page...)
		// or the queried singular post. Never fall back to the first post of a listing.

		$editor = LTPLE_Editor::instance();

		$post = $editor->get_layer_id() ? $editor->get_layer() : null;

		if( empty($post->ID) ){

			$post = is_singular() ? get_queried_object() : null;
		}

		if( empty($post->ID) ){

			$post = null;
		}

		$service_name = get_bloginfo('name');

		$site_name = apply_filters('ltple_site_name',$service_name);

		$title = !empty($post->post_title) ? ucfirst($post->post_title) : '';

		$title = apply_filters('ltple_header_title',$title,$post);

		if( !empty($title) ){

			$title = wp_strip_all_tags($title);

			$doc_title = $title . ' • ' . $site_name;

			// paginated requests get a distinct title

			$page = max( 1, (int) get_query_var('paged'), (int) get_query_var('page') );

			if( $page > 1 ){

				$doc_title .= ' • ' . sprintf( __( 'Page %s' ), $page );
			}

			echo '<title>' . esc_html($doc_title) . '</title>' . PHP_EOL;
		}
		else{

			// home, search, 404...: let WordPress build the title

			$title = wp_strip_all_tags( wp_get_document_title() );

			echo '<title>' . esc_html($title) . '</title>' . PHP_EOL;
		}

		echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '" />' . PHP_EOL;
		echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . PHP_EOL;
		echo '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . PHP_EOL;

		if( $locale = get_locale() ){

			echo '<meta property="og:locale" content="' . esc_attr($locale) . '" />' . PHP_EOL;
		}

		if( !empty($post->post_author) ){

			// display name only: never expose the author email

			$author_name = get_the_author_meta('display_name', $post->post_author );

			echo '<meta name="author" content="' . esc_attr($author_name) . '" />' . PHP_EOL;
		}

		// description

		if( !empty($post->post_excerpt) ){

			$content = $post->post_excerpt;
		}
		elseif( !empty($post->post_content) ){

			$content = $post->post_content;
		}
		elseif( is_front_page() || is_home() ){

			$content = get_bloginfo('description');
		}
		else{

			$content = !empty($post) ? $title : '';
		}

		$content = strip_shortcodes($content);

		$content = wp_strip_all_tags($content, true); // also drops <style> and <script> contents

		$content = ucfirst( wp_trim_words($content, 35, '…') );

		// virtual pages (e.g. the tabs of the media library) give their own

		$content = wp_strip_all_tags( (string) apply_filters('ltple_header_description',$content,$post), true );

		if( !empty($content) ){

			echo '<meta name="description" content="' . esc_attr($content) . '" />' . PHP_EOL;
			echo '<meta property="og:description" content="' . esc_attr($content) . '" />' . PHP_EOL;
			echo '<meta name="twitter:description" content="' . esc_attr($content) . '" />' . PHP_EOL;
		}

		echo '<meta name="copyright" content="' . esc_attr($site_name) . '" />' . PHP_EOL;

		// url

		$canonical_url = !empty($post->ID) ? get_permalink( $post->ID ) : '';

		if( has_filter('ltple_header_canonical_url') ){

			// profiles and products are virtual pages: core prints no canonical for them

			$canonical_url = apply_filters('ltple_header_canonical_url',$canonical_url);

			if( !empty($canonical_url) && !is_singular() ){

				echo '<link rel="canonical" href="' . esc_url($canonical_url) . '" />' . PHP_EOL;
			}
		}

		if( !empty($canonical_url) ){

			echo '<meta property="og:url" content="' . esc_url($canonical_url) . '" />' . PHP_EOL;
		}

		// type

		if( $og_type = apply_filters('ltple_meta_og_type',( !empty($post) ? 'article' : 'website' ),$post) ){

			echo '<meta property="og:type" content="' . esc_attr($og_type) . '" />' . PHP_EOL;

			if( $og_type == 'article' && !empty($post->post_date_gmt) && $post->post_date_gmt != '0000-00-00 00:00:00' ){

				echo '<meta property="article:published_time" content="' . esc_attr( mysql2date('c', $post->post_date_gmt . ' +00:00', false) ) . '" />' . PHP_EOL;

				if( !empty($post->post_modified_gmt) && $post->post_modified_gmt != '0000-00-00 00:00:00' ){

					echo '<meta property="article:modified_time" content="' . esc_attr( mysql2date('c', $post->post_modified_gmt . ' +00:00', false) ) . '" />' . PHP_EOL;
				}
			}
		}

		// image

		$twitter_card = 'summary';

		if( !empty($post) && ( $thumb_id = get_post_thumbnail_id($post) ) ){

			if( $image = wp_get_attachment_image_src( $thumb_id, 'full', false ) ){

				$twitter_card = 'summary_large_image';

				$image_alt = trim( wp_strip_all_tags( get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ) );

				if( empty($image_alt) ){

					$image_alt = $title;
				}

				echo '<meta property="og:image" content="' . esc_url($image[0]) . '" />' . PHP_EOL;
				echo '<meta property="og:image:width" content="' . intval($image[1]) . '" />' . PHP_EOL;
				echo '<meta property="og:image:height" content="' . intval($image[2]) . '" />' . PHP_EOL;
				echo '<meta property="og:image:alt" content="' . esc_attr($image_alt) . '" />' . PHP_EOL;

				echo '<meta name="twitter:image" content="' . esc_url($image[0]) . '" />' . PHP_EOL;
				echo '<meta name="twitter:image:alt" content="' . esc_attr($image_alt) . '" />' . PHP_EOL;
			}
		}

		echo '<meta name="twitter:card" content="' . $twitter_card . '" />' . PHP_EOL;

		// robots directives are handled through the core wp_robots filter

		do_action('ltple_header_end');
	}

	public function get_menu( $items, $args ){
		
		if($args->menu_id == 'main-menu'){

			$home  = '<div id="header_logo">';
			
				$home .= '<a href="' . ( $this->user->loggedin ? $this->urls->dashboard : $this->urls->home )  . '">';
					
					$logo_url = !empty($this->settings->options->logo_url) ? $this->settings->options->logo_url : $this->assets_url . 'images/home.png';
					
					$home .= '<img src="' . esc_url( $logo_url ) . '"' . $this->get_logo_img_attributes( $logo_url ) . ' alt="' . esc_attr( apply_filters('ltple_site_name',get_bloginfo('name')) ) . '">';

				$home .= '</a>';
				
			$home .= '</div>';
					
			$items = $home . $items;
		}
		
		return $items;
	}
	
	public function get_collapse_button(){
		
		$class = $this->inWidget ? 'hidden-lg' : '';
		
		// the same as the one of the file manager: the menu, then a back arrow while the sidebar is open, see set_sidebar() in client-ui.js
		
		$color = !empty($this->settings->mainColor) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i',trim($this->settings->mainColor)) ? trim($this->settings->mainColor) : '#2c3e50';
		
		$button = '<button class="'.$class.'" type="button" id="sidebarCollapse" title="Menu" aria-label="Show or hide the menu" aria-expanded="true" style="--toggle-color:' . esc_attr($color) . ';">';
				
			$button .= '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">';
			
				$button .= '<path class="toggle-menu" d="M3,6H21V8H3V6M3,11H21V13H3V11M3,16H21V18H3V16Z"/>';
				
				$button .= '<path class="toggle-back" d="M5,13L9,17L7.6,18.42L1.18,12L7.6,5.58L9,7L5,11H21V13H5M21,6V8H11V6H21M21,16V18H11V16H21Z"/>';
			
			$button .= '</svg>';
			
		$button .='</button>';
		
		return $button;
	}
	
	public function get_footer(){

		// collect information
		
		if( $this->user->loggedin && !is_admin() && !$this->inWidget ){	
			
			// collect usr information

			do_action('ltple_collect_user_information');
		}
		
		do_action('ltple_footer');
	}
	
	/**
	 * Docs pages in bootstrap 5 (doc pages, single posts of the theme): the bootstrap 3 navbar of the client
	 * needs the compat of the api doc, its grid, the New button on the right and its dropdowns
	 */
	public function enqueue_docs_compat(){

		$is_docs = false;

		if( function_exists('rew_docs') ){

			$post = get_queried_object();

			$is_docs = is_singular('docs') || ( $post instanceof WP_Post && ( has_shortcode($post->post_content,'rew_docs') || has_shortcode($post->post_content,'wedocs') ) );
		}

		// the forum pages of bbpress (single forums and topics in bootstrap 5), see render_forum_navbar()

		if( ( $is_docs || $this->is_forum() ) && LTPLE_Editor::get_framework('css') == 'bootstrap-5' ){

			$this->editor->enqueue_bootstrap_5_compat();
		}

		// the css of the docs sidebar of rew-docs for the forum sidebar: carets, folders, closed forums, see get_forum_sidebar()

		if( $this->is_forum() ){

			add_action('wp_enqueue_scripts', function(){

				if( wp_style_is('rew-docs-styles','registered') ){

					wp_enqueue_style('rew-docs-styles');
				}

			},10);
		}
	}

	public function render_docs_navbar(){

		include($this->views . '/navbar.php');
	}

	public function is_forum(){

		return function_exists('is_bbpress') && is_bbpress();
	}

	/**
	 * Navbar of the dashboard above the forum pages of bbpress, then the forum sidebar next to the forum, as the docs of rew-docs:
	 * wrapped once around the content of the main loop (bbpress puts its templates in the content of the page template of the theme).
	 * The markup of the docs sidebar, so its style in client-ui.css and its menu button, see set_sidebar() in client-ui.js
	 */
	public function render_forum_navbar($content){

		static $done = false;

		if( !$done && !is_admin() && in_the_loop() && is_main_query() && $this->is_forum() ){

			$done = true;

			ob_start();

			include($this->views . '/navbar.php');

			$navbar = ob_get_clean();

			$content = '<div class="ltple-forum-nav">' . $navbar . '</div>' . '<div class="wedocs-single-wrap ltple-forum-wrap">' . $this->get_forum_sidebar() . '<div class="wedocs-single-content">' . $content . '</div>' . '</div>';
		}

		return $content;
	}

	/**
	 * Sidebar of the forum pages: the forums index, the search of the forums and the tree of the forums,
	 * the current forum (the one of the topic or the reply) and its parents open
	 */
	public function get_forum_sidebar(){

		if( !function_exists('bbp_get_forum_post_type') ) return '';

		// current forum

		$current = 0;

		if( bbp_is_single_forum() ){

			$current = bbp_get_forum_id();
		}
		elseif( bbp_is_single_topic() || bbp_is_topic_edit() ){

			$current = bbp_get_topic_forum_id();
		}
		elseif( bbp_is_single_reply() || bbp_is_reply_edit() ){

			$current = bbp_get_reply_forum_id();
		}

		$ancestors = $current ? get_post_ancestors($current) : array();

		// forums the user can read

		$status = array( bbp_get_public_status_id() );

		if( current_user_can('read_private_forums') ) $status[] = bbp_get_private_status_id();

		if( current_user_can('read_hidden_forums') ) $status[] = bbp_get_hidden_status_id();

		$forums = get_posts(array(

			'post_type'		=> bbp_get_forum_post_type(),
			'post_status'	=> $status,
			'numberposts'	=> 500,
			'orderby'		=> array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'no_found_rows'	=> true,
		));

		$children = array();

		foreach( $forums as $forum ){

			$children[$forum->post_parent][] = $forum;
		}

		// the classes of wp_list_pages(), as the docs sidebar

		$list = function($parent_id) use(&$list,$children,$current,$ancestors){

			$html = '';

			foreach( $children[$parent_id] as $forum ){

				$class = 'page_item page-item-' . $forum->ID;

				$has_children = !empty($children[$forum->ID]);

				// the tree of the current forum open, the rest closed, everything closed on the forums index

				$open = $has_children && ( $forum->ID == $current || in_array($forum->ID,$ancestors) );

				if( $has_children ) $class .= ' page_item_has_children ' . ( $open ? 'wd-state-open' : 'wd-state-closed' );

				if( $forum->ID == $current ){

					$class .= ' current_page_item';
				}
				elseif( in_array($forum->ID,$ancestors) ){

					$class .= ' current_page_ancestor' . ( wp_get_post_parent_id($current) == $forum->ID ? ' current_page_parent' : '' );
				}

				$html .= '<li class="' . esc_attr($class) . '">';

					$html .= '<a href="' . esc_url(get_permalink($forum)) . '">' . ( $parent_id == 0 ? '<i class="fas fa-comments" aria-hidden="true"></i>' : '' ) . '<span class="ltple-forum-title">' . esc_html(get_the_title($forum)) . '</span>' . ( $has_children ? '<span class="wedocs-caret" role="button" aria-label="' . esc_attr__('Show or hide the forums','live-template-editor-client') . '" aria-expanded="' . ( $open ? 'true' : 'false' ) . '"></span>' : '' ) . '</a>';

					if( $has_children ){

						$html .= '<ul class="children">' . $list($forum->ID) . '</ul>';
					}

				$html .= '</li>';
			}

			return $html;
		};

		$sidebar = '<div class="wedocs-sidebar">';

			// title and search as the ones of the compact sidebar of the dashboard, see get_find_page() of LTPLE_Client_Dashboard

			$sidebar .= '<div class="ltple-forum-head"><a href="' . esc_url(bbp_get_forums_url()) . '">' . esc_html__('Forums','live-template-editor-client') . '</a></div>';

			// the forums of the tree found while typing, Enter searches the topics with bbpress when its search is on, see set_sidebar() in client-ui.js

			$search = bbp_allow_search();

			$sidebar .= '<' . ( $search ? 'form role="search" method="get" action="' . esc_url(bbp_get_search_url()) . '"' : 'div' ) . ' class="ltple-forum-find">';

				$sidebar .= '<label><i class="fas fa-search" aria-hidden="true"></i><input' . ( $search ? ' name="bbp_search"' : '' ) . ' type="search" maxlength="100" autocomplete="off" value="' . esc_attr( $search ? bbp_get_search_terms() : '' ) . '" placeholder="' . esc_attr__('Find a forum...','live-template-editor-client') . '" aria-label="' . esc_attr__('Find a forum','live-template-editor-client') . '"></label>';

			$sidebar .= '</' . ( $search ? 'form' : 'div' ) . '>';

			$sidebar .= '<div class="ltple-forum-not-found" role="status" hidden>' . esc_html__('No results found','live-template-editor-client') . '</div>';

			if( !empty($children[0]) ){

				$sidebar .= '<ul class="doc-nav-list">' . $list(0) . '</ul>';
			}

		$sidebar .= '</div>';

		return $sidebar;
	}
	
	public function render_apps_panel(){
		
		ob_start();
		
		include($this->views . '/navbar.php');
		
		if($this->user->loggedin){

			include($this->views . '/apps.php');
		}
		else{
			
			echo $this->login->get_form();
		}
		
		return ob_get_clean();
	}
	
	public function render_templates_gallery(){
		
		ob_start();

		include($this->views . '/navbar.php');

		if( $this->editor->is_api_doc() ){

			// /{editor}/api/

			$this->editor->render_api_doc();

			return ob_get_clean();
		}

		include($this->views . '/gallery.php');
		
		return ob_get_clean();
	}

	public function get_demo_message(){
		
		echo'<div class="row" style="background-color: #65c5e8;font-size: 18px;color: #fff;padding: 20px;">';
			
			echo'<div class="col-xs-1 text-right">';
			
				echo'<span style="font-size:40px;" class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span> ';
			
			echo'</div>';
			
			echo'<div class="col-xs-9">';

				echo'You are using a Demo version of ' . strtoupper(get_bloginfo( 'name' )) . '. Many features are missing such as: </br>';
				echo'Save & Load templates, Generate Meme images, Insert images from the Media Library, Copy CSS...';
			
			echo'</div>';
			
			echo'<div class="col-xs-2 text-right">';
				
				if( $this->user->plan['holder'] == $this->user->ID ){
				
					echo'<a class="btn btn-success btn-lg" href="' . $this->urls->plans . '"><span class="glyphicon glyphicon-hand-right" aria-hidden="true"></span> Upgrade now</a>';
				}
				
			echo'</div>';
			
		echo'</div>';		
	}

	public function get_dropdown_posts( $args ){
		
		$defaults = array(
		
			'post_type' 		=> 'post', 
			'show_option_none'  => 'Select a post', 
			'name' 				=> null, 
			'selected' 			=> '',
			'style' 			=> '', 
			'echo' 				=> true, 
			'orderby' 			=> 'title', 
			'order' 			=> 'ASC' 
		);

		$args = array_merge($defaults, $args);
		
		$posts = get_posts(
			array(
			
				'post_type'  	=> $args['post_type'],
				'numberposts' 	=> -1,
				'orderby'		=> $args['orderby'], 
				'order' 		=> $args['order']
			)
		);
		 
		$dropdown = '';
		
		if( $posts ){
			
			if( !is_string($args['name']) ){
				
				$args['name'] = $args['post_type'].'_select';
			}
			
			$dropdown .= '<select' . ( !empty($args['style']) ? ' style="' . $args['style'] . '"' : '' ).' id="'.$args['name'].'" name="'.$args['name'].'">';
				
				$dropdown .= '<option value="-1">'.$args['show_option_none'].'</option>';
				
				$args['selected'] = intval($args['selected']);
				
				foreach( $posts as $post ){
					
					$selected = '';
					if( $post->ID == $args['selected'] ){
						
						$selected = ' selected';
					}
					
					$dropdown .= '<option value="' . $post->ID . '"'.$selected.'>' . esc_html( $post->post_title ) . '</option>';
				}
			
			$dropdown .= '</select>';			
		}
		
		if($args['name'] === false){
			
			return $dropdown;
		}
		else{
			
			echo $dropdown;
		}
	}
	
	public function get_dropdown_terms( $args ){
		
		$defaults = array(
		
			'taxonomy' 			=> 'category', 
			'show_option_none'  => 'Select a post', 
			'name' 				=> null, 
			'selected' 			=> '',
			'style' 			=> '', 
			'echo' 				=> true, 
			'orderby' 			=> 'title', 
			'order' 			=> 'ASC', 
		);

		$args = array_merge($defaults, $args);
		$terms = get_terms(
			array(
			
				'taxonomy'  	=> $args['taxonomy'],
				'numberposts' 	=> -1,
				'orderby'		=> $args['orderby'], 
				'order' 		=> $args['order'],
				'hide_empty' 	=> false,
			)
		);
		
		$dropdown = '';
		
		if( $terms ){
			
			if( !is_string($args['name']) ){
				
				$args['name'] = $args['taxonomy'].'_select';
			}
			
			$dropdown .= '<select' . ( !empty($args['style']) ? ' style="' . $args['style'] . '"' : '' ).' id="'.$args['name'].'" name="'.$args['name'].'">';
				
				$dropdown .= '<option value="-1">'.$args['show_option_none'].'</option>';
				
				$args['selected'] = intval($args['selected']);
				
				foreach( $terms as $term ){
					
					$selected = '';
					if( $term->term_id == $args['selected'] ){
						
						$selected = ' selected';
					}
					
					$dropdown .= '<option value="' . $term->term_id . '"'.$selected.'>' . esc_html( $term->name ) . '</option>';
				}
			
			$dropdown .= '</select>';			
		}
		
		if($args['name'] === false){
			
			return $dropdown;
		}
		else{
			
			echo $dropdown;
		}
	}

	public function check_post_metadata($check,$object_id,$meta_key,$meta_value,$prev_value){

		// outside the admin, layer contents are only written by the editor form,
		// unless a trusted writer allows it (e.g. the html import of the editor api)

		if( !is_admin() && !apply_filters('ltple_allow_layer_metadata_update',false,$object_id,$meta_key) ){
			
			if( $meta_key == 'layerContent' ){
				
				if( !isset($_POST['postContent']) && !isset($_POST['layerContent']) ){
				
					$check = false;
				}
			}
			elseif( $meta_key == 'layerJs' ){
				
				if( !isset($_POST['postJs']) && !isset($_POST['layerJs']) ){
				
					$check = false;
				}
			}
			elseif( $meta_key == 'layerCss' ){
				
				if( !isset($_POST['postCss']) && !isset($_POST['layerCss']) ){
				
					$check = false;
				}
			}
			elseif( $meta_key == 'layerJson' ){
				
				if( !isset($_POST['postJson']) && !isset($_POST['layerJson']) ){
				
					$check = false;
				}
			}
		}
		
		return $check;
	}
	
	public function do_editor_action(){
		
        $layer = LTPLE_Editor::instance()->get_layer();
       
		if( $this->user->loggedin ){
			
            if( isset($_POST['postAction']) && sanitize_title($_POST['postAction']) == 'create' ){

                $post_type = sanitize_title($_POST['postType']) || null;

                $post_title = sanitize_text_field($_POST['postTitle']) || null;

                if( !empty($post_title) && in_array($post_type,array(

                    'folder',

                ))){
                    
                    // todo insert folder and get id
                    
                    do_action('ltple_create_'.$post_type,$post_id);
                }
            }
            elseif( $layer = LTPLE_Editor::instance()->get_layer() ){
                
                if( isset($_POST['postAction'])&& sanitize_title($_POST['postAction']) == 'edit' ){
                   
                    if( !empty($_POST['id']) ){
                        
                        // edit post
                        
                        if( intval($_POST['id']) == $layer->ID ){
                            
                            $post_id = $layer->ID;
                            
                            $post = $layer;
                        
                            if( $this->user->is_admin || intval($post->post_author) == $this->user->ID ){
                                
                                if( !empty($_POST['image_url']) ){
                                    
                                    //upload image
                                    
                                    $this->image->upload_post_image($_POST['image_url'],$post_id,'seller');
                                }
                                
                                //update main data
                                
                                $args = array();
                                
                                if( !empty($_POST['post_title']) ){
                                    
                                    $args['post_title'] = $_POST['post_title'];
                                }
                                
                                if( !empty($_POST['post_status']) ){
                                    
                                    $args['post_status'] = $_POST['post_status'];
                                }
                                
                                if( !empty($args) ){
                                    
                                    $time = current_time('mysql');
                                    
                                    $args['ID'] 				= $post_id;
                                    $args['post_modified'] 		= $time;
                                    $args['post_modified_gmt'] 	= get_gmt_from_date( $time );
                                
                                    wp_update_post($args);
                                }
                                
                                if( $post->post_type == 'cb-default-layer' ){
                                
                                    $fields = $this->layer->get_default_layer_fields($post);
                                }
                                elseif( $post->post_type == 'folder' ){
                                
                                    $fields = $this->layer->get_storage_fields();
                                }
                                else{
                                    
                                    $fields = $this->layer->get_user_layer_fields(array(),$post);
                                }
                                
                                if( !empty($fields) ){
                                    
                                    foreach( $fields as $field ){
                                    
                                        if( !empty($field['metabox']['taxonomy']) ){
                                            
                                            //update terms
                                            
                                            $taxonomy = $field['metabox']['taxonomy'];
                                            
                                            if( isset($_POST['tax_input'][$taxonomy]) ){
                                                
                                                $terms = array();
                                                
                                                if( is_string($_POST['tax_input'][$taxonomy]) ){
                                                    
                                                    $terms = array($_POST['tax_input'][$taxonomy]);
                                                }
                                                elseif( is_array($_POST['tax_input'][$taxonomy]) ){
                                                    
                                                    $terms = $_POST['tax_input'][$taxonomy];
                                                }
                                                
                                                wp_set_post_terms( $post_id, $terms, $taxonomy, false );
                                            }
                                        }
                                        else{
                                            
                                            $field_id = isset($field['name']) ? $field['name'] : $field['id'];
                                            
                                            if( strpos($field_id,'[') ){
                                                
                                                $field_id = strstr($field_id,'[',true);
                                            }
                                            
                                            if( isset($_POST[$field_id]) ){
                                            
                                                //update meta
                                            
                                                if( !empty($field['type']) && in_array($field['type'],array(
                                                    
                                                    'textarea',
                                                    'code_editor',
                                                ))){
                                                    
                                                    if( !empty($field['code']) && $field['code'] == 'json' ){
                                                        
                                                        $value = LTPLE_Editor::sanitize_json($_POST[$field_id]);
                                                    }
                                                    elseif( !empty($field['code']) && $field['code'] == 'css' ){

                                                        $value = LTPLE_Editor::sanitize_css($_POST[$field_id]);
                                                    }
                                                    elseif( !empty($field['code']) && in_array($field['code'],array('js','javascript')) ){

                                                        // same as the editor, the html sanitizer would break the script

                                                        $value = sanitize_meta($field_id,stripcslashes($_POST[$field_id]),'post');
                                                    }
                                                    else{
                                                        
                                                        $value = LTPLE_Editor::sanitize_content($_POST[$field_id]);
                                                    }
                                                }
                                                else{
                                                    
                                                    $value = is_array($_POST[$field_id]) ? array_map('sanitize_text_field',$_POST[$field_id]) : sanitize_text_field($_POST[$field_id]);
                                                }
                                                
                                                update_post_meta($post_id,$field_id,$value);
                                            }
                                        }
                                    }
                                }
                                
                                do_action('ltple_edit_layer',$post_id,$post);

                                $layer = LTPLE_Editor::instance()->get_layer($post);
                                
                                $this->exit_message('Settings successfully updated!', 200, apply_filters('ltple_edit_layer_callback',array(
                                    
                                    'callback' =>'$("#viewBtn").attr("href","'.get_permalink($layer).'");',
                                
                                ),$post));
                            }
                            
                            $this->exit_message('Access to project denied...',404);
                        }
                    }
                    
                    $this->exit_message('Error retrieving project...',404);
                }
                elseif( isset($_GET['postAction']) && sanitize_title($_GET['postAction']) == 'delete' ){
                    
                    if( intval($layer->post_author) == $this->user->ID ){
                        
                        // get local images
                    
                        $image_dir = $this->image->dir . $this->user->ID . '/';
                        $image_url = $this->image->url . $this->user->ID . '/';	
                    
                        $images = glob( $image_dir . $layer->ID . '_*.png');				
                        
                        if( !isset($_GET['confirmed']) ){
                        
                            // confirm deletion

                            $message = '<div class="col-xs-12 col-sm-12 col-lg-8" style="padding:20px;min-height:500px;">';
                                
                                $message .= '<h2>Are you sure you want to delete this?</h2>';
                            
                                if( !empty($images) ){
                                    
                                    $message .= '<hr></hr>';

                                    $message .= '<div style="margin-top:20px;" class="alert alert-warning">The following images will be removed</div>';
                                    
                                    $message .= '<div style="margin-top:20px;">';

                                        foreach ($images as $image) {
                                            
                                            $message .= '<div class="row">';
                                            
                                                $message .='<div class="col-xs-3 col-sm-3 col-lg-2">';

                                                    $message .='<img class="lazy" data-original="' . $image_url . basename($image) .'" />';
                                                        
                                                $message .='</div>';

                                                $message .='<div class="col-xs-9 col-sm-9 col-lg-10">';

                                                    $message .='<b style="overflow:hidden;width:90%;display:block;">' . basename($image) . '</b>';
                                                    $message .='<br>';
                                                    $message .='<input style="width:100%;padding:2px 10px;" type="text" value="'. $image_url . basename($image) .'" />';

                                                $message .='</div>';										
                                            
                                            $message .= '</div>';
                                        }
                                        
                                    $message .= '</div>';
                                }
                                    
                                $message .= '<hr></hr>';	
                                    
                                $message .= '<div style="margin-top:10px;text-align:right;">';						
                                    
                                    $message .= '<a style="margin:10px;" class="btn btn-lg btn-success" href="' . $this->urls->current . '&confirmed">Yes</a>';
                                    
                                    $message .= '<a style="margin:10px;" class="btn btn-lg btn-danger" href="' . $this->urls->edit . '?uri=' . $layer->ID . '">No</a>';

                                $message .= '</div>';
                            
                            $message .= '</div>';
                            
                            $this->session->update_user_data('message',$message);
                        }
                        else{
                            
                            // get layer type
                            
                            $layer_type = $this->layer->get_layer_type($layer);

                            //delete images
                            
                            foreach ($images as $image) {
                                
                                unlink($image);
                            }
                            
                            // delete static files
                            
                            $this->layer->delete_static_contents( $layer->ID );
                        
                            // move layer to trash
                            
                            //wp_trash_post( $layer->ID );
                            
                            // delete layer
                            
                            wp_delete_post( $layer->ID, false );
                            
                            // output message
                            
                            if( sanitize_title($_GET['confirmed']) == 'self' ){
                            
                                $message ='<div class="alert alert-success">';
                                        
                                    $message .= 'Template successfully deleted.';

                                $message .='</div>';
                                
                                $this->session->update_user_data('message',$message);
                            
                                wp_redirect($this->urls->dashboard . '?list=' . $layer_type->storage);
                                exit;
                            }
                            else{
                                
                                $item_type = !empty($layer_type->name) ? $layer_type->name : 'Item';

                                $this->exit_message($item_type . ' successfully deleted!',200);
                            }
                        }
                    }
                }
                elseif( isset($_POST['postAction']) && sanitize_title($_POST['postAction']) == 'download' ){
                    
                    $this->layer->download_static_contents($layer->ID);
                }
                elseif( isset($_POST['postContent']) && !empty($layer->post_type) ){
                    
                    // get post content
                    
                    $post_content 	= LTPLE_Editor::sanitize_content( $_POST['postContent'] );
                    
                    $post_json 		= ( !empty($_POST['postJson']) ? LTPLE_Editor::sanitize_json( $_POST['postJson'] ) : '' );
                    
                    $post_css 		= ( !empty($_POST['postCss']) ? sanitize_meta('layerCss',$_POST['postCss'],'post') : '' ); // unslash breaks unicode char
                    $post_js 		= ( !empty($_POST['postJs'])  ? sanitize_meta('layerJs',stripcslashes( $_POST['postJs'] ),'post') : '' );

                    $post_title 	= ( !empty($_POST['postTitle']) ? wp_strip_all_tags( $_POST['postTitle'] ) 	 : '' );
                    $post_name 		= $post_title;	

                    $layer_type = $this->layer->get_layer_type($layer);
                    
                    if( sanitize_title($_POST['postAction']) == 'update' ){
                        
                        //update layer
                        
                        if( $this->user->can_edit ){
                            
                            if( !empty($layer) ){
                            
                                $layerId = intval( $layer->ID );

                                if( is_int($layerId) && $layerId !== -1 ){
                                
                                    global $wpdb;
                                
                                    //$wpdb->update( $wpdb->posts, array( 'post_content' => $post_content), array( "ID" => $layerId));
                                
                                    update_post_meta($layerId, 'layerContent', $post_content);
                                
                                    update_post_meta($layerId, 'layerCss', $post_css);
                                    
                                    update_post_meta($layerId, 'layerJs', $post_js);
                                    
                                    $this->exit_message('Template successfully updated!',200);
                                }
                            }
                            else{
                            
                                $this->exit_message('Error getting default layer ID...',404);
                            }
                        }
                        else{
                            
                            $this->exit_message('Update permission denided...',404);
                        }
                    }
                    elseif( sanitize_title($_POST['postAction']) == 'import' ){
                        
                        if( $this->user->is_admin ){
                            
                            if( !empty($layer) ){
                            
                                $layerId = intval( $layer->ID );

                                if( is_int($layerId) && $layerId !== -1 ){
                                
                                    $post_id = wp_insert_post(array(
                                        
                                        'post_author' 	=> $this->user->ID,
                                        'post_title' 	=> $post_title,
                                        'post_name' 	=> $post_name,
                                        'post_type' 	=> $layer->post_type,
                                        'post_status' 	=> 'publish'
                                    ));

                                    if( is_numeric($post_id) ){							
                                        
                                        // duplicate all taxonomies
                                        
                                        $taxonomies = get_object_taxonomies($layer->post_type);
                                        
                                        foreach ($taxonomies as $taxonomy) {
                                            
                                            $layerTerms = wp_get_object_terms($layerId, $taxonomy, array('fields' => 'slugs'));
                                            
                                            wp_set_object_terms($post_id, $layerTerms, $taxonomy, false);
                                        }
                                        
                                        update_post_meta( $post_id, 'layerMargin', '0px' );

                                        update_post_meta($post_id, 'layerContent', $post_content);
                                        
                                        update_post_meta($post_id, 'layerCss', $post_css);
                                        
                                        update_post_meta($post_id, 'layerJs', $post_js);									
                                        
                                        if(!empty($_POST['postSources'])){
                                            
                                            $postSources = $_POST['postSources'];
                                            
                                            $upload_dir = wp_upload_dir();
                                            
                                            $valid_hosts = array(
                                            
                                                'fonts.googleapis.com',
                                            );										
                                            
                                            foreach($postSources as $tagname => $sources){
                                                
                                                foreach($sources as $i => $source){
                                                    
                                                    // search source
                                                    
                                                    if( !in_array(parse_url($source,PHP_URL_HOST),$valid_hosts) ){

                                                        $source_name = strtolower(basename($source));
                                                        
                                                        $source_name = preg_replace('/[^\da-z]/i', '-', $source_name);
                                                        
                                                        if( !empty($source_name) ){
                                                            
                                                            $source_name = $source_name . ( $tagname == 'link' ? '.css' : '.js');
                                
                                                            if( file_exists( $upload_dir['path'] . '/' . $source_name ) ){
                                                                
                                                                unlink( $upload_dir['path'] . '/' . $source_name );
                                                            }
                                
                                                            if( file_exists( $upload_dir['path'] . '/' . $source_name ) ){
                                                                
                                                                // upload file
                                                                
                                                                $postSources[$tagname][$i] = $upload_dir['url'] . '/' . $source_name;	
                                                            }
                                                            else{
                                
                                                                // get file contents
                                                                
                                                                $ch = curl_init($source);
                                                                curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);
                                                                curl_setopt($ch, CURLOPT_TIMEOUT,20);
                                                                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                                                                curl_setopt($ch, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']);
                                                                $file = curl_exec($ch);
                                                                $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                                                                curl_close($ch);
                                                                
                                                                //if( $file = file_get_contents($source) ){
                                                                if( $httpcode >= 300 ){
                                                                    
                                                                    // remove comments in file
                                        
                                                                    $regex = array(
                                                                    "`^([\t\s]+)`ism"=>'',
                                                                    "`^\/\*(.+?)\*\/`ism"=>"",
                                                                    "`([\n\A;]+)\/\*(.+?)\*\/`ism"=>"$1",
                                                                    "`([\n\A;\s]+)//(.+?)[\n\r]`ism"=>"$1\n",
                                                                    "`(^[\r\n]*|[\r\n]+)[\s\t]*[\r\n]+`ism"=>"\n"
                                                                    );
                                                                    
                                                                    $file = preg_replace(array_keys($regex),$regex,$file);		
                                                                    
                                                                    $css_urls = $this->extract_css_urls($file);
                                                                    
                                                                    if( !empty($css_urls) ){
                                                                        
                                                                        foreach($css_urls as $type => $urls){
                                                                            
                                                                            if( !empty($urls) ){
                                                                                
                                                                                foreach($urls as $url){
                                                                                    
                                                                                    $abs_url = $this->layer->get_absolute_url( $url, $source );
                                                                                    
                                                                                    $filename = strtolower(basename($abs_url));
                                                                                    
                                                                                    if( !empty($filename) ){
                                                                                        
                                                                                        $filename = md5($source) . '_' . $filename;
                                                                                        
                                                                                        if( !file_exists( $upload_dir['path'] . '/' . $filename ) ){
                                                                                            
                                                                                            $ch = curl_init($abs_url);
                                                                                            curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);
                                                                                            curl_setopt($ch, CURLOPT_TIMEOUT,20);
                                                                                            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                                                                                            curl_setopt($ch, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']);
                                                                                            $content = curl_exec($ch);
                                                                                            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                                                                                            curl_close($ch);
                                                                                            
                                                                                            if( $httpcode >= 300 ){																						
                                                                                                
                                                                                                $upload  = wp_upload_bits( $filename, null, $content );
                                                                                                
                                                                                                if( !empty($upload['url']) ){
                                                                                                    
                                                                                                    $abs_url = $upload['url'];
                                                                                                }
                                                                                                else{
                                                                                                    
                                                                                                    //var_dump($content);
                                                                                                }
                                                                                            }
                                                                                        }
                                                                                        else{
                                                                                            
                                                                                            $abs_url = $upload_dir['url'] . '/' . $filename;
                                                                                        }
                                                            
                                                                                        $file = str_replace( $url, $abs_url, $file );
                                                                                    }
                                                                                }
                                                                            }
                                                                        }
                                                                    }
                                                                    
                                                                    // upload file
                                                                    
                                                                    $upload = wp_upload_bits($source_name, null, $file);
                                                                    
                                                                    // set new url
                                        
                                                                    $postSources[$tagname][$i] = $upload['url'];
                                                                }
                                                            }
                                                        }
                                                        else{
                                                            
                                                            unset($postSources[$tagname][$i]);
                                                        }
                                                    }
                                                }
                                            }
                                            
                                            // update meta

                                            update_post_meta($post_id, 'layerMeta', json_encode($postSources,JSON_PRETTY_PRINT));
                                        }									

                                        // get layer url
                                            
                                        $layer_url = $this->urls->edit . '?uri=' . $post_id;
                                        
                                        //redirect to user layer

                                        wp_redirect($layer_url);
                                        echo 'Redirecting editor...';
                                        exit;
                                    }							
                                }
                            }
                        }
                        else{
                            
                            $this->exit_alert('You don\'t have enough right to perform this action...',404);
                        }
                    }
                    elseif( isset($_POST['postAction']) && sanitize_title($_POST['postAction']) == 'save' ){				

                        //save layer
                        
                        $post_id = '';
                        $defaultLayerId = -1;
                        
                        if( empty($layer_type->storage) ){
                            
                            $this->exit_alert('Wrong template storage...',404);
                        }
                        elseif( !$this->layer->is_default_type($layer->post_type) ){
                            
                            $post_id		= $layer->ID;
                            $post_author	= $layer->post_author;
                            $post_title		= $layer->post_title;
                            $post_name		= $layer->post_name;
                            $post_status 	= $layer->post_status;
                            $post_type		= $layer->post_type; // user-layer, post, page...
                            
                            $defaultLayerId	= $this->layer->get_default_id($post_id);
                        }
                        else{
                            
                            $post_type = $layer_type->storage;

                            $post_status = apply_filters('ltple_default_layer_status','publish',$post_type);
                            
                            $defaultLayer = $layer;
                            
                            if( !empty($defaultLayer) ){
                            
                                if( empty($post_title) ){
                                
                                    $post_title = $defaultLayer->post_title;
                                }
                                
                                $post_author = $this->user->ID;
                                
                                if( $layer->post_type == 'cb-default-layer' && !$this->plan->remaining_storage_amount($defaultLayer) > 0 ){
                                    
                                    $layer_type = $this->layer->get_layer_type($defaultLayer);
                                    
                                    $this->exit_alert('You can\'t save more projects from the <b>' . $layer_type->name . '</b> gallery with the current plan...',404);
                                }

                                $defaultLayerId	= $defaultLayer->ID;
                            }
                            else{
                                
                                $this->exit_alert('This default layer doesn\'t exists...',404);						
                            }
                        }
                        
                        if( $post_title != '' && is_int($defaultLayerId) && $defaultLayerId > 0 ){
                            
                            $time 	= current_time('mysql');
                            $gmt 	= get_gmt_from_date($time);
                            
                            if( $post_id > 0 ){
                                
                                $post_id = wp_update_post(array(
                                    
                                    'ID' 			=> $post_id,
                                    'post_author' 	=> $post_author,
                                    'post_title' 	=> $post_title,
                                    'post_name' 	=> $post_name,
                                    'post_type' 	=> $post_type,
                                    'post_status' 	=> $post_status,
                                    'post_modified' 	=> $time,
                                    'post_modified_gmt' => $gmt,
                                ));
                                
                                $status = 'updated';
                            }
                            else{
                                
                                if( $post_type == 'folder' && !$this->settings->has_vaults() ){
                                    
                                    $this->exit_alert('The vaults are disabled...',404);
                                }
                                
                                $post_id = wp_insert_post(array(
                                    
                                    'post_author' 	=> $post_author,
                                    'post_title' 	=> $post_title,
                                    'post_name' 	=> apply_filters('ltple_create_'.$post_type.'_slug',$post_name),
                                    'post_type' 	=> $post_type,
                                    'post_status' 	=> $post_status,
                                    'post_date' 	=> $time,
                                    'post_date_gmt' => $gmt,
                                ));
                                
                                $status = 'created';
                            }
                            
                            if( is_numeric($post_id) ){
                                
                                $this->layer->save_default_id($post_id,$defaultLayerId);
                                
                                update_post_meta($post_id, 'layerContent', $post_content);
                                
                                update_post_meta($post_id, 'layerJson', $post_json);
                                
                                update_post_meta($post_id, 'layerCss', $post_css);
                                
                                update_post_meta($post_id, 'layerJs', $post_js);
                                
                                do_action('ltple_user_layer_' . $status,$post_id,$defaultLayerId);
                                
                                if( $this->layer->is_default_type($layer->post_type) ){
                                    
                                    if( !empty($layer_type->term_id) ){                                    

                                        // update layer type
                                    
                                        wp_set_object_terms($post_id,$layer_type->term_id,'layer-type',false); 
                                    }
                                    
                                    do_action('ltple_create_' . $layer_type->storage,$post_id,$defaultLayerId);
                                    
                                    if( $layer->post_type == 'cb-default-layer' ){

                                        //redirect to user layer

                                        $user_layer_url = $this->urls->get_edit_url($post_id);
                                        
                                        wp_redirect($user_layer_url);
                                        echo 'Redirecting editor...';
                                        exit;
                                    }
                                }

                                $this->exit_message( $layer_type->name . ' successfully '.$status,200);
                            }
                        }

                        $this->exit_message('Error saving user layer...',404);
                    }
                    else{
                        
                        $this->exit_alert('This action doesn\'t exists...',404);					
                    }
                }
                elseif( $_SERVER['REQUEST_METHOD'] === 'POST' ){
                   
                    if( !empty($layer->output) && $layer->output == 'image' ){
                    
                        if( $this->layer->upload_image_template($layer) ){
                            
                            $this->exit_message('Design successfully saved!',200);						
                        }
                        else{
                            
                            $this->exit_message('Error Saving Design...',404);
                        }
                    }
                }
            }
		}
	}

	public function extract_css_urls( $text ){
		
		$urls = array( );
	 
		$url_pattern     = '(([^\\\\\'", \(\)]*(\\\\.)?)+)';
		$urlfunc_pattern = 'url\(\s*[\'"]?' . $url_pattern . '[\'"]?\s*\)';
		$pattern         = '/(' .
			 '(@import\s*[\'"]' . $url_pattern     . '[\'"])' .
			'|(@import\s*'      . $urlfunc_pattern . ')'      .
			'|('                . $urlfunc_pattern . ')'      .  ')/iu';
		if ( !preg_match_all( $pattern, $text, $matches ) )
			return $urls;
	 
		// @import '...'
		// @import "..."
		foreach ( $matches[3] as $match )
			if ( !empty($match) )
				$urls['import'][] = 
					preg_replace( '/\\\\(.)/u', '\\1', $match );
	 
		// @import url(...)
		// @import url('...')
		// @import url("...")
		foreach ( $matches[7] as $match )
			if ( !empty($match) )
				$urls['import'][] = 
					preg_replace( '/\\\\(.)/u', '\\1', $match );
	 
		// url(...)
		// url('...')
		// url("...")
		foreach ( $matches[11] as $match )
			if ( !empty($match) )
				$urls['property'][] = 
					preg_replace( '/\\\\(.)/u', '\\1', $match );
	 
		return $urls;
	}
	
	public function get_current_tab($default=''){
		
		if( isset($_REQUEST['tab']) ){
			
			$tab = sanitize_title($_REQUEST['tab']);
		}
		elseif( isset($_REQUEST['list']) ){
			
			$tab = sanitize_title($_REQUEST['list']);
		}
		else{
			
			$tab = $default;
		}
		
		return $tab;
	}
	
	/**
	 * Wrapper function to register a new post type
	 * @param  string $post_type   Post type name
	 * @param  string $plural      Post type item plural name
	 * @param  string $single      Post type item single name
	 * @param  string $description Description of post type
	 * @return object              Post type class object
	 */
	public function register_post_type ( $post_type = '', $plural = '', $single = '', $description = '', $options = array() ) {

		if ( ! $post_type || ! $plural || ! $single ) return;

		$post_type = new LTPLE_Client_Post_Type( $post_type, $plural, $single, $description, $options );

		return $post_type;
	}
	
	/**
	 * Wrapper function to register a new taxonomy
	 * @param  string $taxonomy   Taxonomy name
	 * @param  string $plural     Taxonomy single name
	 * @param  string $single     Taxonomy plural name
	 * @param  array  $post_types Post types to which this taxonomy applies
	 * @return object             Taxonomy class object
	 */
	public function register_taxonomy ( $taxonomy = '', $plural = '', $single = '', $post_types = array(), $taxonomy_args = array() ) {

		if ( ! $taxonomy || ! $plural || ! $single ) return;

		$taxonomy = new LTPLE_Client_Taxonomy( $this, $taxonomy, $plural, $single, $post_types, $taxonomy_args );

		return $taxonomy;
	}

	/**
	 * Load frontend CSS.
	 * @access  public
	 * @since   1.0.0
	 * @return void
	 */
	public function enqueue_styles() {
	
		wp_register_style( 'fontawesome-5', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.13.0/css/all.min.css', array(), null );
		wp_enqueue_style( 'fontawesome-5' );

		// the cdn stylesheet sets font-display:block, the declarations below are printed after it and show text while icons load

		$fa_fonts = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.13.0/webfonts/';

		wp_add_inline_style( 'fontawesome-5',
			'@font-face{font-family:"Font Awesome 5 Brands";font-style:normal;font-weight:400;font-display:swap;src:url(' . $fa_fonts . 'fa-brands-400.woff2) format("woff2"),url(' . $fa_fonts . 'fa-brands-400.woff) format("woff")}' .
			'@font-face{font-family:"Font Awesome 5 Free";font-style:normal;font-weight:400;font-display:swap;src:url(' . $fa_fonts . 'fa-regular-400.woff2) format("woff2"),url(' . $fa_fonts . 'fa-regular-400.woff) format("woff")}' .
			'@font-face{font-family:"Font Awesome 5 Free";font-style:normal;font-weight:900;font-display:swap;src:url(' . $fa_fonts . 'fa-solid-900.woff2) format("woff2"),url(' . $fa_fonts . 'fa-solid-900.woff) format("woff")}'
		);

		// regular stylesheet: the async media="print" onload swap left the icons unstyled
					
		if( empty($this->profile->id) ){
		
			$this->ui_enqueue_styles();

			wp_register_style( $this->_token . '-toggle-switch', esc_url( $this->assets_url ) . 'css/toggle-switch.css', array(), $this->_version );
			wp_enqueue_style( $this->_token . '-toggle-switch' );

			global $post;
			
			if( empty($post->post_type) || $post->post_type != 'default-element' ){
				
				wp_register_style( $this->_token . '-client', false,array($this->_token . '-bootstrap-css','theme-style',$this->_token . '-client-ui'));
				wp_enqueue_style( $this->_token . '-client' );
			
				wp_add_inline_style( $this->_token . '-client', $this->get_client_style() );
			}
		}
	}
	
	public function get_client_style(){
		
		$style = '';
		
		$style .='#ltple-wrapper *::-webkit-scrollbar-track{';
			
			//$style .='-webkit-box-shadow: inset 0 0 6px rgba(0,0,0,0.3);';
			$style .='border-radius: 0px;';
			$style .='background-color: transparent;';
		
		$style .='}';

		$style .='#ltple-wrapper *::-webkit-scrollbar{';
			
			$style .='width:6px;';
			$style .='background-color: transparent;';
		$style .='}';

		$style .='#ltple-wrapper *::-webkit-scrollbar-thumb{';
			
			$style .='border-radius: 3px;';
			//$style .='-webkit-box-shadow: inset 0 0 6px rgba(0,0,0,.3);';
			$style .='background-color:' . $this->settings->navbarColor . '38;';
	
		$style .='}';
		
		$style .='#header_logo {';
			
			$style .='max-width:90px;';
			$style .='width:100%;';
			$style .='height: 50px;';
			$style .='z-index: 9999;';
			$style .='position: absolute;';
			$style .='overflow: hidden;';
			$style .='display: inline-block;';
			$style .='background-position: center left;';				
			$style .='background-image:url(' . $this->assets_url . 'images/header_small.png);';
		
		$style .='}';
		
		$style .='#header_logo a {';
		
			$style .='padding:4px;';
			$style .='height:50px;';
			$style .='width:100%;';
			$style .='border:none;';
			$style .='display:inline-block;';
			$style .='text-align:center;';
			
		$style .='}';
		
		$style .='#header_logo a img {';
			
			$style .='width: auto;';
			$style .='height: 40px;';
			$style .='margin-left: -13px;';
			
		$style .='}';
		
		$style .='#main-menu {';
		
			$style .='padding-left:80px;';
		
		$style .='}';	
		
		$style .=' .tabs-left, .tabs-right {';
		
			$style .='padding-top:0 !important;';
		
		$style .='}';
		
		$style .=' .tabs-left {';
		
			$style .='padding: 0 6px !important;';
		
		$style .='}';

		$style .=' .tabs-left>li, .tabs-right>li {';
		
			$style .='margin-bottom:0 !important;';
		
		$style .='}';

		$style .=' .tabs-left>li {';
			$style .='margin: 0 -12px 0 -6px !important;';
			$style .='border-top: 1px solid #fff;';
			$style .='border-bottom: 1px solid #eee;';
		$style .='}';		

		if( !empty($this->settings->navbarColor) ){
			
			$style .=' .navbar, .tinynav, #main-menu .dropdown-menu, #avatar-menu.dropdown-menu {';
				
				$style .='background:'.$this->settings->navbarColor.' !important;';
				
			$style .='}';
			
			$style .='#main-menu .dropdown-menu li a, #avatar-menu.dropdown-menu li a {';
				
				$style .='color:#fff;';
				$style .='border-bottom: 1px solid rgb(24 47 66);';
				
			$style .='}';			
		}
        
        $style .=' .nav-pills form{';
            
            $style .='display:flex;';
            $style .='padding-left:5px;';
            
        $style .='}';
        
        $style .=' .library-content .nav .form-control, .bootstrap-table .search .form-control{';
        
            $style .='height: 26px;';
            $style .='width: auto;';
            $style .='padding: 3px;';
            $style .='margin: 4px 5px;';
            $style .='border:1px solid '.( !empty($this->settings->navbarColor) ? $this->settings->navbarColor . '78' : '#ccc' ).';';
            $style .='border-radius:25px;';
            
        $style .='}';
		
		if( !empty($this->settings->mainColor) ){
            
			$style .=' .nav-pills>li.active>a, .nav-pills>li.active>a:focus, .nav-pills>li.active>a:hover{';	
			
				$style .='background-color:'.$this->settings->mainColor.' !important;';
				
			$style .='}';
	
			$style .=' .navbar-collapse .nav>li>a:hover, .navbar-nav>.active, #search a, .nav-next a:link, .nav-next a:visited, .nav-previous a:link, .nav-previous a:visited, a.totop, a.totop:hover {';

				$style .='background-color:' . $this->settings->mainColor . ' !important;';
			
			$style .='}';
			
			$style .='.nav-next a:hover, .nav-next a:hover, .nav-previous a:hover, .nav-previous a:hover{';
				
				$style .='color:#fff !important;';
				
			$style .='}';		
			
			$style .='.single .entry-content h1, .single .entry-content h2, .single .entry-content h3, .single .entry-content h4{';
				
				$style .='color:' . $this->settings->mainColor . ' !important;';
				$style .='font-weight:bold !important;';
			
			$style .='}';
			
			if( $this->settings->titleBkg ){
				
				$style .='h1.page-title {';		
				
					$style .='font-weight: normal !important;';
					$style .='text-transform: uppercase !important;';
					$style .='padding: 45px 30px !important;';						
						
					$style .='color:#fff !important;';
					
					$style .='background-image: url(' . $this->settings->titleBkg . ') !important;';
					$style .='background-size: cover !important;';
					$style .='background-position: center center !important;';
					$style .='background-repeat: no-repeat !important;';
					$style .='background-repeat: no-repeat !important;';
				
				$style .='}';
			}
				
			// docs: sidebar with the colors of the compact sidebar of the dashboard, its style in client-ui.css

			$style .='.wedocs-single-wrap .wedocs-sidebar{' . $this->dashboard->get_nav_style() . '}';

			$style .='.wedocs-shortcode-wrap{';
				
				$style .='min-height:64vh;';
			
			$style .='}';
			
			$style .='.wedocs-single-wrap .wedocs-single-content{';			
							
				$style .='min-height: 100vh;';
				$style .='padding-right: 20px;';
				
			$style .='}';
			
			$style .='.wedocs-breadcrumb {';
			
				$style .='margin-top: 15px;';
				
			$style .='}';
			
			$style .='.wedocs-single-wrap .wedocs-single-content article .entry-content img{';			
							
				$style .='max-width: 100%;';
				$style .='border: none;';
				$style .='margin: 0;';
				$style .='padding: 0;';
				$style .='height: auto;';
				$style .='background: transparent;';
				$style .='display: block;';
				
			$style .='}';
			
			$style .='.wedocs-doc-nav a {';
				
				$style .='color: #fff;';
				$style .='padding: 5px 10px;';
			
			$style .='}';
			
			$style .='span.htitle, .captionicons, .colorarea, .mainthemebgcolor, .dropdown-menu>li>a:hover, .dropdown-menu>li>a:focus, .dropdown-menu>.active>a:hover, .dropdown-menu>.active>a:focus, .icon-box-top i:hover, .grey-box-icon:hover .fontawesome-icon.circle-white, .grey-box-icon.active .fontawesome-icon.circle-white, .active i.fontawesome-icon, .widget_tag_cloud a, .tagcloud a, #back-top a:hover span, .add-on, #commentform input#submit, .featured .wow-pricing-per, .featured .wow-pricing-cost, .featured .wow-pricing-button .wow-button, .buttoncolor, ul.social-icons li, #skill i, .btn-primary, .pagination .current, .ui-tabs-active, .totop, .totop:hover, .btn-primary:hover, .btn-primary:focus, .btn-primary:active, .btn-primary.active, .open .dropdown-toggle.btn-primary {';
				
				$style .='background-color: '.$this->settings->mainColor . ';';
				
				if( !empty($this->settings->mainColor) ){
					
					$style .='border-color: '.$this->settings->mainColor . ';';
				}
				
			$style .='}';
			
			$style .= ' .bs-callout {';
				
				$style .= 'background-color:#fff !important;';
				
			$style .='}';
			
			$style .= ' .bs-callout-primary{';
			
				$style .='border-left: 5px solid '.$this->settings->mainColor . ' !important;';
				
			$style .='}';				
			
			$style .= ' .tabs-left>li.active>a, .tabs-left>li.active>a:focus, .tabs-left>li.active>a:hover{';
			
				$style .='border-radius:0;';
				$style .='box-shadow:inset 0 -1px 10px -6px rgba(0,0,0,0.75);';
				$style .='border-left: 5px solid '.$this->settings->mainColor . ' !important;';
				$style .='background-color: #fbfbfb !important;';
				$style .='margin-top: -1px !important;';
				$style .='padding:15px 13px !important;';
				
			$style .='}';
			
			$style .= '#content.library-content{';
				
				$style .='border-left: 1px solid #ddd;';
				$style .='background:#fbfbfb;';
			
			$style .='}';
			
			$style .= '#content.library-content a:hover{';
				
				$style .='text-decoration:none !important;';
			
			$style .='}';

			$style .= '.nav>li>a{';
				
				$style .='padding:13px 17px;';
				
				if( !empty($this->settings->linkColor) ){

					$style .='color:'.$this->settings->linkColor . ';';			
				}
				
			$style .='}';
			
			if( !empty($this->settings->navbarColor) ){
				
				$style .= '#ltple-wrapper #sidebar .glyphicon, #ltple-wrapper #sidebar .fa, #ltple-wrapper #sidebar .fab, #ltple-wrapper #sidebar .fas, #ltple-wrapper #sidebar .far{';
					
					$style .='color:'.$this->settings->navbarColor . 'b8;';			
				
				$style .='}';
				
				$style .= '.badge, .btn, .btn:hover, .btn:focus, .btn:active, .btn.active, .btn:active:focus, .btn:active:hover, .btn.active:focus, .btn.active:hover, .open > .btn.dropdown-toggle, .open > .btn.dropdown-toggle:focus, .open > .btn.dropdown-toggle:hover, .btn.btn-default, .btn.btn-default:hover, .btn.btn-default:focus, .btn.btn-default:active, .btn.btn-default.active, .btn.btn-default:active:focus, .btn.btn-default:active:hover, .btn.btn-default.active:focus, .btn.btn-default.active:hover, .open > .btn.btn-default.dropdown-toggle, .open > .btn.btn-default.dropdown-toggle:focus, .open > .btn.btn-default.dropdown-toggle:hover, .navbar .navbar-nav > li > a.btn, .navbar .navbar-nav > li > a.btn:hover, .navbar .navbar-nav > li > a.btn:focus, .navbar .navbar-nav > li > a.btn:active, .navbar .navbar-nav > li > a.btn.active, .navbar .navbar-nav > li > a.btn:active:focus, .navbar .navbar-nav > li > a.btn:active:hover, .navbar .navbar-nav > li > a.btn.active:focus, .navbar .navbar-nav > li > a.btn.active:hover, .open > .navbar .navbar-nav > li > a.btn.dropdown-toggle, .open > .navbar .navbar-nav > li > a.btn.dropdown-toggle:focus, .open > .navbar .navbar-nav > li > a.btn.dropdown-toggle:hover, .navbar .navbar-nav > li > a.btn.btn-default, .navbar .navbar-nav > li > a.btn.btn-default:hover, .navbar .navbar-nav > li > a.btn.btn-default:focus, .navbar .navbar-nav > li > a.btn.btn-default:active, .navbar .navbar-nav > li > a.btn.btn-default.active, .navbar .navbar-nav > li > a.btn.btn-default:active:focus, .navbar .navbar-nav > li > a.btn.btn-default:active:hover, .navbar .navbar-nav > li > a.btn.btn-default.active:focus, .navbar .navbar-nav > li > a.btn.btn-default.active:hover, .open > .navbar .navbar-nav > li > a.btn.btn-default.dropdown-toggle, .open > .navbar .navbar-nav > li > a.btn.btn-default.dropdown-toggle:focus, .open > .navbar .navbar-nav > li > a.btn.btn-default.dropdown-toggle:hover{';
				
					$style .='background-color:' . $this->settings->navbarColor . 'b8;';
					$style .='border-color:' . $this->settings->navbarColor . ';';
			
				$style .='}';
			}
			
			$style .= ' .bs-callout-primary h4{';
			
				$style .='color:'.$this->settings->linkColor . ' !important;';
			
			$style .='}';
			
			$style .='footer#ltple-footer h4 {';
			
				$style .='border-bottom: 1px solid '.$this->settings->mainColor . ' !important;';
			
			$style .='}';
			
			$style .=' .gallery_type_title {';
			
				$style .='color: ' . $this->settings->linkColor . ' !important;';
				$style .='border: none !important;';
				$style .='background-color: #fdfdfd !important;';
				$style .='font-size:13px !important;';
				$style .='box-shadow: 0 1px 3px 0 rgba(0,0,0,.2), 0 1px 1px 0 rgba(0,0,0,.14), 0 2px 1px -1px rgba(0,0,0,.12);';
				$style .='height:41px !important;';
				$style .='padding:7px 10px !important;';
				$style .='text-transform: uppercase;';
					
			$style .='}';
			
			$style .='.gallery_head {';
				
				$style .='background-color:' . $this->settings->navbarColor . 'b8 !important;';
				$style .='color:#fff !important;';
				$style .='margin-bottom:1px!important';
			
			$style .='}';
			
			$style .='#plan_table table {';
				
				$style .='font-size: 16px;';
				$style .='width: 100%;';
				
			$style .='}';
			
			$style .='#plan_table table .popover-title, #plan_table table .popover-content {';
				
				$style .='color:#444;';
				
			$style .='}';
			
			$style .='#plan_table td {';
				
				$style .='padding:10px;';
				
			$style .='}';
			
			$style .='#plan_table table th {';
			
				$style .='background-color: ' . $this->settings->navbarColor . 'b8;';
				$style .='color: #fff;';
				$style .='font-weight: bold;';
				
			$style .='}';
		
			$style .='#plan_table table .badge{';
			
				$style .='font-size: 17px;';
				$style .='padding: 2px 8px;';
				$style .='border-radius: 5px;';
				$style .='line-height: 15px;';
				$style .='margin-top: -2px;';
				
			$style .='}';
			
			$style .='#plan_table table th .badge{';
			
				$style .='background-color: ' . $this->settings->navbarColor . ';';
				$style .='color:#fff;';
				
			$style .='}';
			
			$style .='#plan_table table td .badge{';
			
				$style .='background-color: ' . $this->settings->navbarColor . 'b8;';
				$style .='color: #fff;';
				
			$style .='}';
			
			$style .='#plan_table table td {';
			
				$style .='color: ' . $this->settings->linkColor . ';';
				
			$style .='}';
			
			$style .='#plan_table .plan_section {';
				
				$style .='color: '.$this->settings->mainColor . ';';
				$style .='font-size: 19px;';
				$style .='font-weight: normal;';
				$style .='display: block;';
				$style .='cursor: pointer;';
				$style .='width: 100%;';
				$style .='text-align: left;';
				$style .='border: none;';
				$style .='background: #fff;';
				$style .='padding: 20px;';
				$style .='margin: 15px 0 15px 0;';
				$style .='box-shadow: 0 1px 3px 0 rgba(0,0,0,.2), 0 1px 1px 0 rgba(0,0,0,.14), 0 2px 1px -1px rgba(0,0,0,.12);';
			
			$style .='}';
			
			if( is_plugin_active('wpforo/wpforo.php') ){
				
				$style .=' #wpforo-wrap .wpfl-1 .wpforo-category, #wpforo-wrap .wpfl-2 .wpforo-category, #wpforo-wrap .wpfl-3 .wpforo-category {';
				
					$style .='background-color: '.$this->settings->mainColor . ' !important;';
					 
				$style .='}';
			} 
		}
		
		if( !empty($this->settings->linkColor) ){
			
			$style .=' a, .colortext, code, .infoareaicon, .fontawesome-icon.circle-white, .wowmetaposts span a:hover, h1.widget-title, .testimonial-name, .mainthemetextcolor, .primarycolor, footer#ltple-footer a:hover, .icon-box-top h1:hover, .icon-box-top.active a h1{';
				
				$style .='color:'.$this->settings->linkColor . ';';
				
			$style .='}';				
		}	

		return $style;
	}
	
	/**
	 * Load frontend Javascript.
	 * @access  public
	 * @since   1.0.0
	 * @return  void
	 */
	public function enqueue_scripts () {
		
		if( $this->in_ui() ){

			wp_register_script('jquery-notify', esc_url( $this->assets_url ) . 'js/notify.js', array('jquery'), $this->_version);
			wp_enqueue_script('jquery-notify' );
		}
		
		$framework = LTPLE_Editor::get_framework('css');
		
		wp_register_script($this->_token . '-client-ui', esc_url( $this->assets_url ) . 'js/client-ui.js', array( 'jquery', 'jquery-touch-punch', 'jquery-ui-dialog', 'jquery-ui-sortable' ), $this->_version);
		wp_enqueue_script( $this->_token . '-client-ui' );		
		
		wp_register_script($this->_token . '-bootstrap-js', esc_url( $this->assets_url ) . 'js/'.$framework.'.min.js', array( 'jquery' ), $this->_version);
		wp_enqueue_script( $this->_token . '-bootstrap-js' );

		if( $this->inWidget ){

			wp_register_script($this->_token . '-widget', '', array( $this->_token . '-client-ui',$this->_token . '-bootstrap-js') );
			wp_enqueue_script($this->_token . '-widget' );
			wp_add_inline_script($this->_token . '-widget', $this->get_widget_script() );
		}
		
		wp_register_script($this->_token . '-lazyload', esc_url( $this->assets_url ) . 'js/lazyload.min.js', array( 'jquery' ), $this->_version);
		wp_enqueue_script( $this->_token . '-lazyload' );	

	} // End enqueue_scripts ()

	public function get_widget_script(){
		
		$script = '';
		
		if( $this->modalId ){
		
			$script .= ';(function($){' . PHP_EOL;
				
				$script .= 'if ( window.self !== window.top ) {' . PHP_EOL;
				
					//TODO append close bottom from here
				
					$script .= '$(".close_widget").on("click",function(){' . PHP_EOL;

						// hide parent iframe
						
						$script .= '$("#'.$this->modalId.'", window.parent.document).hide();' . PHP_EOL;

					$script .= '});' . PHP_EOL;
					
				$script .= '}' . PHP_EOL;
				
			$script .= '})(jQuery);' . PHP_EOL;
		}

		return $script;
	}

	/**
	 * Load admin CSS.
	 * @access  public
	 * @since   1.0.0
	 * @return  void
	 */
	public function get_logo_img_attributes( $url ){
		
		$width = $height = 0;
		
		if( $attachment_id = attachment_url_to_postid($url) ){
			
			if( $src = wp_get_attachment_image_src($attachment_id,'full') ){
				
				$width  = intval($src[1]);
				$height = intval($src[2]);
			}
		}
		elseif( strpos($url,$this->assets_url) === 0 ){
			
			$path = $this->assets_dir . '/' . ltrim(substr($url,strlen($this->assets_url)),'/');
			
			if( file_exists($path) && ( $size = @getimagesize($path) ) ){
				
				$width  = intval($size[0]);
				$height = intval($size[1]);
			}
		}
		
		return $width > 0 && $height > 0 ? ' width="' . $width . '" height="' . $height . '"' : '';
	}
	
	public function admin_enqueue_styles ( $hook = '' ) {
	 
		wp_register_style( $this->_token . '-server-admin', esc_url( $this->assets_url ) . 'css/admin.css', array(), $this->_version );
		wp_enqueue_style( $this->_token . '-server-admin' );
	}
    
	public function ui_enqueue_styles(){
		
		$deps = array();
		
		if( $this->in_ui() ){
			
			wp_enqueue_style( 'jquery-ui-dialog' );
	
			wp_register_style( $this->_token . '-jquery-ui', esc_url( $this->assets_url ) . 'css/jquery-ui.css', array(), $this->_version );
			wp_enqueue_style( $this->_token . '-jquery-ui' );
		
			wp_register_style( $this->_token . '-client-ui', esc_url( $this->assets_url ) . 'css/client-ui.css', array($this->_token . '-jquery-ui'), $this->_version );
			wp_enqueue_style( $this->_token . '-client-ui' );
		
			$deps[] = $this->_token . '-jquery-ui';
		}
		
		wp_register_style( $this->_token . '-client-ui', esc_url( $this->assets_url ) . 'css/client-ui.css', $deps, $this->_version );
		wp_enqueue_style( $this->_token . '-client-ui' );
	}
	
	/**
	 * Load admin Javascript.
	 * @access  public
	 * @since   1.0.0
	 * @return  void
	 */
	public function admin_enqueue_scripts ( $hook = '' ) {
		
		wp_enqueue_script('jquery-ui-sortable');
	
		wp_register_script( $this->_token . '-client-admin', esc_url( $this->assets_url ) . 'js/admin.js', array( 'jquery' ), $this->_version);
		wp_enqueue_script( $this->_token . '-client-admin' );

		wp_register_script($this->_token . '-lazyload', esc_url( $this->assets_url ) . 'js/lazyload.min.js', array( 'jquery' ), $this->_version);
		wp_enqueue_script( $this->_token . '-lazyload' );
		
		wp_register_style( $this->_token . '-toggle-switch', esc_url( $this->assets_url ) . 'css/toggle-switch.css', array(), $this->_version );
		wp_enqueue_style( $this->_token . '-toggle-switch' );

	} // End admin_enqueue_scripts ()
	
	public function get_login_logo(){
		
		echo'<style type="text/css">';
		
			echo'#login h1 a, .login h1 a {';
			
				if( !empty($this->settings->options->logo_url) ){
					
					echo'background-image:url('.$this->settings->options->logo_url.');';
					echo'background-repeat:no-repeat;';
				}
				else{
					
					echo'display:none;';
				}
				
			echo'}';
			
		echo'</style>';		
	}
	
	public function get_login_logo_url() {
		
		return home_url();
	}
	
	public function get_login_header_text() {
		
		return get_bloginfo('name');
	}
		
	/**
	 * Load plugin localisation
	 * @access  public
	 * @since   1.0.0
	 * @return  void
	 */
	public function load_localisation () {
		
		load_plugin_textdomain( 'live-template-editor-client', false, dirname( plugin_basename( $this->file ) ) . '/lang/' );
	
	} // End load_localisation ()

	/**
	 * Load plugin textdomain
	 * @access  public
	 * @since   1.0.0
	 * @return  void
	 */
	public function load_plugin_textdomain() {
	    $domain = 'live-template-editor-client';

	    $locale = apply_filters( 'plugin_locale', get_locale(), $domain );

	    load_textdomain( $domain, WP_LANG_DIR . '/' . $domain . '/' . $domain . '-' . $locale . '.mo' );
	    load_plugin_textdomain( $domain, false, dirname( plugin_basename( $this->file ) ) . '/lang/' );
	}

	/**
	 * Main LTPLE_Client Instance
	 *
	 * Ensures only one instance of LTPLE_Client is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @static
	 * @see LTPLE_Client()
	 * @return Main LTPLE_Client instance
	 */
	public static function instance( $file = '', $version = '1.0.0' ) {
		
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self( $file, $version );
		}
		return self::$_instance;
	}

	/**
	 * Cloning is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __clone() {
		_doing_it_wrong( __FUNCTION__, __( 'Cheatin&#8217; huh?' ), $this->_version );
	}

	/**
	 * Unserializing instances of this class is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, __( 'Cheatin&#8217; huh?' ), $this->_version );
	}

	/**
	 * Installation. Runs on activation.
	 * @access  public
	 * @since   1.0.0
	 * @return  void
	 */
	public static function install() {
		
		// store version number
		
		//$this->_log_version_number();
	}

	/**
	 * Log the plugin version number.
	 * @access  public
	 * @since   1.0.0
	 * @return  void
	 */
	private function _log_version_number() {
		
		update_option( $this->_token . '_version', $this->_version );
	}
}