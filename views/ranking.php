<?php 

	$tab = ( !empty($_GET['tab']) ? $_GET['tab'] : 'world-ranking' );
	
	echo'<div id="media_library" class="wrapper">';

		// compact sidebar of the dashboard, its search of a page for the logged in users, see set_compact_sidebar() in client-ui.js

		echo '<div id="sidebar"' . $this->parent->dashboard->get_sidebar_attributes() . '>';
		
			echo'<ul class="nav nav-tabs tabs-left">';
				
				echo'<li class="gallery_type_title gallery_head">Ranking</li>';
				
				if( $this->parent->user->loggedin && method_exists($this->parent->dashboard,'get_find_page') ){
					
					echo $this->parent->dashboard->get_find_page();
				}
				
				echo'<li class="gallery_type_title">Ranking System</li>';
				
				echo'<li' . ( $tab == 'world-ranking' ? ' class="active"' : '' ) . '><a href="' . $this->parent->urls->ranking . '?tab=world-ranking"><span class="fas fa-trophy"></span> World Ranking</a></li>';
				
				if($this->parent->user->loggedin){
				
					echo'<li' . ( $tab == 'ranking-rules' ? ' class="active"' : '' ) . '><a href="' . $this->parent->urls->ranking . '?tab=ranking-rules"><span class="fas fa-list-ol"></span> Rules & Points</a></li>';

					echo'<li class="gallery_type_title">Referral Tools</li>';
				
					echo'<li' . ( $tab == 'my-ref-urls' ? ' class="active"' : '' ) . '><a href="' . $this->parent->urls->ranking . '?tab=my-ref-urls"><span class="fas fa-link"></span> My Referral urls</a></li>';
					
					echo'<li' . ( $tab == 'invite-contacts' ? ' class="active"' : '' ) . '><a href="' . $this->parent->urls->ranking . '?tab=invite-contacts"><span class="fas fa-user-plus"></span> Invite Contacts</a></li>';
				}
				
			echo'</ul>';
		echo'</div>';

		echo'<div id="content" class="library-content" style="border-left: 1px solid #ddd;background:#fff;padding-bottom:15px;;min-height:700px;">';
			
			echo'<div class="tab-content col-xs-12">';
			  
				//---------------------- output world ranking --------------------------
				
				if( $tab == 'world-ranking' ){
					
					echo'<div class="tab-pane active" id="world-ranking">';
					
						// loaded after the page, its pages too, see LTPLE_Client_Ranking::get_world_ranking() and set_async_content() in client-ui.js
						
						$page = ( !empty($_GET['r']) && is_numeric($_GET['r']) ) ? max(1,intval($_GET['r'])) : 1;
						
						echo'<div class="tab-content ltple-async-content" style="margin-top:20px;" data-url="' . esc_url( rest_url('ltple-ranking/v1/world/') ) . '" data-page="' . $page . '" data-page-arg="r" aria-live="polite">';

							echo'<div class="ltple-async-loading" role="status" aria-label="Loading"></div>';

						echo'</div>';
						
					echo'</div>';
					
				}
				
				if($this->parent->user->loggedin){
				
					//---------------------- output ranking system --------------------------
					
					if( $tab == 'ranking-rules' ){
						
						echo'<div class="tab-pane active" id="ranking-rules">';
						
							echo'<div class="bs-callout bs-callout-primary">';
							
								echo'<h4>';
								
									echo'Rules & Points';
									
								echo'</h4>';
							
								echo'<p>';
								
									echo 'List of all the actions that can be done to gain stars on the platform.';
								
								echo'</p>';	

							echo'</div>';	
							
							echo'<div class="tab-content row" style="padding:0 15px;">';

								foreach( $this->parent->stars->triggers as $group => $trigger ){
									
									echo'<table class="table table-striped table-bordered">';
										
										echo'<thead>';
											echo'<tr>';
												
												echo'<th style="background-color:#fff;font-weight: bold;font-size: 15px;">'.ucfirst($group).'</th>';
												echo'<th style="background-color:#fff;font-weight: bold;font-size: 15px;width:10%;text-align:center;">Stars</th>';
												
											echo'</tr>';
											
										echo'</thead>';
										
										echo'<tbody>';								
											
											foreach( $trigger as $key => $data){
												
												$stars = get_option($this->parent->_base . $key . '_stars');
												
												if( !empty($stars) && $stars!==0 ){
													
													echo'<tr>';
													
														echo'<td>'.ucfirst($data['description']).'</td>';
														echo'<td style="text-align:center;"><span class="badge" style="font-size:15px;">'.( $stars > 0 ? '+ ' . $stars : $stars ).' <span class="fa fa-star" aria-hidden="true"></span></span></td>';
													
													echo'</tr>';
												}									
											}
											
										echo'</tbody>';
										
									echo'</table>';									
								}

							echo'</div>';
							
						echo'</div>';
						
					}
					
					//---------------------- output referral urls --------------------------
					
					if( $tab == 'my-ref-urls' ){
						
						echo'<div class="tab-pane active" id="my-ref-urls">';
						
							echo'<div class="bs-callout bs-callout-primary">';
							
								echo'<h4>';
								
									echo'My Referral Urls';
									
								echo'</h4>';
							
								echo'<p>';
								
									echo 'List of urls to be used to share urls and gain stars';
								
								echo'</p>';	

							echo'</div>';							

							echo'<div class="tab-content row" style="padding:5px;">';

								echo'<div class="col-xs-12 col-sm-6">';
									
									echo'<div class="form-group">';
									
										echo'<h3>My Referral ID</h3>';
									
										echo'<input class="form-control" type="text" value="' . $this->parent->user->refId . '" />';
									
									echo'</div>';
									
									echo'<div class="form-group">';
								
										echo'<h3>My ref link to the main page</h3>';
									
										echo'<input class="form-control" type="text" value="' . $this->parent->urls->gallery . '?ri=' . $this->parent->user->refId . '" />';
									
									echo'</div>';
									
									echo'<div class="form-group">';
								
										echo'<h3>My ref link to the login page</h3>';
									
										echo'<input class="form-control" type="text" value="' . $this->parent->urls->login . '?ri=' . $this->parent->user->refId . '" />';
									
									echo'</div>';
									
									echo'<div class="form-group">';
								
										echo'<h3>My ref link to the plans</h3>';
									
										echo'<input class="form-control" type="text" value="' . $this->parent->urls->plans . '?ri=' . $this->parent->user->refId . '" />';
									
									echo'</div>';
									
								echo'</div>';					
							
							echo'</div>';					

							
						echo'</div>';
					}
					
					
					//---------------------- output invite contacts --------------------------
					
					if( $tab == 'invite-contacts' ){
					
						echo'<div class="tab-pane active" id="invite-contacts">';
						
							echo'<div class="bs-callout bs-callout-primary">';
							
								echo'<h4>';
								
									echo'Invite Contacts';
									
								echo'</h4>';
							
								echo'<p>';
								
									echo 'Invite your contacts and gain stars when they login for the first time in a day.';
								
								echo'</p>';	

							echo'</div>';							

							echo'<div class="tab-content row">';
			
								echo'<div class="col-xs-12">';
									
									// get import emails
									
									echo $this->parent->email->get_invitation_form();								
								
								echo'</div>';			

							echo'</div>';
							
						echo'</div>';				
					}
				}
			  
			echo'</div>';
			
		echo'</div>	';

	echo'</div>';//media_library