<?php
/**
 * Renders the meta data for orders, subscriptions and other post types.
 *
 * This class extends the abstract Metabox class to display metadata for
 * various WordPress objects including posts, pages, WooCommerce orders,
 * subscriptions, and products. It provides a UI to view all metadata
 * associated with these objects in a structured format.
 *
 * @package    MetaViewer
 * @since      1.0.0
 * @author     Universal Yums
 * @license    GPL-3.0+
 */

namespace MetaViewer;

use Automattic\WooCommerce\Utilities\OrderUtil;

/**
 * View Class
 *
 * Handles the display of metadata in the WordPress admin area.
 *
 * @since 1.0.0
 */
class View extends Metabox {

	/**
	 * Constructor.
	 * 
	 * Initializes the View class by setting up the supported object types
	 * and initializing the metabox configuration.
	 *
	 * @since  1.0.0
	 * @access public
	 * @return void
	 */
	public function __construct() {
		// Define the post or object types to display meta for.
		$types = array(
			'page',                                     // WordPress pages
			'post',                                     // WordPress posts
			'shop_order',                               // WooCommerce orders (traditional post type)
			'shop_subscription',                        // WooCommerce subscriptions (traditional post type)
			'shop_coupon',                              // WooCommerce coupons
			'aw_workflow',                              // AutomateWoo workflows
			'product',                                  // WooCommerce products
			'product_variation',                        // WooCommerce product variations
			'woocommerce_page_wc-orders',               // WooCommerce HPOS orders
			'woocommerce_page_wc-orders--shop_subscription', // WooCommerce HPOS subscriptions
		);

		$this->init(
			'meta_viewer',                              // Metabox ID
			'Meta Viewer',                              // Metabox title
			$types,                                     // Object types to display for
			'normal',                                   // Context (normal, advanced, side)
			'low'                                       // Priority (high, core, default, low)
		);

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue stylesheet on admin screens where the metabox renders.
	 *
	 * @since  1.0.0
	 * @access public
	 * @return void
	 */
	public function enqueue_assets(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}

		if ( ! in_array( $screen->id, $this->object_types, true ) && ! in_array( $screen->post_type, $this->object_types, true ) ) {
			return;
		}

		$asset_path = META_VIEWER_PATH . 'assets/css/meta-viewer.css';
		$version    = file_exists( $asset_path ) ? (string) filemtime( $asset_path ) : META_VIEWER_VERSION;

		wp_enqueue_style(
			'meta-viewer',
			META_VIEWER_URL . 'assets/css/meta-viewer.css',
			array(),
			$version
		);
	}

