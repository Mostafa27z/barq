# توثيق واجهات برمجة التطبيقات للمصادقة (Authentication API)

نظام مصادقة مبني على **Laravel 12** و **Laravel Sanctum** لتطبيقات الموبايل (العميل والمشرف).

---

## الإعدادات الأساسية والهيدرز

- **الرابط الأساسي (Base URL):** `https://favored-lightpink-curlew-28.hostingersite.com/api`
- **رقم الموبايل:** إجباري وفريد لكل مستخدم في النظام.
- **الإيميل:** اختياري (يمكن تسجيل الدخول برقم الموبايل أو الإيميل المسجل).
- **اختيار اللغة (`lang`):** كل نقاط الـ API بتستقبل خيار `lang` بالقيمة `ar` (الافتراضي) أو `en` (سواء في Query String مثل `?lang=en` أو جوه JSON Body أو في هيدر `X-Lang`)، وبناءً عليه كل رسائل النجاح والأخطاء والإيميلات بترجع بنفس اللغة.

### الهيدرز المطلوبة
| الهيدر | القيمة | الوصف |
|---|---|---|
| `Accept` | `application/json` | إجباري عشان كل الردود ترجع JSON |
| `Content-Type` | `application/json` | إجباري للطلبات اللي فيها بيانات JSON |
| `Authorization` | `Bearer <your_token>` | مطلوب لكل الروابط المحمية |
| `X-Lang` | `ar` أو `en` | اختياري لتحديد اللغة (بديل لإرسال `lang`) |

---

## ما تم تغييره وتحديثه في نظام المصادقة

تم تطوير ملف المصادقة ليتوافق مع نظام شركة **برق للنقل الجماعي**:

1. **إضافة نظام الأدوار والصلاحيات (`role` و `role_label`):**
   - كل مستخدم أصبح له دور محدد يرجع في بياناته (`client`: عميل، `supervisor`: مشرف رحلة، `driver`: سواق، `customer_service`: خدمة العملاء، `admin`: مدير النظام).
   - التسجيل الذاتي عبر `/api/auth/register` ينشئ حساب بدور `client` تلقائياً، بينما بقية الأدوار تُدار من لوحة تحكم الأدمن.
   - واجهات تطبيق العميل (`/api/v1/client/*` و `/api/bookings/*`) مقيدة بدور `client` فقط، وواجهات المشرف (`/api/v1/supervisor/*`) مقيدة بدور `supervisor`، وواجهات السائق (`/api/v1/driver/*` و `/api/trips/*`) مقيدة بدور `driver` (أو `driver`/`supervisor` للرحلات المشتركة).
2. **رقم الموبايل إجباري والإيميل اختياري:**
   - أصبح `phone` حقلاً أساسياً وفريداً عند التسجيل وتحديث الحساب، بينما أصبح `email` اختيارياً (`nullable`).
3. **تسجيل الدخول المزدوج (بالموبايل أو الإيميل):**
   - نقطة `/api/auth/login` تستقبل حقل `login` (أو تقبل `phone` أو `email` مباشرة) وتتحقق تلقائياً من المطابقة مع رقم الموبايل أو الإيميل غير الفارغ.
4. **حالة تفعيل الحساب (`is_active`) والرقم القومي (`national_id`):**
   - تم إضافة `national_id` (اختياري) و`is_active` لبيانات المستخدم.
   - في حالة إيقاف الحساب من الإدارة (`is_active = false`)، يُمنع تسجيل الدخول ويرجع رد `403 Forbidden`.
5. **تحديث اللغة والردود:**
   - تحويل كل رسائل النجاح والتحقق والأخطاء إلى العامية المصرية الواضحة مع الحفاظ على هيكل الاستجابة الموحد `{ success, message, data, errors }`.

---

## هيكل الردود الموحد

### 1. رد النجاح (200 / 201)
```json
{
  "success": true,
  "message": "تم تنفيذ العملية بنجاح.",
  "data": {}
}
```

### 2. خطأ التحقق من البيانات (422)
```json
{
  "success": false,
  "message": "في بيانات محتاجة مراجعة.",
  "errors": {
    "phone": [
      "رقم الموبايل ده مسجل قبل كده."
    ]
  }
}
```

### 3. خطأ تسجيل الدخول (401) أو الحساب الموقوف (403)
```json
{
  "success": false,
  "message": "رقم الموبايل أو الإيميل أو كلمة السر غلط."
}
```

---

## ملخص الروابط (Endpoints)

