<?php
/**
 * Plugin Name:       Dog Swiper Carousel
 * Description:       A creative Swiper slider hero plugin featuring random dog images from Dog CEO API.
 * Version:           1.0.0
 * Author:            Antigravity
 * Text Domain:       dog-swiper-carousel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'DOG_SWIPER_VERSION', '1.0.0' );
define( 'DOG_SWIPER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

// Include necessary classes.
require_once DOG_SWIPER_PLUGIN_DIR . 'includes/class-dog-swiper-encryption.php';
require_once DOG_SWIPER_PLUGIN_DIR . 'includes/class-dog-swiper-settings.php';
require_once DOG_SWIPER_PLUGIN_DIR . 'includes/class-dog-swiper-frontend.php';

// Initialize the plugin.
function dog_swiper_init() {
	new Dog_Swiper_Settings();
	new Dog_Swiper_Frontend();
}
add_action( 'plugins_loaded', 'dog_swiper_init' );