	/**
	 * Render our metabox.
	 *
	 * Displays the metadata in a structured table format. The method applies
	 * styling, fetches metadata appropriate for the object type, and displays
	 * it in a user-friendly format.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  \WP_Post|\WC_Order|\WC_Subscription $object The object whose metadata will be displayed.
	 * @return void
	 */
	public function render( $object ) {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( $object instanceof \WC_Subscription || $object instanceof \WC_Order ) {
			$meta = $this->get_order_meta( $object );
		} else {
			$meta = $this->get_post_metadata( $object );
		}

		echo '<table class="striped">';

		foreach ( $meta as $section => $data ) {
			echo '<tr><th colspan="2">' . esc_html( $section ) . '</th></tr>';

			ksort( $data );

			foreach ( $data as $key => $value ) {
				echo $this->render_row( $key, $value ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in render_row().
			}
		}

		echo '</table>';
	}

	/**
	 * Build the HTML for a single row in the table, or multiple rows if the value is an array or object.
	 *
	 * Handles both simple values and complex data structures. If the value is an array or object,
	 * it will generate multiple rows, one for each item in the array/object.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  string $key   The metadata key name.
	 * @param  mixed  $value The metadata value, which could be a simple scalar or complex structure.
	 * @return string        The HTML for the table row(s).
	 */
	public function render_row( $key, $value ) {
		// Unserialize stringified arrays/objects coming from raw meta tables so they render readably.
		if ( is_string( $value ) ) {
			$value = $this->unserialize_value( $value );
		}

		// If value is empty, we still want to know that info, so just render the row regardless of type.
		// Also if it's not an array or object, we can just render it.
		if ( ! $value || ( ! is_array( $value ) && ! is_object( $value ) ) ) {
			return $this->get_row_html( $key, $value );
		}

		$row = '';

		foreach ( $value as $sub_value ) {
			$row .= $this->get_row_html( $key, $sub_value );
		}

		return $row;
	}

	/**
	 * Unserialize a stored string without running code from the classes inside it.
	 *
	 * Only stdClass objects are created. Any other object decodes to __PHP_Incomplete_Class,
	 * which still shows its class name and properties.
	 *
	 * @since  1.1.0
	 * @access private
	 *
	 * @param  string $value The stored string.
	 * @return mixed         The decoded value, or the original string if it is not valid serialized data.
	 */
	private function unserialize_value( string $value ) {
		if ( ! is_serialized( $value ) ) {
			return $value;
		}

		$value = trim( $value );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged, Generic.PHP.NoSilencedErrors.Forbidden -- Decodes stored meta for display, with classes restricted.
		$decoded = @unserialize( $value, array( 'allowed_classes' => array( 'stdClass' ) ) );

		return false === $decoded && 'b:0;' !== $value ? $value : $decoded;
	}

	/**
	 * Get the HTML for a single row in the table.
	 *
	 * Generates the HTML markup for a key-value pair in the metadata table.
	 * Uses var_export to format the value in a readable way and escapes all output
	 * for security.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  string $key   The metadata key to display.
	 * @param  mixed  $value The metadata value to display.
	 * @return string        The HTML for a single table row.
	 */
	public function get_row_html( $key, $value ) {
		$value = var_export( $value, true );

		$row  = '<tr>';
		$row .= '<td class="key-column">' . esc_html( $key ) . '</td>';
		$row .= '<td class="value-column"><code>' . esc_html( $value ) . '</code></td>';
		$row .= '</tr>';

		return $row;
	}

	/**
	 * Get the metadata for the current post, for WP_Post type.
	 *
	 * Retrieves and structures metadata for standard WordPress post objects.
	 * Organizes the data into two main sections: Record Data (post table fields)
	 * and Other Data (postmeta table fields).
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @return array Structured array of post metadata organized by section.
	 */
	public function get_post_metadata( $object = null ) {
		if ( ! $object instanceof \WP_Post ) {
			global $post;
			$object = $post;
		}

		$meta = array(
			'Record Data' => array(),
			'Other Data'  => array(),
		);

		if ( ! $object instanceof \WP_Post ) {
			return $meta;
		}

		// Set record data, based on the post object (the row in the posts table).
		$meta['Record Data'] = array(
			'ID'                => $object->ID,
			'post_author'       => $object->post_author,
			'post_date'         => $object->post_date,
			'post_date_gmt'     => $object->post_date_gmt,
			'post_content'      => $object->post_content,
			'post_title'        => $object->post_title,
			'post_status'       => $object->post_status,
			'post_type'         => $object->post_type,
			'post_modified'     => $object->post_modified,
			'post_modified_gmt' => $object->post_modified_gmt,
			'post_parent'       => $object->post_parent,
		);

		// Set metadata, based on entries in the postmeta table.
		$meta['Other Data'] = get_post_meta( $object->ID );

		return $meta;
	}

	/**
	 * Get the metadata for the current order or subscription based on how HPOS tables are organized.
	 *
	 * Retrieves and structures metadata for WooCommerce order and subscription objects.
	 * Supports both traditional post-based storage and the newer HPOS (High-Performance Order Storage).
	 * Organizes data into sections: Record Data, Operational Data, Address Data, and Other Data.
	 *
	 * @since  1.0.0
	 * @access public
	 *
	 * @param  \WC_Order|\WC_Subscription|null $theorder The order or subscription object. Falls back to `$theorder` global.
	 * @return array Structured array of order/subscription metadata organized by section.
	 */
	public function get_order_meta( $theorder = null ) {
		if ( ! $theorder instanceof \WC_Order ) {
			/**
			 * @var \WC_Order $theorder
			 */
			global $theorder;
		}

		$meta = array(
			'Record Data'      => array(),
			'Operational Data' => array(),
			'Address Data'     => array(),
			'Other Data'       => array(),
		);

		// If order is not set for some reason, just return the empty meta.
		if ( ! $theorder instanceof \WC_Order ) {
			return $meta;
		}

		$status = $theorder->get_status();
		if ( ! str_contains( $status, 'wc-' ) ) {
			$status = 'wc-' . $status;
		}

		// Get all the HPOS meta records, we might want to reference for legacy purposes.
		$object_meta = $this->get_all_hpos_meta( $theorder );

		// Set record data, based on the post object (the row in the posts table).
		$meta['Record Data'] = array(
			'ID'              => $theorder->get_id(),
			'status'          => $status,
			'type'            => $theorder->get_type(),
			'customer_id'     => $theorder->get_customer_id(),
			'date_created'    => $theorder->get_date_created() ? $theorder->get_date_created()->date( 'Y-m-d H:i:s' ) : '',
			'date_updated'    => $theorder->get_date_modified() ? $theorder->get_date_modified()->date( 'Y-m-d H:i:s' ) : '',
			'parent_order_id' => $theorder->get_parent_id(),
			'customer_note'   => $theorder->get_customer_note(),
			'currency'        => $theorder->get_currency(),
			'ip_address'      => $theorder->get_customer_ip_address(),
			'user_agent'      => $theorder->get_customer_user_agent(),
		);

		// Some older records only use deprecated paid and completed date meta.
		$date_paid      = $theorder->get_date_paid() ? $theorder->get_date_paid()->date( 'Y-m-d H:i:s' ) : '';
		$date_completed = $theorder->get_date_completed() ? $theorder->get_date_completed()->date( 'Y-m-d H:i:s' ) : '';

		if ( ! $date_paid && isset( $object_meta['_paid_date'] ) ) {
			$date_paid = $object_meta['_paid_date'] . ' (legacy)';
		}
		if ( ! $date_completed && isset( $object_meta['_completed_date'] ) ) {
			$date_completed = $object_meta['_completed_date'] . ' (legacy)';
		}

		// Operational data based on the HPOS table structures.
		$meta['Operational Data'] = array(
			'billing_email'         => $theorder->get_billing_email(),
			'created_via'           => $theorder->get_created_via(),
			'woocommerce_version'   => $theorder->get_version(),
			'tax_amount'            => $theorder->get_total_tax(),
			'total_amount'          => $theorder->get_total(),
			'shipping_tax_amount'   => $theorder->get_shipping_tax(),
			'shipping_total_amount' => $theorder->get_shipping_total(),
			'discount_tax_amount'   => $theorder->get_discount_tax(),
			'discount_total_amount' => $theorder->get_discount_total(),
			'date_paid'             => $date_paid,
			'date_completed'        => $date_completed,
			'payment_method'        => $theorder->get_payment_method(),
			'payment_method_title'  => $theorder->get_payment_method_title(),
			'transaction_id'        => $theorder->get_transaction_id(),
			'cart_hash'             => $theorder->get_cart_hash(),
			'new_order_email_sent'  => $theorder->get_new_order_email_sent(),
			'order_key'             => $theorder->get_order_key(),
			'order_stock_reduced'   => $theorder->get_order_stock_reduced(),
			'recorded_sales'        => $theorder->get_recorded_sales(),
			'coupon_usage_counts'   => $theorder->get_recorded_coupon_usage_counts(),
		);

		// Address data based on the HPOS table structures.
		$meta['Address Data'] = array(
			'billing_first_name'  => $theorder->get_billing_first_name(),
			'billing_last_name'   => $theorder->get_billing_last_name(),
			'billing_company'     => $theorder->get_billing_company(),
			'billing_address_1'   => $theorder->get_billing_address_1(),
			'billing_address_2'   => $theorder->get_billing_address_2(),
			'billing_city'        => $theorder->get_billing_city(),
			'billing_state'       => $theorder->get_billing_state(),
			'billing_postcode'    => $theorder->get_billing_postcode(),
			'billing_country'     => $theorder->get_billing_country(),
			'billing_phone'       => $theorder->get_billing_phone(),
			'shipping_first_name' => $theorder->get_shipping_first_name(),
			'shipping_last_name'  => $theorder->get_shipping_last_name(),
			'shipping_company'    => $theorder->get_shipping_company(),
			'shipping_address_1'  => $theorder->get_shipping_address_1(),
			'shipping_address_2'  => $theorder->get_shipping_address_2(),
			'shipping_city'       => $theorder->get_shipping_city(),
			'shipping_state'      => $theorder->get_shipping_state(),
			'shipping_postcode'   => $theorder->get_shipping_postcode(),
			'shipping_country'    => $theorder->get_shipping_country(),
			'shipping_phone'      => $theorder->get_shipping_phone(),
		);

		$meta['Other Data'] = $object_meta;

		return $meta;
	}

	/**
	 * Get all the meta data from the HPOS meta table.
	 * 
	 * WooCommerce sometimes abstracts its own properties and hides some metadata,
	 * so this method directly queries the HPOS meta table to retrieve all metadata
	 * for an order or subscription. This ensures we display everything, including
	 * metadata that might be hidden or abstracted by WooCommerce's API.
	 *
	 * @since  1.0.0
	 * @access public
	 * 
	 * @param  \WC_Order|\WC_Subscription $object The order or subscription object.
	 * @return array                              Associative array of all metadata for the object.
	 */
	public function get_all_hpos_meta( $object ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore
		global $wpdb;

		$meta_table_name = OrderUtil::get_table_for_order_meta();

		// Table name is sourced from a trusted WooCommerce utility; data is for admin display only.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_key, meta_value FROM {$meta_table_name} WHERE order_id = %d",
				$object->get_id()
			),
			ARRAY_A
		);
		// phpcs:enable

		$meta_data = array();

		foreach ( $results as $result ) {
			$meta_data[ $result['meta_key'] ] = $result['meta_value'];
		}

		return $meta_data;
	}
}
