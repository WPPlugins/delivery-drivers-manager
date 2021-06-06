<?php

/**
 * Route page.
 *
 * All the route functions.
 *
 * @package    PWDDM
 * @subpackage PWDDM/includes
 * @author     powerfulwp <cs@powerfulwp.com>
 */
/**
 * Route page.
 *
 * All the route functions.
 *
 * @package    PWDDM
 * @subpackage PWDDM/includes
 * @author     powerfulwp <cs@powerfulwp.com>
 */
class PWDDM_Route
{
    /**
     * Google_api_key variable.
     *
     * @var string
     */
    private  $pwddm_google_api_key ;
    /**
     * Initialize the class.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        $this->pwddm_google_api_key = get_option( 'pwddm_google_api_key', '' );
    }
    
    /**
     * Admin routes screen.
     *
     * @since 1.4.0
     * @return void
     */
    public function pwddm_routes_screen()
    {
        global  $pwddm_manager_id ;
        echo  '<div class="wrap container">' ;
        echo  '<div id="pwddm_routes_notice" style="display:none">' . esc_html( __( 'There are no routes for drivers.', 'pwddm' ) ) . '</div>' ;
        echo  '<div id="pwddm_routes" style="display:none">
				<div class="row">  
				<div class="col-12 col-md-8">  
				<div id="pwddm_map123"></div>
				</div>
				<div class="col-12 col-md-4">  
				<div id="driver-panel"></div>
				</div>
				</div>
				</div>
			  </div>' ;
        $pwddm_google_api_key = get_option( 'lddfw_google_api_key', '' );
        ?>

		<script>
			var geocoder;
			var infowindow;
			var driverMarker = [];
			var pwddm_waypts_array = [];
			var pwddm_map;
			<?php 
        echo  '
				var pwddm_ajax_url = "' . esc_url( admin_url( 'admin-ajax.php' ) ) . '";
				var pwddm_hour_text = "' . esc_js( __( 'hour', 'pwddm' ) ) . '";
				var pwddm_hours_text = "' . esc_js( __( 'hours', 'pwddm' ) ) . '";
				var pwddm_mins_text = "' . esc_js( __( 'mins', 'pwddm' ) ) . '";
				' ;
        ?>
		</script>

		<?php 
        $route = new PWDDM_Route();
        echo  $route->pwddm_route_script__premium_only() ;
        ?>
				<script>
				var pwddm_json='';
				function pwddm_get_routes_json()
				{
					return jQuery.ajax({
							type: "POST",
							url: pwddm_ajax_url,
							dataType: "json",
							 data: {
								action: 'pwddm_ajax',
								pwddm_service: 'pwddm_drivers_routes',
								pwddm_wpnonce: pwddm_nonce,
								pwddm_data_type: 'json',
								pwddm_manager_id: '<?php 
        echo  $pwddm_manager_id ;
        ?>'
							},
							success:function(data){
								pwddm_json = data;
							},
							error: function(request, status, error) {
								console.log(error);
							}
						})
				}

				function pwddm_drivers()
				{
					if( typeof pwddm_json['data'] != 'undefined' ){
						jQuery.each(pwddm_json['data'], function(i, data) {
						if(data['route'] != "") {
							jQuery.each(data['route'], function(i, route) {
							   var pwddm_driver_id   = route['driver'][0]['id'];
							   var pwddm_driver_name 		= route['driver'][0]['name'];
							   var pwddm_driver_image		= route['driver'][0]['Image'];
							   var pwddm_driver_color		= route['driver'][0]['color'];
								var pwddm_driver_img = '';
							   if ( pwddm_driver_image != ""){
								pwddm_driver_img = '<img src="'+pwddm_driver_image+'">';
							   } else
							   {
								pwddm_driver_img = '<img src="<?php 
        echo  plugins_url() . '/' . PWDDM_FOLDER . '/public/images/user.png?ver=' . PWDDM_VERSION ;
        ?>">';
							   }
							   //style='background-image:url("+pwddm_driver_image+")'
							   jQuery("#driver-panel").append("<div class='pwddm_driver_box active' data='"+pwddm_driver_id+"' id='driver_"+pwddm_driver_id+"'>" + pwddm_driver_img + "<div class='pwddm_driver_name'>" + pwddm_driver_name+ "</div><div class='pwddm_button'></div> <div class='pwddm_handle'></div> <div class='pwddm_line' style='background-color:"+pwddm_driver_color+";'></div> <div class='pwddm_directions-panel-listing container'></div></div>");

							})
						}
					});

					jQuery("body").on("click", ".pwddm_driver_box .pwddm_handle", function(){
						var pwddm_driver_box = jQuery(this).parent();
						if ( pwddm_driver_box.hasClass("open") )  {
							pwddm_driver_box.removeClass("open");
						} else {
							pwddm_driver_box.addClass("open");
						}
						//setInterval(function(){drivers_tracking()}, 30000);
						 return false;
					});

					jQuery("body").on("click", ".pwddm_driver_box .pwddm_button", function(){
						var pwddm_driver_box = jQuery(this).parent();
						if ( pwddm_driver_box.hasClass("active") )  {
							pwddm_driver_box.removeClass("active");
						} else {
							pwddm_driver_box.addClass("active");
						}
						pwddm_initMap();
						return false;
					});

					}
				}

				function pwddm_computeTotalDistance(pwddm_driverid,result) {
					var pwddm_totalDist = 0;
					var pwddm_totalTime = 0;
					var pwddm_distance_text = '';
					var pwddm_distance_array = '';
					var pwddm_distance_type = '';

					var pwddm_myroute = result.routes[0];
					for (i = 0; i < pwddm_myroute.legs.length; i++) {
						pwddm_totalTime += pwddm_myroute.legs[i].duration.value;
						pwddm_distance_text = pwddm_myroute.legs[i].distance.text;
						pwddm_distance_array = pwddm_distance_text.split(" ");
						pwddm_totalDist += parseFloat(pwddm_distance_array[0]);
						pwddm_distance_type = pwddm_distance_array[1];
					}
					pwddm_totalTime = (pwddm_totalTime / 60).toFixed(0);
					pwddm_TotalTimeText = pwddm_timeConvert(pwddm_totalTime);

					jQuery("#driver_" + pwddm_driverid ).find(".pwddm_total_route").html( "<b>" + pwddm_TotalTimeText + "</b> <span>(" + (pwddm_totalDist).toFixed(1) + " " + pwddm_distance_type + ")</span> " );
				}
				function pwddm_timeConvert(n) {
					var pwddm_num = n;
					var pwddm_hours = (pwddm_num / 60);
					var pwddm_rhours = Math.floor(pwddm_hours);
					var pwddm_minutes = (pwddm_hours - pwddm_rhours) * 60;
					var pwddm_rminutes = Math.round(pwddm_minutes);
					var pwddm_result = '';
					if (pwddm_rhours > 1) {
						pwddm_result = pwddm_rhours + " " + pwddm_hours_text + " ";
					}
					if (pwddm_rhours == 1) {
						pwddm_result = pwddm_rhours + " " + pwddm_hour_text + " ";
					}
					if (pwddm_rminutes > 0) {
						pwddm_result += pwddm_rminutes + " " + pwddm_mins_text;
					}
					return pwddm_result;
				}

				function pwddm_numtoletter(pwddm_num) {
						var pwddm_s = '',
							pwddm_t;

						while (pwddm_num > 0) {
							pwddm_t = (pwddm_num - 1) % 26;
							pwddm_s = String.fromCharCode(65 + pwddm_t) + pwddm_s;
							pwddm_num = (pwddm_num - pwddm_t) / 26 | 0;
						}
						return pwddm_s || undefined;
					}
				function pwddm_initMap() {
				
				if( typeof pwddm_json['data'] != 'undefined' ){

				//Create map
				var rendererOptions = {
					draggable: false,
					suppressMarkers: true,
				};
				var pwddm_directionsService = new google.maps.DirectionsService();
				var pwddm_directionsRenderer = new google.maps.DirectionsRenderer(rendererOptions);
				var pwddm_map = new google.maps.Map(
					document.getElementById('pwddm_map123'), {
						zoom: 6,
						center: { lat: 41.85, lng: -87.65 }
					}
				);
				pwddm_directionsRenderer.setMap(pwddm_map);

				var infowindow = new google.maps.InfoWindow();
					//Set route
					jQuery.each(pwddm_json['data'], function(i, data) {
						
						if(data['route'] != "") {
							jQuery.each(data['route'], function(i, route) {

								var pwddm_origin 		= route['origin'];
								var pwddm_destination 	= route['destination'];
								var pwddm_waypts_array  = [] ;
								var pwddm_color 		= route['driver'][0]['color'];
								var pwddm_driverid 		= route['driver'][0]['id'];
								var pwddm_drivername 	= route['driver'][0]['name'];

								jQuery.each(route['waypoints'], function(i, waypoints) {
									if ( i + 1 < route['waypoints'].length )
									{
										pwddm_waypts_array.push( waypoints["address"] );
									}
									else
									{
										pwddm_destination = waypoints["address"];
									}
								});

								 if ( jQuery( "#driver_" + pwddm_driverid ).hasClass("active") ) {

									// Add drivers icon
									var icon = {
										path: "M499.99 176h-59.87l-16.64-41.6C406.38 91.63 365.57 64 319.5 64h-127c-46.06 0-86.88 27.63-103.99 70.4L71.87 176H12.01C4.2 176-1.53 183.34.37 190.91l6 24C7.7 220.25 12.5 224 18.01 224h20.07C24.65 235.73 16 252.78 16 272v48c0 16.12 6.16 30.67 16 41.93V416c0 17.67 14.33 32 32 32h32c17.67 0 32-14.33 32-32v-32h256v32c0 17.67 14.33 32 32 32h32c17.67 0 32-14.33 32-32v-54.07c9.84-11.25 16-25.8 16-41.93v-48c0-19.22-8.65-36.27-22.07-48H494c5.51 0 10.31-3.75 11.64-9.09l6-24c1.89-7.57-3.84-14.91-11.65-14.91zm-352.06-17.83c7.29-18.22 24.94-30.17 44.57-30.17h127c19.63 0 37.28 11.95 44.57 30.17L384 208H128l19.93-49.83zM96 319.8c-19.2 0-32-12.76-32-31.9S76.8 256 96 256s48 28.71 48 47.85-28.8 15.95-48 15.95zm320 0c-19.2 0-48 3.19-48-15.95S396.8 256 416 256s32 12.76 32 31.9-12.8 31.9-32 31.9z",
										fillColor: pwddm_color,
										fillOpacity: 1,
										anchor: new google.maps.Point(0,0),
										scale: 0.04
									}
									driverMarker[pwddm_driverid] = new google.maps.Marker({
									map: pwddm_map,
									icon : icon
									});

									// Click on the driver icon
									google.maps.event.addListener(driverMarker[pwddm_driverid], 'click', function () {
										infowindow.setContent(pwddm_drivername);
										infowindow.open(pwddm_map, driverMarker[pwddm_driverid]);
										pwddm_map.setZoom(16);
										pwddm_map.panTo(driverMarker[pwddm_driverid].position);
									});
									
									pwddm_calculateAndDisplayRoute(pwddm_driverid,pwddm_color,pwddm_map,pwddm_directionsService,pwddm_destination,pwddm_origin,pwddm_waypts_array);
								 }
							});
						}
					});

					/*
						//Click on driver name and image
						jQuery("body").on("click",".pwddm_driver_box .pwddm_driver_name, .pwddm_driver_box img",function(){
								var pwddm_driver_id = jQuery(this).parent().attr("data");
								if (  driverMarker[pwddm_driver_id] ){
									new google.maps.event.trigger( driverMarker[pwddm_driver_id], 'click' );
								}
							return false;
							});
					*/
				}
			}

				function pwddm_calculateAndDisplayRoute(pwddm_driverid,color,pwddm_map,directionsService , pwddm_destination_address,pwddm_google_api_origin,pwddm_waypts_array) {
					var pwddm_waypts = [];
					
					pwddm_waypts_array.forEach(function (item, index) {
						
						pwddm_waypts.push({
							location: item,
							stopover: true
						});
					});
					 
					setdirectionsService(pwddm_driverid,color,pwddm_map,directionsService,pwddm_waypts,pwddm_destination_address,pwddm_google_api_origin);
				}

				function drivers_tracking(){
					jQuery.ajax({
							type: "POST",
							url: pwddm_ajax_url,
							dataType: "json",
							data: {
								action: 'pwddm_ajax',
								pwddm_service: 'pwddm_drivers_locations',
								pwddm_wpnonce: pwddm_nonce,
								pwddm_data_type: 'json'
							},
							success: function(data) {

								jQuery.each( data, function( key, val ) {
									var driver_id = val.driver;
									latv = parseFloat(val.lat);
									lonv = parseFloat(val.long);
									var latlng = new google.maps.LatLng(latv,lonv);
									if ( driverMarker[driver_id] )  {
										driverMarker[driver_id].setPosition(latlng);
									}
								});
							},
							error: function(request, status, error) {}
						})
				}

				function setdirectionsService(pwddm_driverid,color,pwddm_map,directionsService,pwddm_waypts,pwddm_destination_address,pwddm_google_api_origin){
					 
					directionsService.route({
						origin: pwddm_google_api_origin,
						destination: pwddm_destination_address,
						waypoints: pwddm_waypts,
						optimizeWaypoints: false,
						travelMode: 'DRIVING'
					},
					function(response, status) {
						if (status === 'OK') {

							var directionsRenderer = new google.maps.DirectionsRenderer(
							{ 	polylineOptions: { strokeColor: color, strokeWeight: 6 } }
							);
							directionsRenderer.setMap(pwddm_map);
							directionsRenderer.setDirections(response);
							var pwddm_route = response.routes[0];
							var pwddm_summaryPanel = jQuery( "#driver_" + pwddm_driverid ).find( ".pwddm_directions-panel-listing" );
							pwddm_summaryPanel.html('<div class="pwddm_total_route"></div>') ;
							var pwddm_last_address = '';
							// For each route, display summary information.
							for (var i = 0; i < pwddm_route.legs.length; i++) {
								var pwddm_routeSegment = i + 1;
								if (pwddm_last_address != pwddm_route.legs[i].start_address) {
									pwddm_summaryPanel.append('<div class="row pwddm_address"><div class="col-2  col-md-3 text-center" ><svg aria-hidden="true" focusable="false" data-prefix="fas" data-icon="map-marker" class="svg-inline--fa fa-map-marker fa-w-12" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><path fill="currentColor" d="M172.268 501.67C26.97 291.031 0 269.413 0 192 0 85.961 85.961 0 192 0s192 85.961 192 192c0 77.413-26.97 99.031-172.268 309.67-9.535 13.774-29.93 13.773-39.464 0z"></path></svg><span class="pwddm_point">' + pwddm_numtoletter(pwddm_routeSegment) + '</span></div><div class="col-10 col-md-9">' + pwddm_route.legs[i].start_address + '</div></div>');
								}
								pwddm_summaryPanel.append( '<div class="row pwddm_drive"><div class="col-2  col-md-3 text-center"><svg aria-hidden="true" focusable="false" data-prefix="fas" data-icon="ellipsis-v" style="width: 6px;" class="svg-inline--fa fa-ellipsis-v up fa-w-6" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 192 512"><path fill="currentColor" d="M96 184c39.8 0 72 32.2 72 72s-32.2 72-72 72-72-32.2-72-72 32.2-72 72-72zM24 80c0 39.8 32.2 72 72 72s72-32.2 72-72S135.8 8 96 8 24 40.2 24 80zm0 352c0 39.8 32.2 72 72 72s72-32.2 72-72-32.2-72-72-72-72 32.2-72 72z"></path></svg><br><svg aria-hidden="true" focusable="false" data-prefix="fas" data-icon="car" class="svg-inline--fa fa-car fa-w-16" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="currentColor" d="M499.99 176h-59.87l-16.64-41.6C406.38 91.63 365.57 64 319.5 64h-127c-46.06 0-86.88 27.63-103.99 70.4L71.87 176H12.01C4.2 176-1.53 183.34.37 190.91l6 24C7.7 220.25 12.5 224 18.01 224h20.07C24.65 235.73 16 252.78 16 272v48c0 16.12 6.16 30.67 16 41.93V416c0 17.67 14.33 32 32 32h32c17.67 0 32-14.33 32-32v-32h256v32c0 17.67 14.33 32 32 32h32c17.67 0 32-14.33 32-32v-54.07c9.84-11.25 16-25.8 16-41.93v-48c0-19.22-8.65-36.27-22.07-48H494c5.51 0 10.31-3.75 11.64-9.09l6-24c1.89-7.57-3.84-14.91-11.65-14.91zm-352.06-17.83c7.29-18.22 24.94-30.17 44.57-30.17h127c19.63 0 37.28 11.95 44.57 30.17L384 208H128l19.93-49.83zM96 319.8c-19.2 0-32-12.76-32-31.9S76.8 256 96 256s48 28.71 48 47.85-28.8 15.95-48 15.95zm320 0c-19.2 0-48 3.19-48-15.95S396.8 256 416 256s32 12.76 32 31.9-12.8 31.9-32 31.9z"></path></svg><br><svg aria-hidden="true" focusable="false" data-prefix="fas" data-icon="ellipsis-v" style="width: 6px;" class="svg-inline--fa down fa-ellipsis-v fa-w-6" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 192 512"><path fill="currentColor" d="M96 184c39.8 0 72 32.2 72 72s-32.2 72-72 72-72-32.2-72-72 32.2-72 72-72zM24 80c0 39.8 32.2 72 72 72s72-32.2 72-72S135.8 8 96 8 24 40.2 24 80zm0 352c0 39.8 32.2 72 72 72s72-32.2 72-72-32.2-72-72-72-72 32.2-72 72z"></path></svg> </div><div class="col-10 col-md-9 middle"  ><b>' + pwddm_route.legs[i].duration.text + "</b><br>" + pwddm_route.legs[i].distance.text + '</div></div></div>' );
								pwddm_summaryPanel.append( '<div class="row pwddm_address"><div class="col-2  col-md-3 text-center"><svg aria-hidden="true" focusable="false" data-prefix="fas" data-icon="map-marker" class="svg-inline--fa fa-map-marker fa-w-12" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><path fill="currentColor" d="M172.268 501.67C26.97 291.031 0 269.413 0 192 0 85.961 85.961 0 192 0s192 85.961 192 192c0 77.413-26.97 99.031-172.268 309.67-9.535 13.774-29.93 13.773-39.464 0z"></path></svg><span class="pwddm_point">' + pwddm_numtoletter((pwddm_routeSegment + 1) * 1) + '</span></div><div class="col-10 col-md-9">' + pwddm_route.legs[i].end_address + '</div></div>' );
								pwddm_last_address = pwddm_route.legs[i].end_address;
							}
							pwddm_computeTotalDistance(pwddm_driverid,response);

						} else {
							var pwddm_summaryPanel = jQuery( "#driver_" + pwddm_driverid ).find( ".pwddm_directions-panel-listing" );
							pwddm_summaryPanel.html('<div class="pwddm_total_route"></div>') ;
							pwddm_summaryPanel.append('Directions request failed due to ' + status);
						}
					}
				);
				}


				function pwddm_screen(){
					//Load routes
					jQuery.when( pwddm_get_routes_json () ).done(function( data ){
					var pwddm_json = data;
					if( typeof pwddm_json['data'] != 'undefined' ){
						jQuery( "#pwddm_routes_notice").hide();
						var head = document.getElementsByTagName('head')[0];
						var script = document.createElement('script');
						script.type = 'text/javascript';
						script.onload = function() {
							 
							//Create drivers
							pwddm_drivers();
							
							//Create map
							pwddm_initMap();

							jQuery( "#pwddm_routes").show();
						}
						script.src = "https://maps.googleapis.com/maps/api/js?v=3&key=<?php 
        echo  $pwddm_google_api_key ;
        ?>";
						head.appendChild(script);
						} else
						{
							jQuery( "#pwddm_routes_notice").show();
						}
					});
				}
				pwddm_screen();
				</script>
				<?php 
    }

}