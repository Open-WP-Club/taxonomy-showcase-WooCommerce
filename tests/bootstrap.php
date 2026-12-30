<?php
/**
 * PHPUnit bootstrap: Brain Monkey stands in for WordPress.
 *
 * @package Taxonomy_Showcase_WooCommerce
 */

declare( strict_types=1 );

require_once __DIR__ . '/../vendor/autoload.php';

define( 'ABSPATH', __DIR__ . '/' );
define( 'TSWC_VERSION', 'test' );
define( 'TSWC_FILE', dirname( __DIR__ ) . '/taxonomy-showcase-woocommerce.php' );
define( 'TSWC_DIR', dirname( __DIR__ ) . '/' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'TSWC_URL', 'https://shop.test/wp-content/plugins/taxonomy-showcase-woocommerce/' );

/**
 * The WordPress classes the plugin reads, with only the properties it uses.
 */
class WP_Term {
	public int $term_id        = 0;
	public string $taxonomy    = '';
	public string $name        = '';
	public string $slug        = '';
	public int $count          = 0;
	public string $description = '';
}

class WP_Error {
	public function __construct( private readonly string $message = '' ) {}
	public function get_error_message(): string {
		return $this->message;
	}
}

class WP_Block_Type {
	/** @var string[] */
	public array $editor_script_handles = array();
}

class WP_Post {
	public int $ID = 0;
}

/**
 * WordPress's remove_accents(), close enough for the tests: drops the marks
 * from Latin letters and leaves other alphabets as they are.
 *
 * @param string $text Text.
 */
function remove_accents( $text ) {
	return preg_replace( '/\p{Mn}+/u', '', Normalizer::normalize( (string) $text, Normalizer::FORM_D ) );
}

require_once TSWC_DIR . 'includes/class-tswc-term-image.php';
require_once TSWC_DIR . 'includes/term-image-fields.php';
require_once TSWC_DIR . 'includes/rest-api.php';
require_once TSWC_DIR . 'includes/blocks.php';
require_once TSWC_DIR . 'includes/cache.php';
require_once TSWC_DIR . 'includes/admin.php';
