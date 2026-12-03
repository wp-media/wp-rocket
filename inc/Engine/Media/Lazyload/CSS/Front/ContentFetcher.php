<?php

namespace WP_Rocket\Engine\Media\Lazyload\CSS\Front;

use WP_Filesystem_Direct;
use WP_Rocket\Engine\Optimization\CSSTrait;
use WP_Rocket\Engine\Optimization\RemoteAssetTrait;

class ContentFetcher {

	use CSSTrait;
	use RemoteAssetTrait;

	/**
	 * WordPress filesystem.
	 *
	 * @var WP_Filesystem_Direct
	 */
	protected $filesystem;

	/**
	 * Instance.
	 *
	 * @param WP_Filesystem_Direct|null $filesystem WordPress filesystem.
	 */
	public function __construct( ?WP_Filesystem_Direct $filesystem = null ) {
		$this->filesystem = $filesystem ?: rocket_direct_filesystem();
	}

	/**
	 * Fetch content from the resource.
	 *
	 * @param string $path Path from the resource.
	 * @param string $destination Destination path.
	 * @return false|string
	 */
	public function fetch( string $path, string $destination ) {
		$content = $this->fetch_content( $path );

		if ( ! $content ) {
			return false;
		}

		$content = $this->move( $this->get_converter( $path, $destination ), $content, $path );

		$this->set_cached_import( $path );

		$content = $this->combine_imports( $content, $destination );

		return $content;
	}

	/**
	 * Fetch the content from the file.
	 *
	 * @param string $path Path to fetch.
	 *
	 * @return false|string
	 */
	protected function fetch_content( string $path ) {
		if ( ! wp_http_validate_url( $path ) ) {
			$file_extension = pathinfo( $path, PATHINFO_EXTENSION );

			if ( strtolower( $file_extension ) !== 'php' ) {
				$local_path = $this->get_allowed_local_path( $path );

				return '' === $local_path ? false : $this->filesystem->get_contents( $local_path );
			}
		}
		return $this->get_remote_asset_content( $path );
	}

	/**
	 * Get the normalized path of a stylesheet located in the site's content or root directory.
	 *
	 * @param string $path Path to check.
	 *
	 * @return string Normalized path, or an empty string if it is not an in-site .css file.
	 */
	protected function get_allowed_local_path( string $path ): string {
		$normalized = wp_normalize_path( rocket_realpath( wp_normalize_path( $path ) ) );

		if ( 'css' !== strtolower( pathinfo( $normalized, PATHINFO_EXTENSION ) ) ) {
			return '';
		}

		foreach ( [ 'WP_CONTENT_DIR', 'ABSPATH' ] as $constant ) {
			$base = (string) rocket_get_constant( $constant, '' );

			if ( '' === $base ) {
				continue;
			}

			if ( 0 === stripos( $normalized, trailingslashit( wp_normalize_path( $base ) ) ) ) {
				return $normalized;
			}
		}

		return '';
	}
}
