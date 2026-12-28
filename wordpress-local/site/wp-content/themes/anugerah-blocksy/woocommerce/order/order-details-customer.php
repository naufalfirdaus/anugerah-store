<?php
/**
 * Rincian pesanan: hanya alamat pengiriman (menggantikan templat WooCommerce yang juga memuat alamat penagihan).
 * Pesanan lama tanpa alamat pengiriman memakai alamat penagihan.
 *
 * @version 8.7.0
 */
if (!defined('ABSPATH')) exit;

$ak_alamat = $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address();
$ak_telp = $order->get_shipping_phone() ?: $order->get_billing_phone();
?>
<section class="woocommerce-customer-details">
	<h2 class="woocommerce-column__title">Alamat pengiriman</h2>
	<address>
		<?php echo wp_kses_post($ak_alamat ?: '-'); ?>
		<?php if ($ak_telp) : ?><p class="woocommerce-customer-details--phone"><?php echo esc_html($ak_telp); ?></p><?php endif; ?>
	</address>
	<?php do_action('woocommerce_order_details_after_customer_details', $order); ?>
</section>
