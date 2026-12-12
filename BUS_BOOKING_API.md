# توثيق واجهات برمجة التطبيقات لنظام حجز برق (Bus Booking API v1)

دليل متكامل لربط تطبيقات **Flutter** (تطبيق العميل، وتطبيق السائق، وتطبيق المشرف) مع نظام شركة **برق للنقل الجماعي**.

---

## الإعدادات الأساسية والروابط

- **الرابط الأساسي (Base URL):** `https://favored-lightpink-curlew-28.hostingersite.com/api`
- **رابط المصادقة:** راجع ملف [AUTHENTICATION_API.md](AUTHENTICATION_API.md) لتسجيل الدخول والحصول على `Bearer Token`.

## القواعد الأساسية للنظام

1. **نافذة الحجز (3 أيام فقط):**
   - الحجز متاح للرحلات خلال **النهارده وبكره وبعد بكره فقط** (`Today` إلى `Today + 2`).
   - في رحلات **الذهاب والعودة**، لازم رحلة الذهاب ورحلة العودة الاتنين يكونوا جوه نفس نافذة الـ 3 أيام، وميعاد العودة بعد ميعاد الذهاب.
2. **تقييد المدن:**
   - الاختيار مسموح فقط من قائمة المدن المفعلة من لوحة تحكم الأدمن (`GET /api/v1/cities`).
3. **دورة حياة الحجز (بدون بوابة دفع في التطبيق):**
   - الحجز من تطبيق العميل (`POST /api/v1/client/bookings`) ينشئ حجز مؤقت بحالة `pending_confirmation` مع قفل المقاعد ومهلة انتهاء `expires_at` (من `config('booking.hold_minutes')` افتراضياً 30 دقيقة أو ميعاد قيام الرحلة أيهما أقرب).
   - خدمة العملاء تؤكد الحجز هاتفياً/واتساب عبر واجهة التأكيد ليتحول إلى `confirmed` ويُلغى وقت الانتهاء (`expires_at = null`).
   - الحجوزات المؤقتة التي تنتهي مهلتها يتحول وضعها تلقائياً إلى `expired` عبر الأمر المجدول `bookings:expire-holds` كل دقيقة ويتم تحرير مقاعدها فوراً.
4. **اللغة والهيدرز:**
   - كل نقاط النهاية في النظام بتدعم خيار اللغة `lang` بالقيمة `ar` (الافتراضي بالعامية المصرية) أو `en` (بالإنجليزية).
   - تقدر تبعته في Query Parameter (`?lang=en`) أو في الـ JSON Body (`"lang": "en"`) أو في هيدر `X-Lang`.
   - ابعت دايماً `Accept: application/json` و `Authorization: Bearer <TOKEN>` للروابط المحمية.

---

## الحسابات التجريبية (بعد تشغيل الـ Seeder)

كلمة السر الموحدة لكل الحسابات: `password123`

| الدور | المنصة | رقم الموبايل | الإيميل |
|---|---|---|---|
| عميل (`client`) | تطبيق Flutter | `01000000007` | `client1@barq.eg` |
| مشرف رحلة (`supervisor`) | تطبيق Flutter | `01000000005` | `supervisor1@barq.eg` |
| مدير النظام (`admin`) | لوحة تحكم الويب | `01000000001` | `admin@barq.eg` |
| خدمة العملاء (`customer_service`) | لوحة تحكم الويب | `01000000002` | `cs@barq.eg` |
| سواق (`driver`) | لوحة تحكم الويب | `01000000003` | `driver1@barq.eg` |

---

## أولاً: واجهات البحث والاستكشاف (عامة بدون توكن)

### 1. جلب قائمة المدن المعتمدة
`GET /api/v1/cities`

```json
{
  "success": true,
  "message": "تم جلب قائمة المدن المتاحة بنجاح.",
  "data": {
    "cities": [
      {
        "id": 1,
        "name": "القاهرة",
        "code": "CAI",
        "station_name": "محطة رمسيس - الترجمان",
        "is_active": true
      },
      {
        "id": 2,
        "name": "الإسكندرية",
        "code": "ALX",
        "station_name": "محطة محرم بك",
        "is_active": true
      }
    ]
  }
}
```

