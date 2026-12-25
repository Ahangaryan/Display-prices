<?php
/**
 * Admin view: shortcode guide.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="dp-guide">
	<div class="dp-card">
		<h2>شورت‌کد اصلی</h2>
		<p>برای هر حالت نمایش می‌توانید از شورت‌کد اصلی با پارامتر <code dir="ltr">mode</code> استفاده کنید یا شورت‌کد مخصوص همان حالت را بنویسید. چند شورت‌کد با تنظیمات متفاوت را می‌توانید در یک صفحه قرار دهید.</p>
		<pre class="dp-code" dir="ltr">[display_price_prices mode="table" ids="usd,eur,gold_18k" limit="0" show_updated="1" update_format="relative" show_change="1" title="قیمت لحظه‌ای"]</pre>
	</div>

	<div class="dp-guide-grid">
		<div class="dp-card">
			<h2>حالت تکی</h2>
			<p>یک قیمت را به صورت کارت بزرگ نمایش می‌دهد. اگر چند شناسه بدهید، اولی نمایش داده می‌شود.</p>
			<pre class="dp-code" dir="ltr">[display_price_single id="usd" show_updated="1" update_format="both"]</pre>
			<pre class="dp-code" dir="ltr">[display_price_prices mode="single" ids="gold_18k" title="طلای ۱۸ عیار"]</pre>
		</div>
		<div class="dp-card">
			<h2>حالت جدول</h2>
			<p>چند قیمت را با ستون‌های نام، قیمت، تغییر و زمان به‌روزرسانی نشان می‌دهد.</p>
			<pre class="dp-code" dir="ltr">[display_price_table ids="gold_18k,usd,eur,coin_new" limit="6" show_updated="1" update_format="jalali"]</pre>
			<pre class="dp-code" dir="ltr">[display_price_prices mode="table" set="main"]</pre>
		</div>
		<div class="dp-card">
			<h2>حالت نوار متحرک</h2>
			<p>قیمت‌ها را به صورت افقی و متحرک نمایش می‌دهد. سرعت بر حسب پیکسل در ثانیه است.</p>
			<pre class="dp-code" dir="ltr">[display_price_marquee ids="usd,eur,gold_18k,btc" marquee_speed="60" marquee_direction="rtl" marquee_pause="1"]</pre>
		</div>
		<div class="dp-card">
			<h2>حالت نمودار</h2>
			<p>نمودار میله‌ای برای مقایسه قیمت‌های فعلی یا نمودار خطی بر اساس تاریخچه قیمت‌ها. Chart.js داخل افزونه بارگذاری می‌شود و به اینترنت خارجی نیازی ندارد.</p>
			<pre class="dp-code" dir="ltr">[display_price_chart ids="gold_18k,coin_new,silver" chart_type="bar" chart_height="360" chart_legend="1"]</pre>
			<pre class="dp-code" dir="ltr">[display_price_chart ids="usd,gold_18k" chart_type="line" chart_history="20"]</pre>
		</div>
		<div class="dp-card">
			<h2>فرم خبرنامه</h2>
			<p>فرم ثبت ایمیل با اعتبارسنجی، محدودیت ضداسپم و پیام فارسی. مشترکان در صفحه «مشتریان» مدیریت می‌شوند.</p>
			<pre class="dp-code" dir="ltr">[display_price_newsletter title="دریافت خبرنامه قیمت‌ها" button="ثبت عضویت" group="0"]</pre>
		</div>
		<div class="dp-card">
			<h2>المان‌های المنتور</h2>
			<p>اگر المنتور فعال باشد، پنج ویجت در دسته «ارزداد» اضافه می‌شود: قیمت تکی، جدول قیمت‌ها، نوار متحرک، نمودار مقایسه و فرم خبرنامه. کنترل‌های هر ویجت در پنل المنتور در دسترس است و هر ویجت می‌تواند تنظیمات مستقل داشته باشد.</p>
		</div>
	</div>

	<div class="dp-card">
		<h2>پارامترهای شورت‌کد قیمت‌ها</h2>
		<table class="widefat striped dp-params-table">
			<thead><tr><th style="width:180px;">پارامتر</th><th style="width:200px;">مقدار</th><th>توضیح</th></tr></thead>
			<tbody>
				<tr><td><code>mode</code></td><td>single، table، marquee، chart</td><td>حالت نمایش. پیش‌فرض: table</td></tr>
				<tr><td><code>ids</code> یا <code>id</code></td><td>شناسه قیمت‌ها با ویرگول</td><td>مثلا usd,eur,gold_18k. اگر خالی باشد از قیمت‌های انتخاب‌شده در پنل استفاده می‌شود.</td></tr>
				<tr><td><code>set</code></td><td>نامک مجموعه</td><td>استفاده از مجموعه ذخیره‌شده در صفحه «قیمت‌ها و نمایش». جایگزین ids می‌شود.</td></tr>
				<tr><td><code>limit</code></td><td>عدد صحیح</td><td>حداکثر تعداد قیمت. صفر یعنی بدون محدودیت.</td></tr>
				<tr><td><code>show_updated</code></td><td>1 یا 0</td><td>نمایش زمان به‌روزرسانی. پیش‌فرض: 1</td></tr>
				<tr><td><code>update_format</code></td><td>relative، jalali، both</td><td>قالب زمان به‌روزرسانی. خالی یعنی طبق تنظیمات پنل.</td></tr>
				<tr><td><code>show_change</code></td><td>1 یا 0</td><td>نمایش تغییر قیمت. پیش‌فرض: 1</td></tr>
				<tr><td><code>title</code></td><td>متن</td><td>عنوان اختیاری بالای باکس.</td></tr>
				<tr><td><code>show_promo</code></td><td>خالی، 1 یا 0</td><td>نمایش باکس تبلیغاتی به مهمان فقط وقتی کلید API معتبر نیست. خالی یعنی طبق تنظیمات پنل.</td></tr>
				<tr><td><code>chart_type</code></td><td>bar یا line</td><td>نوع نمودار. پیش‌فرض: bar</td></tr>
				<tr><td><code>chart_height</code></td><td>پیکسل</td><td>ارتفاع نمودار. پیش‌فرض: 360</td></tr>
				<tr><td><code>chart_history</code></td><td>عدد ۲ تا ۱۰۰</td><td>تعداد نقاط تاریخچه در نمودار خطی. پیش‌فرض: 20</td></tr>
				<tr><td><code>chart_legend</code></td><td>1 یا 0</td><td>نمایش راهنمای رنگ‌ها. پیش‌فرض: 1</td></tr>
				<tr><td><code>marquee_speed</code></td><td>عدد</td><td>سرعت نوار متحرک. صفر یعنی طبق تنظیمات پنل.</td></tr>
				<tr><td><code>marquee_direction</code></td><td>rtl یا ltr</td><td>جهت حرکت نوار. خالی یعنی طبق تنظیمات پنل.</td></tr>
				<tr><td><code>marquee_pause</code></td><td>1 یا 0</td><td>توقف نوار با هاور ماوس. خالی یعنی طبق تنظیمات پنل.</td></tr>
				<tr><td><code>class</code></td><td>نام کلاس</td><td>کلاس اضافی برای استایل دلخواه.</td></tr>
			</tbody>
		</table>
	</div>

	<div class="dp-card">
		<h2>پارامترهای شورت‌کد خبرنامه</h2>
		<table class="widefat striped dp-params-table">
			<thead><tr><th style="width:180px;">پارامتر</th><th>توضیح</th></tr></thead>
			<tbody>
				<tr><td><code>title</code></td><td>عنوان فرم</td></tr>
				<tr><td><code>note</code></td><td>توضیح کوتاه زیر عنوان</td></tr>
				<tr><td><code>button</code></td><td>متن دکمه ثبت عضویت</td></tr>
				<tr><td><code>placeholder</code></td><td>متن راهنمای فیلد ایمیل</td></tr>
				<tr><td><code>group</code></td><td>شناسه گروه مشترکان. صفر یعنی گروه عمومی.</td></tr>
				<tr><td><code>class</code></td><td>کلاس اضافی برای استایل دلخواه</td></tr>
			</tbody>
		</table>
	</div>

	<div class="dp-card">
		<h2>نکته درباره کلید API</h2>
		<p>برای نمایش قیمت‌ها از ارزداد API تهیه کنید. اگر کلید API وارد نشده یا نامعتبر یا غیرفعال باشد، به مدیر سایت پیام فارسی نمایش داده می‌شود و به مهمان‌ها باکس تبلیغاتی نمایش داده می‌شود. متن، تصویر، لینک و رنگ‌های این باکس در صفحه تنظیمات اتصال قابل ویرایش است. با داشتن کلید معتبر و اتصال موفق، این باکس در هیچ خروجی نمایش داده نمی‌شود.</p>
	</div>
</div>
