# نظام إدارة مركز الوسام التعليمي

تطبيق Laravel لإدارة القاعات والحصص والطلاب والرسوم ومستحقات المدرسين والأرباح، ويُثبَّت على الجوال والكمبيوتر كتطبيق (PWA).

## المتطلبات

- PHP 8.3 أو أحدث (يعمل على 8.2 مع Laravel 12) مع إضافات: `pdo_mysql` و`mbstring` و`xml` و`curl` و`zip`
- MySQL 8 أو MariaDB 10.4 أو أحدث
- Composer 2
- نطاق عليه شهادة HTTPS (المتصفح لا يسمح بتثبيت التطبيق بدونها)

## التشغيل على XAMPP (ويندوز) مع MySQL

1. فك الضغط ليصبح المجلد `C:\xampp\htdocs\wisam-center`. استخدم مجلداً جديداً، ولا تنسخ الملفات فوق مشروع Laravel آخر.
2. من لوحة XAMPP شغّل **Apache** و**MySQL**. يجب أن يكون إصدار PHP هو 8.2 أو أحدث.
3. افتح `http://localhost/phpmyadmin`، ثم **Import**، واختر `database/wisam_db.sql`، ثم **Go**. ستظهر قاعدة باسم `wisam_db`.
4. ثبّت [Composer](https://getcomposer.org/download/)، ثم افتح **Shell** من لوحة XAMPP ونفّذ:

   ```bat
   cd C:\xampp\htdocs\wisam-center
   copy .env.xampp .env
   composer install
   php artisan key:generate
   ```

5. افتح `http://localhost/wisam-center/public/check.php`. تعرض الصفحة أي نقص وطريقة إصلاحه.
6. افتح `http://localhost/wisam-center` وادخل بالحساب المؤقت `admin@wisam.local` وكلمة المرور `Wisam@2026`، ثم غيّرها فوراً من القائمة.

ملف SQL للتجربة المحلية. على السيرفر الحقيقي استخدم `php artisan migrate` و`center:admin`، حتى لا تبقى كلمة المرور المؤقتة.

## الرفع على سيرفر VPS (Ubuntu)

1. انسخ المشروع إلى `/var/www/wisam-center`، ثم أنشئ قاعدة البيانات:

   ```sql
   CREATE DATABASE wisam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'wisam'@'localhost' IDENTIFIED BY 'ضع-كلمة-مرور-قوية';
   GRANT ALL ON wisam.* TO 'wisam'@'localhost';
   ```

2. جهّز الإعدادات. عدّل في `.env` القيم `APP_URL` و`APP_TIMEZONE` وبيانات `DB_`:

   ```bash
   cd /var/www/wisam-center
   cp .env.example .env
   nano .env
   ```

3. ثبّت النظام وأنشئ حساب المدير:

   ```bash
   composer install --no-dev
   php artisan key:generate
   php artisan migrate --force
   php artisan center:admin admin@example.com
   sudo chown -R www-data:www-data storage bootstrap/cache
   php artisan optimize
   ```

4. فعّل الموقع والشهادة:

   ```bash
   sudo cp deploy/nginx.conf /etc/nginx/sites-available/wisam   # غيّر النطاق وإصدار PHP داخله
   sudo ln -s /etc/nginx/sites-available/wisam /etc/nginx/sites-enabled/
   sudo nginx -t && sudo systemctl reload nginx
   sudo certbot --nginx -d example.com
   ```

## الرفع على استضافة مشتركة (cPanel)

1. ارفع المشروع إلى مجلد خارج `public_html`، مثل `/home/USER/wisam-center`.
2. من **Domains** اجعل جذر النطاق (Document Root) هو `/home/USER/wisam-center/public`. لا تجعله مجلد المشروع نفسه، لأن ملف `.env` يحتوي كلمات المرور.
3. أنشئ قاعدة بيانات ومستخدماً من **MySQL Databases**، واختر PHP 8.3 من **MultiPHP Manager**.
4. افتح **Terminal** ونفّذ الخطوتين 2 و3 أعلاه، دون سطر `chown`.

## تجربة ببيانات نموذجية (اختياري)

```bash
php artisan db:seed --force
```

نفّذها على قاعدة تجريبية فقط. لمسح كل شيء والبدء من جديد: `php artisan migrate:fresh --force`، ثم أعد إنشاء المدير. **هذا الأمر يحذف كل البيانات.**

## أول استخدام

1. **الإعدادات:** اسم المركز والعملة وساعات الدوام.
2. **القاعات:** أضف القاعات بأسمائها.
3. **المدرسون**، ثم **الدورات** (نظام الرسوم وأجر المدرس)، ثم **الطلاب**.
4. **الجدول:** احجز الحصص، وسجّل الحضور يوم الحصة.
5. **المستخدمون:** أنشئ حساباً لكل موظف وحدد صلاحياته.

## تثبيت التطبيق

- **أندرويد والكمبيوتر (Chrome أو Edge):** زر «تثبيت التطبيق» في القائمة، أو من قائمة المتصفح.
- **آيفون (Safari):** مشاركة ← إضافة إلى الشاشة الرئيسية.

## العمل بلا إنترنت

- يعمل بعد أول دخول متصل بالإنترنت مع اختيار «أبقني داخل الحساب على هذا الجهاز». تحتاج هذه الميزة إلى HTTPS (أو `localhost`).
- **متاح بلا إنترنت:** عرض الطلاب والدورات والجدول والرسوم والرواتب والأرباح بحسب الصلاحيات، وتسجيل الطلاب وتعديلهم، والتسجيل في الدورات، والدفعات، والحجز، والحضور، ودفعات المدرسين، والمصروفات.
- **يحتاج إلى الإنترنت:** إضافة الدورات والقاعات والمدرسين والمستخدمين، والإعدادات، وتصدير Excel، وإلغاء الدفعات.
- تُحفظ على الجهاز حصص آخر 6 أشهر وحركات آخر 12 شهراً، والأرصدة كاملة.
- لكل عملية رقم فريد في جدول `sync_operations`، فلا تُسجَّل مرتين ولو انقطع الاتصال أثناء الرفع.
- البيانات المحفوظة غير مشفرة داخل المتصفح، فاحمِ الجهاز برمز قفل. عند ضياع جهاز غيّر كلمة مرور صاحبه، فيخرج الجهاز وتُمسح بياناته عند أول اتصال له بالإنترنت.

الكود: `app/Services/OfflineSync.php` و`OfflineData.php`، و`public/sync.js` و`offline.js` و`sw.js`.

## كيف تُحسب المبالغ

| البند | الحساب |
|---|---|
| بالحصة | عدد الحصص التي حضرها الطالب × السعر (ويمكن احتساب الغياب) |
| اشتراك شهري | عدد الأشهر التي بدأت منذ تاريخ التسجيل × السعر |
| باقة | باقة عند التسجيل، ثم باقة جديدة كلما انتهت حصصها |
| دورة شاملة | السعر مرة واحدة مهما كانت المدة |
| أجر المدرس بالحصة | يُثبَّت عند تسجيل الحضور |
| نسبة المدرس | من كل دفعة يدفعها الطالب، وتُثبَّت مع الدفعة |
| الراتب الثابت | يُصرف عن كل شهر، ولا يُخصم من ربح دورة بعينها |
| موعد الاستحقاق | يوم التسجيل أو «موعد أول دفعة» إن حُدد، ثم اليوم نفسه من كل شهر في الاشتراك الشهري |
| أيام التأخير | من موعد أقدم مبلغ غير مدفوع حتى يوم الدفع |
| صافي الربح | المحصّل − المدفوع للمدرسين − المصروفات |

تغيير السعر أو النسبة لا يغيّر ما سُجّل سابقاً. لتغيير سعر طالب، عدّل تسجيله. الدفعات الملغاة تبقى ظاهرة في السجل.

## النسخ الاحتياطي

ضع بيانات قاعدة البيانات في `~/.my.cnf`، ثم أضف عبر `crontab -e`:

```
30 2 * * * /var/www/wisam-center/deploy/backup.sh wisam
```

## عند تعديل الكود

```bash
php artisan migrate --force && php artisan optimize
```

إذا عدّلت `app.css` أو `app.js`، فغيّر `v=8` في `layout.blade.php` و`sw.js` و`offline.html` و`messages/index.blade.php`، وغيّر اسم `CACHE` في `sw.js` و`app.js`، ورقم `sw.js?v=` في `app.js`.

## مكان الكود

- `app/Services/Scheduler.php`: كشف التعارض واقتراح البدائل
- `app/Services/Finance.php`: كل الحسابات المالية
- `app/Services/Messaging.php` و`public/messages.js`: رسائل واتساب والشريحة
- `config/center.php`: العملات والصلاحيات وأنواع الحصص والتصنيفات