### 2. جلب أيام الحجز المتاحة (شريط الـ 3 أيام حسب خط السير)
`GET /api/v1/booking-dates?from_city_id=1&to_city_id=2`

- **بدون معاملات (`GET /api/v1/booking-dates`):** للتوافق مع الإصدارات السابقة، يرجع أيام النافذة الثلاثة (`Today`, `Today+1`, `Today+2`).
- **مع تحديد خط السير (`from_city_id` و `to_city_id` مختلفين):** يرجع فقط الأيام التي تحتوي على رحلات متاحة للبيع داخل نافذة الـ 3 أيام مع عدد الرحلات `trips_count` لكل يوم (الأيام التي بها `0` رحلات لا تظهر).
- **أخطاء التحقق (`422`):** عند إرسال `to_city_id` مساوياً لـ `from_city_id` أو مدينة غير موجودة.

```json
{
  "success": true,
  "message": "المواعيد المتاحة للحجز (النهارده وبكره وبعد بكره).",
  "data": {
    "dates": [
      {
        "date": "2026-12-10",
        "label": "النهارده",
        "day_name": "الخميس",
        "day_number": "10",
        "month_name": "ديسمبر",
        "trips_count": 3
      }
    ],
    "window_days": 3
  }
}
```

### 3. البحث عن رحلات (ذهاب بس أو ذهاب وعودة)
`GET /api/v1/trips/search?from_city_id=1&to_city_id=2&date=2026-12-11&trip_type=round_trip&return_date=2026-12-12`

| المعامل | النوع | مطلوب | الوصف |
|---|---|---|---|
| `from_city_id` | integer | نعم | رقم مدينة القيام |
| `to_city_id` | integer | نعم | رقم مدينة الوصول (يجب أن يختلف عن `from_city_id`) |
| `date` | string (`Y-m-d`) | نعم | تاريخ الذهاب داخل نافذة الـ 3 أيام |
| `trip_type` | string | لا | `one_way` (افتراضي) أو `round_trip` |
| `return_date` | string (`Y-m-d`) | لو `round_trip` | تاريخ العودة داخل نافذة الـ 3 أيام ولا يسبق `date` |

- **الرد (`200 OK`):** يرجع دائماً مصفوفتي `outbound_trips` و `return_trips` بالإضافة إلى `has_outbound` و `has_return` (`boolean`) لتسهيل إظهار/إخفاء تبويب العودة في التطبيق بدون أخطاء `404` عند عدم وجود رحلات.
- **الأخطاء (`422`):** `to_city_id == from_city_id`، غياب `return_date` في الذهاب والعودة، أو تاريخ خارج نافذة الـ 3 أيام.

### 4. خريطة مقاعد الرحلة
`GET /api/v1/trips/{trip_id}/seats`

يرجع `grid` مقسم إلى صفوف (`row_label`, `left`, `right`) ومصفوفة `booked_seats` كعناصر `{ "seat_no": "B3", "status": "booked" }` مطابقة لنموذج `SeatsMapModel` في Flutter:
```json
{
  "success": true,
  "message": "تم جلب خريطة المقاعد بنجاح.",
  "data": {
    "trip_id": 1,
    "trip_code": "TRP-20261204-CA1",
    "bus_name": "برق الملكي VIP",
    "columns_layout": "2x1",
    "total_seats": 30,
    "booked_count": 1,
    "available_count": 29,
    "booked_seats": [
      { "seat_no": "B3", "status": "booked" }
    ],
    "grid": [
      {
        "row_label": "A",
        "left": [
          { "seat_no": "A1", "status": "available" },
          { "seat_no": "A2", "status": "available" }
        ],
        "right": [
          { "seat_no": "A3", "status": "available" }
        ]
      }
    ]
  }
}
```

### 5. محطات الرحلة (`StopItemModel`)
`GET /api/v1/trips/{trip_id}/stops`

