<?php
/**
 * Elementor widgets for Display Prices.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared base widget.
 */
abstract class DP_Elementor_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Display mode: single|table|marquee|chart|newsletter.
	 *
	 * @var string
	 */
	protected $dp_mode = 'table';

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'dp-' . $this->dp_mode;
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-price-list';
	}

	/**
	 * Widget category.
	 *
	 * @return array<int, string>
	 */
	public function get_categories() {
		return array( 'dp-prices' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array<int, string>
	 */
	public function get_keywords() {
		return array( 'ارزداد', 'قیمت', 'طلا', 'دلار', 'display prices' );
	}

	/**
	 * Scripts.
	 *
	 * @return array<int, string>
	 */
	public function get_script_depends() {
		return array();
	}

	/**
	 * Whether this widget is the newsletter form.
	 *
	 * @return bool
	 */
	protected function is_newsletter() {
		return 'newsletter' === $this->dp_mode;
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$this->register_content_controls();

		if ( ! $this->is_newsletter() ) {
			$this->register_style_controls();
		}
	}

	/**
	 * Catalog options for the price selector.
	 *
	 * @return array<string, string>
	 */
	protected function price_options() {
		$settings = DP_Settings::get();
		$options  = array();
		$catalog  = DP_Prices::get_catalog();

		foreach ( $catalog as $row ) {
			$options[ $row['key'] ] = $row['name'] . ' (' . $row['key'] . ')';
		}

		foreach ( $settings['selected_prices'] as $key ) {
			if ( ! isset( $options[ $key ] ) ) {
				$names          = DP_Prices::fallback_names();
				$options[ $key ] = ( isset( $names[ $key ] ) ? $names[ $key ] : $key ) . ' (' . $key . ')';
			}
		}

		return $options;
	}

	/**
	 * Content controls.
	 *
	 * @return void
	 */
	protected function register_content_controls() {
		$is_newsletter = $this->is_newsletter();

		$this->start_controls_section(
			'dp_content',
			array(
				'label' => $is_newsletter ? 'محتوا' : 'تنظیمات قیمت‌ها',
			)
		);

		if ( $is_newsletter ) {
			$this->add_control(
				'title',
				array(
					'label'   => 'عنوان',
					'type'    => \Elementor\Controls_Manager::TEXT,
					'default' => 'دریافت خبرنامه قیمت‌ها',
				)
			);
			$this->add_control(
				'note',
				array(
					'label'   => 'توضیح کوتاه',
					'type'    => \Elementor\Controls_Manager::TEXTAREA,
					'default' => 'قیمت‌های به‌روز ارزداد را در ایمیل خود دریافت کنید.',
				)
			);
			$this->add_control(
				'button',
				array(
					'label'   => 'متن دکمه',
					'type'    => \Elementor\Controls_Manager::TEXT,
					'default' => 'ثبت عضویت',
				)
			);
			$this->add_control(
				'placeholder',
				array(
					'label'   => 'متن راهنمای ایمیل',
					'type'    => \Elementor\Controls_Manager::TEXT,
					'default' => 'ایمیل شما',
				)
			);
			$this->add_control(
				'group',
				array(
					'label'   => 'گروه مشترکان',
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $this->group_options(),
					'default' => '0',
				)
			);
			$this->end_controls_section();
			return;
		}

		$this->add_control(
			'title',
			array(
				'label'   => 'عنوان (اختیاری)',
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => '',
			)
		);

		$this->add_control(
			'ids',
			array(
				'label'       => 'قیمت‌های نمایش',
				'type'        => \Elementor\Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->price_options(),
				'description' => 'اگر خالی بماند، قیمت‌های انتخاب‌شده در تنظیمات پنل نمایش داده می‌شوند.',
			)
		);

		$this->add_control(
			'set',
			array(
				'label'       => 'مجموعه ذخیره‌شده',
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => 'نامک مجموعه',
				'description' => 'نامک مجموعه‌ای که در پنل ساخته‌اید. اگر پر باشد جایگزین انتخاب بالا می‌شود.',
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => 'تعداد نمایش',
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 100,
				'default' => 0,
				'description' => 'صفر یعنی بدون محدودیت.',
			)
		);

		$this->add_control(
			'show_updated',
			array(
				'label'        => 'نمایش زمان به‌روزرسانی',
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => 'نمایش',
				'label_off'    => 'پنهان',
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'update_format',
			array(
				'label'   => 'قالب زمان به‌روزرسانی',
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''         => 'طبق تنظیمات پنل',
					'relative' => 'زمان نسبی',
					'jalali'   => 'تاریخ و ساعت شمسی',
					'both'     => 'نسبی و شمسی',
				),
				'default' => '',
			)
		);

		$this->add_control(
			'show_change',
			array(
				'label'        => 'نمایش تغییر قیمت',
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => 'نمایش',
				'label_off'    => 'پنهان',
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_promo',
			array(
				'label'   => 'باکس تبلیغاتی مهمان',
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					''  => 'طبق تنظیمات پنل',
					'1' => 'فعال',
					'0' => 'غیرفعال',
				),
				'default' => '',
			)
		);

		if ( 'marquee' === $this->dp_mode ) {
			$this->add_control(
				'marquee_speed',
				array(
					'label'   => 'سرعت حرکت (پیکسل در ثانیه)',
					'type'    => \Elementor\Controls_Manager::NUMBER,
					'min'     => 0,
					'max'     => 300,
					'default' => 0,
					'description' => 'صفر یعنی استفاده از سرعت تنظیمات پنل.',
				)
			);
			$this->add_control(
				'marquee_direction',
				array(
					'label'   => 'جهت حرکت',
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => array(
						''    => 'طبق تنظیمات پنل',
						'rtl' => 'راست به چپ',
						'ltr' => 'چپ به راست',
					),
					'default' => '',
				)
			);
			$this->add_control(
				'marquee_pause',
				array(
					'label'        => 'توقف با هاور',
					'type'         => \Elementor\Controls_Manager::SWITCHER,
					'label_on'     => 'بله',
					'label_off'    => 'خیر',
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}

		if ( 'chart' === $this->dp_mode ) {
			$this->add_control(
				'chart_type',
				array(
					'label'   => 'نوع نمودار',
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => array(
						'bar'  => 'میله‌ای',
						'line' => 'خطی',
					),
					'default' => 'bar',
				)
			);
			$this->add_control(
				'chart_height',
				array(
					'label'   => 'ارتفاع نمودار (پیکسل)',
					'type'    => \Elementor\Controls_Manager::NUMBER,
					'min'     => 160,
					'max'     => 900,
					'default' => 360,
				)
			);
			$this->add_control(
				'chart_history',
				array(
					'label'   => 'تعداد نقاط تاریخچه در نمودار خطی',
					'type'    => \Elementor\Controls_Manager::NUMBER,
					'min'     => 2,
					'max'     => 100,
					'default' => 20,
				)
			);
			$this->add_control(
				'chart_legend',
				array(
					'label'        => 'نمایش راهنمای رنگ‌ها',
					'type'         => \Elementor\Controls_Manager::SWITCHER,
					'label_on'     => 'نمایش',
					'label_off'    => 'پنهان',
					'return_value' => 'yes',
					'default'      => 'yes',
				)
			);
		}

		$this->end_controls_section();
	}

	/**
	 * Style override controls.
	 *
	 * @return void
	 */
	protected function register_style_controls() {
		$this->start_controls_section(
			'dp_style',
			array(
				'label' => 'استایل نمونه',
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'ov_primary',
			array(
				'label'       => 'رنگ اصلی',
				'type'        => \Elementor\Controls_Manager::COLOR,
				'default'     => '',
				'description' => 'خالی یعنی استفاده از تنظیمات پنل.',
			)
		);
		$this->add_control(
			'ov_bg',
			array(
				'label'   => 'رنگ پس‌زمینه',
				'type'    => \Elementor\Controls_Manager::COLOR,
				'default' => '',
			)
		);
		$this->add_control(
			'ov_text',
			array(
				'label'   => 'رنگ متن',
				'type'    => \Elementor\Controls_Manager::COLOR,
				'default' => '',
			)
		);
		$this->add_control(
			'ov_radius',
			array(
				'label'   => 'گردی گوشه (پیکسل)',
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 60,
				'default' => '',
			)
		);
		$this->add_control(
			'ov_font_size',
			array(
				'label'   => 'اندازه فونت (پیکسل)',
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 10,
				'max'     => 36,
				'default' => '',
			)
		);
		$this->add_control(
			'ov_padding',
			array(
				'label'   => 'فاصله داخلی (پیکسل)',
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 4,
				'max'     => 80,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Group options for the newsletter widget.
	 *
	 * @return array<string, string>
	 */
	protected function group_options() {
		$options = array( '0' => 'عمومی' );
		foreach ( DP_Subscribers::groups() as $group ) {
			$options[ (string) $group->id ] = $group->name;
		}

		return $options;
	}

	/**
	 * Build per-instance style variable overrides.
	 *
	 * @param array<string, mixed> $settings Widget settings.
	 * @return array<string, string>
	 */
	protected function style_vars( $settings ) {
		$map = array(
			'ov_primary'   => '--dp-primary',
			'ov_bg'        => '--dp-bg',
			'ov_text'      => '--dp-text',
			'ov_radius'    => '--dp-radius',
			'ov_font_size' => '--dp-font-size',
			'ov_padding'   => '--dp-padding',
		);
		$vars = array();

		foreach ( $map as $field => $var ) {
			if ( isset( $settings[ $field ] ) && '' !== (string) $settings[ $field ] ) {
				$value          = $settings[ $field ];
				$vars[ $var ]   = is_numeric( $value ) ? $value . 'px' : (string) $value;
			}
		}

		return $vars;
	}

	/**
	 * Render widget output.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		if ( $this->is_newsletter() ) {
			echo DP_Newsletter::render_form(
				array(
					'title'       => isset( $settings['title'] ) ? $settings['title'] : '',
					'note'        => isset( $settings['note'] ) ? $settings['note'] : '',
					'button'      => isset( $settings['button'] ) ? $settings['button'] : '',
					'placeholder' => isset( $settings['placeholder'] ) ? $settings['placeholder'] : '',
					'group'       => isset( $settings['group'] ) ? (int) $settings['group'] : 0,
					'class'       => 'dp-elementor',
					'style_vars'  => $this->style_vars( $settings ),
				)
			);
			return;
		}

		$show_updated = isset( $settings['show_updated'] ) ? $settings['show_updated'] : 'yes';
		$show_change  = isset( $settings['show_change'] ) ? $settings['show_change'] : 'yes';
		$legend       = isset( $settings['chart_legend'] ) ? $settings['chart_legend'] : 'yes';

		$atts = array(
			'mode'          => $this->dp_mode,
			'ids'           => isset( $settings['ids'] ) ? (array) $settings['ids'] : array(),
			'set'           => isset( $settings['set'] ) ? $settings['set'] : '',
			'limit'         => isset( $settings['limit'] ) ? (int) $settings['limit'] : 0,
			'show_updated'  => 'yes' === $show_updated ? '1' : '0',
			'update_format' => isset( $settings['update_format'] ) ? $settings['update_format'] : '',
			'show_change'   => 'yes' === $show_change ? '1' : '0',
			'title'         => isset( $settings['title'] ) ? $settings['title'] : '',
			'show_promo'    => isset( $settings['show_promo'] ) ? $settings['show_promo'] : '',
			'class'         => 'dp-elementor',
			'style_vars'    => $this->style_vars( $settings ),
		);

		if ( 'marquee' === $this->dp_mode ) {
			$pause                      = isset( $settings['marquee_pause'] ) ? $settings['marquee_pause'] : 'yes';
			$atts['marquee_speed']      = isset( $settings['marquee_speed'] ) ? (int) $settings['marquee_speed'] : 0;
			$atts['marquee_direction']  = isset( $settings['marquee_direction'] ) ? $settings['marquee_direction'] : '';
			$atts['marquee_pause']      = 'yes' === $pause ? '1' : '0';
		}

		if ( 'chart' === $this->dp_mode ) {
			$atts['chart_type']    = isset( $settings['chart_type'] ) ? $settings['chart_type'] : 'bar';
			$atts['chart_height']  = isset( $settings['chart_height'] ) ? (int) $settings['chart_height'] : 360;
			$atts['chart_history'] = isset( $settings['chart_history'] ) ? (int) $settings['chart_history'] : 20;
			$atts['chart_legend']  = 'yes' === $legend ? '1' : '0';
		}

		echo DP_Renderer::render_price_block( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup is escaped inside the renderer.
	}
}

/**
 * Single price widget.
 */
class DP_Elementor_Widget_Single extends DP_Elementor_Widget_Base {
	protected $dp_mode = 'single';

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return 'قیمت تکی ارزداد';
	}
}

/**
 * Table widget.
 */
class DP_Elementor_Widget_Table extends DP_Elementor_Widget_Base {
	protected $dp_mode = 'table';

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return 'جدول قیمت‌های ارزداد';
	}
}

/**
 * Marquee widget.
 */
class DP_Elementor_Widget_Marquee extends DP_Elementor_Widget_Base {
	protected $dp_mode = 'marquee';

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return 'نوار متحرک قیمت‌های ارزداد';
	}
}

/**
 * Chart widget.
 */
class DP_Elementor_Widget_Chart extends DP_Elementor_Widget_Base {
	protected $dp_mode = 'chart';

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return 'نمودار مقایسه قیمت‌های ارزداد';
	}
}

/**
 * Newsletter widget.
 */
class DP_Elementor_Widget_Newsletter extends DP_Elementor_Widget_Base {
	protected $dp_mode = 'newsletter';

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return 'فرم خبرنامه قیمت‌های ارزداد';
	}
}
