<?php
/**
 * Регистрация, вход и профиль пользователя.
 *
 * @package MediaPolka
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Класс MP_Auth.
 */
class MP_Auth {

	/**
	 * Ошибка формы.
	 *
	 * @var string
	 */
	private string $error = '';

	/**
	 * Контекст ошибки: login|register.
	 *
	 * @var string
	 */
	private string $error_context = 'login';

	/**
	 * Сообщение об успехе.
	 *
	 * @var string
	 */
	private string $notice = '';

	/**
	 * Конструктор.
	 */
	public function __construct() {
		add_shortcode( 'mp_auth', array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'handle_post' ) );
	}

	/**
	 * Обработка POST-форм.
	 */
	public function handle_post(): void {
		if ( empty( $_POST['mp_auth_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['mp_auth_action'] ) );

		if ( ! isset( $_POST['mp_auth_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mp_auth_nonce'] ) ), 'mp_auth_action' ) ) {
			$this->error = 'Сессия устарела. Обновите страницу и попробуйте снова.';
			return;
		}

		if ( ! empty( $_POST['mp_website'] ) ) {
			$this->error = 'Не удалось отправить форму.';
			return;
		}

		if ( 'login' === $action ) {
			$this->handle_login();
			return;
		}

		if ( 'register' === $action ) {
			$this->handle_register();
		}

		if ( 'profile' === $action ) {
			$this->handle_profile();
		}
	}

	/**
	 * Сохранение профиля авторизованного пользователя.
	 */
	private function handle_profile(): void {
		$this->error_context = 'profile';

		if ( ! is_user_logged_in() ) {
			$this->error = 'Войдите, чтобы изменить профиль.';
			return;
		}

		$user_id = get_current_user_id();
		$user    = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return;
		}

		$display_name = sanitize_text_field( wp_unslash( $_POST['mp_display_name'] ?? '' ) );
		if ( '' === $display_name || mb_strlen( $display_name, 'UTF-8' ) > 60 ) {
			$this->error = 'Имя должно содержать от 1 до 60 символов.';
			return;
		}

		$current_password = (string) wp_unslash( $_POST['mp_current_password'] ?? '' );
		$new_password     = (string) wp_unslash( $_POST['mp_new_password'] ?? '' );
		$new_password2    = (string) wp_unslash( $_POST['mp_new_password_confirm'] ?? '' );

		$update = array(
			'ID'           => $user_id,
			'display_name' => $display_name,
		);

		if ( '' !== $new_password || '' !== $new_password2 ) {
			if ( ! wp_check_password( $current_password, $user->user_pass, $user_id ) ) {
				$this->error = 'Неверный текущий пароль.';
				return;
			}
			if ( mb_strlen( $new_password, 'UTF-8' ) < 6 ) {
				$this->error = 'Пароль должен содержать минимум 6 символов.';
				return;
			}
			if ( $new_password !== $new_password2 ) {
				$this->error = 'Пароли не совпадают.';
				return;
			}
			$update['user_pass'] = $new_password;
		}

		$result = wp_update_user( $update );
		if ( is_wp_error( $result ) ) {
			$this->error = 'Не удалось сохранить изменения профиля.';
			return;
		}

		if ( isset( $update['user_pass'] ) ) {
			wp_set_auth_cookie( $user_id, true, is_ssl() );
		}

		$redirect = add_query_arg( 'profile', 'updated', remove_query_arg( 'profile', $this->get_current_url() ) );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Вход.
	 */
	private function handle_login(): void {
		$this->error_context = 'login';

		$login    = sanitize_user( wp_unslash( $_POST['mp_login'] ?? '' ), true );
		$password = (string) wp_unslash( $_POST['mp_password'] ?? '' );

		if ( '' === $login || '' === $password ) {
			$this->error = 'Введите логин и пароль.';
			return;
		}

		$user = wp_signon(
			array(
				'user_login'    => $login,
				'user_password' => $password,
				'remember'      => true,
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			$this->error = 'Неверный логин или пароль.';
			return;
		}

		$redirect = $this->get_redirect();
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Регистрация.
	 */
	private function handle_register(): void {
		$this->error_context = 'register';

		$login     = sanitize_user( wp_unslash( $_POST['mp_login'] ?? '' ), true );
		$password  = (string) wp_unslash( $_POST['mp_password'] ?? '' );
		$password2 = (string) wp_unslash( $_POST['mp_password_confirm'] ?? '' );

		if ( ! preg_match( '/^[a-zA-Z0-9_-]{3,30}$/', $login ) ) {
			$this->error = 'Логин: от 3 до 30 символов, латиница, цифры, дефис или подчёркивание.';
			return;
		}

		if ( username_exists( $login ) ) {
			$this->error = 'Такой логин уже занят. Придумайте другой.';
			return;
		}

		if ( mb_strlen( $password, 'UTF-8' ) < 6 ) {
			$this->error = 'Пароль должен содержать минимум 6 символов.';
			return;
		}

		if ( $password !== $password2 ) {
			$this->error = 'Пароли не совпадают.';
			return;
		}

		$email = $login . '@mediapolka.local';
		if ( email_exists( $email ) ) {
			$email = $login . '-' . wp_generate_password( 6, false, false ) . '@mediapolka.local';
		}

		$user_id = wp_create_user( $login, $password, $email );

		if ( is_wp_error( $user_id ) ) {
			$this->error = 'Не удалось создать аккаунт. Попробуйте другой логин.';
			return;
		}

		$user = new WP_User( $user_id );
		$user->set_role( 'subscriber' );
		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $login,
				'nickname'     => $login,
			)
		);

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
		do_action( 'wp_login', $login, get_user_by( 'id', $user_id ) );

		$redirect = $this->get_redirect();
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Куда перенаправить после входа.
	 *
	 * @return string
	 */
	private function get_redirect(): string {
		$redirect = isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : '';
		$redirect = wp_validate_redirect( $redirect, home_url( '/moya-polka/' ) );

		if ( ! $redirect ) {
			return home_url( '/moya-polka/' );
		}

		$login_path = wp_parse_url( home_url( '/vhod/' ), PHP_URL_PATH );
		$send_path  = wp_parse_url( $redirect, PHP_URL_PATH );

		if ( $login_path && $send_path === $login_path ) {
			return home_url( '/moya-polka/' );
		}

		return $redirect;
	}

	/**
	 * Вывод формы/профиля.
	 *
	 * @return string
	 */
	public function render(): string {
		if ( is_user_logged_in() ) {
			return $this->render_logged_in();
		}

		ob_start();
		?>
		<div class="mp-auth" id="mp-auth">
			<div class="mp-auth-card">
				<div class="mp-auth-head">
					<span class="mp-eyebrow">Личный кабинет</span>
					<h2>Вход в «Медиа-Полку»</h2>
					<p>Оценки, заметки и статистика видны только вам.</p>
				</div>

				<?php if ( $this->error ) : ?>
					<div class="mp-alert mp-alert-error" role="alert"><?php echo esc_html( $this->error ); ?></div>
				<?php endif; ?>

				<div class="mp-auth-tabs" role="tablist" aria-label="Вход или регистрация">
					<button type="button" class="mp-auth-tab <?php echo 'register' !== $this->error_context ? 'is-active' : ''; ?>" data-auth-tab="login" role="tab" aria-selected="<?php echo 'register' !== $this->error_context ? 'true' : 'false'; ?>">Вход</button>
					<button type="button" class="mp-auth-tab <?php echo 'register' === $this->error_context ? 'is-active' : ''; ?>" data-auth-tab="register" role="tab" aria-selected="<?php echo 'register' === $this->error_context ? 'true' : 'false'; ?>">Регистрация</button>
				</div>

				<div class="mp-auth-panel" data-auth-panel="login" <?php echo 'register' === $this->error_context ? 'hidden' : ''; ?>>
					<form method="post" class="mp-form" autocomplete="on">
						<?php wp_nonce_field( 'mp_auth_action', 'mp_auth_nonce' ); ?>
						<input type="hidden" name="mp_auth_action" value="login">
						<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $this->get_current_url() ); ?>">
						<div class="mp-hp" aria-hidden="true"><label>Сайт<input type="text" name="mp_website" tabindex="-1" autocomplete="off"></label></div>

						<label class="mp-field">
							<span>Логин</span>
							<input type="text" name="mp_login" required autocomplete="username" placeholder="например, artem">
						</label>

						<label class="mp-field">
							<span>Пароль</span>
							<span class="mp-password-wrap">
								<input type="password" name="mp_password" required autocomplete="current-password" placeholder="••••••••">
								<button type="button" class="mp-password-toggle" data-toggle-password aria-label="Показать пароль">Показать</button>
							</span>
						</label>

						<button type="submit" class="mp-btn mp-btn-block">Войти</button>
					</form>
				</div>

				<div class="mp-auth-panel" data-auth-panel="register" <?php echo 'register' !== $this->error_context ? 'hidden' : ''; ?>>
					<form method="post" class="mp-form" autocomplete="on">
						<?php wp_nonce_field( 'mp_auth_action', 'mp_auth_nonce' ); ?>
						<input type="hidden" name="mp_auth_action" value="register">
						<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $this->get_current_url() ); ?>">
						<div class="mp-hp" aria-hidden="true"><label>Сайт<input type="text" name="mp_website" tabindex="-1" autocomplete="off"></label></div>

						<label class="mp-field">
							<span>Логин</span>
							<input type="text" name="mp_login" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_\-]{3,30}" autocomplete="username" placeholder="латиница, цифры, _ или -">
							<small>От 3 до 30 символов. Этот логин вы будете вводить при входе.</small>
						</label>

						<label class="mp-field">
							<span>Пароль</span>
							<span class="mp-password-wrap">
								<input type="password" name="mp_password" required minlength="6" autocomplete="new-password" placeholder="минимум 6 символов">
								<button type="button" class="mp-password-toggle" data-toggle-password aria-label="Показать пароль">Показать</button>
							</span>
						</label>

						<label class="mp-field">
							<span>Повторите пароль</span>
							<input type="password" name="mp_password_confirm" required minlength="6" autocomplete="new-password" placeholder="ещё раз">
						</label>

						<label class="mp-check">
							<input type="checkbox" required>
							<span>Я понимаю, что это учебный проект, и данные хранятся локально.</span>
						</label>

						<button type="submit" class="mp-btn mp-btn-block">Создать аккаунт</button>
					</form>
				</div>

				<p class="mp-auth-note"><?php echo mp_icon( 'lock' ); ?> Пароль хранится в виде хеша. Оценки и комментарии не публикуются.</p>
			</div>

			<div class="mp-auth-side">
				<div class="mp-auth-side-inner">
					<span class="mp-eyebrow">Почему это удобно</span>
					<h3>Одна полка для всего, что вы читаете, смотрите и проходите</h3>
					<ul class="mp-check-list">
						<li><?php echo mp_icon( 'check' ); ?> Книги, фильмы, сериалы и игры в одном месте</li>
						<li><?php echo mp_icon( 'check' ); ?> Личные оценки по десятибалльной шкале</li>
						<li><?php echo mp_icon( 'check' ); ?> Заметки с датой — только для вас</li>
						<li><?php echo mp_icon( 'check' ); ?> Статистика и фильтры по типам</li>
					</ul>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Профиль авторизованного пользователя.
	 *
	 * @return string
	 */
	private function render_logged_in(): string {
		$user  = wp_get_current_user();
		$stats = MP_DB::stats( $user->ID );
		$saved = isset( $_GET['profile'] ) && 'updated' === sanitize_key( wp_unslash( $_GET['profile'] ) );

		ob_start();
		?>
		<div class="mp-profile">
			<?php if ( $this->error ) : ?>
				<div class="mp-alert mp-alert-error" role="alert"><?php echo esc_html( $this->error ); ?></div>
			<?php elseif ( $saved ) : ?>
				<div class="mp-alert mp-alert-success" role="status">Изменения профиля сохранены.</div>
			<?php endif; ?>

			<div class="mp-profile-card">
				<div class="mp-profile-avatar"><?php echo get_avatar( $user->ID, 112, '', $user->display_name, array( 'class' => 'mp-avatar' ) ); ?></div>
				<div class="mp-profile-main">
					<span class="mp-eyebrow">Профиль</span>
					<h2><?php echo esc_html( $user->display_name ); ?></h2>
					<p class="mp-profile-login">@<?php echo esc_html( $user->user_login ); ?> · с <?php echo esc_html( mp_format_date( $user->user_registered ) ); ?></p>
					<p class="mp-profile-text">Здесь хранится ваша личная коллекция. Оценки, комментарии и даты видны только вам.</p>
					<div class="mp-profile-actions">
						<a class="mp-btn mp-btn-ghost" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Выйти</a>
					</div>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<p class="mp-profile-admin"><a href="<?php echo esc_url( admin_url( 'admin.php?page=mp-library' ) ); ?>">Админ-панель «Медиа-Полки»</a></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="mp-profile-stats">
				<div class="mp-mini-stat"><strong><?php echo esc_html( (string) $stats['total'] ); ?></strong><span>записей на полке</span></div>
				<div class="mp-mini-stat"><strong><?php echo esc_html( (string) $stats['rated'] ); ?></strong><span>с оценкой</span></div>
				<div class="mp-mini-stat"><strong><?php echo null !== $stats['avg_rating'] ? esc_html( number_format_i18n( $stats['avg_rating'], 1 ) ) : '—'; ?></strong><span>средняя оценка</span></div>
				<div class="mp-mini-stat"><strong><?php echo esc_html( (string) $stats['comments'] ); ?></strong><span>заметок</span></div>
			</div>

			<div class="mp-profile-edit mp-panel">
				<div class="mp-panel-head"><h3>Редактирование профиля</h3><span>имя и пароль</span></div>
				<form method="post" class="mp-form" autocomplete="off">
					<?php wp_nonce_field( 'mp_auth_action', 'mp_auth_nonce' ); ?>
					<input type="hidden" name="mp_auth_action" value="profile">
					<div class="mp-hp" aria-hidden="true"><label>Сайт<input type="text" name="mp_website" tabindex="-1" autocomplete="off"></label></div>
					<label class="mp-field">
						<span>Отображаемое имя</span>
						<input type="text" name="mp_display_name" required maxlength="60" value="<?php echo esc_attr( $user->display_name ); ?>" autocomplete="nickname">
					</label>
					<p class="mp-dialog-hint">Логин <strong><?php echo esc_html( $user->user_login ); ?></strong> изменить нельзя. Для смены пароля заполните три поля ниже; чтобы изменить только имя, оставьте их пустыми.</p>
					<div class="mp-form-grid">
						<label class="mp-field">
							<span>Текущий пароль</span>
							<input type="password" name="mp_current_password" autocomplete="current-password" placeholder="нужен для смены пароля">
						</label>
						<label class="mp-field">
							<span>Новый пароль</span>
							<input type="password" name="mp_new_password" minlength="6" autocomplete="new-password" placeholder="минимум 6 символов">
						</label>
						<label class="mp-field">
							<span>Повторите новый пароль</span>
							<input type="password" name="mp_new_password_confirm" minlength="6" autocomplete="new-password" placeholder="ещё раз">
						</label>
					</div>
					<button type="submit" class="mp-btn">Сохранить изменения</button>
				</form>
			</div>

		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Текущий URL.
	 *
	 * @return string
	 */
	private function get_current_url(): string {
		$scheme = is_ssl() ? 'https://' : 'http://';
		$host   = wp_unslash( $_SERVER['HTTP_HOST'] ?? '' );
		$uri    = wp_unslash( $_SERVER['REQUEST_URI'] ?? '' );

		return $scheme . $host . $uri;
	}
}
