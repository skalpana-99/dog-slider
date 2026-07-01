<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Dog_Swiper_Settings {

	private $options;

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_plugin_page' ) );
		add_action( 'admin_init', array( $this, 'page_init' ) );
	}

	public function add_plugin_page() {
		add_options_page(
			'Dog Swiper Settings',
			'Dog Swiper',
			'manage_options',
			'dog-swiper-settings',
			array( $this, 'create_admin_page' )
		);
	}

	public function create_admin_page() {
		$this->options = get_option( 'dog_swiper_options' );
		?>
		<div class="wrap">
			<h1>Dog Swiper Carousel Settings</h1>
			<form method="post" action="options.php">
			<?php
				settings_fields( 'dog_swiper_option_group' );
				do_settings_sections( 'dog-swiper-settings' );
				submit_button();
			?>
			</form>
		</div>
		<?php
	}

	public function page_init() {
		register_setting(
			'dog_swiper_option_group',
			'dog_swiper_options',
			array( $this, 'sanitize' )
		);

		add_settings_section(
			'dog_swiper_main_section',
			'Slider Configuration',
			array( $this, 'print_section_info' ),
			'dog-swiper-settings'
		);

		add_settings_field(
			'slides_count',
			'Number of Slides',
			array( $this, 'slides_count_callback' ),
			'dog-swiper-settings',
			'dog_swiper_main_section'
		);

		add_settings_field(
			'swiper_effect',
			'Swiper Effect',
			array( $this, 'swiper_effect_callback' ),
			'dog-swiper-settings',
			'dog_swiper_main_section'
		);

		add_settings_field(
			'autoplay_enabled',
			'Enable Autoplay',
			array( $this, 'autoplay_enabled_callback' ),
			'dog-swiper-settings',
			'dog_swiper_main_section'
		);

		add_settings_field(
			'autoplay_delay',
			'Autoplay Delay (ms)',
			array( $this, 'autoplay_delay_callback' ),
			'dog-swiper-settings',
			'dog_swiper_main_section'
		);

		add_settings_field(
			'show_thumbnails',
			'Show Thumbnail Previews',
			array( $this, 'show_thumbnails_callback' ),
			'dog-swiper-settings',
			'dog_swiper_main_section'
		);

		add_settings_field(
			'thumbnail_shape',
			'Thumbnail Shape',
			array( $this, 'thumbnail_shape_callback' ),
			'dog-swiper-settings',
			'dog_swiper_main_section'
		);

		add_settings_section(
			'dog_swiper_api_section',
			'API Configuration',
			array( $this, 'print_api_section_info' ),
			'dog-swiper-settings'
		);

		add_settings_field(
			'unsplash_api_key',
			'Unsplash API Access Key',
			array( $this, 'unsplash_api_key_callback' ),
			'dog-swiper-settings',
			'dog_swiper_api_section'
		);

		add_settings_section(
			'dog_swiper_arrows_section',
			'Custom Navigation Arrows',
			array( $this, 'print_arrows_section_info' ),
			'dog-swiper-settings'
		);

		add_settings_field(
			'custom_arrow_prev',
			'Previous Arrow Image URL',
			array( $this, 'custom_arrow_prev_callback' ),
			'dog-swiper-settings',
			'dog_swiper_arrows_section'
		);

		add_settings_field(
			'custom_arrow_next',
			'Next Arrow Image URL',
			array( $this, 'custom_arrow_next_callback' ),
			'dog-swiper-settings',
			'dog_swiper_arrows_section'
		);

		add_settings_section(
			'dog_swiper_hero_section',
			'Hero Overlay Content',
			array( $this, 'print_hero_section_info' ),
			'dog-swiper-settings'
		);

		add_settings_field(
			'hero_heading',
			'Heading',
			array( $this, 'hero_heading_callback' ),
			'dog-swiper-settings',
			'dog_swiper_hero_section'
		);

		add_settings_field(
			'hero_description',
			'Description',
			array( $this, 'hero_description_callback' ),
			'dog-swiper-settings',
			'dog_swiper_hero_section'
		);

		add_settings_field(
			'cta_text',
			'CTA Button Text',
			array( $this, 'cta_text_callback' ),
			'dog-swiper-settings',
			'dog_swiper_hero_section'
		);

		add_settings_field(
			'cta_url',
			'CTA Button URL',
			array( $this, 'cta_url_callback' ),
			'dog-swiper-settings',
			'dog_swiper_hero_section'
		);
	}

	public function sanitize( $input ) {
		$sanitized = array();
		
		$sanitized['slides_count'] = isset( $input['slides_count'] ) ? absint( $input['slides_count'] ) : 5;
		if ( $sanitized['slides_count'] > 50 ) $sanitized['slides_count'] = 50;
		if ( $sanitized['slides_count'] < 1 ) $sanitized['slides_count'] = 1;

		$sanitized['swiper_effect'] = isset( $input['swiper_effect'] ) ? sanitize_text_field( $input['swiper_effect'] ) : 'slide';
		$sanitized['autoplay_enabled'] = isset( $input['autoplay_enabled'] ) && $input['autoplay_enabled'] == '1' ? '1' : '0';
		$sanitized['autoplay_delay'] = isset( $input['autoplay_delay'] ) ? absint( $input['autoplay_delay'] ) : 3000;
		
		$sanitized['hero_heading'] = isset( $input['hero_heading'] ) ? sanitize_text_field( $input['hero_heading'] ) : '';
		$sanitized['hero_description'] = isset( $input['hero_description'] ) ? sanitize_textarea_field( $input['hero_description'] ) : '';
		$sanitized['cta_text'] = isset( $input['cta_text'] ) ? sanitize_text_field( $input['cta_text'] ) : '';
		$sanitized['cta_url'] = isset( $input['cta_url'] ) ? esc_url_raw( $input['cta_url'] ) : '';
		$api_key = isset( $input['unsplash_api_key'] ) ? sanitize_text_field( $input['unsplash_api_key'] ) : '';
		if ( $api_key === '********' ) {
			$sanitized['unsplash_api_key'] = isset( $this->options['unsplash_api_key'] ) ? $this->options['unsplash_api_key'] : '';
		} elseif ( ! empty( $api_key ) ) {
			$sanitized['unsplash_api_key'] = Dog_Swiper_Encryption::encrypt( $api_key );
		} else {
			$sanitized['unsplash_api_key'] = '';
		}
		$sanitized['custom_arrow_prev'] = isset( $input['custom_arrow_prev'] ) ? sanitize_text_field( $input['custom_arrow_prev'] ) : '';
		$sanitized['custom_arrow_next'] = isset( $input['custom_arrow_next'] ) ? sanitize_text_field( $input['custom_arrow_next'] ) : '';
		$sanitized['show_thumbnails'] = isset( $input['show_thumbnails'] ) && $input['show_thumbnails'] == '1' ? '1' : '0';
		$sanitized['thumbnail_shape'] = isset( $input['thumbnail_shape'] ) ? sanitize_text_field( $input['thumbnail_shape'] ) : 'square';

		// Clear transient when settings change to fetch new data immediately if needed
		delete_transient( 'dog_swiper_api_images' );

		return $sanitized;
	}

	public function print_section_info() {
		print 'Enter your slider configurations below:';
	}

	public function print_api_section_info() {
		print 'Enter your Unsplash API Access Key to fetch high-quality images. You can get one by creating an app at <a href="https://unsplash.com/developers" target="_blank">Unsplash Developers</a>.';
	}

	public function print_hero_section_info() {
		print 'Configure the text and button that overlay the slider:';
	}

	public function slides_count_callback() {
		$val = isset( $this->options['slides_count'] ) ? esc_attr( $this->options['slides_count'] ) : '5';
		printf(
			'<input type="number" id="slides_count" name="dog_swiper_options[slides_count]" value="%s" min="1" max="50" />',
			$val
		);
	}

	public function swiper_effect_callback() {
		$val = isset( $this->options['swiper_effect'] ) ? $this->options['swiper_effect'] : 'slide';
		$effects = array( 'slide', 'fade', 'cube', 'coverflow', 'flip' );
		echo '<select id="swiper_effect" name="dog_swiper_options[swiper_effect]">';
		foreach ( $effects as $effect ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( $effect ),
				selected( $val, $effect, false ),
				esc_html( ucfirst( $effect ) )
			);
		}
		echo '</select>';
	}

	public function autoplay_enabled_callback() {
		$val = isset( $this->options['autoplay_enabled'] ) ? $this->options['autoplay_enabled'] : '1';
		printf(
			'<input type="checkbox" id="autoplay_enabled" name="dog_swiper_options[autoplay_enabled]" value="1" %s />',
			checked( '1', $val, false )
		);
	}

	public function autoplay_delay_callback() {
		$val = isset( $this->options['autoplay_delay'] ) ? esc_attr( $this->options['autoplay_delay'] ) : '3000';
		printf(
			'<input type="number" id="autoplay_delay" name="dog_swiper_options[autoplay_delay]" value="%s" step="100" min="500" />',
			$val
		);
	}

	public function show_thumbnails_callback() {
		$val = isset( $this->options['show_thumbnails'] ) ? $this->options['show_thumbnails'] : '0';
		printf(
			'<input type="checkbox" id="show_thumbnails" name="dog_swiper_options[show_thumbnails]" value="1" %s />',
			checked( '1', $val, false )
		);
	}

	public function thumbnail_shape_callback() {
		$val = isset( $this->options['thumbnail_shape'] ) ? $this->options['thumbnail_shape'] : 'square';
		$shapes = array(
			'square' => 'Square',
			'round'  => 'Round',
		);
		echo '<select id="thumbnail_shape" name="dog_swiper_options[thumbnail_shape]">';
		foreach ( $shapes as $key => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $val, $key, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	public function hero_heading_callback() {
		$val = isset( $this->options['hero_heading'] ) ? esc_attr( $this->options['hero_heading'] ) : 'Adopt a furry friend!';
		printf(
			'<input type="text" id="hero_heading" name="dog_swiper_options[hero_heading]" value="%s" class="regular-text" />',
			$val
		);
	}

	public function hero_description_callback() {
		$val = isset( $this->options['hero_description'] ) ? esc_textarea( $this->options['hero_description'] ) : 'Discover the most adorable dogs from around the world.';
		printf(
			'<textarea id="hero_description" name="dog_swiper_options[hero_description]" class="large-text code" rows="3">%s</textarea>',
			$val
		);
	}

	public function cta_text_callback() {
		$val = isset( $this->options['cta_text'] ) ? esc_attr( $this->options['cta_text'] ) : 'Learn More';
		printf(
			'<input type="text" id="cta_text" name="dog_swiper_options[cta_text]" value="%s" class="regular-text" />',
			$val
		);
	}

	public function cta_url_callback() {
		$val = isset( $this->options['cta_url'] ) ? esc_url( $this->options['cta_url'] ) : '#';
		printf(
			'<input type="url" id="cta_url" name="dog_swiper_options[cta_url]" value="%s" class="regular-text" />',
			$val
		);
	}

	public function unsplash_api_key_callback() {
		$val = isset( $this->options['unsplash_api_key'] ) && ! empty( $this->options['unsplash_api_key'] ) ? '********' : '';
		printf(
			'<input type="password" id="unsplash_api_key" name="dog_swiper_options[unsplash_api_key]" value="%s" class="regular-text" placeholder="Enter API Key" />',
			$val
		);
	}

	public function print_arrows_section_info() {
		print 'Select WordPress Dashicons to replace the default Swiper navigation arrows:';
	}

	public function custom_arrow_prev_callback() {
		$val = isset( $this->options['custom_arrow_prev'] ) ? esc_attr( $this->options['custom_arrow_prev'] ) : '';
		$icons = array(
			'' => 'Default Swiper Arrow',
			'dashicons-arrow-left-alt2' => 'Solid Arrow Left',
			'dashicons-arrow-left-alt' => 'Thin Arrow Left',
			'dashicons-controls-back' => 'Skip Back',
		);
		echo '<select id="custom_arrow_prev" name="dog_swiper_options[custom_arrow_prev]">';
		foreach ( $icons as $class => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $class ), selected( $val, $class, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	public function custom_arrow_next_callback() {
		$val = isset( $this->options['custom_arrow_next'] ) ? esc_attr( $this->options['custom_arrow_next'] ) : '';
		$icons = array(
			'' => 'Default Swiper Arrow',
			'dashicons-arrow-right-alt2' => 'Solid Arrow Right',
			'dashicons-arrow-right-alt' => 'Thin Arrow Right',
			'dashicons-controls-forward' => 'Skip Forward',
		);
		echo '<select id="custom_arrow_next" name="dog_swiper_options[custom_arrow_next]">';
		foreach ( $icons as $class => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $class ), selected( $val, $class, false ), esc_html( $label ) );
		}
		echo '</select>';
	}
}
