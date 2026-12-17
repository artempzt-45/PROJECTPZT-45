<?php
/**
 * REST API и интеграции с внешними сервисами.
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Класс MP_API.
 */
class MP_API {

	/**
	 * Конструктор.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Регистрация маршрутов.
	 */
	public function register_routes(): void {
		register_rest_route(
			'mp/v1',
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search' ),
				'permission_callback' => array( $this, 'require_login' ),
				'args'                => array(
					'type'    => array( 'required' => true ),
					'q'       => array( 'required' => true ),
					'page'    => array( 'default' => 1 ),
					'subtype' => array( 'default' => 'all' ),
				),
			)
		);

		register_rest_route(
			'mp/v1',
			'/library',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_library' ),
					'permission_callback' => array( $this, 'require_login' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_item' ),
					'permission_callback' => array( $this, 'require_login' ),
				),
			)
		);

		register_rest_route(
			'mp/v1',
			'/library/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'PATCH',
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'require_login' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'require_login' ),
				),
			)
		);

		register_rest_route(
			'mp/v1',
			'/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => array( $this, 'require_login' ),
			)
		);
	}

	/**
	 * Проверка авторизации.
	 *
	 * @return true|WP_Error
	 */
	public function require_login() {
		if ( is_user_logged_in() ) {
			return true;
		}

		return new WP_Error(
			'mp_auth_required',
			'Войдите в аккаунт, чтобы работать с личной полкой.',
			array( 'status' => 401 )
		);
	}

	/**
	 * Поиск по внешним источникам.
	 *
	 * @param WP_REST_Request $request Запрос.
	 * @return WP_REST_Response|WP_Error
	 */
	public function search( WP_REST_Request $request ) {
		$type    = sanitize_key( (string) $request->get_param( 'type' ) );
		$q       = trim( sanitize_text_field( (string) $request->get_param( 'q' ) ) );
		$page    = max( 1, min( 5, absint( $request->get_param( 'page' ) ) ) );
		$subtype = sanitize_key( (string) $request->get_param( 'subtype' ) );

		$allowed = array( 'book', 'movie', 'series', 'screen', 'game' );
		if ( ! in_array( $type, $allowed, true ) ) {
			return new WP_Error( 'mp_bad_type', 'Неизвестный раздел поиска.', array( 'status' => 400 ) );
		}

		if ( mb_strlen( $q, 'UTF-8' ) < 2 ) {
			return new WP_Error( 'mp_short_query', 'Введите хотя бы два символа.', array( 'status' => 400 ) );
		}

		if ( mb_strlen( $q, 'UTF-8' ) > 120 ) {
			return new WP_Error( 'mp_long_query', 'Слишком длинный запрос.', array( 'status' => 400 ) );
		}

		if ( ! $this->check_rate_limit() ) {
			return new WP_Error( 'mp_rate_limit', 'Слишком много запросов. Подождите минуту.', array( 'status' => 429 ) );
		}

		$cache_key = 'mp_search_' . md5( $type . '|' . $subtype . '|' . $q . '|' . $page );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			$results = $cached;
		} else {
			$results = $this->do_search( $type, $q, $page, $subtype );
			if ( is_wp_error( $results ) ) {
				return $results;
			}
			set_transient( $cache_key, $results, 30 * MINUTE_IN_SECONDS );
		}

		$map = MP_DB::library_map( get_current_user_id() );
		foreach ( $results as &$item ) {
			$key                = $item['type'] . ':' . $item['external_id'];
			$item['in_library'] = isset( $map[ $key ] );
			$item['library_id'] = $map[ $key ] ?? 0;
		}
		unset( $item );

		return rest_ensure_response(
			array(
				'results' => $results,
				'total'   => count( $results ),
				'query'   => $q,
				'type'    => $type,
			)
		);
	}

	/**
	 * Ограничение частоты поисковых запросов.
	 *
	 * @return bool
	 */
	private function check_rate_limit(): bool {
		$user_id = get_current_user_id();
		$key     = 'mp_search_rate_' . $user_id;
		$count   = (int) get_transient( $key );

		if ( $count >= 40 ) {
			return false;
		}

		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Выполнить поиск.
	 *
	 * @param string $type    Тип.
	 * @param string $q       Запрос.
	 * @param int    $page    Страница.
	 * @param string $subtype Подтип.
	 * @return array|WP_Error
	 */
	private function do_search( string $type, string $q, int $page, string $subtype ) {
		if ( 'book' === $type ) {
			return $this->search_books( $q, $page );
		}

		if ( 'game' === $type ) {
			return $this->search_games( $q, $page );
		}

		if ( 'movie' === $type ) {
			return $this->search_cinemeta( $q, 'movie', $page );
		}

		if ( 'series' === $type ) {
			return $this->search_cinemeta( $q, 'series', $page );
		}

		// screen: фильмы и сериалы вместе.
		return $this->search_screen( $q, $subtype );
	}

	/**
	 * Поиск фильмов и сериалов вместе (каталоги запрашиваются параллельно).
	 *
	 * @param string $q       Запрос.
	 * @param string $subtype Подтип: all|movie|series.
	 * @return array|WP_Error
	 */
	private function search_screen( string $q, string $subtype ) {
		$raw = $this->fetch_many(
			array(
				$this->cinemeta_catalog_url( $q, 'movie' ),
				$this->cinemeta_catalog_url( $q, 'series' ),
			),
			10
		);

		$movie_data  = $raw[0] ?? null;
		$series_data = $raw[1] ?? null;

		if ( null === $movie_data && null === $series_data ) {
			return new WP_Error( 'mp_screen_api', 'Сервис фильмов и сериалов временно недоступен. Попробуйте позже.', array( 'status' => 502 ) );
		}

		$movies = is_array( $movie_data ) ? $this->build_cinemeta_results( $this->extract_cinemeta_metas( $movie_data, 'movie' ), 'movie' ) : array();
		$series = is_array( $series_data ) ? $this->build_cinemeta_results( $this->extract_cinemeta_metas( $series_data, 'series' ), 'series' ) : array();

		if ( 'movie' === $subtype ) {
			return $movies;
		}

		if ( 'series' === $subtype ) {
			return $series;
		}

		$merged = array();
		$max    = max( count( $movies ), count( $series ) );
		for ( $i = 0; $i < $max; $i++ ) {
			if ( isset( $movies[ $i ] ) ) {
				$merged[] = $movies[ $i ];
			}
			if ( isset( $series[ $i ] ) ) {
				$merged[] = $series[ $i ];
			}
		}

		return array_slice( $merged, 0, 24 );
	}

	/**
	 * URL каталога Cinemeta для поиска.
	 *
	 * @param string $q    Запрос.
	 * @param string $kind movie|series.
	 * @return string
	 */
	private function cinemeta_catalog_url( string $q, string $kind ): string {
		return 'https://v3-cinemeta.strem.io/catalog/' . $kind . '/top/search=' . rawurlencode( $q ) . '.json';
	}

	/**
	 * Извлечь список метаданных нужного типа из ответа каталога.
	 *
	 * @param array  $data Ответ каталога.
	 * @param string $kind movie|series.
	 * @return array
	 */
	private function extract_cinemeta_metas( array $data, string $kind ): array {
		$metas = isset( $data['metas'] ) && is_array( $data['metas'] ) ? $data['metas'] : array();

		return array_values(
			array_filter(
				$metas,
				static function ( $meta ) use ( $kind ) {
					return isset( $meta['type'] ) && $kind === $meta['type'];
				}
			)
		);
	}

	/**
	 * Поиск книг в Open Library.
	 *
	 * @param string $q    Запрос.
	 * @param int    $page Страница.
	 * @return array|WP_Error
	 */
	private function search_books( string $q, int $page ) {
		$limit  = 12;
		$offset = ( $page - 1 ) * $limit;

		$url = add_query_arg(
			array(
				'q'      => $q,
				'limit'  => $limit,
				'offset' => $offset,
				'fields' => 'key,title,author_name,first_publish_year,cover_i,cover_edition_key,edition_count,subject,language,isbn',
			),
			'https://openlibrary.org/search.json'
		);

		$data = $this->fetch_json( $url, 12 );
		if ( is_wp_error( $data ) ) {
			return new WP_Error( 'mp_books_api', 'Сервис книг временно недоступен. Попробуйте позже.', array( 'status' => 502 ) );
		}

		$docs = isset( $data['docs'] ) && is_array( $data['docs'] ) ? $data['docs'] : array();
		if ( ! $docs ) {
			return array();
		}

		$detail_urls = array();
		foreach ( array_slice( $docs, 0, 8 ) as $i => $doc ) {
			$key = (string) ( $doc['key'] ?? '' );
			if ( '' !== $key ) {
				$detail_urls[ $i ] = 'https://openlibrary.org' . $key . '.json';
			}
		}

		$details = $detail_urls ? $this->fetch_many( $detail_urls, 8 ) : array();

		$results = array();
		foreach ( $docs as $i => $doc ) {
			$key   = (string) ( $doc['key'] ?? '' );
			$title = mp_decode_text( (string) ( $doc['title'] ?? '' ) );
			if ( '' === $title || '' === $key ) {
				continue;
			}

			$authors = array_filter( array_map( 'mp_decode_text', (array) ( $doc['author_name'] ?? array() ) ) );
			$year    = (string) ( $doc['first_publish_year'] ?? '' );
			$cover   = '';

			if ( ! empty( $doc['cover_i'] ) ) {
				$cover = 'https://covers.openlibrary.org/b/id/' . (int) $doc['cover_i'] . '-L.jpg';
			} elseif ( ! empty( $doc['cover_edition_key'] ) ) {
				$cover = 'https://covers.openlibrary.org/b/olid/' . rawurlencode( (string) $doc['cover_edition_key'] ) . '-L.jpg';
			} elseif ( ! empty( $doc['isbn'] ) ) {
				$isbn = array_values( array_filter( array_map( 'trim', (array) $doc['isbn'] ) ) );
				if ( $isbn ) {
					$cover = 'https://covers.openlibrary.org/b/isbn/' . rawurlencode( (string) $isbn[0] ) . '-L.jpg';
				}
			}

			$description = '';
			if ( isset( $details[ $i ] ) && is_array( $details[ $i ] ) ) {
				$description = $this->description_to_text( $details[ $i ]['description'] ?? '' );
			}

			if ( '' === $description && ! empty( $doc['subject'] ) ) {
				$subjects    = array_slice( (array) $doc['subject'], 0, 6 );
				$description = 'Темы: ' . implode( ', ', array_map( 'mp_decode_text', $subjects ) ) . '.';
			}

			$edition_count = (int) ( $doc['edition_count'] ?? 0 );
			$external_id   = trim( str_replace( '/works/', '', $key ), '/' );

			$results[] = array(
				'type'          => 'book',
				'external_id'   => $external_id,
				'source'        => 'open_library',
				'title'         => $title,
				'creator'       => implode( ', ', array_slice( $authors, 0, 3 ) ),
				'year'          => $year,
				'cover'         => $cover,
				'description'   => mp_excerpt( $description, 700 ),
				'external_url'  => 'https://openlibrary.org' . $key,
				'extra'         => $edition_count > 1 ? 'Изданий: ' . $edition_count : '',
			);
		}

		return $results;
	}

	/**
	 * Поиск фильмов/сериалов через Cinemeta (IMDb-метаданные).
	 *
	 * @param string $q      Запрос.
	 * @param string $kind   movie|series.
	 * @param int    $page   Страница (не используется источником).
	 * @return array|WP_Error
	 */
	private function search_cinemeta( string $q, string $kind, int $page ) {
		$data = $this->fetch_json( $this->cinemeta_catalog_url( $q, $kind ), 12 );
		if ( is_wp_error( $data ) ) {
			return new WP_Error( 'mp_screen_api', 'Сервис фильмов и сериалов временно недоступен. Попробуйте позже.', array( 'status' => 502 ) );
		}

		return $this->build_cinemeta_results( $this->extract_cinemeta_metas( $data, $kind ), $kind );
	}

	/**
	 * Собрать карточки фильмов/сериалов по метаданным каталога.
	 *
	 * @param array  $metas Метаданные каталога.
	 * @param string $kind  movie|series.
	 * @return array
	 */
	private function build_cinemeta_results( array $metas, string $kind ): array {
		$metas = array_slice( array_values( $metas ), 0, 24 );
		if ( ! $metas ) {
			return array();
		}

		$detail_urls = array();
		foreach ( array_slice( $metas, 0, 8 ) as $i => $meta ) {
			$id = (string) ( $meta['id'] ?? '' );
			if ( '' !== $id ) {
				$detail_urls[ $i ] = 'https://v3-cinemeta.strem.io/meta/' . $kind . '/' . rawurlencode( $id ) . '.json';
			}
		}

		$details = $detail_urls ? $this->fetch_many( $detail_urls, 6 ) : array();

		$results = array();
		foreach ( $metas as $i => $meta ) {
			$id    = (string) ( $meta['id'] ?? '' );
			$title = mp_decode_text( (string) ( $meta['name'] ?? '' ) );
			if ( '' === $id || '' === $title ) {
				continue;
			}

			$detail = isset( $details[ $i ]['meta'] ) && is_array( $details[ $i ]['meta'] ) ? $details[ $i ]['meta'] : array();

			$release = (string) ( $detail['releaseInfo'] ?? $meta['releaseInfo'] ?? '' );
			preg_match( '/\d{4}/', $release, $year_match );
			$year = $year_match[0] ?? '';

			$poster = (string) ( $detail['poster'] ?? $meta['poster'] ?? '' );
			$poster = str_replace( '/poster/small/', '/poster/large/', $poster );

			$creator = '';
			if ( 'movie' === $kind && ! empty( $detail['director'] ) ) {
				$creator = implode( ', ', array_slice( (array) $detail['director'], 0, 2 ) );
			} elseif ( 'series' === $kind && ! empty( $detail['writer'] ) ) {
				$creator = implode( ', ', array_slice( (array) $detail['writer'], 0, 2 ) );
			} elseif ( ! empty( $detail['cast'] ) ) {
				$creator = implode( ', ', array_slice( (array) $detail['cast'], 0, 2 ) );
			}
			$creator = mp_decode_text( $creator );

			$genres = array_filter( array_map( 'mp_decode_text', (array) ( $detail['genres'] ?? array() ) ) );

			$seasons = 0;
			if ( 'series' === $kind && ! empty( $detail['videos'] ) && is_array( $detail['videos'] ) ) {
				foreach ( $detail['videos'] as $episode ) {
					$season = isset( $episode['season'] ) ? (int) $episode['season'] : 0;
					if ( $season > $seasons ) {
						$seasons = $season;
					}
				}
			}

			$results[] = array(
				'type'         => $kind,
				'external_id'  => $id,
				'source'       => 'cinemeta',
				'title'        => $title,
				'creator'      => $creator,
				'year'         => $year,
				'seasons'      => $seasons,
				'cover'        => $poster,
				'description'  => mp_excerpt( mp_decode_text( (string) ( $detail['description'] ?? $meta['description'] ?? '' ) ), 700 ),
				'external_url' => 'https://www.imdb.com/title/' . $id . '/',
				'extra'        => implode( ' · ', array_slice( $genres, 0, 3 ) ),
			);
		}

		return $results;
	}

	/**
	 * Поиск игр в Steam.
	 *
	 * @param string $q    Запрос.
	 * @param int    $page Страница (не используется источником).
	 * @return array|WP_Error
	 */
	private function search_games( string $q, int $page ) {
		$url = add_query_arg(
			array(
				'term' => $q,
				'l'    => 'russian',
				'cc'   => 'US',
			),
			'https://store.steampowered.com/api/storesearch/'
		);

		$data = $this->fetch_json( $url, 12 );
		if ( is_wp_error( $data ) ) {
			return new WP_Error( 'mp_games_api', 'Сервис игр временно недоступен. Попробуйте позже.', array( 'status' => 502 ) );
		}

		$items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
		$items = array_values(
			array_filter(
				$items,
				static function ( $item ) {
					return isset( $item['type'] ) && 'app' === $item['type'] && ! empty( $item['id'] );
				}
			)
		);

		$items = array_slice( $items, 0, 12 );
		if ( ! $items ) {
			return array();
		}

		$detail_urls = array();
		foreach ( array_slice( $items, 0, 8 ) as $i => $item ) {
			$detail_urls[ $i ] = add_query_arg(
				array(
					'appids' => (int) $item['id'],
					'l'      => 'russian',
					'cc'     => 'US',
				),
				'https://store.steampowered.com/api/appdetails'
			);
		}

		$details = $this->fetch_many( $detail_urls, 10 );
		$results = array();

		foreach ( $items as $i => $item ) {
			$app_id = (int) $item['id'];
			$payload = $details[ $i ] ?? null;
			$app     = array();

			if ( is_array( $payload ) && isset( $payload[ (string) $app_id ]['data'] ) ) {
				$app = $payload[ (string) $app_id ]['data'];
			}

			$title = mp_decode_text( (string) ( $app['name'] ?? $item['name'] ?? '' ) );
			if ( '' === $title ) {
				continue;
			}

			$release = (string) ( $app['release_date']['date'] ?? '' );
			preg_match( '/\d{4}/', $release, $year_match );
			$year = $year_match[0] ?? '';

			$cover = 'https://steamcdn-a.akamaihd.net/steam/apps/' . $app_id . '/library_600x900_2x.jpg';
			if ( empty( $app['header_image'] ) ) {
				$cover = (string) ( $item['tiny_image'] ?? $cover );
			}

			$developers = array_filter( array_map( 'mp_decode_text', (array) ( $app['developers'] ?? array() ) ) );
			$genres     = array();
			foreach ( (array) ( $app['genres'] ?? array() ) as $genre ) {
				if ( ! empty( $genre['description'] ) ) {
					$genres[] = $genre['description'];
				}
			}

			$results[] = array(
				'type'         => 'game',
				'external_id'  => (string) $app_id,
				'source'       => 'steam',
				'title'        => $title,
				'creator'      => implode( ', ', array_slice( $developers, 0, 2 ) ),
				'year'         => $year,
				'cover'        => $cover,
				'description'  => mp_excerpt( mp_decode_text( (string) ( $app['short_description'] ?? $app['detailed_description'] ?? '' ) ), 700 ),
				'external_url' => 'https://store.steampowered.com/app/' . $app_id . '/',
				'extra'        => implode( ' · ', array_slice( $genres, 0, 3 ) ),
			);
		}

		return $results;
	}

	/**
	 * Библиотека пользователя.
	 *
	 * @param WP_REST_Request $request Запрос.
	 * @return WP_REST_Response
	 */
	public function get_library( WP_REST_Request $request ): WP_REST_Response {
		$user_id = get_current_user_id();

		$items = MP_DB::get_items(
			$user_id,
			array(
				'type'   => sanitize_key( (string) ( $request->get_param( 'type' ) ?: 'all' ) ),
				'status' => sanitize_key( (string) ( $request->get_param( 'status' ) ?: 'all' ) ),
				'sort'   => sanitize_key( (string) ( $request->get_param( 'sort' ) ?: 'recent' ) ),
				'q'      => sanitize_text_field( (string) ( $request->get_param( 'q' ) ?: '' ) ),
				'limit'  => 200,
			)
		);

		return rest_ensure_response(
			array(
				'items' => $items,
				'stats' => MP_DB::stats( $user_id ),
			)
		);
	}

	/**
	 * Добавление записи.
	 *
	 * @param WP_REST_Request $request Запрос.
	 * @return WP_REST_Response|WP_Error
	 */
	public function add_item( WP_REST_Request $request ) {
		$payload = $request->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = $request->get_params();
		}

		$result = MP_DB::add_item( get_current_user_id(), $payload );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response(
			array(
				'id'    => $result,
				'item'  => MP_DB::get_item( $result, get_current_user_id() ),
				'stats' => MP_DB::stats( get_current_user_id() ),
			)
		);
	}

	/**
	 * Обновление записи.
	 *
	 * @param WP_REST_Request $request Запрос.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_item( WP_REST_Request $request ) {
		$id      = (int) $request['id'];
		$payload = $request->get_json_params();
		if ( ! is_array( $payload ) ) {
			$payload = $request->get_params();
		}

		$result = MP_DB::update_item( $id, get_current_user_id(), $payload );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response(
			array(
				'item'  => $result,
				'stats' => MP_DB::stats( get_current_user_id() ),
			)
		);
	}

	/**
	 * Удаление записи.
	 *
	 * @param WP_REST_Request $request Запрос.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_item( WP_REST_Request $request ) {
		$result = MP_DB::delete_item( (int) $request['id'], get_current_user_id() );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return rest_ensure_response(
			array(
				'deleted' => true,
				'stats'   => MP_DB::stats( get_current_user_id() ),
			)
		);
	}

	/**
	 * Статистика.
	 *
	 * @return WP_REST_Response
	 */
	public function get_stats(): WP_REST_Response {
		return rest_ensure_response( MP_DB::stats( get_current_user_id() ) );
	}

	/**
	 * HTTP GET + JSON.
	 *
	 * @param string $url     URL.
	 * @param int    $timeout Таймаут.
	 * @return array|WP_Error
	 */
	private function fetch_json( string $url, int $timeout = 12 ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => $timeout,
				'redirection' => 5,
				'headers'     => array(
					'Accept'     => 'application/json',
					'User-Agent' => 'MediaPolka/1.0 (educational project; local)',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 300 || '' === $body ) {
			return new WP_Error( 'mp_http', 'HTTP ' . $code );
		}

		$data = json_decode( $body, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			return new WP_Error( 'mp_json', 'Некорректный ответ сервиса.' );
		}

		return $data;
	}

	/**
	 * Параллельные HTTP-запросы через cURL.
	 *
	 * @param array $urls    URL-адреса.
	 * @param int   $timeout Таймаут.
	 * @return array
	 */
	private function fetch_many( array $urls, int $timeout = 8 ): array {
		if ( ! function_exists( 'curl_multi_init' ) ) {
			$out = array();
			foreach ( $urls as $key => $url ) {
				$data = $this->fetch_json( $url, $timeout );
				$out[ $key ] = is_wp_error( $data ) ? null : $data;
			}
			return $out;
		}

		$mh      = curl_multi_init();
		$handles = array();

		foreach ( $urls as $key => $url ) {
			$ch = curl_init( $url );
			curl_setopt_array(
				$ch,
				array(
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_MAXREDIRS      => 5,
					CURLOPT_CONNECTTIMEOUT => 3,
					CURLOPT_TIMEOUT        => $timeout,
					CURLOPT_USERAGENT      => 'MediaPolka/1.0 (educational project; local)',
					CURLOPT_ENCODING       => '',
					CURLOPT_SSL_VERIFYPEER => true,
					CURLOPT_CAINFO         => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
				)
			);
			curl_multi_add_handle( $mh, $ch );
			$handles[ $key ] = $ch;
		}

		$running = null;
		do {
			$status = curl_multi_exec( $mh, $running );
			if ( $running ) {
				curl_multi_select( $mh, 0.5 );
			}
		} while ( $running > 0 && CURLM_OK === $status );

		$out = array();
		foreach ( $handles as $key => $ch ) {
			$body = curl_multi_getcontent( $ch );
			$code = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
			$out[ $key ] = ( $code >= 200 && $code < 300 && $body ) ? json_decode( $body, true ) : null;
			curl_multi_remove_handle( $mh, $ch );
			curl_close( $ch );
		}

		curl_multi_close( $mh );
		return $out;
	}

	/**
	 * Преобразование описания Open Library в текст.
	 *
	 * @param mixed $description Описание.
	 * @return string
	 */
	private function description_to_text( $description ): string {
		if ( is_array( $description ) ) {
			$description = $description['value'] ?? '';
		}

		if ( ! is_string( $description ) ) {
			return '';
		}

		return wp_strip_all_tags( html_entity_decode( $description, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
}
