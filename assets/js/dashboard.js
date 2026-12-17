;(function($){
	
	// loads the first page of each dashboard widget in parallel, then the next ones on scroll
	
	$(document).ready(function(){
		
		var settings = window.ltpleDashboard;
		
		if( !settings ){
			
			return;
		}
		
		$('#dashboard [data-widget]').each(function(){
			
			var $widget = $(this), next = 0, loading = false, failed = false;
			
			function load(){
				
				var first = next === 0;
				
				loading = true;
				failed 	= false;
				
				$widget.attr('aria-busy','true');
				
				// the first loader comes with the page
				
				if( !$widget.children().length || !first ){
					
					$('<div class="widget-status" style="clear:both;height:40px;"></div>').css('background','url("' + settings.loader + '") center center / 20px no-repeat').appendTo($widget);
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
	});
	
})(jQuery);
