<?php

use Automattic\WooCommerce\Utilities\OrderUtil;
use MetaViewer\View;

/**
 * Records whether unserializing stored data ran code from a class.
 */
class MetaViewerWakeupProbe {
	public static bool $woke = false;
	public string $label     = 'probe-label';

	public function __wakeup() {
		self::$woke = true;
	}
}

class ViewTest extends WP_UnitTestCase {

	private function become_admin(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	private function set_order_storage( string $hpos ): void {
		add_filter( 'pre_option_woocommerce_custom_orders_table_enabled', fn() => $hpos );
		$this->assertSame( 'yes' === $hpos, OrderUtil::custom_orders_table_usage_is_enabled() );
	}

	private function create_order(): WC_Order {
		$order = wc_create_order();
		$order->set_billing_first_name( 'Zed' );
		$order->update_meta_data( 'mv_plain', 'hello' );
		$order->save();
		return $order;
	}

	/** Render the metabox and decode the escaped output. */
	private function render( $target ): string {
		ob_start();
		( new View() )->render( $target );
		return html_entity_decode( ob_get_clean(), ENT_QUOTES );
	}

	private function render_row( $value ): string {
		return html_entity_decode( ( new View() )->render_row( 'mv_key', $value ), ENT_QUOTES );
	}

	public function test_order_meta_renders_with_hpos(): void {
		$this->become_admin();
		$this->set_order_storage( 'yes' );

		$html = $this->render( $this->create_order() );

		$this->assertStringContainsString( "'hello'", $html );
		$this->assertStringContainsString( "'Zed'", $html );
	}

	public function test_order_meta_renders_with_post_storage(): void {
		$this->become_admin();
		$this->set_order_storage( 'no' );

		$html = $this->render( get_post( $this->create_order()->get_id() ) );

		$this->assertStringContainsString( "'hello'", $html );
		$this->assertStringContainsString( "'Zed'", $html );
	}

	public function test_post_shows_every_value_of_a_repeated_key(): void {
		$this->become_admin();
		$post_id = self::factory()->post->create();
		add_post_meta( $post_id, 'mv_repeat', 'first' );
		add_post_meta( $post_id, 'mv_repeat', 'second' );

		$html = $this->render( get_post( $post_id ) );

		$this->assertSame( 2, substr_count( $html, '>mv_repeat<' ) );
		$this->assertStringContainsString( "'first'", $html );
		$this->assertStringContainsString( "'second'", $html );
	}

	public function test_hpos_order_shows_every_value_of_a_repeated_key(): void {
		$this->become_admin();
		$this->set_order_storage( 'yes' );
		$order = $this->create_order();
		$order->add_meta_data( 'mv_repeat', 'first' );
		$order->add_meta_data( 'mv_repeat', array( 'carrier' => 'UPS' ) );
		$order->save();

		$html = $this->render( $order );

		$this->assertSame( 2, substr_count( $html, '>mv_repeat<' ) );
		$this->assertStringContainsString( "'first'", $html );
		$this->assertStringContainsString( "'carrier' => 'UPS'", $html );
	}

	public function test_hpos_order_shows_legacy_dates(): void {
		$this->become_admin();
		$this->set_order_storage( 'yes' );
		$order = $this->create_order();
		$GLOBALS['wpdb']->insert(
			OrderUtil::get_table_for_order_meta(),
			array(
				'order_id'   => $order->get_id(),
				'meta_key'   => '_paid_date',
				'meta_value' => '2015-01-02 03:04:05',
			)
		);

		$this->assertStringContainsString( "'2015-01-02 03:04:05 (legacy)'", $this->render( $order ) );
	}

	public function test_post_shows_the_nested_keys_of_serialized_meta(): void {
		$this->become_admin();
		$post_id = self::factory()->post->create();
		add_post_meta( $post_id, 'mv_nested', array( 'carrier' => 'UPS' ) );

		$html = $this->render( get_post( $post_id ) );

		$this->assertSame( 1, substr_count( $html, '>mv_nested<' ) );
		$this->assertStringContainsString( "'carrier' => 'UPS'", $html );
	}

	/**
	 * @dataProvider provide_structured_values
	 */
	public function test_structured_value_is_one_row_with_its_keys( $value, array $expected ): void {
		$html = $this->render_row( serialize( $value ) );

		$this->assertSame( 1, substr_count( $html, '<tr>' ) );
		foreach ( $expected as $text ) {
			$this->assertStringContainsString( $text, $html );
		}
	}

	public function provide_structured_values(): array {
		$nested = array(
			'carrier' => 'UPS',
			'size'    => array( 'width' => 3 ),
		);

		return array(
			'associative array' => array( $nested, array( "'carrier' => 'UPS'", "'width' => 3" ) ),
			'object'            => array( (object) $nested, array( "'carrier' => 'UPS'", "'width' => 3" ) ),
			'list'              => array( array( 'a', 'b' ), array( "0 => 'a'", "1 => 'b'" ) ),
		);
	}

	public function test_empty_value_still_gets_a_row(): void {
		$this->assertSame( 1, substr_count( $this->render_row( array() ), '<tr>' ) );
		$this->assertSame( 1, substr_count( $this->render_row( '' ), '<tr>' ) );
	}

	public function test_renders_nothing_without_permission(): void {
		$post = self::factory()->post->create_and_get();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertSame( '', $this->render( $post ) );
	}

	public function test_output_is_escaped(): void {
		$html = ( new View() )->render_row( '<b>key</b>', '<script>alert(1)</script>' );

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( '<b>', $html );
	}

	public function test_stored_objects_do_not_run_class_code(): void {
		$html = $this->render_row( serialize( new MetaViewerWakeupProbe() ) );

		$this->assertFalse( MetaViewerWakeupProbe::$woke );
		$this->assertStringContainsString( 'probe-label', $html );
	}

	public function test_corrupt_serialized_value_shows_the_stored_text(): void {
		$corrupt = 'a:1:{s:9:"x";i:1;}';

		$this->assertStringContainsString( $corrupt, $this->render_row( $corrupt ) );
	}

	public function test_serialized_false_shows_false(): void {
		$this->assertStringContainsString( '<code>false</code>', $this->render_row( 'b:0;' ) );
	}
}
