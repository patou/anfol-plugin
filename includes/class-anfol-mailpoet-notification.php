<?php

/**
 * Remplacement des balises de l'e-mail de notification d'une automatisation MailPoet.
 *
 * Le bloc « Envoyer un email de notification » vient de MailPoet Premium : il envoie
 * le texte saisi tel quel, sans remplacer de balise (NotificationEmailAction::run()
 * construit le corps avec email_text brut). On remplace l'action enregistrée dans le
 * registre MailPoet juste avant l'exécution du bloc par la nôtre, qui remplace les
 * balises à partir de la commande WooCommerce du passage d'automatisation.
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

/**
 * Branche le remplacement de l'action de notification MailPoet.
 *
 * @package    Anfol
 * @subpackage Anfol/includes
 */
class Anfol_MailPoet_Notification {

	/**
	 * Clé du bloc « Envoyer un email de notification » (MailPoet Premium).
	 */
	const STEP_KEY = 'mailpoet:notification-email';

	/**
	 * Remplace l'action de notification avant que MailPoet n'exécute le bloc.
	 *
	 * Hook « mailpoet/automation/step » en priorité 1 : le StepHandler de MailPoet,
	 * qui cherche l'action dans le registre, tourne en priorité 10.
	 */
	public static function replace_action() {
		if ( ! class_exists( '\MailPoet\Automation\Engine\Registry' ) ) {
			return;
		}

		$registry = \MailPoet\DI\ContainerWrapper::getInstance()->get( \MailPoet\Automation\Engine\Registry::class );

		// Sans MailPoet Premium, le bloc n'existe pas : rien à remplacer.
		if ( ! $registry->getAction( self::STEP_KEY ) ) {
			return;
		}

		require_once plugin_dir_path( __FILE__ ) . 'class-anfol-mailpoet-notification-action.php';
		$action = new Anfol_MailPoet_Notification_Action();

		// Le registre n'expose pas de removeAction() : on réécrit ses deux tableaux privés.
		$replace = \Closure::bind(
			function ( $key, $action ) {
				$this->steps[ $key ]   = $action;
				$this->actions[ $key ] = $action;
			},
			$registry,
			\MailPoet\Automation\Engine\Registry::class
		);
		$replace( self::STEP_KEY, $action );

		// Si MailPoet renomme ses propriétés, le remplacement ne fait rien en silence.
		if ( ! ( $registry->getAction( self::STEP_KEY ) instanceof Anfol_MailPoet_Notification_Action ) ) {
			error_log( '[anfol] Remplacement de l\'action de notification MailPoet impossible.' );
		}
	}
}
