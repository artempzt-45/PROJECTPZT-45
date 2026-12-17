<?php
/**
 * Работа с базой данных «Медиа-Полки».
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Класс MP_DB.
 */
class MP_DB {

	/**
	 * Версия схемы.
	 */
	public const VERSION = '1.0.0';

	/**
	 * Имя таблицы типов.
	 *
	 * @return string
	 */
	public static function types_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mp_types';
	}

	/**
	 * Имя таблицы статусов.
	 *
	 * @return string
	 */
	public static function statuses_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mp_statuses';
	}

	/**
	 * Имя таблицы библиотеки.
	 *
	 * @return string
	 */
	public static function library_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'mp_library';
	}

	/**
	 * Установка/обновление схемы.
	 */
	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$types           = self::types_table();
		$statuses        = self::statuses_table();
		$library         = self::library_table();

		$sql = array();

		$sql[] = "CREATE TABLE {$types} (
			id tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
			code varchar(20) NOT NULL,
			title varchar(50) NOT NULL,
			color varchar(20) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			UNIQUE KEY code (code)
		) {$charset_collate};";

		$sql[] = "CREATE TABLE {$statuses} (
			id tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
			code varchar(20) NOT NULL,
			title varchar(50) NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY code (code)
		) {$charset_collate};";

		$sql[] = "CREATE TABLE {$library} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			type_id tinyint(3) unsigned NOT NULL,
			status_id tinyint(3) unsigned NOT NULL,
			external_id varchar(190) NOT NULL,
			source varchar(30) NOT NULL DEFAULT '',
			title varchar(255) NOT NULL,
			creator varchar(255) NOT NULL DEFAULT '',
			year varchar(20) NOT NULL DEFAULT '',
			cover_url text NULL,
			description longtext NULL,
			external_url text NULL,
			rating tinyint(3) unsigned NULL,
			comment text NULL,
			rated_at date NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY user_item (user_id,type_id,external_id),
			KEY user_type (user_id,type_id),
			KEY user_status (user_id,status_id),
			KEY rated_at (rated_at)
		) {$charset_collate};";

		foreach ( $sql as $query ) {
			dbDelta( $query );
		}

		self::seed_dictionaries();

		update_option( 'mp_db_version', self::VERSION );
	}

	/**
	 * Обновление при изменении версии.
	 */
	public static function maybe_upgrade(): void {
		if ( get_option( 'mp_db_version' ) !== self::VERSION ) {
			self::install();
		}
	}

	/**
	 * Заполнение справочников.
	 */
	private static function seed_dictionaries(): void {
		global $wpdb;

		$types = array(
			array( 'code' => 'book', 'title' => 'Книга', 'color' => '#e8b45a' ),
			array( 'code' => 'movie', 'title' => 'Фильм', 'color' => '#5aa9e6' ),
			array( 'code' => 'series', 'title' => 'Сериал', 'color' => '#7cc7ff' ),
			array( 'code' => 'game', 'title' => 'Игра', 'color' => '#b07cff' ),
		);

		$statuses = array(
			array( 'code' => 'planned', 'title' => 'В планах' ),
			array( 'code' => 'in_progress', 'title' => 'В процессе' ),
			array( 'code' => 'done', 'title' => 'Завершено' ),
			array( 'code' => 'dropped', 'title' => 'Брошено' ),
		);

		$table = self::types_table();
		foreach ( $types as $row ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE code = %s", $row['code'] ) );
			if ( ! $exists ) {
				$wpdb->insert( $table, $row, array( '%s', '%s', '%s' ) );
			}
		}

		$table = self::statuses_table();
		foreach ( $statuses as $row ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE code = %s", $row['code'] ) );
			if ( ! $exists ) {
				$wpdb->insert( $table, $row, array( '%s', '%s' ) );
			}
		}
	}

	/**
	 * Справочник типов.
	 *
	 * @return array<string,array>
	 */
	public static function types(): array {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}

		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::types_table() . ' ORDER BY id ASC', ARRAY_A );
		$cache = array();
		foreach ( $rows as $row ) {
			$cache[ $row['code'] ] = $row;
		}

		return $cache;
	}

	/**
	 * Справочник статусов.
	 *
	 * @return array<string,array>
	 */
	public static function statuses(): array {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}

		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::statuses_table() . ' ORDER BY id ASC', ARRAY_A );
		$cache = array();
		foreach ( $rows as $row ) {
			$cache[ $row['code'] ] = $row;
		}

		return $cache;
	}

	/**
	 * ID типа по коду.
	 *
	 * @param string $code Код.
	 * @return int
	 */
	public static function type_id( string $code ): int {
		$types = self::types();
		return isset( $types[ $code ] ) ? (int) $types[ $code ]['id'] : 0;
	}

	/**
	 * ID статуса по коду.
	 *
	 * @param string $code Код.
	 * @return int
	 */
	public static function status_id( string $code ): int {
		$statuses = self::statuses();
		return isset( $statuses[ $code ] ) ? (int) $statuses[ $code ]['id'] : 0;
	}

	/**
	 * Получить записи пользователя.
	 *
	 * @param int   $user_id ID пользователя.
	 * @param array $args    Фильтры.
	 * @return array
	 */
	public static function get_items( int $user_id, array $args = array() ): array {
		global $wpdb;

		$defaults = array(
			'type'   => 'all',
			'status' => 'all',
			'sort'   => 'recent',
			'q'      => '',
			'limit'  => 200,
			'offset' => 0,
		);

		$args = wp_parse_args( $args, $defaults );

		$where  = array( 'l.user_id = %d' );
		$params = array( $user_id );

		if ( 'all' !== $args['type'] && '' !== $args['type'] ) {
			if ( 'screen' === $args['type'] ) {
				$where[] = "t.code IN ('movie','series')";
			} else {
				$where[]  = 't.code = %s';
				$params[] = $args['type'];
			}
		}

		if ( 'all' !== $args['status'] && '' !== $args['status'] ) {
			$where[]  = 's.code = %s';
			$params[] = $args['status'];
		}

		$q = trim( (string) $args['q'] );
		if ( '' !== $q ) {
			$like     = '%' . $wpdb->esc_like( $q ) . '%';
			$where[]  = '(l.title LIKE %s OR l.creator LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}

		$order_by = 'l.created_at DESC, l.id DESC';
		switch ( $args['sort'] ) {
			case 'rating':
				$order_by = 'l.rating IS NULL ASC, l.rating DESC, l.created_at DESC';
				break;
			case 'title':
				$order_by = 'l.title ASC';
				break;
			case 'year':
				$order_by = 'l.year DESC, l.title ASC';
				break;
			case 'updated':
				$order_by = 'l.updated_at DESC, l.id DESC';
				break;
			case 'recent':
			default:
				$order_by = 'l.created_at DESC, l.id DESC';
				break;
		}

		$limit  = max( 1, min( 500, (int) $args['limit'] ) );
		$offset = max( 0, (int) $args['offset'] );

		$sql = 'SELECT l.*, t.code AS item_type, t.title AS type_title, t.color AS type_color, s.code AS status, s.title AS status_title
			FROM ' . self::library_table() . ' l
			INNER JOIN ' . self::types_table() . ' t ON t.id = l.type_id
			INNER JOIN ' . self::statuses_table() . ' s ON s.id = l.status_id
			WHERE ' . implode( ' AND ', $where ) . '
			ORDER BY ' . $order_by . '
			LIMIT %d OFFSET %d';

		$params[] = $limit;
		$params[] = $offset;

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		return array_map( array( __CLASS__, 'format_row' ), $rows ?: array() );
	}

	/**
	 * Получить одну запись.
	 *
	 * @param int $id      ID записи.
	 * @param int $user_id ID пользователя.
	 * @return array|null
	 */
	public static function get_item( int $id, int $user_id ): ?array {
		global $wpdb;

		$sql = 'SELECT l.*, t.code AS item_type, t.title AS type_title, t.color AS type_color, s.code AS status, s.title AS status_title
			FROM ' . self::library_table() . ' l
			INNER JOIN ' . self::types_table() . ' t ON t.id = l.type_id
			INNER JOIN ' . self::statuses_table() . ' s ON s.id = l.status_id
			WHERE l.id = %d AND l.user_id = %d';

		$row = $wpdb->get_row( $wpdb->prepare( $sql, $id, $user_id ), ARRAY_A );

		return $row ? self::format_row( $row ) : null;
	}

	/**
	 * Добавить запись.
	 *
	 * @param int   $user_id ID пользователя.
	 * @param array $data    Данные.
	 * @return int|WP_Error
	 */
	public static function add_item( int $user_id, array $data ) {
		global $wpdb;

		$type   = sanitize_key( $data['type'] ?? '' );
		$status = sanitize_key( $data['status'] ?? 'planned' );
		$type_id   = self::type_id( $type );
		$status_id = self::status_id( $status );

		if ( ! $type_id ) {
			return new WP_Error( 'mp_bad_type', 'Неизвестный тип записи.', array( 'status' => 400 ) );
		}

		if ( ! $status_id ) {
			return new WP_Error( 'mp_bad_status', 'Неизвестный статус.', array( 'status' => 400 ) );
		}

		$external_id = sanitize_text_field( (string) ( $data['external_id'] ?? '' ) );
		$title       = sanitize_text_field( (string) ( $data['title'] ?? '' ) );

		if ( '' === $external_id || '' === $title ) {
			return new WP_Error( 'mp_bad_item', 'Не хватает данных о записи.', array( 'status' => 400 ) );
		}

		$existing = self::find_duplicate( $user_id, $type_id, $external_id );
		if ( $existing ) {
			return self::duplicate_error( (int) $existing );
		}

		$rating = self::normalize_rating( $data['rating'] ?? null );
		if ( is_wp_error( $rating ) ) {
			return $rating;
		}

		$comment  = sanitize_textarea_field( (string) ( $data['comment'] ?? '' ) );
		$rated_at = self::normalize_rated_at( $data['rated_at'] ?? '', $rating, $comment );
		if ( is_wp_error( $rated_at ) ) {
			return $rated_at;
		}

		$now = current_time( 'mysql' );

		$row = array(
			'user_id'      => $user_id,
			'type_id'      => $type_id,
			'status_id'    => $status_id,
			'external_id'  => $external_id,
			'source'       => sanitize_key( (string) ( $data['source'] ?? '' ) ),
			'title'        => $title,
			'creator'      => sanitize_text_field( (string) ( $data['creator'] ?? '' ) ),
			'year'         => sanitize_text_field( (string) ( $data['year'] ?? '' ) ),
			'cover_url'    => esc_url_raw( (string) ( $data['cover'] ?? '' ) ),
			'description'  => sanitize_textarea_field( (string) ( $data['description'] ?? '' ) ),
			'external_url' => esc_url_raw( (string) ( $data['external_url'] ?? '' ) ),
			'rating'       => $rating,
			'comment'      => $comment,
			'rated_at'     => $rated_at,
			'created_at'   => $now,
			'updated_at'   => $now,
		);

		$formats = array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' );

		$inserted = $wpdb->insert( self::library_table(), $row, $formats );

		if ( ! $inserted ) {
			// Параллельный запрос мог успеть вставить ту же запись: уникальный индекс.
			$existing = self::find_duplicate( $user_id, $type_id, $external_id );
			if ( $existing ) {
				return self::duplicate_error( (int) $existing );
			}
			return new WP_Error( 'mp_db_error', 'Не удалось сохранить запись.', array( 'status' => 500 ) );
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Найти существующую запись по уникальному ключу.
	 *
	 * @param int    $user_id     ID пользователя.
	 * @param int    $type_id     ID типа.
	 * @param string $external_id Внешний идентификатор.
	 * @return int|null
	 */
	private static function find_duplicate( int $user_id, int $type_id, string $external_id ): ?int {
		global $wpdb;

		$id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . self::library_table() . ' WHERE user_id = %d AND type_id = %d AND external_id = %s',
				$user_id,
				$type_id,
				$external_id
			)
		);

		return $id ? (int) $id : null;
	}

	/**
	 * Ошибка дубликата записи.
	 *
	 * @param int $id ID существующей записи.
	 * @return WP_Error
	 */
	private static function duplicate_error( int $id ): WP_Error {
		return new WP_Error(
			'mp_exists',
			'Эта запись уже есть на вашей полке.',
			array(
				'status' => 409,
				'id'     => $id,
			)
		);
	}

	/**
	 * Обновить запись.
	 *
	 * @param int   $id      ID записи.
	 * @param int   $user_id ID пользователя.
	 * @param array $data    Данные.
	 * @return array|WP_Error
	 */
	public static function update_item( int $id, int $user_id, array $data ) {
		global $wpdb;

		$current = self::get_item( $id, $user_id );
		if ( ! $current ) {
			return new WP_Error( 'mp_not_found', 'Запись не найдена.', array( 'status' => 404 ) );
		}

		$update = array();
		$format = array();

		if ( isset( $data['status'] ) ) {
			$status_id = self::status_id( sanitize_key( (string) $data['status'] ) );
			if ( ! $status_id ) {
				return new WP_Error( 'mp_bad_status', 'Неизвестный статус.', array( 'status' => 400 ) );
			}
			$update['status_id'] = $status_id;
			$format[]            = '%d';
		}

		$rating_set  = array_key_exists( 'rating', $data );
		$comment_set = array_key_exists( 'comment', $data );

		$rating = $rating_set ? self::normalize_rating( $data['rating'] ) : $current['rating'];
		if ( is_wp_error( $rating ) ) {
			return $rating;
		}

		$comment = $comment_set ? sanitize_textarea_field( (string) $data['comment'] ) : (string) ( $current['comment'] ?? '' );

		if ( $rating_set ) {
			$update['rating'] = $rating;
			$format[]         = '%d';
		}

		if ( $comment_set ) {
			$update['comment'] = $comment;
			$format[]          = '%s';
		}

		$final_rating  = $rating_set ? $rating : $current['rating'];
		$final_comment = $comment;
		$date_provided = array_key_exists( 'rated_at', $data );

		if ( null === $final_rating && '' === $final_comment ) {
			// Нет ни оценки, ни заметки — дата оценки не должна «залипать».
			if ( ! empty( $current['rated_at'] ) ) {
				$update['rated_at'] = null;
				$format[]           = '%s';
			}
		} elseif ( $date_provided ) {
			$rated_at = trim( (string) ( $data['rated_at'] ?? '' ) );
			if ( '' === $rated_at ) {
				$rated_at = current_time( 'Y-m-d' );
			} elseif ( ! mp_is_valid_date( $rated_at ) ) {
				return new WP_Error( 'mp_bad_date', 'Некорректная дата оценки.', array( 'status' => 400 ) );
			}
			$update['rated_at'] = $rated_at;
			$format[]           = '%s';
		} elseif ( ( $rating_set || $comment_set ) && empty( $current['rated_at'] ) ) {
			$update['rated_at'] = current_time( 'Y-m-d' );
			$format[]           = '%s';
		}

		if ( ! $update ) {
			return $current;
		}

		$update['updated_at'] = current_time( 'mysql' );
		$format[]             = '%s';

		$where = array(
			'id'      => $id,
			'user_id' => $user_id,
		);

		$result = $wpdb->update( self::library_table(), $update, $where, $format, array( '%d', '%d' ) );

		if ( false === $result ) {
			return new WP_Error( 'mp_db_error', 'Не удалось обновить запись.', array( 'status' => 500 ) );
		}

		return self::get_item( $id, $user_id );
	}

	/**
	 * Удалить запись.
	 *
	 * @param int $id      ID.
	 * @param int $user_id Пользователь.
	 * @return bool|WP_Error
	 */
	public static function delete_item( int $id, int $user_id ) {
		global $wpdb;

		$deleted = $wpdb->delete(
			self::library_table(),
			array(
				'id'      => $id,
				'user_id' => $user_id,
			),
			array( '%d', '%d' )
		);

		if ( ! $deleted ) {
			return new WP_Error( 'mp_not_found', 'Запись не найдена.', array( 'status' => 404 ) );
		}

		return true;
	}

	/**
	 * Статистика пользователя.
	 *
	 * @param int $user_id ID пользователя.
	 * @return array
	 */
	public static function stats( int $user_id ): array {
		global $wpdb;

		$library = self::library_table();
		$types   = self::types_table();
		$status  = self::statuses_table();

		$totals = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total,
					SUM(CASE WHEN rating IS NOT NULL THEN 1 ELSE 0 END) AS rated,
					ROUND(AVG(rating), 1) AS avg_rating,
					SUM(CASE WHEN comment IS NOT NULL AND comment <> '' THEN 1 ELSE 0 END) AS comments
				FROM {$library} WHERE user_id = %d",
				$user_id
			),
			ARRAY_A
		);

		$by_type_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.code, t.title, t.color, COUNT(l.id) AS total,
					SUM(CASE WHEN l.rating IS NOT NULL THEN 1 ELSE 0 END) AS rated,
					ROUND(AVG(l.rating), 1) AS avg_rating
				FROM {$library} l
				INNER JOIN {$types} t ON t.id = l.type_id
				WHERE l.user_id = %d
				GROUP BY t.id, t.code, t.title, t.color
				ORDER BY t.id ASC",
				$user_id
			),
			ARRAY_A
		);

		$by_status_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.code, s.title, COUNT(l.id) AS total
				FROM {$library} l
				INNER JOIN {$status} s ON s.id = l.status_id
				WHERE l.user_id = %d
				GROUP BY s.id, s.code, s.title
				ORDER BY s.id ASC",
				$user_id
			),
			ARRAY_A
		);

		$rating_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT rating, COUNT(*) AS total FROM {$library}
				WHERE user_id = %d AND rating IS NOT NULL
				GROUP BY rating ORDER BY rating ASC",
				$user_id
			),
			ARRAY_A
		);

		$recent = self::get_items( $user_id, array( 'limit' => 5, 'sort' => 'updated' ) );

		$by_type = array();
		foreach ( array( 'book', 'movie', 'series', 'game' ) as $code ) {
			$by_type[ $code ] = array(
				'code'       => $code,
				'title'      => mp_type_label( $code, true ),
				'color'      => mp_type_color( $code ),
				'total'      => 0,
				'rated'      => 0,
				'avg_rating' => null,
			);
		}
		foreach ( $by_type_rows as $row ) {
			$by_type[ $row['code'] ] = array(
				'code'       => $row['code'],
				'title'      => mp_type_label( $row['code'], true ),
				'color'      => mp_type_color( $row['code'] ),
				'total'      => (int) $row['total'],
				'rated'      => (int) $row['rated'],
				'avg_rating' => null !== $row['avg_rating'] ? (float) $row['avg_rating'] : null,
			);
		}

		$groups = array(
			'book'  => array(
				'code'  => 'book',
				'title' => 'Книги',
				'color' => mp_type_color( 'book' ),
				'total' => $by_type['book']['total'],
			),
			'movie' => array(
				'code'  => 'movie',
				'title' => 'Фильмы и сериалы',
				'color' => mp_type_color( 'movie' ),
				'total' => $by_type['movie']['total'] + $by_type['series']['total'],
			),
			'game'  => array(
				'code'  => 'game',
				'title' => 'Игры',
				'color' => mp_type_color( 'game' ),
				'total' => $by_type['game']['total'],
			),
		);

		$by_status = array();
		foreach ( mp_statuses() as $code => $title ) {
			$by_status[ $code ] = array(
				'code'  => $code,
				'title' => $title,
				'total' => 0,
			);
		}
		foreach ( $by_status_rows as $row ) {
			$by_status[ $row['code'] ] = array(
				'code'  => $row['code'],
				'title' => $row['title'],
				'total' => (int) $row['total'],
			);
		}

		$distribution = array_fill( 1, 10, 0 );
		foreach ( $rating_rows as $row ) {
			$distribution[ (int) $row['rating'] ] = (int) $row['total'];
		}

		$total = (int) ( $totals['total'] ?? 0 );

		return array(
			'total'        => $total,
			'rated'        => (int) ( $totals['rated'] ?? 0 ),
			'avg_rating'   => null !== ( $totals['avg_rating'] ?? null ) ? (float) $totals['avg_rating'] : null,
			'comments'     => (int) ( $totals['comments'] ?? 0 ),
			'by_type'      => array_values( $by_type ),
			'groups'       => array_values( $groups ),
			'by_status'    => array_values( $by_status ),
			'distribution' => $distribution,
			'recent'       => $recent,
		);
	}

	/**
	 * Карта «тип:внешний ID» для поиска.
	 *
	 * @param int $user_id ID пользователя.
	 * @return array<string,int>
	 */
	public static function library_map( int $user_id ): array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT l.id, l.external_id, t.code AS item_type FROM ' . self::library_table() . ' l
				INNER JOIN ' . self::types_table() . ' t ON t.id = l.type_id
				WHERE l.user_id = %d',
				$user_id
			),
			ARRAY_A
		);

		$map = array();
		foreach ( $rows as $row ) {
			$map[ $row['item_type'] . ':' . $row['external_id'] ] = (int) $row['id'];
		}

		return $map;
	}

	/**
	 * Все записи для админ-панели.
	 *
	 * @param array $args Фильтры.
	 * @return array
	 */
	public static function get_all_items( array $args = array() ): array {
		global $wpdb;

		$defaults = array(
			'type'   => 'all',
			'user'   => 0,
			'limit'  => 50,
			'offset' => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		$where  = array( '1=1' );
		$params = array();

		if ( 'all' !== $args['type'] && '' !== $args['type'] ) {
			if ( 'screen' === $args['type'] ) {
				$where[] = "t.code IN ('movie','series')";
			} else {
				$where[]  = 't.code = %s';
				$params[] = $args['type'];
			}
		}

		if ( $args['user'] > 0 ) {
			$where[]  = 'l.user_id = %d';
			$params[] = (int) $args['user'];
		}

		$q = trim( (string) ( $args['q'] ?? '' ) );
		if ( '' !== $q ) {
			$like     = '%' . $wpdb->esc_like( $q ) . '%';
			$where[]  = '(l.title LIKE %s OR l.creator LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}

		$limit  = max( 1, min( 200, (int) $args['limit'] ) );
		$offset = max( 0, (int) $args['offset'] );

		$sql = 'SELECT l.*, t.code AS item_type, t.title AS type_title, t.color AS type_color,
				s.code AS status, s.title AS status_title, u.display_name, u.user_login
			FROM ' . self::library_table() . ' l
			INNER JOIN ' . self::types_table() . ' t ON t.id = l.type_id
			INNER JOIN ' . self::statuses_table() . ' s ON s.id = l.status_id
			LEFT JOIN ' . $wpdb->users . ' u ON u.ID = l.user_id
			WHERE ' . implode( ' AND ', $where ) . '
			ORDER BY l.created_at DESC, l.id DESC
			LIMIT %d OFFSET %d';

		$params[] = $limit;
		$params[] = $offset;

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		return array_map( array( __CLASS__, 'format_row' ), $rows ?: array() );
	}

	/**
	 * Количество всех записей.
	 *
	 * @param array $args Фильтры.
	 * @return int
	 */
	public static function count_all_items( array $args = array() ): int {
		global $wpdb;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $args['type'] ) && 'all' !== $args['type'] ) {
			if ( 'screen' === $args['type'] ) {
				$where[] = "t.code IN ('movie','series')";
			} else {
				$where[]  = 't.code = %s';
				$params[] = $args['type'];
			}
		}

		if ( ! empty( $args['user'] ) ) {
			$where[]  = 'l.user_id = %d';
			$params[] = (int) $args['user'];
		}

		$q = trim( (string) ( $args['q'] ?? '' ) );
		if ( '' !== $q ) {
			$like     = '%' . $wpdb->esc_like( $q ) . '%';
			$where[]  = '(l.title LIKE %s OR l.creator LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}

		$sql = 'SELECT COUNT(*) FROM ' . self::library_table() . ' l
			INNER JOIN ' . self::types_table() . ' t ON t.id = l.type_id
			WHERE ' . implode( ' AND ', $where );

		if ( $params ) {
			return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
		}

		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Приведение строки к удобному виду.
	 *
	 * @param array $row Строка БД.
	 * @return array
	 */
	public static function format_row( array $row ): array {
		$type   = (string) ( $row['item_type'] ?? '' );
		$status = (string) ( $row['status'] ?? '' );

		$row['id']              = (int) $row['id'];
		$row['user_id']         = (int) $row['user_id'];
		$row['rating']          = ( null === $row['rating'] || '' === $row['rating'] ) ? null : (int) $row['rating'];
		$row['type_label']      = mp_type_label( $type );
		$row['type_label_plural'] = mp_type_label( $type, true );
		$row['status_label']    = mp_status_label( $status, $type );
		$row['type_color']      = mp_type_color( $type );
		$row['rating_text']     = mp_rating_text( $row['rating'] );
		$row['rated_at_display'] = mp_format_date( $row['rated_at'] ?? '' );
		$row['created_at_display'] = mp_format_date( $row['created_at'] ?? '' );
		$row['updated_at_display'] = mp_format_datetime( $row['updated_at'] ?? '' );
		$row['comment_excerpt'] = mp_excerpt( (string) ( $row['comment'] ?? '' ), 140 );
		$row['description_excerpt'] = mp_excerpt( (string) ( $row['description'] ?? '' ), 180 );
		$row['has_cover']       = ! empty( $row['cover_url'] );

		return $row;
	}

	/**
	 * Нормализация и проверка оценки.
	 *
	 * @param mixed $rating Значение.
	 * @return int|null|WP_Error
	 */
	private static function normalize_rating( $rating ) {
		if ( null === $rating || '' === $rating || 'null' === $rating ) {
			return null;
		}

		if ( is_bool( $rating ) || ! is_numeric( $rating ) || (string) (int) $rating !== trim( (string) $rating ) ) {
			return new WP_Error( 'mp_bad_rating', 'Оценка должна быть от 1 до 10.', array( 'status' => 400 ) );
		}

		$rating = (int) $rating;
		if ( $rating < 1 || $rating > 10 ) {
			return new WP_Error( 'mp_bad_rating', 'Оценка должна быть от 1 до 10.', array( 'status' => 400 ) );
		}

		return $rating;
	}

	/**
	 * Нормализация и проверка даты оценки.
	 *
	 * @param mixed    $date    Дата.
	 * @param int|null $rating  Оценка.
	 * @param string   $comment Комментарий.
	 * @return string|null|WP_Error
	 */
	private static function normalize_rated_at( $date, ?int $rating, string $comment ) {
		$date = trim( (string) $date );

		if ( '' === $date ) {
			return ( null !== $rating || '' !== $comment ) ? current_time( 'Y-m-d' ) : null;
		}

		if ( ! mp_is_valid_date( $date ) ) {
			return new WP_Error( 'mp_bad_date', 'Некорректная дата оценки.', array( 'status' => 400 ) );
		}

		return $date;
	}
}
