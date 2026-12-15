<?php
/**
 * Plugin Name: PostFinanceCheckout
 * Author: PostFinance Ltd
 * Text Domain: postfinancecheckout
 * Domain Path: /languages/
 *
 * PostFinanceCheckout
 * This plugin will add support for all PostFinanceCheckout payments methods and connect the PostFinanceCheckout servers to your WooCommerce webshop (https://www.postfinance.ch/en/business/products/payment-collection/online-shop.html).
 *
 * @category Class
 * @package  PostFinanceCheckout
 * @author   PostFinance Ltd (https://www.postfinance.ch/en/business/products/payment-collection/online-shop.html)
 * @license  http://www.apache.org/licenses/LICENSE-2.0 Apache Software License (ASL 2.0)
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="error notice notice-error">
	<p><strong><?php esc_html_e( 'postfinancecheckout is missing required database tables. Payment methods are not available until they are restored.', 'woo-postfinancecheckout' ); ?></strong></p>
	<p><?php esc_html_e( 'Missing tables:', 'woo-postfinancecheckout' ); ?> <code><?php echo esc_html( implode( ', ', $missing_tables ) ); ?></code></p>
	<p><?php esc_html_e( 'Check whether the tables exist under an older name (for example with a "wc_" prefix) and restore them from a backup or rename them. Contact support and include this message and the WooCommerce logs if you need help.', 'woo-postfinancecheckout' ); ?></p>
</div>
