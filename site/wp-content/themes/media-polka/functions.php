<?php
/**
 * Функции дочерней темы «Медиа-Полка».
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Поддержка возможностей темы.
 */
function mp_theme_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

	register_nav_menus(
		array(
			'primary' => 'Главное меню',
			'footer'  => 'Меню в подвале',
		)
	);
}
add_action( 'after_setup_theme', 'mp_theme_setup' );

/**
 * Стили темы.
 */
function mp_theme_styles(): void {
	wp_enqueue_style(
		'mp-fonts',
		'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Unbounded:wght@500;600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style( 'hello-elementor', get_template_directory_uri() . '/style.css', array(), wp_get_theme( 'hello-elementor' )->get( 'Version' ) );
	wp_enqueue_style(
		'media-polka',
		get_stylesheet_uri(),
		array( 'hello-elementor', 'mp-fonts' ),
		(string) filemtime( get_stylesheet_directory() . '/style.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'mp_theme_styles', 5 );

/**
 * Меню по умолчанию, если меню ещё не создано.
 */
function mp_menu_fallback(): void {
	$items = array(
		'/'            => 'Главная',
		'/poisk/'      => 'Поиск',
		'/moya-polka/' => 'Моя полка',
		'/o-proekte/'  => 'О проекте',
	);

	echo '<ul class="mp-nav">';
	foreach ( $items as $path => $label ) {
		echo '<li><a href="' . esc_url( home_url( $path ) ) . '">' . esc_html( $label ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Логотип-марка.
 *
 * @return string
 */
function mp_logo_mark(): string {
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
		'<path d="M5 4.5A2.5 2.5 0 0 1 7.5 2H20v17H7.5A2.5 2.5 0 0 0 5 21.5v-17Z"/>' .
		'<path d="M5 18.5A2.5 2.5 0 0 1 7.5 16H20"/>' .
		'<path d="m14 7 3 2-3 2V7Z" fill="currentColor" stroke="none"/>' .
		'</svg>';
}
