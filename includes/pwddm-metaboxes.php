<?php
/**
 * Admin panel metaboxes
 *
 * @link  http://www.powerfulwp.com
 * @since 1.0.0
 *
 * @package    PWDDM
 * @subpackage PWDDM/includes
 * @author     powerfulwp <cs@powerfulwp.com>
 */

if ( ! class_exists( 'PWDDM_MetaBoxes' ) ) {

	/**
	 * WooCommerce order meta boxes for manager assignment.
	 */
	class PWDDM_MetaBoxes {

		/**
		 * Register order meta boxes.
		 *
		 * @return void
		 */
		public function add_metaboxes() {
			if ( ! function_exists( 'wc_get_page_screen_id' ) ) {
				return;
			}

			$screen = pwddm_is_hpos_enabled() ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';

			add_meta_box(
				'pwddm_manager_metabox',
				__( 'Delivery Manager', 'pwddm' ),
				array( $this, 'render_manager_metabox' ),
				$screen,
				'side',
				'default'
			);
		}

		/**
		 * Render manager assignment meta box.
		 *
		 * @param WP_Post|WC_Order $post_or_order Post or order object.
		 * @return void
		 */
		public function render_manager_metabox( $post_or_order ) {
			global $post, $theorder;

			if ( pwddm_is_hpos_enabled() && ( $theorder instanceof WC_Order ) ) {
				$order = $theorder;
			} elseif ( $post_or_order instanceof WC_Order ) {
				$order = $post_or_order;
			} else {
				$order = wc_get_order( $post->ID );
			}

			if ( ! $order ) {
				return;
			}

			wp_nonce_field( 'pwddm-save-order-manager', 'pwddm_manager_metabox_nonce' );

			$assigned_manager_id = $order->get_meta( 'pwddm_managerid' );
			$managers            = pwddm_get_active_managers();

			echo '<p><label for="pwddm_order_managerid">' . esc_html__( 'Assign Manager', 'pwddm' ) . '</label></p>';
			echo '<select name="pwddm_order_managerid" id="pwddm_order_managerid" class="widefat">';
			echo '<option value="">' . esc_html__( 'No manager assigned', 'pwddm' ) . '</option>';

			foreach ( $managers as $manager ) {
				$selected = ( strval( $assigned_manager_id ) === strval( $manager->ID ) ) ? 'selected' : '';
				echo '<option ' . esc_attr( $selected ) . ' value="' . esc_attr( $manager->ID ) . '">' . esc_html( $manager->display_name ) . '</option>';
			}

			echo '</select>';
		}

		/**
		 * Save manager assignment from order edit screen.
		 *
		 * @param int $order_id Order ID.
		 * @return void
		 */
		public function save_manager_metabox( $order_id ) {
			if ( ! isset( $_POST['pwddm_manager_metabox_nonce'] ) ) {
				return;
			}

			if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pwddm_manager_metabox_nonce'] ) ), 'pwddm-save-order-manager' ) ) {
				return;
			}

			if ( ! current_user_can( 'edit_shop_order', $order_id ) && ! current_user_can( 'manage_woocommerce' ) ) {
				return;
			}

			$manager_id = isset( $_POST['pwddm_order_managerid'] ) ? absint( wp_unslash( $_POST['pwddm_order_managerid'] ) ) : 0;
			pwddm_set_order_manager( $order_id, $manager_id );
		}
	}
}

/**
 * Drivers selectbox (legacy helper).
 *
 * @param object $drivers drivers object.
 * @param int    $driver_id user id number.
 * @param int    $order_id order number.
 * @param string $type type.
 * @return void
 */
function pwddm_manager_drivers_selectbox( $drivers, $driver_id, $order_id, $type ) {
	if ( 'bulk' === $type ) {
		echo "<select name='pwddm_assign_driverid_" . esc_attr( $order_id ) . "' id='pwddm_assign_driverid_" . esc_attr( $order_id ) . "'>";
	} else {
		echo "<select name='pwddm_assign_driverid' id='pwddm_assign_driverid_" . esc_attr( $order_id ) . "' order='" . esc_attr( $order_id ) . "' class='widefat'>";
	}
	echo "<option value=''>" . esc_html( __( 'Assign a driver', 'pwddm' ) ) . '</option>
    ';
	$last_availability = '';
	foreach ( $drivers as $driver ) {
		$driver_name    = $driver->display_name;
		$availability   = get_user_meta( $driver->ID, 'pwddm_manager_availability', true );
		$driver_account = get_user_meta( $driver->ID, 'pwddm_manager_account', true );
		$availability   = '1' === $availability ? 'Available' : 'Unavailable';
		$selected       = '';
		if ( intval( $driver_id ) === $driver->ID ) {
			$selected = 'selected';
		}
		if ( $last_availability !== $availability ) {
			if ( '' !== $last_availability ) {
				echo '</optgroup>';
			}
			echo '<optgroup label="' . esc_attr( $availability . ' ' . __( 'drivers', 'pwddm' ) ) . '">';
			$last_availability = $availability;
		}
		if ( '1' === $driver_account || ( '1' != $driver_account && intval( $driver_id ) === $driver->ID ) ) {
			echo '<option ' . esc_attr( $selected ) . ' value="' . esc_attr( $driver->ID ) . '">' . esc_html( $driver_name ) . '</option>';
		}
	}
	echo '</optgroup></select>';
}

/**
 * Save the Metabox Data (legacy stub kept for backward compatibility).
 *
 * @param int    $post_id post number.
 * @param object $post post object.
 * @return void
 */
function pwddm_manager_save_order_details( $post_id, $post ) {
	$metaboxes = new PWDDM_MetaBoxes();
	$metaboxes->save_manager_metabox( $post_id );
}
