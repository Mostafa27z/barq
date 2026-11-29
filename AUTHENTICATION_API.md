# توثيق واجهات برمجة التطبيقات للمصادقة (Authentication API)

نظام مصادقة مبني على **Laravel 12** و **Laravel Sanctum** لتطبيقات الموبايل (العميل والمشرف).

---

## الإعدادات الأساسية والهيدرز

- **الرابط الأساسي (Base URL):** `http://localhost:8000/api`
- **رقم الموبايل:** إجباري وفريد لكل مستخدم في النظام.
- **الإيميل:** اختياري (يمكن تسجيل الدخول برقم الموبايل أو الإيميل المسجل).

### الهيدرز المطلوبة
| الهيدر | القيمة | الوصف |
|---|---|---|
| `Accept` | `application/json` | إجباري عشان كل الردود ترجع JSON |
| `Content-Type` | `application/json` | إجباري للطلبات اللي فيها بيانات JSON |
| `Authorization` | `Bearer <your_token>` | مطلوب لكل الروابط المحمية |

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

### 3. خطأ تسجيل الدخول (401)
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
| `GET` | `/api/auth/me` | نعم | جلب بيانات الحساب الحالي |
| `PUT` | `/api/auth/profile` | نعم | تحديث الاسم أو الموبايل أو الإيميل |
| `PUT` | `/api/auth/change-password` | نعم | تغيير كلمة السر |
| `POST` | `/api/auth/logout` | نعم | تسجيل الخروج من الجهاز الحالي |
| `POST` | `/api/auth/logout-all` | نعم | تسجيل الخروج من كل الأجهزة |
| `POST` | `/api/auth/forgot-password` | لا | إرسال رابط استرجاع كلمة السر على الإيميل |
| `POST` | `/api/auth/reset-password` | لا | تعيين كلمة سر جديدة بكود الاسترجاع |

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
curl -X POST "http://localhost:8000/api/auth/register" \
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
      "role": "client",
      "role_label": "عميل",
      "national_id": null,
      "is_active": true
    },
    "token": "1|raC6y5Y9PjN7VvEa1t4gD7nK...",
    "token_type": "Bearer"
  }
}
```

---

### 2. تسجيل الدخول (`POST /api/auth/login`)

يقبل رقم الموبايل أو الإيميل في حقل `login` (كما يدعم إرسال `phone` أو `email` مباشرة).

#### الحقول المطلوبة
| الحقل | النوع | مطلوب | الوصف |
|---|---|---|---|
| `login` | string | نعم | رقم الموبايل أو الإيميل (أو أرسل `phone` / `email`) |
| `password` | string | نعم | كلمة السر |
| `device_name` | string | لا | اسم الجهاز |

#### مثال طلب برقم الموبايل
```bash
curl -X POST "http://localhost:8000/api/auth/login" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "login": "01000000007",
    "password": "password123",
    "device_name": "flutter_ios"
  }'
```

---

### 3. بيانات الحساب (`GET /api/auth/me`)

```bash
curl -X GET "http://localhost:8000/api/auth/me" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN>"
```

---

### 4. تحديث الملف الشخصي (`PUT /api/auth/profile`)

| الحقل | النوع | مطلوب |
|---|---|---|
| `name` | string | نعم |
| `phone` | string | نعم |
| `email` | string | لا |

---

### 5. تغيير كلمة السر (`PUT /api/auth/change-password`)

| الحقل | النوع | مطلوب |
|---|---|---|
| `current_password` | string | نعم |
| `password` | string | نعم |
| `password_confirmation` | string | نعم |

---

### 6. تسجيل الخروج (`POST /api/auth/logout` و `POST /api/auth/logout-all`)

- `/api/auth/logout`: يبطل توكن الجهاز الحالي فقط.
- `/api/auth/logout-all`: يبطل كل التوكنات على جميع الأجهزة.

---

### 7. استرجاع كلمة السر (`POST /api/auth/forgot-password` و `POST /api/auth/reset-password`)

1. أرسل `{"email": "user@example.com"}` إلى `/api/auth/forgot-password`.
2. أرسل `{"token": "...", "email": "user@example.com", "password": "...", "password_confirmation": "..."}` إلى `/api/auth/reset-password`.
