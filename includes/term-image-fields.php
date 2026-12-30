<?php
/**
 * Adds an image field to the term screens of the product taxonomies that have
 * none (tags, attributes, custom ones). product_cat is left out: WooCommerce
 * already has a thumbnail field there.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * The taxonomies that get the image field.
 *
 * @return string[]
 */
function tswc_get_image_field_taxonomies(): array {
	$all = get_object_taxonomies( 'product', 'names' );
	// WooCommerce has its own thumbnail field for categories and brands.
	return array_values( array_diff( $all, array( 'product_cat', 'product_brand' ) ) );
}

/**
 * Load the media picker and the field's script only on those term screens.
 *
 * @param string $hook The admin page.
 */
function tswc_enqueue_term_image_assets( $hook ): void {
	if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->taxonomy, tswc_get_image_field_taxonomies(), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'wtb-term-image-admin', TSWC_URL . 'assets/js/term-image-admin.js', array( 'jquery' ), TSWC_VERSION, true );
	wp_localize_script(
		'wtb-term-image-admin',
		'wtbTermImage',
		array(
			'title'  => __( 'Choose Image', 'taxonomy-showcase-woocommerce' ),
			'button' => __( 'Use this image', 'taxonomy-showcase-woocommerce' ),
			'change' => __( 'Change Image', 'taxonomy-showcase-woocommerce' ),
			'upload' => __( 'Upload Image', 'taxonomy-showcase-woocommerce' ),
		)
	);
	wp_enqueue_style( 'wtb-term-image-admin', TSWC_URL . 'assets/css/term-image-admin.css', array(), TSWC_VERSION );
}

/**
 * Print the image field.
 *
 * @param int $term_id The term, 0 on the Add screen.
 */
function tswc_render_image_field( int $term_id ): void {
	$image_id  = $term_id ? (int) get_term_meta( $term_id, 'wtb_image_id', true ) : 0;
	$image_url = $image_id ? (string) wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
	wp_nonce_field( 'wtb_term_image_save', 'wtb_term_image_nonce' );
	?>
	<div class="wtb-term-image-field">
		<div class="wtb-image-preview"<?php echo $image_url ? '' : ' style="display:none"'; ?>>
			<img src="<?php echo esc_url( $image_url ); ?>" alt="" />
		</div>
		<input type="hidden" name="wtb_image_id" value="<?php echo esc_attr( (string) $image_id ); ?>" />
		<button type="button" class="button wtb-upload-image">
			<?php echo $image_id ? esc_html__( 'Change Image', 'taxonomy-showcase-woocommerce' ) : esc_html__( 'Upload Image', 'taxonomy-showcase-woocommerce' ); ?>
		</button>
		<button type="button" class="button wtb-remove-image"<?php echo $image_id ? '' : ' style="display:none"'; ?>>
			<?php esc_html_e( 'Remove', 'taxonomy-showcase-woocommerce' ); ?>
		</button>
	</div>
	<?php
}

/**
 * The field on the Add term form.
 */
function tswc_render_add_image_field(): void {
	echo '<div class="form-field"><label>' . esc_html__( 'Image', 'taxonomy-showcase-woocommerce' ) . '</label>';
	tswc_render_image_field( 0 );
	echo '</div>';
}

/**
 * The field on the Edit term form.
 *
 * @param WP_Term $term The term.
 */
function tswc_render_edit_image_field( $term ): void {
	echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Image', 'taxonomy-showcase-woocommerce' ) . '</th><td>';
	tswc_render_image_field( (int) $term->term_id );
	echo '</td></tr>';
}

/**
 * Save the image when a term is created or edited.
 *
 * @param int $term_id The term.
 */
function tswc_save_image_field( $term_id ): void {
	$term_id = (int) $term_id;
	if (
		empty( $_POST['wtb_term_image_nonce'] ) ||
		! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wtb_term_image_nonce'] ) ), 'wtb_term_image_save' ) ||
		! current_user_can( 'edit_term', $term_id )
	) {
		return;
	}

	$image_id = isset( $_POST['wtb_image_id'] ) ? absint( wp_unslash( $_POST['wtb_image_id'] ) ) : 0;

	if ( $image_id ) {
		update_term_meta( $term_id, 'wtb_image_id', $image_id );
	} else {
		delete_term_meta( $term_id, 'wtb_image_id' );
	}
}

/**
 * Add an Image column after the checkbox of the term list.
 *
 * @param array<string, string> $columns The list columns.
 * @return array<string, string>
 */
function tswc_add_image_column( $columns ): array {
	$columns = (array) $columns;
	$out     = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'cb' === $key ) {
			$out['wtb_image'] = __( 'Image', 'taxonomy-showcase-woocommerce' );
		}
	}
	if ( ! isset( $out['wtb_image'] ) ) {
		$out = array( 'wtb_image' => __( 'Image', 'taxonomy-showcase-woocommerce' ) ) + $out;
	}
	return $out;
}

/**
 * Print the image of a term in the Image column.
 *
 * @param string $content Column content so far.
 * @param string $column  The column.
 * @param int    $term_id The term.
 */
function tswc_render_image_column( $content, $column, $term_id ): string {
	if ( 'wtb_image' !== $column ) {
		return (string) $content;
	}
	$image_id = (int) get_term_meta( (int) $term_id, 'wtb_image_id', true );
	$image    = $image_id ? wp_get_attachment_image( $image_id, array( 48, 48 ), false, array( 'class' => 'wtb-term-thumb' ) ) : '';
	return '' !== $image ? $image : '<span aria-hidden="true">–</span><span class="screen-reader-text">' . esc_html__( 'No image', 'taxonomy-showcase-woocommerce' ) . '</span>';
}

/**
 * Register the meta and the form hooks for each taxonomy. Runs on init at
 * priority 20, after WooCommerce has registered the attribute taxonomies.
 */
function tswc_register_term_image_fields(): void {
	foreach ( tswc_get_image_field_taxonomies() as $taxonomy ) {
		register_term_meta(
			$taxonomy,
			'wtb_image_id',
			array(
				'type'              => 'integer',
				'single'            => true,
				'sanitize_callback' => 'absint',
				'show_in_rest'      => true,
			)
		);
		add_action( "{$taxonomy}_add_form_fields", 'tswc_render_add_image_field' );
		add_action( "{$taxonomy}_edit_form_fields", 'tswc_render_edit_image_field' );
		add_action( "created_{$taxonomy}", 'tswc_save_image_field' );
		add_action( "edited_{$taxonomy}", 'tswc_save_image_field' );
		add_filter( "manage_edit-{$taxonomy}_columns", 'tswc_add_image_column' );
		add_filter( "manage_{$taxonomy}_custom_column", 'tswc_render_image_column', 10, 3 );
	}
}
