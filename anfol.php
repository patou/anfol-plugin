<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://github.com/patou
 * @since             1.0.0
 * @package           Anfol
 *
 * @wordpress-plugin
 * Plugin Name:       Anfol
 * Plugin URI:        https://github.com/patou/anfol-plugin
 * GitHub Plugin URI: https://github.com/patou/anfol-plugin
 * Primary Branch:    main
 * Description:       Plugin wordpress pour la gestion de l'association de l'ANFOL.
 * Version:           1.0.0
 * Author:            Patrice de Saint Steban
 * Author URI:        https://github.com/patou
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       anfol
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'ANFOL_VERSION', '1.0.0' );
define( 'ANFOL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-anfol-activator.php
 */
function activate_anfol() {
	require_once ANFOL_PLUGIN_DIR . 'includes/class-anfol-activator.php';
	Anfol_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-anfol-deactivator.php
 */
function deactivate_anfol() {
	require_once ANFOL_PLUGIN_DIR . 'includes/class-anfol-deactivator.php';
	Anfol_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_anfol' );
register_deactivation_hook( __FILE__, 'deactivate_anfol' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require ANFOL_PLUGIN_DIR . 'includes/class-anfol.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_anfol() {

	$plugin = new Anfol();
	$plugin->run();

}
run_anfol();