يرجع قائمة محطات الرحلة مطابقة لنموذج `StopItemModel` في Flutter:
```json
{
  "success": true,
  "message": "تم جلب محطات الرحلة بنجاح.",
  "data": {
    "trip_id": 1,
    "trip_code": "TRP-20261204-CA1",
    "stops": [
      {
        "id": "1",
        "order_number": 1,
        "time_label": "10:00 ص",
        "scheduled_at": "2026-12-04T10:00:00+02:00",
        "title": "1 - محطة رمسيس - الترجمان",
        "riders_count": 2,
        "image_url": null,
        "asset_image_path": null,
        "is_next_stop": true,
        "is_expanded_by_default": true,
        "theme_variant": "teal",
        "arrived_at": null,
        "skipped_at": null,
        "skipped": false,
        "has_no_riders": false,
        "has_image": false
      }
    ]
  }
}
```

### 6. جلب إعلانات التطبيق (`Ads`)
`GET /api/v1/ads`

يرجع الإعلانات المفعلة مرتبة حسب `sort_order` لعرضها في شاشات التطبيق مع مدة ظهور كل إعلان بالثواني وحقول `author` و `date`:
```json
{
  "success": true,
  "message": "تم جلب الإعلانات بنجاح.",
  "data": {
    "ads": [
      {
        "id": 1,
        "title": "عرض الشتاء من برق",
        "description": "خصم 20% على رحلات القاهرة - الغردقة",
        "author": "برق للنقل الجماعي",
        "date": "10 Dec, 2026",
        "image": "https://favored-lightpink-curlew-28.hostingersite.com/storage/ads/banner.jpg",
        "image_url": "https://favored-lightpink-curlew-28.hostingersite.com/storage/ads/banner.jpg",
        "duration": 5,
        "duration_seconds": 5,
        "sort_order": 1,
        "is_active": true
      }
    ]
  }
}
```

### 7. جلب خطوط السير المتاحة
`GET /api/v1/routes?search=Alex`

يرجع خطوط السير المفعلة مع إمكانية البحث باسم المدينة أو الكود:
```json
{
  "success": true,
  "message": "تم جلب خطوط السير بنجاح.",
  "data": {
    "routes": [
      {
        "id": 1,
        "name": "القاهرة - الإسكندرية",
        "code": "CAI-ALX",
        "distance_km": 220,
        "duration_minutes": 180,
        "duration_formatted": "3 ساعات",
        "one_way_price": 220,
        "round_trip_discount": 40,
        "stops_count": 2,
        "active_buses_count": 4
      }
    ]
  }
}
```

### 8. مركز المساعدة والأسئلة الشائعة
`GET /api/v1/help-center`

يرجع أرقام الدعم (`support_phone`, `whatsapp`) وقائمة `faqs` مترجمة حسب `lang`.

### 9. قراءة الموقع المباشر للأتوبيس (`GPS`)
`GET /api/v1/trips/{trip_id}/location`

يرجع آخر إحداثيات مسجلة للرحلة (`latitude`, `longitude`, `bearing`, `speed`, `updated_at`) أو `404` لو السائق لسه مسجلش موقع.

---

## ثانياً: واجهات تطبيق العميل (`role: client`)

كل الروابط التالية تحتاج هيدر `Authorization: Bearer <CLIENT_TOKEN>`.

### 1. إنشاء طلب حجز مؤقت (ذهاب بس أو ذهاب وعودة)
`POST /api/v1/client/bookings` (يتطلب `Authorization: Bearer <CLIENT_TOKEN>`)

| الحقل | النوع | مطلوب | الوصف |
|---|---|---|---|
| `trip_type` | string | نعم | `one_way` أو `round_trip` |
| `outbound_trip_id` | integer | نعم | رقم رحلة الذهاب |
| `outbound_seats` | array of strings | نعم | رموز مقاعد الذهاب مثل `["B3", "B4"]` |
| `outbound_stop_id` | integer | لا | محطة الصعود للذهاب (افتراضياً أول محطة) |
| `return_trip_id` | integer | لو `round_trip` | رقم رحلة العودة (مختلف عن `outbound_trip_id`) |
| `return_seats` | array of strings | لو `round_trip` | رموز مقاعد العودة (بنفس عدد مقاعد الذهاب) |
| `return_stop_id` | integer | لا | محطة الصعود للعودة |
| `passenger_name` | string | لا | اسم الراكب (افتراضياً اسم صاحب الحساب) |
| `passenger_phone` | string | لا | موبايل الراكب (مطلوب فقط لو الحساب بدون رقم موبايل) |

