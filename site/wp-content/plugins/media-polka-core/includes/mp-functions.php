<?php
/**
 * Общие функции проекта «Медиа-Полка».
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Допустимые типы медиа.
 *
 * @return array<string,string>
 */
function mp_types(): array {
	return array(
		'book'   => 'Книга',
		'movie'  => 'Фильм',
		'series' => 'Сериал',
		'game'   => 'Игра',
	);
}

/**
 * Допустимые статусы.
 *
 * @return array<string,string>
 */
function mp_statuses(): array {
	return array(
		'planned'     => 'В планах',
		'in_progress' => 'В процессе',
		'done'        => 'Завершено',
		'dropped'     => 'Брошено',
	);
}

/**
 * Название типа.
 *
 * @param string $type   Код типа.
 * @param bool   $plural Множественное число.
 * @return string
 */
function mp_type_label( string $type, bool $plural = false ): string {
	$labels = array(
		'book'   => array( 'Книга', 'Книги' ),
		'movie'  => array( 'Фильм', 'Фильмы' ),
		'series' => array( 'Сериал', 'Сериалы' ),
		'game'   => array( 'Игра', 'Игры' ),
		'group_movie' => array( 'Фильмы и сериалы', 'Фильмы и сериалы' ),
	);

	if ( ! isset( $labels[ $type ] ) ) {
		return $plural ? 'Записи' : 'Запись';
	}

	return $labels[ $type ][ $plural ? 1 : 0 ];
}

/**
 * Название статуса с учётом типа медиа.
 *
 * @param string $status Код статуса.
 * @param string $type   Код типа.
 * @return string
 */
function mp_status_label( string $status, string $type = '' ): string {
	$map = array(
		'planned'     => array(
			'default' => 'В планах',
			'book'    => 'Хочу прочитать',
			'movie'   => 'Хочу посмотреть',
			'series'  => 'Хочу посмотреть',
			'game'    => 'Хочу пройти',
		),
		'in_progress' => array(
			'default' => 'В процессе',
			'book'    => 'Читаю',
			'movie'   => 'Смотрю',
			'series'  => 'Смотрю',
			'game'    => 'Играю',
		),
		'done'        => array(
			'default' => 'Завершено',
			'book'    => 'Прочитано',
			'movie'   => 'Просмотрено',
			'series'  => 'Просмотрено',
			'game'    => 'Пройдено',
		),
		'dropped'     => array(
			'default' => 'Брошено',
			'book'    => 'Брошено',
			'movie'   => 'Брошено',
			'series'  => 'Брошено',
			'game'    => 'Брошено',
		),
	);

	if ( ! isset( $map[ $status ] ) ) {
		return 'Неизвестно';
	}

	if ( $type && isset( $map[ $status ][ $type ] ) ) {
		return $map[ $status ][ $type ];
	}

	return $map[ $status ]['default'];
}

/**
 * Является ли тип частью группы «фильмы и сериалы».
 *
 * @param string $type Тип.
 * @return bool
 */
function mp_is_screen( string $type ): bool {
	return in_array( $type, array( 'movie', 'series' ), true );
}

/**
 * Декодирование HTML-сущностей в тексте из внешнего API.
 *
 * @param mixed $text Исходный текст.
 * @return string
 */
function mp_decode_text( $text ): string {
	if ( ! is_string( $text ) ) {
		return '';
	}

	return trim( (string) html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/**
 * Краткий текст без HTML.
 *
 * @param string $text  Исходный текст.
 * @param int    $limit Длина.
 * @return string
 */
function mp_excerpt( string $text, int $limit = 180 ): string {
	$text = wp_strip_all_tags( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$text = preg_replace( '/\s+/u', ' ', $text );
	$text = trim( (string) $text );

	if ( mb_strlen( $text, 'UTF-8' ) <= $limit ) {
		return $text;
	}

	return rtrim( mb_substr( $text, 0, $limit, 'UTF-8' ), " \t\n\r\0\x0B.,;:—-" ) . '…';
}

/**
 * Формат даты для интерфейса.
 *
 * @param string|null $date Дата MySQL.
 * @return string
 */
function mp_format_date( ?string $date ): string {
	if ( ! $date || '0000-00-00' === $date ) {
		return '';
	}

	$timestamp = strtotime( $date );
	if ( ! $timestamp ) {
		return '';
	}

	return wp_date( 'd.m.Y', $timestamp );
}

/**
 * Формат даты и времени.
 *
 * @param string|null $date Дата MySQL.
 * @return string
 */
function mp_format_datetime( ?string $date ): string {
	if ( ! $date || '0000-00-00 00:00:00' === $date ) {
		return '';
	}

	$timestamp = strtotime( $date );
	if ( ! $timestamp ) {
		return '';
	}

	return wp_date( 'd.m.Y H:i', $timestamp );
}

/**
 * Оценка в виде текста.
 *
 * @param int|null $rating Оценка.
 * @return string
 */
function mp_rating_text( ?int $rating ): string {
	if ( null === $rating || $rating < 1 ) {
		return 'Без оценки';
	}

	return $rating . '/10';
}

/**
 * Цвет типа.
 *
 * @param string $type Тип.
 * @return string
 */
function mp_type_color( string $type ): string {
	$colors = array(
		'book'   => '#e8b45a',
		'movie'  => '#5aa9e6',
		'series' => '#7cc7ff',
		'game'   => '#b07cff',
	);

	return $colors[ $type ] ?? '#9aa4b2';
}

/**
 * Проверка даты в формате Y-m-d.
 *
 * @param string $date Дата.
 * @return bool
 */
function mp_is_valid_date( string $date ): bool {
	$d = DateTime::createFromFormat( 'Y-m-d', $date );
	return $d && $d->format( 'Y-m-d' ) === $date;
}

/**
 * Безопасный вывод SVG-иконки.
 *
 * @param string $name Имя иконки.
 * @return string
 */
function mp_icon( string $name ): string {
	$icons = array(
		'book'   => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Z"/><path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20"/>',
		'movie'  => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m3 8 4-4M9 8l4-4M15 8l4-4M9 20l4-4M15 20l4-4"/>',
		'series' => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="m8 2 4 4 4-4"/>',
		'game'   => '<path d="M8 8h8a5 5 0 0 1 4.9 6l-.4 2a3 3 0 0 1-5.2 1.3L13 15h-2l-2.3 2.3A3 3 0 0 1 3.5 16l-.4-2A5 5 0 0 1 8 8Z"/><path d="M7 11v4M5 13h4M16 12h.01M18 14h.01"/>',
		'star'   => '<path d="m12 3 2.7 5.7 6.3.9-4.6 4.4 1.1 6.2L12 17.3 6.5 20.2l1.1-6.2L3 9.6l6.3-.9L12 3Z"/>',
		'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'check'  => '<path d="m4 12 5 5L20 6"/>',
		'lock'   => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
	);

	$path = $icons[ $name ] ?? $icons['book'];

	return '<svg class="mp-icon mp-icon-' . esc_attr( $name ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}
