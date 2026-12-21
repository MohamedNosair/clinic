# clinic

نظام إدارة عيادات (Laravel 13 + Vue 3، عربي RTL) يعمل محلياً بقاعدة بيانات SQLite.

- أدمن المنصة يضيف العيادات ويفعّل اشتراكها أو يوقفه.
- مدير كل عيادة يضيف دكاترتها (دكتور واحد أو مركز).
- كل دكتور يرى مرضاه ومواعيده وهيستوريهم وروشتاته فقط.

## التشغيل

يحتاج PHP 8.4.1 أو أحدث، و Node.js.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
composer run dev
```
