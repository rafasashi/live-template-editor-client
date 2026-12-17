;(function($){
	
	// loads the content of each dashboard widget with its own request, all in parallel
	
	$(document).ready(function(){
		
		var settings = window.ltpleDashboard;
		
		if( !settings ){
			
			return;
		}
		
		function load($widget){
			
			$.ajax({
				
				type 		: 'GET',
				url  		: settings.url + $widget.data('widget') + '/',
				cache		: false,
				dataType	: 'json',
				headers		: { 'X-WP-Nonce' : settings.nonce }
				
			}).done(function(data){
				
				if( data && data.html ){
					
					$widget.html(data.html);
				}
				else{
					
					unavailable($widget);
				}
				
			}).fail(function(){
				
				unavailable($widget);
				
			}).always(function(){
				
				$widget.attr('aria-busy','false');
			});
		}
		
		function unavailable($widget){
			
			var $retry = $('<button type="button" class="btn btn-xs btn-default">Retry</button>').on('click',function(){
				
				$(this).prop('disabled',true);
				
				$widget.attr('aria-busy','true');
				
				load($widget);
			});
			
			$('<div style="text-align:center;padding-top:90px;color:#bbb;"><p>Data unavailable</p></div>').append($retry).appendTo( $widget.empty() );
		}
		
		$('#dashboard [data-widget]').each(function(){
			
			load($(this));
		});
	});
	
})(jQuery);