| الطريقة | المسار | يحتاج توكن | الوصف |
|---|---|---|---|
| `POST` | `/api/auth/register` | لا | تسجيل حساب عميل جديد واستلام التوكن |
| `POST` | `/api/auth/login` | لا | تسجيل الدخول بالموبايل أو الإيميل |
| `POST` | `/api/auth/social` | لا | التسجيل أو تسجيل الدخول عبر Google / Facebook بتحقق السيرفر من التوكن |
| `GET` | `/api/auth/me` | نعم | جلب بيانات الحساب الحالي (شامل الدور وحالة التفعيل) |
| `PUT` | `/api/auth/profile` | نعم | تحديث الاسم أو الموبايل أو الإيميل |
| `PUT` | `/api/auth/change-password` | نعم | تغيير كلمة السر |
| `POST` | `/api/auth/logout` | نعم | تسجيل الخروج من الجهاز الحالي |
| `POST` | `/api/auth/logout-all` | نعم | تسجيل الخروج من كل الأجهزة |
| `POST` | `/api/auth/email/send-otp` | نعم | إرسال أو إعادة إرسال كود تأكيد الإيميل (OTP) |
| `POST` | `/api/auth/email/verify-otp` | نعم | تأكيد البريد الإلكتروني بكود OTP من 6 أرقام |
| `POST` | `/api/auth/forgot-password` | لا | إرسال كود استرجاع كلمة السر (OTP) على الإيميل |
| `POST` | `/api/auth/verify-reset-otp` | لا | التحقق من صحة كود استرجاع كلمة السر قبل التغيير |
| `POST` | `/api/auth/reset-password` | لا | تعيين كلمة سر جديدة بكود OTP |

---

## تفاصيل كل نقطة (Endpoint)

### 1. تسجيل عميل جديد (`POST /api/auth/register`)

ينشئ حساب بدور `client` تلقائياً.

#### الحقول المطلوبة
| الحقل | النوع | مطلوب | الوصف |
|---|---|---|---|
| `name` | string | نعم | الاسم بالكامل |
| `phone` | string | نعم | رقم الموبايل (10 إلى 20 رقم، فريد) |
| `email` | string | لا | البريد الإلكتروني (اختياري، فريد لو اتكتب) |
| `national_id` | string | لا | الرقم القومي (اختياري) |
| `password` | string | نعم | كلمة السر (8 أحرف على الأقل) |
| `password_confirmation` | string | نعم | تأكيد كلمة السر |
| `device_name` | string | لا | اسم الجهاز (افتراضي `flutter_app`) |

#### مثال طلب
```bash
curl -X POST "https://favored-lightpink-curlew-28.hostingersite.com/api/auth/register" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "يوسف إبراهيم",
    "phone": "01012345678",
    "email": "youssef@example.com",
    "password": "Password123!",
    "password_confirmation": "Password123!",
    "device_name": "flutter_android"
  }'
```

#### مثال الرد (`201 Created`)
```json
{
  "success": true,
  "message": "تم إنشاء حسابك بنجاح، أهلاً بيك في برق.",
  "data": {
    "user": {
      "id": 9,
      "name": "يوسف إبراهيم",
      "phone": "01012345678",
      "email": "youssef@example.com",
      "avatar": null,
      "needs_phone": false,
      "role": "client",
      "role_label": "عميل",
      "national_id": null,
      "is_active": true,
      "email_verified_at": null,
      "created_at": "2026-11-29T12:00:00.000000Z",
      "updated_at": "2026-11-29T12:00:00.000000Z"
    },
    "token": "1|raC6y5Y9PjN7VvEa1t4gD7nK...",
    "token_type": "Bearer"
  }
}
```

---

### 2. تسجيل الدخول (`POST /api/auth/login`)

يقبل رقم الموبايل أو الإيميل في حقل `login` (كما يدعم إرسال `phone` أو `email` مباشرة). يُستخدم لكل من تطبيق العميل (`client`) وتطبيق المشرف (`supervisor`).

#### الحقول المطلوبة
| الحقل | النوع | مطلوب | الوصف |
|---|---|---|---|
| `login` | string | نعم | رقم الموبايل أو الإيميل (أو أرسل `phone` / `email`) |
| `password` | string | نعم | كلمة السر |
| `device_name` | string | لا | اسم الجهاز |

#### مثال طلب برقم الموبايل
```bash
curl -X POST "https://favored-lightpink-curlew-28.hostingersite.com/api/auth/login" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "login": "01000000007",
    "password": "password123",
    "device_name": "flutter_ios"
  }'
```

#### مثال الرد (`200 OK`)
```json
{
  "success": true,
  "message": "تم تسجيل الدخول بنجاح.",
  "data": {
    "user": {
      "id": 7,
      "name": "يوسف إبراهيم",
      "phone": "01000000007",
      "email": "client1@barq.eg",
      "avatar": null,
      "needs_phone": false,
      "role": "client",
      "role_label": "عميل",
      "national_id": null,
      "is_active": true,
      "email_verified_at": null,
      "created_at": "2026-11-29T12:00:00.000000Z",
      "updated_at": "2026-11-29T12:00:00.000000Z"
    },
    "token": "2|abc123...",
    "token_type": "Bearer"
  }
}
```

---

### 3. بيانات الحساب (`GET /api/auth/me`)

```bash
curl -X GET "https://favored-lightpink-curlew-28.hostingersite.com/api/auth/me" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN>"
```

---

### 4. تحديث الملف الشخصي (`PUT /api/auth/profile`)

| الحقل | النوع | مطلوب |
|---|---|---|
| `name` | string | نعم |
| `phone` | string | نعم (فريد، مع استثناء الحساب الحالي) |
| `email` | string | لا (فريد لو اتكتب، مع استثناء الحساب الحالي) |

