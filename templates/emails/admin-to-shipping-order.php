<?php

defined('ABSPATH') || exit;

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action('woocommerce_email_header', $email_heading, $email); ?>

<?php /* translators: %s: Customer billing full name */ ?>
<p><?php printf(esc_html__('Livraison pour %s:', 'woocommerce'), $order->get_formatted_billing_full_name()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</p>
<?php

// Affiche un tableau des produits non virtuels
$items = $order->get_items();
$shipped_items = array();

foreach ($items as $item) {
    $product = $item->get_product();
    if ($product && !$product->is_virtual()) {
        $shipped_items[] = $item;
    }
}

if (!empty($shipped_items)) : ?>
    <table border="1" cellpadding="6" cellspacing="0" style="width:100%; border-collapse:collapse;">
        <thead>
            <tr>
                <th><?php echo esc_html__('Produit', 'woocommerce'); ?></th>
                <th><?php echo esc_html__('Quantité', 'woocommerce'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($shipped_items as $item) : ?>
                <tr>
                    <td>
                        <?php echo esc_html($item->get_name()); ?>
                        <?php wc_display_item_meta($item); ?>
                    </td>
                    <td><?php echo esc_html($item->get_quantity()); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php
else : ?>
    <p><?php esc_html_e('Aucun produit à livrer.', 'woocommerce'); ?></p>
<?php endif;

$customer_note = $order->get_customer_note();
if (!empty($customer_note)) {
    ?>
    <p><strong><?php esc_html_e('Note du client:', 'woocommerce'); ?></strong> <?php echo esc_html($customer_note); ?></p>
    <?php
}
// Affiche l'adresse de livraison, si pas d'adresse l'adresse de facturation
if ($order->get_shipping_address_1() || $order->get_shipping_city() || $order->get_shipping_postcode()) {
    $shipping_address = $order->get_formatted_shipping_address();
} else {
    $shipping_address = $order->get_formatted_billing_address();
}
if ($shipping_address) {
    ?>
    <p><strong><?php esc_html_e('Adresse de livraison:', 'woocommerce'); ?></strong></p>
    <p><?php echo wp_kses_post($shipping_address); ?></p>
    <?php
} else {
    ?>
    <p><?php esc_html_e('Aucune adresse de livraison spécifiée.', 'woocommerce'); ?></p>
    <?php
}

$order_id = $order->get_id();
$admin_url = add_query_arg(
    array(
        'action'   => 'anfol_mark_order_complete',
        'order_id' => $order_id,
        '_wpnonce' => wp_create_nonce('anfol_mark_order_complete_' . $order_id),
    ),
    admin_url('admin-ajax.php')
);
?>
<p><a href="<?php echo esc_url($order->get_edit_order_url()); ?>"><?php esc_html_e('Voir la commande', 'anfol-plugin'); ?></a></p>
<p style="text-align:center; margin:24px 0;">
    Une fois la commande expédiée, 
    <a href="<?php echo esc_url($admin_url); ?>" style="background:#2271b1;color:#fff;padding:12px 24px;text-decoration:none;border-radius:4px;display:inline-block;font-weight:bold;">
        <?php echo esc_html__('Marquer la commande comme Terminée', 'anfol-plugin'); ?>
    </a>
</p>
<?php


/**
 * Show user-defined additional content - this is set in each email's settings.
 */
if ($additional_content) {
    echo wp_kses_post(wpautop(wptexturize($additional_content)));
}

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action('woocommerce_email_footer', $email);
