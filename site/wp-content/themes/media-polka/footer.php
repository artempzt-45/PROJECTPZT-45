<?php
/**
 * Подвал сайта.
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
</main>

<footer class="mp-site-footer">
	<div class="mp-footer-inner">
		<div class="mp-footer-brand">
			<a class="mp-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<span class="mp-brand-mark"><?php echo mp_logo_mark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span>Медиа-Полка</span>
			</a>
			<p>Личный трекер книг, фильмов, сериалов и игр. Собирайте коллекцию, ставьте оценки и оставляйте заметки — без чужих мнений и публичных рейтингов.</p>
		</div>

		<div class="mp-footer-col">
			<h4>Разделы</h4>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Главная</a></li>
				<li><a href="<?php echo esc_url( home_url( '/poisk/' ) ); ?>">Поиск</a></li>
				<li><a href="<?php echo esc_url( home_url( '/moya-polka/' ) ); ?>">Моя полка</a></li>
			</ul>
		</div>

		<div class="mp-footer-col">
			<h4>О проекте</h4>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/o-proekte/' ) ); ?>">О «Медиа-Полке»</a></li>
				<li><a href="<?php echo esc_url( home_url( '/profil/' ) ); ?>">Профиль</a></li>
				<li><span>WordPress + Elementor</span></li>
				<li><span>Учебная практика, 2026</span></li>
			</ul>
		</div>
	</div>

	<div class="mp-footer-bottom">
		<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Медиа-Полка</span>
		<span>Оценки и комментарии видны только владельцу аккаунта</span>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
