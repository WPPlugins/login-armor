<?php
/**
 * User activity logger.
 *
 * Tracks: user_created, user_deleted, user_role_changed, user_email_changed, user_password_changed.
 *
 * @package LoginArmor\ActivityLog\Loggers
 * @since   2.1.0
 */

namespace LoginArmor\ActivityLog\Loggers;

use LoginArmor\ActivityLog\ActivityLogger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UserLogger extends ActivityLogger {

	public function get_key(): string {
		return 'user';
	}

	public function get_label(): string {
		return 'Users';
	}

	public function register(): void {
		add_action( 'user_register', [ $this, 'on_user_register' ] );
		add_action( 'deleted_user', [ $this, 'on_user_deleted' ], 10, 3 );
		add_action( 'set_user_role', [ $this, 'on_role_changed' ], 10, 3 );
		add_action( 'profile_update', [ $this, 'on_profile_update' ], 10, 3 );
	}

	public function on_user_register( int $user_id ): void {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		$this->log(
			'user_created',
			'user',
			$user_id,
			$user->user_login,
			sprintf( 'New user "%s" created with role "%s".', $user->user_login, implode( ', ', $user->roles ) )
		);
	}

	public function on_user_deleted( int $user_id, ?int $reassign, \WP_User $user ): void {
		$this->log(
			'user_deleted',
			'user',
			$user_id,
			$user->user_login,
			sprintf( 'User "%s" deleted.', $user->user_login )
		);
	}

	public function on_role_changed( int $user_id, string $new_role, array $old_roles ): void {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		$old = ! empty( $old_roles ) ? implode( ', ', $old_roles ) : 'none';
		$this->log(
			'user_role_changed',
			'user',
			$user_id,
			$user->user_login,
			sprintf( 'Role changed from "%s" to "%s".', $old, $new_role )
		);
	}

	public function on_profile_update( int $user_id, \WP_User $old_user_data, array $userdata ): void {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}

		if ( $old_user_data->user_email !== $user->user_email ) {
			$this->log(
				'user_email_changed',
				'user',
				$user_id,
				$user->user_login,
				sprintf( 'Email changed from "%s" to "%s".', $old_user_data->user_email, $user->user_email )
			);
		}

		if ( isset( $userdata['user_pass'] ) && $userdata['user_pass'] !== $old_user_data->user_pass ) {
			$this->log(
				'user_password_changed',
				'user',
				$user_id,
				$user->user_login,
				'Password changed.'
			);
		}
	}
}