#### مثال طلب ذهاب بس
```json
{
  "trip_type": "one_way",
  "outbound_trip_id": 1,
  "outbound_seats": ["B3", "B4"],
  "passenger_name": "يوسف إبراهيم",
  "passenger_phone": "01000000007"
}
```

#### مثال طلب ذهاب وعودة
```json
{
  "trip_type": "round_trip",
  "outbound_trip_id": 1,
  "outbound_seats": ["A3"],
  "return_trip_id": 4,
  "return_seats": ["B1"]
}
```

- **رد النجاح (`201 Created`):** تحول الحالة إلى `pending_confirmation` مع قفل المقاعد وإرجاع `booking_reference` و `expires_at` (`min(now + hold_minutes, departure_at)`) لعرض العد التنازلي في التطبيق.
- **تعارض المقاعد (`409 Conflict` - `SEAT_TAKEN`):** لو كان أي مقعد محجوزاً (سواء مؤقتاً أو مؤكداً)، تفشل العملية بالكامل بدون حجز جزئي ويرجع خريطة المقاعد المحدثة فوراً:
```json
{
  "success": false,
  "message": "المقاعد (B3) محجوزة بالفعل، اختار مقاعد تانية.",
  "data": {
    "code": "SEAT_TAKEN",
    "leg": "outbound",
    "unavailable_seats": ["B3"],
    "seats": {
      "trip_id": 1,
      "booked_seats": [
        { "seat_no": "B3", "status": "booked" }
      ],
      "grid": []
    }
  }
}
```
- **أخطاء التحقق (`422`):** بيانات ناقصة أو رحلة خارج نافذة الـ 3 أيام أو مقعد غير موجود في خريطة الأتوبيس.

### 2. عرض تذاكر العميل (`TicketModel`)
`GET /api/v1/client/tickets?status=ongoing` (أو مسار التوافق `GET /api/bookings?status=ongoing`)

- يدعم الفلترة الاختيارية بـ `status`: `ongoing` | `completed` | `cancelled`.
- يرجع الحقول المباشرة لنموذج `TicketModel` بالإضافة إلى `booking_reference` و `status` وكائن `trip` المتداخل (`TripResource`) لبطاقة التذكرة في Flutter:
```json
{
  "success": true,
  "message": "تم جلب تذاكرك بنجاح.",
  "data": {
    "tickets": [
      {
        "id": 1,
        "booking_reference": "BRQ-A1B2C3",
        "ticket_number": "TKT-482910",
        "status": "ongoing",
        "company_name": "برق للنقل الجماعي",
        "seat_class": "VIP",
        "seat_number": "A1",
        "from_code": "CAI",
        "from_city": "القاهرة",
        "to_code": "ALX",
        "to_city": "الإسكندرية",
        "departure_time": "10:00 ص",
        "arrival_time": "1:00 م",
        "departure_date": "الخميس 4 ديسمبر 2026",
        "arrival_date": "الخميس 4 ديسمبر 2026",
        "duration": "3 ساعات",
        "qr_token": "...",
        "trip": {
          "id": 1,
          "trip_code": "TRP-20261204-CA1"
        }
      }
    ]
  }
}
```

> **مسارات التوافق مع Flutter (`ApiEndpoints`):** كما تعمل المسارات المختصرة التالية بنفس الصيغة لتوكن العميل:
> - `GET /api/bookings` ← `GET /api/v1/client/tickets`
> - `POST /api/bookings/create` ← `POST /api/v1/client/bookings`
> - `GET /api/bookings/{bookingReference}` ← `GET /api/v1/client/bookings/{bookingReference}`
> - `POST /api/bookings/{bookingReference}/cancel` ← `POST /api/v1/client/bookings/{bookingReference}/cancel`

### 3. عرض حجوزات العميل
`GET /api/v1/client/bookings`

### 4. عرض تفاصيل حجز محدد بالمرجع
`GET /api/v1/client/bookings/{booking_reference}`

