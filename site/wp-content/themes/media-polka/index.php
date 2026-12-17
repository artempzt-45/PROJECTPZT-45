<?php
/**
 * Основной шаблон.
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="mp-app">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article <?php post_class( 'mp-prose' ); ?>>
				<h1><?php the_title(); ?></h1>
				<?php the_content(); ?>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<div class="mp-empty">
			<div class="mp-empty-icon"><?php echo mp_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<h3>Страница не найдена</h3>
			<p>Проверьте адрес или вернитесь на главную.</p>
			<a class="mp-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>">На главную</a>
		</div>
	<?php endif; ?>
</div>
<?php
get_footer();
