<?php 

$ltple = LTPLE_Client::instance();

$currentTab = $ltple->get_current_tab('home');

$output = $ltple->inWidget  ? 'widget' : '';

// ------------- output panel --------------------

echo'<div id="media_library" class="wrapper">';
	
	echo '<div id="sidebar"' . $ltple->dashboard->get_sidebar_attributes() . '>';
			
		echo '<ul class="nav nav-tabs tabs-left">';
			
			echo apply_filters('ltple_dashboard_sidebar','',$currentTab);
			
		echo '</ul>';
		
	echo '</div>';

	echo'<div id="content" class="library-content" style="padding-bottom:15px;min-height:700px;">';
		
		if( $currentTab == 'home' ){
			
			$boxes = $this->get_all_boxes();
			
			$this->enqueue_widgets_script();
			
			echo'<div id="dashboard" class="dashboard-panel tab-content gutter-20" data-panel="dashboard" style="padding:10px 5px;display:flex;flex-wrap:wrap;align-items:flex-start;width:100%;">';
				
				foreach( $boxes as $id => $box ){
					
					echo $this->get_widget_box($box,$id);
				}

			echo'</div>';
			
			// dialog of the first item of the vaults widget, see dashboard.js
			
			$media_library_id = isset($boxes['vaults']) ? intval(get_user_meta($ltple->user->ID,'lfm_default_id',true)) : 0;
			
			if( $media_library_id > 0 ){
				
				echo'<button type="button" data-toggle="dialog" data-target="#quickStartStorage" hidden></button>';
				
				echo $ltple->media->get_create_folder_dialog($media_library_id);
			}
		}
		else{
			
			do_action( 'ltple_dashboard_' . $currentTab );			
		}

	echo'</div>	';

echo'</div>';
