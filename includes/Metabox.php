<?php
/**
 * Our abstract Metabox class which is extended by the View class.
 *
 * This abstract class provides the base functionality for creating and
 * managing metaboxes in WordPress admin. It handles registration and
 * rendering of metaboxes for various object types (posts, pages, orders, etc.)
 *
 * @package    MetaViewer
 * @since      1.0.0
 * @author     Universal Yums
 * @license    GPL-3.0+
 */
namespace MetaViewer;

/**
 * Abstract Metabox Class
 *
 * Provides a base implementation for all metaboxes in the plugin.
 *
 * @since 1.0.0
 */
abstract class Metabox {

	/**
	 * Array of object types for which this metabox will register.
	 *
	 * Contains post types, HPOS order types, or other object types where
	 * the metabox should be displayed.
	 *
	 * @since  1.0.0
	 * @access protected
	 * @var    array $object_types Object types for metabox registration.
	 */
	protected $object_types = array();

	/**
	 * Metabox ID.
	 *
	 * Unique identifier for the metabox.
	 *
	 * @since  1.0.0
	 * @access public
	 * @var    string $id Metabox identifier.
	 */
	public $id = '';

	/**
	 * Metabox title.
	 *
	 * The title displayed in the metabox header.
	 *
	 * @since  1.0.0
	 * @access public
	 * @var    string $title Metabox display title.
	 */
	public $title = '';

	/**
	 * Context of the metabox.
	 *
	 * Determines where the metabox appears on the page (normal, side, advanced).
	 *
	 * @since  1.0.0
	 * @access public
	 * @var    string $context Metabox context.
	 */
	public $context = 'normal';

	/**
	 * Priority of the metabox.
	 *
	 * Determines the order of the metabox within its context (high, core, default, low).
	 *
	 * @since  1.0.0
	 * @access public
	 * @var    string $priority Metabox priority.
	 */
	public $priority = 'default';

	/**
	 * Initialize the metabox.
	 *
	 * Sets up the metabox properties and registers the WordPress hook
	 * to add the metabox to the appropriate screens.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  string $id           Metabox ID.
	 * @param  string $title        Metabox title.
	 * @param  array  $object_types Array of post types and object types where the metabox will be displayed.
	 * @param  string $context      Metabox context (normal, side, advanced).
	 * @param  string $priority     Metabox priority (high, core, default, low).
	 * @return void
	 */
	public function init( string $id, string $title, array $object_types, string $context = 'normal', string $priority = 'default' ) {
		$this->object_types = $object_types;
		$this->id           = $id;
		$this->title        = $title;
		$this->context      = $context;
		$this->priority     = $priority;

		add_action( 'add_meta_boxes', array( $this, 'register_metabox' ), 10, 1 );
	}

	/**
	 * Add meta box.
	 *
	 * Calls WordPress's add_meta_box function to register the metabox
	 * for a specific object type.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  string $object_type The post type or object type.
	 * @return void
	 */
	public function add_meta_box( string $object_type ) {
		add_meta_box( $this->id, $this->title, array( $this, 'render' ), $object_type, $this->context, $this->priority );
	}

	/**
	 * Register a metabox.
	 *
	 * Callback for the 'add_meta_boxes' action. Checks if the current object type
	 * is in our list of types to display for, and adds the metabox if it is.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  string                              $object_type The object type.
	 * @param  \WP_Post|\WC_Order|\WC_Subscription $object      The post object, or order/subscription if HPOS screen.
	 * @return void
	 */
	public function register_metabox( $object_type ) {
		if ( ! in_array( $object_type, $this->object_types, true ) ) {
			return;
		}

		$this->add_meta_box( $object_type );
	}

	/**
	 * Render metabox.
	 *
	 * Abstract method to be implemented by child classes. Handles the actual
	 * output of the metabox content.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  \WP_Post|\WC_Order|\WC_Subscription $object The post object, or order/subscription if HPOS screen.
	 * @return void
	 */
	public function render( $object ) {
	}

	/**
	 * Find the object type, whether it's a post, order or subscription. HPOS compatible.
	 *
	 * Determines the object type based on the class of the object passed.
	 * Works with both traditional post types and HPOS (High-Performance Order Storage) objects.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  \WP_Post|\WC_Order|\WC_Subscription $object The post object, or order/subscription if HPOS screen.
	 * @return string The type of the object.
	 */
	public function get_type( $object ) {
		$type = $object instanceof \WP_Post ? $object->post_type : $object->get_type();
		return $type;
	}
}
