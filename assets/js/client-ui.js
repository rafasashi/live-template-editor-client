// global variables

if( typeof window.editorCallbacks == typeof undefined )
	
	window.editorCallbacks = [];

;(function($){

	$(document).ready(function(){
		
		// requests handler
						
		var ajaxQueue = $({});
        
		$.ajaxQueue = function( ajaxOpts ) {
			var jqXHR,
				dfd = $.Deferred(),
				promise = dfd.promise();

			// queue our ajax request
			ajaxQueue.queue( doRequest );

			// add the abort method
			promise.abort = function( statusText ) {

				// proxy abort to the jqXHR if it is active
				if ( jqXHR ) {
					return jqXHR.abort( statusText );
				}

				// if there wasnt already a jqXHR we need to remove from queue
				var queue = ajaxQueue.queue(),
					index = $.inArray( doRequest, queue );

				if ( index > -1 ) {
					queue.splice( index, 1 );
				}

				// and then reject the deferred
				dfd.rejectWith( ajaxOpts.context || ajaxOpts,
					[ promise, statusText, "" ] );

				return promise;
			};

			// run the actual query
			function doRequest( next ) {
				jqXHR = $.ajax( ajaxOpts )
					.done( dfd.resolve )
					.fail( dfd.reject )
					.then( next, next );
			}

			return promise;
		};
		
		function append_url_parameter(url,key,value){
			
			// get separator
								
			var separator = (url.indexOf("?")===-1) ? "?" : "&";
								
			return url + separator + key + "=" + value;
		}

		//responsive menu
		
		function navigationResize() {

			if( $('.nav-resizable li.more').length == 0 ){
			
				$(".nav-resizable").append('<li class="more resizable dropdown" style="display:none;margin-left:8px;margin-bottom:0;"><button style="padding:3px 8px;margin:8px 0px;height:25px;z-index:9999;background:#f5f5f5;color:#566674;" class="btn dropdown-toggle" type="button" data-toggle="dropdown"><span class="caret"></span></button><ul id="overflow" class="dropdown-menu dropdown-menu-right"></ul></li>').css('overflow','visible !important');
			}
			
			if( $('.nav-resizable li.resizable').length > 0 ){
				
				$('.nav-resizable li.more').before($('.nav-resizable #overflow > li'));

				var $navItemMore = $('.nav-resizable > li.more'),
					$navItems = $('.nav-resizable > li:not(.more)'),
					navItemMoreWidth = navItemWidth = $navItemMore.width(),
					windowWidth = $('.nav-resizable li.more').parent().width(),
					offset = -10, 
					navOverflowWidth,
					navItemMoreOffsetLeft,
					navItemMoreOffsetRight;
				
				if( windowWidth > 0 ){
					 
					$('.nav-resizable').css('overflow','hidden');
					 
					$navItems.each(function() {
						  
						navItemWidth += $(this).width();
					});
					
					navItemWidth > windowWidth ? $navItemMore.show() : $navItemMore.hide();

					while ( navItemWidth > windowWidth) {
						
						var $lastItem = $navItems.last();
						
						if( $lastItem.find('#sidebarCollapse').length === 0 ){
						
							navItemWidth -= $lastItem.width() - 20;
							
							$lastItem.prependTo('.nav-resizable #overflow');
						}
						else{
							
							navItemWidth -= $lastItem.width() - 50;
						}
						
						$navItems.splice(-1,1);
					}
			
					$navOverflow =  $('.nav-resizable #overflow');

					navOverflowWidth = $navOverflow.width();  
					
					navItemMoreOffsetLeft = $navItemMore.offset().left;
					navItemMoreOffsetRight = windowWidth - $navItemMore.offset().left - navItemMoreWidth;
					
					if ( navItemMoreOffsetLeft > 10 || navItemMoreOffsetRight < 10 ){
							
						if( $navItems.width() > navOverflowWidth ){
							
							offset = $navItems.width() - navOverflowWidth;
						}
						else{
							
							offset = -$navItems.width();
						}
					}
					
					$('.nav-resizable').css('overflow','visible');
						
					$('.nav-resizable #overflow').css('left',offset);
				}
			}
			else{
				
				$('.nav-resizable').css('overflow','visible');
			}
		}
		
		function iframeResize() {
			
			var iframe = $('iframe.full-height');
			
			iframe.css('height', iframe.contents().height() + 'px').on('load',function(){
				
				$(this).css('height',$(this).contents().height() + 'px');
			});
		}
		
		function set_modals(){
			
			if( $('.modal:not([data-loaded])').length > 0 ){
				
				//load modal iframes

				$('.modal:not([data-loaded]').on('shown.bs.modal', function(e){
					
					$('html').css('overflow','hidden');
					
					var $modal = $(this);
                    
                    if( !$modal.data('initiated') ){
                        
                        // move the modal down
                                
                        $modal.appendTo("body").attr('data-initiated','true');
                        
                        var modalIframe = $modal.find('iframe');
                        
                        if( modalIframe.length > 0 ){
                            
                            var iframeSrc = modalIframe.attr("src");
                            
                            if( typeof iframeSrc == typeof undefined || iframeSrc == false ){
                                
                                iframeSrc = modalIframe.attr("data-src");
                                
                                if( typeof iframeSrc !== typeof undefined && iframeSrc !== false ){
                                    
                                    // show loader

                                    modalIframe.addClass('svgLoader');
                                    
                                    // prevent browser caching

                                    iframeSrc = append_url_parameter(iframeSrc,"_i",Math.random());

                                    modalIframe.attr("src", iframeSrc).on('load',function(){
                                        
                                        // hide loader

                                        modalIframe.removeClass('svgLoader');
                                        
                                        $('.modal-backdrop').removeClass('svgLoader');

                                        // get input id
                                                
                                        var inputId = modalIframe.attr("data-input-id");
                                        
                                        if( typeof inputId !== typeof undefined ){
                                        
                                            // insert media
                                            
                                            // delegated: rows are loaded after the iframe
                                            
                                            modalIframe.contents().off("click.insertMedia").on("click.insertMedia", ".insert_media", function(e){
                                            
                                                e.preventDefault();
                                                e.stopPropagation();
                                            
                                                $(inputId).val($(this).attr("data-src")).trigger("change");
                                            
                                                $modal.modal("toggle");
                                            });
                                        }							
                                    });
                                }
                            }				
                        }
                    }

				}).on('hidden.bs.modal', function(){
					
					$('html').css('overflow','initial');
					
				}).attr('data-loaded','true');
			}			
		}
		
		function set_iframes(){
			
			var $iframe = $('iframe:visible');
			
			if( $iframe.length > 0 ){
				
				$iframe.each(function() {
					
					var iframeSrc = $(this).attr("src");
					
					if(typeof iframeSrc == typeof undefined || iframeSrc == false){
						
						iframeSrc = $(this).attr("data-src");

						if(typeof iframeSrc !== typeof undefined && iframeSrc !== false){
							
							// show loader

							$(this).addClass('svgLoader');

							// prevent browser caching

							iframeSrc = append_url_parameter(iframeSrc,"_i",Math.random());

							$(this).attr("src", iframeSrc).on('load',function(){
								
								// hide loader

								$(this).removeClass('svgLoader');
							});
						}
					}
				});
			}
		}
		
        // dropdown of the links of the navbar on a phone, see navbar.php
        
        function set_nav_shortcuts(){
            
            // pinned services of the navbar, see LTPLE_Client_Dashboard::get_navbar_shortcuts()
            
            var $bar = $('#navbar_2 .nav-shortcuts');
            
            if( !$bar.length ) return;
            
            var $list   = $bar.find('.nav-shortcut-list'),
                $more   = $bar.find('.nav-more'),
                $menu   = $more.find('.nav-more-menu'),
                $edit   = $bar.find('.nav-edit'),
                frame   = null,
                saving  = null,
                dragged = false;
            
            // the shortcuts that do not fit go under the caret
            
            function fit(){
                
                frame = null;
                
                var $items = $list.children('.nav-shortcut').not('[hidden]');
                
                $items.removeClass('is-overflow');
                
                $more.prop('hidden',true);
                
                if( !overflows($items) ){
                    
                    fill($());
                    
                    return;
                }
                
                // room for the caret first, then hide from the end
                
                $more.prop('hidden',false);
                
                var hidden = [];
                
                for( var i = $items.length - 1; i >= 0 && overflows($items); i-- ){
                    
                    $items.eq(i).addClass('is-overflow');
                    
                    hidden.unshift($items[i]);
                }
                
                fill($(hidden));
            }
            
            function overflows($items){
                
                var right = $list[0].getBoundingClientRect().right + 1,
                    over  = false;
                
                $items.not('.is-overflow').each(function(){
                    
                    if( this.getBoundingClientRect().right > right ){
                        
                        over = true;
                        
                        return false;
                    }
                });
                
                return over;
            }
            
            function fill($hidden){
                
                $menu.empty();
                
                $hidden.each(function(){
                    
                    var $a = $(this);
                    
                    $('<li>').append(
                        
                        $('<a>').attr('href',$a.attr('href')).toggleClass('is-current',$a.hasClass('is-current')).append(
                            
                            $a.children('i').clone(),
                            
                            $('<span>').text($a.attr('title'))
                        )
                        
                    ).appendTo($menu);
                });
                
                if( !$hidden.length ) open($more,false);
            }
            
            function fit_later(){
                
                if( frame === null ) frame = window.requestAnimationFrame(fit);
            }
            
            // dropdowns
            
            function open($box,state){
                
                var $panel  = $box.find('.nav-menu'),
                    $toggle = $box.children('button');
                
                $panel.prop('hidden',!state).css('left','');
                
                $toggle.attr('aria-expanded',state ? 'true' : 'false');
                
                if( state ){
                    
                    // in the window, on a phone the bar is narrow
                    
                    var rect = $panel[0].getBoundingClientRect(),
                        max  = document.documentElement.clientWidth - 8,
                        left = 0;
                    
                    if( rect.right > max ) left = max - rect.right;
                    
                    if( rect.left + left < 8 ) left = 8 - rect.left;
                    
                    if( left ) $panel.css('left',left + 'px');
                }
            }
            
            $bar.on('click','.nav-more-toggle, .nav-edit-toggle',function(e){
                
                e.stopPropagation();
                
                var $box   = $(this).parent(),
                    $other = $box.is($more) ? $edit : $more;
                
                open($other,false);
                
                open($box,$box.find('.nav-menu').prop('hidden'));
            });
            
            $(document).on('click',function(e){
                
                if( !dragged && !$(e.target).closest('.nav-more, .nav-edit').length ){
                    
                    open($more,false);
                    
                    open($edit,false);
                }
                
            }).on('keydown',function(e){
                
                if( e.key !== 'Escape' ) return;
                
                $.each([$more,$edit],function(i,$box){
                    
                    if( !$box.find('.nav-menu').prop('hidden') ){
                        
                        open($box,false);
                        
                        $box.children('button').trigger('focus');
                    }
                });
            });
            
            // pin or unpin, saved for the user
            
            $edit.on('change','input[type="checkbox"]',function(){
                
                $list.children('[data-shortcut="' + this.value + '"]').prop('hidden',!this.checked);
                
                fit();
                
                window.clearTimeout(saving);
                
                saving = window.setTimeout(save,400);
            });
            
            // the pinned ones, in their order
            
            function save(){
                
                window.clearTimeout(saving);
                
                var ids = $edit.find('input:checked').map(function(){ return this.value; }).get();
                
                $.ajax({
                    
                    url     : $bar.data('save'),
                    type    : 'POST',
                    data    : { shortcuts : ids.length ? ids : '' },
                    headers : { 'X-WP-Nonce' : $bar.data('nonce') }
                    
                }).fail(function(){
                    
                    if( $.notify ){
                        
                        $.notify('The shortcuts could not be saved',{ className : 'error', position : 'top center' });
                    }
                });
            }
            
            // drag to change the position: the links of the bar with a mouse, the grips of the edit menu on any screen
            
            function sortable($box,options){
                
                $box.sortable($.extend({
                    
                    placeholder : 'nav-placeholder',
                    tolerance   : 'pointer',
                    distance    : 5,
                    scroll      : false,
                    start       : function(e,ui){
                        
                        // same room as the dragged item
                        
                        ui.placeholder.addClass( ui.item.attr('class').replace('ui-sortable-helper','') ).outerWidth( ui.item.outerWidth() ).outerHeight( ui.item.outerHeight() );
                        
                        $box.sortable('refreshPositions');
                    },
                    stop        : function(){
                        
                        // the click that follows the drop, see below
                        
                        dragged = true;
                        
                        window.setTimeout(function(){ dragged = false; },0);
                    }
                    
                },options));
            }
            
            // dropping a link doesn't open it, nor does a grip check its box
            
            document.addEventListener('click',function(e){
                
                if( dragged || $(e.target).closest('.nav-edit .nav-grip').length ) e.preventDefault();
                
            },true);
            
            if( !window.matchMedia || window.matchMedia('(hover: hover)').matches ){
                
                sortable($list,{
                    
                    items   : '> .nav-shortcut:not([hidden]):not(.is-overflow)',
                    axis    : 'x',
                    update  : function(){
                        
                        var $menu_items = $edit.find('.nav-edit-menu');
                        
                        $list.children('.nav-shortcut').each(function(){
                            
                            $menu_items.find('input[value="' + $(this).data('shortcut') + '"]').closest('label').appendTo($menu_items);
                        });
                        
                        fit();
                        
                        save();
                    }
                });
            }
            
            sortable($edit.find('.nav-edit-menu'),{
                
                items   : '> .nav-edit-item',
                handle  : '.nav-grip',
                axis    : 'y',
                update  : function(){
                    
                    $edit.find('input').each(function(){
                        
                        $list.children('[data-shortcut="' + this.value + '"]').appendTo($list);
                    });
                    
                    fit();
                    
                    save();
                }
            });
            
            $(window).on('resize orientationchange load',fit_later);
            
            if( document.fonts && document.fonts.ready ) document.fonts.ready.then(fit_later);
            
            // the sidebar toggle and the right column change the room left
            
            if( window.ResizeObserver ) new ResizeObserver(fit_later).observe($list.parent()[0]);
            
            fit();
        }
        
        function set_sidebar(){
            
            // responsive sidebar
            
            // the sidebar of the dashboard, otherwise the one of the docs (rew-docs), see LTPLE_Client::render_docs_navbar()
            
            var $sidebar = $('#sidebar');
            
            if( !$sidebar.length ){
                
                $sidebar = $('.wedocs-single-wrap .wedocs-sidebar').first();
                
                // opened over the doc on small screens, see client-ui.css

                $sidebar.parent().toggleClass('ltple-docs-nav',$sidebar.length > 0 && $('#sidebarCollapse').length > 0);

                // carets of the forum sidebar, as the ones of rew-docs, see LTPLE_Client::get_forum_sidebar()

                $('.ltple-forum-wrap .wedocs-sidebar').on('click', '.wedocs-caret', function(e){

                    e.preventDefault();
                    e.stopPropagation();

                    var $item = $(this).closest('.page_item');

                    var open = $item.hasClass('wd-state-closed');

                    $item.toggleClass('wd-state-open',open).toggleClass('wd-state-closed',!open);

                    $(this).attr('aria-expanded',open ? 'true' : 'false');
                });

                // search of the forum sidebar: the forums of the tree matching the words, their parents open,
                // the tree as it was once empty, Enter searches the topics with bbpress (the form, when its search is on)

                var $forums = $('.ltple-forum-wrap .wedocs-sidebar ul.doc-nav-list li.page_item');

                $forums.filter('.page_item_has_children').each(function(){

                    $(this).data('state',$(this).hasClass('wd-state-open') ? 'open' : 'closed');
                });

                $('.ltple-forum-wrap .ltple-forum-find input').on('input', function(){

                    var words = $.trim($(this).val()).toLowerCase().split(/\s+/).filter(Boolean);

                    if( !words.length ){

                        $forums.prop('hidden',false).filter('.page_item_has_children').each(function(){

                            var open = $(this).data('state') == 'open';

                            $(this).toggleClass('wd-state-open',open).toggleClass('wd-state-closed',!open);
                        });

                        $('.ltple-forum-wrap .ltple-forum-not-found').prop('hidden',true);

                        return;
                    }

                    $forums.prop('hidden',true);

                    var found = 0;

                    $forums.each(function(){

                        var title = $(this).find('> a .ltple-forum-title').text().toLowerCase();

                        var match = words.every(function(word){ return title.indexOf(word) > -1; });

                        if( match ){

                            found++;

                            $(this).prop('hidden',false).parents('li.page_item').prop('hidden',false).removeClass('wd-state-closed').addClass('wd-state-open');
                        }
                    });

                    $('.ltple-forum-wrap .ltple-forum-not-found').prop('hidden',found > 0);
                });
            }
            
            if( $('#sidebarCollapse').length > 0 ){
                
                if( $('body').width() < 950 ){
                    
                    $sidebar.addClass('collapsed');
                }
                
                // the menu icon while the sidebar is closed, the back arrow while it is open
                
                var sync = function(){
                    
                    var open = !$sidebar.hasClass('collapsed');
                    
                    $('#sidebarCollapse').toggleClass('is-collapsed',!open).attr('aria-expanded',open ? 'true' : 'false');
                };
                
                sync();
                            
                $('#sidebarCollapse').on('click', function () {
                    
                    $sidebar.toggleClass('collapsed');
                    
                    sync();
                    
                    navigationResize();
                });
            }
        }
		
		// compact sidebar: as high as the window, with a search of its links on the dashboard
		
		// content loaded after the page from a rest route answering { html }, its pagination in place:
		// the page in the url (data-page-arg), back and forward load it again, see LTPLE_Client_Ranking::get_world_ranking()
		
		function set_async_content(){
			
			$('.ltple-async-content[data-url]').each(function(){
				
				var $box = $(this), url = $box.attr('data-url'), arg = $box.attr('data-page-arg') || 'page', request = null;
				
				function load(page,push){
					
					if( request ) request.abort();
					
					$box.attr('aria-busy','true').children(':not(.ltple-async-loading)').css('opacity',.5);
					
					if( !$box.children('.ltple-async-loading').length ){
						
						$box.prepend('<div class="ltple-async-loading" role="status" aria-label="Loading"></div>');
					}
					
					var data = {};
					
					data[arg] = page;
					
					request = $.ajax({
						
						type 		: 'GET',
						url 		: url,
						data 		: data,
						dataType 	: 'json'
					
					}).done(function(answer){
						
						$box.html( answer && typeof answer.html === 'string' ? answer.html : '' );
						
						if( push && window.history && history.pushState ){
							
							var current = new URL(window.location.href);
							
							current.searchParams.set(arg,page);
							
							history.pushState({ asyncPage : page },'',current.toString());
						}
						
						if( push ){
							
							var top = $box.offset().top - 80;
							
							if( $(window).scrollTop() > top ) $(window).scrollTop(Math.max(0,top));
						}
					
					}).fail(function(xhr,status){
						
						if( status === 'abort' ) return;
						
						$box.html('<div class="alert alert-warning">This could not be loaded, <a href="' + window.location.href.replace(/"/g,'&quot;') + '">reload the page</a>.</div>');
					
					}).always(function(){
						
						$box.removeAttr('aria-busy');
					});
				}
				
				$box.on('click','a.page-numbers',function(e){
					
					var page = parseInt(new URL(this.href,window.location.href).searchParams.get(arg),10) || 1;
					
					e.preventDefault();
					
					load(page,true);
				});
				
				$(window).on('popstate',function(){
					
					load(parseInt(new URL(window.location.href).searchParams.get(arg),10) || 1,false);
				});
				
				load(parseInt($box.attr('data-page'),10) || 1,false);
			});
		}
		
		function set_compact_sidebar(){
			
			var $sidebar = $('#sidebar.nav-compact');
			
			if( !$sidebar.length ){
				
				return;
			}
			
			var $wrapper = $sidebar.parent(), $links = $sidebar.find('.tabs-left > li:not(.gallery_type_title)').has('> a');
			
			// height left under the header of the website, which is scrolled with the page
			
			function fit(){
				
				var height = window.innerHeight - Math.max(0,Math.floor($wrapper[0].getBoundingClientRect().top));
				
				if( $sidebar.css('position') === 'absolute' ){
					
					// small screen: under the bar of the widget
					
					height -= parseInt($sidebar.css('top')) || 0;
				}
				
				$sidebar.css('height',Math.max(250,height));
			}
			
			fit();
			
			$(window).on('resize load scroll',fit);
			
			if( typeof ResizeObserver !== 'undefined' ){
				
				// header on several lines, or with a notice
				
				var headers = new ResizeObserver(fit);
				
				$wrapper.parents().addBack().each(function(){
					
					$(this).prevAll(':not(script,style,link)').each(function(){ headers.observe(this); });
				});
			}
			
			// link of the page always visible
			
			var active = $links.filter('.active')[0];
			
			if( active ){
				
				var hidden = active.getBoundingClientRect().bottom - $sidebar[0].getBoundingClientRect().bottom;
				
				if( hidden > 0 ){
					
					$sidebar.scrollTop(hidden + 40);
				}
				
				$(active).children('a').attr('aria-current','page');
			}
			
			// search of a page, the results replace the sections: the links of the sidebar at once,
			// then the best pages of all the panels, see LTPLE_Client_Dashboard::search_pages()
			
			var $find = $sidebar.find('.nav-find input'), $empty = $sidebar.find('.nav-not-found');
			
			if( !$find.length ){
				
				return;
			}
			
			var cache = {}, request = null, timer = null, searched = '', pending = false, open_first = false;
			
			function get_search(){
				
				return $.trim($find.val()).replace(/\s+/g,' ').toLowerCase();
			}
			
			function get_links(search){
				
				return $links.map(function(){
					
					var $link = $(this).children('a'), title = $.trim($link.text());
					
					return title.toLowerCase().indexOf(search) < 0 ? null : { title : title, url : $link[0].href, icon : $link.children().first().attr('class') };
				
				}).get();
			}
			
			function show(pages,is_final){
				
				$sidebar.find('.nav-result').remove();
				
				$links.add($sidebar.find('.gallery_type_title:not(.gallery_head)')).prop('hidden',searched !== '');
				
				$empty.prop('hidden',searched === '' || pages.length > 0 || !is_final);
				
				var $last = $empty;
				
				function add($item){
					
					$last = $item.addClass('nav-result').insertAfter($last);
				}
				
				$.each(pages,function(i,page){
					
					if( is_final && i < 2 ){
						
						add($('<li class="gallery_type_title"></li>').text(i ? 'Other results' : 'Best match'));
					}
					
					var $link = $('<a></a>').attr({ href : page.url, title : page.title }).append($('<span aria-hidden="true"></span>').addClass(page.icon),$('<span class="nav-result-title"></span>').text(page.title));
					
					if( page.section ){
						
						$link.append($('<small></small>').text(page.section));
					}
					
					add($('<li></li>').toggleClass('is-best',i === 0).append($link));
				});
				
				if( !is_final ){
					
					// removed with the results by the next call
					
					add($('<li class="nav-loading" role="status" aria-label="Searching"></li>'));
				}
			}
			
			function open_best(){
				
				var link = $sidebar.find('.nav-result > a')[0];
				
				if( link ) link.click();
			}
			
			function finish(pages){
				
				pending = false;
				
				show(pages,true);
				
				if( open_first ) open_best();
				
				open_first = false;
			}
			
			function find(){
				
				var search = get_search();
				
				if( search === searched ){
					
					return;
				}
				
				searched = search;
				
				clearTimeout(timer);
				
				if( request ) request.abort();
				
				open_first = false;
				
				pending = search !== '' && !cache[search];
				
				if( !pending ){
					
					show(cache[search] || [],true);
					
					return;
				}
				
				show(get_links(search),false);
				
				timer = setTimeout(function(){
					
					request = $.ajax({
						
						type 		: 'GET',
						url 		: $find.attr('data-url'),
						data 		: { search : search },
						dataType 	: 'json',
						headers 	: { 'X-WP-Nonce' : $find.attr('data-nonce') }
					
					}).done(function(data){
						
						cache[search] = data.pages;
						
						if( search === searched ) finish(data.pages);
					
					}).fail(function(){
						
						// session expired or no connection, only the links of the sidebar
						
						if( search === searched ) finish(get_links(search));
					});
				
				},150);
			}
			
			$find.on('input',find).on('keydown',function(e){
				
				if( e.key === 'Enter' ){
					
					e.preventDefault();
					
					// after the answer for the last letters
					
					if( pending ){
						
						open_first = true;
					}
					else{
						
						open_best();
					}
				}
				else if( e.key === 'Escape' ){
					
					$find.val('');
					
					find();
				}
			});
			
			// arrows from the search to the results
			
			$sidebar.on('keydown','.nav-find input, .nav-result > a',function(e){
				
				var step = e.key === 'ArrowDown' ? 1 : ( e.key === 'ArrowUp' ? -1 : 0 );
				
				if( !step || searched === '' ){
					
					return;
				}
				
				var $all = $find.add($sidebar.find('.nav-result > a')), index = $all.index(this) + step;
				
				if( index >= 0 && index < $all.length ){
					
					e.preventDefault();
					
					$all.eq(index).trigger('focus');
				}
			});
			
			// value kept by the browser when coming back to the page
			
			$(window).on('pageshow',find);
		}
		
		function set_collapsibles(){
			
			if( $('[data-toggle="collapse"]').length > 0 ){
			
				$('[data-toggle="collapse"]').on('click', function(e) {
					
					e.preventDefault();
					e.stopPropagation();
					
					const target = $(this).data('target');
					
					if( $(target).hasClass('collapse') ){
						
						$(target).removeClass('collapse');
						
						$(target).addClass('in').addClass('show');
					}
					else{
						
						$(target).removeClass('in').removeClass('show');
						
						$(target).addClass('collapse');
					}
				});
			}
		}
		
		function set_actionables(){
			
			if( $('[data-toggle="copy"]:not([data-loaded]').length > 0 ){
				
				$('[data-toggle="copy"]:not([data-loaded]').on('click', function(e) {
					
					e.preventDefault();
					
					var tagName = $(this).prop('tagName');
					
					if( tagName == 'INPUT' || tagName == 'BUTTON' ){
						
						var input = $(this).data('id');
						
						if( $(input).length > 0 ){
							
							var iTag = $(input).prop('tagName');
							
							var iValue = false;
							
							if( iTag == 'INPUT' ){
								
								iValue = $(input).val();
							}
							else if( iTag == 'TEXTAREA' ){
								
								iValue = $(input).text();
							}
							
							if( iValue !== false ){
								
								// a textarea keeps the line breaks
								
								var $temp = $("<textarea>");
							
								$("body").append($temp);
							
								$temp.val(iValue).select();
								
								document.execCommand("copy");
								
								$temp.remove();
														
								$.notify( 'Copied to clipboard', {
									
									className: 'info',
									position: 'top center'
								});
							}
						}
					}
                    
				}).attr('data-loaded','true');
			}
			
			if( $('[data-toggle="action"]').length > 0 ){
			
				$('[data-toggle="action"]').off().on('click', function(e) {
					
					e.preventDefault();
					
					var dialogId = $(this).closest('.ui-dialog-content').attr('id');
					
					var $btn = $('[data-target="\\#'  + dialogId + '"]');
					
					$btn.attr('disabled','disabled');
					
					if( $( '#' + dialogId + 'ActionLoader').length === 0 ){
						
						$btn.wrapInner( '<span id="' + dialogId + 'ActionText"></span>' );
						
						$btn.append( '<svg id="' + dialogId + 'ActionLoader" style="height:4px;margin-bottom:2px;" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 53 12" enable-background="new 0 0 0 0" xml:space="preserve"><circle fill="#EEEEEE" stroke="none" cx="6" cy="6" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.1"></animate></circle><circle fill="#EEEEEE" stroke="none" cx="26" cy="6" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.2"></animate></circle><circle fill="#EEEEEE" stroke="none" cx="46" cy="6" r="6"><animate attributeName="opacity" dur="1s" values="0;1;0" repeatCount="indefinite" begin="0.3"></animate></circle></svg>');
					}
					else{
						
						$('#' + dialogId + 'ActionLoader').show();
					}
					
					$('#' + dialogId + 'ActionText').hide();
					
					var refresh = $(this).attr('data-refresh');
					
					var tagName 	= $(this).prop('tagName');
					var method 		= 'get';
					var url 		= $(this).attr('href');
					var validity 	= true;
					var data;
						
					if( tagName == 'INPUT' || tagName == 'BUTTON' ){
						
						var $dform = $(this).closest('div[data-action]');
						
						if( $dform.length > 0 ){
							
							durl 	= $dform.data('action');
							dmethod = $dform.attr('data-method') || method;							
							
							$dform.wrap('<form action="'+durl+'" method="'+dmethod+'"></form>');
							
							$dform.removeAttr('data-action');
							$dform.removeAttr('data-method');
						}
						
						var $form = $(this).closest('form');
						
						if( $form.length > 0 ){
							
							if( $form[0].reportValidity() ){
								
								url 	= $form.attr('action') || url;
								method 	= $form.attr('method') || method;
								
								data 	= $form.serialize();
							}
							else{
								
								validity = false;
							}
						}
					}
					
					if( validity === true ){
						
						$( '#' + dialogId ).dialog('close');
						
						$.ajaxQueue({
										
							type 		: method,
							url  		: url,
							data		: data,
							cache		: false,
							beforeSend	: function(){
								
								
							},
							error: function(jqXHR,textStatus,errorThrown) {
								
								if( typeof textStatus !== typeof undefined && textStatus != 'error' ){
									
									$.notify( textStatus, {
										
										className: 'error',
										position: 'top center'
									});
								}
								else if( jqXHR.status == 404 ){
									
									data = jqXHR.responseText;
									
									if (typeof data === 'string' || data instanceof String){
								
										try {
											
											data = JSON.parse(data);
										}
										catch(e){
											
											data = JSON.parse(JSON.stringify(data));
										}
									}
								
									if( typeof data.message != typeof undefined ){
										
										// object response
										
										var message = data.message;						
									}							
									else{
										
										// text response
										
										var message = data;
									}
								
									$.notify( message, {
										
										className: 'warning',
										position: 'top center'
									});
								}
								else{
									
									$.notify( 'Error ' + jqXHR.status, {
										
										className: 'error',
										position: 'top center'
									});
								}
							},
							success: function(data) {
								
								if (typeof data === 'string' || data instanceof String){
									
									try {
										
										data = JSON.parse(data);
									}
									catch(e){
										
										data = JSON.parse(JSON.stringify(data));
									}
								}
								
								if( typeof data.message != typeof undefined ){
									
									// object response
									
									var message = data.message;
									
									if( typeof data.callback != typeof undefined ){
										
										eval(data.callback);
									}							
								}							
								else{
									
									// text response
									
									var message = data;
								}

								$.notify( message, {
									
									className: 'success',
									position: 'top center'
								});
                               
								if( refresh == 'self' ){
									
                                    if( typeof $.fn.bootstrapTable === 'function' && $('.table').length > 0 ){
                                        
                                        $('.table').bootstrapTable('refresh');
                                    }
                                    else{
                                        
                                        window.location.href = window.location.href;
                                    }
								}
								else if( refresh == 'parent' ){
									
                                    $('button[name="refresh"]:not(iframe button[name="refresh"])',window.top.document).trigger('click'); // refresh modal iframe
                                }
							},
							complete: function(){
								
								$btn.removeAttr('disabled');
								
								$('#' + dialogId + 'ActionLoader').hide();
								$('#' + dialogId + 'ActionText').show();
							}
						});
					}
					else {
						
						$btn.removeAttr('disabled');
								
						$('#' + dialogId + 'ActionLoader').hide();
						$('#' + dialogId + 'ActionText').show();
					}
				});
			}
		}
		
		function set_tooltips(){
			
			if( $('[data-toggle="tooltip"]:not([data-loaded]').length > 0 ){
			
				$('[data-toggle="tooltip"]:not([data-loaded]').tooltip().attr('data-loaded','true');
			}
		}
		
		function set_dialogs(){
			
			if( $('[data-toggle="dialog"]:not([data-loaded]').length > 0 ){
				
				$('[data-toggle="dialog"]:not([data-loaded]').each(function(e){
					
					var id 		= $(this).data('target');
					
					var width 	= $(this).data('width') || 'auto';
					
					var height 	= $(this).data('height') || 'auto';
					
					var resizable = $(this).data('resizable');
					
					if( typeof resizable == typeof undefined ) resizable = false;
					
					var draggable = $(this).data('draggable');
					
					if( typeof draggable == typeof undefined ) draggable = true;
					
					$(id).dialog({
						
						autoOpen 	: false,
						width 		: width,
						height 		: height,
						resizable 	: resizable,
						draggable 	: draggable
						
					});
					
					$(this).on('click',function(e){
						
						var $dialog = $(id);
						
						$dialog.dialog('open');
						
						if( $dialog.find('.nav-resizable').length ){
							
							navigationResize();
						}
						
						var dialogIframe = $dialog.find('iframe');
						
						if(dialogIframe.length > 0){
							
							var iframeSrc = dialogIframe.attr("src");
							
							if(typeof iframeSrc == typeof undefined || iframeSrc == false){
								
								iframeSrc = dialogIframe.attr("data-src");
						
								if(typeof iframeSrc !== typeof undefined && iframeSrc !== false){
									
									// show loader

									dialogIframe.addClass('svgLoader');

									// prevent browser caching

									iframeSrc = append_url_parameter(iframeSrc,"_i",Math.random());

									dialogIframe.attr("src", iframeSrc).on('load',function(){
									
										// hide loader

										dialogIframe.removeClass('svgLoader');
										
										// get input id
												
										//var inputId = dialogIframe.attr("data-input-id");
										
										//if( typeof inputId !== typeof undefined ){
										
											// insert media
											
											// delegated: rows are loaded after the iframe
											
											dialogIframe.contents().off("click.insertMedia").on("click.insertMedia", ".insert_media", function(e){
											
											    e.preventDefault();
											    e.stopPropagation();
											
											    var mediaSrc = imgProxy + encodeURIComponent( $(this).attr("data-src") );
											
											    document.getElementById("editorIframe").contentWindow.insertMedia(mediaSrc);
											
											    $dialog.dialog("close");
											});

										//}							
									});
								}
							}				
						}
					});
                    
                    $(this).attr('data-loaded','true');
				});
			}
		}
		
        function set_links(){
           
            const params = new URLSearchParams(window.location.search);
            
            if( params.get('output') === 'widget' ){
                
                $('#gallery_sidebar a').attr('target','_self');
                
                $('a').each(function() {
                    
                    if( !$(this).attr('target') && $(this).attr('href') ) {
                        
                        const href = $(this).attr('href');
                        
                        if( href.indexOf('http') === 0 ){
                            
                            const linkHost = new URL(href).hostname;

                            if( linkHost === window.location.hostname ) {
                                
                                $(this).attr('target', '_parent');
                            }
                            else {
                                
                                $(this).attr('target', '_blank');
                            }
                        }
                    }
                });
            }
            
            $(".open-url").on("click",function(e){
                
                e.preventDefault();

                var url = $(this).data("target");

                window.open(url,"_blank");
                
            });
            
            $(".copy-url").on("click",function(e){
                
                e.preventDefault();
                
                var url = $(this).data("target");
                
                var $temp = $("<input>");
                
                $("body").append($temp);
            
                $temp.val(url).select();
                
                document.execCommand("copy");
                
                $temp.remove();
                                
                $.notify( "Copied to clipboard", {
                                
                    className: "info",
                    position: "top center"
                });
            
            });
        }
        
		function set_table(){
			
			set_modals();
			
			set_actionables();
			
			set_dialogs();
			
			set_tooltips();
			
			$("img.lazy:not([data-loaded]").lazyload({
				
				container: $(".table tbody")
                
			}).attr('data-loaded','true');
			
			if( $(".pagination .page-link:not([data-loaded]").length > 0 ){
			
				$(".pagination .page-link:not([data-loaded]").on('click',function(){
					
					$("tbody").animate({ scrollTop: 0 }, "fast");
				}).attr('data-loaded','true');
			}
		}
			
		function adjustContainerHeight(target) {
		
			var container = $(target);
			
			var footerHeight = $("#ltple-footer").length > 0 ? $("#ltple-footer").height() : 0;
			
			var containerOffset = container.offset().top;
			
			var height = $(window).height() - containerOffset - footerHeight;
			
			container.css("height", height + "px").css("min-height", height + "px");
		}
		
		if( $("#ltple-wrapper #gallery_wrapper").length > 0 ){

			adjustContainerHeight("#ltple-wrapper #gallery_wrapper");
			adjustContainerHeight("#ltple-wrapper #gallery_sidebar");

			$(window).resize(function(){
				
				adjustContainerHeight("#ltple-wrapper #gallery_wrapper");
				adjustContainerHeight("#ltple-wrapper #gallery_sidebar");
			});
		}
		
		if( $(".nav-resizable").length ){

			if( typeof ResizeObserver != typeof undefined ){

				new ResizeObserver(navigationResize).observe(document.querySelector('.nav-resizable'));
			}
			else{
				
				window.onresize = navigationResize;
			}

			navigationResize();
		}
		
		if( $("iframe.full-height").length ){

			if( typeof ResizeObserver != typeof undefined ){

				new ResizeObserver(iframeResize).observe(document.querySelector('iframe.full-height'));
			}
			else{
				
				window.onresize = iframeResize;
			}

			iframeResize();
		}

        set_sidebar();
        
        set_nav_shortcuts();
        
		set_compact_sidebar();
        
		set_async_content();
        
		set_collapsibles();
		
		set_actionables();
		
		set_modals();
		
		// modals added to the page afterwards
		
		$(document).on('ltple:modals',set_modals);
		
		// links opening a page in a modal, the same as LTPLE_Client_Object::get_modal()
		
		$(document).on('click','[data-modal-url]',function(e){
			
			// new tab
			
			if( e.ctrlKey || e.metaKey || e.shiftKey ){
				
				return;
			}
			
			e.preventDefault();
			
			var $link = $(this);
			
			var $modal = $('<div class="modal fade modal-bare" tabindex="-1" role="dialog"><div class="modal-dialog modal-full" role="document"><div class="modal-content"><div class="modal-header"><button type="button" class="close m-0 p-0" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><iframe style="width:100%;position:relative;bottom:0;border:0;height:100vh;overflow:hidden;"></iframe></div></div></div>');
			
			$modal.attr('aria-label',$link.data('modal-title') || '');
			
			$modal.find('iframe').attr({ 'data-src' : $link.data('modal-url'), title : $link.data('modal-title') || '' });
			
			$modal.appendTo('body');
			
			set_modals();
			
			// loaded again the next time, with the new messages
			
			$modal.on('hidden.bs.modal',function(){
				
				$modal.remove();
				
			}).modal('show');
		});
		
		set_iframes();
						
		// lazyload images on scroll
		
		$("img.lazy").lazyload();
	
		// lazyload tab images 
		
		$('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
			
			var images = 0;
			
			$(e.target.hash).find('.lazy').each(function(){
				
				if( images < 8 ){
					
					var imageSrc = $(this).attr("data-original");
					$(this).attr("src", imageSrc).removeAttr("data-original");
					
					images++;						
				}
			});
		});
		
		// set collapse

		if( $('.navbar-collapse').length  > 0 ){
		
			$('.navbar-collapse').collapse({"toggle": false});
		}
		
		// set tooltips & popovers
			
		$('[data-toggle="tooltip"]').tooltip();
		
		if( typeof bootstrap === 'object' && typeof bootstrap.Modal === 'function' ){
			
			document.querySelectorAll('[data-bs-toggle="popover"]').forEach(el => new bootstrap.Popover(el));
		}
		else{
			
			$('[data-toggle="popover"]').popover().on("click", function(e) {
				
				if( $(this).attr('data-trigger') == 'hover' ){
					
					e.preventDefault();
					
					$(location).attr('href',$(this).attr('href'));
				}
			});
		}
		
		// set hash on click without jumb
		
		$('[data-toggle="tab"]').on('click', function(e) {
			
			e.preventDefault();
			
			if(history.pushState) {
				
				history.pushState(null, null, this.getAttribute("href"));
			}
			else {
				
				location.hash = this.getAttribute("href");
			}

			var tabs = location.hash.substring(1).split('_');
			
			$.each(tabs,function(n){
				
				$('a[href=\\#' + tabs[n] + ']').tab('show');
			});
			
			$('a[href=\\' + location.hash + ']').tab('show');
			
			return false;
		});
		
		// show active tab

		if(location.hash) {
			
			var tabs = location.hash.substring(1).split('_');

			$.each(tabs,function(n){

				$('a[href=\\#' + tabs[n] + ']').tab('show');
			});			
			
			$('a[href=\\' + location.hash + ']').tab('show');
		}
		else{
			
			// get active tabs from localStorage
			
			var selectedTab = localStorage.getItem('selectedTab');
			
			// restore active tabs
			
			if (selectedTab != null) {
				
				var tabs = selectedTab.substring(1).split('_');
				
				$.each(tabs,function(n){
					
					$('a[href=\\#' + tabs[n] + ']').tab('show');
				});
				
				$('a[href=\\' + selectedTab + ']').tab('show');
			}
		}

		// store active tabs in localStorage
		
		$('a[data-toggle="tab"]').on("shown.bs.tab", function (e) {
			
			var id = $(e.target).attr("href");
			
			localStorage.setItem('selectedTab', id);
		});

		// dialog boxes
		
		set_dialogs();
        
        // links
		
		set_links();  
        
        window.addEventListener('ltple.set.links', function(event) {
            
            //const eventData = event.detail;
            
            set_links();
        });
		
		// bootstrap table callbacks
		
		$('.table').on('load-success.bs.table', function(e) {
			
			set_table();
		});
		
		//load modal iframes
		
		$('.table').on('page-change.bs.table', function(e) {
			
			set_table();
		});
		
		// set infinit scroll

		if( $("#loadMore").length > 0  ){
			
			var loadingMore = false;
			
			$( window ).on('scroll touchstart', function() {
					
				if( $("#loadMore").length > 0 ){
					
					var url  = $("#loadMore").data("url");
							
					var page = $("#loadMore").data("page");

					if( typeof url != typeof undefined && typeof page != typeof undefined ){
					
						if( loadingMore == false && $(window).scrollTop() >= ( $(document).height() - $(window).height() - 200 ) ) {
							
							loadingMore = true;
							
							$.ajax({
								
								type	: "GET",
								url		: url,
								data	: {
									
									page: page + 1
								},
								complete: function() {
									
									loadingMore = false;
								},
								error: function(response) {
									
									
								},
								success: function(data) {
									
									var html = $($.parseHTML(data));
									
									// append items
									
									html.find(".hentry").each(function(i) {
										
										var elemId = $(this).attr("id");
										
										if( $( "#" + elemId ).length == 0 ){
									
											$("#loadMore").before($(this));
										}
									});
									
									var loadMore = html.find("#loadMore");
							
									if( loadMore.length > 0 ){
										
										$( "#loadMore" ).replaceWith(loadMore);
									}
									else{
										
										$("#loadMore").remove();
									}
									
									set_modals();
								}
							});
						}
					}
					else{
						
						$("#loadMore").remove();
					}
				}
			});
		}

        // visibility change
       
        document.addEventListener('visibilitychange', function() {
            
            if (!document.hidden) {

                // Refresh all initialized Bootstrap Tables
                
                $('table').each(function() {

                    if ($(this).data('bootstrap.table')) {
                        
                        $(this).bootstrapTable('refresh');
                    }
                });
            }
        });


		$("form").on("submit",function(e){
			
			// save tinyMCE
		
			if( typeof tinyMCE != typeof undefined && tinyMCE.editors.length > 0 ){
				
				$.each(tinyMCE.editors,function(i,editor){
					
					editor.save();
				});
			}
			
			// save CodeMirror
			
			if( typeof CodeMirror != typeof undefined ){
				
				if( $('.CodeMirror').length > 0 ){
				
					$('.CodeMirror').each(function(i,el) {
						
						el.CodeMirror.save();
					});
				}
			}
		});

		// collect info modals
		
		if( $('.collect-info').length > 0 ){
		
			$('.collect-info button').on('click', function (e) {
				
				e.preventDefault();
				
				$form = $(this).closest("form");
				
				$.ajax({
					
					type 		: $form.attr('method'),
					url  		: $form.attr('action'),
					data		: $form.serialize(),
					beforeSend	: function() {

						$('.collect-info').css('display','none');
						$('.collect-info-backdrop').css('display','none');
					},
					success: function(data) {
						
					}
				});
			});
		}
        
         // add close button to alerts
        
        function addCloseButton(alertElement) {
            
            if (!alertElement.find('.close').length) {
                
                let closeBtn = $('<button type="button" class="close" data-dismiss="alert" aria-label="Close">&times;</button>');
                
                closeBtn.on('click', function () {
                    
                    alertElement.remove();
                });
                
                alertElement.prepend(closeBtn);
            }
        }

        $('.alert').each(function () {
            
            addCloseButton($(this));
        });
	});
	
	// set hash on popstate

	$(window).on('popstate', function() {
		
		var anchor = location.hash || $("a[data-toggle=tab]").first().attr("href");
		
		if( typeof anchor != typeof undefined ){
		
			var tabs = anchor.substring(1).split('_');
						
			$.each(tabs,function(n){
				
				$('a[href=\\#' + tabs[n] + ']').tab('show');
			});
			
			$('a[href=\\' + anchor + ']').tab('show');
		}
	});
		
})(jQuery);