### 5. إلغاء حجز (للعميل)
`POST /api/v1/client/bookings/{bookingReference}/cancel` (يتطلب `Authorization: Bearer <CLIENT_TOKEN>`)

| الحقل | النوع | مطلوب | الوصف |
|---|---|---|---|
| `reason` | string | لا | سبب الإلغاء |
| `leg` | string | لا | `all` (افتراضي) أو `outbound` (يلغي الحجز بالكامل ويحرر كل المقاعد) أو `return` (يلغي رحلة العودة فقط ويترك الذهاب فعالاً) |

- **تحول الحالة:** متاح في حالتي `pending_confirmation` و `confirmed` (قبل قيام الرحلة وقبل صعود الراكب) ← يتحول إلى `cancelled` وتُحرر المقاعد فوراً.
- **الأخطاء (`422` مع `data.code`):** `BOOKING_ALREADY_CANCELLED`، `BOOKING_EXPIRED`، `TRIP_ALREADY_DEPARTED`، `PASSENGER_ALREADY_BOARDED`، `RETURN_LEG_NOT_FOUND`، `RETURN_LEG_ALREADY_CANCELLED`.

---

## رابعاً: واجهات خدمة العملاء والإدارة لإدارة الحجوزات (`role: customer_service, admin` + صلاحية `manage-bookings`)

تتطلب توكن Sanctum لحساب بدور `customer_service` أو `admin` مع صلاحية `manage-bookings` (`401` لغير المسجل، `403` لتوكن العميل أو التوكن غير المخول).

### 1. تأكيد الحجز المؤقت
`POST /api/v1/customer-service/bookings/{bookingReference}/confirm`

- **تحول الحالة:** `pending_confirmation` ← `confirmed`، وتصفير `expires_at = null` مع الاحتفاظ بالمقاعد مقفلة وتسجيل `confirmed_by_id` و `confirmed_at`.
- **رد النجاح (`200 OK`):** يرجع بيانات الحجز المحدثة (`data.booking`).
- **الأخطاء (`422` مع `data.code`):**
  - `BOOKING_ALREADY_CONFIRMED`: الحجز مؤكد بالفعل.
  - `BOOKING_ALREADY_CANCELLED`: الحجز ملغي.
  - `BOOKING_EXPIRED`: انتهت مهلة الحجز المؤقت.
  - `TRIP_ALREADY_DEPARTED`: ميعاد قيام الرحلة فات بالفعل.

### 2. إلغاء الحجز من خدمة العملاء
`POST /api/v1/customer-service/bookings/{bookingReference}/cancel`

- يقبل اختيارياً `{ "reason": "...", "leg": "all|outbound|return" }`.
- **تحول الحالة:** من `pending_confirmation` أو `confirmed` ← `cancelled` مع تحرير المقاعد فوراً في نفس الـ Transaction (أو تحرير مقاعد العودة فقط عند إرسال `leg = "return"`).
- **الأخطاء (`422` مع `data.code`):** `BOOKING_ALREADY_CANCELLED`، `BOOKING_EXPIRED`، `RETURN_LEG_NOT_FOUND`، `RETURN_LEG_ALREADY_CANCELLED`.

---

## خامساً: الأمر المجدول لإنهاء الحجوزات المؤقتة (`bookings:expire-holds`)

- **الأمر:** `php artisan bookings:expire-holds` (مجدول تلقائياً كل دقيقة في `routes/console.php`).
- **الإعدادات:** مدة الحجز المؤقت تُقرأ من `config('booking.hold_minutes')` في `config/booking.php` (`BOOKING_HOLD_MINUTES`، القيمة الافتراضية `30` دقيقة ومقيدة بميعاد قيام الرحلة).
- **السلوك:** يحول أي حجز في حالة `pending_confirmation` انتهى وقت `expires_at` الخاص به أو تحركت رحلته إلى `expired` ويحرر مقاعده بأمان وبشكل Idempotent.

---

## ثالثاً: واجهات تطبيق السائق والمشرف (`role: driver, supervisor`)

كل الروابط التالية تحتاج هيدر `Authorization: Bearer <DRIVER_OR_SUPERVISOR_TOKEN>`.

