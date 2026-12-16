<?php 

if ( ! defined( 'ABSPATH' ) ) exit;

$ltple = LTPLE_Client::instance();

// storages of the user as a desktop, with the folders of the file manager

$icons = array(

	'Private' 	=> 'fa-lock',
	'Public' 	=> 'fa-globe',
);

// the media library has its own link in the sidebar and can't be edited

$storages = array_filter($ltple->media->get_user_folder_rows(null),function($storage){
	
	return !empty($storage['edit']);
});

// same condition as the "+ New" button, which holds the dialog

$can_create = !empty($ltple->media->get_media_library_id($ltple->user));

echo'<div class="storages" style="--storage-color:' . esc_attr($ltple->settings->mainColor) . ';">';

	if( !empty($storages) || $can_create ){
		
		echo'<div class="storages-grid">';
		
			foreach( $storages as $storage ){
				
				$name = esc_html($storage['name']);
				
				echo'<div class="storage">';
					
					echo'<a class="storage-link" href="' . esc_url($storage['url']) . '" title="' . esc_attr($storage['name']) . '">';
						
						echo'<span class="storage-folder">';
						
							echo'<svg viewBox="4 8 40 32" class="storage-icon" aria-hidden="true">';
							
								echo'<path class="storage-icon-bg" d="M40 12H22l-4-4H8c-2.2 0-4 1.8-4 4v8h40v-4c0-2.2-1.8-4-4-4z"/>';
								echo'<path class="storage-icon-fg" d="M40 12H8c-2.2 0-4 1.8-4 4v20c0 2.2 1.8 4 4 4h32c2.2 0 4-1.8 4-4V16c0-2.2-1.8-4-4-4z"/>';
							
							echo'</svg>';
							
							if( $storage['status'] == 'Protected' ){
								
								echo'<i class="fas fa-key storage-key" role="img" aria-label="Protected by password" title="Protected by password"></i>';
							}
						
						echo'</span>';
						
						echo'<span class="storage-name">' . $name . '</span>';
						
						echo'<span class="storage-info">' . esc_html($storage['type']) . '</span>';
						
						echo'<span class="storage-info">' . esc_html($storage['file-types']) . '</span>';
						
						if( isset($icons[$storage['status']]) ){
							
							echo'<span class="storage-status"><i class="fas ' . $icons[$storage['status']] . '" aria-hidden="true"></i> ' . esc_html($storage['status']) . '</span>';
						}
					
					echo'</a>';
					
					if( !empty($storage['edit']) ){
						
						echo'<div class="storage-actions">';
						
							echo'<a href="' . esc_url($storage['edit']) . '" title="Edit" aria-label="Edit ' . esc_attr($storage['name']) . '"><i class="fas fa-pen" aria-hidden="true"></i></a>';
							
							echo'<button type="button" data-toggle="dialog" data-target="#quickRemoveStorage' . $storage['id'] . '" title="Delete" aria-label="Delete ' . esc_attr($storage['name']) . '"><i class="fas fa-trash" aria-hidden="true"></i></button>';
						
						echo'</div>';
						
						echo $storage['remove'];
					}
				
				echo'</div>';
			}
			
			if( $can_create ){
				
				echo'<div class="storage storage-new">';
				
					echo'<button type="button" class="storage-link">';
						
						echo'<span class="storage-folder">';
						
							echo'<svg viewBox="4 8 40 32" class="storage-icon" aria-hidden="true">';
							
								echo'<path class="storage-icon-bg" d="M40 12H22l-4-4H8c-2.2 0-4 1.8-4 4v8h40v-4c0-2.2-1.8-4-4-4z"/>';
								echo'<path class="storage-icon-fg" d="M40 12H8c-2.2 0-4 1.8-4 4v20c0 2.2 1.8 4 4 4h32c2.2 0 4-1.8 4-4V16c0-2.2-1.8-4-4-4z"/>';
							
							echo'</svg>';
							
							echo'<i class="fas fa-plus storage-key" aria-hidden="true"></i>';
						
						echo'</span>';
						
						echo'<span class="storage-name">New vault</span>';
						
						echo'<span class="storage-info">Share your files behind a password</span>';
					
					echo'</button>';
				
				echo'</div>';
			}
		
		echo'</div>';
		
		echo'<p class="storages-empty" hidden>No vault found</p>';
		
		?>
		<script>
		(function(){
			
			var desktop = document.querySelector('.storages');
			
			var create = desktop.querySelector('.storage-new');
			
			if( create ){
				
				create.querySelector('button').addEventListener('click',function(){
					
					// the "+ New" button opens the dialog and shows the loader
					
					document.querySelector('[data-target="#quickStartStorage"]').click();
				});
			}
			
			var input = document.querySelector('.storages-search');
			
			if( !input || !desktop.querySelector('.storage:not(.storage-new)') ) return;
			
			input.hidden = false;
			
			input.addEventListener('input',function(){
				
				var search = this.value.trim().toLowerCase();
				
				var found = 0;
				
				if( create ){
					
					create.hidden = search != '';
				}
				
				desktop.querySelectorAll('.storage:not(.storage-new)').forEach(function(storage){
					
					var match = storage.querySelector('.storage-link').textContent.toLowerCase().indexOf(search) > -1;
					
					storage.hidden = !match;
					
					found += match ? 1 : 0;
				});
				
				desktop.querySelector('.storages-empty').hidden = found > 0;
			});
		})();
		</script>
		<?php
	}
	else{
		
		echo'<p class="storages-empty">No vault yet<br><i class="fas fa-lock" aria-hidden="true"></i> Share your files behind a password</p>';
	}

echo'</div>';
