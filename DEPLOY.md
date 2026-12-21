# النشر على Vercel + Supabase (مجاناً)

النظام بيشتغل محلياً بـ SQLite زي ما هو. النشر أونلاين بيتظبط بمتغيرات البيئة بس.

## 1. Supabase (قاعدة البيانات)

1. اعمل مشروع جديد على supabase.com (الخطة المجانية Free). احفظ باسورد الداتابيز.
2. من زرار **Connect** في المشروع ← **Connection string** ← اختار **Transaction pooler** (بورت 6543).
    - ما تستخدمش الـ Direct connection (`db.xxx.supabase.co`) لأنه IPv6 بس، وVercel مش بيوصله.
3. الرابط هيبقى بالشكل ده (حط الباسورد مكان `[YOUR-PASSWORD]`):

    ```
    postgresql://postgres.xxxxxxxx:[YOUR-PASSWORD]@aws-0-eu-central-1.pooler.supabase.com:6543/postgres
    ```

## 2. إنشاء الجداول والداتا التجريبية (مرة واحدة من جهازك)

```bash
export PATH="/opt/homebrew/bin:$PATH"
DB_CONNECTION=pgsql DB_URL="<رابط Supabase>" DB_SSLMODE=require DB_EMULATE_PREPARES=true \
  php artisan migrate --seed --force
```

الأمر ده بيعمل الجداول وكل الحسابات التجريبية (الباسورد `password`). غيّر الباسوردات بعد أول دخول لو هتستخدمه بجد.

## 3. Vercel

1. على vercel.com: **Add New → Project** واختار الريبو `MohamedNosair/clinic`.
2. سيب Framework Preset على **Other**. الإعدادات كلها موجودة في `vercel.json`.
3. في **Environment Variables** حط القيم دي:

| المتغير               | القيمة                                                      |
| --------------------- | ----------------------------------------------------------- |
| `APP_KEY`             | ناتج `php artisan key:generate --show`                      |
| `APP_ENV`             | `production`                                                |
| `APP_DEBUG`           | `false`                                                     |
| `APP_URL`             | رابط الموقع على Vercel، مثلاً `https://clinic-xxx.vercel.app` |
| `APP_LOCALE`          | `ar`                                                        |
| `APP_TIMEZONE`        | `Africa/Cairo`                                              |
| `DB_CONNECTION`       | `pgsql`                                                     |
| `DB_URL`              | رابط Supabase (Transaction pooler 6543)                     |
| `DB_SSLMODE`          | `require`                                                   |
| `DB_EMULATE_PREPARES` | `true`                                                      |
| `CLINIC_COUNTRY_CODE` | `20`                                                        |

4. اضغط **Deploy**. بعد ما يخلص، غيّر `APP_URL` للرابط الفعلي لو كان مختلف، واعمل Redeploy.

## ملاحظات

- الجلسات محفوظة في كوكيز مشفرة، والكاش في الذاكرة، فمش محتاج Redis ولا تخزين ملفات.
- ملفات الروشتة PDF بتتعمل في المتصفح، فمفيش رفع ملفات على السيرفر.
- مشروع Supabase المجاني بيتوقف مؤقتاً لو فضل أسبوع من غير استخدام، وبتشغّله تاني من لوحة Supabase.
- لو غيّرت الراوتس، شغّل `php artisan wayfinder:generate --with-form` محلياً وارفع ملفات `resources/js/routes` و`resources/js/actions` و`resources/js/wayfinder`، لأن Vercel مفيهوش PHP وقت الـ build.
