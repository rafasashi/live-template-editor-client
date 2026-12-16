<?php 

if ( ! defined( 'ABSPATH' ) ) exit;

$ltple = LTPLE_Client::instance();

// storages of the user as a desktop, with the look of the file manager

$hue = !empty($ltple->settings->navbarHue) ? intval($ltple->settings->navbarHue) : 207;

$icons = array(

	'Private' 	=> 'fa-lock',
	'Protected' => 'fa-key',
	'Public' 	=> 'fa-globe',
);

$storages = $ltple->media->get_user_folder_rows(null);

echo'<div class="storages" style="--hue:' . $hue . ';">';

	if( !empty($storages) ){
		
		echo'<input type="search" class="storages-search" placeholder="Search" aria-label="Search storages">';
		
		echo'<div class="storages-grid">';
		
			foreach( $storages as $storage ){
				
				$name = esc_html($storage['name']);
				
				echo'<div class="storage">';
					
					echo'<a class="storage-link" href="' . esc_url($storage['url']) . '" title="' . esc_attr($storage['name']) . '">';
						
						echo'<svg viewBox="4 8 40 32" class="storage-icon" aria-hidden="true">';
						
							echo'<path class="storage-icon-bg" d="M40 12H22l-4-4H8c-2.2 0-4 1.8-4 4v8h40v-4c0-2.2-1.8-4-4-4z"/>';
							echo'<path class="storage-icon-fg" d="M40 12H8c-2.2 0-4 1.8-4 4v20c0 2.2 1.8 4 4 4h32c2.2 0 4-1.8 4-4V16c0-2.2-1.8-4-4-4z"/>';
						
						echo'</svg>';
						
						echo'<span class="storage-name">' . $name . '</span>';
						
						echo'<span class="storage-info">' . esc_html($storage['type']) . '</span>';
						
						echo'<span class="storage-info">' . esc_html($storage['file-types']) . '</span>';
						
						echo'<span class="storage-status"><i class="fas ' . $icons[$storage['status']] . '" aria-hidden="true"></i> ' . esc_html($storage['status']) . '</span>';
					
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
		
		echo'</div>';
		
		echo'<p class="storages-empty" hidden>No storage found</p>';
		
		?>
		<script>
		(function(){
			
			var desktop = document.querySelector('.storages');
			
			desktop.querySelector('.storages-search').addEventListener('input',function(){
				
				var search = this.value.trim().toLowerCase();
				
				var found = 0;
				
				desktop.querySelectorAll('.storage').forEach(function(storage){
					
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
		
		echo'<p class="storages-empty">No storage yet</p>';
	}

echo'</div>';
