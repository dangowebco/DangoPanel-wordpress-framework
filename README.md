# DangoPanel | دانگو پنل

<p align="center">
  <img src="https://img.shields.io/badge/DangoWeb-DangoPanel-0073e3?style=for-the-badge" alt="DangoPanel">
</p>

<h3 align="center">A Modern Settings Framework for WordPress</h3>

<p align="center">فریمورک مدرن و توسعه پذیر برای ساخت پنل تنظیمات وردپرس</p>

<p align="center">
  <a href="https://dangoweb.ir/product/dangopanel-wordpress-settings-framework-plugin/">
    <img src="https://img.shields.io/badge/Explore%20Product-0073e3?style=for-the-badge" alt="Explore Product">
  </a>
  <a href="https://dangoweb.ir/docs/dangopanel/">
    <img src="https://img.shields.io/badge/مستندات%20فارسی-0073e3?style=for-the-badge" alt="Persian Documentation">
  </a>
  <a href="https://dangoweb.ir/docs/dangopanel/?lang=en">
    <img src="https://img.shields.io/badge/English%20Docs-333333?style=for-the-badge" alt="English Documentation">
  </a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/WordPress-Settings%20Framework-0073e3?style=flat-square" alt="WordPress Settings Framework">
  <img src="https://img.shields.io/badge/RTL-Fully%20Supported-0073e3?style=flat-square" alt="RTL Support">
  <img src="https://img.shields.io/badge/Dark%20Mode-Supported-0073e3?style=flat-square" alt="Dark Mode">
  <img src="https://img.shields.io/badge/License-GPL--2.0-blue?style=flat-square" alt="GPL-2.0 License">
</p>

<p align="center">
  <a href="#فارسی">فارسی</a> ·
  <a href="#english">English</a> ·
  <a href="https://github.com/dangowebco/DangoPanel-wordpress-framework">GitHub</a>
</p>

---

## فارسی

### درباره دانگو پنل

**دانگو پنل** یک فریمورک مدرن، سبک و توسعه پذیر برای ساخت پنل تنظیمات افزونه ها و پوسته های وردپرس است.

این فریمورک با هدف ساده سازی فرآیند توسعه پنل های مدیریتی طراحی شده و مجموعه ای از فیلدهای متنوع، ابزارهای مدیریتی و API اختصاصی را در اختیار توسعه دهندگان قرار می دهد.

دانگو پنل با رابط کاربری مدرن، پشتیبانی از زبان های راست به چپ (RTL)، حالت تاریک و تقویم شمسی داخلی، تجربه ای یکپارچه برای مدیریت تنظیمات وردپرس فراهم می کند.

یکی از قابلیت های مهم آن، پشتیبانی از **Multi-instance** است؛ به این معنی که چند افزونه یا پوسته می توانند بدون ایجاد تداخل، از یک نسخه مشترک فریمورک استفاده کنند.

### ویژگی های کلیدی

- **فیلدهای متنوع:** مجموعه ای از فیلدهای مورد نیاز برای ساخت پنل های تنظیمات.
- **رابط کاربری مدرن:** طراحی یکپارچه و الهام گرفته از رابط های کاربری مدرن.
- **پشتیبانی از RTL:** سازگار با زبان های راست به چپ.
- **تقویم شمسی:** انتخابگر تاریخ جلالی داخلی با پشتیبانی از تقویم میلادی.
- **حالت تاریک:** پشتیبانی از ظاهر روشن و تاریک.
- **Multi-instance:** امکان استفاده چند افزونه از یک نسخه مشترک فریمورک.
- **منطق شرطی:** نمایش یا مخفی سازی فیلدها بر اساس مقادیر سایر تنظیمات.
- **Repeater:** ساخت فیلدهای تکرارشونده و تودرتو با قابلیت مرتب سازی.
- **Developer API:** رابط برنامه نویسی اختصاصی برای مدیریت تنظیمات.
- **اعتبارسنجی سمت سرور:** بررسی داده های تنظیمات در سمت سرور.

**قابلیت های تکمیلی:**

- جستجو در میان تنظیمات
- ورود و خروجی تنظیمات با فرمت JSON
- ذخیره خودکار تنظیمات
- نصب خودکار فریمورک برای افزونه میزبان
- عدم نیاز به Composer و npm
- استفاده از فایل های محلی و عدم وابستگی به CDN
- پشتیبانی از فیلترهای توسعه دهندگان

### انواع فیلدها

دانگو پنل مجموعه ای از فیلدهای کاربردی برای ساخت پنل های تنظیمات ارائه می دهد، از جمله:

