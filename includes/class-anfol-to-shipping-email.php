<?php

include_once dirname( WC_PLUGIN_FILE ) . '/includes/emails/class-wc-email.php';
if ( ! class_exists( 'WC_Email_Commande_ToShipping' ) ) :
    class WC_Email_Commande_ToShipping extends WC_Email {

        public function __construct() {
            $this->id = 'to_shipping';
            $this->title = __( 'Commande à expédier', 'woocommerce' );
            $this->recipient = $this->get_option( 'recipient', get_option( 'admin_email', 'livraison@anfol.org' ) );
            $this->description = __( 'Cet email est envoyé lorsqu\'une commande WooCommerce passe au statut "A livrer".', 'woocommerce' );
            $this->template_html  = 'emails/admin-new-order.php';
			$this->template_plain = 'emails/plain/admin-new-order.php';
            
            $this->template_html  = 'emails/admin-to-shipping-order.php';
			$this->template_plain = 'emails/plain/admin-to-shipping-order.php';
            $this->template_base = ANFOL_PLUGIN_DIR . 'templates/';
            
			$this->placeholders   = array(
				'{order_date}'   => '',
				'{order_number}' => '',
            );

            add_action('woocommerce_order_status_processing_to_to-shipping', array( $this,'trigger') );

            WC_Email::__construct();
        }

        function trigger( $order_id, $order = null ) {
            $this->setup_locale();

            if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
				$order = wc_get_order( $order_id );
			}

			if ( is_a( $order, 'WC_Order' ) ) {
				$this->object                         = $order;
				$this->placeholders['{order_date}']   = wc_format_datetime( $this->object->get_date_created() );
				$this->placeholders['{order_number}'] = $this->object->get_order_number();
			}

            if ($this->is_enabled() && $this->get_recipient()) {
                $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
            }

            $this->restore_locale();
        }

        public function get_default_subject() {
            return __( '[{site_title}]: Commande à livrer #{order_number}', 'woocommerce' );
        }

        /**
         * Get email heading.
         *
         * @since  3.1.0
         * @return string
         */
        public function get_default_heading() {
            return __( 'Commande à livrer: #{order_number}', 'woocommerce' );
        }

        public function init_form_fields()
        {
            /* translators: %s: list of placeholders */
            $placeholder_text = sprintf(__('Available placeholders: %s', 'woocommerce'), '<code>' . implode('</code>, <code>', array_keys($this->placeholders)) . '</code>');
            $this->form_fields = array(
                'enabled' => array(
                    'title' => __('Enable/Disable', 'woocommerce'),
                    'type' => 'checkbox',
                    'label' => __('Enable this email notification', 'woocommerce'),
                    'default' => 'yes',
                ),
                'recipient' => array(
                    'title' => __('Recipient(s)', 'woocommerce'),
                    'type' => 'text',
                    /* translators: %s: WP admin email */
                    'description' => sprintf(__('Enter recipients (comma separated) for this email. Defaults to %s.', 'woocommerce'), '<code>' . esc_attr(get_option('admin_email')) . '</code>'),
                    'placeholder' => '',
                    'default' => '',
                    'desc_tip' => true,
                ),
                'subject' => array(
                    'title' => __('Subject', 'woocommerce'),
                    'type' => 'text',
                    'desc_tip' => true,
                    'description' => $placeholder_text,
                    'placeholder' => $this->get_default_subject(),
                    'default' => '',
                ),
                'heading' => array(
                    'title' => __('Email heading', 'woocommerce'),
                    'type' => 'text',
                    'desc_tip' => true,
                    'description' => $placeholder_text,
                    'placeholder' => $this->get_default_heading(),
                    'default' => '',
                ),
                'additional_content' => array(
                    'title' => __('Additional content', 'woocommerce'),
                    'description' => __('Text to appear below the main email content.', 'woocommerce') . ' ' . $placeholder_text,
                    'css' => 'width:400px; height: 75px;',
                    'placeholder' => __('N/A', 'woocommerce'),
                    'type' => 'textarea',
                    'default' => $this->get_default_additional_content(),
                    'desc_tip' => true,
                ),
                'email_type' => array(
                    'title' => __('Email type', 'woocommerce'),
                    'type' => 'select',
                    'description' => __('Choose which format of email to send.', 'woocommerce'),
                    'default' => 'html',
                    'class' => 'email_type wc-enhanced-select',
                    'options' => $this->get_email_type_options(),
                    'desc_tip' => true,
                ),
            );
        }

        /**
         * Returns the email HTML content.
         *
         * @since 1.7.0
         *
         * @return string HTML
         */
        public function get_content_html()
        {

            $args = array('plain_text' => false);

            ob_start();

            wc_get_template($this->template_html, array_merge($args, $this->get_template_args($args)), '', $this->template_base);

            return ob_get_clean();
        }


        /**
         * Returns the email plain text content.
         *
         * @since 1.7.0
         *
         * @return string plain text
         */
        public function get_content_plain()
        {

            $args = array('plain_text' => true);

            ob_start();

            wc_get_template($this->template_html, array_merge($args, $this->get_template_args($args)), '', $this->template_base);

            return ob_get_clean();
        }

        /**
         * Returns the arguments that should be passed to an email template.
         *
         * @since 1.12.0
         *
         * @param array<string, mixed> $args default args
         * @return array<string, mixed> associative array
         */
        protected function get_template_args($args = []): array
        {

            return [
                'order' => $this->object,
                'email_heading' => $this->get_heading(),
                'additional_content' => $this->get_additional_content(),
                'sent_to_admin' => true,
                'plain_text' => false,
                'email' => $this,
            ];
        }
    }

endif;