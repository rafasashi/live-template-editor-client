<?php

	if ( ! defined( 'ABSPATH' ) ) exit;

	class LTPLE_Client_Ranking {
		
		var $parent;
		var $triggers;
		
		/**
		 * Constructor function
		 */
		 
		public function __construct ( $parent ) {

			$this->parent = $parent;
			
			$this->get_triggers();
			 
			if( !empty($this->triggers) ){
				
				foreach( $this->triggers as $group => $trigger ){
					
					foreach($trigger as $key => $data){
						
						add_action( $key, array( $this, 'add_triggered_stars') );
					}
				}
			}
			
			add_action( 'show_user_profile', array( $this, 'show_user_stars' ),24,1 );
			add_action( 'edit_user_profile', array( $this, 'show_user_stars' ),24,1 );
			
			add_action( 'edit_user_profile_update', array( $this, 'save_user_stars' ) );
		
			add_shortcode('ltple-client-ranking', array( $this , 'render_ranking_page' ) );
			
			add_action('ltple_menu_buttons', array( $this , 'add_menu_button' ) );

			// pages of the ranking found by the search of the sidebar of the dashboard

			add_filter('ltple_search_pages', array( $this, 'add_search_pages' ),10,1);

			// world ranking loaded after the page, see set_async_content() in client-ui.js

			add_action('rest_api_init', function(){

				register_rest_route( 'ltple-ranking/v1', '/world/', array(

					'methods' 	=> 'GET',
					'callback' 	=> array($this,'get_world_ranking_data'),
					'permission_callback' => '__return_true', // public, as the page
					'args' 		=> array(

						'r' => array(

							'default' 			=> 1,
							'sanitize_callback' => 'absint',
						),
					),
				));
			});
		}

		public function add_search_pages($pages){

			if( !$this->parent->settings->is_enabled('ranking') ) return $pages;

			$pages[] = array(

				'title' 	=> 'World Ranking',
				'url' 		=> $this->parent->urls->ranking . '?tab=world-ranking',
				'icon' 		=> 'fas fa-trophy',
				'section' 	=> 'Ranking',
				'keywords' 	=> array('ranking', 'stars', 'top profiles', 'leaderboard', 'rank'),
			);

			$pages[] = array(

				'title' 	=> 'Rules & Points',
				'url' 		=> $this->parent->urls->ranking . '?tab=ranking-rules',
				'icon' 		=> 'fas fa-list-ol',
				'section' 	=> 'Ranking',
				'keywords' 	=> array('stars', 'points', 'rules', 'earn stars', 'rewards'),
			);

			$pages[] = array(

				'title' 	=> 'My Referral urls',
				'url' 		=> $this->parent->urls->ranking . '?tab=my-ref-urls',
				'icon' 		=> 'fas fa-link',
				'section' 	=> 'Referral Tools',
				'keywords' 	=> array('referral', 'ref id', 'affiliate', 'share', 'links'),
			);

			$pages[] = array(

				'title' 	=> 'Invite Contacts',
				'url' 		=> $this->parent->urls->ranking . '?tab=invite-contacts',
				'icon' 		=> 'fas fa-user-plus',
				'section' 	=> 'Referral Tools',
				'keywords' 	=> array('invite', 'invitation', 'contacts', 'emails', 'friends'),
			);

			return $pages;
		}

		public function get_world_ranking_data($request){

			if( !$this->parent->settings->is_enabled('ranking') ){

				return new WP_Error('ranking_disabled','The ranking is disabled',array('status'=>404));
			}

			return array( 'html' => $this->get_world_ranking( max(1,intval($request['r'])) ) );
		}

		/**
		 * Table of the world ranking, one page of 100 profiles out of the top 1000
		 */
		public function get_world_ranking($page=1){

			$limit 	= 100;

			$max 	= 1000; // max items

			$total 	= ceil( $max / $limit ); // total pages

			$offset = ( ( $page -1 ) * $limit );

			if( $page > $total ) return '';

			$q = new WP_User_Query( array(
				'role' 			=> 'Subscriber',
				'number' 		=> $limit,
				'offset' 		=> $offset,
				'count_total'	=> false,
				'meta_query' 	=> array(

					array(

						'key' 		=> $this->parent->_base . 'stars',
						'value' 	=> 0,
						'compare' 	=> '>',
					),
					array(

						'key' 		=> 'ltple__last_seen',
						'value' 	=> 0,
						'compare' 	=> '>',
					),
					array(

						'relation' => 'OR',

						array(

							'key' 		=> $this->parent->_base . 'policy_about-me',
							'compare' 	=> 'NOT EXISTS',
						),
						array(

							'key' 		=> $this->parent->_base . 'policy_about-me',
							'value' 	=> 'on',
							'compare' 	=> 'LIKE',
						),
					)
				),
				'orderby' 		=> 'meta_value_num',
				'order' 		=> 'DESC',
			));

			if( empty($q->results) ) return '<div class="alert alert-info">No profiles ranked yet.</div>';

			$html = '';

			$pageLinks = paginate_links( array(

				'base' 		=> $this->parent->urls->ranking . '?tab=world-ranking%_%',
				'format' 	=> '&r=%#%',
				'prev_text' => __('&laquo; Previous'),
				'next_text' => __('Next &raquo;'),
				'total' 	=> $total,
				'current' 	=> $page,
				'end_size' 	=> 1,
				'mid_size' 	=> 5,
			));

			if($page > 1 ){

				$html .= '<h2>#'. ( $offset + 1 ) .' - #' . $limit * $page . ' Profiles</h2>';
			}
			else{

				$html .= '<h2>TOP '.$limit.' Profiles</h2>';
			}

			$html .= $pageLinks;

			$html .= '<table class="table table-striped table-bordered">';

				$html .= '<thead>';
					$html .= '<tr>';

						$html .= '<th style="background-color:#fff;font-weight: bold;font-size: 15px;width:6%; text-align:center;">Rank</th>';
						$html .= '<th style="background-color:#fff;font-weight: bold;font-size: 15px;text-align:left;">Profile</th>';
						$html .= '<th style="background-color:#fff;font-weight: bold;font-size: 15px;width:5%;text-align:center;">Site</th>';
						$html .= '<th style="background-color:#fff;font-weight: bold;font-size: 15px;width:10%;text-align:center;">Stars</th>';

					$html .= '</tr>';

				$html .= '</thead>';

				$html .= '<tbody>';

					foreach( $q->results as $id => $user ){

						$rank 	= $id + 1 + $offset;
						$stars 	= intval($user->{$this->parent->_base . 'stars'});

						$picture = $this->parent->image->get_avatar_url( $user->ID );

						$html .= '<tr>';

							$html .= '<td style="font-size:16px;font-weight:bold;text-align:center;"># '.$rank.'</td>';
							$html .= '<td style="font-size:15px;padding:1px;"><a href="' . esc_url($this->parent->urls->profile . $user->ID . '/') . '">' . '<img loading="lazy" src="' . esc_url($picture) . '" alt="" height="35" width="35" /> '. esc_html(ucfirst( $user->nickname )) . '</a></td>';
							$html .= '<td style="text-align:center;">'.( !empty($user->user_url) ? '<a target="_blank" rel="nofollow noopener" href="' . esc_url($user->user_url) . '"><span class="glyphicon glyphicon-new-window" aria-hidden="true"></span></a>' : '').'</td>';
							$html .= '<td style="text-align:center;"><span class="badge" style="font-size:15px;"><span class="fa fa-star" aria-hidden="true"></span> ' . $stars . '</span></td>';

						$html .= '</tr>';
					}

				$html .= '</tbody>';

			$html .= '</table>';

			$html .= $pageLinks;

			return $html;
		}
		
		public function add_menu_button(){

			if( $this->parent->settings->is_enabled('ranking') ){
				
				echo'<div class="pull-right" style="padding:0 3px;line-height:24px;">';
				
					echo'<a class="popover-btn" href="' . $this->parent->urls->ranking . '" role="button" data-html="true" data-toggle="popover" data-placement="bottom" data-trigger="hover" data-title="Stars" data-content="Your stars determine your rank in our World Ranking, give you visibility and drive traffic.">';
		  
						echo'<span class="badge" style="background-color: #fcfeff;color: #182f42;font-size: 11px;box-shadow: inset 0px 0px 1px #182f42;"><span class="fa fa-star" aria-hidden="true"></span>  ' . ( is_numeric($this->parent->user->stars) ? $this->parent->user->stars : 0 )  . '</span>';
					
					echo'</a>';
					
				echo'</div>';
			}			
		}
		
		public function render_ranking_page(){
			
			if( $this->parent->settings->is_enabled('ranking') ){
			
				ob_start();
				
				include($this->parent->views . '/navbar.php');
			
				include($this->parent->views . '/ranking.php');	
			
				return ob_get_clean();
			}
		}
		
		public function get_triggers(){
			
			include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
			
			$this->triggers = array();

			// register & login triggers
			
			$this->triggers['register & login']['user_register'] = array(
					
				'description' => 'when you register for the first time'
			);
			
			$this->triggers['register & login']['ltple_referred_click'] = array(
					
				'description' => 'when someone click on your referral url (daily unique IPs)'
			);			
			
			$this->triggers['register & login']['ltple_referred_registration'] = array(
					
				'description' => 'when someone register after visiting your referral url'
			);
			
			$this->triggers['register & login']['ltple_first_log_today'] = array(
					
				'description' => 'when you login for the first time in a day'
			);
			
			$this->triggers['register & login']['ltple_first_ref_log_today'] = array(
					
				'description' => 'when one of your referrals login for the first time in a day'
			);			
			
			// plan subscription
			/*
			$this->triggers['plan subscription']['ltple_free_plan_subscription'] = array(
					
				'description' => 'when you subscribe to a demo plan'
			);
			*/

			$this->triggers['plan subscription']['ltple_paid_plan_subscription'] = array(
				
				'description' => 'when you subscribe to a pro plan'
			);		
			
			// connected apps triggers
			
			$this->triggers['connected apps']['ltple_new_app_connected'] = array(
					
				'description' => 'when you connect any new App'
			);
			
			// forum triggers
			
			if( is_plugin_active('wpforo/wpforo.php') ){
				
				$this->triggers['forum interaction']['wpforo_after_add_topic'] = array(
						
					'description' => 'when you start a new topic on the forum'
				);

				$this->triggers['forum interaction']['wpforo_after_add_post'] = array(
						
					'description' => 'when you post a message on a forum topic'
				);						
			}
			elseif( is_plugin_active('bbpress/bbpress.php') ){
				
				$this->triggers['forum interaction']['bbp_new_topic'] = array(
						
					'description' => 'when you start a new topic on the forum'
				);

				$this->triggers['forum interaction']['bbp_new_reply'] = array(
						
					'description' => 'when you reply to a forum topic'
				);					
			}

			return true;
		}

		public function get_count( $user_id = null ){
			
			if( !is_numeric($user_id) ){
				
				$user_id = $this->parent->user->ID;
			}
			
			$stars = get_user_meta( $user_id, $this->parent->_base . 'stars', true );
			
			if(is_numeric($stars)){
				
				$stars = intval($stars);
			}
			else{
				
				// set first count
				
				$stars = 0;
				
				// set stars
				
				update_user_meta( $user_id, $this->parent->_base . 'stars', $stars );
			}
			
			if( $stars === 0 ){
				
				// TODO update stars
				
			}
			
			return $stars;
		}
		
		public function add_stars( $user_id, $stars ){
			
			if( is_numeric($user_id) ){
			
				if( !is_numeric($stars) ){
					
					$stars = get_option($stars);
				}
				
				if( is_numeric($stars) ){
					
					// get user stars
					
					$user_stars = $this->get_count( $user_id );
					
					$user_stars = $user_stars + $stars;
					
					// update user stars

					update_user_meta( $user_id, $this->parent->_base . 'stars', $user_stars );
					
					if( $user_id == $this->parent->user->ID){
						
						// set current user stars
						
						$this->parent->user->stars = $user_stars;
					}
				}
			}			
		}
		
		public function add_triggered_stars( $user = null ){
			
			$user_id = 0;
			
			if( is_numeric($user) ){
				
				$user_id = intval($user);
			}
			elseif( !empty( $user->ID ) ){
				
				$user_id = $user->ID;
			}
			elseif( !empty($this->parent->user->ID) ){
				
				$user_id = $this->parent->user->ID;
			}
			
			if( $user_id > 0 ){
			
				$option_name = $this->parent->_base . current_filter().'_stars';

				$this->add_stars( $user_id, $option_name );
			}
		}
			
		public function show_user_stars( $user ) {
			
			if( current_user_can( 'administrator' ) ){
				
				echo '<h2>' . __( 'Ranking', 'live-template-editor-client' ) . '</h2>';

				echo '<table class="form-table">';
				echo '<tbody>';
					
					echo '<tr>';
					
						echo '<th><label>Stars</label></th>';
						
						echo '<td>';
					
							$this->parent->admin->display_field(array(
					
								'id' 			=> $this->parent->_base . 'stars',
								'description' 	=> '',
								'type'			=> 'number',
								'placeholder'	=> 'stars',
							), $user );
							
						echo '</td>';
							
					echo'</tr>';
						
				echo'</tbody>';
				echo'</table>';
			}	
		}
		
		public function save_user_stars( $user_id ) {
			
			if( current_user_can( 'administrator' ) ){
				
				$field = $this->parent->_base . 'stars';
				
				if( isset($_REQUEST[$field]) && is_numeric($_REQUEST[$field]) ){
					
					$user_stars = floatval($_REQUEST[$field]);
					
					// update user stars
					
					update_user_meta( $user_id, $field, $user_stars );
				}
			}	
		}
		
		/**
		 * Main LTPLE_Client_Ranking Instance
		 *
		 * Ensures only one instance of LTPLE_Client_Ranking is loaded or can be loaded.
		 *
		 * @since 1.0.0
		 * @static
		 * @see LTPLE_Client()
		 * @return Main LTPLE_Client_Ranking instance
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
	