| دسته | نمونه فیلدها |
|---|---|
| ورودی متنی | Text، Textarea، URL، Number، Password |
| انتخاب و کنترل | Switch، Select، Checkbox، Radio، Multiselect |
| رسانه و ظاهر | Color، Icon، Image، Gallery |
| تاریخ و زمان | Date، Time |
| محتوای پیشرفته | WYSIWYG Editor، Code Editor، HTML |
| فیلدهای تکرارشونده | Repeater، Nested Repeater |
| اجزای رابط کاربری | Heading، Info، Button، Banner |
| اطلاعات سیستم | System Info |
| تنظیمات عددی | Range |

### منطق شرطی

با استفاده از سیستم Conditional Logic می توانید نمایش فیلدها را به مقادیر سایر تنظیمات وابسته کنید.

عملگرهای پشتیبانی شده عبارت اند از:

`==`، `!=`، `>`، `<`، `>=`، `<=`، `contains`، `in`، `not_in`، `empty` و `not_empty`

امکان ترکیب چند شرط با منطق AND و OR نیز وجود دارد. شرایط در سمت کاربر و سرور ارزیابی می شوند.

### نصب و راه اندازی

دانگو پنل به سه روش قابل استفاده است:

**۱. نصب به عنوان افزونه مستقل**

افزونه را از بخش افزونه های وردپرس نصب و فعال کنید. در این حالت، یک صفحه دموی اختصاصی برای مشاهده و آزمایش فیلدها و قابلیت های فریمورک در دسترس خواهد بود.

**۲. استفاده به عنوان کتابخانه**

فایل های فریمورک را درون افزونه یا پوسته خود قرار دهید و با استفاده از کلاس `DWCOSettingsSetup` پنل تنظیمات اختصاصی خود را ایجاد کنید.

**۳. روش ترکیبی (پیشنهادی)**

دانگو پنل را به عنوان افزونه مستقل نصب کنید و از طریق API اختصاصی آن، فریمورک را در افزونه میزبان فراخوانی کنید. این روش امکان استفاده مشترک چند افزونه از یک نسخه فریمورک را فراهم می کند.

برای مشاهده مراحل نصب، تنظیمات اولیه و نمونه کدهای اجرایی، مستندات رسمی را مطالعه کنید.

### API توسعه دهندگان

دانگو پنل یک API اختصاصی برای دسترسی و مدیریت تنظیمات ارائه می دهد.

کلاس `DWCOPanel` امکان انجام عملیات زیر را فراهم می کند:

- دریافت مقدار تنظیمات با `get()`
- ذخیره مقدار با `set()`
- حذف مقدار با `delete()`
- بررسی وجود مقدار با `has()`
- دریافت تمام تنظیمات با `all()`
- ثبت مقادیر پیش فرض با `registerDefaults()`
- بررسی و آماده سازی فریمورک با `ensureFramework()`

همچنین توسعه دهندگان می توانند از هوک های اختصاصی برای سفارشی سازی فرآیند ورود و خروجی تنظیمات استفاده کنند.

برای مشاهده امضا و پارامترهای دقیق متدها و نحوه مقداردهی اولیه کلاس ها، به مستندات توسعه دهندگان مراجعه کنید.

### منابع رسمی