---

### 5. تغيير كلمة السر (`PUT /api/auth/change-password`)

| الحقل | النوع | مطلوب |
|---|---|---|
| `current_password` | string | نعم |
| `password` | string | نعم |
| `password_confirmation` | string | نعم |

---

### 6. تسجيل الخروج (`POST /api/auth/logout` و `POST /api/auth/logout-all`)

- `https://favored-lightpink-curlew-28.hostingersite.com/api/auth/logout`: يبطل توكن الجهاز الحالي فقط.
- `https://favored-lightpink-curlew-28.hostingersite.com/api/auth/logout-all`: يبطل كل التوكنات على جميع الأجهزة.

---

### 7. تأكيد البريد الإلكتروني بكود OTP

> عند التسجيل بإيميل، بيتم إرسال كود OTP مكون من 6 أرقام تلقائياً (صالح لمدة 10 دقائق، وبحد أقصى 5 محاولات خاطئة، وفترة انتظار 60 ثانية بين كل طلب إعادة إرسال). وعند تغيير الإيميل من `/api/auth/profile` يتم إعادة تعيين `email_verified_at` إلى `null`.

#### أ. إرسال / إعادة إرسال كود التأكيد (`POST /api/auth/email/send-otp`)
- يتطلب `Authorization: Bearer <TOKEN>`.
- لا يحتاج حقول في الطلب (يُرسل الكود على إيميل الحساب المسجل).

```json
{
  "success": true,
  "message": "بعتنالك كود تأكيد الإيميل على بريدك الإلكتروني.",
  "data": {
    "expires_in_minutes": 10
  }
}
```

#### ب. تأكيد الإيميل (`POST /api/auth/email/verify-otp`)
- يتطلب `Authorization: Bearer <TOKEN>`.

| الحقل | النوع | مطلوب | الوصف |
|---|---|---|---|
| `otp` | string | نعم | كود التحقق المكون من 6 أرقام |

```json
{
  "otp": "123456"
}
```

---

### 8. استرجاع كلمة السر بكود OTP

1. **إرسال الكود (`POST /api/auth/forgot-password`):**
   - أرسل `{"email": "user@example.com"}` لاستلام كود OTP من 6 أرقام على الإيميل (صالح لمدة 10 دقائق).
2. **التحقق من الكود قبل إدخال كلمة السر الجديدة - اختياري (`POST /api/auth/verify-reset-otp`):**
   - أرسل `{"email": "user@example.com", "otp": "123456"}` للتحقق من صحة الكود بدون استهلاكه.
3. **تعيين كلمة السر الجديدة (`POST /api/auth/reset-password`):**
   - أرسل `{"email": "user@example.com", "otp": "123456", "password": "...", "password_confirmation": "..."}`.
   - بعد تغيير كلمة السر بنجاح يتم إبطال كل التوكنات السابقة للحساب.

---

### 9. التسجيل أو تسجيل الدخول عبر السوشيال (`POST /api/auth/social`)

مخصصة لتطبيق Flutter بعد إتمام خطوة OAuth مع **Google** أو **Facebook** على التطبيق مباشرةً. يرسل التطبيق الـ `token` فقط (و`Apple` معطل حالياً وسيتم تفعيله لاحقاً)، ويتحقق السيرفر منه رسمياً (`Google ID Token` عبر `google/apiclient` و`Facebook Access Token` عبر Graph API) ثم يحفظ/يربط الحساب ويصدر `Bearer Token`.

#### الحقول
| الحقل | النوع | مطلوب | الوصف |
|---|---|---|---|
| `provider` | string | نعم | `google` أو `facebook` حالياً |
| `token` | string | نعم | الـ `idToken` من Google أو الـ `accessToken` من Facebook |
| `phone` | string | لا | رقم الموبايل (اختياري، ويرجع `needs_phone: true` إذا كان فارغاً) |
| `device_name` | string | لا | اسم الجهاز (افتراضي `flutter_app`) |

#### مثال طلب
```json
{
  "provider": "google",
  "token": "eyJhbGciOiJSUzI1NiIsImtpZCI6...",
  "device_name": "flutter_android"
}
```

> **ملاحظة:** في حالة إرسال `token` غير صالح أو منتهي الصلاحية يرجع السيرفر `401 Unauthorized` برسالة خطأ، ولا يقبل أي `email` أو `provider_id` مزيف من الطلب.

#### مثال الرد (`201 Created` للمستخدم الجديد أو `200 OK` للمسجل مسبقاً)
```json
{
  "success": true,
  "message": "تم إنشاء حسابك بنجاح، أهلاً بيك في برق.",
  "data": {
    "user": {
      "id": 10,
      "name": "يوسف إبراهيم",
      "phone": null,
      "email": "youssef@gmail.com",
      "avatar": "https://lh3.googleusercontent.com/...",
      "needs_phone": true,
      "role": "client",
      "role_label": "عميل",
      "national_id": null,
      "is_active": true,
      "email_verified_at": "2026-12-04T15:50:00.000000Z"
    },
    "token": "3|xyz...",
    "token_type": "Bearer",
    "is_new_user": true
  }
}
```
