<?php
/**
 * Solenne theme setup.
 */

defined( 'ABSPATH' ) || exit;

define( 'SOLENNE_THEME_VERSION', '1.0.0' );

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'editor-styles' );
		add_editor_style( array( solenne_fonts_url(), 'assets/css/main.css' ) );
		add_theme_support( 'responsive-embeds' );
		remove_theme_support( 'core-block-patterns' );
	}
);

function solenne_fonts_url(): string {
	return 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Manrope:wght@400;500;600;700&display=swap';
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$v = SOLENNE_THEME_VERSION;
		wp_enqueue_style( 'solenne-fonts', solenne_fonts_url(), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		wp_enqueue_style( 'solenne', get_theme_file_uri( 'assets/css/main.css' ), array(), $v );

		wp_register_script( 'gsap', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js', array(), '3.12.5', array( 'in_footer' => true ) );
		wp_register_script( 'gsap-scrolltrigger', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js', array( 'gsap' ), '3.12.5', array( 'in_footer' => true ) );
		wp_register_script( 'lenis', 'https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js', array(), '1.1.13', array( 'in_footer' => true ) );
		wp_enqueue_script( 'solenne', get_theme_file_uri( 'assets/js/main.js' ), array( 'gsap', 'gsap-scrolltrigger', 'lenis' ), $v, array( 'in_footer' => true ) );
		wp_enqueue_script( 'solenne-fx', get_theme_file_uri( 'assets/js/fx.js' ), array( 'solenne' ), $v, array( 'in_footer' => true ) );
	}
);

add_action(
	'wp_head',
	static function () {
		echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="preconnect" href="https://cdn.jsdelivr.net">' . "\n";
		echo '<meta name="theme-color" content="#0e0e0c">' . "\n";
		// Arriving from a residence card: keep the expanded photo on screen from the very first paint (see main.js).
		echo "<script>(function(){try{var s=sessionStorage.getItem('s-expand');if(!s)return;sessionStorage.removeItem('s-expand');var h=document.documentElement;h.classList.add('s-arriving','s-seen','is-loaded');h.dataset.arrive=s;h.style.setProperty('--s-arrive','url(\"'+s.replace(/\"/g,'')+'\")');}catch(e){}})();</script>\n";
	},
	1
);

/* Preloader + page-transition curtain + cursor live outside the block tree so they never flash. */
add_action(
	'wp_body_open',
	static function () {
		?>
		<div class="s-preloader" aria-hidden="true"><div class="s-preloader__inner"><span class="s-preloader__word">Solenne</span><span class="s-preloader__count" data-s-count-load>0</span></div></div>
		<div class="s-curtain" aria-hidden="true"></div>
		<div class="s-cursor" aria-hidden="true"><span class="s-cursor__label"></span></div>
		<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'solenne' ); ?></a>
		<?php
	}
);

add_action(
	'init',
	static function () {
		register_block_pattern_category( 'solenne', array( 'label' => __( 'Solenne', 'solenne' ) ) );
		register_block_style( 'core/group', array( 'name' => 'dark', 'label' => __( 'Dark section', 'solenne' ) ) );
		register_block_style( 'core/image', array( 'name' => 'parallax', 'label' => __( 'Parallax', 'solenne' ) ) );
		register_block_style( 'core/heading', array( 'name' => 'reveal', 'label' => __( 'Reveal on scroll', 'solenne' ) ) );
		register_block_style( 'core/paragraph', array( 'name' => 'eyebrow', 'label' => __( 'Eyebrow', 'solenne' ) ) );
		register_block_style( 'core/button', array( 'name' => 'ghost', 'label' => __( 'Ghost', 'solenne' ) ) );
	}
);

/* Body classes the CSS/JS rely on. */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( is_front_page() ) {
			$classes[] = 's-has-hero';
		}
		return $classes;
	}
);

/* Excerpts: shorter and without "[…]". */
add_filter( 'excerpt_length', static fn() => 26 );
add_filter( 'excerpt_more', static fn() => '…' );
