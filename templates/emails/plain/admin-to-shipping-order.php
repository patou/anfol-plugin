<?php

defined('ABSPATH') || exit;

// En-tête
echo "========================================\n";
echo strtoupper($email_heading) . "\n";
echo "========================================\n\n";

// Livraison pour le client
printf("Livraison pour %s:\n\n", $order->get_formatted_billing_full_name());

// Liste des produits non virtuels à livrer
$items = $order->get_items();
$shipped_items = array();

foreach ($items as $item_id => $item) {
    $product = $item->get_product();
    if ($product && !$product->is_virtual()) {
        $shipped_items[] = array(
            'name' => $product->get_name(),
            'quantity' => $item->get_quantity(),
        );
    }
}

if (!empty($shipped_items)) {
    echo "Produits à livrer:\n";
    echo "------------------\n";
    foreach ($shipped_items as $item) {
        echo "- " . $item['name'] . " x " . $item['quantity'] . "\n";
    }
    echo "\n";
} else {
    echo "Aucun produit à livrer.\n\n";
}

// Note du client
$customer_note = $order->get_customer_note();
if (!empty($customer_note)) {
    echo "Note du client : " . $customer_note . "\n\n";
}

// Adresse de livraison (ou facturation si pas d'adresse de livraison)
if ($order->get_shipping_address_1() || $order->get_shipping_city() || $order->get_shipping_postcode()) {
    $shipping_address = $order->get_formatted_shipping_address();
} else {
    $shipping_address = $order->get_formatted_billing_address();
}
if ($shipping_address) {
    echo "Adresse de livraison :\n";
    echo "----------------------\n";
    // On retire les balises HTML de l'adresse formatée
    echo wp_strip_all_tags($shipping_address) . "\n\n";
} else {
    echo "Aucune adresse de livraison spécifiée.\n\n";
}

// Lien d'action admin (texte brut)
$order_id = $order->get_id();
$admin_url = add_query_arg(
    array(
        'action' => 'anfol_mark_order_complete',
        'order_id' => $order_id,
        '_wpnonce' => wp_create_nonce('anfol_mark_order_complete_' . $order_id),
    ),
    admin_url('admin-ajax.php')
);
echo "Une fois la commande expédiée, marquez la commande comme Terminée :\n";
echo $admin_url . "\n\n";

// Contenu additionnel
if ($additional_content) {
    echo "----------------------------------------\n";
    echo wp_strip_all_tags(wptexturize($additional_content)) . "\n\n";
}

// Pied de page
echo "========================================\n";
echo wp_strip_all_tags(apply_filters('woocommerce_email_footer_text', get_option('woocommerce_email_footer_text'))) . "\n";