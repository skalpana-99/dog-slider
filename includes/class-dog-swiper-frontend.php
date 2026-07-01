<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Dog_Swiper_Frontend {

	public function __construct() {
		add_shortcode( 'dog_swiper_hero', array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	public function register_assets() {
		// Register CDN assets, but don't enqueue them everywhere.
		wp_register_style( 'swiper-css', 'https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.css', array(), '12.0.0' );
		wp_register_script( 'swiper-js', 'https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.js', array(), '12.0.0', true );
	}

	public function get_images( $count, $api_key ) {
		if ( empty( $api_key ) ) {
			return array();
		}

		$transient_key = 'dog_swiper_unsplash_images_' . $count;
		$images = get_transient( $transient_key );

		if ( false === $images ) {
			$args = array(
				'timeout' => 10,
				'headers' => array(
					'Authorization' => 'Client-ID ' . $api_key,
				),
			);
			
			$url = 'https://api.unsplash.com/photos/random?count=' . absint( $count ) . '&orientation=landscape&query=dog';
			$response = wp_remote_get( $url, $args );
			
			if ( is_wp_error( $response ) ) {
				return array();
			}

			$body = wp_remote_retrieve_body( $response );
			$data = json_decode( $body, true );

			if ( ! empty( $data ) && is_array( $data ) && ! isset( $data['errors'] ) ) {
				$images = array();
				foreach ( $data as $photo ) {
					if ( isset( $photo['urls']['regular'] ) ) {
						$images[] = $photo['urls']['regular'];
					}
				}
				if ( ! empty( $images ) ) {
					// Cache for 5 minutes
					set_transient( $transient_key, $images, 5 * MINUTE_IN_SECONDS );
				}
			} else {
				$images = array();
			}
		}

		return $images;
	}

	public function render_shortcode( $atts ) {
		// Enqueue the registered assets only when the shortcode is used
		wp_enqueue_style( 'swiper-css' );
		wp_enqueue_script( 'swiper-js' );
		wp_enqueue_style( 'dashicons' );

		$options = get_option( 'dog_swiper_options', array() );

		// Defaults
		$slides_count     = isset( $options['slides_count'] ) ? absint( $options['slides_count'] ) : 5;
		$swiper_effect    = isset( $options['swiper_effect'] ) ? esc_attr( $options['swiper_effect'] ) : 'slide';
		$autoplay_enabled = isset( $options['autoplay_enabled'] ) ? $options['autoplay_enabled'] : '1';
		$autoplay_delay   = isset( $options['autoplay_delay'] ) ? absint( $options['autoplay_delay'] ) : 3000;
		$hero_heading     = isset( $options['hero_heading'] ) ? esc_html( $options['hero_heading'] ) : 'Adopt a furry friend!';
		$hero_description = isset( $options['hero_description'] ) ? esc_html( $options['hero_description'] ) : 'Discover the most adorable dogs from around the world.';
		$cta_text         = isset( $options['cta_text'] ) ? esc_html( $options['cta_text'] ) : 'Learn More';
		$cta_url          = isset( $options['cta_url'] ) ? esc_url( $options['cta_url'] ) : '#';
		$unsplash_api_key_encrypted = isset( $options['unsplash_api_key'] ) ? $options['unsplash_api_key'] : '';
		$unsplash_api_key = Dog_Swiper_Encryption::decrypt( $unsplash_api_key_encrypted );
		$custom_arrow_prev = isset( $options['custom_arrow_prev'] ) ? esc_attr( $options['custom_arrow_prev'] ) : '';
		$custom_arrow_next = isset( $options['custom_arrow_next'] ) ? esc_attr( $options['custom_arrow_next'] ) : '';
		$show_thumbnails  = isset( $options['show_thumbnails'] ) ? $options['show_thumbnails'] : '0';
		$thumbnail_shape  = isset( $options['thumbnail_shape'] ) ? $options['thumbnail_shape'] : 'square';
		$thumb_radius     = 'round' === $thumbnail_shape ? '50%' : '4px';

		$images = $this->get_images( $slides_count, $unsplash_api_key );

		if ( empty( $images ) ) {
			if ( empty( $unsplash_api_key ) ) {
				return '<p>Please enter your Unsplash API Access Key in the Dog Swiper settings.</p>';
			}
			return '<p>Sorry, no images available at the moment. Please check your API limit or API key.</p>';
		}

		// Configure Swiper settings array
		$swiper_config = array(
			'effect' => $swiper_effect,
			'loop' => true,
			'navigation' => array(
				'nextEl' => '.swiper-button-next',
				'prevEl' => '.swiper-button-prev',
			),
		);

		if ( '1' !== $show_thumbnails ) {
			$swiper_config['pagination'] = array(
				'el' => '.swiper-pagination',
				'clickable' => true,
			);
		}

		if ( '1' === $autoplay_enabled ) {
			$swiper_config['autoplay'] = array(
				'delay' => $autoplay_delay,
				'disableOnInteraction' => false,
			);
		}

		// Inject custom inline style
		$css = "
		<style>
			.dog-swiper-hero-container {
				width: 100%;
				position: relative;
				margin: 20px 0;
			}
			.dog-swiper-hero-container .dog-hero-swiper {
				width: 100%;
				height: 80vh;
				min-height: 400px;
				border-radius: 12px;
				box-shadow: 0 10px 30px rgba(0,0,0,0.1);
				overflow: hidden;
			}
			.dog-swiper-hero-container .swiper-slide {
				background-size: cover;
				background-position: center;
			}
			.dog-swiper-hero-container .hero-overlay {
				position: absolute;
				top: 0;
				left: 0;
				width: 100%;
				height: 100%;
				z-index: 10;
				display: flex;
				flex-direction: column;
				justify-content: center;
				align-items: center;
				text-align: center;
				background: rgba(0, 0, 0, 0.45);
				pointer-events: none;
				padding: 20px;
				box-sizing: border-box;
			}
			.dog-swiper-hero-container .hero-overlay > * {
				pointer-events: auto;
			}
			.dog-swiper-hero-container .hero-overlay h2 {
				font-size: clamp(2rem, 5vw, 4rem);
				margin: 0 0 15px 0;
				color: #ffffff !important;
				text-shadow: 2px 2px 6px rgba(0,0,0,0.6);
				font-weight: 700;
				line-height: 1.2;
			}
			.dog-swiper-hero-container .hero-overlay p {
				font-size: clamp(1rem, 2vw, 1.25rem);
				margin: 0 0 30px 0;
				max-width: 600px;
				color: #f1f1f1 !important;
				text-shadow: 1px 1px 4px rgba(0,0,0,0.6);
			}
			.dog-swiper-hero-container .hero-cta-btn {
				display: inline-block;
				padding: 14px 32px;
				background-color: #ff6b6b;
				color: #ffffff !important;
				text-decoration: none !important;
				font-weight: 600;
				font-size: 1.1rem;
				border-radius: 30px;
				transition: transform 0.3s, background-color 0.3s, box-shadow 0.3s;
				box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
			}
			.dog-swiper-hero-container .hero-cta-btn:hover {
				background-color: #ff5252;
				transform: translateY(-2px);
				box-shadow: 0 6px 20px rgba(255, 107, 107, 0.6);
			}
			.dog-swiper-hero-container .swiper-button-next,
			.dog-swiper-hero-container .swiper-button-prev {
				color: #fff;
			}
			.dog-swiper-hero-container .swiper-pagination-bullet {
				background: #fff;
				opacity: 0.7;
			}
			.dog-swiper-hero-container .swiper-pagination-bullet-active {
				background: #ff6b6b;
				opacity: 1;
			}
			.dog-hero-thumbs-swiper {
				position: absolute;
				bottom: 16px;
				right: 20px;
				width: auto;
				max-width: 50%;
				height: 44px;
				z-index: 20;
				margin: 0;
				padding: 0 4px;
			}
			.dog-hero-thumbs-swiper .swiper-wrapper {
				align-items: center;
			}
			.dog-hero-thumbs-swiper .swiper-slide {
				width: 32px !important;
				height: 32px !important;
				box-sizing: border-box;
				opacity: 0.5;
				cursor: pointer;
				background-size: cover;
				background-position: center;
				border-radius: {$thumb_radius};
				transition: opacity 0.3s, transform 0.3s;
			}
			.dog-hero-thumbs-swiper .swiper-slide:hover {
				opacity: 0.8;
			}
			.dog-hero-thumbs-swiper .swiper-slide-thumb-active {
				opacity: 1;
				border: 2px solid #ffffff;
				transform: scale(1.1);
			}";

		if ( ! empty( $custom_arrow_prev ) || ! empty( $custom_arrow_next ) ) {
			$css .= "
			.dog-swiper-hero-container .swiper-button-prev span.dashicons,
			.dog-swiper-hero-container .swiper-button-next span.dashicons {
				font-size: 40px;
				width: 40px;
				height: 40px;
				display: flex;
				justify-content: center;
				align-items: center;
			}";
		}

		if ( ! empty( $custom_arrow_prev ) ) {
			$css .= "
			.dog-swiper-hero-container .swiper-button-prev::after,
			.dog-swiper-hero-container .swiper-button-prev:after,
			.dog-swiper-hero-container .swiper-button-prev::before,
			.dog-swiper-hero-container .swiper-button-prev:before,
			.dog-swiper-hero-container .swiper-button-prev svg { 
				display: none !important; 
				content: '' !important;
			}";
		}

		if ( ! empty( $custom_arrow_next ) ) {
			$css .= "
			.dog-swiper-hero-container .swiper-button-next::after,
			.dog-swiper-hero-container .swiper-button-next:after,
			.dog-swiper-hero-container .swiper-button-next::before,
			.dog-swiper-hero-container .swiper-button-next:before,
			.dog-swiper-hero-container .swiper-button-next svg { 
				display: none !important; 
				content: '' !important;
			}";
		}

		$css .= "
		</style>
		";

		ob_start();
		echo $css;
		?>
		<div class="dog-swiper-hero-container">
			<div class="swiper dog-hero-swiper">
				<div class="hero-overlay">
					<?php if ( ! empty( $hero_heading ) ) : ?>
						<h2><?php echo esc_html( $hero_heading ); ?></h2>
					<?php endif; ?>
					
					<?php if ( ! empty( $hero_description ) ) : ?>
						<p><?php echo esc_html( $hero_description ); ?></p>
					<?php endif; ?>
					
					<?php if ( ! empty( $cta_text ) && ! empty( $cta_url ) ) : ?>
						<a href="<?php echo esc_url( $cta_url ); ?>" class="hero-cta-btn">
							<?php echo esc_html( $cta_text ); ?>
						</a>
					<?php endif; ?>
				</div>

				<div class="swiper-wrapper">
					<?php foreach ( $images as $image_url ) : ?>
						<div class="swiper-slide" style="background-image: url('<?php echo esc_url( $image_url ); ?>');"></div>
					<?php endforeach; ?>
				</div>

				<?php if ( '1' !== $show_thumbnails ) : ?>
				<div class="swiper-pagination"></div>
				<?php endif; ?>
				<div class="swiper-button-prev"><?php if ( ! empty( $custom_arrow_prev ) ) echo '<span class="dashicons ' . esc_attr( $custom_arrow_prev ) . '"></span>'; ?></div>
				<div class="swiper-button-next"><?php if ( ! empty( $custom_arrow_next ) ) echo '<span class="dashicons ' . esc_attr( $custom_arrow_next ) . '"></span>'; ?></div>
			</div>
			
			<?php if ( '1' === $show_thumbnails ) : ?>
			<div class="swiper dog-hero-thumbs-swiper">
				<div class="swiper-wrapper">
					<?php foreach ( $images as $image_url ) : ?>
						<div class="swiper-slide" style="background-image: url('<?php echo esc_url( $image_url ); ?>');"></div>
					<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>
		</div>

		<script>
			document.addEventListener("DOMContentLoaded", function() {
				function initDogSwiper() {
					var dogSwiperConfig = <?php echo wp_json_encode( $swiper_config ); ?>;
					<?php if ( '1' === $show_thumbnails ) : ?>
					var dogThumbsSwiper = new Swiper('.dog-hero-thumbs-swiper', {
						spaceBetween: 8,
						slidesPerView: 'auto',
						freeMode: true,
						watchSlidesProgress: true,
					});
					dogSwiperConfig.thumbs = { swiper: dogThumbsSwiper };
					<?php endif; ?>
					new Swiper('.dog-hero-swiper', dogSwiperConfig);
				}

				if (typeof Swiper !== 'undefined') {
					initDogSwiper();
				} else {
					window.addEventListener('load', function() {
						if (typeof Swiper !== 'undefined') {
							initDogSwiper();
						}
					});
				}
			});
		</script>
		<?php
		return ob_get_clean();
	}
}
