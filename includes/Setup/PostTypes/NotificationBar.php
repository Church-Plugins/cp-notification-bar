<?php
namespace CPNB\Setup\PostTypes;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

use ChurchPlugins\Exception;
use CPNB\Controllers\NotificationBar as Bar;
use ChurchPlugins\Setup\PostTypes\PostType;

/**
 * Setup for custom post type: Notification Bar
 *
 * @author costmo
 * @since 1.0
 */
class NotificationBar extends PostType {

	/**
	 * Child class constructor. Punts to the parent.
	 *
	 * @author costmo
	 */
	protected function __construct() {
		$this->post_type = "cp_notification_bar";

		$this->single_label = __( 'Notification Bar', 'cp-notification-bars' );
		$this->plural_label = __( 'Notification Bars', 'cp-notification-bars' );

		parent::__construct();
	}

	public function add_actions() {
		add_filter( 'enter_title_here', [ $this, 'add_title' ], 10, 2 );
		add_filter( 'cp_location_taxonomy_types', [ $this, 'location_tax' ] );
		add_filter( "manage_{$this->post_type}_posts_columns", [ $this, 'add_end_column' ] );
		add_action( "manage_{$this->post_type}_posts_custom_column", [ $this, 'show_end_column' ], 10, 2 );

		parent::add_actions();
	}

	/**
	 * Update title placeholder in edit page
	 *
	 * @param $title
	 * @param $post
	 *
	 * @return string|void
	 * @since  1.0.0
	 *
	 * @author Tanner Moushey
	 */
	public function add_title( $title, $post ) {
		if ( get_post_type( $post ) != $this->post_type ) {
			return $title;
		}

		return __( 'Add label', 'cp-notification-bars' );
	}

	/**
	 * Add Staff to locations taxonomy if it exists
	 *
	 * @param $types
	 *
	 * @return mixed
	 * @since  1.0.0
	 *
	 * @author Tanner Moushey
	 */
	public function location_tax( $types ) {
		$types[] = $this->post_type;
		return $types;
	}

	/**
	 * Get the slug for this taxonomy
	 *
	 * @return false|mixed
	 * @since  1.0.0
	 *
	 * @author Tanner Moushey
	 */
	public function get_slug() {
		if ( ! $type = get_post_type_object( $this->post_type ) ) {
			return false;
		}

		return $type->rewrite['slug'];
	}

	/**
	 * Setup arguments for this CPT
	 *
	 * @return array
	 * @author costmo
	 */
	public function get_args() {
		$args                = parent::get_args();
		$args['menu_icon']   = apply_filters( "{$this->post_type}_icon", 'dashicons-minus' );
		$args['has_archive'] = false;
		$args['supports']    = [ 'title' ];

		return $args;
	}

	public function register_metaboxes() {
		$this->meta_details();
	}

	protected function meta_details() {
		$cmb = new_cmb2_box( [
			'id' => 'notification_bar_meta',
			'title' => $this->single_label . ' ' . __( 'Details', 'cp-notification-bars' ),
			'object_types' => [ $this->post_type ],
			'context' => 'normal',
			'priority' => 'high',
			'show_names' => true,
		] );

		$cmb->add_field( [
			'name' => __( 'Text', 'cp-notification-bars' ),
			'desc' => __( 'The text to show on the notification bar.', 'cp-notification-bars' ),
			'id'   => 'text',
			'type' => 'wysiwyg',
			'options' => [
				'textarea_rows' => 3
			],
		] );

		$cmb->add_field( [
			'name' => __( 'Link', 'cp-notification-bars' ),
			'desc' => __( 'The link for the button. If no button text is entered, the whole bar will be clickable.', 'cp-notification-bars' ),
			'id'   => 'url',
			'type' => 'text_url',
		] );

		$cmb->add_field( [
			'name' => __( 'Button Text', 'cp-notification-bars' ),
			'desc' => __( 'The text to show for the notification call to button. (Leave blank for no button)', 'cp-notification-bars' ),
			'id'   => 'button_text',
			'type' => 'text',
		] );

//		$cmb->add_field( [
//			'name' => __( 'Button Icon', 'cp-notification-bars' ),
//			'desc' => __( 'The icon to show on the button. (Leave blank for no icon)', 'cp-notification-bars' ),
//			'id'   => 'button_icon',
//			'type' => 'file',
//		] );

		$cmb->add_field( [
			'name' => __( 'End Date', 'cp-notification-bars' ),
			'desc' => __( 'When to stop showing the bar, in the time zone of the site. If no time is entered, it ends at the start of that day. (Leave blank for no end date)', 'cp-notification-bars' ),
			'id'   => 'expiration_date',
			'type' => 'text_datetime_timestamp',
		] );

	}

	protected function visibility_options() {
		$cmb = new_cmb2_box( [
			'id'           => 'notification_bar_visibility',
			'title'        => $this->single_label . ' ' . __( 'Display Options', 'cp-notification-bars' ),
			'object_types' => [ $this->post_type ],
			'context'      => 'normal',
			'priority'     => 'high',
			'show_names'   => true,
		] );
	}

	/**
	 * Add the end date to the list of bars
	 *
	 * @param array $columns
	 *
	 * @return array
	 * @since  1.0.2
	 */
	public function add_end_column( $columns ) {
		$columns['cpnb_end'] = __( 'Ends', 'cp-notification-bars' );

		return $columns;
	}

	/**
	 * Show when this bar ends, or that it already has
	 *
	 * @param string $column
	 * @param int    $post_id
	 *
	 * @since  1.0.2
	 */
	public function show_end_column( $column, $post_id ) {
		if ( 'cpnb_end' !== $column ) {
			return;
		}

		try {
			$bar = new Bar( $post_id );
		} catch ( Exception $e ) {
			error_log( $e );
			return;
		}

		if ( ! $end = $bar->get_expiration_timestamp() ) {
			echo '&mdash;';
			return;
		}

		$date = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end );

		echo esc_html( $end <= time() ? sprintf( __( 'Ended %s', 'cp-notification-bars' ), $date ) : $date );
	}

}
