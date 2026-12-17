<?php

$ltple = LTPLE_Client::instance();

$currentTab = $ltple->get_current_tab();

// the sidebar of the dashboard is compact, not the one of the profile

$is_dashboard = has_filter('ltple_list_sidebar',array($ltple->dashboard,'get_sidebar')) !== false;

echo '<div id="sidebar"' . ( $is_dashboard ? $ltple->dashboard->get_sidebar_attributes() : '' ) . '>';

	echo '<ul class="nav nav-tabs tabs-left">';
		
		echo apply_filters('ltple_list_sidebar','',$currentTab);
		
	echo '</ul>';
	
echo '</div>';