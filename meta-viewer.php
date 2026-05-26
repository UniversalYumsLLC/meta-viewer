<?php
/**
 * Plugin Name:       Meta Viewer
 * Plugin URI:        https://www.universalyums.com
 * Description:       Displays meta used for WooCommerce orders and subscriptions.
 * Version:           1.0.0
 * Author:            Universal Yums
 * Author URI:        https://www.universalyums.com
 * Text Domain:       meta-viewer
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * WC requires at least: 7.1
 * WC tested up to:   9.5
 * License:           GNU General Public License v3.0
 * License URI:       http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package    MetaViewer
 * @author     Universal Yums
 * @copyright  Universal Yums
 * @license    GPL-3.0+
 * @version    1.0.0
 */

defined( 'ABSPATH' ) || exit;

define( 'META_VIEWER_FILE', __FILE__ );
define( 'META_VIEWER_PATH', plugin_dir_path( __FILE__ ) );
define( 'META_VIEWER_URL', plugin_dir_url( __FILE__ ) );
define( 'META_VIEWER_VERSION', '1.0.0' );

require_once META_VIEWER_PATH . 'includes/Metabox.php';
require_once META_VIEWER_PATH . 'includes/View.php';

use MetaViewer\View;

/**
 * Main Plugin Class.
 * 
 * Initializes the plugin and provides a singleton instance.
 * 
 * @since 1.0.0
 */
class MetaViewer {
	/**
	 * Singleton instance.
	 *
	 * @since  1.0.0
	 * @access private
	 * @var    self|null $instance The single instance of this class.
	 */
	private static ?self $instance = null;

	/**
	 * Gets the main instance of the plugin.
	 *
	 * Ensures only one instance of the plugin is loaded or can be loaded.
	 *
	 * @since  1.0.0
	 * @access public
	 * @static
	 * @return self Main instance of the plugin.
	 */
	public static function instance(): self {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor - Initializes the plugin.
	 *
	 * Private constructor to prevent creating a new instance of the
	 * class via the `new` operator from outside of this class.
	 *
	 * @since  1.0.0
	 * @access private
	 * @return void
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks and dependencies.
	 *
	 * Sets up all actions and filters required for the plugin to function.
	 * Loads text domain and initializes the main View class.
	 *
	 * @since  1.0.0
	 * @access private
	 * @return void
	 */
	private function init_hooks(): void {
		load_plugin_textdomain( 'meta-viewer', false, plugin_basename( __DIR__ ) . '/languages' );
		new View();
	}
}

/**
 * Initialize the plugin on `plugins_loaded` action.
 *
 * This function is hooked into the 'plugins_loaded' action, which is fired
 * once WordPress has finished loading all plugins. It initializes the main
 * plugin class through its singleton instance method.
 *
 * @since  1.0.0
 * @access public
 * @return void
 */
function meta_viewer_init(): void {
	MetaViewer::instance();
}
add_action( 'plugins_loaded', 'meta_viewer_init' );

/**
 * Declare compatibility with WooCommerce HPOS (custom order tables).
 *
 * @since 1.0.0
 * @return void
 */
add_action(
	'before_woocommerce_init',
	function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
