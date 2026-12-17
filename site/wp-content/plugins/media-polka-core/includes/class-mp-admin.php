<?php
/**
 * Административная панель «Медиа-Полки».
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Класс MP_Admin.
 */
class MP_Admin {

	/**
	 * Конструктор.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'dashboard_widget' ) );
	}

	/**
	 * Меню.
	 */
	public function menu(): void {
		add_menu_page(
			'Медиа-Полка',
			'Медиа-Полка',
			'manage_options',
			'mp-library',
			array( $this, 'render' ),
			'dashicons-book-alt',
			26
		);
	}

	/**
	 * Виджет на дашборде.
	 */
	public function dashboard_widget(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'mp_dashboard',
			'Медиа-Полка',
			function () {
				global $wpdb;
				$library = MP_DB::library_table();
				$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$library}" );
				$users   = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM {$library}" );
				$rated   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$library} WHERE rating IS NOT NULL" );
				?>
				<p>Записей на полках: <strong><?php echo esc_html( (string) $total ); ?></strong></p>
				<p>Пользователей с записями: <strong><?php echo esc_html( (string) $users ); ?></strong></p>
				<p>Оценок: <strong><?php echo esc_html( (string) $rated ); ?></strong></p>
				<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mp-library' ) ); ?>">Открыть библиотеку</a></p>
				<?php
			}
		);
	}

	/**
	 * Страница библиотеки.
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Недостаточно прав.' );
		}

		$type   = isset( $_GET['mp_type'] ) ? sanitize_key( wp_unslash( $_GET['mp_type'] ) ) : 'all';
		$user   = isset( $_GET['mp_user'] ) ? absint( $_GET['mp_user'] ) : 0;
		$q      = isset( $_GET['mp_q'] ) ? sanitize_text_field( wp_unslash( $_GET['mp_q'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$limit  = 50;
		$offset = ( $paged - 1 ) * $limit;

		$items = MP_DB::get_all_items(
			array(
				'type'   => $type,
				'user'   => $user,
				'q'      => $q,
				'limit'  => $limit,
				'offset' => $offset,
			)
		);

		$total = MP_DB::count_all_items(
			array(
				'type' => $type,
				'user' => $user,
				'q'    => $q,
			)
		);

		$users = get_users( array( 'orderby' => 'display_name', 'order' => 'ASC' ) );

		?>
		<div class="wrap">
			<h1>Медиа-Полка</h1>
			<p>Все записи пользователей. Оценки и заметки предназначены только владельцам аккаунтов; администратор видит их для сопровождения системы.</p>

			<form method="get" style="margin:16px 0;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
				<input type="hidden" name="page" value="mp-library">
				<label>Тип:
					<select name="mp_type">
						<option value="all" <?php selected( $type, 'all' ); ?>>Все</option>
						<option value="book" <?php selected( $type, 'book' ); ?>>Книги</option>
						<option value="screen" <?php selected( $type, 'screen' ); ?>>Фильмы и сериалы</option>
						<option value="game" <?php selected( $type, 'game' ); ?>>Игры</option>
					</select>
				</label>
				<label>Поиск:
					<input type="search" name="mp_q" value="<?php echo esc_attr( $q ); ?>" placeholder="Название или автор">
				</label>
				<label>Пользователь:
					<select name="mp_user">
						<option value="0">Все</option>
						<?php foreach ( $users as $u ) : ?>
							<option value="<?php echo esc_attr( (string) $u->ID ); ?>" <?php selected( $user, $u->ID ); ?>><?php echo esc_html( $u->display_name . ' (' . $u->user_login . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button class="button">Фильтровать</button>
			</form>

			<table class="widefat striped">
				<thead>
					<tr>
						<th>ID</th>
						<th>Пользователь</th>
						<th>Тип</th>
						<th>Название</th>
						<th>Автор / создатель</th>
						<th>Год</th>
						<th>Статус</th>
						<th>Оценка</th>
						<th>Дата оценки</th>
						<th>Заметка</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $items ) : ?>
						<tr><td colspan="10">Записей нет.</td></tr>
					<?php else : ?>
						<?php foreach ( $items as $item ) : ?>
							<tr>
								<td><?php echo esc_html( (string) $item['id'] ); ?></td>
								<td><?php echo esc_html( ( $item['display_name'] ?? '' ) . ' (' . ( $item['user_login'] ?? '' ) . ')' ); ?></td>
								<td><?php echo esc_html( $item['type_label'] ); ?></td>
								<td><strong><?php echo esc_html( $item['title'] ); ?></strong></td>
								<td><?php echo esc_html( $item['creator'] ); ?></td>
								<td><?php echo esc_html( $item['year'] ); ?></td>
								<td><?php echo esc_html( $item['status_label'] ); ?></td>
								<td><?php echo esc_html( $item['rating_text'] ); ?></td>
								<td><?php echo esc_html( $item['rated_at_display'] ); ?></td>
								<td><?php echo esc_html( mp_excerpt( (string) $item['comment'], 80 ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<?php
			$pages = max( 1, (int) ceil( $total / $limit ) );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => add_query_arg( 'paged', '%#%' ),
							'format'    => '',
							'prev_text' => '&laquo;',
							'next_text' => '&raquo;',
							'total'     => $pages,
							'current'   => $paged,
						)
					)
				);
				echo '</div></div>';
			}
			?>
		</div>
		<?php
	}
}
