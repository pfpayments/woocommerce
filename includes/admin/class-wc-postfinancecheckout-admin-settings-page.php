<?php
/**
 * Plugin Name: PostFinanceCheckout
 * Author: PostFinance Ltd
 * Text Domain: postfinancecheckout
 * Domain Path: /languages/
 *
 * PostFinanceCheckout
 * This plugin will add support for all PostFinanceCheckout payments methods and connect the PostFinanceCheckout servers to your WooCommerce webshop (https://postfinance.ch/en/business/products/e-commerce/postfinance-checkout-all-in-one.html).
 *
 * @category Class
 * @package  PostFinanceCheckout
 * @author   PostFinance Ltd (https://postfinance.ch/en/business/products/e-commerce/postfinance-checkout-all-in-one.html)
 * @license  http://www.apache.org/licenses/LICENSE-2.0 Apache Software License (ASL 2.0)
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WC_PostFinanceCheckout_Admin_Settings_Page.
 * Adds PostFinanceCheckout settings to WooCommerce Settings Tabs
 *
 * @class WC_PostFinanceCheckout_Admin_Settings_Page
 */
class WC_PostFinanceCheckout_Admin_Settings_Page extends WC_Settings_Page {

	/**
	 * Adds Hooks to output and save settings
	 */
	public function __construct() {
		$this->id = 'postfinancecheckout';
		$this->label = __( 'postfinancecheckout', 'woo-postfinancecheckout' );

		add_filter(
			'woocommerce_settings_tabs_array',
			array(
				$this,
				'add_settings_page',
			),
			20
		);

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'woocommerce_update_options_' . $this->id, array( $this, 'update_settings' ) );
		add_action( 'woocommerce_admin_field_postfinancecheckout_order_statuses_table', array( $this, 'order_statuses_table' ) );
		add_action( 'woocommerce_admin_field_postfinancecheckout_links', array( $this, 'output_links' ) );

