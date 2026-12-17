;(function($){
	
	// loads the first page of each dashboard widget in parallel, then the next ones on scroll
	
	$(document).ready(function(){
		
		var settings = window.ltpleDashboard;
		
		if( !settings ){
			
			return;
		}
		
		$('#dashboard [data-widget]').each(function(){
			
			var $widget = $(this), $loader = $widget.closest('.dashboard-box').find('.widget-loader'), next = 0, loading = false, failed = false;
			
			function load(){
				
				var first = next === 0;
				
				loading = true;
				failed 	= false;
				
				$widget.attr('aria-busy','true');
				
				$loader.show();
				
				// the first loader comes with the page
				
				if( !$widget.children().length || !first ){
					
					$('<div class="widget-status" style="clear:both;padding:10px 0;text-align:center;"><img alt="" style="width:20px;height:20px;"></div>').appendTo($widget).find('img').attr('src',settings.loader);
				}
				
				$.ajax({
					
					type 		: 'GET',
					url  		: settings.url + $widget.data('widget') + '/',
					data		: { offset : next },
					cache		: false,
					dataType	: 'json',
					headers		: { 'X-WP-Nonce' : settings.nonce }
					
				}).done(function(data){
					
					if( !data || typeof data.html !== 'string' ){
						
						unavailable(first);
						
						return;
					}
					
					clear(first);
					
					$widget.append(data.html);
					
					next = data.next;
					
				}).fail(function(){
					
					unavailable(first);
					
				}).always(function(){
					
					loading = false;
					
					$widget.attr('aria-busy','false');
					
					$loader.hide();
					
					// the page may be too short to scroll
					
					loadNext();
				});
			}
			
			function loadNext(){
				
				var el = $widget[0];
				
				if( next && !loading && !failed && el.scrollHeight - el.scrollTop - el.clientHeight < 150 ){
					
					load();
				}
			}
			
			function clear(first){
				
				if( first ){
					
					$widget.empty();
				}
				else{
					
					$widget.children('.widget-status').remove();
				}
			}
			
			function unavailable(first){
				
				failed = true;
				
				clear(first);
				
				var $retry = $('<button type="button" class="btn btn-xs btn-default">Retry</button>').on('click',function(){
					
					$(this).closest('.widget-status').remove();
					
					load();
				});
				
				// the items already loaded are kept
				
				$('<div class="widget-status" style="clear:both;text-align:center;color:#bbb;"><p>Data unavailable</p></div>').css('padding',first ? '90px 0 0 0' : '10px 0').append($retry).appendTo($widget);
			}
			
			$widget.on('scroll',loadNext);
			
			load();
		});
		
		// drag the boxes of a panel by their title or callout, the new order is saved for the current user
		
		$('.dashboard-panel').each(function(){
			
			var $panel = $(this);
			
			$panel.sortable({
			
				items		: '> .dashboard-box',
				handle		: '.dashboard-handle,.bs-callout-primary',
				cancel		: 'a,button,input',
				placeholder	: 'dashboard-placeholder',
				tolerance	: 'pointer',
				distance	: 5,
				opacity		: 0.8,
				start		: function(e,ui){
				
					// same columns and height as the dragged box
				
					ui.placeholder.addClass( ui.item.attr('class').replace('ui-sortable-helper','') ).height( ui.item.height() );
				
					$panel.sortable('refreshPositions');
				},
				update		: function(){
				
					$.ajax({
					
						type 		: 'POST',
						url  		: settings.layout,
						dataType	: 'json',
						data		: {
						
							_wpnonce	: settings.nonce,
							panel		: $panel.data('panel'),
							order		: $panel.sortable('toArray',{ attribute : 'data-box' })
						}
					
					}).fail(function(){
					
						if( $.notify ){
						
							$.notify('The new position could not be saved',{ className : 'error', position : 'top center' });
						}
					});
				}
			});
		});
	});
	
})(jQuery);
