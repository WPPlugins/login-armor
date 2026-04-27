<?php
/**
 * Backup Codes implementation.
 *
 * 8 single-use codes generated on 2FA activation. Format: 8-char
 * alphanumeric with dash (e.g., a7x9-k2m4). Stored as bcrypt hashes
 * via wp_hash_password(). Each code is consumed on use.
 *
 * @package LoginArmor\TwoFactor
 * @since   2.2.0
 */

namespace LoginArmor\TwoFactor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Backup codes handler.
 */
class BackupCodes {

	/** @var int Number of backup codes to generate. */
	private const CODE_COUNT = 8;

	/** @var string Characters used for code generation (lowercase + digits, no ambiguous). */
	private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

	/** @var string User meta key for stored hashed codes. */
	public const META_KEY = 'login_armor_2fa_backup_codes';

	/**
	 * Generate a new set of backup codes for a user.
	 *
	 * Replaces any existing codes. Returns the plain-text codes (shown once).
	 *
	 * @param int $user_id WordPress user ID.
	 * @return array<int,string> Array of 8 plain-text codes (format: xxxx-xxxx).
	 */
	public static function generate( int $user_id ): array {
		$plain_codes  = [];
		$hashed_codes = [];

		for ( $i = 0; $i < self::CODE_COUNT; $i++ ) {
			$code           = self::generate_single_code();
			$plain_codes[]  = $code;
			$hashed_codes[] = wp_hash_password( self::normalize( $code ) );
		}

		update_user_meta( $user_id, self::META_KEY, $hashed_codes );

		return $plain_codes;
	}

	/**
	 * Validate a backup code for a user.
	 *
	 * On success, the code is consumed (removed from stored hashes).
	 *
	 * @param int    $user_id WordPress user ID.
	 * @param string $code    The backup code entered by the user.
	 * @return bool True if the code is valid and was consumed.
	 */
	public static function validate( int $user_id, string $code ): bool {
		$hashed_codes = get_user_meta( $user_id, self::META_KEY, true );
		if ( ! is_array( $hashed_codes ) || empty( $hashed_codes ) ) {
			return false;
		}

		$normalized = self::normalize( $code );

		foreach ( $hashed_codes as $index => $hash ) {
			if ( wp_check_password( $normalized, $hash ) ) {
				// Consume the code.
				unset( $hashed_codes[ $index ] );
				$hashed_codes = array_values( $hashed_codes );
				update_user_meta( $user_id, self::META_KEY, $hashed_codes );
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the number of remaining backup codes for a user.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return int Number of remaining codes.
	 */
	public static function remaining( int $user_id ): int {
		$hashed_codes = get_user_meta( $user_id, self::META_KEY, true );
		if ( ! is_array( $hashed_codes ) ) {
			return 0;
		}
		return count( $hashed_codes );
	}

	/**
	 * Delete all backup codes for a user.
	 *
	 * @param int $user_id WordPress user ID.
	 */
	public static function delete( int $user_id ): void {
		delete_user_meta( $user_id, self::META_KEY );
	}

	/**
	 * Format backup codes as a downloadable text file content.
	 *
	 * @param array<int,string> $codes Plain-text codes.
	 * @return string Formatted text for download.
	 */
	public static function format_for_download( array $codes ): string {
		$site_name = get_bloginfo( 'name' );
		$lines     = [];
		$lines[]   = sprintf(
			/* translators: %s: site name */
			__( 'Login Armor Backup Codes — %s', 'login-armor' ),
			$site_name
		);
		$lines[] = str_repeat( '-', 40 );
		$lines[] = '';

		foreach ( $codes as $i => $code ) {
			$lines[] = sprintf( '%d. %s', $i + 1, $code );
		}

		$lines[] = '';
		$lines[] = __( 'Each code can only be used once.', 'login-armor' );
		$lines[] = __( 'Keep these codes in a safe place.', 'login-armor' );
		$lines[] = sprintf(
			/* translators: %s: date */
			__( 'Generated: %s', 'login-armor' ),
			gmdate( 'Y-m-d H:i:s' ) . ' UTC'
		);

		return implode( "\n", $lines );
	}

	// ── Private ─────────────────────────────────────────────────────

	/**
	 * Generate a single backup code in xxxx-xxxx format.
	 *
	 * @return string Backup code (e.g., "a7x9-k2m4").
	 */
	private static function generate_single_code(): string {
		$max  = strlen( self::ALPHABET ) - 1;
		$code = '';

		for ( $i = 0; $i < 8; $i++ ) {
			if ( $i === 4 ) {
				$code .= '-';
			}
			$code .= self::ALPHABET[ random_int( 0, $max ) ];
		}

		return $code;
	}

	/**
	 * Normalize a code for comparison: lowercase, strip dashes/spaces.
	 *
	 * @param string $code Raw user input.
	 * @return string Normalized code.
	 */
	private static function normalize( string $code ): string {
		return strtolower( preg_replace( '/[\s\-]/', '', $code ) );
	}
}
