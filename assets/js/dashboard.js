;(function($){
	
	// loads the first page of each dashboard widget in parallel, then the next ones on scroll
	
	$(document).ready(function(){
		
		var settings = window.ltpleDashboard;
		
		if( !settings ){
			
			return;
		}
		
		$('#dashboard [data-widget]').each(function(){
			
			var $widget = $(this), $box = $widget.closest('.dashboard-box'), $loader = $box.find('.widget-loader');
			
			var next = 0, loading = false, failed = false, search = '', filter = '', request = null;
			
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
				
				var current = request = $.ajax({
					
					type 		: 'GET',
					url  		: settings.url + $widget.data('widget') + '/',
					data		: { offset : next, search : search, filter : filter },
					cache		: false,
					dataType	: 'json',
					headers		: { 'X-WP-Nonce' : settings.nonce }
				});
				
				// the answers to a previous search are ignored
				
				current.done(function(data){
					
					if( current !== request ) return;
					
					if( !data || typeof data.html !== 'string' ){
						
						unavailable(first);
						
						return;
					}
					
					clear(first);
					
					$widget.append(data.html);
					
					next = data.next;
					
				}).fail(function(){
					
					if( current !== request ) return;
					
					unavailable(first);
					
				}).always(function(){
					
					if( current !== request ) return;
					
					$widget.css('opacity','');
					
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
					
					$widget.empty().scrollTop(0);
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
			
			// from the first page, after a change of the search or the filter
			
			function reload(){
				
				next = 0;
				
				var previous = request;
				
				// the current items stay dimmed until the results come
				
				$widget.css('opacity',0.4).children('.widget-status').remove();
				
				load();
				
				if( previous && previous.abort ){
					
					previous.abort();
				}
			}
			
			// search bar replacing the title
			
			var $header = $box.find('.widget-header'), $input = $header.find('.widget-search input'), timer = null;
			
			function searchFor(text){
				
				clearTimeout(timer);
				
				text = $.trim(text);
				
				if( text === search ){
					
					return;
				}
				
				search = text;
				
				reload();
			}
			
			function closeSearch(){
				
				$header.removeClass('searching').find('.widget-search').hide();
				
				$input.val('');
				
				searchFor('');
				
				$header.find('.widget-search-open').trigger('focus');
			}
			
			$header.find('.widget-search-open').on('click',function(){
				
				$header.addClass('searching').find('.widget-search').css('display','flex');
				
				$input.trigger('focus');
			});
			
			$header.find('.widget-search-close').on('click',closeSearch);
			
			$input.on('input',function(){
				
				clearTimeout(timer);
				
				timer = setTimeout(function(){
					
					searchFor($input.val());
					
				},300);
				
			}).on('keydown',function(e){
				
				if( e.key === 'Escape' ){
					
					closeSearch();
				}
				else if( e.key === 'Enter' ){
					
					e.preventDefault();
					
					searchFor($input.val());
				}
			});
			
			// menu to filter by type, its items are loaded the first time it is opened
			
			var $filter = $header.find('.widget-filter-open'), $menu = $header.find('.widget-filters'), filters = null;
			
			var $name = $header.find('.widget-name'), name = $name.text();
			
			function closeMenu(){
				
				$menu.hide();
				
				$filter.attr('aria-expanded','false');
			}
			
			function drawMenu(){
				
				$menu.empty();
				
				$.each([{ id : '', name : 'All' }].concat(filters),function(i,item){
					
					$('<button type="button"></button>').text(item.name).attr('aria-pressed',item.id === filter ? 'true' : 'false').on('click',function(){
						
						closeMenu();
						
						$filter.trigger('focus');
						
						if( item.id === filter ){
							
							return;
						}
						
						filter = item.id;
						
						$filter.toggleClass('active',filter !== '');
						
						// the filter takes the place of the widget name
						
						$name.text(filter !== '' ? item.name : name).attr('title',filter !== '' ? name + ': ' + item.name : null);
						
						reload();
						
					}).appendTo($menu);
				});
			}
			
			$filter.on('click',function(){
				
				if( $menu.is(':visible') ){
					
					closeMenu();
					
					return;
				}
				
				$menu.show();
				
				$filter.attr('aria-expanded','true');
				
				if( filters ){
					
					drawMenu();
					
					return;
				}
				
				$menu.html('<p>Loading...</p>');
				
				$.ajax({
					
					type 		: 'GET',
					url  		: settings.filters + $widget.data('widget') + '/',
					cache		: false,
					dataType	: 'json',
					headers		: { 'X-WP-Nonce' : settings.nonce }
					
				}).done(function(data){
					
					if( data && data.filters ){
						
						filters = data.filters;
						
						drawMenu();
					}
					else{
						
						$menu.html('<p>Types unavailable</p>');
					}
					
				}).fail(function(){
					
					$menu.html('<p>Types unavailable</p>');
				});
			});
			
			$(document).on('click',function(e){
				
				if( !$(e.target).closest($menu.add($filter)).length ){
					
					closeMenu();
				}
				
			}).on('keydown',function(e){
				
				if( e.key === 'Escape' && $menu.is(':visible') ){
					
					closeMenu();
					
					$filter.trigger('focus');
				}
			});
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
