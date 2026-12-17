<?php
/**
 * Шаблон страницы.
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<?php
while ( have_posts() ) :
	the_post();
	the_content();
endwhile;
?>
<?php
get_footer();
