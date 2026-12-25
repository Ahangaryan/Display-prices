<?php
/**
 * Admin panel: menus, settings handlers, AJAX and page rendering.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Admin {

	/**
	 * AJAX request flag.
	 *
	 * @var bool
	 */
	private static $ajax = false;

	/**
	 * Notices collected during the current request.
	 *
	 * @var array<int, array{type:string,message:string}>
	 */
	private static $notices = array();

	/**
	 * Allowed page slugs.
	 *
	 * @return array<int, string>
	 */
	private static function pages() {
		return array( 'display-prices', 'dp-connection', 'dp-prices', 'dp-style', 'dp-newsletter', 'dp-subscribers', 'dp-logs', 'dp-guide' );
	}

	/**
	 * Page titles.
	 *
	 * @return array<string, string>
	 */
	private static function titles() {
		return array(
			'display-prices' => 'داشبورد قیمت‌های ارزداد',
			'dp-connection'  => 'تنظیمات اتصال به ارزداد',
			'dp-prices'      => 'قیمت‌ها و نمایش',
			'dp-style'       => 'تنظیمات استایل و رنگ',
			'dp-newsletter'  => 'خبرنامه ایمیلی',
			'dp-subscribers' => 'مدیریت مشتریان خبرنامه',
			'dp-logs'        => 'لاگ ارسال ایمیل',
			'dp-guide'       => 'راهنمای شورت‌کدها',
		);
	}

	/**
	 * AJAX sub-actions mapped to admin-post handlers.
	 *
	 * @return array<int, string>
	 */
	private static function ajax_actions() {
		return array(
			'save_connection',
			'save_prices',
			'save_set',
			'delete_set',
			'fetch_catalog',
			'refresh_prices',
			'clear_cache',
			'save_style',
			'save_newsletter',
			'schedule_save',
			'schedule_delete',
			'group_add',
			'group_delete',
			'send_test_email',
			'subscriber_add',
			'subscriber_toggle',
			'subscriber_delete',
			'subscriber_group',
			'logs_clear',
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'api_admin_notice' ) );
		add_action( 'wp_ajax_dp_test_connection', array( __CLASS__, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_dp_load_page', array( __CLASS__, 'ajax_load_page' ) );
		add_action( 'wp_ajax_dp_admin_action', array( __CLASS__, 'ajax_admin_action' ) );

		$actions = array_merge( self::ajax_actions(), array( 'subscribers_export' ) );

		foreach ( $actions as $action ) {
			add_action( 'admin_post_dp_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
	}

	/**
	 * Register menu pages.
	 *
	 * @return void
	 */
	public static function menu() {
		$cap  = 'manage_options';
		$menu = __( 'قیمت‌های ارزداد', 'display-prices' );
		$tabs = array(
			'display-prices' => 'داشبورد',
			'dp-connection'  => 'تنظیمات اتصال',
			'dp-prices'      => 'قیمت‌ها و نمایش',
			'dp-style'       => 'استایل',
			'dp-newsletter'  => 'خبرنامه',
			'dp-subscribers' => 'مشتریان',
			'dp-logs'        => 'لاگ ارسال',
			'dp-guide'       => 'راهنمای شورت‌کد',
		);

		add_menu_page( $menu, $menu, $cap, 'display-prices', array( __CLASS__, 'page_dashboard' ), 'dashicons-chart-line', 56 );
		foreach ( $tabs as $slug => $label ) {
			add_submenu_page( 'display-prices', $label, $label, $cap, $slug, array( __CLASS__, 'page_' . self::method_suffix( $slug ) ) );
		}
	}

	/**
	 * View method suffix for a page slug.
	 *
	 * @param string $slug Page slug.
	 * @return string
	 */
	private static function method_suffix( $slug ) {
		$map = array(
			'display-prices' => 'dashboard',
			'dp-connection'  => 'connection',
			'dp-prices'      => 'prices',
			'dp-style'       => 'style',
			'dp-newsletter'  => 'newsletter',
			'dp-subscribers' => 'subscribers',
			'dp-logs'        => 'logs',
			'dp-guide'       => 'guide',
		);

		return isset( $map[ $slug ] ) ? $map[ $slug ] : 'dashboard';
	}

	/**
	 * Admin page slug.
	 *
	 * @return string
	 */
	private static function current_page() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		return $page;
	}

	/**
	 * Enqueue admin assets on plugin pages only.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! in_array( self::current_page(), self::pages(), true ) ) {
			return;
		}

		wp_enqueue_style( 'display-prices-admin', DP_URL . 'assets/css/admin.css', array(), DP_VERSION );
		wp_enqueue_script( 'display-prices-admin', DP_URL . 'assets/js/admin.js', array(), DP_VERSION, true );
		wp_localize_script(
			'display-prices-admin',
			'DP_Admin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dp_admin' ),
				'pages'   => self::pages(),
				'i18n'    => array(
					'confirmDelete' => 'آیا از حذف این مورد مطمئن هستید؟',
					'testing'       => 'در حال بررسی اتصال...',
					'saving'        => 'در حال ذخیره...',
					'loading'       => 'در حال بارگذاری...',
					'testError'     => 'بررسی اتصال ناموفق بود. لطفا دوباره تلاش کنید.',
					'networkError'  => 'ارتباط با سرور برقرار نشد. لطفا دوباره تلاش کنید.',
					'badResponse'   => 'پاسخ نامعتبر از سرور دریافت شد.',
				),
			)
		);
	}

	/**
	 * Dashboard notice when no valid API connection exists.
	 *
	 * @return void
	 */
	public static function api_admin_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = DP_Settings::get();
		$status   = get_option( 'dp_api_status', array() );
		$has_key  = '' !== trim( (string) $settings['api_key'] );

		if ( $has_key && is_array( $status ) && ! empty( $status['ok'] ) ) {
			return;
		}

		if ( ! $has_key ) {
			$message = 'افزونه Display Prices هنوز کلید API ندارد. برای نمایش قیمت‌ها از ارزداد API تهیه کنید.';
		} elseif ( is_array( $status ) && ! empty( $status['code'] ) && DP_API_Client::is_key_error( $status['code'] ) ) {
			$message = 'کلید API افزونه Display Prices نامعتبر یا غیرفعال است. برای نمایش قیمت‌ها کلید معتبر تهیه کنید.';
		} else {
			$message = 'اتصال API افزونه Display Prices هنوز تایید نشده است. کلید و آدرس API را بررسی کنید.';
		}

		$settings_url = admin_url( 'admin.php?page=dp-connection' );
		$guide_url    = 'https://arzdad.ir';

		echo '<div class="notice notice-warning dp-admin-notice"><p>';
		echo esc_html( $message ) . ' ';
		echo '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'تنظیمات اتصال', 'display-prices' ) . '</a> | ';
		echo '<a href="' . esc_url( $guide_url ) . '" target="_blank" rel="noopener nofollow">' . esc_html__( 'تهیه API از arzdad.ir', 'display-prices' ) . '</a>';
		echo '</p></div>';
	}

	/**
	 * Add a flash notice.
	 *
	 * @param string $type    success|error|warning|info.
	 * @param string $message Message.
	 * @return void
	 */
	public static function add_notice( $type, $message ) {
		$type    = in_array( $type, array( 'success', 'error', 'warning', 'info' ), true ) ? $type : 'info';
		$message = (string) $message;

		self::$notices[] = array(
			'type'    => $type,
			'message' => $message,
		);

		set_transient(
			'dp_notice_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			120
		);
	}

	/**
	 * Print and clear the flash notice.
	 *
	 * @return void
	 */
	public static function print_notices() {
		$key    = 'dp_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
			return;
		}

		delete_transient( $key );
		$type = isset( $notice['type'] ) ? (string) $notice['type'] : 'info';
		echo '<div class="dp-alert dp-alert-' . esc_attr( $type ) . '" role="status"><p>' . esc_html( (string) $notice['message'] ) . '</p></div>';
	}

	/**
	 * Last notice collected in this request.
	 *
	 * @return array{type:string,message:string}|null
	 */
	private static function last_notice() {
		if ( empty( self::$notices ) ) {
			return null;
		}

		return self::$notices[ count( self::$notices ) - 1 ];
	}

	/**
	 * Guard admin-post or AJAX requests.
	 *
	 * @return void
	 */
	private static function guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			if ( self::$ajax ) {
				wp_send_json_error( array( 'message' => 'دسترسی لازم را ندارید.' ) );
			}
			wp_die( 'دسترسی لازم را ندارید.' );
		}

		if ( self::$ajax ) {
			if ( ! check_ajax_referer( 'dp_admin', 'dp_nonce', false ) ) {
				wp_send_json_error( array( 'message' => 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.' ) );
			}
			return;
		}

		check_admin_referer( 'dp_admin', 'dp_nonce' );
	}

	/**
	 * Redirect to a plugin page, or return JSON for AJAX requests.
	 *
	 * @param string               $page Page slug.
	 * @param array<string, mixed> $args Extra query args.
	 * @return void
	 */
	private static function redirect( $page, $args = array() ) {
		if ( self::$ajax ) {
			delete_transient( 'dp_notice_' . get_current_user_id() );
			$page   = in_array( $page, self::pages(), true ) ? $page : 'display-prices';
			$notice = self::last_notice();
			$type   = $notice ? $notice['type'] : 'success';
			$url    = add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
			$payload = array(
				'message' => $notice ? $notice['message'] : '',
				'type'    => $type,
				'page'    => $page,
				'title'   => self::titles()[ $page ] ?? '',
				'url'     => $url,
				'html'    => self::page_content( $page, $args ),
			);

			if ( 'error' === $type ) {
				wp_send_json_error( $payload );
			}
			wp_send_json_success( $payload );
		}

		$url = add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Form nonce field.
	 *
	 * @return void
	 */
	public static function nonce_field() {
		wp_nonce_field( 'dp_admin', 'dp_nonce' );
	}

	/**
	 * Shared page header with AJAX nav tabs.
	 *
	 * @param string $title Page title.
	 * @param string $page  Current page slug.
	 * @return void
	 */
	public static function page_header( $title, $page ) {
		$tabs = array(
			'display-prices' => 'داشبورد',
			'dp-connection'  => 'تنظیمات اتصال',
			'dp-prices'      => 'قیمت‌ها و نمایش',
			'dp-style'       => 'استایل',
			'dp-newsletter'  => 'خبرنامه',
			'dp-subscribers' => 'مشتریان',
			'dp-logs'        => 'لاگ ارسال',
			'dp-guide'       => 'راهنمای شورت‌کد',
		);
		?>
		<div class="wrap dp-admin" id="dp-admin-app" data-page="<?php echo esc_attr( $page ); ?>">
			<h1 class="dp-admin-title" id="dp-admin-title"><?php echo esc_html( $title ); ?></h1>
			<?php self::print_notices(); ?>
			<div id="dp-messages" class="dp-messages" aria-live="polite"></div>
			<nav class="dp-nav-tabs" aria-label="صفحات افزونه">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a class="dp-nav-tab <?php echo $slug === $page ? 'is-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>" data-page="<?php echo esc_attr( $slug ); ?>"<?php echo $slug === $page ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div id="dp-panel" class="dp-panel">
		<?php
	}

	/**
	 * Close the page wrapper.
	 *
	 * @return void
	 */
	public static function page_footer() {
		echo '</div></div>';
	}

	/**
	 * Render a view file with variables.
	 *
	 * @param string               $view View name.
	 * @param array<string, mixed> $vars Variables.
	 * @return void
	 */
	private static function view( $view, $vars = array() ) {
		$file = DP_PATH . 'includes/admin/' . $view . '.php';
		if ( ! file_exists( $file ) ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $vars, EXTR_SKIP );
		include $file;
	}

	/**
	 * Render page content as a string (used by AJAX and full page loads).
	 *
	 * @param string               $page Page slug.
	 * @param array<string, mixed> $args Query args.
	 * @return string
	 */
	private static function page_content( $page, $args = array() ) {
		$settings = DP_Settings::get();
		$status   = get_option( 'dp_api_status', array() );
		$status   = is_array( $status ) ? $status : array();

		ob_start();

		switch ( $page ) {
			case 'dp-connection':
				self::view( 'connection', array( 'settings' => $settings, 'status' => $status ) );
				break;

			case 'dp-prices':
				$catalog = DP_Prices::get_catalog();
				$order   = isset( $settings['price_order'] ) && is_array( $settings['price_order'] ) ? $settings['price_order'] : array();
				$rows    = $catalog;
				usort(
					$rows,
					static function ( $a, $b ) use ( $order ) {
						$oa = isset( $order[ $a['key'] ] ) ? (int) $order[ $a['key'] ] : 9999;
						$ob = isset( $order[ $b['key'] ] ) ? (int) $order[ $b['key'] ] : 9999;
						return $oa <=> $ob;
					}
				);
				self::view( 'prices', array( 'settings' => $settings, 'rows' => $rows, 'catalog' => $catalog, 'status' => $status ) );
				break;

			case 'dp-style':
				self::view( 'style', array( 'settings' => $settings ) );
				break;

			case 'dp-newsletter':
				$schedules = isset( $settings['schedules'] ) && is_array( $settings['schedules'] ) ? $settings['schedules'] : array();
				$edit_id   = isset( $args['edit'] ) ? sanitize_text_field( (string) $args['edit'] ) : '';
				$editing   = null;
				if ( '' !== $edit_id ) {
					foreach ( $schedules as $schedule ) {
						if ( isset( $schedule['id'] ) && $schedule['id'] === $edit_id ) {
							$editing = $schedule;
							break;
						}
					}
				}
				self::view(
					'newsletter',
					array(
						'settings'      => $settings,
						'schedules'     => $schedules,
						'editing'       => $editing,
						'groups'        => DP_Subscribers::groups(),
						'price_options' => self::price_options(),
					)
				);
				break;

			case 'dp-subscribers':
				$filters = array(
					'search' => isset( $args['s'] ) ? sanitize_text_field( (string) $args['s'] ) : '',
					'status' => isset( $args['status'] ) && in_array( (string) $args['status'], array( '0', '1' ), true ) ? (string) $args['status'] : '',
					'group'  => isset( $args['group'] ) && is_numeric( $args['group'] ) ? (string) (int) $args['group'] : '',
				);
				$paged   = isset( $args['paged'] ) ? max( 1, (int) $args['paged'] ) : 1;
				$per     = 20;
				$total   = DP_Subscribers::count( $filters );
				$rows    = DP_Subscribers::search(
					array_merge(
						$filters,
						array(
							'per_page' => $per,
							'page'     => $paged,
						)
					)
				);
				self::view(
					'subscribers',
					array(
						'filters' => $filters,
						'rows'    => $rows,
						'total'   => $total,
						'paged'   => $paged,
						'per'     => $per,
						'groups'  => DP_Subscribers::groups(),
					)
				);
				break;

			case 'dp-logs':
				$level = isset( $args['level'] ) && in_array( $args['level'], array( 'success', 'error', 'info', 'warning' ), true ) ? sanitize_key( (string) $args['level'] ) : '';
				$paged = isset( $args['paged'] ) ? max( 1, (int) $args['paged'] ) : 1;
				$per   = 30;
				$total = DP_Log::count( $level );
				$rows  = DP_Log::get_logs(
					array(
						'level'    => $level,
						'per_page' => $per,
						'page'     => $paged,
					)
				);
				self::view(
					'logs',
					array(
						'level' => $level,
						'rows'  => $rows,
						'total' => $total,
						'paged' => $paged,
						'per'   => $per,
					)
				);
				break;

			case 'dp-guide':
				self::view( 'guide', array( 'settings' => $settings ) );
				break;

			case 'display-prices':
			default:
				$catalog = DP_Prices::get_catalog();
				$last    = (int) get_option( DP_Prices::LAST_FETCH, 0 );
				$stats   = array(
					'catalog'            => count( $catalog ),
					'selected'           => count( $settings['selected_prices'] ),
					'subscribers_active' => DP_Subscribers::count( array( 'status' => '1' ) ),
					'subscribers_total'  => DP_Subscribers::count(),
					'last_fetch'         => $last,
					'last_update'        => 0,
				);
				foreach ( $catalog as $item ) {
					$stats['last_update'] = max( $stats['last_update'], (int) $item['updated_ts'] );
				}
				self::view(
					'dashboard',
					array(
						'settings'  => $settings,
						'status'    => $status,
						'stats'     => $stats,
						'next_cron' => wp_next_scheduled( DP_Cron::HOOK ),
					)
				);
				break;
		}

		return (string) ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * Pages
	 * ------------------------------------------------------------------ */

	/**
	 * Dashboard page.
	 *
	 * @return void
	 */
	public static function page_dashboard() {
		self::render_page( 'display-prices' );
	}

	/**
	 * Connection settings page.
	 *
	 * @return void
	 */
	public static function page_connection() {
		self::render_page( 'dp-connection' );
	}

	/**
	 * Prices and sets page.
	 *
	 * @return void
	 */
	public static function page_prices() {
		self::render_page( 'dp-prices' );
	}

	/**
	 * Style page.
	 *
	 * @return void
	 */
	public static function page_style() {
		self::render_page( 'dp-style' );
	}

	/**
	 * Newsletter page.
	 *
	 * @return void
	 */
	public static function page_newsletter() {
		self::render_page( 'dp-newsletter' );
	}

	/**
	 * Subscribers page.
	 *
	 * @return void
	 */
	public static function page_subscribers() {
		self::render_page( 'dp-subscribers' );
	}

	/**
	 * Logs page.
	 *
	 * @return void
	 */
	public static function page_logs() {
		self::render_page( 'dp-logs' );
	}

	/**
	 * Shortcode guide page.
	 *
	 * @return void
	 */
	public static function page_guide() {
		self::render_page( 'dp-guide' );
	}

	/**
	 * Shared page renderer.
	 *
	 * @param string $page Page slug.
	 * @return void
	 */
	private static function render_page( $page ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$args  = array();
		foreach ( array( 'edit', 's', 'status', 'group', 'level', 'paged', 'tab' ) as $key ) {
			if ( isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$args[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}

		$titles = self::titles();
		self::page_header( $titles[ $page ] ?? '', $page );
		echo self::page_content( $page, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup is escaped in views.
		self::page_footer();
	}

	/**
	 * Price options for admin forms, only from the live API response.
	 *
	 * @return array<string, string>
	 */
	private static function price_options() {
		$options = array();
		foreach ( DP_Prices::get_catalog() as $row ) {
			$options[ $row['key'] ] = $row['name'];
		}

		return $options;
	}

	/* ---------------------------------------------------------------------
	 * AJAX endpoints
	 * ------------------------------------------------------------------ */

	/**
	 * AJAX: load a plugin page panel without reloading.
	 *
	 * @return void
	 */
	public static function ajax_load_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی لازم را ندارید.' ) );
		}

		if ( ! check_ajax_referer( 'dp_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.' ) );
		}

		$page = isset( $_POST['page'] ) ? sanitize_key( wp_unslash( $_POST['page'] ) ) : '';
		if ( ! in_array( $page, self::pages(), true ) ) {
			wp_send_json_error( array( 'message' => 'صفحه درخواستی معتبر نیست.' ) );
		}

		$args = array();
		if ( isset( $_POST['args'] ) ) {
			$raw = json_decode( (string) wp_unslash( $_POST['args'] ), true );
			if ( is_array( $raw ) ) {
				foreach ( array( 'edit', 's', 'status', 'group', 'level', 'paged', 'tab' ) as $key ) {
					if ( isset( $raw[ $key ] ) ) {
						$args[ $key ] = sanitize_text_field( (string) $raw[ $key ] );
					}
				}
			}
		}

		$url = add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
		wp_send_json_success(
			array(
				'page'  => $page,
				'title' => self::titles()[ $page ] ?? '',
				'url'   => $url,
				'html'  => self::page_content( $page, $args ),
			)
		);
	}

	/**
	 * AJAX: run one of the panel actions and return JSON with updated panel HTML.
	 *
	 * @return void
	 */
	public static function ajax_admin_action() {
		self::$ajax = true;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی لازم را ندارید.' ) );
		}

		if ( ! check_ajax_referer( 'dp_admin', 'dp_nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.' ) );
		}

		$subaction = isset( $_POST['subaction'] ) ? sanitize_key( wp_unslash( $_POST['subaction'] ) ) : '';
		if ( ! in_array( $subaction, self::ajax_actions(), true ) ) {
			wp_send_json_error( array( 'message' => 'عملیات درخواستی معتبر نیست.' ) );
		}

		$method = 'handle_' . $subaction;
		if ( is_callable( array( __CLASS__, $method ) ) ) {
			call_user_func( array( __CLASS__, $method ) );
		}

		wp_send_json_error( array( 'message' => 'عملیات انجام نشد.' ) );
	}

	/**
	 * AJAX: test API connection with form values.
	 *
	 * @return void
	 */
	public static function ajax_test_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی لازم را ندارید.' ) );
		}

		if ( ! check_ajax_referer( 'dp_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.' ) );
		}

		$base  = isset( $_POST['api_base'] ) ? sanitize_text_field( wp_unslash( $_POST['api_base'] ) ) : '';
		$key   = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		$clear = isset( $_POST['clear_key'] ) && '1' === (string) $_POST['clear_key'];

		if ( $clear ) {
			$key = '';
		} elseif ( '' === trim( $key ) ) {
			$settings = DP_Settings::get();
			$key      = (string) $settings['api_key'];
		}

		$result = DP_API_Client::test_connection( $base, $key );

		$payload = array(
			'ok'      => ! empty( $result['ok'] ),
			'message' => (string) $result['message'],
		);

		if ( ! empty( $result['ok'] ) ) {
			wp_send_json_success( $payload );
		}

		wp_send_json_error( $payload );
	}

	/* ---------------------------------------------------------------------
	 * Admin-post handlers
	 * ------------------------------------------------------------------ */

	/**
	 * Save connection and promo box settings.
	 *
	 * @return void
	 */
	public static function handle_save_connection() {
		self::guard();

		$old  = DP_Settings::get();
		$base = isset( $_POST['api_base'] ) ? sanitize_text_field( wp_unslash( $_POST['api_base'] ) ) : '';

		$key   = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		$clear = isset( $_POST['clear_key'] );
		if ( $clear ) {
			$key = '';
		} elseif ( '' === trim( $key ) ) {
			$key = (string) $old['api_key'];
		}

		$ttl    = isset( $_POST['cache_ttl'] ) ? (int) $_POST['cache_ttl'] : 60;
		$format = isset( $_POST['update_format'] ) ? sanitize_key( wp_unslash( $_POST['update_format'] ) ) : 'relative';

		$values = array(
			'api_base'      => DP_API_Client::normalize_base( $base ),
			'api_key'       => $key,
			'cache_ttl'     => max( 5, min( 300, $ttl ) ),
			'update_format' => in_array( $format, array( 'relative', 'jalali', 'both' ), true ) ? $format : 'relative',
			'promo_enabled' => isset( $_POST['promo_enabled'] ) ? 1 : 0,
			'promo_title'   => isset( $_POST['promo_title'] ) ? DP_Formatter::normalize_persian( sanitize_text_field( wp_unslash( $_POST['promo_title'] ) ) ) : $old['promo_title'],
			'promo_text'    => isset( $_POST['promo_text'] ) ? DP_Formatter::normalize_persian( sanitize_textarea_field( wp_unslash( $_POST['promo_text'] ) ) ) : $old['promo_text'],
			'promo_button_text' => isset( $_POST['promo_button_text'] ) ? DP_Formatter::normalize_persian( sanitize_text_field( wp_unslash( $_POST['promo_button_text'] ) ) ) : $old['promo_button_text'],
			'promo_url'     => isset( $_POST['promo_url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['promo_url'] ) ) ) : $old['promo_url'],
			'promo_image'   => isset( $_POST['promo_image'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['promo_image'] ) ) ) : $old['promo_image'],
			'promo_bg_color' => DP_Settings::sanitize_hex( isset( $_POST['promo_bg_color'] ) ? sanitize_text_field( wp_unslash( $_POST['promo_bg_color'] ) ) : $old['promo_bg_color'], '#ffffff' ),
			'promo_text_color' => DP_Settings::sanitize_hex( isset( $_POST['promo_text_color'] ) ? sanitize_text_field( wp_unslash( $_POST['promo_text_color'] ) ) : $old['promo_text_color'], '#1f2937' ),
			'promo_btn_color' => DP_Settings::sanitize_hex( isset( $_POST['promo_btn_color'] ) ? sanitize_text_field( wp_unslash( $_POST['promo_btn_color'] ) ) : $old['promo_btn_color'], '#c9971c' ),
			'promo_btn_text_color' => DP_Settings::sanitize_hex( isset( $_POST['promo_btn_text_color'] ) ? sanitize_text_field( wp_unslash( $_POST['promo_btn_text_color'] ) ) : $old['promo_btn_text_color'], '#ffffff' ),
		);

		if ( '' === $values['promo_url'] ) {
			$values['promo_url'] = 'https://arzdad.ir';
		}

		DP_Settings::update( $values );

		self::add_notice( 'success', 'تنظیمات اتصال ذخیره شد.' );
		self::redirect( 'dp-connection' );
	}

	/**
	 * Save selected prices and order. Only keys available in the live API response are kept.
	 *
	 * @return void
	 */
	public static function handle_save_prices() {
		self::guard();

		$allowed  = DP_Prices::allowed_keys();
		$selected = isset( $_POST['selected'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['selected'] ) ) : array();
		$selected = array_values( array_unique( array_filter( $selected ) ) );
		if ( ! empty( $allowed ) ) {
			$selected = array_values( array_intersect( $selected, $allowed ) );
		} else {
			$selected = array();
		}

		$order_in = isset( $_POST['order'] ) && is_array( $_POST['order'] ) ? wp_unslash( $_POST['order'] ) : array();
		$order    = array();

		foreach ( $selected as $key ) {
			$order[ $key ] = isset( $order_in[ $key ] ) ? (int) $order_in[ $key ] : 0;
		}

		asort( $order );

		DP_Settings::update(
			array(
				'selected_prices' => $selected,
				'price_order'     => $order,
			)
		);

		self::add_notice( 'success', 'قیمت‌های انتخاب‌شده و ترتیب نمایش ذخیره شد.' );
		self::redirect( 'dp-prices' );
	}

	/**
	 * Save a saved set. Only keys available in the live API response are kept.
	 *
	 * @return void
	 */
	public static function handle_save_set() {
		self::guard();

		$settings = DP_Settings::get();
		$name     = isset( $_POST['set_name'] ) ? DP_Formatter::normalize_persian( sanitize_text_field( wp_unslash( $_POST['set_name'] ) ) ) : '';
		$slug     = isset( $_POST['set_slug'] ) ? sanitize_key( wp_unslash( $_POST['set_slug'] ) ) : '';
		$ids      = isset( $_POST['set_ids'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['set_ids'] ) ) ) ) ) : array();
		$allowed  = DP_Prices::allowed_keys();
		if ( ! empty( $allowed ) ) {
			$ids = array_values( array_intersect( $ids, $allowed ) );
		} else {
			$ids = array();
		}

		if ( '' === trim( $name ) || empty( $ids ) ) {
			self::add_notice( 'error', 'نام مجموعه و حداقل یک قیمت معتبر از API را انتخاب کنید.' );
			self::redirect( 'dp-prices' );
		}

		if ( '' === $slug ) {
			$slug = 'set-' . wp_rand( 1000, 9999 );
		}

		$sets = isset( $settings['sets'] ) && is_array( $settings['sets'] ) ? $settings['sets'] : array();
		$new  = array();
		$done = false;

		foreach ( $sets as $set ) {
			if ( isset( $set['slug'] ) && sanitize_key( $set['slug'] ) === $slug ) {
				$new[] = array(
					'name' => $name,
					'slug' => $slug,
					'ids'  => $ids,
				);
				$done = true;
			} else {
				$new[] = $set;
			}
		}

		if ( ! $done ) {
			$new[] = array(
				'name' => $name,
				'slug' => $slug,
				'ids'  => $ids,
			);
		}

		DP_Settings::update( array( 'sets' => array_slice( $new, 0, 50 ) ) );
		self::add_notice( 'success', 'مجموعه «' . $name . '» با نامک ' . $slug . ' ذخیره شد.' );
		self::redirect( 'dp-prices' );
	}

	/**
	 * Delete a saved set.
	 *
	 * @return void
	 */
	public static function handle_delete_set() {
		self::guard();

		$slug     = isset( $_POST['set_slug'] ) ? sanitize_key( wp_unslash( $_POST['set_slug'] ) ) : '';
		$settings = DP_Settings::get();
		$sets     = array();

		foreach ( (array) $settings['sets'] as $set ) {
			if ( isset( $set['slug'] ) && sanitize_key( $set['slug'] ) === $slug ) {
				continue;
			}
			$sets[] = $set;
		}

		DP_Settings::update( array( 'sets' => $sets ) );
		self::add_notice( 'success', 'مجموعه حذف شد.' );
		self::redirect( 'dp-prices' );
	}

	/**
	 * Fetch the live catalog from the API.
	 *
	 * @return void
	 */
	public static function handle_fetch_catalog() {
		self::guard();

		$result = DP_Prices::refresh_catalog();

		if ( is_wp_error( $result ) ) {
			self::add_notice( 'error', DP_API_Client::error_message( $result ) );
		} else {
			self::add_notice( 'success', 'لیست قیمت‌ها دریافت شد. ' . DP_Formatter::to_persian_digits( (string) $result ) . ' قیمت برای این کلید در دسترس است.' );
		}

		$return = isset( $_POST['dp_return'] ) ? sanitize_key( wp_unslash( $_POST['dp_return'] ) ) : 'dp-prices';
		self::redirect( in_array( $return, self::pages(), true ) ? $return : 'dp-prices' );
	}

	/**
	 * Clear caches and fetch fresh prices.
	 *
	 * @return void
	 */
	public static function handle_refresh_prices() {
		self::guard();

		$data = DP_Prices::get_all( true );

		if ( is_wp_error( $data['error'] ) || empty( $data['items'] ) ) {
			$error = is_wp_error( $data['error'] ) ? $data['error'] : new WP_Error( 'dp_empty_response', 'قیمتی دریافت نشد.' );
			self::add_notice( 'error', DP_API_Client::error_message( $error ) );
		} else {
			self::add_notice( 'success', DP_Formatter::to_persian_digits( (string) count( $data['items'] ) ) . ' قیمت با موفقیت از ارزداد دریافت شد.' );
		}

		self::redirect( 'display-prices' );
	}

	/**
	 * Clear cached prices.
	 *
	 * @return void
	 */
	public static function handle_clear_cache() {
		self::guard();

		DP_Prices::clear_cache();
		self::add_notice( 'success', 'کش قیمت‌ها پاک شد.' );

		$return = isset( $_POST['dp_return'] ) ? sanitize_key( wp_unslash( $_POST['dp_return'] ) ) : 'display-prices';
		self::redirect( in_array( $return, self::pages(), true ) ? $return : 'display-prices' );
	}

	/**
	 * Save style settings.
	 *
	 * @return void
	 */
	public static function handle_save_style() {
		self::guard();

		$old    = DP_Settings::get();
		$themes = DP_Settings::themes();
		$theme  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : 'light';
		$theme  = isset( $themes[ $theme ] ) ? $theme : 'light';

		$colors = array(
			'primary_color' => '#c9971c',
			'text_color'    => '#1f2937',
			'bg_color'      => '#ffffff',
			'up_color'      => '#15803d',
			'down_color'    => '#dc2626',
			'border_color'  => '#e5e7eb',
			'shadow_color'  => '#111827',
		);
		$values = array(
			'theme'             => $theme,
			'shadow_opacity'    => max( 0, min( 100, isset( $_POST['shadow_opacity'] ) ? (int) $_POST['shadow_opacity'] : 12 ) ),
			'shadow_enabled'    => isset( $_POST['shadow_enabled'] ) ? 1 : 0,
			'font_family'       => isset( $_POST['font_family'] ) ? sanitize_key( wp_unslash( $_POST['font_family'] ) ) : 'system',
			'font_custom'       => isset( $_POST['font_custom'] ) ? sanitize_text_field( wp_unslash( $_POST['font_custom'] ) ) : '',
			'font_size'         => max( 10, min( 36, isset( $_POST['font_size'] ) ? (int) $_POST['font_size'] : 16 ) ),
			'border_radius'     => max( 0, min( 60, isset( $_POST['border_radius'] ) ? (int) $_POST['border_radius'] : 16 ) ),
			'padding'           => max( 4, min( 80, isset( $_POST['padding'] ) ? (int) $_POST['padding'] : 20 ) ),
			'rtl'               => isset( $_POST['rtl'] ) ? 1 : 0,
			'card_style'        => isset( $_POST['card_style'] ) && in_array( $_POST['card_style'], array( 'elevated', 'outline', 'flat', 'gradient' ), true ) ? sanitize_key( wp_unslash( $_POST['card_style'] ) ) : 'elevated',
			'table_style'       => isset( $_POST['table_style'] ) && in_array( $_POST['table_style'], array( 'striped', 'bordered', 'clean' ), true ) ? sanitize_key( wp_unslash( $_POST['table_style'] ) ) : 'striped',
			'marquee_speed'     => max( 5, min( 300, isset( $_POST['marquee_speed'] ) ? (int) $_POST['marquee_speed'] : 45 ) ),
			'marquee_direction' => isset( $_POST['marquee_direction'] ) && in_array( $_POST['marquee_direction'], array( 'rtl', 'ltr' ), true ) ? sanitize_key( wp_unslash( $_POST['marquee_direction'] ) ) : 'rtl',
			'marquee_pause'     => isset( $_POST['marquee_pause'] ) ? 1 : 0,
		);

		foreach ( $colors as $field => $fallback ) {
			$value            = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : $fallback;
			$values[ $field ] = DP_Settings::sanitize_hex( $value, $fallback );
		}

		$font_ok = array( 'system', 'vazirmatn', 'iransans', 'yekan', 'sahel', 'custom' );
		if ( ! in_array( $values['font_family'], $font_ok, true ) ) {
			$values['font_family'] = 'system';
		}

		$chart_colors = array();
		if ( isset( $_POST['chart_colors'] ) && is_array( $_POST['chart_colors'] ) ) {
			foreach ( (array) wp_unslash( $_POST['chart_colors'] ) as $color ) {
				$hex = sanitize_hex_color( (string) $color );
				if ( $hex ) {
					$chart_colors[] = strtolower( $hex );
				}
			}
		}
		$values['chart_colors'] = ! empty( $chart_colors ) ? array_slice( array_values( array_unique( $chart_colors ) ), 0, 12 ) : $old['chart_colors'];

		DP_Settings::update( $values );
		self::add_notice( 'success', 'تنظیمات استایل ذخیره شد.' );
		self::redirect( 'dp-style' );
	}

	/**
	 * Save newsletter sender/template settings.
	 *
	 * @return void
	 */
	public static function handle_save_newsletter() {
		self::guard();

		$old      = DP_Settings::get();
		$raw_from = isset( $_POST['newsletter_from_email'] ) ? sanitize_text_field( wp_unslash( $_POST['newsletter_from_email'] ) ) : '';
		$email    = sanitize_email( $raw_from );

		if ( '' !== trim( $raw_from ) && ! is_email( $email ) ) {
			self::add_notice( 'error', 'ایمیل فرستنده معتبر نیست.' );
			self::redirect( 'dp-newsletter', array( 'tab' => 'email' ) );
		}

		DP_Settings::update(
			array(
				'newsletter_from_name'  => isset( $_POST['newsletter_from_name'] ) ? DP_Formatter::normalize_persian( sanitize_text_field( wp_unslash( $_POST['newsletter_from_name'] ) ) ) : $old['newsletter_from_name'],
				'newsletter_from_email' => $email,
				'newsletter_subject'    => isset( $_POST['newsletter_subject'] ) ? DP_Formatter::normalize_persian( sanitize_text_field( wp_unslash( $_POST['newsletter_subject'] ) ) ) : $old['newsletter_subject'],
				'newsletter_intro'      => isset( $_POST['newsletter_intro'] ) ? DP_Formatter::normalize_persian( sanitize_textarea_field( wp_unslash( $_POST['newsletter_intro'] ) ) ) : $old['newsletter_intro'],
				'test_email'            => isset( $_POST['test_email'] ) ? sanitize_email( wp_unslash( $_POST['test_email'] ) ) : $old['test_email'],
			)
		);

		self::add_notice( 'success', 'تنظیمات ایمیل خبرنامه ذخیره شد.' );
		self::redirect( 'dp-newsletter', array( 'tab' => 'email' ) );
	}

	/**
	 * Save (add or update) a schedule.
	 *
	 * @return void
	 */
	public static function handle_schedule_save() {
		self::guard();

		$settings  = DP_Settings::get();
		$schedules = isset( $settings['schedules'] ) && is_array( $settings['schedules'] ) ? $settings['schedules'] : array();
		$labels    = DP_Cron::frequency_labels();

		$id        = isset( $_POST['schedule_id'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_id'] ) ) : '';
		$label     = isset( $_POST['label'] ) ? DP_Formatter::normalize_persian( sanitize_text_field( wp_unslash( $_POST['label'] ) ) ) : '';
		$frequency = isset( $_POST['frequency'] ) ? sanitize_key( wp_unslash( $_POST['frequency'] ) ) : 'daily';
		$frequency = isset( $labels[ $frequency ] ) ? $frequency : 'daily';

		if ( '' === trim( $label ) ) {
			self::add_notice( 'error', 'نام بازه را وارد کنید.' );
			self::redirect( 'dp-newsletter' );
		}

		list( $hour, $minute ) = DP_Cron::parse_hhmm( isset( $_POST['time'] ) ? sanitize_text_field( wp_unslash( $_POST['time'] ) ) : '09:00' );
		$time                  = sprintf( '%02d:%02d', $hour, $minute );

		$times = array();
		if ( isset( $_POST['custom_times'] ) ) {
			foreach ( explode( ',', (string) wp_unslash( $_POST['custom_times'] ) ) as $piece ) {
				$piece = trim( $piece );
				if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $piece ) ) {
					list( $h, $m ) = DP_Cron::parse_hhmm( $piece );
					$times[]       = sprintf( '%02d:%02d', $h, $m );
				}
			}
		}
		$times = array_values( array_unique( $times ) );
		sort( $times );
		if ( empty( $times ) ) {
			$times = array( $time );
		}

		$prices  = isset( $_POST['prices'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['prices'] ) ) ) ) ) : array();
		$allowed = DP_Prices::allowed_keys();
		if ( ! empty( $allowed ) ) {
			$prices = array_values( array_intersect( $prices, $allowed ) );
		}
		if ( empty( $prices ) ) {
			self::add_notice( 'error', 'حداقل یک قیمت معتبر برای ارسال انتخاب کنید.' );
			self::redirect( 'dp-newsletter' );
		}

		$receiver = isset( $_POST['receiver'] ) ? sanitize_text_field( wp_unslash( $_POST['receiver'] ) ) : 'all';
		if ( ! preg_match( '/^(all|group:\d+)$/', $receiver ) ) {
			$receiver = 'all';
		}
		if ( 0 === strpos( $receiver, 'group:' ) ) {
			$group_id = (int) substr( $receiver, 6 );
			if ( $group_id > 0 && ! DP_Subscribers::group_exists( $group_id ) ) {
				$receiver = 'all';
			}
		}

		$entry = array(
			'id'        => $id,
			'label'     => $label,
			'enabled'   => isset( $_POST['enabled'] ) ? 1 : 0,
			'frequency' => $frequency,
			'time'      => $time,
			'times'     => $times,
			'prices'    => $prices,
			'receiver'  => $receiver,
		);

		$found = false;
		if ( '' !== $id ) {
			foreach ( $schedules as $index => $schedule ) {
				if ( isset( $schedule['id'] ) && $schedule['id'] === $id ) {
					$entry['last_slot']    = isset( $schedule['last_slot'] ) ? $schedule['last_slot'] : '';
					$entry['last_slot_ts'] = isset( $schedule['last_slot_ts'] ) ? (int) $schedule['last_slot_ts'] : 0;
					$entry['last_run']     = isset( $schedule['last_run'] ) ? (int) $schedule['last_run'] : 0;
					$schedules[ $index ]   = $entry;
					$found                 = true;
					break;
				}
			}
		}

		if ( ! $found ) {
			$entry['id']           = 'sch_' . strtolower( wp_generate_password( 8, false, false ) );
			$entry['last_slot']    = '';
			$entry['last_slot_ts'] = 0;
			$entry['last_run']     = 0;
			$schedules[]           = $entry;
		}

		DP_Settings::update( array( 'schedules' => array_slice( $schedules, 0, 50 ) ) );
		self::add_notice( 'success', 'بازه ارسال ذخیره شد.' );
		self::redirect( 'dp-newsletter' );
	}

	/**
	 * Delete a schedule.
	 *
	 * @return void
	 */
	public static function handle_schedule_delete() {
		self::guard();

		$id        = isset( $_POST['schedule_id'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_id'] ) ) : '';
		$settings  = DP_Settings::get();
		$schedules = array();

		foreach ( (array) $settings['schedules'] as $schedule ) {
			if ( isset( $schedule['id'] ) && $schedule['id'] === $id ) {
				continue;
			}
			$schedules[] = $schedule;
		}

		DP_Settings::update( array( 'schedules' => $schedules ) );
		self::add_notice( 'success', 'بازه ارسال حذف شد.' );
		self::redirect( 'dp-newsletter' );
	}

	/**
	 * Add a subscriber group.
	 *
	 * @return void
	 */
	public static function handle_group_add() {
		self::guard();

		$name   = isset( $_POST['group_name'] ) ? sanitize_text_field( wp_unslash( $_POST['group_name'] ) ) : '';
		$result = DP_Subscribers::add_group( $name );

		if ( is_wp_error( $result ) ) {
			self::add_notice( 'error', $result->get_error_message() );
		} else {
			self::add_notice( 'success', 'گروه «' . DP_Formatter::normalize_persian( $name ) . '» اضافه شد.' );
		}

		self::redirect( 'dp-newsletter', array( 'tab' => 'groups' ) );
	}

	/**
	 * Delete a subscriber group.
	 *
	 * @return void
	 */
	public static function handle_group_delete() {
		self::guard();

		$id = isset( $_POST['group_id'] ) ? (int) $_POST['group_id'] : 0;
		DP_Subscribers::delete_group( $id );
		self::add_notice( 'success', 'گروه حذف شد و مشترکان آن به گروه عمومی منتقل شدند.' );
		self::redirect( 'dp-newsletter', array( 'tab' => 'groups' ) );
	}

	/**
	 * Send a test email.
	 *
	 * @return void
	 */
	public static function handle_send_test_email() {
		self::guard();

		$email = isset( $_POST['test_email'] ) ? sanitize_email( wp_unslash( $_POST['test_email'] ) ) : '';
		$ids   = isset( $_POST['test_ids'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['test_ids'] ) ) ) ) ) : array();

		if ( '' === $email ) {
			$settings = DP_Settings::get();
			$email    = (string) $settings['test_email'];
		}

		if ( is_email( $email ) ) {
			DP_Settings::update( array( 'test_email' => $email ) );
		}

		$result = DP_Newsletter::send_test( $email, $ids );

		if ( is_wp_error( $result ) ) {
			self::add_notice( 'error', $result->get_error_message() );
		} else {
			self::add_notice( 'success', 'ایمیل آزمایشی به ' . $email . ' ارسال شد.' );
		}

		self::redirect( 'dp-newsletter', array( 'tab' => 'email' ) );
	}

	/**
	 * Add or update a subscriber manually.
	 *
	 * @return void
	 */
	public static function handle_subscriber_add() {
		self::guard();

		$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$status   = isset( $_POST['status'] ) && '0' === (string) $_POST['status'] ? 0 : 1;
		$group_id = isset( $_POST['group_id'] ) ? (int) $_POST['group_id'] : 0;

		if ( ! is_email( $email ) ) {
			self::add_notice( 'error', 'لطفا یک ایمیل معتبر وارد کنید.' );
			self::redirect( 'dp-subscribers' );
		}

		if ( $group_id > 0 && ! DP_Subscribers::group_exists( $group_id ) ) {
			$group_id = 0;
		}

		$existing = DP_Subscribers::get_by_email( $email );
		if ( $existing ) {
			DP_Subscribers::update(
				(int) $existing->id,
				array(
					'status'   => $status,
					'group_id' => $group_id,
				)
			);
			self::add_notice( 'success', 'اطلاعات مشترک موجود به‌روزرسانی شد.' );
		} else {
			$result = DP_Subscribers::add( $email, $status, $group_id );
			if ( 'invalid' === $result['status'] ) {
				self::add_notice( 'error', 'لطفا یک ایمیل معتبر وارد کنید.' );
			} else {
				self::add_notice( 'success', 'مشترک جدید اضافه شد.' );
			}
		}

		self::redirect( 'dp-subscribers' );
	}

	/**
	 * Toggle subscriber status.
	 *
	 * @return void
	 */
	public static function handle_subscriber_toggle() {
		self::guard();

		$id  = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$row = DP_Subscribers::get( $id );
		if ( $row ) {
			DP_Subscribers::set_status( $id, 1 === (int) $row->status ? 0 : 1 );
			self::add_notice( 'success', 1 === (int) $row->status ? 'مشترک غیرفعال شد.' : 'مشترک فعال شد.' );
		}

		self::redirect( 'dp-subscribers', array( 'paged' => isset( $_POST['paged'] ) ? max( 1, (int) $_POST['paged'] ) : 1 ) );
	}

	/**
	 * Delete a subscriber.
	 *
	 * @return void
	 */
	public static function handle_subscriber_delete() {
		self::guard();

		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		DP_Subscribers::delete( $id );
		self::add_notice( 'success', 'مشترک حذف شد.' );
		self::redirect( 'dp-subscribers', array( 'paged' => isset( $_POST['paged'] ) ? max( 1, (int) $_POST['paged'] ) : 1 ) );
	}

	/**
	 * Change a subscriber's group.
	 *
	 * @return void
	 */
	public static function handle_subscriber_group() {
		self::guard();

		$id       = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$group_id = isset( $_POST['group_id'] ) ? (int) $_POST['group_id'] : 0;
		if ( $group_id > 0 && ! DP_Subscribers::group_exists( $group_id ) ) {
			$group_id = 0;
		}

		DP_Subscribers::update( $id, array( 'group_id' => $group_id ) );
		self::add_notice( 'success', 'گروه مشترک تغییر کرد.' );
		self::redirect( 'dp-subscribers', array( 'paged' => isset( $_POST['paged'] ) ? max( 1, (int) $_POST['paged'] ) : 1 ) );
	}

	/**
	 * Export subscribers to CSV (direct download, not AJAX).
	 *
	 * @return void
	 */
	public static function handle_subscribers_export() {
		self::guard();

		$filters = array(
			'search' => isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '',
			'status' => isset( $_POST['status'] ) && in_array( (string) $_POST['status'], array( '0', '1' ), true ) ? (string) $_POST['status'] : '',
			'group'  => isset( $_POST['group'] ) && is_numeric( $_POST['group'] ) ? (string) (int) $_POST['group'] : '',
		);
		$rows = DP_Subscribers::export_rows( $filters );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=subscribers-' . gmdate( 'Ymd-His' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'ایمیل', 'گروه', 'وضعیت', 'تاریخ عضویت' ) );

		foreach ( $rows as $row ) {
			fputcsv(
				$out,
				array(
					$row->email,
					DP_Subscribers::group_name( (int) $row->group_id ),
					1 === (int) $row->status ? 'فعال' : 'غیرفعال',
					DP_Formatter::jalali_date( DP_Formatter::mysql_utc_to_ts( $row->created_at ) ),
				)
			);
		}

		fclose( $out );
		exit;
	}

	/**
	 * Clear the log table.
	 *
	 * @return void
	 */
	public static function handle_logs_clear() {
		self::guard();

		DP_Log::clear();
		self::add_notice( 'success', 'لاگ‌ها پاک شدند.' );
		self::redirect( 'dp-logs' );
	}
}
