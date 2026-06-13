<?php
/**
 * Auto-assign orders to delivery managers.
 *
 * @package    PWDDM
 * @subpackage PWDDM/includes
 */

if ( ! class_exists( 'PWDDM_Auto_Assign' ) ) {

	/**
	 * Handles automatic manager assignment for WooCommerce orders.
	 */
	class PWDDM_Auto_Assign {

		/**
		 * Maybe assign a manager when order status changes.
		 *
		 * @param int      $order_id Order ID.
		 * @param string   $old_status Old status without wc- prefix.
		 * @param string   $new_status New status without wc- prefix.
		 * @param WC_Order $order Order object.
		 * @return void
		 */
		public function maybe_assign_manager( $order_id, $old_status, $new_status, $order ) {
			if ( ! $order instanceof WC_Order ) {
				$order = wc_get_order( $order_id );
			}

			if ( ! $order ) {
				return;
			}

			if ( '1' !== get_option( 'pwddm_auto_assign_enabled', '0' ) ) {
				return;
			}

			$existing_manager = $order->get_meta( 'pwddm_managerid' );
			if ( '' !== strval( $existing_manager ) ) {
				return;
			}

			$trigger_status = get_option( 'pwddm_auto_assign_trigger_status', 'wc-processing' );
			$trigger_status = str_replace( 'wc-', '', $trigger_status );

			if ( $new_status !== $trigger_status ) {
				return;
			}

			$manager_id = $this->resolve_manager( $order );
			if ( $manager_id > 0 ) {
				pwddm_set_order_manager( $order->get_id(), $manager_id );
			}
		}

		/**
		 * Resolve manager ID using configured assignment rules.
		 *
		 * @param WC_Order $order Order object.
		 * @return int
		 */
		public function resolve_manager( $order ) {
			$method   = get_option( 'pwddm_auto_assign_method', 'round_robin' );
			$fallback = get_option( 'pwddm_auto_assign_fallback', 'workload' );

			if ( ! in_array( $method, array( 'zone', 'round_robin', 'workload' ), true ) ) {
				$method = 'round_robin';
			}

			if ( ! in_array( $fallback, array( 'round_robin', 'workload' ), true ) ) {
				$fallback = 'workload';
			}

			$manager_id = 0;

			if ( 'zone' === $method ) {
				$manager_id = $this->assign_by_zone( $order );
				if ( $manager_id <= 0 ) {
					$manager_id = $this->assign_by_method( $fallback, $order );
				}
			} elseif ( 'round_robin' === $method ) {
				$manager_id = $this->assign_by_round_robin();
			} else {
				$manager_id = $this->assign_by_workload();
			}

			return absint( $manager_id );
		}

		/**
		 * Assign by geographic zone rules.
		 *
		 * @param WC_Order $order Order object.
		 * @return int
		 */
		private function assign_by_zone( $order ) {
			$city    = strtolower( trim( $order->get_shipping_city() ) );
			$state   = strtoupper( trim( $order->get_shipping_state() ) );
			$postcode = trim( $order->get_shipping_postcode() );

			if ( '' === $city && '' === $state && '' === $postcode ) {
				$city     = strtolower( trim( $order->get_billing_city() ) );
				$state    = strtoupper( trim( $order->get_billing_state() ) );
				$postcode = trim( $order->get_billing_postcode() );
			}

			$matches = array();

			foreach ( pwddm_get_active_managers() as $manager ) {
				$zones = pwddm_get_manager_zones( $manager->ID );
				foreach ( $zones as $zone ) {
					if ( ! is_array( $zone ) ) {
						continue;
					}

					$zone_city  = isset( $zone['city'] ) ? strtolower( trim( $zone['city'] ) ) : '';
					$zone_state = isset( $zone['state'] ) ? strtoupper( trim( $zone['state'] ) ) : '';
					$zone_zip   = isset( $zone['zip_prefix'] ) ? trim( $zone['zip_prefix'] ) : '';

					$city_match  = ( '' === $zone_city || $zone_city === $city );
					$state_match = ( '' === $zone_state || $zone_state === $state );
					$zip_match   = ( '' === $zone_zip || ( '' !== $postcode && 0 === strpos( $postcode, $zone_zip ) ) );

					if ( $city_match && $state_match && $zip_match && ( '' !== $zone_city || '' !== $zone_state || '' !== $zone_zip ) ) {
						$matches[] = $manager->ID;
						break;
					}
				}
			}

			$matches = array_values( array_unique( array_map( 'absint', $matches ) ) );

			if ( 1 === count( $matches ) ) {
				return $matches[0];
			}

			if ( count( $matches ) > 1 ) {
				return $this->assign_by_workload( $matches );
			}

			return 0;
		}

		/**
		 * Assign using round-robin rotation.
		 *
		 * @return int
		 */
		private function assign_by_round_robin() {
			$managers = pwddm_get_active_managers();
			if ( empty( $managers ) ) {
				return 0;
			}

			$manager_ids = array_map(
				function( $manager ) {
					return absint( $manager->ID );
				},
				$managers
			);

			$last_manager = absint( get_option( 'pwddm_auto_assign_last_manager', 0 ) );
			$next_index   = 0;

			if ( $last_manager > 0 ) {
				$current_index = array_search( $last_manager, $manager_ids, true );
				if ( false !== $current_index ) {
					$next_index = ( $current_index + 1 ) % count( $manager_ids );
				}
			}

			$manager_id = $manager_ids[ $next_index ];
			update_option( 'pwddm_auto_assign_last_manager', $manager_id );

			return $manager_id;
		}

		/**
		 * Assign to manager with fewest active orders.
		 *
		 * @param array $manager_ids Optional manager pool.
		 * @return int
		 */
		private function assign_by_workload( $manager_ids = array() ) {
			if ( empty( $manager_ids ) ) {
				$manager_ids = array_map(
					function( $manager ) {
						return absint( $manager->ID );
					},
					pwddm_get_active_managers()
				);
			}

			$manager_ids = array_values( array_filter( array_map( 'absint', $manager_ids ) ) );
			if ( empty( $manager_ids ) ) {
				return 0;
			}

			$active_statuses = array_filter(
				array(
					get_option( 'lddfw_processing_status', 'wc-processing' ),
					get_option( 'lddfw_driver_assigned_status', '' ),
					get_option( 'lddfw_out_for_delivery_status', '' ),
					get_option( 'lddfw_failed_attempt_status', '' ),
				)
			);

			$best_manager = 0;
			$best_count   = null;

			foreach ( $manager_ids as $manager_id ) {
				$count = $this->count_active_orders_for_manager( $manager_id, $active_statuses );
				if ( null === $best_count || $count < $best_count ) {
					$best_count   = $count;
					$best_manager = $manager_id;
				}
			}

			return $best_manager;
		}

		/**
		 * Assign by method name.
		 *
		 * @param string   $method Assignment method.
		 * @param WC_Order $order Order object.
		 * @return int
		 */
		private function assign_by_method( $method, $order ) {
			if ( 'round_robin' === $method ) {
				return $this->assign_by_round_robin();
			}
			return $this->assign_by_workload();
		}

		/**
		 * Count active orders assigned to a manager.
		 *
		 * @param int   $manager_id Manager user ID.
		 * @param array $statuses Order statuses.
		 * @return int
		 */
		private function count_active_orders_for_manager( $manager_id, $statuses ) {
			if ( ! function_exists( 'wc_get_orders' ) ) {
				return 0;
			}

			$statuses = array_values( array_filter( $statuses ) );
			if ( empty( $statuses ) ) {
				$statuses = array( 'wc-processing' );
			}

			$query = wc_get_orders(
				array(
					'limit'      => 1,
					'paginate'   => true,
					'return'     => 'ids',
					'status'     => $statuses,
					'meta_key'   => 'pwddm_managerid',
					'meta_value' => strval( $manager_id ),
				)
			);

			return isset( $query->total ) ? absint( $query->total ) : 0;
		}
	}
}
