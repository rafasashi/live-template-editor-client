<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class LTPLE_Client_Editor { 
	
	public $parent;
	
	private $actions;
	
	/**
	 * Constructor function
	 */ 
	 
	public function __construct( $parent ) {
		
		$this->parent = $parent;
		
		add_filter('ltple_loaded', array( $this, 'init_editor' ));
        
        add_filter('ltple_element_active','__return_true');
		
		add_filter('query_vars', function( $query_vars ){
			
			if(!in_array('editor',$query_vars)){
				
				$query_vars[] = 'editor';
			}
			
			if(!in_array('edit',$query_vars)){
				
				$query_vars[] = 'edit';
			}
			
			return $query_vars;
			
		}, 1);
		
		// api tokens in the account settings, below Permissions (manager, priority 10)

		add_action('ltple_account_settings_sidebar', array( $this, 'add_api_tokens_sidebar' ),20,1);

		add_filter('ltple_search_pages', array( $this, 'add_search_pages' ),10,1);

		add_action('ltple_account_settings_api-tokens', array( $this, 'render_api_tokens_panel' ));

		add_filter('ltple_editor_frontend', array( $this, 'get_editor' ),1);
		
		add_filter('ltple_editor_iframe_url', array( $this, 'filter_iframe_url' ),1,2);	
		
		add_filter('ltple_editor_dashboard_url', array( $this, 'filter_dashboard_url' ),1);	
		
		add_filter('ltple_editor_settings_url', array( $this, 'filter_settings_url' ),1);	
		
		add_filter('ltple_editor_edit_url', array( $this, 'filter_edit_url' ),1);	
				
		add_filter('ltple_editor_elements', array( $this, 'filter_elements' ),1,2);	
				
		add_filter('ltple_right_editor_navbar', array( $this, 'filter_right_navbar' ),1);

		add_filter('ltple_editor_nav_style', array( $this, 'filter_nav_style' ),1);			
		
		add_filter('ltple_editor_export_buttons', array( $this, 'filter_export_buttons' ),9999,2);
		
		add_filter('ltple_editor_navbar_settings', array( $this, 'filter_navbar_settings' ),1);
		
		add_filter('ltple_editor_js_settings', array( $this, 'filter_js_settings' ),1,2);	

		add_filter('ltple_editor_script', array( $this, 'filter_editor_script' ),0,2);
		
		add_filter('ltple_editor_media_lib_url', function($url,$layer){
			
			if( !is_admin() || $this->parent->layer->is_app_output($layer->output) ){
				
				$url = $this->parent->urls->media . '?output=widget&section=images';
			}
			
			return $url;

		},0,2);
		
		add_filter('ltple_editor_bookmark_lib_url', function($url,$layer){
			
			if( !is_admin() ){
				
				$url = $this->parent->urls->media . 'user-payment-urls/?output=widget';
			}

			return $url;
			
		},0,2);
	}
	
	public function init_editor(){
		
		// add rewrite rules
		
		add_rewrite_rule(

			'edit/?$',
			'index.php?edit=editor',
			'top'
		);

		// public api documentation: /{editor}/api/

		if( $slug = $this->get_editor_slug() ){

			add_rewrite_rule(

				'^' . preg_quote($slug,'/') . '/api/?$',
				'index.php?pagename=' . $slug . '&editor=api',
				'top'
			);

			// new rule: flushed once per editor slug

			add_action('wp_loaded',function() use($slug){

				if( get_option('ltple_api_doc_rule') !== $slug ){

					flush_rewrite_rules(false);

					update_option('ltple_api_doc_rule',$slug,false);
				}
			});
		}
	}

	/**
	 * Public api documentation
	 */

	public function get_editor_slug(){

		return !empty($this->parent->urls->editorSlug) ? $this->parent->urls->editorSlug : '';
	}

	public function get_api_doc_url(){

		return !empty($this->parent->urls->editor) ? $this->parent->urls->editor . 'api/' : '';
	}

	public function is_api_doc(){

		return get_query_var('editor') == 'api';
	}

	/**
	 * Bootstrap 5 pages showing the bootstrap 3 navbar of the client (api doc):
	 * grid, floats, glyphicons (with the font awesome of the theme) and dropdowns
	 */

	public function enqueue_bootstrap_5_compat(){

		add_action('wp_enqueue_scripts',function(){

			wp_register_style('ltple-bs5-compat',false,array());
			wp_enqueue_style('ltple-bs5-compat');

			wp_add_inline_style('ltple-bs5-compat','
				#navbar_2{display:flex;flex-wrap:nowrap;align-items:center;}
				#navbar_2 > div{display:flex;flex-wrap:nowrap;align-items:center;min-width:0;}
				#navbar_2 > .col-xs-6{flex:0 0 auto;width:50%;}
				@media (min-width:768px){
					#navbar_2 > .col-sm-9{flex:0 0 auto;width:75%;}
					#navbar_2 > .col-sm-3{flex:0 0 auto;width:25%;}
				}
				#navbar_2 > .text-right{justify-content:flex-end;}
				#navbar_2 > div > *{flex:0 0 auto;}
				#navbar_2 ul:not(.dropdown-menu){display:flex;flex-wrap:nowrap;align-items:center;margin:0;padding:0;list-style:none;}
				#navbar_2 ul:not(.dropdown-menu) > li{list-style:none;}
				#navbar_2 .dropdown-menu{padding-left:0;}
				#navbar_2 .pull-left{float:none!important;}
				#navbar_2 form{margin:0;}
				.text-right{text-align:right!important;}
				.text-left{text-align:left!important;}
				.pull-left{float:left!important;}
				.pull-right{float:right!important;}
				.hidden-xs{display:none!important;}
				@media (min-width:768px){.hidden-xs{display:inline-block!important;}}
				.glyphicon{display:inline-block;font-family:"Font Awesome 5 Free";font-weight:900;font-style:normal;line-height:1;-webkit-font-smoothing:antialiased;}
				.glyphicon-plus:before{content:"\\f067";}
				.glyphicon-cog:before{content:"\\f013";}
				.glyphicon-refresh:before{content:"\\f021";}
				.glyphicon-align-left:before{content:"\\f036";}
				.glyphicon-hand-right:before{content:"\\f0a4";}
				.glyphicon-exclamation-sign:before{content:"\\f06a";}
				.caret{display:inline-block;width:0;height:0;margin-left:2px;vertical-align:middle;border-top:4px solid;border-right:4px solid transparent;border-left:4px solid transparent;}
				.dropdown-menu-right{right:0;left:auto;}
			');

			wp_register_script('ltple-bs5-compat','',array('jquery'),false,true);
			wp_enqueue_script('ltple-bs5-compat');

			// bootstrap 5 reads data-bs-toggle, the markup has data-toggle

			wp_add_inline_script('ltple-bs5-compat','
				document.querySelectorAll("[data-toggle=dropdown]").forEach(function(el){
					el.setAttribute("data-bs-toggle","dropdown");
				});
				document.querySelectorAll(".dropdown-menu-right").forEach(function(el){
					el.classList.add("dropdown-menu-end");
				});
			');

		},100001);
	}

	/**
	 * API tokens: /{account}/?tab=api-tokens
	 */

	public function get_api_tokens_url(){

		return !empty($this->parent->urls->account) ? $this->parent->urls->account . '?tab=api-tokens' : '';
	}

	protected function get_tokens(){

		if( !class_exists('LTPLE_Editor') ) return null;

		$editor = LTPLE_Editor::instance();

		return !empty($editor->tokens) && method_exists($editor->tokens,'get_form_fields') ? $editor->tokens : null;
	}

	public function add_api_tokens_sidebar($currentTab){

		if( !$this->get_tokens() ) return;

		echo '<li' . ( $currentTab == 'api-tokens' ? ' class="active"' : '' ) . '><a href="' . esc_url($this->get_api_tokens_url()) . '"><span class="fas fa-code"></span> API Tokens</a></li>';
	}

	public function add_search_pages($pages){

		if( $this->get_tokens() ){

			$pages[] = array(
			
				'title' 	=> 'API Tokens',
				'url' 		=> $this->get_api_tokens_url(),
				'icon' 		=> 'fas fa-code',
				'section' 	=> 'Account',
				'keywords' 	=> array('developer', 'keys', 'access', 'agent', 'script', 'integration', 'ai'),
			);
		}

		return $pages;
	}

	public function render_api_tokens_panel(){

		if( !$tokens = $this->get_tokens() ) return;

		$user_id 	= get_current_user_id();
		$url 		= $this->get_api_tokens_url();
		$doc_url 	= $this->get_api_doc_url();
		$format 	= get_option('date_format') . ' ' . get_option('time_format');

		echo '<div class="tab-pane active" id="api-tokens" style="margin:10px 20px;">';

			echo '<h3>API Tokens</h3>';

			echo '<p>A token lets an AI agent or a script edit your projects through the Live Editor API on your behalf, without sharing your password. Keep it secret: anyone with your token can change your projects.</p>';

			if( !$tokens->can_have_token($user_id) ){

				echo '<div class="alert alert-warning">Your account is not allowed to use API tokens.</div>';

				echo '</div>';

				return;
			}

			// new token, shown once

			if( $token = $tokens->pull_new_token($user_id) ){

				echo '<div class="alert alert-success">';

					echo '<p><strong>Copy your new token now, it will not be shown again.</strong></p>';

					echo '<div class="input-group" style="margin-top:10px;">';

						echo '<input type="text" readonly class="form-control" id="ltple-api-token-value" value="' . esc_attr($token) . '" onclick="this.select();" style="font-family:monospace;">';

						echo '<span class="input-group-btn"><button type="button" class="btn btn-default" onclick="var i=document.getElementById(\'ltple-api-token-value\');i.select();navigator.clipboard?navigator.clipboard.writeText(i.value):document.execCommand(\'copy\');this.textContent=\'Copied\';">Copy</button></span>';

					echo '</div>';

				echo '</div>';
			}

			// current token

			$status = $tokens->get_status($user_id);

			echo '<div style="background:#fff;border:1px solid #ddd;border-radius:4px;padding:15px 20px;margin:15px 0;">';

				if( !$status['exists'] ){

					echo '<p>You have no API token yet.</p>';
				}
				elseif( $status['expired'] ){

					echo '<div class="alert alert-danger">Your token ending in <code>' . esc_html($status['hint']) . '</code> expired on ' . esc_html(wp_date($format,$status['expires'])) . '. Reset it and give the new token to your agent.</div>';
				}
				else{

					if( !empty($status['expires_soon']) ){

						echo '<div class="alert alert-warning">Your token expires in ' . esc_html(human_time_diff(time(),$status['expires'])) . '. Reset it before then and give the new token to your agent.</div>';
					}

					echo '<table class="table" style="margin-bottom:10px;">';

						echo '<tr><th style="width:140px;">Token</th><td>ending in <code>' . esc_html($status['hint']) . '</code></td></tr>';
						echo '<tr><th>Created</th><td>' . esc_html(wp_date($format,$status['created'])) . '</td></tr>';
						echo '<tr><th>Expires</th><td>' . esc_html(wp_date($format,$status['expires'])) . '</td></tr>';
						echo '<tr><th>Last used</th><td>' . ( !empty($status['used']) ? esc_html(wp_date($format,$status['used'])) : 'Not used yet' ) . '</td></tr>';

					echo '</table>';
				}

				// generate / reset and revoke, posted to admin-post.php then back here

				echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;">';

					echo $tokens->get_form_fields($url);

					echo '<button type="submit" name="task" value="generate" class="btn btn-primary btn-sm"' . ( $status['exists'] ? ' onclick="return confirm(\'Reset the token? The current one stops working immediately.\');"' : '' ) . '>' . ( $status['exists'] ? 'Reset Token' : 'Generate Token' ) . '</button> ';

					if( $status['exists'] ){

						echo '<button type="submit" name="task" value="revoke" class="btn btn-default btn-sm" onclick="return confirm(\'Revoke the token? Agents using it lose access immediately.\');">Revoke</button>';
					}

				echo '</form>';

			echo '</div>';

			// how to use it

			echo '<p class="text-muted">Tokens are valid ' . esc_html(human_time_diff(0,$tokens->get_lifetime())) . '. Send it in the <code>Authorization: Bearer</code> header (or <code>X-LTPLE-Token</code>) to <code>' . esc_html(untrailingslashit(rest_url(LTPLE_Editor_API::$namespace))) . '</code>. You can edit your own projects while your license is active.</p>';

			if( !empty($doc_url) ){

				echo '<p><a class="btn btn-default btn-sm" href="' . esc_url($doc_url) . '">API documentation</a></p>';
			}

		echo '</div>';
	}

	/**
	 * Doc settings of the user projects: no default types (templates, elements),
	 * they are documented in the admin
	 */

	public function get_api_doc_args(){

		$types = $this->parent->layer->get_user_import_types();

		return array(

			'post_types' 	=> $types,
			'roles' 		=> array('user'),
			'libraries' 	=> false,
			'example' 		=> array(

				'id' 		=> 123,
				'type' 		=> !empty($types[0]) ? $types[0] : 'user-layer',
				'title' 	=> 'My landing page',
				'fields' 	=> array(),
			),
			'id_hint' 		=> 'the uri parameter of the editor url (/edit/?uri=123)',
			'button_class' 	=> 'btn btn-outline-secondary btn-sm',
			'primary_class' => 'btn btn-primary btn-sm',
			'login_url' 	=> wp_login_url($this->get_api_doc_url()),
			'token_url' 	=> $this->get_api_tokens_url(),
		);
	}

	public function render_api_doc(){

		$editor = LTPLE_Editor::instance();

		if( empty($editor->api) || !method_exists($editor->api,'render_doc') ) return;

		echo '<div class="ltple-api-doc-page" style="padding:20px 15px;">';

			$editor->api->render_doc($this->get_api_doc_args());

		echo '</div>';
	}
	
	public function get_editor($layer){
		
		if( $slug = get_query_var('edit') ){
			
			if( !empty($_REQUEST['uri']) ){
				
				if( !empty($_REQUEST['lk']) ){
					
					if(  !empty($_POST['domId']) ){
						
						if( !empty($_POST['base64']) ){
						
							// handle cropped image upload
						
							echo LTPLE_Editor::upload_base64_image($layer, $_POST['domId'], $_POST['base64'],'editor');
						}
						elseif( !empty($_POST['url']) ){
							
							$crop = !empty($_POST['crop']) ? json_decode(stripslashes($_POST['crop']),true) : false;
							
							echo LTPLE_Editor::upload_image_url($layer, $_POST['domId'], $_POST['url'], $crop);
						}
					}
					elseif( $user_email = $this->parent->plan->get_license_holder_email($this->parent->user) ){
						
                        LTPLE_Editor::get_remote_script($layer,array(
							
							'key'		=> sanitize_title($_GET['lk']),
							'user'		=> $this->parent->ltple_encrypt_str($user_email),
							'is_local' 	=> $this->parent->layer->is_local ? true : false,				
							'plan_url'	=> $this->parent->urls->plans,
						
						));
						
						echo 'Malformed request...';
					}
                    else{
                        
                        echo 'Login to use the service';
                    }
				}
				elseif( $this->parent->plan->user_has_layer($layer->ID) ){
                    
					if( isset($_REQUEST['action']) && $_REQUEST['action'] == 'edit' ){
                        
						wp_register_script('jquery-validate', esc_url( $this->parent->assets_url ) . 'js/jquery.validate.js', array( 'jquery' ), $this->parent->_version );
						wp_enqueue_script('jquery-validate');
						
						wp_register_script( $this->parent->_token . '-editor-panel', '', array( 'jquery','jquery-notify','jquery-validate' ) );
						wp_enqueue_script( $this->parent->_token . '-editor-panel' );
						wp_add_inline_script( $this->parent->_token . '-editor-panel', $this->get_editor_panel_script());
								
						wp_register_style( $this->parent->_token . '-editor-panel', false, array());
						wp_enqueue_style(  $this->parent->_token . '-editor-panel' );
						wp_add_inline_style( $this->parent->_token . '-editor-panel', $this->get_editor_panel_style());
						
						$layer_type = $this->parent->layer->get_layer_type($_REQUEST['uri']);

						if( in_array($layer_type->output,array(
						
							'hosted-page',
							'home-page',
							
						))){
							
							add_action('ltple_list_sidebar',array($this->parent->profile,'get_sidebar'),10,3);
						}
						else{
							
							add_action('ltple_list_sidebar',array($this->parent->dashboard,'get_sidebar'),10,3);
						}

						include( $this->parent->views . '/editor-panel.php' );
					}
                    else{
                        
                        $layer_plan = $this->parent->plan->get_layer_plan( $layer->ID, 'min' );
                       
                        if( $layer->is_storable && !isset($_GET['quick']) && ( $layer->post_type == 'cb-default-layer' || $layer->is_media ) && ( !$this->parent->user->can_edit || !isset($_GET['edit']) ) ){
                           
                            if( !isset($_GET['period_refreshed']) && $layer_plan['amount'] > 0 && $this->parent->user->remaining_days < 0 ){
                                
                                include( $this->parent->views . '/subscription-refresh.php' );
                            }
                            else{
                                
                                include( $this->parent->views . '/editor-starter.php' );
                            }
                        }
                        else{
                            
                            if( $layer->post_type != 'cb-default-layer' && $layer_plan['amount'] > 0 && !$this->parent->user->plan["info"]["total_price_amount"] > 0 ){
                                
                                echo'<div class="col-xs-12 col-sm-12 col-lg-8" style="padding:20px;min-height:500px;">';
                                    
                                    echo '<div class="alert alert-warning">You need a paid plan to edit this template...</div>';

                                echo'</div>';
                            }
                            elseif( $this->parent->layer->is_editable_output($layer->output) ){
                                
                                if( $layer_plan['amount'] > 0 && $this->parent->user->remaining_days < 0 && $this->parent->user->plan["info"]["total_price_amount"] > 0 ){
                                    
                                    //check license
                                    
                                    if( !isset($_GET['period_refreshed']) ){
                                        
                                        // refresh user period
                                        
                                        $this->parent->plan->refresh_license_period($this->parent->user->ID);
                                        
                                        // redirect url
                                        
                                        $url = add_query_arg( array(
                                            
                                            'period_refreshed' => '',
                                            
                                        ),$this->parent->urls->current);
                                        
                                        wp_redirect($url);
                                        exit;
                                    }
                                    else{
                                        
                                        echo'<div class="col-xs-12 col-sm-12 col-lg-8" style="padding:20px;min-height:500px;">';
                                            
                                            echo '<div class="alert alert-warning">Your license is expired, please renew it via the plan page or contact us...</div>';

                                        echo'</div>';
                                    }
                                }
                                elseif( !$this->parent->layer->is_app_output($layer->output) && !empty($layer->form) && is_array($layer->form) && empty($_POST) && empty($layer->html) ){
                                   
                                    include( $this->parent->views . '/editor-form.php' );
                                }
                                else{
                                    
                                    do_action('ltple_include_editor');
                                }
                            }
                            else{
                                
                                echo'<div class="col-xs-12 col-sm-12 col-lg-8" style="padding:20px;min-height:500px;">';
                                    
                                    echo '<div class="alert alert-warning">This template is not editable...</div>';

                                echo'</div>';		
                            }
                        }
                    }
				}
				else{
					
					include( $this->parent->views . '/restricted.php' );
				}
				
				exit;
			}
		}
	}
	
	public function get_editor_panel_script(){
		
		$script = '
		
			;(function($){
			
				$(document).ready(function(){
					
					$("#saveBtn").on("click",function(e){
						
						e.preventDefault();

						$("#savePostForm").trigger("submit");
					});
					
					$("#savePostForm").validate({
						
						invalidHandler: function(event, validator){
							
							$.notify("Missing field",{
								
								className: "error",
								position: "top center"
							});
						},
						submitHandler: function(form){

							$("#navLoader").css("display","inline-block");
							
							var action 	= $(form).attr("action");
							
							var data 	= $(form).serialize();

							$.ajax({
								
								type		: "POST",
								url			: action,
								cache		: false,
								data		: data,
								asych		: false,
								xhrFields	: {
									
									withCredentials: true
								},
								success	: function(data){
									
									try {
					
										data = JSON.parse(data);
									}
									catch(e){
										
										data = JSON.parse(JSON.stringify(data));
									}

									if( typeof data.message != typeof undefined ){
										
										// object response
										
										var message = data.message;
										
										if( typeof data.callback != typeof undefined ){
											
											eval(data.callback);
										}		
									}							
									else{
										
										// text response
										
										var message = data;
									}
									
									$.notify( message, {
										
										className: "success",
										position: "top center"
									});
									
									$("#navLoader").css("display","none");
								},
								error : function (request, status, error) {
									
									//console.log(request);
									
									// display message
									
									$.notify( "Error saving settings...", {
										
										className: "danger",
										position: "top center"
									});
									
									$("#navLoader").css("display","none");
								}				
							});
						}
					});
				});
					
			})(jQuery);			
		';
		
		
		return $script;
	}

	public function get_editor_panel_style(){
		
		$css = '';
		
		$css .= '.editor-tab-panel-body {';
			
			$css .= 'min-height:380px;';
			$css .= 'padding:10px 0;';
			$css .= 'width:100%;';
			$css .= 'display:inline-block;';
			
		$css .= '}';
		
		$css .= '.editor-tab-panel-body #toolbar {';
			
			$css .= 'position:absolute;';
			
		$css .= '}';
		
		$css .= '.editor-tab-panel-body tr {
			
			background-color:#fff !important;
		}';
		
		$css .= '.editor-tab-panel-body td {
			
			border:none !important;
		}';
		
		$css .= '.editor-tab-panel-body .fixed-table-toolbar {
			
			margin:0 10px -7px 0 !important;
		}';
		
		$css .= '.editor-tab-panel-body th, .editor-tab-panel-body .fixed-table-pagination {
			
			display:none;
		}';
		
		$css .= '.editor-tab-actions  {
			
			position:absolute;
			margin:8px;
		}';
		
		$css .= '.editor-tab-actions .dropdown-menu li .label {
			
			font-size:11px;
			margin:0;
		}';
		
		$css .= '.editor-tab-actions .btn-primary, .editor-tab-actions .btn-primary:hover, .editor-tab-actions .btn-primary:active, .editor-tab-actions .btn-primary:visited {
		
			border: 1px solid ' . $this->parent->settings->mainColor . ' !important;
			color:' . $this->parent->settings->mainColor . ' !important;
			background:#fff !important;
			margin-right:5px;
            font-weight:bold;
		}';

		// validation errors
		
		$css .= 'label.error{
			color: #D95C5C;
			padding: 0 10px;
		}';
		
		$css .= 'input.error,select.error,textarea.error{
			color: #D95C5C !important;
			border-color: #D95C5C !important;
		}';
		
		$css .= 'input.error:focus,select.error:focus,textarea.error:focus{
			outline: auto !important;
			border-color: inherit;
			-webkit-box-shadow: none;
			box-shadow: none;
		}';		
		
		$css .= '.editor-tab-panel-body .form-group {
		
			margin-bottom:5px;
		}';	

		return $css;		
	}

	public function filter_iframe_url($url,$layer){
		
		$url = apply_filters('ltple_client_iframe_url',$this->parent->urls->edit . '?uri=' . $layer->ID . '&lk=' . $layer->key . '&_=' . $layer->token,$layer);

		return $url;
	}
	
	public function filter_dashboard_url($dashboard_url){
	
		$dashboard_url = $this->parent->urls->dashboard;
		
		return $dashboard_url;
	}
	
	public function filter_settings_url($post_id){
		
		return $this->parent->urls->get_edit_url($post_id);
	}
	
	public function filter_edit_url($post_id){
		
		return $this->parent->urls->get_edit_url($post_id);
	}	
	
	public function filter_elements($elemLibraries,$layer){
			
        if( !empty($layer->default_id) ){
            
            $defaultElements = get_post_meta( $layer->default_id, 'layerElements', true );
            
            if( !empty($defaultElements['name'][0]) ){
                
                $elemLibraries[] = $defaultElements;
            }
            
            $theme = $this->parent->profile->get_current_theme();
            
            $themeId = !empty($theme->ID) ? $theme->ID : 0;
            
            if( $libraries = LTPLE_Element::get_libraries(array($themeId,$layer->default_id),'element')  ){
                
                foreach( $libraries as $term ){
                    
                    $elements = LTPLE_Element::get_library_elements($term);

                    if( !empty($elements['name'][0]) ){
                        
                        $elemLibraries[] = $elements;
                    }
                } 
            }
        }
    
        if( !empty($elemLibraries) ){
            
            foreach( $elemLibraries as $e => $elements ){
                
                foreach( $elements['image'] as $i => $image ){
                
                    if( empty($image) ){
                
                        $elemLibraries[$e]['image'][$i] = $this->parent->assets_url . 'images/default-element.jpg';
                    }
                }
            }
        }
        
		return $elemLibraries;
	}
	
	/**
	 * Colours of the dashboard navbar for the navbar of the editor, none (grey bar) without a navbar colour
	 */

	public function filter_nav_style($style){

		$color = !empty($this->parent->settings->navbarColor) ? trim($this->parent->settings->navbarColor) : '';

		if( preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i',$color) && !empty($this->parent->dashboard) ){

			$style = $this->parent->dashboard->get_nav_style();
		}

		return $style;
	}

	public function filter_right_navbar($layer){

		// insert button
		
		if( $layer->output == 'image' ){
			
			// insert image button
			
			echo '<button style="margin-left:2px;margin-right:2px;border:none;background:#9C27B0;color:#fff;" id="elementsBtn" class="btn btn-sm pull-left" href="#" data-toggle="dialog" data-target="#LiveImgEditorElements" data-height="450" data-width="75%" data-resizable="false">Insert</button>';
	
			echo '<div id="LiveImgEditorElements" title="Elements library" style="display:none;">'; 
				echo '<div id="LiveImgEditorElementsPanel">';
					
					echo'<iframe data-src="' . $this->parent->urls->media . '?output=widget" style="border:0;width:100%;height:100%;position:absolute;top:0;bottom:0;right:0;left:0;"></iframe>';
					
				echo '</div>';
			echo '</div>';										
		}
	}
	
	public function filter_export_buttons($buttons,$layer){
		
		// download button
		
		if( empty($_GET['action']) || $_GET['action'] != 'edit' ){
			
			if( $layer->output == 'canvas' || $layer->output == 'image' || $layer->output == 'inline-css' || $layer->output == 'external-css' || $layer->is_element ){
		
				if( $layer->output == 'canvas' || $layer->output == 'image' ){
				
					$buttons['downloadImgBtn'] = '<span class="glyphicon glyphicon-export" aria-hidden="true"></span> Download image';
				}
				elseif( $this->parent->layer->is_html_output($layer->output) ){
					
					$buttons['downloadImgBtn'] = '<span class="glyphicon glyphicon-camera" aria-hidden="true"></span> Take a screenshot';
				}					
			}
		}

		return $buttons;
	}
	
	public function filter_navbar_settings($layer){
		
		$default_id = $this->parent->layer->get_default_id($layer->ID);
		
		if( $permalink = apply_filters('ltple_default_template_link',get_permalink($default_id),$default_id) ){
			
			echo'<li style="position:relative;">';
			
				echo '<a href="'.$permalink.'" target="_blank">Template Info</a>';
			
			echo'</li>';
		}
		
		if( $this->parent->user->can_edit ){
            
			if( !empty($layer->urls['backend']) ){
				
				echo'<li style="position:relative;">';
					
					echo '<a target="_blank" href="' . $layer->urls['backend'] . '"> Edit Backend <span class="label label-warning pull-right">admin</span></a>';

				echo'</li>';
			}
		}
	}
	
	public function filter_js_settings($js,$layer){
		
        $layer_type = $this->parent->layer->get_layer_type($layer);
        
        if( $layer->output == 'image' ){
			
			if( $layer->post_type == 'attachment' ){
				
				$attachment_url = wp_get_attachment_url($layer->ID );
			}
            elseif( !empty($layer_type) ){
                
                $attachments = $this->parent->layer->get_layer_attachments($layer->default_id,$layer_type->storage);
                
                if( $image = reset($attachments) ){
                    
                    if( $image->post_type == 'attachment' ){
                        
                        $attachment_url = wp_get_attachment_url($image->ID);
                    }
                    else{
                        
                        $attachment_url = trim(strip_tags(apply_filters('the_content',$image->post_content)));		
                    }
                }
            }
			
			$js .= ' var layerImageTpl = "' . LTPLE_Editor::get_image_proxy_url($attachment_url) . '";' . PHP_EOL;
		}
		else{
			
			$js .= ' var mediaLibUrl = "' . add_query_arg(array('in_editor'=>true),apply_filters('ltple_editor_media_lib_url','',$layer,$layer_type)) . '";'. PHP_EOL;
			
            $js .= ' var bookmarkUrl = "' . add_query_arg(array('in_editor'=>true),apply_filters('ltple_editor_bookmark_lib_url','',$layer,$layer_type)) . '";'. PHP_EOL;
        
            $js .= ' var layerForm = ' . json_encode($layer->form) . ';' . PHP_EOL;
        
			$js .= ' var layerJson = "' . base64_encode($this->parent->layer->layerJson) . '";' . PHP_EOL;
            
            // content based preview
            
            $content = $this->parent->layer->render_output($layer) . PHP_EOL;
           
            if( !$this->parent->layer->is_app_output($layer->output) ){
                            
                $content .= '<script id="LiveTplEditorClientScript">
                    document.addEventListener("DOMContentLoaded", function() {
                        document.querySelectorAll("a").forEach(function(link) {
                            link.addEventListener("click", function(ev) {
                                ev.preventDefault();
                                return false;
                            }, false);
                        });
                    });
                </script>' . PHP_EOL;
            }
            
            $js .= ' var layerContent = "' . base64_encode($content) . '";' . PHP_EOL;
        
			//include quick edit
			 
			if( isset($_GET['quick']) ){
				
				$js .= ' var quickEdit = true;' .PHP_EOL;
			}
			else{
				
				$user = $this->parent->get_current_user();
				
				if( !$user->plan['info']['total_price_amount'] > 0 ){
					
					$js .= ' var quickEdit = true;' .PHP_EOL;
				}
				else{
					
					$js .= ' var quickEdit = false;' .PHP_EOL;
				}
			}
			
			//include page def
			
			if( $this->parent->layer->pageDef != '' ){
				
				$js .= ' var pageDef = ' . $this->parent->layer->pageDef . ';' .PHP_EOL;
			}
			else{
				
				$js .= ' var pageDef = {};' .PHP_EOL;
			}
			
			//include line break setting

			$js .= ' var disableReturn 	= true;' .PHP_EOL;
			$js .= ' var autoWrapText 	= false;' .PHP_EOL;
		}

		return $js;
	}
	
	public function filter_editor_script($editor,$layer){
		
		return $editor;
	}
}
