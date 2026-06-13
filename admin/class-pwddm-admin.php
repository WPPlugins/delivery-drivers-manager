<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link  http://www.powerfulwp.com
 * @since 1.0.0
 *
 * @package    pwddm
 * @subpackage pwddm/admin
 */
/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    pwddm
 * @subpackage pwddm/admin
 * @author     powerfulwp <cs@powerfulwp.com>
 */
class pwddm_Admin {
    /**
     * The ID of this plugin.
     *
     * @since  1.0.0
     * @access private
     * @var    string    $plugin_name    The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since  1.0.0
     * @access private
     * @var    string    $version    The current version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since 1.0.0
     * @param string $plugin_name The name of this plugin.
     * @param string $version     The version of this plugin.
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Register the stylesheets for the admin area.
     *
     * @since 1.0.0
     */
    public function enqueue_styles() {
        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in pwddm_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The pwddm_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */
        wp_enqueue_style(
            $this->plugin_name,
            plugin_dir_url( __FILE__ ) . 'css/pwddm-admin.css',
            array(),
            $this->version,
            'all'
        );
    }

    /**
     * Register the JavaScript for the admin area.
     *
     * @since 1.0.0
     */
    public function enqueue_scripts() {
        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in pwddm_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The pwddm_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */
        $script_array = array('jquery');
        wp_enqueue_script(
            $this->plugin_name,
            plugin_dir_url( __FILE__ ) . 'js/pwddm-admin.js',
            $script_array,
            $this->version,
            false
        );
        wp_localize_script( $this->plugin_name, 'pwddm_ajax', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
        ) );
        wp_localize_script( $this->plugin_name, 'pwddm_nonce', array(
            'nonce' => esc_js( wp_create_nonce( 'pwddm-nonce' ) ),
        ) );
    }

    /**
     * The function that handles ajax requests.
     *
     * @since 1.0.0
     * @return void
     */
    public function pwddm_ajax() {
        $pwddm_data_type = ( isset( $_POST['pwddm_data_type'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_data_type'] ) ) : '' );
        $pwddm_obj_id = ( isset( $_POST['pwddm_obj_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_obj_id'] ) ) : '' );
        $pwddm_service = ( isset( $_POST['pwddm_service'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_service'] ) ) : '' );
        $pwddm_manager_id = ( isset( $_POST['pwddm_manager_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_manager_id'] ) ) : '' );
        $pwddm_driver_id = ( isset( $_POST['pwddm_driver_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_driver_id'] ) ) : '' );
        $result = 0;
        /**
         * Security check.
         */
        if ( !isset( $_POST['pwddm_wpnonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pwddm_wpnonce'] ) ), 'pwddm-nonce' ) ) {
            $error = esc_js( __( 'Security Check Failure - This alert may occur when you are logged in as an administrator and as a delivery driver on the same browser and the same device. If you want to work on both panels please try to work with two different browsers.', 'pwddm' ) );
            if ( 'json' === $pwddm_data_type ) {
                echo "{\"result\":\"{$result}\",\"error\":\"{$error}\"}";
            } else {
                echo '<div class=\'alert alert-danger alert-dismissible fade show\'>' . $error . '<button type=\'button\' class=\'close\' data-dismiss=\'alert\' aria-label=\'Close\'><span aria-hidden=\'true\'>&times;</span></button></div>';
            }
            exit;
        }
        if ( 'pwddm_get_managers_list' === $pwddm_service ) {
            if ( !current_user_can( 'manage_woocommerce' ) ) {
                exit;
            }
            echo pwddm_manager_bulk_selectbox( '', $pwddm_obj_id );
            exit;
        }
        /* Update order */
        if ( 'pwddm_update_order' === $pwddm_service ) {
            $pwddm_orders_status = ( isset( $_POST['pwddm_orders_status'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_orders_status'] ) ) : '' );
            $pwddm_assign_drivers = ( isset( $_POST['pwddm_assign_drivers'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_assign_drivers'] ) ) : '' );
            $order = new pwddm_Order();
            echo $order->pwddm_order_update(
                $pwddm_obj_id,
                $pwddm_manager_id,
                $pwddm_orders_status,
                $pwddm_assign_drivers
            );
        }
        /* Login manager service */
        if ( 'pwddm_login' === $pwddm_service ) {
            $login = new pwddm_Login();
            echo $login->pwddm_login_manager();
        }
        /* Send reset password link */
        if ( 'pwddm_forgot_password' === $pwddm_service ) {
            $password = new pwddm_Password();
            echo $password->pwddm_reset_password();
        }
        /* Create a new password*/
        if ( 'pwddm_newpassword' === $pwddm_service ) {
            $password = new pwddm_Password();
            echo $password->pwddm_new_password();
        }
        /*
        Log out manager.
        */
        if ( 'pwddm_logout' === $pwddm_service ) {
            pwddm_Login::pwddm_logout();
        }
        /*
        New driver.
        */
        if ( 'pwddm_new_driver' === $pwddm_service ) {
            $driver = new pwddm_Driver();
            echo $driver->pwddm_create_new_driver_service();
        }
        /*
        Edit driver.
        */
        if ( 'pwddm_edit_driver' === $pwddm_service ) {
            $driver = new pwddm_Driver();
            echo $driver->pwddm_edit_driver_service();
        }
        /*
        Edit settings.
        */
        if ( 'pwddm_edit_settings' === $pwddm_service ) {
            $manager = new pwddm_Manger();
            echo $manager->pwddm_edit_settings_service();
        }
        /*
        Set manager account status.
        */
        if ( 'pwddm_account_status' === $pwddm_service ) {
            $user = wp_get_current_user();
            // Check if user is an administrator.
            if ( in_array( 'administrator', (array) $user->roles, true ) ) {
                $user = get_user_by( 'id', $pwddm_manager_id );
                // Check if user has a manager role.
                if ( in_array( pwddm_manager_role(), (array) $user->roles, true ) ) {
                    $status = ( isset( $_POST['pwddm_account_status'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_account_status'] ) ) : '' );
                    update_user_meta( $pwddm_manager_id, 'pwddm_manager_account', $status );
                    $result = 1;
                }
                echo esc_html( $result );
            }
        }
        /*
        Set driver account status.
        */
        if ( 'pwddm_driver_account_status' === $pwddm_service ) {
            $user = wp_get_current_user();
            // Switch to manager user if administrator is logged in.
            if ( in_array( 'administrator', (array) $user->roles, true ) && '' !== $pwddm_manager_id ) {
                $user = get_user_by( 'id', $pwddm_manager_id );
            }
            // Check if user has a manager role.
            if ( in_array( pwddm_manager_role(), (array) $user->roles, true ) ) {
                // Check if driver has a driver role.
                $user = get_user_by( 'id', $pwddm_driver_id );
                if ( in_array( 'driver', (array) $user->roles, true ) ) {
                    $status = ( isset( $_POST['pwddm_status'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_status'] ) ) : '' );
                    update_user_meta( $pwddm_driver_id, 'lddfw_driver_account', $status );
                    $result = 1;
                }
            }
            echo esc_html( $result );
        }
        /*
        Set driver claim permission.
        */
        if ( 'pwddm_claim_permission' === $pwddm_service ) {
            $user = wp_get_current_user();
            // Switch to manager user if administrator is logged in.
            if ( in_array( 'administrator', (array) $user->roles, true ) && '' !== $pwddm_manager_id ) {
                $user = get_user_by( 'id', $pwddm_manager_id );
            }
            // Check if user has a manager role.
            if ( in_array( pwddm_manager_role(), (array) $user->roles, true ) ) {
                // Check if driver has a driver role.
                $user = get_user_by( 'id', $pwddm_driver_id );
                if ( in_array( 'driver', (array) $user->roles, true ) ) {
                    $status = ( isset( $_POST['pwddm_status'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_status'] ) ) : '' );
                    update_user_meta( $pwddm_driver_id, 'lddfw_driver_claim', $status );
                    $result = 1;
                }
            }
            echo esc_html( $result );
        }
        /*
        Set driver availability.
        */
        if ( 'pwddm_availability' === $pwddm_service ) {
            $user = wp_get_current_user();
            // Switch to manager user if administrator is logged in.
            if ( in_array( 'administrator', (array) $user->roles, true ) && '' !== $pwddm_manager_id ) {
                $user = get_user_by( 'id', $pwddm_manager_id );
            }
            // Check if user has a manager role.
            if ( in_array( pwddm_manager_role(), (array) $user->roles, true ) ) {
                // Check if driver has a driver role.
                $user = get_user_by( 'id', $pwddm_driver_id );
                if ( in_array( 'driver', (array) $user->roles, true ) ) {
                    $status = ( isset( $_POST['pwddm_status'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_status'] ) ) : '' );
                    update_user_meta( $pwddm_driver_id, 'lddfw_driver_availability', $status );
                    $result = 1;
                }
            }
            echo esc_html( $result );
        }
        // Set logo service.
        if ( 'pwddm_set_image' === $pwddm_service ) {
            $pwddm_image_id = ( isset( $_POST['pwddm_image_id'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_image_id'] ) ) : '' );
            if ( '' !== $pwddm_image_id ) {
                $image = wp_get_attachment_image(
                    filter_input( INPUT_POST, 'pwddm_image_id', FILTER_VALIDATE_INT ),
                    'medium',
                    false,
                    array()
                );
                $data = array(
                    'image' => $image,
                );
                wp_send_json_success( $data );
            } else {
                wp_send_json_error();
            }
        }
        exit;
    }

    /**
     * Plugin register settings.
     *
     * @since 1.0.0
     * @return void
     */
    public function pwddm_settings_init() {
        // Get settings tab.
        $tab = ( isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '' );
        register_setting( 'pwddm', 'pwddm_manager_page' );
        register_setting( 'pwddm-branding', 'pwddm_branding_logo' );
        register_setting( 'pwddm-order-assignment', 'pwddm_order_visibility_mode' );
        register_setting( 'pwddm-order-assignment', 'pwddm_auto_assign_enabled' );
        register_setting( 'pwddm-order-assignment', 'pwddm_auto_assign_method' );
        register_setting( 'pwddm-order-assignment', 'pwddm_auto_assign_trigger_status' );
        register_setting( 'pwddm-order-assignment', 'pwddm_auto_assign_fallback' );
        // Admin notices.
        add_action( 'admin_notices', array($this, 'pwddm_admin_notices') );
        if ( '' === $tab ) {
            // General Settings.
            add_settings_section(
                'pwddm_setting_section',
                '',
                '',
                'pwddm'
            );
            add_settings_field(
                'pwddm_manager_page',
                __( 'Drivers manager panel', 'pwddm' ),
                array($this, 'pwddm_manager_page'),
                'pwddm',
                'pwddm_setting_section'
            );
            if ( pwddm_is_free() ) {
                add_settings_field(
                    'pwddm_premium_features',
                    __( 'Premium main features', 'pwddm' ),
                    array($this, 'pwddm_premium_features'),
                    'pwddm',
                    'pwddm_setting_section'
                );
            }
        }
        if ( 'pwddm-branding' === $tab ) {
            add_settings_section(
                'pwddm_branding',
                __( 'Manager initial screen', 'pwddm' ),
                '',
                'pwddm-branding'
            );
            add_settings_field(
                'pwddm_branding_logo',
                __( 'Logo', 'pwddm' ),
                array($this, 'pwddm_branding_logo'),
                'pwddm-branding',
                'pwddm_branding'
            );
            add_settings_field(
                'pwddm_branding_title',
                __( 'Title', 'pwddm' ),
                array($this, 'pwddm_branding_title'),
                'pwddm-branding',
                'pwddm_branding'
            );
            add_settings_field(
                'pwddm_branding_subtitle',
                __( 'Subtitle', 'pwddm' ),
                array($this, 'pwddm_branding_subtitle'),
                'pwddm-branding',
                'pwddm_branding'
            );
            add_settings_field(
                'pwddm_branding_background',
                __( 'Page background', 'pwddm' ),
                array($this, 'pwddm_branding_background'),
                'pwddm-branding',
                'pwddm_branding'
            );
            add_settings_field(
                'pwddm_branding_text_color',
                __( 'Text color', 'pwddm' ),
                array($this, 'pwddm_branding_text_color'),
                'pwddm-branding',
                'pwddm_branding'
            );
            add_settings_field(
                'pwddm_branding_button_color',
                __( 'Button text color', 'pwddm' ),
                array($this, 'pwddm_branding_button_color'),
                'pwddm-branding',
                'pwddm_branding'
            );
            add_settings_field(
                'pwddm_branding_button_background',
                __( 'Button background', 'pwddm' ),
                array($this, 'pwddm_branding_button_background'),
                'pwddm-branding',
                'pwddm_branding'
            );
        }
        if ( 'pwddm-order-assignment' === $tab ) {
            add_settings_section(
                'pwddm_order_visibility_section',
                __( 'Order visibility', 'pwddm' ),
                '',
                'pwddm-order-assignment'
            );
            add_settings_field(
                'pwddm_order_visibility_mode',
                __( 'Manager order visibility', 'pwddm' ),
                array($this, 'pwddm_order_visibility_mode_field'),
                'pwddm-order-assignment',
                'pwddm_order_visibility_section'
            );
            add_settings_section(
                'pwddm_auto_assign_section',
                __( 'Auto-assignment', 'pwddm' ),
                '',
                'pwddm-order-assignment'
            );
            add_settings_field(
                'pwddm_auto_assign_enabled',
                __( 'Enable auto-assignment', 'pwddm' ),
                array($this, 'pwddm_auto_assign_enabled_field'),
                'pwddm-order-assignment',
                'pwddm_auto_assign_section'
            );
            add_settings_field(
                'pwddm_auto_assign_method',
                __( 'Auto-assignment method', 'pwddm' ),
                array($this, 'pwddm_auto_assign_method_field'),
                'pwddm-order-assignment',
                'pwddm_auto_assign_section'
            );
            add_settings_field(
                'pwddm_auto_assign_trigger_status',
                __( 'Trigger status', 'pwddm' ),
                array($this, 'pwddm_auto_assign_trigger_status_field'),
                'pwddm-order-assignment',
                'pwddm_auto_assign_section'
            );
            add_settings_field(
                'pwddm_auto_assign_fallback',
                __( 'Fallback method', 'pwddm' ),
                array($this, 'pwddm_auto_assign_fallback_field'),
                'pwddm-order-assignment',
                'pwddm_auto_assign_section'
            );
        }
    }

    /**
     * Plugin settings.
     *
     * @since 1.0.0
     */
    public function pwddm_settings() {
        // Get the active tab from the $_GET param.
        $current_tab = ( isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '' );
        $tabs = $this->pwddm_settings_tabs();
        // Default variables.
        $settings_title = esc_html( __( 'General Settings', 'pwddm' ) );
        foreach ( $tabs as $tab ) {
            if ( $current_tab === $tab['slug'] ) {
                $settings_title = $tab['title'];
                break;
            }
        }
        ?>
		<div class="wrap">
			<form action='options.php' method='post'>
				<h1 class="wp-heading-inline"><?php 
        echo esc_html( $settings_title );
        ?></h1>
				<?php 
        echo self::pwddm_admin_plugin_bar();
        if ( 1 < count( $tabs ) ) {
            ?>
								<nav class="nav-tab-wrapper">
						  <?php 
            foreach ( $tabs as $tab ) {
                $url = ( '' !== $tab['slug'] ? 'admin.php?page=pwddm-settings&tab=' . esc_attr( $tab['slug'] ) : 'admin.php?page=pwddm-settings' );
                echo '<a href="' . esc_html( admin_url( $url ) ) . '" class="nav-tab ' . (( $current_tab === $tab['slug'] ? 'nav-tab-active' : '' )) . '">' . esc_html( $tab['label'] ) . '</a>';
            }
            ?>
								</nav>
							<?php 
        }
        echo '<hr class="wp-header-end">';
        foreach ( $tabs as $tab ) {
            if ( '' === $current_tab ) {
                settings_fields( 'pwddm' );
                do_settings_sections( 'pwddm' );
                break;
            } elseif ( $current_tab === $tab['slug'] ) {
                settings_fields( $tab['slug'] );
                do_settings_sections( $tab['slug'] );
                break;
            }
        }
        submit_button();
        ?>
			</form>
		</div>
		<?php 
    }

    /**
     * Admin plugin bar.
     *
     * @since 1.1.0
     * @return statement
     */
    static function pwddm_admin_plugin_bar() {
        return '<div class="pwddm_admin_bar">' . esc_html( __( 'Developed by', 'pwddm' ) ) . ' <a href="https://powerfulwp.com/" target="_blank">PowerfulWP</a> | <a href="https://powerfulwp.com/delivery-drivers-manager/" target="_blank" >' . esc_html( __( 'Premium', 'pwddm' ) ) . '</a> | <a href="https://powerfulwp.com/docs/delivery-drivers-manager/" target="_blank" >' . esc_html( __( 'Documents', 'pwddm' ) ) . '</a></div>';
    }

    /**
     * Users list columns
     *
     * @return statement
     */
    public function pwddm_users_list_columns( $column ) {
        if ( isset( $_GET['role'] ) && pwddm_manager_role() === $_GET['role'] ) {
            $column['pwddm_manager_account'] = __( 'Drivers account', 'pwddm' );
        }
        if ( isset( $_GET['role'] ) && 'driver' === $_GET['role'] ) {
            $column['pwddm_driver_manager'] = __( 'Delivery manager', 'pwddm' );
        }
        return $column;
    }

    /**
     * Users list columns raw
     *
     * @return statement
     */
    public function pwddm_users_list_columns_raw( $val, $column_name, $user_id ) {
        $manager_account_icon = '';
        $manager_account = get_user_meta( $user_id, 'pwddm_manager_account', true );
        $manager_id = get_user_meta( $user_id, 'pwddm_manager', true );
        $user = get_userdata( $manager_id );
        $manager_name = ( !empty( $user ) ? $user->display_name : '' );
        switch ( $column_name ) {
            case 'pwddm_manager_account':
                return pwddm_admin_premium_feature( $manager_account_icon );
            case 'pwddm_driver_manager':
                return $manager_name;
            default:
        }
        return $val;
    }

    /**
     * Save user fields
     *
     * @since 1.0.0
     * @param int $user_id user id.
     */
    public function pwddm_user_fields_save( $user_id ) {
        if ( !current_user_can( 'edit_user', $user_id ) ) {
            return false;
        }
        $nonce_key = 'pwddm_nonce_user';
        if ( !isset( $_REQUEST[$nonce_key] ) ) {
            die( 'Failed security check' );
        }
        $retrieved_nonce = sanitize_text_field( wp_unslash( $_REQUEST[$nonce_key] ) );
        if ( !wp_verify_nonce( $retrieved_nonce, basename( __FILE__ ) ) ) {
            die( 'Failed security check' );
        }
        $user_meta = get_userdata( $user_id );
        $user_roles = $user_meta->roles;
        // Update manager settings.
        if ( in_array( pwddm_manager_role(), (array) $user_roles, true ) ) {
            $pwddm_manager_account = ( isset( $_POST['pwddm_manager_account'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_manager_account'] ) ) : '' );
            update_user_meta( $user_id, 'pwddm_manager_account', $pwddm_manager_account );
            $pwddm_manager_drivers = ( isset( $_POST['pwddm_manager_drivers'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_manager_drivers'] ) ) : '' );
            update_user_meta( $user_id, 'pwddm_manager_drivers', $pwddm_manager_drivers );
            $zones = array();
            if ( isset( $_POST['pwddm_manager_zones'] ) && is_array( $_POST['pwddm_manager_zones'] ) ) {
                foreach ( wp_unslash( $_POST['pwddm_manager_zones'] ) as $zone ) {
                    if ( !is_array( $zone ) ) {
                        continue;
                    }
                    $city = ( isset( $zone['city'] ) ? sanitize_text_field( $zone['city'] ) : '' );
                    $state = ( isset( $zone['state'] ) ? sanitize_text_field( $zone['state'] ) : '' );
                    $zip_prefix = ( isset( $zone['zip_prefix'] ) ? sanitize_text_field( $zone['zip_prefix'] ) : '' );
                    if ( '' === $city && '' === $state && '' === $zip_prefix ) {
                        continue;
                    }
                    $zones[] = array(
                        'city'       => $city,
                        'state'      => $state,
                        'zip_prefix' => $zip_prefix,
                    );
                }
            }
            update_user_meta( $user_id, 'pwddm_manager_zones', wp_json_encode( $zones ) );
        }
        // Update driver manager.
        if ( in_array( 'driver', (array) $user_roles, true ) ) {
            $pwddm_manager = ( isset( $_POST['pwddm_manager'] ) ? sanitize_text_field( wp_unslash( $_POST['pwddm_manager'] ) ) : '' );
            update_user_meta( $user_id, 'pwddm_manager', $pwddm_manager );
        }
    }

    /**
     * Get driver fields
     *
     * @since 1.0.0
     * @param object $user user data object.
     */
    public function pwddm_driver_fields( $user ) {
        wp_nonce_field( basename( __FILE__ ), 'pwddm_nonce_user' );
        ?>
		<?php 
        if ( in_array( 'driver', (array) $user->roles, true ) ) {
            $manager = new pwddm_Manger();
            $pwddm_manager = get_user_meta( $user->ID, 'pwddm_manager', true );
            ?>
			<table class="form-table">
				<tr>
					<th><label for="pwddm_manager"><?php 
            echo esc_html( __( 'Driver Manager', 'pwddm' ) );
            ?></label></th>
					<td>
						 <?php 
            echo $manager->pwddm_manager_selectbox( $pwddm_manager, 'pwddm_manager' );
            ?>
						<p class="pwddm_description"><?php 
            echo esc_html( __( 'Select the driver manager.', 'pwddm' ) );
            ?></p>
					</td>
				</tr>
			</table>
			<?php 
        }
    }

    /**
     * Get user fields
     *
     * @since 1.0.0
     * @param object $user user data object.
     */
    public function pwddm_user_fields( $user ) {
        wp_nonce_field( basename( __FILE__ ), 'pwddm_nonce_user' );
        ?>
		<?php 
        if ( in_array( pwddm_manager_role(), (array) $user->roles, true ) ) {
            $pwddm_manager_drivers = get_user_meta( $user->ID, 'pwddm_manager_drivers', true );
            $manager_zones = pwddm_get_manager_zones( $user->ID );
            if ( empty( $manager_zones ) ) {
                $manager_zones = array(array(
                    'city'       => '',
                    'state'      => '',
                    'zip_prefix' => '',
                ));
            }
            ?>
		<h3><?php 
            echo esc_html( __( 'Delivery Drivers Manager', 'pwddm' ) );
            ?></h3>
			<table class="form-table">
				<tr>
					<th><label for="pwddm_manager_account"><?php 
            echo esc_html( __( 'Manager account status', 'pwddm' ) );
            ?></label></th>
					<td>
						<select name="pwddm_manager_account" id="pwddm_manager_account">
							<option value="0"><?php 
            echo esc_html( __( 'Not active', 'pwddm' ) );
            ?></option>
							<?php 
            $selected = ( get_user_meta( $user->ID, 'pwddm_manager_account', true ) === '1' ? 'selected' : '' );
            ?>
							<option <?php 
            echo esc_attr( $selected );
            ?> value="1"><?php 
            echo esc_html( __( 'Active', 'pwddm' ) );
            ?></option>
						</select>
						<p class="pwddm_description"><?php 
            echo esc_html( __( 'Only managers with active accounts can access the delivery drivers manager.', 'pwddm' ) );
            ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="pwddm_manager_drivers"><?php 
            echo esc_html( __( 'Manager drivers', 'pwddm' ) );
            ?></label></th>
					<td>
						<select name="pwddm_manager_drivers" id="pwddm_manager_drivers">
							<option value="0"><?php 
            echo esc_html( __( 'Admin drivers only', 'pwddm' ) );
            ?></option>
							<?php 
            ?>
						</select>
						<p class="pwddm_description"><?php 
            echo esc_html( __( 'Allow delivery manager to work with drivers.', 'pwddm' ) );
            ?></p>
					</td>
				</tr>
				<tr>
					<th><label><?php 
            echo esc_html( __( 'Delivery zones', 'pwddm' ) );
            ?></label></th>
					<td>
						<table class="widefat pwddm-manager-zones-table" id="pwddm_manager_zones_table">
							<thead>
								<tr>
									<th><?php 
            echo esc_html( __( 'City', 'pwddm' ) );
            ?></th>
									<th><?php 
            echo esc_html( __( 'State/Province', 'pwddm' ) );
            ?></th>
									<th><?php 
            echo esc_html( __( 'Zip prefix', 'pwddm' ) );
            ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody id="pwddm_manager_zones_rows">
								<?php 
            foreach ( $manager_zones as $index => $zone ) {
                ?>
									<tr class="pwddm-manager-zone-row">
										<td><input type="text" class="regular-text" name="pwddm_manager_zones[<?php 
                echo esc_attr( $index );
                ?>][city]" value="<?php 
                echo esc_attr( ( isset( $zone['city'] ) ? $zone['city'] : '' ) );
                ?>" /></td>
										<td><input type="text" class="regular-text" name="pwddm_manager_zones[<?php 
                echo esc_attr( $index );
                ?>][state]" value="<?php 
                echo esc_attr( ( isset( $zone['state'] ) ? $zone['state'] : '' ) );
                ?>" /></td>
										<td><input type="text" class="regular-text" name="pwddm_manager_zones[<?php 
                echo esc_attr( $index );
                ?>][zip_prefix]" value="<?php 
                echo esc_attr( ( isset( $zone['zip_prefix'] ) ? $zone['zip_prefix'] : '' ) );
                ?>" /></td>
										<td><button type="button" class="button pwddm-remove-zone-row"><?php 
                echo esc_html( __( 'Remove', 'pwddm' ) );
                ?></button></td>
									</tr>
								<?php 
            }
            ?>
							</tbody>
						</table>
						<p><button type="button" class="button" id="pwddm_add_manager_zone"><?php 
            echo esc_html( __( 'Add zone', 'pwddm' ) );
            ?></button></p>
						<p class="pwddm_description"><?php 
            echo esc_html( __( 'Define geographic areas for zone-based auto-assignment. Leave fields empty to match any value in that column.', 'pwddm' ) );
            ?></p>
						<script type="text/template" id="pwddm_manager_zone_row_template">
							<tr class="pwddm-manager-zone-row">
								<td><input type="text" class="regular-text" name="pwddm_manager_zones[__INDEX__][city]" value="" /></td>
								<td><input type="text" class="regular-text" name="pwddm_manager_zones[__INDEX__][state]" value="" /></td>
								<td><input type="text" class="regular-text" name="pwddm_manager_zones[__INDEX__][zip_prefix]" value="" /></td>
								<td><button type="button" class="button pwddm-remove-zone-row"><?php 
            echo esc_html( __( 'Remove', 'pwddm' ) );
            ?></button></td>
							</tr>
						</script>
					</td>
				</tr>
			</table>
			<?php 
        }
    }

    /**
     * Plugin settings.
     *
     * @since 1.0.0
     */
    public function pwddm_manager_page() {
        $args = array(
            'sort_order'   => 'asc',
            'sort_column'  => 'post_title',
            'hierarchical' => 1,
            'exclude'      => '',
            'include'      => '',
            'meta_key'     => '',
            'meta_value'   => '',
            'authors'      => '',
            'child_of'     => 0,
            'parent'       => -1,
            'exclude_tree' => '',
            'number'       => '',
            'offset'       => 0,
            'post_type'    => 'page',
            'post_status'  => 'publish',
        );
        $pages = get_pages( $args );
        ?>
		<select name='pwddm_manager_page'>
			<?php 
        if ( !empty( $pages ) ) {
            foreach ( $pages as $page ) {
                $page_id = $page->ID;
                $page_title = $page->post_title;
                ?>
					<option value="<?php 
                echo esc_attr( $page_id );
                ?>" <?php 
                selected( esc_attr( get_option( 'pwddm_manager_page', '' ) ), $page_id );
                ?>><?php 
                echo esc_html( $page_title );
                ?></option>
					<?php 
            }
        }
        ?>
		</select>
		<p class="pwddm_description" id="pwddm-gooogle-api-key-description">
			<?php 
        echo '<div class="driver_app">
				<p>
					<b><a target="_blank" href="' . pwddm_manager_page_url( '' ) . '">' . pwddm_manager_page_url( '' ) . '</a></b><br>' . sprintf( esc_html( __( 'The link above is the delivery driver\'s manager url.', 'pwddm' ) ), '<br>', '<br>' ) . '
				</p>
			</div>';
        ?>
		</p>
		<?php 
    }

    /**
     * Admin notices function.
     *
     * @since 1.0.0
     */
    public function pwddm_admin_notices() {
        if ( !class_exists( 'WooCommerce' ) ) {
            echo '<div class="notice notice-info is-dismissible">
          			<p>' . esc_html( __( 'Local delivery drivers for WooCommerce is a WooCommerce add-on, you must activate a WooCommerce on your site.', 'pwddm' ) ) . '</p>
		 		  </div>';
        }
        if ( isset( $_GET['pwddm_bulk_assigned'] ) && current_user_can( 'manage_woocommerce' ) ) {
            $assigned = absint( wp_unslash( $_GET['pwddm_bulk_assigned'] ) );
            $message = ( isset( $_GET['pwddm_bulk_unassigned'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['pwddm_bulk_unassigned'] ) ) ? sprintf( _n(
                'Manager unassigned from %d order.',
                'Manager unassigned from %d orders.',
                $assigned,
                'pwddm'
            ), $assigned ) : sprintf( _n(
                '%d order assigned to manager.',
                '%d orders assigned to manager.',
                $assigned,
                'pwddm'
            ), $assigned ) );
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
        }
        if ( isset( $_GET['pwddm_bulk_assign_error'] ) && 'no_manager' === sanitize_text_field( wp_unslash( $_GET['pwddm_bulk_assign_error'] ) ) && current_user_can( 'manage_woocommerce' ) ) {
            echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( __( 'Select a manager or choose Unassign manager before applying the bulk action.', 'pwddm' ) ) . '</p></div>';
        }
        if ( isset( $_GET['pwddm_bulk_assign_error'] ) && 'no_managers' === sanitize_text_field( wp_unslash( $_GET['pwddm_bulk_assign_error'] ) ) && current_user_can( 'manage_woocommerce' ) ) {
            echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( __( 'No active delivery managers found. Activate a manager account under Users before assigning orders.', 'pwddm' ) ) . '</p></div>';
        }
    }

    /**
     * Set order commission
     *
     * @since 1.0.0
     */
    public function pwddm_set_order_commission( $commission, $order ) {
        $driver_id = $order->get_meta( 'lddfw_driverid' );
        $seller_id = get_user_meta( $driver_id, 'pwddm_manager', true );
        // if the driver works for the seller only we set the seller commision.
        if ( '' !== $seller_id ) {
            // set driver commission.
            $order_commission = $order->get_meta( 'lddfw_driver_commission' );
            if ( '' === $order_commission ) {
                $pwddm_driver_commission_type = get_user_meta( $seller_id, 'pwddm_driver_commission_type', true );
                $pwddm_driver_commission_value = get_user_meta( $seller_id, 'pwddm_driver_commission_value', true );
                if ( '' !== $pwddm_driver_commission_type && '' !== $pwddm_driver_commission_value ) {
                    if ( 'fixed' === $pwddm_driver_commission_type ) {
                        $commission = $pwddm_driver_commission_value;
                    }
                    if ( 'delivery_percentage' === $pwddm_driver_commission_type ) {
                        $commission = $order->get_shipping_total() * $pwddm_driver_commission_value / 100;
                    }
                    if ( 'order_percentage' === $pwddm_driver_commission_type ) {
                        $order_total = $order->get_total();
                        $refund = $order->get_total_refunded();
                        if ( '' !== $refund ) {
                            $order_total = $order_total - $refund;
                        }
                        $commission = $order_total * $pwddm_driver_commission_value / 100;
                    }
                }
            }
        }
        return $commission;
    }

    /**
     * Settings tabs
     *
     * @since 1.0.0
     */
    public function pwddm_settings_tabs() {
        // Tabs array.
        $tabs = array(array(
            'slug'  => '',
            'label' => esc_html( __( 'General settings', 'pwddm' ) ),
            'title' => esc_html( __( 'General settings', 'pwddm' ) ),
            'url'   => '?page=pwddm-settings',
        ), array(
            'slug'  => 'pwddm-branding',
            'label' => esc_html( __( 'Branding', 'pwddm' ) ),
            'title' => esc_html( __( 'Branding', 'pwddm' ) ),
            'url'   => '?page=pwddm-settings&tab=pwddm-branding',
        ), array(
            'slug'  => 'pwddm-order-assignment',
            'label' => esc_html( __( 'Order Assignment', 'pwddm' ) ),
            'title' => esc_html( __( 'Order Assignment', 'pwddm' ) ),
            'url'   => '?page=pwddm-settings&tab=pwddm-order-assignment',
        ));
        return $tabs;
    }

    /**
     * Getting driver seller
     *
     * @since 1.0.0
     */
    public function pwddm_get_driver_seller( $driver_id ) {
        $seller_id = get_user_meta( $driver_id, 'pwddm_manager', true );
        if ( '' === $seller_id ) {
            $pwddm_user = wp_get_current_user();
            $pwddm_manager_id = $pwddm_user->ID;
            $seller_drivers = get_user_meta( $pwddm_manager_id, 'pwddm_manager_drivers', true );
            if ( '0' === $seller_drivers || '1' === $seller_drivers ) {
                $seller_id = $pwddm_manager_id;
            }
        }
        return strval( $seller_id );
    }

    /**
     * Assign driver permission
     *
     * @param int $order_seller_id seller id.
     * @param int $driver_seller_id seller id.
     * @return statement
     */
    public function pwddm_assign_driver_permission( $order_seller_id, $driver_seller_id ) {
        // Admin order and driver.
        if ( '' === $order_seller_id && '' === $driver_seller_id ) {
            return true;
        }
        // Seller order.
        if ( '' !== $order_seller_id ) {
            // Seller drivers permission.
            $seller_drivers = get_user_meta( $order_seller_id, 'pwddm_manager_drivers', true );
            if ( '1' === $seller_drivers && ('' === $driver_seller_id || $driver_seller_id === $order_seller_id) ) {
                // Seller allow to assign his drivers and the admin drivers.
                return true;
            } elseif ( '2' === $seller_drivers && $driver_seller_id === $order_seller_id ) {
                // Seller allow to assign his drivers only.
                return true;
            } else {
                if ( '' === $driver_seller_id && '2' !== $seller_drivers ) {
                    // Seller allow to assign admin drivers only.
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Plugin settings input.
     *
     * @since 1.1.2
     */
    public function pwddm_branding_title() {
        echo pwddm_admin_premium_feature( '' );
    }

    /**
     * Plugin settings input.
     *
     * @since 1.1.2
     */
    public function pwddm_branding_subtitle() {
        echo pwddm_admin_premium_feature( '' );
    }

    /**
     * Plugin settings input.
     *
     * @since 1.1.2
     */
    public function pwddm_branding_logo() {
        echo pwddm_admin_premium_feature( '' );
    }

    /**
     * Plugin settings input.
     *
     * @since 1.1.2
     */
    public function pwddm_branding_background() {
        echo pwddm_admin_premium_feature( '' );
    }

    /**
     * Plugin settings input.
     *
     * @since 1.1.2
     */
    public function pwddm_branding_text_color() {
        echo pwddm_admin_premium_feature( '' );
    }

    /**
     * Plugin settings input.
     *
     * @since 1.1.2
     */
    public function pwddm_branding_button_color() {
        echo pwddm_admin_premium_feature( '' );
    }

    /**
     * Plugin settings input.
     *
     * @since 1.1.2
     */
    public function pwddm_branding_button_background() {
        echo pwddm_admin_premium_feature( '' );
    }

    /**
     * Plugin settings input.
     *
     * @since 1.1.2
     */
    public function pwddm_premium_features() {
        echo pwddm_admin_premium_feature( '' ) . esc_html( __( 'Enable Drivers Manager to work with his own drivers.', 'pwddm' ) ) . '<br><br>';
        echo pwddm_admin_premium_feature( '' ) . esc_html( __( 'Enable Drivers Manager to view the drivers routes.', 'pwddm' ) ) . '<br><br>';
        echo pwddm_admin_premium_feature( '' ) . esc_html( __( 'Enable Drivers Manager to bulk update orders.', 'pwddm' ) ) . '<br><br>';
        echo pwddm_admin_premium_feature( '' ) . esc_html( __( 'Enable full dashboard for Admin and Drivers Manager.', 'pwddm' ) ) . '<br><br>';
        echo pwddm_admin_premium_feature( '' ) . esc_html( __( 'Enable full reports for Drivers Manager.', 'pwddm' ) ) . '<br><br>';
    }

    /**
     * Order visibility mode field.
     *
     * @return void
     */
    public function pwddm_order_visibility_mode_field() {
        $value = get_option( 'pwddm_order_visibility_mode', 'assigned_and_drivers' );
        ?>
		<fieldset class="pwddm-visibility-mode-options">
			<label>
				<input type="radio" name="pwddm_order_visibility_mode" value="assigned_only" <?php 
        checked( $value, 'assigned_only' );
        ?> />
				<strong><?php 
        echo esc_html( __( 'Assigned orders only', 'pwddm' ) );
        ?></strong>
			</label>
			<p class="description"><?php 
        echo esc_html( __( 'Managers only see orders that were explicitly assigned to them (manually on the order, via bulk action, or by auto-assignment). Orders without a manager assignment are hidden from all managers.', 'pwddm' ) );
        ?></p>

			<label style="margin-top:12px;display:block;">
				<input type="radio" name="pwddm_order_visibility_mode" value="assigned_and_drivers" <?php 
        checked( $value, 'assigned_and_drivers' );
        ?> />
				<strong><?php 
        echo esc_html( __( 'Assigned orders and driver-based orders', 'pwddm' ) );
        ?></strong>
			</label>
			<p class="description"><?php 
        echo esc_html( __( 'Managers see orders assigned to them, plus orders they could already access through driver rules (for example, orders with no driver yet, or orders assigned to their drivers). Use this to keep existing behavior while you roll out manager assignment.', 'pwddm' ) );
        ?></p>
		</fieldset>
		<?php 
    }

    /**
     * Auto-assign enabled field.
     *
     * @return void
     */
    public function pwddm_auto_assign_enabled_field() {
        $value = get_option( 'pwddm_auto_assign_enabled', '0' );
        ?>
		<input type="hidden" name="pwddm_auto_assign_enabled" value="0" />
		<label>
			<input type="checkbox" name="pwddm_auto_assign_enabled" value="1" <?php 
        checked( $value, '1' );
        ?> />
			<?php 
        echo esc_html( __( 'Automatically assign new orders to managers', 'pwddm' ) );
        ?>
		</label>
		<?php 
    }

    /**
     * Auto-assign method field.
     *
     * @return void
     */
    public function pwddm_auto_assign_method_field() {
        $value = get_option( 'pwddm_auto_assign_method', 'round_robin' );
        ?>
		<select name="pwddm_auto_assign_method" id="pwddm_auto_assign_method">
			<option value="zone" <?php 
        selected( $value, 'zone' );
        ?>><?php 
        echo esc_html( __( 'Zone (city/state/zip)', 'pwddm' ) );
        ?></option>
			<option value="round_robin" <?php 
        selected( $value, 'round_robin' );
        ?>><?php 
        echo esc_html( __( 'Round robin', 'pwddm' ) );
        ?></option>
			<option value="workload" <?php 
        selected( $value, 'workload' );
        ?>><?php 
        echo esc_html( __( 'Least active orders', 'pwddm' ) );
        ?></option>
		</select>
		<?php 
    }

    /**
     * Auto-assign trigger status field.
     *
     * @return void
     */
    public function pwddm_auto_assign_trigger_status_field() {
        $value = get_option( 'pwddm_auto_assign_trigger_status', 'wc-processing' );
        $statuses = ( function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array() );
        ?>
		<select name="pwddm_auto_assign_trigger_status" id="pwddm_auto_assign_trigger_status">
			<?php 
        foreach ( $statuses as $status_key => $status_label ) {
            ?>
				<option value="<?php 
            echo esc_attr( $status_key );
            ?>" <?php 
            selected( $value, $status_key );
            ?>><?php 
            echo esc_html( $status_label );
            ?></option>
			<?php 
        }
        ?>
		</select>
		<?php 
    }

    /**
     * Auto-assign fallback field.
     *
     * @return void
     */
    public function pwddm_auto_assign_fallback_field() {
        $value = get_option( 'pwddm_auto_assign_fallback', 'workload' );
        ?>
		<select name="pwddm_auto_assign_fallback" id="pwddm_auto_assign_fallback">
			<option value="round_robin" <?php 
        selected( $value, 'round_robin' );
        ?>><?php 
        echo esc_html( __( 'Round robin', 'pwddm' ) );
        ?></option>
			<option value="workload" <?php 
        selected( $value, 'workload' );
        ?>><?php 
        echo esc_html( __( 'Least active orders', 'pwddm' ) );
        ?></option>
		</select>
		<p class="description"><?php 
        echo esc_html( __( 'Used when zone-based assignment finds no matching manager.', 'pwddm' ) );
        ?></p>
		<?php 
    }

    /**
     * Register bulk actions for manager assignment.
     *
     * @param array $actions Bulk actions.
     * @return array
     */
    public function pwddm_register_bulk_actions( $actions ) {
        if ( !current_user_can( 'manage_woocommerce' ) ) {
            return $actions;
        }
        $actions['pwddm_assign_manager'] = __( 'Assign a manager to orders', 'pwddm' );
        return $actions;
    }

    /**
     * Handle bulk assign manager action.
     *
     * @param string $redirect_to Redirect URL.
     * @param string $action Bulk action name.
     * @param array  $order_ids Order IDs.
     * @return string
     */
    public function pwddm_handle_bulk_assign_manager( $redirect_to, $action, $order_ids ) {
        if ( 'pwddm_assign_manager' !== $action ) {
            return $redirect_to;
        }
        if ( !current_user_can( 'manage_woocommerce' ) ) {
            return $redirect_to;
        }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only GET params for admin bulk-action routing.
        $pwddm_managerid_action = ( isset( $_GET['pwddm_managerid_pwddm_action'] ) ? sanitize_text_field( wp_unslash( $_GET['pwddm_managerid_pwddm_action'] ) ) : '' );
        $pwddm_managerid_action2 = ( isset( $_GET['pwddm_managerid_pwddm_action2'] ) ? sanitize_text_field( wp_unslash( $_GET['pwddm_managerid_pwddm_action2'] ) ) : '' );
        $action_get = ( isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : '' );
        $action2_get = ( isset( $_GET['action2'] ) ? sanitize_text_field( wp_unslash( $_GET['action2'] ) ) : '' );
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $manager_id = '';
        if ( $action === $action_get && '' !== $pwddm_managerid_action ) {
            $manager_id = $pwddm_managerid_action;
        } elseif ( $action === $action2_get && '' !== $pwddm_managerid_action2 ) {
            $manager_id = $pwddm_managerid_action2;
        }
        if ( '' === $manager_id ) {
            return add_query_arg( 'pwddm_bulk_assign_error', 'no_manager', $redirect_to );
        }
        $order_ids = array_filter( array_map( 'absint', (array) $order_ids ) );
        if ( empty( $order_ids ) ) {
            return $redirect_to;
        }
        $assigned = 0;
        foreach ( $order_ids as $order_id ) {
            if ( pwddm_set_order_manager( $order_id, absint( $manager_id ) ) ) {
                $assigned++;
            }
        }
        return add_query_arg( array(
            'pwddm_bulk_assigned'   => $assigned,
            'pwddm_bulk_unassigned' => ( '0' === strval( $manager_id ) ? '1' : '0' ),
        ), $redirect_to );
    }

    /**
     * Print delivery manager name in orders list column.
     *
     * @param string $column Column name.
     * @param int    $order_id Order ID.
     * @return void
     */
    public function pwddm_orders_list_column( $column, $order_id ) {
        if ( 'pwddm_delivery_manager' !== $column ) {
            return;
        }
        $order = wc_get_order( $order_id );
        if ( !$order ) {
            echo '-';
            return;
        }
        $manager_id = $order->get_meta( 'pwddm_managerid' );
        if ( '' === strval( $manager_id ) ) {
            echo '-';
            return;
        }
        $user = get_user_by( 'id', $manager_id );
        echo ( !empty( $user ) ? esc_html( $user->display_name ) : '-' );
    }

    /**
     * Add delivery manager column to orders list.
     *
     * @param array $columns Existing columns.
     * @return array
     */
    public function pwddm_orders_list_columns_order( $columns ) {
        $reordered_columns = array();
        foreach ( $columns as $key => $column ) {
            $reordered_columns[$key] = $column;
            if ( 'order_status' === $key ) {
                $reordered_columns['pwddm_delivery_manager'] = __( 'Delivery Manager', 'pwddm' );
            }
        }
        if ( !isset( $reordered_columns['pwddm_delivery_manager'] ) ) {
            $reordered_columns['pwddm_delivery_manager'] = __( 'Delivery Manager', 'pwddm' );
        }
        return $reordered_columns;
    }

    /**
     * Plugin submenu.
     *
     * @since 1.0.0
     * @return void
     */
    public function pwddm_admin_menu() {
        // Add menu to main menu.
        add_menu_page(
            esc_html( __( 'Drivers Manager Settings', 'pwddm' ) ),
            esc_html( __( 'Drivers Manager', 'pwddm' ) ),
            'edit_pages',
            'pwddm-dashboard',
            array(&$this, 'pwddm_dashboard'),
            'dashicons-location',
            56
        );
        add_submenu_page(
            'pwddm-dashboard',
            esc_html( __( 'Dashboard', 'pwddm' ) ),
            esc_html( __( 'Dashboard', 'pwddm' ) ),
            'edit_pages',
            'pwddm-dashboard',
            array(&$this, 'pwddm_dashboard')
        );
        add_submenu_page(
            'pwddm-dashboard',
            esc_html( __( 'Settings', 'pwddm' ) ),
            esc_html( __( 'Settings', 'pwddm' ) ),
            'edit_pages',
            'pwddm-settings',
            array(&$this, 'pwddm_settings')
        );
    }

    /**
     * Plugin dashboard.
     *
     * @since 1.0.0
     */
    public function pwddm_dashboard() {
        $dashboard = new pwddm_Reports();
        echo $dashboard->admin_screen_dashboard();
    }

}
