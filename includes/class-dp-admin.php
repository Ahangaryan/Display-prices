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
	 * Allowed page slugs.
	 *
	 * @return array<int, string>
	 */
	private static function pages() {
		return array( 'display-prices', 'dp-connection', 'dp-prices', 'dp-style', 'dp-newsletter', 'dp-subscribers', 'dp-logs', 'dp-guide' );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_dp_test_connection', array( __CLASS__, 'ajax_test_connection' ) );

		$actions = array(
			'save_connection',
			'save_prices',
			'save_set',
			'delete_set',
			'fetch_catalog',
			'refresh_prices',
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
			'subscribers_export',
			'logs_clear',
		);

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
		$cap = 'manage_options';

		$menu = __( 'قیمت‌های ارزداد', 'display-prices' );

		add_menu_page( $menu, $menu, $cap, 'display-prices', array( __CLASS__, 'page_dashboard' ), 'dashicons-chart-line', 56 );
		add_submenu_page( 'display-prices', __( 'داشبورد', 'display-prices' ), __( 'داشبورد', 'display-prices' ), $cap, 'display-prices', array( __CLASS__, 'page_dashboard' ) );
		add_submenu_page( 'display-prices', __( 'تنظیمات اتصال', 'display-prices' ), __( 'تنظیمات اتصال', 'display-prices' ), $cap, 'dp-connection', array( __CLASS__, 'page_connection' ) );
		add_submenu_page( 'display-prices', __( 'قیمت‌ها و نمایش', 'display-prices' ), __( 'قیمت‌ها و نمایش', 'display-prices' ), $cap, 'dp-prices', array( __CLASS__, 'page_prices' ) );
		add_submenu_page( 'display-prices', __( 'استایل', 'display-prices' ), __( 'استایل', 'display-prices' ), $cap, 'dp-style', array( __CLASS__, 'page_style' ) );
		add_submenu_page( 'display-prices', __( 'خبرنامه', 'display-prices' ), __( 'خبرنامه', 'display-prices' ), $cap, 'dp-newsletter', array( __CLASS__, 'page_newsletter' ) );
		add_submenu_page( 'display-prices', __( 'مشتریان', 'display-prices' ), __( 'مشتریان', 'display-prices' ), $cap, 'dp-subscribers', array( __CLASS__, 'page_subscribers' ) );
		add_submenu_page( 'display-prices', __( 'لاگ ارسال', 'display-prices' ), __( 'لاگ ارسال', 'display-prices' ), $cap, 'dp-logs', array( __CLASS__, 'page_logs' ) );
		add_submenu_page( 'display-prices', __( 'راهنمای شورت‌کد', 'display-prices' ), __( 'راهنمای شورت‌کد', 'display-prices' ), $cap, 'dp-guide', array( __CLASS__, 'page_guide' ) );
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
				'testing' => 'در حال بررسی اتصال...',
				'i18n'    => array(
					'confirmDelete' => 'آیا از حذف این مورد مطمئن هستید؟',
					'copied'        => 'کپی شد.',
					'testError'     => 'بررسی اتصال ناموفق بود. لطفا دوباره تلاش کنید.',
				),
			)
		);
	}

	/**
	 * Add a flash notice for the current user.
	 *
	 * @param string $type    success|error|warning|info.
	 * @param string $message Message.
	 * @return void
	 */
	public static function add_notice( $type, $message ) {
		set_transient(
			'dp_notice_' . get_current_user_id(),
			array(
				'type'    => in_array( $type, array( 'success', 'error', 'warning', 'info' ), true ) ? $type : 'info',
				'message' => (string) $message,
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
		$class = 'notice notice-' . ( 'error' === $notice['type'] ? 'error' : ( 'success' === $notice['type'] ? 'success' : ( 'warning' === $notice['type'] ? 'warning' : 'info' ) ) );
		echo '<div class="' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $notice['message'] ) . '</p></div>';
	}

	/**
	 * Guard admin-post requests.
	 *
	 * @return void
	 */
	private static function guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی لازم را ندارید.' );
		}

		check_admin_referer( 'dp_admin', 'dp_nonce' );
	}

	/**
	 * Redirect to a plugin page.
	 *
	 * @param string               $page Page slug.
	 * @param array<string, mixed> $args Extra query args.
	 * @return void
	 */
	private static function redirect( $page, $args = array() ) {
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
	 * Shared page header with nav tabs.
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
		<div class="wrap dp-admin">
			<h1 class="dp-admin-title"><?php echo esc_html( $title ); ?></h1>
			<?php self::print_notices(); ?>
			<nav class="nav-tab-wrapper dp-nav-tabs" aria-label="صفحات افزونه">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a class="nav-tab <?php echo $slug === $page ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php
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

	/* ---------------------------------------------------------------------
	 * Pages
	 * ------------------------------------------------------------------ */

	/**
	 * Dashboard page.
	 *
	 * @return void
	 */
	public static function page_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = DP_Settings::get();
		$status   = get_option( 'dp_api_status', array() );
		$last     = get_option( DP_Prices::LAST_GOOD, array() );
		$stats    = array(
			'catalog'           => count( DP_Prices::get_catalog() ),
			'selected'          => count( $settings['selected_prices'] ),
			'subscribers_active' => DP_Subscribers::count( array( 'status' => '1' ) ),
			'subscribers_total' => DP_Subscribers::count(),
			'last_fetch'        => is_array( $last ) && ! empty( $last['fetched_at'] ) ? (int) $last['fetched_at'] : 0,
			'last_update'       => 0,
		);
		if ( is_array( $last ) && ! empty( $last['items'] ) ) {
			foreach ( $last['items'] as $item ) {
				$stats['last_update'] = max( $stats['last_update'], (int) $item['updated_ts'] );
			}
		}
		$next_cron = wp_next_scheduled( DP_Cron::HOOK );

		self::page_header( 'داشبورد قیمت‌های ارزداد', 'display-prices' );
		self::view( 'dashboard', array( 'settings' => $settings, 'status' => is_array( $status ) ? $status : array(), 'stats' => $stats, 'next_cron' => $next_cron ) );
		echo '</div>';
	}

	/**
	 * Connection settings page.
	 *
	 * @return void
	 */
	public static function page_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = DP_Settings::get();
		$status   = get_option( 'dp_api_status', array() );

		self::page_header( 'تنظیمات اتصال به ارزداد', 'dp-connection' );
		self::view( 'connection', array( 'settings' => $settings, 'status' => is_array( $status ) ? $status : array() ) );
		echo '</div>';
	}

	/**
	 * Prices and sets page.
	 *
	 * @return void
	 */
	public static function page_prices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = DP_Settings::get();
		$catalog  = DP_Prices::get_catalog();
		$rows     = array();
		$seen     = array();
		$fallback = DP_Prices::fallback_names();

		foreach ( $catalog as $row ) {
			$rows[]            = array(
				'key'   => $row['key'],
				'name'  => $row['name'],
				'toman' => isset( $row['toman'] ) ? (float) $row['toman'] : null,
				'known' => true,
			);
			$seen[ $row['key'] ] = true;
		}

		foreach ( $settings['selected_prices'] as $key ) {
			if ( ! isset( $seen[ $key ] ) ) {
				$rows[] = array(
					'key'   => $key,
					'name'  => isset( $fallback[ $key ] ) ? $fallback[ $key ] : $key,
					'toman' => null,
					'known' => false,
				);
				$seen[ $key ] = true;
			}
		}

		$order = $settings['price_order'];
		usort(
			$rows,
			static function ( $a, $b ) use ( $order ) {
				$oa = isset( $order[ $a['key'] ] ) ? (int) $order[ $a['key'] ] : 9999;
				$ob = isset( $order[ $b['key'] ] ) ? (int) $order[ $b['key'] ] : 9999;
				return $oa <=> $ob;
			}
		);

		self::page_header( 'قیمت‌ها و نمایش', 'dp-prices' );
		self::view( 'prices', array( 'settings' => $settings, 'rows' => $rows, 'catalog' => $catalog ) );
		echo '</div>';
	}

	/**
	 * Style page.
	 *
	 * @return void
	 */
	public static function page_style() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		self::page_header( 'تنظیمات استایل و رنگ', 'dp-style' );
		self::view( 'style', array( 'settings' => DP_Settings::get() ) );
		echo '</div>';
	}

	/**
	 * Newsletter page.
	 *
	 * @return void
	 */
	public static function page_newsletter() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings  = DP_Settings::get();
		$schedules = isset( $settings['schedules'] ) && is_array( $settings['schedules'] ) ? $settings['schedules'] : array();
		$edit_id   = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$editing   = null;
		if ( '' !== $edit_id ) {
			foreach ( $schedules as $schedule ) {
				if ( isset( $schedule['id'] ) && $schedule['id'] === $edit_id ) {
					$editing = $schedule;
					break;
				}
			}
		}

		self::page_header( 'خبرنامه ایمیلی', 'dp-newsletter' );
		self::view(
			'newsletter',
			array(
				'settings'  => $settings,
				'schedules' => $schedules,
				'editing'   => $editing,
				'groups'    => DP_Subscribers::groups(),
				'price_options' => self::price_options(),
			)
		);
		echo '</div>';
	}

	/**
	 * Subscribers page.
	 *
	 * @return void
	 */
	public static function page_subscribers() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$filters = array(
			'search' => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'status' => isset( $_GET['status'] ) && in_array( (string) $_GET['status'], array( '0', '1' ), true ) ? (string) $_GET['status'] : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'group'  => isset( $_GET['group'] ) && is_numeric( $_GET['group'] ) ? (string) (int) $_GET['group'] : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);
		$paged   = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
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

		self::page_header( 'مدیریت مشتریان خبرنامه', 'dp-subscribers' );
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
		echo '</div>';
	}

	/**
	 * Logs page.
	 *
	 * @return void
	 */
	public static function page_logs() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$level  = isset( $_GET['level'] ) && in_array( $_GET['level'], array( 'success', 'error', 'info', 'warning' ), true ) ? sanitize_key( wp_unslash( $_GET['level'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged  = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per    = 30;
		$total  = DP_Log::count( $level );
		$rows   = DP_Log::get_logs(
			array(
				'level'    => $level,
				'per_page' => $per,
				'page'     => $paged,
			)
		);

		self::page_header( 'لاگ ارسال ایمیل', 'dp-logs' );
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
		echo '</div>';
	}

	/**
	 * Shortcode guide page.
	 *
	 * @return void
	 */
	public static function page_guide() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		self::page_header( 'راهنمای شورت‌کدها', 'dp-guide' );
		self::view( 'guide', array( 'settings' => DP_Settings::get() ) );
		echo '</div>';
	}

	/**
	 * Price options for admin forms.
	 *
	 * @return array<string, string>
	 */
	private static function price_options() {
		$settings = DP_Settings::get();
		$options  = array();
		$catalog  = DP_Prices::get_catalog();
		$fallback = DP_Prices::fallback_names();

		foreach ( $catalog as $row ) {
			$options[ $row['key'] ] = $row['name'];
		}
		foreach ( $settings['selected_prices'] as $key ) {
			if ( ! isset( $options[ $key ] ) ) {
				$options[ $key ] = isset( $fallback[ $key ] ) ? $fallback[ $key ] : $key;
			}
		}

		return $options;
	}

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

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

		$base = isset( $_POST['api_base'] ) ? sanitize_text_field( wp_unslash( $_POST['api_base'] ) ) : '';
		$key  = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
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
	 * Save connection settings.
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
			'cache_ttl'     => max( 5, min( 3600, $ttl ) ),
			'update_format' => in_array( $format, array( 'relative', 'jalali', 'both' ), true ) ? $format : 'relative',
			'promo_enabled' => isset( $_POST['promo_enabled'] ) ? 1 : 0,
			'promo_title'   => isset( $_POST['promo_title'] ) ? DP_Formatter::normalize_persian( sanitize_text_field( wp_unslash( $_POST['promo_title'] ) ) ) : $old['promo_title'],
			'promo_text'    => isset( $_POST['promo_text'] ) ? DP_Formatter::normalize_persian( sanitize_textarea_field( wp_unslash( $_POST['promo_text'] ) ) ) : $old['promo_text'],
			'promo_url'     => isset( $_POST['promo_url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['promo_url'] ) ) ) : $old['promo_url'],
		);

		if ( '' === $values['promo_url'] ) {
			$values['promo_url'] = 'https://arzdad.ir';
		}

		DP_Settings::update( $values );
		DP_Prices::clear_cache();
		delete_transient( DP_Prices::CACHE_KEY );

		self::add_notice( 'success', 'تنظیمات اتصال ذخیره شد.' );
		self::redirect( 'dp-connection' );
	}

	/**
	 * Save selected prices and order.
	 *
	 * @return void
	 */
	public static function handle_save_prices() {
		self::guard();

		$selected = isset( $_POST['selected'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['selected'] ) ) : array();
		$selected = array_values( array_unique( array_filter( $selected ) ) );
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
	 * Save a saved set.
	 *
	 * @return void
	 */
	public static function handle_save_set() {
		self::guard();

		$settings = DP_Settings::get();
		$name     = isset( $_POST['set_name'] ) ? DP_Formatter::normalize_persian( sanitize_text_field( wp_unslash( $_POST['set_name'] ) ) ) : '';
		$slug     = isset( $_POST['set_slug'] ) ? sanitize_key( wp_unslash( $_POST['set_slug'] ) ) : '';
		$ids      = isset( $_POST['set_ids'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['set_ids'] ) ) ) ) ) : array();

		if ( '' === trim( $name ) || empty( $ids ) ) {
			self::add_notice( 'error', 'نام مجموعه و حداقل یک قیمت را انتخاب کنید.' );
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
	 * Fetch the catalog from the API.
	 *
	 * @return void
	 */
	public static function handle_fetch_catalog() {
		self::guard();

		DP_Prices::clear_cache();
		$result = DP_Prices::refresh_catalog();

		if ( is_wp_error( $result ) ) {
			self::add_notice( 'error', DP_API_Client::error_message( $result ) );
		} else {
			self::add_notice( 'success', 'لیست قیمت‌ها دریافت شد. ' . DP_Formatter::to_persian_digits( (string) $result ) . ' قیمت در دسترس است.' );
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

		DP_Prices::clear_cache();
		$data = DP_Prices::get_all( true );

		if ( ! empty( $data['error'] ) && empty( $data['items'] ) ) {
			self::add_notice( 'error', DP_API_Client::error_message( $data['error'] ) );
		} elseif ( ! empty( $data['items'] ) ) {
			self::add_notice( 'success', DP_Formatter::to_persian_digits( (string) count( $data['items'] ) ) . ' قیمت با موفقیت از ارزداد دریافت شد.' );
		} else {
			self::add_notice( 'warning', 'قیمتی دریافت نشد.' );
		}

		self::redirect( 'display-prices' );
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
			$value                   = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : $fallback;
			$values[ $field ]        = DP_Settings::sanitize_hex( $value, $fallback );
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

		$old       = DP_Settings::get();
		$raw_from  = isset( $_POST['newsletter_from_email'] ) ? sanitize_text_field( wp_unslash( $_POST['newsletter_from_email'] ) ) : '';
		$email     = sanitize_email( $raw_from );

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

		$prices = isset( $_POST['prices'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['prices'] ) ) ) ) ) : array();
		if ( empty( $prices ) ) {
			self::add_notice( 'error', 'حداقل یک قیمت برای ارسال انتخاب کنید.' );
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
	 * Export subscribers to CSV.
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
