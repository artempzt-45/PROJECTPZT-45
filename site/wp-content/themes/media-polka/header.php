<?php
/**
 * Шапка сайта.
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#content">Перейти к содержимому</a>

<header class="mp-site-header">
	<div class="mp-header-inner">
		<a class="mp-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Медиа-Полка — на главную">
			<span class="mp-brand-mark"><?php echo mp_logo_mark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span>Медиа-Полка</span>
		</a>

		<button class="mp-menu-toggle" type="button" data-mp-menu-toggle aria-expanded="false" aria-controls="mp-nav-wrap" aria-label="Открыть меню">
			<span></span>
		</button>

		<div class="mp-nav-wrap" id="mp-nav-wrap">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'mp-nav',
					'fallback_cb'    => 'mp_menu_fallback',
					'depth'          => 1,
				)
			);
			?>

			<div class="mp-header-actions">
				<?php if ( is_user_logged_in() ) : ?>
					<?php $mp_user = wp_get_current_user(); ?>
					<a class="mp-header-user" href="<?php echo esc_url( home_url( '/profil/' ) ); ?>">
						<?php echo get_avatar( $mp_user->ID, 30, '', $mp_user->display_name ); ?>
						<span><?php echo esc_html( $mp_user->display_name ); ?></span>
					</a>
					<a class="mp-btn mp-btn-sm mp-btn-ghost" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Выйти</a>
				<?php else : ?>
					<a class="mp-btn mp-btn-sm mp-btn-ghost" href="<?php echo esc_url( home_url( '/vhod/' ) ); ?>">Войти</a>
					<a class="mp-btn mp-btn-sm" href="<?php echo esc_url( home_url( '/vhod/' ) ); ?>">Регистрация</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</header>

<main id="content" class="mp-main">
