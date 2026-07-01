<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Dog_Swiper_Encryption {

	public static function encrypt( $data ) {
		if ( empty( $data ) ) {
			return $data;
		}
		$key = defined( 'AUTH_KEY' ) ? AUTH_KEY : 'dog-swiper-default-key';
		$iv = openssl_random_pseudo_bytes( openssl_cipher_iv_length( 'aes-256-cbc' ) );
		$encrypted = openssl_encrypt( $data, 'aes-256-cbc', $key, 0, $iv );
		return base64_encode( $encrypted . '::' . $iv );
	}

	public static function decrypt( $data ) {
		if ( empty( $data ) ) {
			return $data;
		}
		$decoded = base64_decode( $data );
		if ( strpos( $decoded, '::' ) === false ) {
			// Return plain text if not encrypted (backwards compatibility)
			return $data; 
		}
		$key = defined( 'AUTH_KEY' ) ? AUTH_KEY : 'dog-swiper-default-key';
		list( $encrypted_data, $iv ) = explode( '::', $decoded, 2 );
		$decrypted = openssl_decrypt( $encrypted_data, 'aes-256-cbc', $key, 0, $iv );
		
		return $decrypted !== false ? $decrypted : $data;
	}
}
