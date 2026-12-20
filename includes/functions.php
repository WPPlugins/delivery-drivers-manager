<?php
use Automattic\WooCommerce\Utilities\OrderUtil;
	/**
	 * Create manager panel page.
	 *
	 * @return void
	 */
if ( ! function_exists( 'pwddm_create_manager_panel_page' ) ) {

	function pwddm_create_manager_panel_page() {
		// Create drivers panel page for the first activation.
		if ( ! get_option( 'pwddm_manager_page', false ) ) {
			$array   = array(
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
}

	/**
	 * Determines whether HPOS is enabled.
	 *
	 * @return bool
	 */
if ( ! function_exists( 'pwddm_is_hpos_enabled' ) ) {
	function pwddm_is_hpos_enabled() : bool {
		if ( version_compare( get_option( 'woocommerce_version' ), '7.1.0' ) < 0 ) {
			return false;
		}

		if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
			return true;
		}

		return false;
	}
}

if ( ! function_exists( 'pwddm_get_order_visibility_mode' ) ) {
	/**
	 * Get manager order visibility mode.
	 *
	 * @return string assigned_only|assigned_and_drivers
	 */
	function pwddm_get_order_visibility_mode() {
		$mode = get_option( 'pwddm_order_visibility_mode', 'assigned_and_drivers' );
		if ( ! in_array( $mode, array( 'assigned_only', 'assigned_and_drivers' ), true ) ) {
			return 'assigned_and_drivers';
		}
		return $mode;
	}
}

if ( ! function_exists( 'pwddm_get_active_managers' ) ) {
	/**
	 * Get delivery managers with active accounts.
	 *
	 * @return array
	 */
	function pwddm_get_active_managers() {
		$managers = get_users(
			array(
				'role'       => pwddm_manager_role(),
				'orderby'    => 'display_name',
				'order'      => 'ASC',
				'meta_query' => array(
					array(
						'key'   => 'pwddm_manager_account',
						'value' => '1',
					),
				),
			)
		);

		return is_array( $managers ) ? $managers : array();
	}
}

if ( ! function_exists( 'pwddm_current_manager_id' ) ) {
	/**
	 * The logged in manager id.
	 *
	 * @return string manager user id, or an empty string if the user is not an active manager.
	 */
	function pwddm_current_manager_id() {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		$user = wp_get_current_user();
		if ( ! in_array( pwddm_manager_role(), (array) $user->roles, true )
			|| '1' !== get_user_meta( $user->ID, 'pwddm_manager_account', true ) ) {
			return '';
		}
		return strval( $user->ID );
	}
}

if ( ! function_exists( 'pwddm_manager_owns_driver' ) ) {
	/**
	 * Check if the driver belongs to the manager.
	 *
	 * @param int $manager_id Manager user ID.
	 * @param int $driver_id Driver user ID.
	 * @return bool
	 */
	function pwddm_manager_owns_driver( $manager_id, $driver_id ) {
		if ( 0 >= intval( $manager_id ) || 0 >= intval( $driver_id ) ) {
			return false;
		}
		$driver = get_userdata( intval( $driver_id ) );
		if ( ! $driver || ! in_array( 'driver', (array) $driver->roles, true ) ) {
			return false;
		}
		return strval( get_user_meta( $driver->ID, 'pwddm_manager', true ) ) === strval( $manager_id );
	}
}

if ( ! function_exists( 'pwddm_manager_can_use_driver' ) ) {
	/**
	 * Check if the manager is allowed to work with the driver, based on the manager drivers setting.
	 *
	 * @param int $manager_id Manager user ID.
	 * @param int $driver_id Driver user ID.
	 * @return bool
	 */
	function pwddm_manager_can_use_driver( $manager_id, $driver_id ) {
		if ( 0 >= intval( $manager_id ) || 0 >= intval( $driver_id ) ) {
			return false;
		}
		$driver = get_userdata( intval( $driver_id ) );
		if ( ! $driver || ! in_array( 'driver', (array) $driver->roles, true ) ) {
			return false;
		}
		$driver_manager_id     = strval( get_user_meta( $driver->ID, 'pwddm_manager', true ) );
		$pwddm_manager_drivers = get_user_meta( $manager_id, 'pwddm_manager_drivers', true );

		if ( '2' === $pwddm_manager_drivers ) {
			// Manager drivers only.
			return $driver_manager_id === strval( $manager_id );
		}
		if ( '1' === $pwddm_manager_drivers ) {
			// Manager & Admin drivers.
			return '' === $driver_manager_id || $driver_manager_id === strval( $manager_id );
		}
		// Admin drivers only.
		return '' === $driver_manager_id;
	}
}

if ( ! function_exists( 'pwddm_manager_driver_access' ) ) {
	/**
	 * Check if a manager can access an order via driver ownership rules.
	 *
	 * @param WC_Order $order Order object.
	 * @param int      $manager_id Manager user ID.
	 * @param string   $pwddm_manager_drivers Manager drivers setting.
	 * @return bool
	 */
	function pwddm_manager_driver_access( $order, $manager_id, $pwddm_manager_drivers = '' ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		if ( '' === $pwddm_manager_drivers ) {
			$pwddm_manager_drivers = get_user_meta( $manager_id, 'pwddm_manager_drivers', true );
		}

		$order_driverid = $order->get_meta( 'lddfw_driverid' );
		$driver_manager_id = '';

		if ( '' !== $order_driverid && '-1' !== $order_driverid ) {
			$driver_manager_id = get_user_meta( $order_driverid, 'pwddm_manager', true );
		}

		if ( ( '' === $order_driverid || '-1' === $order_driverid )
			||
			(
				( ( '0' === $pwddm_manager_drivers || '' === $pwddm_manager_drivers ) && '' === strval( $driver_manager_id ) )
				||
				( '2' === $pwddm_manager_drivers && strval( $driver_manager_id ) === strval( $manager_id ) )
				||
				( '1' === $pwddm_manager_drivers && ( strval( $driver_manager_id ) === strval( $manager_id ) || '' === strval( $driver_manager_id ) ) )
			)
		) {
			return true;
		}

		return false;
	}
}

if ( ! function_exists( 'pwddm_manager_can_view_order' ) ) {
	/**
	 * Check if a manager can view an order based on visibility settings.
	 *
	 * @param WC_Order $order Order object.
	 * @param int      $manager_id Manager user ID.
	 * @param string   $pwddm_manager_drivers Optional manager drivers setting.
	 * @return bool
	 */
	function pwddm_manager_can_view_order( $order, $manager_id, $pwddm_manager_drivers = '' ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		$order_manager_id = $order->get_meta( 'pwddm_managerid' );
		$is_assigned      = ( strval( $order_manager_id ) === strval( $manager_id ) );
		$visibility_mode  = pwddm_get_order_visibility_mode();

		if ( 'assigned_only' === $visibility_mode ) {
			return $is_assigned;
		}

		return $is_assigned || pwddm_manager_driver_access( $order, $manager_id, $pwddm_manager_drivers );
	}
}

if ( ! function_exists( 'pwddm_set_order_manager' ) ) {
	/**
	 * Assign a manager to an order.
	 *
	 * @param int $order_id Order ID.
	 * @param int $manager_id Manager user ID. Empty string removes assignment.
	 * @return bool
	 */
	function pwddm_set_order_manager( $order_id, $manager_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return false;
		}

		$manager_id = absint( $manager_id );

		if ( 0 === $manager_id ) {
			$order->delete_meta_data( 'pwddm_managerid' );
		} else {
			$manager = get_userdata( $manager_id );
			if ( ! $manager || ! in_array( pwddm_manager_role(), (array) $manager->roles, true ) ) {
				return false;
			}
			$order->update_meta_data( 'pwddm_managerid', strval( $manager_id ) );
		}

		$order->save();
		return true;
	}
}

if ( ! function_exists( 'pwddm_manager_bulk_selectbox' ) ) {
	/**
	 * Render manager selectbox for WooCommerce orders bulk actions.
	 *
	 * @param string $selected_manager_id Selected manager user ID.
	 * @param string $obj_id Bulk action field suffix (pwddm_action or pwddm_action2).
	 * @return string
	 */
	function pwddm_manager_bulk_selectbox( $selected_manager_id, $obj_id ) {
		$html  = '<select name="pwddm_managerid_' . esc_attr( $obj_id ) . '" id="pwddm_managerid_' . esc_attr( $obj_id ) . '" class="pwddm-bulk-manager-select" style="display:none;margin-left:6px;vertical-align:middle;">';
		$html .= '<option value="">' . esc_html__( 'Select a manager', 'pwddm' ) . '</option>';
		$html .= '<option value="0"' . selected( strval( $selected_manager_id ), '0', false ) . '>' . esc_html__( 'Unassign manager', 'pwddm' ) . '</option>';

		foreach ( pwddm_get_active_managers() as $manager ) {
			$html .= '<option value="' . esc_attr( $manager->ID ) . '"' . selected( strval( $selected_manager_id ), strval( $manager->ID ), false ) . '>' . esc_html( $manager->display_name ) . '</option>';
		}

		$html .= '</select>';

		return $html;
	}
}

if ( ! function_exists( 'pwddm_get_manager_zones' ) ) {
	/**
	 * Get decoded manager zone rules.
	 *
	 * @param int $manager_id Manager user ID.
	 * @return array
	 */
	function pwddm_get_manager_zones( $manager_id ) {
		$zones = get_user_meta( $manager_id, 'pwddm_manager_zones', true );
		if ( is_string( $zones ) && '' !== $zones ) {
			$zones = json_decode( $zones, true );
		}
		return is_array( $zones ) ? $zones : array();
	}
}


if ( ! function_exists( 'pwddm_panel_query_var' ) ) {
	/**
	 * Get a manager panel value from the request, cleaned for its type.
	 *
	 * The manager panel is open to visitors, so these values can hold anything.
	 *
	 * @param string $name query var name.
	 * @return string|int
	 */
	function pwddm_panel_query_var( $name ) {
		$value = get_query_var( $name );
		$value = is_scalar( $value ) ? sanitize_text_field( wp_unslash( (string) $value ) ) : '';

		switch ( $name ) {
			case 'pwddm_screen':
				$value = sanitize_key( $value );
				return '' !== $value ? $value : 'dashboard';
			case 'pwddm_orderid':
			case 'pwddm_page':
			case 'pwddm_driverid':
				return '' !== $value ? absint( $value ) : '';
			case 'pwddm_dates':
				return preg_replace( '/[^0-9,\-]/', '', $value );
		}
		return $value;
	}
}
