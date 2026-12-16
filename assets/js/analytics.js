;(function($){
	
	// fills all the widgets of the analytics panel from one request
	
	$(document).ready(function(){
		
		var settings = window.ltpleAnalytics;
		
		if( !settings || $('#analytics').length < 1 ){
			
			return;
		}
		
		var color = settings.color;
		
		var charts = [];
		
		function message(selector,text){
			
			$(selector).empty().append( $('<div style="text-align:center;padding-top:90px;color:#bbb;"></div>').text(text) );
		}
		
		function unavailable(){
			
			$('#analyticsTotal,#analyticsVideosTotal').text('-');
			
			message('#analyticsLoads,#analyticsVideos,#analyticsDevices,#analyticsProjects,#analyticsUsers,#analyticsCountries','Data unavailable, please try again later');
		}
		
		function canvas(selector,label){
			
			return $('<canvas role="img"></canvas>').attr('aria-label',label).appendTo( $(selector).empty() )[0].getContext('2d');
		}
		
		function percent(loads,total){
			
			var value = total > 0 ? 100 * loads / total : 0;
			
			return ( value > 0 && value < 1 ? '<1' : Math.round(value) ) + '%';
		}
		
		function countryName(code){
			
			if( /^[A-Z]{2}$/.test(code) && code !== 'XX' && code !== 'T1' && window.Intl && Intl.DisplayNames ){
				
				try {
					
					return new Intl.DisplayNames(['en'],{type:'region'}).of(code);
				}
				catch(e){}
			}
			
			return code === 'XX' || code === 'unknown' ? 'Unknown' : code;
		}
		
		function drawLoads(selector,loads,name){
			
			if( !loads || !loads.data || !loads.data.labels.length ){
				
				message(selector,'No ' + name.toLowerCase() + ' yet');
				
				return;
			}
			
			// mondays only, or all the days of a short period
			
			var isShort = loads.data.labels.length <= 14;
			
			$.each(loads.data.datasets,function(i,dataset){
				
				dataset.borderColor 	= color;
				dataset.backgroundColor = color + '24';
				dataset.tension 		= 0.4;
				dataset.fill 			= true;
			});
			
			charts.push(new Chart(canvas(selector,name + ' by day'),{
				
				type	: 'line',
				data	: loads.data,
				options	: {
					responsive			: true,
					maintainAspectRatio	: false,
					scales: {
						x: {
							ticks: {
								
								autoSkip: isShort,
								callback: function(val){
									
									var label = this.getLabelForValue(val);
									
									if( isShort || new Date(label).getUTCDay() === 1 ){
										
										var arr = label.split('-');
										
										return arr[2] + '/' + arr[1];
									}
									
									return null;
								}
							}
						},
						y: {
							beginAtZero	: true,
							ticks		: { precision : 0 },
							title		: { display : true, text : name }
						}
					},
					plugins: { legend: { display: false } }
				}
			}));
		}
		
		function drawDevices(devices){
			
			var total = 0;
			
			$.each(devices,function(i,device){
				
				total += device.loads;
			});
			
			charts.push(new Chart(canvas('#analyticsDevices','Image loads by device'),{
				
				type	: 'doughnut',
				data	: {
					labels	: $.map(devices,function(device){
						
						return device.name.charAt(0).toUpperCase() + device.name.slice(1) + ' ' + percent(device.loads,total);
					}),
					datasets: [{
						label			: 'Image loads',
						data			: $.map(devices,function(device){ return device.loads; }),
						backgroundColor	: $.map(devices,function(device,i){ return color + ( ['ff','99','55','24'][i] || '24' ); })
					}]
				},
				options	: {
					responsive			: true,
					maintainAspectRatio	: false,
					plugins: { legend: { position: 'bottom' } }
				}
			}));
		}
		
		function drawList(selector,items,total){
			
			var $list = $('<div></div>');
			
			$.each(items,function(i,item){
				
				var $row = $('<div style="position:relative;display:flex;justify-content:space-between;padding:6px 8px;margin-bottom:4px;"></div>');
				
				$('<div style="position:absolute;top:0;bottom:0;left:0;"></div>').css({
					
					width 			: Math.min(100,total > 0 ? 100 * item.loads / total : 0) + '%',
					backgroundColor : color + '24'
					
				}).appendTo($row);
				
				// a long name is cut, its id and the number are always complete
				
				var id = ( item.name.match(/ - #\d+$/) || [''] )[0];
				
				$('<span style="position:relative;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>').text( item.name.slice(0,item.name.length - id.length) ).appendTo($row);
				
				$('<span style="position:relative;white-space:pre;margin-right:auto;"></span>').text(id).appendTo($row);
				
				$('<span style="position:relative;white-space:nowrap;padding-left:10px;"></span>').text( item.loads.toLocaleString() + ' (' + percent(item.loads,total) + ')' ).appendTo($row);
				
				$list.append($row);
			});
			
			$(selector).empty().append($list);
		}
		
		function withOther(items,total){
			
			var other = total;
			
			$.each(items,function(i,item){
				
				other -= item.loads;
			});
			
			return other > 0 ? items.concat([{ name : 'Other', loads : other }]) : items;
		}
		
		function load(refresh){
			
			$('.analytics-refresh').prop('disabled',true).find('i').addClass('fa-spin');
			
			$.ajaxQueue({
				
				type 	: 'GET',
				url 	: settings.url,
				data 	: refresh ? { refresh : 1 } : {},
				cache 	: false,
				success : function(data){
					
					if( data && data.loads && data.loads.data ){
						
						draw(data);
					}
					else{
						
						unavailable();
					}
				},
				error 	: function(){
					
					// a failed refresh keeps the current widgets
					
					if( refresh ){
						
						$('#analyticsUpdated').text(', refresh failed');
					}
					else{
						
						unavailable();
					}
				},
				complete : function(){
					
					$('.analytics-refresh').prop('disabled',false).find('i').removeClass('fa-spin');
				}
			});
		}
		
		function draw(data){
			
			$.each(charts,function(i,chart){
				
				chart.destroy();
			});
			
			charts = [];
			
			$('#analyticsTotal').text( Number(data.loads.totals.curr_mth).toLocaleString() );
			
			$('#analyticsUpdated').text( data.import_error ? ', import error: ' + data.import_error : ( data.updated ? ', updated ' + new Date(data.updated * 1000).toLocaleString([],{ dateStyle : 'short', timeStyle : 'short' }) : ', import in progress' ) );
			
			$('#analyticsVideosTotal').text( data.videos ? Number(data.videos.totals.curr_mth).toLocaleString() : '-' );
			
			drawLoads('#analyticsLoads',data.loads,'Image loads');
			
			drawLoads('#analyticsVideos',data.videos,'Video loads');
			
			// percentages of a few loads mean nothing
			
			if( data.total < settings.minimum ){
				
				message('#analyticsDevices,#analyticsProjects,#analyticsUsers,#analyticsCountries','Not enough data yet');
				
				return;
			}
			
			drawDevices(data.devices);
			
			drawList('#analyticsProjects',withOther(data.projects,data.total),data.total);
			
			drawList('#analyticsUsers',withOther(data.users,data.total),data.total);
			
			drawList('#analyticsCountries',withOther($.map(data.countries,function(country){
				
				return { name : countryName(country.name), loads : country.loads };
				
			}),data.total),data.total);
		}
		
		$('.analytics-refresh').on('click',function(){
			
			load(true);
		});
		
		load(false);
	});
	
})(jQuery);
