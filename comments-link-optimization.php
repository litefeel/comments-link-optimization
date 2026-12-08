<?php
/**
 * Plugin Name: Comments Link Optimization
 * Plugin URI: https://www.litefeel.com/comments-link-optimization/
 * Description: Adds a noindex interstitial to external links in comments.
 * Version: 1.10.6
 * Requires at least: 4.7
 * Requires PHP: 5.6
 * Author: litefeel
 * Author URI: https://www.litefeel.com/
 * License: GPLv2 or later
 * Text Domain: comments-link-optimization
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CommentsLinkOptimization {

	const DESTINATION = 'clo_destination';
	const SIGNATURE   = 'clo_signature';

	public function __construct() {
		add_action( 'init', array( $this, 'loadTranslations' ) );
		add_action( 'template_redirect', array( $this, 'checkRedirect' ), 0 );
		add_filter( 'comment_text', array( $this, 'modifyCommentText' ), 99 );
		add_filter( 'get_comment_author_url', array( $this, 'modifyCommentAuthorUrl' ), 99, 3 );
	}

	public function loadTranslations() {
		load_plugin_textdomain( 'comments-link-optimization' );
	}

	private function destinationHost( $url ) {
		if ( ! is_string( $url ) || strlen( $url ) > 2048 ||
			! preg_match( '#\Ahttps?://#i', $url ) ||
			! preg_match( '//u', $url ) ||
			preg_match( '/[\x00-\x20\x7f<>"\x27]/', $url ) ||
			false !== strpos( $url, '\\' ) ) {
			return false;
		}

		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ||
			( isset( $parts['port'] ) && $parts['port'] < 1 ) ||
			esc_url_raw( $url, array( 'http', 'https' ) ) !== $url ) {
			return false;
		}

		$host = strtolower( $parts['host'] );
		if ( '[' === $host[0] ) {
			return filter_var( substr( $host, 1, -1 ), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ? $host : false;
		}

		return preg_match( '/\A[a-z0-9.-]+\z/', $host ) ? rtrim( $host, '.' ) : false;
	}

	private function signature( $url ) {
		return hash_hmac( 'sha256', "comments-link-optimization/v1\n" . home_url( '/' ) . "\n" . $url, wp_salt( 'auth' ) );
	}

	private function interstitial( $url ) {
		$host = $this->destinationHost( $url );
		if ( ! $host || $host === $this->destinationHost( home_url( '/' ) ) ) {
			return $url;
		}

		return add_query_arg(
			array(
				self::DESTINATION => rawurlencode( $url ),
				self::SIGNATURE   => $this->signature( $url ),
			),
			home_url( '/' )
		);
	}

	public function modifyCommentAuthorUrl( $url, $comment_id = 0, $comment = null ) {
		if ( is_admin() ) {
			return $url;
		}

		// Core passes a display-escaped URL. Sign the original only when it
		// corresponds to the filtered value, so earlier overrides still apply.
		if ( $comment instanceof WP_Comment && '' !== $url ) {
			$raw_url = $comment->comment_author_url;
			if ( esc_url( $raw_url, array( 'http', 'https' ) ) === $url ) {
				$wrapped = $this->interstitial( $raw_url );
				return $wrapped === $raw_url ? $url : $wrapped;
			}
		}

		return $this->interstitial( $url );
	}

	public function modifyCommentText( $text ) {
		// Older WordPress releases lack an HTML-aware attribute editor.
		if ( is_admin() || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $text;
		}

		$html = new WP_HTML_Tag_Processor( $text );
		while ( $html->next_tag( 'A' ) ) {
			$url     = $html->get_attribute( 'href' );
			$wrapped = $this->interstitial( $url );
			if ( $wrapped !== $url ) {
				$html->set_attribute( 'href', $wrapped );
			}
		}

		return $html->get_updated_html();
	}

	public function checkRedirect() {
		if ( ! isset( $_GET[ self::DESTINATION ] ) || ! is_front_page() ) {
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'Referrer-Policy: no-referrer', true );
		header( "Content-Security-Policy: default-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'", true );

		// PHP decodes query data once. WordPress adds slashes; do not URL-decode it again.
		$url = is_string( $_GET[ self::DESTINATION ] ) ? wp_unslash( $_GET[ self::DESTINATION ] ) : '';
		$sig = isset( $_GET[ self::SIGNATURE ] ) && is_string( $_GET[ self::SIGNATURE ] )
			? wp_unslash( $_GET[ self::SIGNATURE ] ) : '';

		if ( ! preg_match( '/\A[a-f0-9]{64}\z/', $sig ) || ! $this->destinationHost( $url ) ||
			! hash_equals( $this->signature( $url ), $sig ) ) {
			status_header( 404 );
			header( 'Content-Type: text/plain; charset=UTF-8', true );
			echo esc_html__( 'This comment link is invalid or has expired.', 'comments-link-optimization' );
			exit;
		}

		header( 'Content-Type: text/html; charset=UTF-8', true );
		$this->printHTML( $url );
		exit;
	}

	private function printHTML( $url ) {
		$title = __( 'External link', 'comments-link-optimization' );
		// The caller validated the URL. Double-encode HTML entities so the printed
		// target and the browser's destination both match the signed URL exactly.
		$escaped_url = htmlspecialchars( $url, ENT_QUOTES, 'UTF-8', true );
		?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $title ); ?></title>
</head>
<body>
<main>
	<h1><?php echo esc_html( $title ); ?></h1>
	<p><?php esc_html_e( 'This link takes you away from this site. Continue only if you trust the destination.', 'comments-link-optimization' ); ?></p>
	<p><a rel="nofollow ugc noreferrer" href="<?php echo $escaped_url; ?>"><?php echo $escaped_url; ?></a></p>
	<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Return to the site', 'comments-link-optimization' ); ?></a></p>
</main>
</body>
</html>
		<?php
	}
}

$commentsLinkOptimization = new CommentsLinkOptimization();
