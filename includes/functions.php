<?php
	/**
     * Create manager panel page.
     *
     * @return void
     */
    function pwddm_create_manager_panel_page() {
		// Create drivers panel page for the first activation.
		if ( ! get_option( 'pwddm_manager_page', false ) ) {
			$array = array(
				'post_title'     => 'Delivery drivers manager',
				'post_type'      => 'page',
				'post_name'      => 'delivery-drivers-manager',
				'post_status'    => 'publish',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			);
			$page_id = wp_insert_post( $array );
			update_option( 'pwddm_manager_page', $page_id );
		}
    }
?>