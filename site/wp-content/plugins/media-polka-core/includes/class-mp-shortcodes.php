<?php
/**
 * Шорткоды интерфейса.
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Класс MP_Shortcodes.
 */
class MP_Shortcodes {

	/**
	 * Конструктор.
	 */
	public function __construct() {
		add_shortcode( 'mp_search', array( $this, 'search' ) );
		add_shortcode( 'mp_library', array( $this, 'library' ) );
		add_shortcode( 'mp_stats', array( $this, 'stats' ) );
		add_shortcode( 'mp_profile', array( $this, 'profile' ) );
		add_shortcode( 'mp_home_stats', array( $this, 'home_stats' ) );
	}

	/**
	 * Поиск.
	 *
	 * @return string
	 */
	public function search( $atts = array() ): string {
		$atts = shortcode_atts( array( 'head' => '1' ), $atts, 'mp_search' );

		if ( ! is_user_logged_in() ) {
			return $this->locked(
				'Поиск по книгам, фильмам и играм',
				'Войдите или создайте аккаунт — поиск и личная полка доступны только владельцу профиля.'
			);
		}

		ob_start();
		?>
		<div class="mp-app mp-search" data-mp-view="search">
			<?php if ( '1' === (string) $atts['head'] ) : ?>
			<div class="mp-section-head">
				<div>
					<span class="mp-eyebrow">Поиск</span>
					<h2>Найдите, что добавить на полку</h2>
					<p>Книги — Open Library, фильмы и сериалы — IMDb-метаданные, игры — Steam.</p>
				</div>
				<a class="mp-text-link" href="<?php echo esc_url( home_url( '/moya-polka/' ) ); ?>">Моя полка <?php echo mp_icon( 'arrow' ); ?></a>
			</div>
			<?php endif; ?>

			<div class="mp-search-tabs" role="tablist" aria-label="Раздел поиска">
				<button type="button" class="mp-search-tab is-active" data-mp-type="book" role="tab" aria-selected="true"><?php echo mp_icon( 'book' ); ?> Книги</button>
				<button type="button" class="mp-search-tab" data-mp-type="screen" role="tab" aria-selected="false"><?php echo mp_icon( 'movie' ); ?> Фильмы и сериалы</button>
				<button type="button" class="mp-search-tab" data-mp-type="game" role="tab" aria-selected="false"><?php echo mp_icon( 'game' ); ?> Игры</button>
			</div>

			<form class="mp-search-form" role="search">
				<span class="mp-search-icon"><?php echo mp_icon( 'search' ); ?></span>
				<label class="screen-reader-text" for="mp-search-input">Поисковый запрос</label>
				<input id="mp-search-input" type="search" name="q" placeholder="Например: «Мастер и Маргарита», «Интерстеллар», «Ведьмак 3»" autocomplete="off" required minlength="2">
				<button type="submit" class="mp-btn">Найти</button>
			</form>

			<div class="mp-subtabs" data-mp-subtypes hidden>
				<button type="button" class="is-active" data-mp-subtype="all">Все</button>
				<button type="button" data-mp-subtype="movie">Фильмы</button>
				<button type="button" data-mp-subtype="series">Сериалы</button>
			</div>

			<div class="mp-results" data-mp-results aria-live="polite">
				<div class="mp-search-hint">
					<?php echo mp_icon( 'search' ); ?>
					<p>Введите название — мы покажем обложку, описание и год. Останется добавить на полку.</p>
				</div>
			</div>

			<div class="mp-load-more-wrap">
				<button type="button" class="mp-btn mp-btn-ghost" data-mp-more hidden>Показать ещё</button>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Личная полка.
	 *
	 * @return string
	 */
	public function library( $atts = array() ): string {
		$atts = shortcode_atts( array( 'head' => '1' ), $atts, 'mp_library' );

		if ( ! is_user_logged_in() ) {
			return $this->locked(
				'Моя полка',
				'Здесь будут ваши книги, фильмы, сериалы и игры. Войдите, чтобы открыть личную коллекцию.'
			);
		}

		ob_start();
		?>
		<div class="mp-app mp-library" data-mp-view="library">
			<?php if ( '1' === (string) $atts['head'] ) : ?>
			<div class="mp-section-head">
				<div>
					<span class="mp-eyebrow">Коллекция</span>
					<h2>Моя полка</h2>
					<p>Оценки, заметки и даты видите только вы.</p>
				</div>
				<a class="mp-btn mp-btn-sm" href="<?php echo esc_url( home_url( '/poisk/' ) ); ?>"><?php echo mp_icon( 'search' ); ?> Добавить запись</a>
			</div>
			<?php endif; ?>

			<div class="mp-stat-strip">
				<div class="mp-stat-cell"><strong data-mp-stat="total">0</strong><span>всего записей</span></div>
				<div class="mp-stat-cell"><strong data-mp-stat="rated">0</strong><span>с оценкой</span></div>
				<div class="mp-stat-cell"><strong data-mp-stat="avg">—</strong><span>средняя оценка</span></div>
				<div class="mp-stat-cell"><strong data-mp-stat="comments">0</strong><span>заметок</span></div>
			</div>

			<div class="mp-filters">
				<div class="mp-chip-group" data-mp-filter="type" role="group" aria-label="Тип записей">
					<button type="button" class="is-active" data-value="all">Все</button>
					<button type="button" data-value="book">Книги</button>
					<button type="button" data-value="screen">Фильмы и сериалы</button>
					<button type="button" data-value="game">Игры</button>
				</div>
				<div class="mp-selects">
					<label class="mp-select">
						<span>Статус</span>
						<select data-mp-filter="status">
							<option value="all">Любой</option>
							<option value="planned">В планах</option>
							<option value="in_progress">В процессе</option>
							<option value="done">Завершено</option>
							<option value="dropped">Брошено</option>
						</select>
					</label>
					<label class="mp-select">
						<span>Сортировка</span>
						<select data-mp-filter="sort">
							<option value="recent">Сначала новые</option>
							<option value="updated">Последние изменения</option>
							<option value="rating">По оценке</option>
							<option value="title">По названию</option>
							<option value="year">По году</option>
						</select>
					</label>
					<label class="mp-select mp-select-search">
						<span>Поиск по полке</span>
						<input type="search" data-mp-filter="q" placeholder="Название или автор">
					</label>
				</div>
			</div>

			<div class="mp-shelf" data-mp-library-grid aria-live="polite"></div>

			<div class="mp-empty" data-mp-empty hidden>
				<div class="mp-empty-icon"><?php echo mp_icon( 'book' ); ?></div>
				<h3>Полка пока пуста</h3>
				<p>Найдите первую книгу, фильм, сериал или игру — и она появится здесь.</p>
				<a class="mp-btn" href="<?php echo esc_url( home_url( '/poisk/' ) ); ?>">Перейти к поиску</a>
			</div>

			<div class="mp-empty" data-mp-noresult hidden>
				<div class="mp-empty-icon"><?php echo mp_icon( 'search' ); ?></div>
				<h3>Ничего не найдено</h3>
				<p>По выбранным фильтрам записей нет. Измените условия поиска или сбросьте фильтры.</p>
				<button type="button" class="mp-btn" data-mp-reset-filters>Сбросить фильтры</button>
			</div>

			<dialog class="mp-dialog" data-mp-dialog aria-labelledby="mp-dialog-title">
				<form method="dialog" class="mp-dialog-card" data-mp-edit-form>
					<button type="button" class="mp-dialog-close" data-mp-close aria-label="Закрыть">×</button>
					<div class="mp-dialog-media">
						<div class="mp-dialog-cover" data-mp-dialog-cover></div>
						<span class="mp-badge" data-mp-dialog-type></span>
					</div>
					<div class="mp-dialog-body">
						<span class="mp-eyebrow">Запись на полке</span>
						<h3 id="mp-dialog-title" data-mp-dialog-title>Название</h3>
						<p class="mp-dialog-meta" data-mp-dialog-meta></p>

						<div class="mp-form-grid">
							<label class="mp-field">
								<span>Статус</span>
								<select name="status" data-mp-edit-status>
									<option value="planned">В планах</option>
									<option value="in_progress">В процессе</option>
									<option value="done">Завершено</option>
									<option value="dropped">Брошено</option>
								</select>
							</label>
							<label class="mp-field">
								<span>Оценка</span>
								<select name="rating" data-mp-edit-rating>
									<option value="">Без оценки</option>
									<?php for ( $i = 1; $i <= 10; $i++ ) : ?>
										<option value="<?php echo esc_attr( (string) $i ); ?>"><?php echo esc_html( (string) $i ); ?>/10</option>
									<?php endfor; ?>
								</select>
							</label>
						</div>

						<label class="mp-field">
							<span>Личная заметка</span>
							<textarea name="comment" rows="5" data-mp-edit-comment placeholder="Что запомнилось? Чем понравилось? Что бы изменили?"></textarea>
						</label>

						<label class="mp-field">
							<span>Дата оценки и заметки</span>
							<input type="date" name="rated_at" data-mp-edit-date>
						</label>

						<div class="mp-dialog-actions">
							<button type="submit" class="mp-btn" data-mp-save>Сохранить</button>
							<button type="button" class="mp-btn mp-btn-danger-ghost" data-mp-delete>Удалить с полки</button>
						</div>
						<p class="mp-dialog-hint"><?php echo mp_icon( 'lock' ); ?> Заметка и оценка видны только вам.</p>
					</div>
				</form>
			</dialog>
		</div>
		<?php
		$library_html = (string) ob_get_clean();

		// Блок статистики встроен в страницу «Моя полка».
		return $library_html . $this->stats( array( 'head' => '1' ) );
	}

	/**
	 * Статистика.
	 *
	 * @return string
	 */
	public function stats( $atts = array() ): string {
		$atts = shortcode_atts( array( 'head' => '1' ), $atts, 'mp_stats' );

		if ( ! is_user_logged_in() ) {
			return $this->locked(
				'Статистика',
				'После входа здесь появятся ваши оценки, распределение по типам и динамика коллекции.'
			);
		}

		ob_start();
		?>
		<div class="mp-app mp-stats" data-mp-view="stats">
			<?php if ( '1' === (string) $atts['head'] ) : ?>
			<div class="mp-section-head">
				<div>
					<span class="mp-eyebrow">Аналитика</span>
					<h2>Статистика коллекции</h2>
					<p>Сколько вы прочитали, посмотрели и прошли — и как оцениваете.</p>
				</div>
				<a class="mp-text-link" href="<?php echo esc_url( home_url( '/moya-polka/' ) ); ?>">К полке <?php echo mp_icon( 'arrow' ); ?></a>
			</div>
			<?php endif; ?>

			<div class="mp-stats-cards">
				<div class="mp-stats-card"><span>Всего на полке</span><strong data-mp-stat="total">0</strong><small>записей</small></div>
				<div class="mp-stats-card"><span>С оценкой</span><strong data-mp-stat="rated">0</strong><small>записей</small></div>
				<div class="mp-stats-card"><span>Средняя оценка</span><strong data-mp-stat="avg">—</strong><small>из 10</small></div>
				<div class="mp-stats-card"><span>Заметок</span><strong data-mp-stat="comments">0</strong><small>личных</small></div>
			</div>

			<div class="mp-stats-grid">
				<section class="mp-panel mp-donut-panel">
					<div class="mp-panel-head"><h3>По типам</h3><span>состав полки</span></div>
					<div class="mp-donut-wrap">
						<div class="mp-donut" data-mp-donut><span data-mp-donut-total>0</span><small>записей</small></div>
						<div class="mp-legend" data-mp-legend></div>
					</div>
				</section>

				<section class="mp-panel">
					<div class="mp-panel-head"><h3>По статусам</h3><span>прогресс</span></div>
					<div class="mp-status-bars" data-mp-status-bars></div>
				</section>

				<section class="mp-panel mp-wide-panel">
					<div class="mp-panel-head"><h3>Распределение оценок</h3><span>1–10</span></div>
					<div class="mp-rating-chart" data-mp-rating-chart></div>
				</section>

				<section class="mp-panel mp-wide-panel">
					<div class="mp-panel-head"><h3>Последние изменения</h3><span>последние 5</span></div>
					<div class="mp-recent-list mp-recent-list-lg" data-mp-recent></div>
				</section>
			</div>

			<div class="mp-empty" data-mp-empty hidden>
				<div class="mp-empty-icon"><?php echo mp_icon( 'star' ); ?></div>
				<h3>Статистика появится после первых записей</h3>
				<p>Добавьте книгу, фильм или игру и поставьте оценку.</p>
				<a class="mp-btn" href="<?php echo esc_url( home_url( '/poisk/' ) ); ?>">Найти первую запись</a>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Профиль.
	 *
	 * @return string
	 */
	public function profile(): string {
		return do_shortcode( '[mp_auth]' );
	}

	/**
	 * Блок статистики на главной.
	 *
	 * @return string
	 */
	public function home_stats(): string {
		if ( ! is_user_logged_in() ) {
			ob_start();
			?>
			<div class="mp-home-account">
				<div>
					<span class="mp-eyebrow">Личный кабинет</span>
					<h3>Ваша полка начинается с одной записи</h3>
					<p>Зарегистрируйтесь, чтобы ставить оценки, оставлять заметки и видеть статистику. Никаких публичных рейтингов и чужих комментариев.</p>
				</div>
				<div class="mp-home-account-actions">
					<a class="mp-btn" href="<?php echo esc_url( home_url( '/vhod/' ) ); ?>">Создать аккаунт</a>
					<a class="mp-btn mp-btn-ghost" href="<?php echo esc_url( home_url( '/vhod/' ) ); ?>">Войти</a>
				</div>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		$stats = MP_DB::stats( get_current_user_id() );

		ob_start();
		?>
		<div class="mp-home-stats" data-mp-home-stats>
			<div class="mp-home-stats-head">
				<div>
					<span class="mp-eyebrow">Ваша коллекция</span>
					<h3>Коротко о полке</h3>
				</div>
			</div>
			<div class="mp-home-stat-grid">
				<div><strong><?php echo esc_html( (string) $stats['total'] ); ?></strong><span>записей</span></div>
				<div><strong><?php echo esc_html( (string) $stats['rated'] ); ?></strong><span>с оценкой</span></div>
				<div><strong><?php echo null !== $stats['avg_rating'] ? esc_html( number_format_i18n( $stats['avg_rating'], 1 ) ) : '—'; ?></strong><span>средняя</span></div>
				<div><strong><?php echo esc_html( (string) $stats['comments'] ); ?></strong><span>заметок</span></div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Заглушка для гостей.
	 *
	 * @param string $title Заголовок.
	 * @param string $text  Текст.
	 * @return string
	 */
	private function locked( string $title, string $text ): string {
		ob_start();
		?>
		<div class="mp-app mp-locked">
			<div class="mp-locked-card">
				<div class="mp-locked-icon"><?php echo mp_icon( 'lock' ); ?></div>
				<span class="mp-eyebrow">Только для владельца полки</span>
				<h2><?php echo esc_html( $title ); ?></h2>
				<p><?php echo esc_html( $text ); ?></p>
				<div class="mp-locked-actions">
					<a class="mp-btn" href="<?php echo esc_url( home_url( '/vhod/' ) ); ?>">Войти</a>
					<a class="mp-btn mp-btn-ghost" href="<?php echo esc_url( home_url( '/vhod/' ) ); ?>">Зарегистрироваться</a>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
