<?php

/**
 * Action « Envoyer un email de notification » avec remplacement des balises.
 *
 * Reprend le bloc de MailPoet Premium (même clé, même formulaire) et remplace, dans
 * le sujet et le texte, les balises par les données de la commande WooCommerce :
 *
 * - {order_number}    numéro de commande
 * - {customer_name}   prénom et nom de facturation
 * - {order_total}     total de la commande (« 45,00 € »)
 * - {order_admin_url} lien vers la commande dans l'administration
 *
 * Ce fichier n'est chargé que si MailPoet est présent : il implémente une interface
 * de MailPoet.
 *
 * @link       https://github.com/patou
 * @since      1.0.0
 *
 * @package    Anfol
 * @subpackage Anfol/includes
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! class_exists( 'Anfol_MailPoet_Notification_Action' ) ) :

	/**
	 * Remplace l'action de notification de MailPoet Premium.
	 *
	 * @package    Anfol
	 * @subpackage Anfol/includes
	 */
	class Anfol_MailPoet_Notification_Action implements \MailPoet\Automation\Engine\Integration\Action {

		/**
		 * Clé du bloc remplacé.
		 */
		const KEY = 'mailpoet:notification-email';

		/**
		 * {@inheritDoc}
		 */
		public function getKey(): string {
			return self::KEY;
		}

		/**
		 * {@inheritDoc}
		 */
		public function getName(): string {
			return __( 'Send notification email', 'mailpoet-premium' );
		}

		/**
		 * Même formulaire que le bloc d'origine, pour que l'éditeur MailPoet ne voie aucune différence.
		 *
		 * {@inheritDoc}
		 */
		public function getArgsSchema(): \MailPoet\Validator\Schema\ObjectSchema {
			$settings = \MailPoet\DI\ContainerWrapper::getInstance()->get( \MailPoet\Settings\SettingsController::class );

			return \MailPoet\Validator\Builder::object(
				array(
					'emails'         => \MailPoet\Validator\Builder::array( \MailPoet\Validator\Builder::string()->formatEmail()->required() )->maxItems( 5 )->required(),
					'subject'        => \MailPoet\Validator\Builder::string()->required()->minLength( 1 )->default( __( 'MailPoet Automation Notification', 'mailpoet-premium' ) ),
					'sender_name'    => \MailPoet\Validator\Builder::string()->required()->minLength( 1 )->default( (string) $settings->get( 'sender.name' ) ),
					'sender_address' => \MailPoet\Validator\Builder::string()->required()->minLength( 1 )->formatEmail()->default( (string) $settings->get( 'sender.address' ) ),
					'email_text'     => \MailPoet\Validator\Builder::string()->required()->minLength( 1 ),
				)
			);
		}

		/**
		 * {@inheritDoc}
		 */
		public function getSubjectKeys(): array {
			// Comme le bloc d'origine : aucune donnée obligatoire, la commande est lue si elle est là.
			return array();
		}

		/**
		 * {@inheritDoc}
		 */
		public function validate( \MailPoet\Automation\Engine\Data\StepValidationArgs $args ): void {
		}

		/**
		 * {@inheritDoc}
		 */
		public function onDuplicate( \MailPoet\Automation\Engine\Data\Step $step ): \MailPoet\Automation\Engine\Data\Step {
			return $step;
		}

		/**
		 * Envoie la notification en remplaçant les balises.
		 *
		 * {@inheritDoc}
		 */
		public function run( \MailPoet\Automation\Engine\Data\StepRunArgs $args, \MailPoet\Automation\Engine\Control\StepRunController $controller ): void {
			$step_args = $args->getStep()->getArgs();
			$order     = self::get_order( $args );

			$subject = self::replace_tags( (string) ( $step_args['subject'] ?? '' ), $order );
			$text    = self::replace_tags( (string) ( $step_args['email_text'] ?? '' ), $order );

			// Le texte du bloc est du texte brut : sans <br>, la partie HTML du mail perd les retours à la ligne.
			$html = nl2br( $text );

			$container              = \MailPoet\DI\ContainerWrapper::getInstance();
			$subscribers_repository = $container->get( \MailPoet\Subscribers\SubscribersRepository::class );
			$sender                 = empty( $step_args['sender_address'] ) ? null : array(
				'name'    => $step_args['sender_name'] ?? '',
				'address' => $step_args['sender_address'],
			);
			$mailer = $container->get( \MailPoet\Mailer\MailerFactory::class )->buildMailer( null, $sender );

			foreach ( (array) ( $step_args['emails'] ?? array() ) as $email ) {
				$subscriber = $subscribers_repository->findOneBy( array( 'email' => $email ) );

				$response = $mailer->send(
					array(
						'subject' => $subject,
						'body'    => array(
							'html' => $html,
							'text' => $text,
						),
					),
					array( 'email' => $email ),
					array(
						'meta' => array(
							'email_type'        => \MailPoet\Entities\NewsletterEntity::TYPE_AUTOMATION_NOTIFICATION,
							// Le service d'envoi refuse un message dont ces deux champs manquent.
							'subscriber_status' => $subscriber ? $subscriber->getStatus() : 'unknown',
							'subscriber_source' => $subscriber ? ( $subscriber->getSource() ?: 'unknown' ) : 'unknown',
						),
					)
				);

				if ( empty( $response['response'] ) ) {
					$error = $response['error'] ?? null;

					if ( $error instanceof \MailPoet\Mailer\MailerError ) {
						// MailerError n'a pas de __toString : on lit son message (et les erreurs par destinataire).
						$error_message = $error->getMessageWithFailedSubscribers();
						if ( '' === $error_message ) {
							$error_message = sprintf( 'opération %s, niveau %s, sans message', $error->getOperation(), $error->getLevel() );
						}
					} else {
						$error_message = is_scalar( $error ) ? (string) $error : '';
					}

					throw new \MailPoet\Automation\Engine\Exceptions\RuntimeException(
						sprintf( 'Échec de l’envoi de la notification : %s', $error_message )
					);
				}
			}
		}

		/**
		 * Commande WooCommerce du passage d'automatisation.
		 *
		 * Le passage garde ses données (dont order_id) pendant tout le délai, la commande
		 * est rechargée au moment de l'envoi.
		 *
		 * @param \MailPoet\Automation\Engine\Data\StepRunArgs $args Données du passage.
		 * @return WC_Order|null
		 */
		private static function get_order( $args ) {
			foreach ( $args->getAutomationRun()->getSubjects() as $subject ) {
				if ( 'woocommerce:order' !== $subject->getKey() ) {
					continue;
				}

				$order_id = $subject->getArgs()['order_id'] ?? null;
				if ( ! is_numeric( $order_id ) ) {
					continue;
				}

				$order = wc_get_order( (int) $order_id );
				if ( $order instanceof WC_Order ) {
					return $order;
				}
			}

			return null;
		}

		/**
		 * Remplace les balises du texte. Sans commande, le texte est laissé tel quel.
		 *
		 * @param string        $text  Sujet ou texte de l'e-mail.
		 * @param WC_Order|null $order Commande du passage.
		 * @return string
		 */
		private static function replace_tags( $text, $order ) {
			if ( ! $order instanceof WC_Order ) {
				return $text;
			}

			return strtr(
				$text,
				array(
					'{order_number}'    => $order->get_order_number(),
					'{customer_name}'   => trim( $order->get_formatted_billing_full_name() ),
					'{order_total}'     => wp_strip_all_tags( $order->get_formatted_order_total() ),
					'{order_admin_url}' => $order->get_edit_order_url(),
				)
			);
		}
	}

endif;