- [صفحه محصول دانگو پنل](https://dangoweb.ir/product/dangopanel-wordpress-settings-framework-plugin/)
- [مستندات فارسی](https://dangoweb.ir/docs/dangopanel/)
- [English Documentation](https://dangoweb.ir/docs/dangopanel/?lang=en)
- [مخزن GitHub](https://github.com/dangowebco/DangoPanel-wordpress-framework)
- [گزارش خطا و پیشنهادها](https://github.com/dangowebco/DangoPanel-wordpress-framework/issues)

### مشارکت در توسعه

از مشارکت توسعه دهندگان برای بهبود دانگو پنل استقبال می کنیم.

اگر پیشنهاد، گزارش خطا یا ایده ای برای توسعه فریمورک دارید، می توانید در بخش [Issues](https://github.com/dangowebco/DangoPanel-wordpress-framework/issues) مطرح کنید یا یک Pull Request ارسال کنید.

### مجوز استفاده

دانگو پنل تحت مجوز **GPL-2.0 or later** منتشر شده است. برای اطلاعات بیشتر فایل `LICENSE` را مطالعه کنید.

---

## English

### About DangoPanel

**DangoPanel** is a modern, lightweight, and extensible settings framework for WordPress plugins and themes.

Designed to simplify WordPress admin panel development, it provides developers with a collection of field types, configuration tools, and a dedicated developer API.

With a modern user interface, full RTL support, dark mode, and a built-in Jalali calendar, DangoPanel offers a consistent settings management experience.

One of its key capabilities is **Multi-instance support**, allowing multiple plugins and themes to share a single framework installation without conflicts.

### Key Features

- **Versatile Fields:** A comprehensive collection of settings field types.
- **Modern UI:** A clean and consistent administrative interface.
- **Full RTL Support:** Compatible with right-to-left languages.
- **Jalali Calendar:** Built-in Persian date picker with Gregorian calendar support.
- **Dark Mode:** Supports both light and dark appearances.
- **Multi-instance:** Allows multiple plugins to share one framework installation.
- **Conditional Logic:** Dynamically show or hide fields based on other settings.
- **Repeaters:** Repeatable and nested field groups with sorting support.
- **Developer API:** Dedicated API for managing settings.
- **Server-side Validation:** Validates submitted settings on the server.

**Additional Features:**

- Settings search
- JSON settings import and export
- Automatic settings saving
- Automatic framework installation for host plugins
- No Composer or npm required
- Local assets with no CDN dependency
- Developer hooks for customization

### Field Types

DangoPanel provides a collection of field types for building flexible WordPress settings panels, including:

| Category | Example Fields |
|---|---|
| Text Inputs | Text, Textarea, URL, Number, Password |
| Selection & Controls | Switch, Select, Checkbox, Radio, Multiselect |
| Media & Appearance | Color, Icon, Image, Gallery |
| Date & Time | Date, Time |
| Advanced Content | WYSIWYG Editor, Code Editor, HTML |
| Repeatable Fields | Repeater, Nested Repeater |
| UI Components | Heading, Info, Button, Banner |
| System | System Info |
| Numeric Controls | Range |

### Conditional Logic

DangoPanel includes a conditional logic system that lets you control field visibility based on the values of other settings.

Supported operators include:

`==`, `!=`, `>`, `<`, `>=`, `<=`, `contains`, `in`, `not_in`, `empty`, and `not_empty`.

Multiple conditions can be combined using AND and OR logic. Conditions are evaluated on both the client and server sides.

### Installation & Usage

DangoPanel supports three integration methods:

**1. Standalone Plugin**

Install and activate DangoPanel as an independent WordPress plugin. A dedicated demo page will be available in the WordPress admin area, allowing you to explore and test the framework's field types and features.

**2. Bundled Library**

Include the framework files inside your own plugin or theme and create your settings panel using the `DWCOSettingsSetup` class.

**3. Hybrid Integration (Recommended)**

Install DangoPanel as a standalone plugin and let your host plugin access the framework through its dedicated API. This approach allows multiple plugins to share a single framework installation without conflicts.

For detailed installation steps, initial configuration, and implementation examples, see the official documentation.

### Developer API

DangoPanel provides a dedicated API for accessing and managing settings.

The `DWCOPanel` class supports operations such as:

- `get()` — Retrieve a setting value.
- `set()` — Save a setting value.
- `delete()` — Delete a setting.
- `has()` — Check whether a setting exists.
- `all()` — Retrieve all settings.
- `registerDefaults()` — Register default values.
- `ensureFramework()` — Check and initialize the framework.

Developers can also use dedicated hooks to customize settings import and export operations.

For complete method signatures, initialization parameters, and implementation examples, refer to the developer documentation.

### Official Resources

- [DangoPanel Product Page](https://dangoweb.ir/product/dangopanel-wordpress-settings-framework-plugin/)
- [English Documentation](https://dangoweb.ir/docs/dangopanel/?lang=en)
- [Persian Documentation](https://dangoweb.ir/docs/dangopanel/)
- [GitHub Repository](https://github.com/dangowebco/DangoPanel-wordpress-framework)
- [Issues & Bug Reports](https://github.com/dangowebco/DangoPanel-wordpress-framework/issues)

### Contributing

Contributions from developers are welcome.

If you have suggestions, feature requests, or bug reports, feel free to open an [Issue](https://github.com/dangowebco/DangoPanel-wordpress-framework/issues) or submit a Pull Request.

### License

DangoPanel is licensed under **GPL-2.0 or later**. See the `LICENSE` file for more information.

---

<p align="center">
  <strong>Developed with care by <a href="https://dangoweb.ir/">DangoWeb</a></strong>
  <br>
  Building better WordPress experiences.
  <br><br>
  <a href="https://dangoweb.ir/product/dangopanel-wordpress-settings-framework-plugin/">Explore DangoPanel</a>
</p>