### أ. واجهات السائق والرحلات المشتركة
- `GET /api/v1/driver/trips` (وكذلك مسار التوافق `GET /api/trips` لكل من السائق والمشرف): يرجع رحلات المستخدم المكلف بها شاملة حقول بطاقة السائق (`title`, `time`, `route`, `riders_boarded`, `total_riders`, `current_step`, `total_steps`, `status`).
- `GET /api/v1/trips/{trip_id}/details` (وكذلك مسار التوافق `GET /api/trips/details?trip_id={trip_id}`): يرجع `route_title`, `distance_label`, `duration_label`, `riders_count`, `boarding_code`, `status`, `stops` (`StopItemModel`), و `manifest`.
- `PATCH /api/v1/trips/{trip_id}/status`: تحديث حالة الرحلة (`boarding` | `departed` | `arrived`).
- `POST /api/v1/trips/{trip_id}/location` (للسائق فقط): تحديث الموقع المباشر `{ "latitude": 30.0444, "longitude": 31.2357, "bearing": 120.5, "speed": 75.0 }`.
- `PATCH /api/v1/trips/{trip_id}/stops/{stop_id}`: تنفيذ إجراء على المحطة `{ "action": "skip" | "arrive" | "set_next" }` (يرجع `422` لو حاولت عمل `skip` لمحطة عليها ركاب).

### ب. واجهات المشرف (`role: supervisor`)

#### 1. رحلات المشرف المكلف بيها
`GET /api/v1/supervisor/trips?date=2026-11-27&status=scheduled`

#### 2. كشف ركاب الرحلة وخريطة المقاعد والمحطات (Manifest & Stops)
`GET /api/v1/supervisor/trips/{trip_id}`

يرجع تفاصيل الرحلة، وخريطة المقاعد، وقائمة المحطات (`stops` بصيغة `StopItemModel`)، وقائمة كل التذاكر النشطة (`manifest`) مع `boarding_status` وملخص الأعداد (`total_seats`, `booked_count`, `boarded_count`, `pending_count`).

#### 3. محطات رحلة المشرف وتحديث المحطة الحالية
- `GET /api/v1/supervisor/trips/{trip_id}/stops`: جلب محطات الرحلة (`StopItemModel`) مع `riders_count` لكل محطة.
- `PATCH /api/v1/supervisor/trips/{trip_id}/stops/{stop_id}/next`: تعيين محطة معينة كـ `is_next_stop = true`.
- `PATCH /api/v1/supervisor/trips/{trip_id}/stops/{stop_id}/arrive`: تسجيل الوصول للمحطة الحالية (`arrived_at`) ونقل علامة `is_next_stop` تلقائياً للمحطة التالية.

#### 4. مسح QR التذكرة وتسجيل صعود الراكب
`POST /api/v1/supervisor/tickets/scan`

```json
{
  "qr_token": "8f3c...<64_char_token>",
  "trip_id": 1
}
```
*(يمكن أيضاً إرسال `ticket_number` بدلاً من `qr_token`).*

- يتحقق السيرفر أن التذكرة تابعة لرحلة يشرف عليها هذا المشرف فقط، وأنها غير ملغية، ولم يتم مسحها مسبقاً، ثم يحولها إلى `boarded`.

#### 5. تحديث حالة الرحلة
`PATCH /api/v1/supervisor/trips/{trip_id}/status`

```json
{
  "status": "boarding"
}
```
القيم المسموح بها: `boarding` (جاري الصعود) | `departed` (اتحركت) | `arrived` (وصلت بالسلامة).

---

## سادساً: الإشعارات (`Notifications`)

متاحة لأي مستخدم مسجل دخول (`Authorization: Bearer <TOKEN>`):
- `GET /api/v1/notifications`: جلب قائمة الإشعارات وعدد غير المقروء `unread_count`.
- `PATCH /api/v1/notifications/{notification_id}/read`: تعليم إشعار كمقروء وإرجاع `unread_count` المحدث.
- `PATCH /api/v1/notifications/read-all`: تعليم كل إشعارات المستخدم كمقروءة.
