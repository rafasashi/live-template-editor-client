<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class LTPLE_Client_Json_API {
	
	var $parent;

	/**
	 * Constructor function
	 */
	public function __construct ( $parent ) {
		
		$this->parent 	= $parent;
	}

	public function get_table( $api_url, $fields=array(), $trash=false, $export=true, $search=true, $toggle=true, $columns=true, $header=true, $pagination=true, $form=true, $toolbar = 'toolbar', $card=false, $itemHeight=235, $fixedHeight=true, $echo=true, $pageSize=20 ){

		// bootstrap table css
		
		wp_register_style( 'ltple-bootstrap-table', esc_url( $this->parent->assets_url ) . 'css/bootstrap-table.min.css', array(), $this->parent->_version );
		wp_enqueue_style( 'ltple-bootstrap-table' );
		
		// bootstrap table js
		
		wp_register_script( 'ltple-bootstrap-table', esc_url( $this->parent->assets_url ) . 'js/bootstrap-table.min.js', array( 'jquery','ltple-bootstrap-js' ), $this->parent->_version);
		wp_enqueue_script( 'ltple-bootstrap-table' );

		//wp_register_script( 'ltple-bootstrap-table-export', esc_url( $this->parent->assets_url ) . 'js/bootstrap-table-export.js', array( 'jquery','ltple-bootstrap-js', $this->_token . 'sprintf' ), $this->parent->_version);
		//wp_enqueue_script( 'ltple-bootstrap-table-export' );
		
		//wp_register_script( 'ltple-table-export', esc_url( $this->parent->assets_url ) . 'js/tableExport.js', array( 'jquery' ), $this->parent->_version);
		//wp_enqueue_script( 'ltple-table-export' ); 
		
		wp_register_script( 'ltple-bootstrap-table-mobile', esc_url( $this->parent->assets_url ) . 'js/bootstrap-table-mobile.min.js', array( 'jquery','ltple-bootstrap-js' ), $this->parent->_version);
		wp_enqueue_script( 'ltple-bootstrap-table-mobile' ); 		

		wp_register_script( 'ltple-bootstrap-table-filter-control', esc_url( $this->parent->assets_url ) . 'js/bootstrap-table-filter-control.min.js', array( 'jquery','ltple-bootstrap-js' ), $this->parent->_version);
		wp_enqueue_script( 'ltple-bootstrap-table-filter-control' ); 
        
        wp_register_script( 'ltple-sticky-table-headers', esc_url( $this->parent->assets_url ) . 'js/jquery.stickytableheaders.min.js', array( 'jquery','ltple-bootstrap-js' ), $this->parent->_version);
		wp_enqueue_script( 'ltple-sticky-table-headers' ); 

		$tableId = $this->get_table_id($api_url);
		
		wp_register_script( 'ltple-table-' . $tableId, '', array( 'ltple-bootstrap-table' ) );
		wp_enqueue_script( 'ltple-table-' . $tableId );
		wp_add_inline_script( 'ltple-table-' . $tableId, $this->get_table_script($api_url,$pagination) );
		
		$show_toolbar = ( ( $search || $export || $toggle || $columns ) ? true : false );
		
		$responsive = ( $card || $pagination === 'scroll' ? false : true );
		
		//$pagination = false;
		
		// get table style

		$style = '';
			
			if(!$show_toolbar){
				
				$style .= '#'.$toolbar.'{display:none;}';
			}
			
			$style .= '
			
			.table, .fixed-table-loading {
				
				background-color:#fbfbfb !important;
				border:none !important;
			}
			
			tbody {
				
				overflow-y: auto;
				overflow-x: hidden;
				display:block;
			}
							
			.bs-bars, .fixed-table-footer, .no-records-found {
				
				display:none;
			}
			
			.float-right{
			    float:right;
			}
			
			.float-left{
			    float:left;
			}
			
			#content .nav{
					
				padding-right:35vw !important;		
			}

			@media (min-width: 768px) {

				#content .nav{
						
					padding-right:20vw !important;		
					
				}
			}
			
			.fixed-table-toolbar .btn {

				margin: 5px '.( $this->parent->modalId ? '15px' : '0' ).' 0 0;
			}
			
			';

			if( $pagination === 'scroll' ){
				
				$style .= '
				
				html, #ltple-wrapper{
					
					overflow:hidden;
				}
				
				#ltple-wrapper #gallery_sidebar{
				
					overflow-x:hidden;
					overflow-y:auto;
				}

				.bootstrap-table{
					
					position: relative;
					height:auto;					
				}
				
				.wraptotop, .footer{
					
					display:none;
				}
				
				';
			}
			elseif( $pagination === true ){

				$style .= '
				
				.bootstrap-table{
					
					position: relative;
					height: ' . ( $card === true ? 'calc( 100vh - 160px )' : 'auto' ).';					
				}
			
				.fixed-table-pagination{
					
					padding: 0px 15px;
					border-top: 1px solid #ddd;
					border-bottom: none;
					background: #fbfbfb;
					background-image: -webkit-linear-gradient(#f2f2f2,#fbfbfb);
					background-image: -o-linear-gradient(#f2f2f2,#fbfbfb);
					background-image: -moz-linear-gradient(#f2f2f2,#fbfbfb);
					background-image: linear-gradient(#f2f2f2,#fbfbfb);
					min-height: 54px;
					right: 0;
					left: 0;
					position: ' . ( $card === true ? 'absolute' : 'relative' ).';
				}
				
				.pagination-detail {
					
					position:absolute;
					left: 10px;
				}
				
				.pagination-info {
					
					display:none;
				}

				.page-list .btn {
					
					padding: 5px 10px;
				}
				
				';
			}

			if( $card !== false ){
				
                $style .= '.bootstrap-table a.btn{';
                    
                    $style .= 'background-color:#f5f5f5;';
                    $style .= 'font-size:11px;';
                    $style .= 'padding: 8px;';
                    $style .= 'font-weight:bold;';
                    $style .= 'box-shadow:0px 0px 12px -12px rgb(153 153 153 / 42%), 0px 3px 9px 0px rgb(0 0 0 / 12%), 0 0px 10px -5px rgb(153 153 153 / 20%);';
                    $style .= 'color:#566674;';
               
                $style .= '}';
                
                $style .= '.bootstrap-table a.btn:hover, .bootstrap-table a.btn:active{';
                    
                    $style .= 'color:#fff;';
                    $style .= 'background-color:#566674;';
                    $style .= 'box-shadow:0 14px 26px -12px rgb(153 153 153 / 42%), 0 4px 23px 0px rgb(0 0 0 / 12%), 0 8px 10px -5px rgb(153 153 153 / 20%)';
                    
                $style .= '}';
                
				if( $pagination != 'scroll' ){
						
					$style .= 'tbody {
						
						height:calc( 100vh - 270px);
					}';					
				}

				$style .= 'tr {
					
					float: left;
					margin: 0;
					padding: 0;
					border-radius: 0;
					border: none;
					height: auto;
					min-height: '.$itemHeight.'px;
					width: 100%;
					overflow: hidden;
					background-color: transparent !important;
					box-shadow: none;
					position:relative;		
					display:inline-block !important;
				}';
				
				$style .= '@media (min-width: 768px) {';

					if( $pagination != 'scroll' ){
						
						$style .= 'tbody {
							
							height:calc( 100vh - ' . ( $this->parent->inWidget ?  130 : 220 ) . 'px);				
						}';					
					}
					
					$style .= 'tr {';
					
						if( $card === true || $card == 2 || $card == 4 ){
							
							$style .= 'width: 50%; /*sm-6*/';
						}
						elseif( $card == 1 ){
							
							$style .= 'width: 100%; /*lg-12*/';
						}
						
					$style .= '}';
					
				$style .= '}';
				
				$style .= '@media (min-width: 992px) {';
					
					$style .= 'tr {';
						
                        if( $card === true || $card == 3 || $card === 4 ){
						
							$style .= 'width: 33.33333333%; /*md-4*/';
						}
						elseif( $card == 2 ){
						
							$style .= 'width: 50%; /*md-6*/';
						
						}
						elseif( $card == 1 ){
							
							$style .= 'width: 100%; /*lg-12*/';
						}
						
					$style .= '}';
					
				$style .= '}';
				
				$style .= '@media (min-width: 1200px) {';
					
					$style .= 'tr {';
						
                        if( $card === true || $card == 4 ){
                            
                            $style .= 'width: 25%; /*lg-3*/';
                        }
                        else if( $card === 3 ){
						
							$style .= 'width: 33.33333333%; /*lg-4*/';
						}
						elseif( $card == 2 ){
						
							$style .= 'width: 50%; /*md-6*/';
						
						}
						elseif( $card == 1 ){
							
							$style .= 'width: 100%; /*lg-12*/';
						}
						
					$style .= '}';
					
				$style .= '}';

				$style .= 'td {
					
					border:none !important;
					left: 0;
					right: 0;
					top: 0;
					bottom: 0;
					position: absolute;
					min-height: ' . ( $itemHeight - 10 ) . 'px;
					
				}';
			
				$style .= '.card-view .title {
					
					display:none !important;
					
				}';
			
			}
			else{
				
				$style .= '
				
				thead, tbody tr {
					
					display:table;
					width:100%;
					table-layout:fixed; /* even columns width , fix width of table too*/
				}
			
				tr th:first-child, tr td:first-child {

					width:120px;
				}

				/* mobile card view of list tables */

				.table-list.table-card-view tbody tr {

					display:block;
					width:100%;
					table-layout:auto;
					margin:0 0 10px 0;
					background-color:#fff !important;
					border:1px solid #e5e5e5;
					border-radius:4px;
					overflow:hidden;
				}

				.table-list.table-card-view tbody tr td,
				.table-list.table-card-view tbody tr td:first-child {

					display:block;
					width:100% !important;
					padding:0 !important;
					border:none !important;
				}

				.table-list.table-card-view .card-views {

					display:block;
				}

				.table-list.table-card-view .card-view {

					display:flex;
					flex-wrap:wrap;
					align-items:flex-start;
					gap:4px 10px;
					padding:8px 12px;
					border-bottom:1px solid #f0f0f0;
					overflow-wrap:anywhere;
					word-break:break-word;
					text-align:left;
				}

				.table-list.table-card-view .card-view:last-child {

					border-bottom:none;
				}

				.table-list.table-card-view .card-view .title {

					flex:0 0 35%;
					max-width:35%;
					min-width:0;
					font-size:12px;
					color:#888;
				}

				.table-list.table-card-view .card-view .title:empty {

					display:none;
				}

				.table-list.table-card-view .card-view .value {

					flex:1 1 0;
					min-width:0;
				}

				/* untitled first column (preview) as a square thumbnail */

				.table-list.table-card-view .card-view:first-child .title:empty + .value {

					flex:0 0 80px;
					width:80px;
					height:80px;
					overflow:hidden;
					border-radius:4px;
				}

				.table-list.table-card-view .card-view:first-child .title:empty + .value div[style*="background"] {

					width:80px !important;
					height:80px !important;
					min-height:0 !important;
					background-size:cover !important;
					background-position:center center !important;
					display:block !important;
				}

				.table-list.table-card-view .card-view:first-child .title:empty + .value img {

					width:80px;
					height:80px;
					max-width:none;
					object-fit:cover;
				}

				.table-list.table-card-view .card-view .value img {

					max-width:100%;
					height:auto;
				}

				.table-list.table-card-view .card-view .value .btn {

					margin:2px;
					white-space:normal;
				}';
				
				if( $header === false && $fixedHeight === true ){
					
					$style .= '
					
					thead {
						width: calc( 100% - 6px );
					}					
					
					tbody {
						
						height:calc( 100vh - 100px);
					}
					
					@media (min-width: 768px) {

						tbody {
							
							height:calc( 100vh - 230px);				
						}
					}';
				}
			}
			
		wp_register_style( 'ltple-table-' . $tableId, false, array());
		wp_enqueue_style(  'ltple-table-' . $tableId );
		wp_add_inline_style( 'ltple-table-' . $tableId, $style);
		
		// get table content
		
		$table =  '';
		
		if($form){
		
			$table .=  '<form id="tableForm" action="' . apply_filters('rew_post_request_url',$this->parent->urls->current) . '" method="post">';
		}
	
		$table .=  '<div id="'.$toolbar.'" class="btn-group">';
			
			if($trash){
			
				$table .=  '<button id="trash" type="button" class="btn btn-default">';
					$table .=  '<i class="glyphicon glyphicon-trash"></i>';
				$table .=  '</button>';
			}
			
			if($export){
			
				$table .=  '<button id="export" class="btn btn-default">';
				
					$table .=  '<i class="glyphicon glyphicon-export"></i>';
					
				$table .=  '</button>';
			}
			
		$table .=  '</div>';
		
		$table .=  '<table id="'.$tableId.'" class="table table-striped table-' . ( $card !== false ? 'grid' : 'list' ) . '" style="border:none;background:transparent;" ';
			
			$table .=  'data-toggle="table" ';
			//$table .=  'data-height="400" ';
			
			if( $pagination === 'scroll' ){
				
				$table 	.=  'data-pagination="false" ';
				$table	.=  'data-side-pagination="server" ';
				$table 	.=  'data-page-size="' . $pageSize . '" ';
				$table 	.=  'data-filter-control="false" ';
				$table 	.=  'data-sortable="false" ';
				$table 	.=  'data-ajax="tableRequest" ';
			}
			else{
				
				$table 	.=  'data-pagination="'.( $pagination ? 'true' : 'false' ).'" ';
				//$table .=  'data-pagination-v-align="both" ';
				$table 	.=  'data-page-size="' . $pageSize . '" ';
				$table 	.=  'data-page-list="[20, 50, 100, 200, 500]" ';
				$table 	.=  'data-filter-control="true" ';
				$table 	.=  'data-sortable="true" '; 
                $table 	.=  'data-url="' . $api_url . '" ';
			}
			
			$table 	.=  'data-show-refresh="true" ';
			$table .=  'data-search="'.( $search ? 'true' : 'false' ).'" ';

			$table .=  'data-show-header="'.( $header ? 'true' : 'false' ).'" ';
			$table .=  'data-show-toggle="'.( $toggle ? 'true' : 'false' ).'" ';
			$table .=  'data-show-columns="'.( $columns ? 'true' : 'false' ).'" ';
			$table .=  'data-show-export="'.( $export ? 'true' : 'false' ).'" ';
			$table .=  'data-buttons-class="primary" ';
			$table .=  'data-card-view="'.( $card ? 'true' : 'false' ).'" ';
			$table .=  'data-mobile-responsive="'.( $responsive ? 'true' : 'false' ).'" ';

			if( $responsive ){

				// switch list tables to card view on phones and portrait tablets

				$table .=  'data-min-width="767" ';
			}

			//$table .=  'data-sort-order="desc" ';   
			//$table .=  'data-sort-name="description" ';
			$table .=  ( $show_toolbar ? 'data-toolbar="#'.$toolbar.'" ' : '' );
		
		$table .=  '>';
		
			$table .=  '<thead>';
			
				$table .=  '<tr>';
				
					foreach($fields as $field){
						
						$table .=  '<th ';
						
							foreach($field as $key => $value){
								
								if( $key!= 'content' ){
									
									$table .=  'data-'.$key.'="'.$value.'" ';
								}
							}
							
						$table .=  '>'.(!empty($field['content']) ? $field['content'] : '').'</th>';				
					}

				$table .=  '</tr>';
			
			$table .=  '</thead>';
			
			$table .=  '<tbody></tbody>';
			
		$table .=  '</table>';

		if($form){	
		
			$table .=  '</form>';
		}
		
		if($echo===true){
			
			echo $table;
		}
		else{
			
			return $table;
		}
	}
	
	public function get_table_id( $api_url){
	
		return 'table_'  . md5($api_url);
	}
	
	public function get_table_script($api_url,$pagination){
		
		$tableId = $this->get_table_id($api_url);
					
		$script =  ";(function($){ ";

		if( $pagination === 'scroll' ){
			
			// infinit scrolling

			$url = parse_url($api_url);
			
			$args = array();
			
			if( !empty($url['query']) ){
				
				parse_str(html_entity_decode($url['query']),$args);
			}
			
			$args['page'] = '[JS_PAGE_VAR]';
			
			$json = json_encode($args);
			
			$json = str_replace('"[JS_PAGE_VAR]"','1',$json);
			
			$script .=  "

			var tableLoading 	= false;
			var tableXhr 		= null;
			var tableMargin		= 300;
			var tableUrl 		= '" . $url['scheme'] . "://" . $url['host'] . $url['path'] . "';
			var tableData		= " . $json . ";
			
			function tableRequest(){
				
				tableLoading = true;
				
				tableXhr = $.ajax({
					
					type 		: 'GET',
					url  		: tableUrl,
					data		: tableData,
					beforeSend	: function() {

						$('.table tbody').append('<tr class=\"tableLoader\"><td style=\"background-repeat:no-repeat;background-position:center center;background-image:url(" . $this->parent->assets_url . "/loader.gif);\"></td></tr>');
					},
					success: function(data) {
						
						++tableData.page;
						
						$('.fixed-table-loading').hide();
						
						$('#" . $tableId . " .tableLoader').remove();
						
						if( typeof data != typeof undefined ){
							
							if( data.length > 0 ){
								
								$('.no-records-found').remove();
                                
								const fragment = document.createDocumentFragment();
                                
                                data.forEach(item => {
                                    
                                    const content = item?.item || 'Item field missing';
                                    
                                    const row = document.createElement('tr');
                                    
                                    row.innerHTML = '<td>' + content + '</td>';
                                    
                                    fragment.appendChild(row);
                                });
								
                                $('.table tbody').append(fragment);
								
                                $('.table').trigger('page-change.bs.table');
							}
							
							if( data.length < $('#".$tableId."').data('page-size') ){
								
								tableLoading = 'stopped';
							}
							else{
								
								tableLoading = false;
							}
						}
						else{
							
							tableLoading = false;
						}
					},
					complete: function(data){
						
						
					}
				});
				
			}
			
            $(window).on('pageshow', function () {
                
                tableRequest();
            });
			
			$(document).ready(function(){
				
				$('#".$tableId." tbody').scroll(function() {

					if ( $('#".$tableId." tbody tr').length < $('#".$tableId."').data('page-size') || tableLoading == true || tableLoading == 'stopped' ) return;
					
					if( $('#".$tableId." tbody').scrollTop() + $('#".$tableId." tbody').innerHeight() + tableMargin >= $('#".$tableId." tbody').prop('scrollHeight') ) {
						
						tableRequest();
					}
				});
				
				$('#".$tableId."').on('refresh.bs.table',function(e){
					
					// items of the previous search or filter
					
					if( tableXhr ) tableXhr.abort();
					
					$('#".$tableId." tbody').empty();
					
					tableData.page 	= 1;
					tableLoading 	= false;

					tableRequest();								
				});
				
				// table height

				const observer = new ResizeObserver(entries => {
					
					var offset = $('#".$tableId." tbody').offset().top;

					var height = window.innerHeight - offset;
					
					$('#".$tableId." tbody').css('height',height + 'px').css('min-height',height + 'px');
				})
				
				observer.observe(document.querySelector('body'))

				// table search
				
				$('#".$tableId."').on('search.bs.table',function(e,text){
					
					e.preventDefault();
					
					tableData.page 	= 1;
					tableData.s 	= text;

					$('#".$tableId."').bootstrapTable('refresh');
				}); 
                
				// table filters
                
				if( $('#tableFilters').length > 0 ){
									
					$('#tableFilters').change(function () {
                        
                        var rangeInput = false;
                        
                        if( $('#tableFilters select[name=\"range\"]').length ){
                            
                            rangeInput = $('#tableFilters select[name=\"range\"]');
                            
                            rangeInput.prop('disabled',true);
						}
                        
						tableData['filter'] =  $('#tableFilters').serialize();
                        
                        var url = new URL(window.location.href);
                            
                        url.searchParams.set('filter',tableData['filter']);

                        if( rangeInput ){
                        
                            rangeInput.prop('disabled',false);
                            
                            // set range value
                            
                            tableData['range'] = rangeInput.val();
                            
                            url.searchParams.set('range',tableData['range']);
                        }
                        
                        // modify the URL
                         
                        history.replaceState(null,'',url.toString());
                        
						$('#".$tableId."').bootstrapTable('refresh');

					});
				}
			});";
		}
		else{
			
			$script .= "$(document).ready(function(){

				// card view class for the mobile list layout

				function tableCardView(){

					var bt = $('#".$tableId."').data('bootstrap.table');

					$('#".$tableId."').toggleClass('table-card-view', !!( bt && bt.options.cardView ) );
				}

				$('#".$tableId."').on('post-body.bs.table toggle.bs.table', tableCardView);

				tableCardView();

				// table filters

				if( $('#tableFilters').length > 0 ){

					$('#tableFilters').change(function () {

						var tableFilters = {};

						$('#tableFilters :input').filter(function(index, element) {

							var name = $(element).attr('name');

							var val = '';

							if( $(element).attr('type') == 'checkbox' ){

								name = name.replace('[]', '[' + $(element).val() + ']');

								if($(element).is(':checked')){

									val = 'true';
								}
							}
							else{

								val = $(element).val();									
							}

							if( val != '' && val != 0 && val != $(element).attr('data-original') ){

								tableFilters[name] = val;
							}										
						});

						$('#".$tableId."').bootstrapTable('filterBy',tableFilters);

					});
				}
				
				// sticky headers

                $('#".$tableId."').stickyTableHeaders();

			});";
		}

		$script .= " })(jQuery);

        function numericSorter(a,b){
                
            // Ensure values are strings
            a = (a || '').toString().trim();
            b = (b || '').toString().trim();

            const specials = ['N/A', '-', 'Unlimited', '∞', 'None', 'No Limit'];
            const aSpecial = specials.some(s => a.toLowerCase().includes(s.toLowerCase()));
            const bSpecial = specials.some(s => b.toLowerCase().includes(s.toLowerCase()));

            if (aSpecial && !bSpecial) return 1;   // push specials to bottom
            if (!aSpecial && bSpecial) return -1;
            if (aSpecial && bSpecial) return 0;

            const numA = parseFloat(a.replace(/[^0-9.\-]/g, '')) || 0;
            const numB = parseFloat(b.replace(/[^0-9.\-]/g, '')) || 0;

            // Compare numeric part first
            if (numA !== numB) return numA - numB;

            // If numeric parts are equal, compare the remaining text alphabetically
            const textA = a.replace(/[0-9.\-\s]/g, '').toUpperCase();
            const textB = b.replace(/[0-9.\-\s]/g, '').toUpperCase();

            return textA.localeCompare(textB);
        }";
		
		return $script;
	}
	
	/**
	 * Main LTPLE_Client_Json_API Instance
	 *
	 * Ensures only one instance of LTPLE_Client_Json_API is loaded or can be loaded.
	 *
	 * @since 1.0.0
	 * @static
	 * @see LTPLE_Client()
	 * @return Main LTPLE_Client_Json_API instance
	 */
	public static function instance ( $parent ) {
		
		if ( is_null( self::$_instance ) ) {
			
			self::$_instance = new self( $parent );
		}
		
		return self::$_instance;
		
	} // End instance()

	/**
	 * Cloning is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __clone () {
		_doing_it_wrong( __FUNCTION__, __( 'Cheatin&#8217; huh?' ), $this->parent->_version );
	} // End __clone()

	/**
	 * Unserializing instances of this class is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __wakeup () {
		_doing_it_wrong( __FUNCTION__, __( 'Cheatin&#8217; huh?' ), $this->parent->_version );
	} // End __wakeup()	
} 