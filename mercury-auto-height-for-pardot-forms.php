<?php
/**
 * Plugin Name:       Mercury – Auto Height for Pardot Forms
 * Description:       Automatically adjusts the height of embedded Marketing Cloud Account Engagement (Pardot) iframe forms, eliminating scrollbars and clipped content.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Pragma Softwares
 * Author URI:        https://www.pragmasoftwares.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mercury-auto-height-for-pardot-forms
 *
 * @package Pragma_Mercury_Pardot_Auto_Height
 */

namespace Pragma\Mercury;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PRAGMA_MERCURY_VERSION', '1.0.1' );
define( 'PRAGMA_MERCURY_FILE', __FILE__ );
define( 'PRAGMA_MERCURY_DIR', plugin_dir_path( __FILE__ ) );
define( 'PRAGMA_MERCURY_URL', plugin_dir_url( __FILE__ ) );

require_once PRAGMA_MERCURY_DIR . 'includes/class-settings.php';
require_once PRAGMA_MERCURY_DIR . 'includes/class-frontend.php';

Settings::init();
Frontend::init();
