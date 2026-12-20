<?php 

$ltple = LTPLE_Client::instance();

$layer = LTPLE_Editor::instance()->get_layer();

if( !$ltple->layer->in_editor('gutenberg') && (empty($ltple->profile->id) || $ltple->user->loggedin) ){
    
    // get navbar
    
    if( !$ltple->inWidget ){

        echo'<div id="navbar_2" class="row" style="' . esc_attr($ltple->dashboard->get_nav_style()) . 'background:linear-gradient(rgba(0,0,0,.3),rgba(0,0,0,.3)) var(--nav-background);color:var(--nav-color);padding:8px 0;margin:0;position:relative;line-height:26px;">';
            
            $user_storage_types = !empty($ltple->user->ID) ? $ltple->layer->get_user_storage_types($ltple->user->ID) : null;
        
            echo'<div class="col-xs-6 col-sm-9" style="z-index:10;padding:0 8px;">';			
                
                echo'<div class="pull-left" style="margin-right:-6px;">';
                
                    echo $ltple->get_collapse_button();
                    
                echo'</div>';
                
                if( has_nav_menu('ltple_navbar') ) {
                    
                    // on a phone the links are hidden: the dashboard, then the others in a dropdown, see set_nav_more() in client-ui.js
                    
                    $locations = get_nav_menu_locations();
                    
                    $menu_items = !empty($locations['ltple_navbar']) ? (array) wp_get_nav_menu_items($locations['ltple_navbar']) : array();
                    
                    $dashboard_url = untrailingslashit($ltple->urls->dashboard);
                    
                    $more = array();
                    
                    foreach( $menu_items as $menu_item ){
                        
                        if( empty($menu_item->menu_item_parent) && !empty($menu_item->url) && untrailingslashit(strtok(apply_filters('rew_server_url',$menu_item->url),'?#')) !== $dashboard_url ){
                            
                            $more[] = $menu_item;
                        }
                    }
                    
                    echo'<div class="nav-mobile">';
                        
                        echo'<a class="btn btn-sm nav-link-btn' . ( $ltple->urls->current_url_in('dashboard') ? ' is-current' : '' ) . '" href="' . esc_url($ltple->urls->dashboard) . '" title="Dashboard" aria-label="Dashboard"><span class="glyphicon glyphicon-dashboard" aria-hidden="true"></span></a>';
                        
                        if( !empty($more) ){
                            
                            echo'<div class="nav-more">';
                                
                                echo'<button type="button" class="btn btn-sm nav-link-btn nav-more-toggle" title="More" aria-label="More links" aria-haspopup="true" aria-expanded="false"><i class="fas fa-ellipsis-v" aria-hidden="true"></i></button>';
                                
                                echo'<ul class="nav-more-menu" hidden>';
                                    
                                    foreach( $more as $menu_item ){
                                        
                                        echo'<li><a href="' . esc_url(apply_filters('rew_server_url',$menu_item->url)) . '"' . ( !empty($menu_item->target) ? ' target="' . esc_attr($menu_item->target) . '"' : '' ) . '>' . esc_html($menu_item->title) . '</a></li>';
                                    }
                                
                                echo'</ul>';
                            
                            echo'</div>';
                        }
                    
                    echo'</div>';
                    
                    wp_nav_menu(array(
                    
                        'theme_location'  	=> 'ltple_navbar',
                        'container'       	=> 'div',
                        'container_id'    	=> 'ltple_navbar',
                        'container_class' 	=> '',
                        'menu_id'         	=> false,
                        'menu_class'     	=> '',
                        'depth'           	=> 1,
                        'fallback_cb'		=> false,
                        'walker'			=> new LTPLE_Client_Menu_Navbar()
                    ));
                }

                if( $ltple->user->loggedin === true ){
                                        
                    do_action('ltple_left_navbar');
                }

            echo'</div>';
            
            echo'<div class="col-xs-6 col-sm-3 text-right" style="padding:0 5px;">';
                
                if( $ltple->user->loggedin === true ){
                    
                    // get layer
                      
                    if( !empty($layer) && isset($_GET['uri']) ){
                        
                        if( $layer->post_type != 'cb-default-layer' ){
                            
                            if( $ltple->plan->user_has_layer( $layer->ID ) && !$layer->is_media ){

                                if( !empty($_GET['action']) && $_GET['action'] == 'edit' ){
                                    
                                    echo'<div id="navLoader" style="position:absolute;left:-15px;top:2px;margin-right:10px;display:none;"><img src="' . $ltple->assets_url . 'loader.gif" alt="" style="height: 20px;"></div>';				

                                    // save button
                                    
                                    // published status of a published project

                                    do_action('ltple_editor_save_status',$layer);

                                    echo '<input style="border:none;" class="btn btn-sm btn-success" type="submit" id="saveBtn" value="Save" />';

                                    // save & publish menu of a published project

                                    do_action('ltple_editor_save_menu',$layer);

                                    // delete button
                                    
                                    echo '<button style="border:none;background:#f44336;margin-left:2px;color:#fff;" class="btn btn-sm" data-toggle="dialog" data-target="#removeCurrentTpl">Delete</button>';
                                
                                    echo'<div style="display:none;text-align:center;" id="removeCurrentTpl" title="Remove current item">';
                                        
                                        echo '<div class="alert alert-danger">Are you sure you want to delete this?</div>';						

                                        echo '<a target="_self" style="margin:10px;" class="btn btn-xs btn-danger" href="' . $ltple->urls->edit . '?uri=' . $layer->ID . '&postAction=delete&confirmed=self">Delete permanently</a>';
                                        
                                    echo'</div>';						
                                }
                                
                                // view button 
                                
                                if( $ltple->layer->has_preview($layer->post_type) ){
                                    
                                    echo '<a id="viewBtn" target="_blank" class="btn btn-sm hidden-xs" href="' . get_permalink($layer) . '" style="margin-left:2px;margin-right:2px;border:none;color: #fff;background-color: rgb(189, 120, 61);">View</a>';
                                }
                            }
                        }
                        elseif( $ltple->user->can_edit ){
                            
                            // load button
                            
                            $post_title = $layer->post_title;
                            
                            echo'<form style="display:inline-block;" target="_parent" action="' . apply_filters('rew_post_request_url',$ltple->urls->edit . '?uri=' . $layer->ID) . '" id="savePostForm" method="post">';
                                
                                echo'<input type="hidden" name="postTitle" id="postTitle" value="' . $post_title . '" class="form-control required" placeholder="Template Title">';
                                echo'<input type="hidden" name="postContent" id="postContent" value="">';
                                echo'<input type="hidden" name="postJson" id="postJson" value="">';
                                echo'<input type="hidden" name="postCss" id="postCss" value="">';
                                echo'<input type="hidden" name="postJs" id="postJs" value="">';
                                echo'<input type="hidden" name="postSettings" id="postSettings" value="">';
                                 
                                wp_nonce_field( 'user_layer_nonce', 'user_layer_nonce_field' );
                                
                                echo'<input type="hidden" name="submitted" id="submitted" value="true">';
                                
                                echo'<div id="navLoader" style="position:absolute;left:-15px;top:2px;margin-right:10px;display:none;"><img src="' . $ltple->assets_url . 'loader.gif" alt="" style="height: 20px;"></div>';				

                                if( isset($_GET['edit']) ){
                                    
                                    echo'<input type="hidden" name="postAction" id="postAction" value="update">';
                                    
                                    echo'<input style="border:none;" class="btn btn-sm btn-success" type="submit" id="saveBtn" value="Update" />';
                                }
                                else{
                                    
                                    echo'<input type="hidden" name="postAction" id="postAction" value="save">';
                                }
                                
                            echo'</form>';
                            
                            if( !isset($_GET['quick']) ){
                            
                                // view button
                                
                                echo '<a id="viewBtn" target="_blank" class="btn btn-sm hidden-xs" href="' . $layer->urls['view'] . '" style="margin-left:2px;margin-right:2px;border:none;color: #fff;background-color: rgb(189, 120, 61);">View</a>';
                            }
                        }
                    }
                    
                    if( $ltple->user->ID > 0  ){
                        
                        do_action('ltple_right_navbar');
                        
                        if( $layer->default_id > 0 ){
                            
                            if( !$layer->is_media && ( $layer->post_type != 'cb-default-layer' || $ltple->user->can_edit ) ){
                                
                                echo'<div style="margin:0 2px;" class="btn-group">';
                                
                                    echo'<button type="button" class="btn btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="font-size:15px;height:28px;width:28px;padding:5px;background:none;border:none;color:inherit;box-shadow:none;"><span class="glyphicon glyphicon-cog icon-cog" aria-hidden="true"></span></button>';
                                                        
                                    echo'<ul class="dropdown-menu dropdown-menu-right" style="width:250px;margin-top:9px;">';
                                        
                                        do_action('ltple_editor_navbar_settings',$layer);
                                        
                                    echo'</ul>';
                                    
                                echo'</div>';
                            }
                        }
                        elseif( !empty($user_storage_types) ){
                            
                            echo'<div style="margin:0 2px;" class="btn-group">';
                                
                                echo'<button type="button" class="btn btn-sm dropdown-toggle nav-action" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><span class="glyphicon glyphicon-plus" aria-hidden="true"></span> New</button>';
                                
                                echo'<ul class="dropdown-menu dropdown-menu-right" style="width:250px;margin-top:11px;text-transform:uppercase;">';
                                    
                                    foreach( $user_storage_types as $slug => $name ){
                                        
                                        echo'<li style="position:relative;">';
                                        
                                            echo '<a href="' . $ltple->urls->gallery . '?layer[default_storage]='.$slug.'">' . $name . '</a>';
                                    
                                        echo'</li>';
                                    }
                                
                                echo'</ul>';

                            echo'</div>';
                        }
                    }
                }
                else{
                    
                    echo'<a style="margin:0 2px;" class="btn btn-sm nav-link-btn" href="'. wp_login_url( $ltple->request->proto . $_SERVER['SERVER_NAME'].$_SERVER['REQUEST_URI'] ) .'">Login</a>';
                    
                    echo'<a style="margin:0 2px;" class="btn btn-sm nav-action" href="'. wp_login_url( $ltple->urls->current ) .'&action=register">Register</a>';
                                        
                }

            echo'</div>';
            
        echo'</div>';
    }
    elseif( $ltple->modalId ){
            
        echo '<button style="position:absolute;z-index:999999;right:5px;top:10px;" type="button" class="close close_widget"><span aria-hidden="true">×</span></button>';
    }
}

echo $ltple->output_message();