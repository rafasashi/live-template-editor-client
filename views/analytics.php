<?php 

if ( ! defined( 'ABSPATH' ) ) exit;

$ltple = LTPLE_Client::instance();

// every widget is filled by the same request, see LTPLE_Client_Dashboard::get_analytics_data

$loader = '<div class="analytics-message" style="text-align:center;padding-top:90px;color:#bbb;"><img src="' . $ltple->assets_url . 'loader.gif" alt="Loading"></div>';

// both buttons refresh the whole panel

$refresh = $ltple->user->is_admin ? ' <button type="button" class="analytics-refresh" aria-label="Refresh" style="background:transparent;color:inherit;font-size:10px;padding:0 0 0 5px;border:0;line-height:1;vertical-align:baseline;cursor:pointer;"><i class="fas fa-sync-alt" aria-hidden="true"></i></button>' : '';

// the ids are listed in LTPLE_Client_Dashboard::$analytics_boxes

$boxes = array();

echo'<div id="analytics" class="dashboard-panel tab-content gutter-20" data-panel="analytics" style="padding:10px 5px;display:flex;flex-wrap:wrap;align-items:flex-start;width:100%;">';

	$content = '<div class="bs-callout bs-callout-primary" style="position:relative;overflow:hidden;height:80px;margin:0 0 5px 0;padding:10px;">';
	
		$content .= '<h4 style="margin:0;padding:0 0 5px 0;font-size:12px;font-weight:600;text-transform:uppercase;">Image loads</h4>';
		
		$content .= '<div id="analyticsTotal" style="font-size:20px;height:23px;"></div>';
		
		$content .= '<div style="font-size:10px;color:#aaa;padding-top:5px;position:relative;z-index:1;">';
		
			$content .= 'Current period<span id="analyticsUpdated"></span>';
			
			$content .= $refresh;
		
		$content .= '</div>';
		
		$content .= '<i class="fas fa-image" aria-hidden="true" style="position:absolute;bottom:15px;right:20px;font-size:45px;color:#eee;"></i>';
	
	$content .= '</div>';
	
	$content .= '<div id="analyticsLoads" style="position:relative;height:200px;">' . $loader . '</div>';

	$boxes['image_loads'] = array(
	
		'content' 	=> $content,
	);
	
	$content = '<div class="bs-callout bs-callout-primary" style="position:relative;overflow:hidden;height:80px;margin:0 0 5px 0;padding:10px;">';
	
		$content .= '<h4 style="margin:0;padding:0 0 5px 0;font-size:12px;font-weight:600;text-transform:uppercase;">Video loads</h4>';
		
		$content .= '<div id="analyticsVideosTotal" style="font-size:20px;height:23px;"></div>';
		
		$content .= '<div style="font-size:10px;color:#aaa;padding-top:5px;position:relative;z-index:1;">Current period' . $refresh . '</div>';
		
		$content .= '<i class="fas fa-film" aria-hidden="true" style="position:absolute;bottom:15px;right:20px;font-size:45px;color:#eee;"></i>';
	
	$content .= '</div>';
	
	$content .= '<div id="analyticsVideos" style="position:relative;height:200px;">' . $loader . '</div>';

	$boxes['video_loads'] = array(
	
		'content' 	=> $content,
	);
	
	$boxes['devices'] = array(
	
		'title' 	=> 'Devices',
		'content' 	=> '<div id="analyticsDevices" style="position:relative;height:235px;">' . $loader . '</div>',
	);
	
	$boxes['projects'] = array(
	
		'class' 	=> 'col-xs-12 col-sm-12 col-md-' . ( $has_users ? 4 : 8 ),
		'title' 	=> 'Top Projects',
		'content' 	=> '<div id="analyticsProjects">' . $loader . '</div>',
	);
	
	if( $has_users ){
		
		$boxes['users'] = array(
		
			'title' 	=> 'Top Users',
			'content' 	=> '<div id="analyticsUsers">' . $loader . '</div>',
		);
	}
	
	$boxes['countries'] = array(
	
		'title' 	=> 'Top Countries',
		'content' 	=> '<div id="analyticsCountries">' . $loader . '</div>',
	);
	
	foreach( $this->sort_boxes('analytics',$boxes) as $id => $box ){
		
		echo $this->get_widget_box($box,$id);
	}

echo'</div>';
