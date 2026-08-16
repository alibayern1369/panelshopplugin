=== PanelShop ===
Contributors: panelshop
Tags: woocommerce, persian, rtl, otp, checkout, dashboard
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.3.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

پلاگین حرفه‌ای ووکامرس برای فروشگاه‌های فارسی با ورود OTP، چک‌اوت ۳ مرحله‌ای و داشبورد کاربری.

== Description ==

PanelShop یک پلاگین کامل برای فروشگاه‌های ووکامرس فارسی است که شامل:

* ورود و ثبت‌نام با OTP (رمز یکبار مصرف)
* چک‌اوت ۳ مرحله‌ای با UI مدرن
* داشبورد کاربری کامل
* پنل مدیریت با ۱۳ بخش تنظیمات
* پشتیبانی از ملی‌پیامک و کاوه‌نگار
* ویجت‌های Elementor
* طراحی RTL فارسی

== Installation ==

**روش صحیح (File Manager — توصیه می‌شود):**

1. وردپرس → افزونه‌ها → PanelShop را **غیرفعال** کن (حذف نکن مگر عمداً)
2. cPanel File Manager → `public_html/wp-content/plugins/`
3. **همه** پوشه‌های `panelshop`، `panelshop-1`، `panelshop1`، `panelshop-2` را **کامل حذف** کن
4. **سطل زباله (Trash)** cPanel را هم خالی کن — وگرنه دوباره `panelshop1` ساخته می‌شود
5. پوشه **جدید** بساز: `panelshop` (دقیقاً همین اسم)
6. فایل‌های افزونه را **داخل** `panelshop/` کپی کن (نه کنار آن)
7. مسیر نهایی: `wp-content/plugins/panelshop/panelshop.php`
8. از وردپرس افزونه را **فعال** کن

**چرا panelshop1 یا panelshop-1 ساخته می‌شود؟**

* آپلود zip از **وردپرس → افزودن افزونه** وقتی پوشه `panelshop` هنوز وجود دارد
* Extract در cPanel وقتی پوشه هم‌نام قبلاً هست (حتی خالی یا در Trash)
* zip اشتباه: فایل‌ها بدون پوشه `panelshop` داخل zip باشند
* نام zip مثل `panelshop1.zip` → بعضی هاست‌ها پوشه `panelshop1` می‌سازند

**ساخت zip درست (ویندوز):** از پوشه والد، پوشه `panelshop` را zip کنید (نه محتوای داخلش جدا). اسکript: `scripts/build-panelshop-zip.ps1`

**آپدیت بعدی:** فقط فایل‌های داخل `panelshop/` را Replace کن — zip جدید آپلود نکن.

**حذف:** تنظیمات (زرین‌پال، SMS) با حذف افزونه پاک **نمی‌شوند** مگر `PANELSHOP_WIPE_DATA_ON_UNINSTALL` در wp-config true باشد.

== Changelog ==

= 1.3.3 =
* رفع خطای «کد منقضی شده» هنگام وارد کردن OTP درست (ستون code دیتابیس برای هش ۶۴ کاراکتری)
* مقایسه انقضای OTP بر اساس UTC
* جلوگیری از ارسال پیامک اگر ذخیره OTP در دیتابیس ناموفق باشد

= 1.1.11 =
* هشدار admin وقتی پوشه panelshop1 / panelshop-1 است + راهنمای نصب

= 1.1.10 =
* رفع fatal error هنگام بارگذاری admin (admin_notices)

= 1.1.9 =
* حفظ تنظیمات هنگام حذف افزونه (پیش‌فرض)
* پشتیبان خودکار تنظیمات + بازیابی بعد از نصب مجدد
* مهاجرت خودکار مرچنت زرین‌پال از افزونه قدیمی WC
* هشدار admin وقتی panelshop و panelshop-1 هر دو نصب هستند

= 1.1.8 =
* border-radius واقعی آیکون روش‌های ارسال/پرداخت (wrapper + overflow)
* border-radius تصاویر خلاصه سفارش checkout
* بهبود عنوان و padding تب‌های داشبورد در موبایل
* مینی‌کارت کامل بالای دکمه استیکی موبایل
* لینک علاقه‌مندی‌ها در مینی حساب کاربری

= 1.1.7 =
* آیکون روش‌های ارسال/پرداخت: border-radius، اندازه قابل تنظیم از ادمین
* دکمه استیکی موبایل بعد از انتخاب متغیر
* رفع تداخل مینی‌کارت با دکمه استیکی
* border-radius تصاویر محصول در checkout
* حذف کارت طراح افزونه از داشبورد
* بخش پشتیبانی با شماره تماس و موبایل

= 1.0.15 =
* جلوگیری از fatal error هنگام نصب duplicate
* اصلاح دکمه افزودن به سبد موبایل

= 1.0.0 =
* نسخه اولیه