		parent::__construct();
	}

	/**
	 * Add Settings Tab
	 *
	 * @param mixed $settings_tabs settings_tabs.
	 * @return mixed $settings_tabs
	 */
	public function add_settings_tab( $settings_tabs ) {
		$settings_tabs[ $this->id ] = 'postfinancecheckout';
		return $settings_tabs;
	}

	/**
	 * Get all sections for this page, both the own ones and the ones defined via filters.
	 * This method overrides the parent method to add the own sections to the list of sections.
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		return array(
			'' => esc_html__( 'General Settings', 'woo-postfinancecheckout' ),
			'postfinancecheckout_order_statuses_settings' => esc_html__( 'Order Statuses Settings', 'woo-postfinancecheckout' ),
		);
	}

	/**
	 * Get settings for the default section.
	 *
	 * This method returns the settings array for the default section (i.e., when the section ID is empty).
	 * Originally, the get_settings() method returned the settings for the "Options" section when the supplied
	 * $current_section was an empty string.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		return $this->get_default_settings();
	}

	/**
	 * Get settings for the order status settings section.
	 *
	 * This method returns the settings array for the "Order Status Settings" section.
	 * This replaces the original behavior of get_settings() which returned the "Options" section when the
	 * supplied $current_section was empty.
	 *
	 * @return array
	 */
	protected function get_settings_for_postfinancecheckout_order_statuses_settings_section() {
		return $this->get_order_status_settings();
	}

	/**
	 * Get settings for the add new order status section.
	 *
	 * This method returns the settings array for the "Add New Order Status" section.
	 * This replaces the original behavior of get_settings() which returned the "Options" section when the
	 * supplied $current_section was empty.
	 *
	 * @return array
	 */
	protected function get_settings_for_postfinancecheckout_order_statuses_section() {
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- $hide_save_button is a woocommerce core global used to control settings page ui, therefore we don't rename it
		global $current_section, $hide_save_button;
		$hide_save_button = true;
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		return $this->get_order_statuses();
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save() {
		$this->save_settings_for_current_section();
		$this->do_update_options_action();
	}

	/**
	 * Update Settings
	 *
	 * @return void
	 * @throws Exception Exception.
	 */
	public function update_settings() {
		WC_PostFinanceCheckout_Helper::instance()->reset_api_client();
		$user_id  = get_option( WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_APP_USER_ID );
		$user_key = get_option( WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_APP_USER_KEY );
		if ( ! ( empty( $user_id ) || empty( $user_key ) ) ) {
			$error_message = '';
			try {
				WC_PostFinanceCheckout_Service_Method_Configuration::instance()->synchronize();
			} catch ( \Exception $e ) {
				WooCommerce_PostFinanceCheckout::instance()->log( $e->getMessage(), WC_Log_Levels::ERROR );
				WooCommerce_PostFinanceCheckout::instance()->log( $e->getTraceAsString(), WC_Log_Levels::DEBUG );
				$error_message = esc_html__( 'Could not update payment method configuration.', 'woo-postfinancecheckout' );
				WC_Admin_Settings::add_error( $error_message );
			}
			try {
				WC_PostFinanceCheckout_Service_Webhook::instance()->install();
			} catch ( \Exception $e ) {
				WooCommerce_PostFinanceCheckout::instance()->log( $e->getMessage(), WC_Log_Levels::ERROR );
				WooCommerce_PostFinanceCheckout::instance()->log( $e->getTraceAsString(), WC_Log_Levels::DEBUG );
				$error_message = esc_html__( 'Could not install webhooks, please check if the feature is active in your space.', 'woo-postfinancecheckout' );
				WC_Admin_Settings::add_error( $error_message );
			}
			try {
				WC_PostFinanceCheckout_Service_Manual_Task::instance()->update();
			} catch ( \Exception $e ) {
				WooCommerce_PostFinanceCheckout::instance()->log( $e->getMessage(), WC_Log_Levels::ERROR );
				WooCommerce_PostFinanceCheckout::instance()->log( $e->getTraceAsString(), WC_Log_Levels::DEBUG );
				$error_message = esc_html__( 'Could not update the manual task list.', 'woo-postfinancecheckout' );
				WC_Admin_Settings::add_error( $error_message );
			}
			try {
				do_action( 'wc_postfinancecheckout_settings_changed' );
			} catch ( \Exception $e ) {
				WooCommerce_PostFinanceCheckout::instance()->log( $e->getMessage(), WC_Log_Levels::ERROR );
				WooCommerce_PostFinanceCheckout::instance()->log( $e->getTraceAsString(), WC_Log_Levels::DEBUG );
				$error_message = $e->getMessage();
				WC_Admin_Settings::add_error( $error_message );
			}

			if ( wc_tax_enabled() && ( 'yes' === get_option( 'woocommerce_tax_round_at_subtotal' ) ) ) {
				if ( 'yes' === get_option( WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_ENFORCE_CONSISTENCY ) ) {
					$error_message = esc_html__( "'WooCommerce > Settings > PostFinanceCheckout > Enforce Consistency' and 'WooCommerce > Settings > Tax > Rounding' are both enabled. Please disable at least one of them.", 'woo-postfinancecheckout' );
					WC_Admin_Settings::add_error( $error_message );
					WooCommerce_PostFinanceCheckout::instance()->log( $error_message, WC_Log_Levels::ERROR );
				}
			}

			if ( ! empty( $error_message ) ) {
				$error_message = esc_html__( 'Please check your credentials and grant the application user the necessary rights (Account Admin) for your space.', 'woo-postfinancecheckout' );
				WC_Admin_Settings::add_error( $error_message );
			}
			WC_PostFinanceCheckout_Helper::instance()->delete_provider_transients();
		}
	}

	/**
	 * Output Links
	 *
	 * @param mixed $value value.
	 * @return void
	 */
	public function output_links( $value ) {
		foreach ( $value['links'] as $url => $text ) {
			echo '<a href="' . esc_url( $url ) . '" class="page-title-action">' . esc_html( $text ) . '</a>';
		}
	}

	/**
	 * Get settings array
	 *
	 * @return array
	 */
	public function get_default_settings() {
		$settings = array(
			array(
				'links' => array(
					'https://plugin-documentation.postfinance-checkout.ch/pfpayments/woocommerce/3.4.12/docs/en/documentation.html' => esc_html__( 'Documentation', 'woo-postfinancecheckout' ),
					'https://checkout.postfinance.ch/en-ch/user/signup' => esc_html__( 'Sign Up', 'woo-postfinancecheckout' ),
				),
				'type'  => 'postfinancecheckout_links',
			),

			array(
				'title' => esc_html__( 'General Settings', 'woo-postfinancecheckout' ),
				'desc'  =>
					esc_html__(
						'Enter your application user credentials and space id, if you don\'t have an account already sign up above.',
						'woo-postfinancecheckout'
					),
				'type'  => 'title',
				'id' => 'general_options',
			),

			array(
				'title' => esc_html__( 'Space Id', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_SPACE_ID,
				'type' => 'text',
				'css' => 'min-width:300px;',
				'desc' => esc_html__( '(required)', 'woo-postfinancecheckout' ),
			),

			array(
				'title' => esc_html__( 'User Id', 'woo-postfinancecheckout' ),
				'desc_tip' => esc_html__( 'The user needs to have full permissions in the space this shop is linked to.', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_APP_USER_ID,
				'type' => 'text',
				'css' => 'min-width:300px;',
				'desc' => esc_html__( '(required)', 'woo-postfinancecheckout' ),
			),

			array(
				'title' => esc_html__( 'Authentication Key', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_APP_USER_KEY,
				'type' => 'password',
				'css' => 'min-width:300px;',
				'desc' => esc_html__( '(required)', 'woo-postfinancecheckout' ),
			),

			array(
				'type' => 'sectionend',
				'id' => 'general_options',
			),

			array(
				'title' => esc_html__( 'Email Options', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'email_options',
			),

			array(
				'title' => esc_html__( 'Send Order Email', 'woo-postfinancecheckout' ),
				'desc' => esc_html__( 'Enable this option to send order confirmation emails directly from WooCommerce instead of the Portal.', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_SHOP_EMAIL,
				'type' => 'checkbox',
				'default' => 'yes',
				'css' => 'min-width:300px;',
			),

			array(
				'title' => esc_html__( 'Disable Pending Email', 'woo-postfinancecheckout' ),
				'desc' => esc_html__( 'Enable this setting to prevent WooCommerce from sending "pending payment" emails for PostFinanceCheckout payment methods.', 'woo-postfinancecheckout' ),
				'id'  => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_DISABLE_PENDING_EMAIL,
				'type' => 'checkbox',
				'default' => 'no',
				'css' => 'min-width:300px;',
			),

			array(
				'type' => 'sectionend',
				'id' => 'email_options',
			),

			array(
				'title' => esc_html__( 'Document Options', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'document_options',
			),

			array(
				'title' => esc_html__( 'Invoice Download', 'woo-postfinancecheckout' ),
				'desc' => esc_html__( 'Enable this setting to allow customers to download invoices directly from your shop.', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_CUSTOMER_INVOICE,
				'type' => 'checkbox',
				'default' => 'yes',
				'css' => 'min-width:300px;',
			),
			array(
				'title' => esc_html__( 'Packing Slip Download', 'woo-postfinancecheckout' ),
				'desc' => esc_html__( 'Enable this setting to allow customers to download Packing Slip directly from your shop.', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_CUSTOMER_PACKING,
				'type' => 'checkbox',
				'default' => 'yes',
				'css' => 'min-width:300px;',
			),

			array(
				'type' => 'sectionend',
				'id' => 'document_options',
			),

			array(
				'title' => esc_html__( 'Space View Options', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'space_view_options',
			),

			array(
				'title' => esc_html__( 'Space View Id', 'woo-postfinancecheckout' ),
				'desc_tip' => esc_html__( 'This field allows you to apply custom styling to the payment form and payment page. The styling is defined in your Space settings in the Portal.', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_SPACE_VIEW_ID,
				'type' => 'number',
				'css' => 'min-width:300px;',
			),

			array(
				'type' => 'sectionend',
				'id' => 'space_view_options',
			),

			array(
				'title' => esc_html__( 'Integration Options', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'integration_options',
			),

			array(
				'title' => esc_html__( 'Integration Type', 'woo-postfinancecheckout' ),
				'desc_tip' => wp_kses_post(
					__(
						'The Integration Options setting determines how the payment form is displayed during the WooCommerce checkout process.<br><br><strong>IFrame</strong>: Embeds the payment form directly within the WooCommerce checkout page for a seamless experience.<br><br><strong>Lightbox</strong>: Opens a secure popup window for customers to complete their payment without leaving the checkout page.<br><br><strong>Payment Page</strong>: Redirects customers to a dedicated payment page hosted by the payment provider.',
						'woo-postfinancecheckout'
					)
				),
				'id'  => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_INTEGRATION,
				'type' => 'select',
				'css' => 'min-width:300px;',
				'default' => WC_PostFinanceCheckout_Integration::POSTFINANCECHECKOUT_PAYMENTPAGE,
				'options' => array(
					WC_PostFinanceCheckout_Integration::POSTFINANCECHECKOUT_IFRAME => $this->format_display_string( esc_html__( 'iframe', 'woo-postfinancecheckout' ) ),
					WC_PostFinanceCheckout_Integration::POSTFINANCECHECKOUT_LIGHTBOX  => $this->format_display_string( esc_html__( 'lightbox', 'woo-postfinancecheckout' ) ),
					WC_PostFinanceCheckout_Integration::POSTFINANCECHECKOUT_PAYMENTPAGE => $this->format_display_string( esc_html__( 'payment page', 'woo-postfinancecheckout' ) ),
				),
			),

			array(
				'type' => 'sectionend',
				'id' => 'integration_options',
			),

			array(
				'title' => esc_html__( 'Privacy Options', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'privacy_options',
			),

			array(
				'title' => esc_html__( 'GDPR Mode', 'woo-postfinancecheckout' ),
				'desc' => esc_html__( 'When enabled: Customer data will not be shared with the postfinancecheckout platform when fetching available payment methods. Consequently, the shop may display payment methods that the customer cannot select as they are not available for that customer in the postfinancecheckout platform.', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_GDPR_MODE,
				'type' => 'checkbox',
				'default' => 'no',
				'css' => 'min-width:300px;',
			),

			array(
				'type' => 'sectionend',
				'id' => 'privacy_options',
			),

			array(
				'title' => esc_html__( 'Line Items Options', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'line_items_options',
			),

			array(
				'title' => esc_html__( 'Enforce Consistency', 'woo-postfinancecheckout' ),
				'desc' => esc_html__( 'Enable this setting to require that the sum of all line items matches the order total value.', 'woo-postfinancecheckout' ),
				'desc_tip' => esc_html__(
					"WooCommerce calculates taxes at the line-item level, which may result in minor discrepancies (typically a few cents) between the order's total tax and the displayed price. This occurs due to rounding differences during individual line-item calculations.\n\nIf the \"Enforce consistency\" setting is enabled, the portal will automatically reject orders with such discrepancies. To avoid payment processing issues, we recommend disabling this setting unless strict tax total validation is required.",
					'woo-postfinancecheckout'
				),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_ENFORCE_CONSISTENCY,
				'type' => 'checkbox',
				'default' => 'yes',
				'css' => 'min-width:300px;',
			),

			array(
				'type' => 'sectionend',
				'id' => 'line_items_options',
			),

			array(
				'title' => esc_html__( 'Reference Options', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'reference_options',
			),

			array(
				'title' => esc_html__( 'Order Reference Type', 'woo-postfinancecheckout' ),
				'desc_tip' => esc_html__(
					'Choose how orders are uniquely identified when sent to the portal. This reference ensures orders can be tracked and reconciled between systems. We recommend to use Order ID unless your workflow requires custom identifiers.',
					'woo-postfinancecheckout'
				),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_ORDER_REFERENCE,
				'type' => 'select',
				'css' => 'min-width:300px;',
				'default' => WC_PostFinanceCheckout_Order_Reference::POSTFINANCECHECKOUT_ORDER_ID,
				'options' => array(
					WC_PostFinanceCheckout_Order_Reference::POSTFINANCECHECKOUT_ORDER_ID => $this->format_display_string( esc_html__( 'order_id', 'woo-postfinancecheckout' ) ),
					WC_PostFinanceCheckout_Order_Reference::POSTFINANCECHECKOUT_ORDER_NUMBER  => $this->format_display_string( esc_html__( 'order_number', 'woo-postfinancecheckout' ) ),
				),
			),

			array(
				'type' => 'sectionend',
				'id' => 'reference_options',
			),

			array(
				'title' => esc_html__( 'Virtual Order Status Options', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'order_status_options',
			),

			array(
				'title' => esc_html__( 'Change Virtual Order Status On Completion', 'woo-postfinancecheckout' ),
				'desc' => esc_html__( 'Enable this setting to automatically set order\'s status to "Completed" when they consist entirely out of virtual products and order\'s total is 0.', 'woo-postfinancecheckout' ),
				'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_CHANGE_ORDER_STATUS,
				'type' => 'checkbox',
				'default' => 'yes',
				'css' => 'min-width:300px;',
			),

			array(
				'type' => 'sectionend',
				'id' => 'order_status_options',
			),
		);

		return apply_filters( 'postfinancecheckout_settings', $settings );
	}

	/**
	 * Returns the configuration for the Order Status section.
	 *
	 * @return array
	 */
	public function get_order_status_settings() {
		$settings = array();
		$is_custom_status_mapping_enabled = WC_PostFinanceCheckout_Helper::is_custom_status_mapping_enabled();

		$settings[] = array(
			'title' => esc_html__( 'Order Status Settings', 'woo-postfinancecheckout' ),
			'type' => 'title',
			'id' => 'order_status_mapping_options',
			'desc' => esc_html__( 'Control how WooCommerce order statuses are mapped to PostFinanceCheckout transaction states.', 'woo-postfinancecheckout' ),
		);

		$settings[] = array(
			'title' => esc_html__( 'Enable Custom Status Mapping', 'woo-postfinancecheckout' ),
			'desc' => esc_html__( 'If enabled, custom statuses (such as Manual Decision) will be used instead of the default WooCommerce statuses.', 'woo-postfinancecheckout' ),
			'id' => WooCommerce_PostFinanceCheckout::POSTFINANCECHECKOUT_CK_ENABLE_CUSTOM_STATUS_MAPPING,
			'type' => 'checkbox',
			'default' => 'no',
			'css' => 'min-width:300px;',
		);

		if ( $is_custom_status_mapping_enabled ) {
			$settings[] = array(
				'title' => esc_html__( 'Status Mappings', 'woo-postfinancecheckout' ),
				'type' => 'title',
				'id' => 'order_status_mappings',
				'desc' => esc_html__( 'Choose which WooCommerce order status should be used for each PostFinanceCheckout transaction status.', 'woo-postfinancecheckout' ),
			);

			$settings[] = array(
				'title' => '',
				'type' => 'title',
				'id' => 'order_status_mappings_header',
				'desc'  => sprintf(
					'<div class="postfinancecheckout-status-mapping-header">
						<span class="postfinancecheckout-status-mapping-col-left">%s</span>
						<span class="postfinancecheckout-status-mapping-col-right">%s</span>
					</div>',
					esc_html__( 'PostFinanceCheckout payment status', 'woo-postfinancecheckout' ),
					esc_html__( 'WooCommerce Order Status', 'woo-postfinancecheckout' )
				),
			);

			$woocommerce_statuses = apply_filters( 'postfinancecheckout_woocommerce_statuses', array() );
			$postfinancecheckout_statuses = apply_filters( 'postfinancecheckout_order_statuses', array() );
			$default_mappings = apply_filters( 'postfinancecheckout_default_order_status_mappings', array() );

			foreach ( $postfinancecheckout_statuses as $status_key => $status_label ) {
				$default_mapped_status = isset( $default_mappings[ $status_key ] ) ? $default_mappings[ $status_key ] : '';
				$sanitized_status_label = sanitize_text_field( $status_label );

				$settings[] = array(
					'title' => esc_html( $sanitized_status_label ),
					'id' => WC_PostFinanceCheckout_Order_Status_Adapter::POSTFINANCECHECKOUT_ORDER_STATUS_MAPPING_PREFIX . $status_key,
					'type' => 'select',
					'options' => array_map(
						function ( $status ) {
							return esc_html( sanitize_text_field( $status ) );
						},
						$woocommerce_statuses
					),
					'default' => esc_html( sanitize_text_field( $default_mapped_status ) ), // phpcs:ignore
					'desc' => sprintf(
						/* translators: %s: replaces string */
						__( 'Set a custom WooCommerce order status to be applied automatically when a transaction is in the %s state.', 'woo-postfinancecheckout' ),
						strtolower( $sanitized_status_label )
					),
				);
			}
			$settings[] = array(
				'type' => 'sectionend',
				'id' => 'order_status_mappings',
			);
		}

		$settings[] = array(
			'type' => 'sectionend',
			'id' => 'order_status_mapping_options',
		);

		return apply_filters( 'postfinancecheckout_custom_order_statuses_settings', $settings );
	}

	/**
	 * Output order statuses section.
	 */
	public function get_order_statuses() {
		$is_custom_status_mapping_enabled = WC_PostFinanceCheckout_Helper::is_custom_status_mapping_enabled();

		if ( ! $is_custom_status_mapping_enabled ) {
			return array();
		}

		$settings = array(
			array( 'type' => 'postfinancecheckout_order_statuses_table' ),
			array(
				'type' => 'sectionend',
				'id'   => 'order_statuses_section',
			),
		);

		return apply_filters( 'postfinancecheckout_custom_order_statuses', $settings );
	}

	/**
	 * Output order statuses section.
	 */
	public function order_statuses_table() {
		// Extendable columns to show on the order statuses screen.
		$order_statuses_columns = apply_filters(
			'postfinancecheckout_order_statuses_columns',
			array(
				'postfinancecheckout-order-status-key' => __( 'Status key', 'woo-postfinancecheckout' ),
				'postfinancecheckout-order-status-label' => __( 'Label', 'woo-postfinancecheckout' ),
				'postfinancecheckout-order-status-type' => __( 'Type', 'woo-postfinancecheckout' ),
			)
		);

		require_once WC_POSTFINANCECHECKOUT_ABSPATH . '/views/admin-settings/html-admin-page-order-statuses.php';
	}

	/**
	 * Format Display String
	 *
	 * @param string $display_string display string.
	 * @return string
	 */
	private function format_display_string( $display_string ) {
		return ucwords( str_replace( '_', ' ', $display_string ) );
	}

	/**
	 * Enqueue scripts.
	 */
	public function enqueue_scripts() {
		global $current_section;

		$version = WC_POSTFINANCECHECKOUT_REQUIRED_WC_MAXIMUM_VERSION;

		if ( ! WC_PostFinanceCheckout_Helper::is_custom_status_mapping_enabled() ) {
			return;
		}

		// Register scripts.
		wp_register_script(
			'postfinancecheckout-order-statuses',
			WooCommerce_PostFinanceCheckout::instance()->plugin_url() . '/assets/js/admin/order-statuses.js',
			array(
				'jquery',
				'wp-util',
				'underscore',
				'backbone',
				'wc-backbone-modal',
			),
			$version,
			array( 'in_footer' => false )
		);
		wp_enqueue_script( 'postfinancecheckout-order-statuses' );

		$localized_object = array(
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'statuses' => WC_PostFinanceCheckout_Helper::instance()->get_woocommerce_order_statuses_json(),
			'default_order_status' => array(
				'key' => '',
				'label' => '',
				'type' => '',
			),
			'postfinancecheckout_order_statuses_nonce' => wp_create_nonce( 'postfinancecheckout_order_statuses_nonce' ),
			'strings' => array(
				'custom_order_status_prefix' => WC_PostFinanceCheckout_Order_Status_Adapter::POSTFINANCECHECKOUT_CUSTOM_ORDER_STATUS_PREFIX,
				'unload_confirmation_msg' => __( 'Your changed data will be lost if you leave this page without saving.', 'woo-postfinancecheckout' ),
				'save_failed' => __( 'Your changes were not saved. Please retry.', 'woo-postfinancecheckout' ),
				'delete_confirmation_msg' => __( 'Are you sure you want to delete this custom status?', 'woo-postfinancecheckout' ),
				'characters_remaining' => __( 'characters remaining', 'woo-postfinancecheckout' ),
			),
		);
		wp_localize_script(
			'postfinancecheckout-order-statuses',
			'postfinancecheckoutOrderStatusesLocalizeScript',
			$localized_object
		);
	}
}
