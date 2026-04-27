<?php
/**
 * Media activity logger.
 *
 * Tracks: media_uploaded, media_updated, media_deleted.
 *
 * @package LoginArmor\ActivityLog\Loggers
 * @since   2.1.0
 */

namespace LoginArmor\ActivityLog\Loggers;

use LoginArmor\ActivityLog\ActivityLogger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MediaLogger extends ActivityLogger {

	public function get_key(): string {
		return 'media';
	}

	public function get_label(): string {
		return 'Media';
	}

	public function register(): void {
		add_action( 'add_attachment', [ $this, 'on_upload' ] );
		add_action( 'attachment_updated', [ $this, 'on_updated' ], 10, 3 );
		add_action( 'delete_attachment', [ $this, 'on_delete' ], 10, 2 );
	}

	public function on_upload( int $post_id ): void {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return;
		}
		$filename = basename( get_attached_file( $post_id ) ?: $post->post_title );
		$this->log( 'media_uploaded', 'media', $post_id, $filename,
			sprintf( 'File "%s" uploaded.', $filename ) );
	}

	public function on_updated( int $post_id, \WP_Post $post_after, \WP_Post $post_before ): void {
		$filename = basename( get_attached_file( $post_id ) ?: $post_after->post_title );
		$this->log( 'media_updated', 'media', $post_id, $filename,
			sprintf( 'File "%s" metadata updated.', $filename ) );
	}

	public function on_delete( int $post_id, \WP_Post $post ): void {
		$filename = basename( get_attached_file( $post_id ) ?: $post->post_title );
		$this->log( 'media_deleted', 'media', $post_id, $filename,
			sprintf( 'File "%s" deleted.', $filename ) );
	}
}
