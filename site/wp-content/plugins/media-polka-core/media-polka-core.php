<?php
/**
 * Plugin Name: Медиа-Полка — ядро
 * Plugin URI: http://localhost/mediapolka
 * Description: Личный трекер книг, фильмов, сериалов и игр: поиск по внешним API, личная полка, оценки, заметки и статистика.
 * Version: 1.0.0
 * Author: Артём Бысов
 * Text Domain: media-polka
 * Requires at least: 6.2
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MP_VERSION', '1.0.0' );
define( 'MP_FILE', __FILE__ );
define( 'MP_DIR', plugin_dir_path( __FILE__ ) );
define( 'MP_URL', plugin_dir_url( __FILE__ ) );

require_once MP_DIR . 'includes/mp-functions.php';
require_once MP_DIR . 'includes/class-mp-db.php';
require_once MP_DIR . 'includes/class-mp-api.php';
require_once MP_DIR . 'includes/class-mp-auth.php';
require_once MP_DIR . 'includes/class-mp-shortcodes.php';
require_once MP_DIR . 'includes/class-mp-admin.php';

register_activation_hook( __FILE__, array( 'MP_DB', 'install' ) );

add_action(
	'plugins_loaded',
	static function () {
		MP_DB::maybe_upgrade();

		new MP_API();
		new MP_Auth();
		new MP_Shortcodes();

		if ( is_admin() ) {
			new MP_Admin();
		}
	}
);

/**
 * Front-end assets.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style(
			'mp-fonts',
			'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Unbounded:wght@500;600;700&display=swap',
			array(),
			null
		);

		$css_ver = (string) filemtime( MP_DIR . 'assets/css/mp.css' );
		$js_ver  = (string) filemtime( MP_DIR . 'assets/js/mp.js' );

		wp_enqueue_style( 'mp-style', MP_URL . 'assets/css/mp.css', array( 'mp-fonts' ), $css_ver );
		wp_enqueue_script( 'mp-app', MP_URL . 'assets/js/mp.js', array(), $js_ver, true );

		$user = wp_get_current_user();

		wp_localize_script(
			'mp-app',
			'MP_DATA',
			array(
				'rest'        => esc_url_raw( rest_url( 'mp/v1/' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'loggedIn'    => is_user_logged_in(),
				'userName'    => is_user_logged_in() ? $user->display_name : '',
				'homeUrl'     => esc_url_raw( home_url( '/' ) ),
				'searchUrl'   => esc_url_raw( home_url( '/poisk/' ) ),
				'libraryUrl'  => esc_url_raw( home_url( '/moya-polka/' ) ),
				'profileUrl'  => esc_url_raw( home_url( '/profil/' ) ),
				'loginUrl'    => esc_url_raw( home_url( '/vhod/' ) ),
				'logoutUrl'   => esc_url_raw( wp_logout_url( home_url( '/' ) ) ),
				'i18n'        => array(
					'loading'        => 'Загружаем…',
					'nothingFound'   => 'Ничего не нашлось. Попробуйте другой запрос.',
					'error'          => 'Что-то пошло не так. Попробуйте ещё раз.',
					'added'          => 'Добавлено на полку',
					'exists'         => 'Это уже есть на вашей полке',
					'saved'          => 'Изменения сохранены',
					'deleted'        => 'Запись удалена',
					'confirmDelete'  => 'Удалить эту запись с полки?',
					'loginRequired'  => 'Войдите, чтобы открыть личную полку.',
					'emptyLibrary'   => 'Полка пока пуста. Найдите первую книгу, фильм, сериал или игру.',
					'searchHint'     => 'Например: «Мастер и Маргарита», «Интерстеллар», «Ведьмак 3»',
					'all'            => 'Все',
					'noRating'       => 'Без оценки',
					'ratings'        => 'оценок',
					'notes'          => 'заметок',
					'items'          => 'записей',
				),
			)
		);
	}
);

/**
 * Add helpful body classes.
 */
add_filter(
	'body_class',
	static function ( $classes ) {
		$classes[] = is_user_logged_in() ? 'mp-logged-in' : 'mp-logged-out';
		return $classes;
	}
);

/**
 * Скрыть публичный список пользователей WordPress REST API от гостей.
 */
add_filter(
	'rest_endpoints',
	static function ( $endpoints ) {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}

		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}

		return $endpoints;
	}
);

/**
 * Hide the admin bar on the public part of the site to keep the interface clean.
 */
add_filter(
	'show_admin_bar',
	static function ( $show ) {
		if ( ! is_admin() ) {
			return false;
		}
		return $show;
	}
);
