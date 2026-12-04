# توثيق واجهات برمجة التطبيقات لنظام حجز برق (Bus Booking API v1)

دليل متكامل لربط تطبيقات **Flutter** (تطبيق العميل وتطبيق المشرف) مع نظام شركة **برق للنقل الجماعي**.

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
3. **الدفع التجريبي (Mock Payment):**
   - طرق الدفع المتاحة حالياً: `mock_card`، `mock_wallet`، `cash` ويتم تأكيد الحجز مباشرة بمرجع تجريبي `MOCK-...` لحين ربط بوابة الدفع الفعلية.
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

### 2. جلب أيام الحجز المتاحة (شريط الـ 3 أيام)
`GET /api/v1/booking-dates`

```json
{
  "success": true,
  "message": "المواعيد المتاحة للحجز (النهارده وبكره وبعد بكره).",
  "data": {
    "dates": [
      {
        "date": "2026-11-26",
        "label": "النهارده",
        "day_name": "الخميس",
        "day_number": "26",
        "month_name": "نوفمبر"
      },
      {
        "date": "2026-11-27",
        "label": "بكره",
        "day_name": "الجمعة",
        "day_number": "27",
        "month_name": "نوفمبر"
      },
      {
        "date": "2026-11-28",
        "label": "بعد بكره",
        "day_name": "السبت",
        "day_number": "28",
        "month_name": "نوفمبر"
      }
    ],
    "window_days": 3
  }
}
```

### 3. البحث عن رحلات (ذهاب بس أو ذهاب وعودة)
`GET /api/v1/trips/search?from_city_id=1&to_city_id=2&date=2026-11-27&trip_type=round_trip&return_date=2026-11-28`

| المعامل | مطلوب | الوصف |
|---|---|---|
| `from_city_id` | نعم | رقم مدينة القيام |
| `to_city_id` | نعم | رقم مدينة الوصول |
| `date` | نعم | تاريخ الذهاب (`YYYY-MM-DD`) داخل الـ 3 أيام |
| `trip_type` | لا | `one_way` (افتراضي) أو `round_trip` |
| `return_date` | لو `round_trip` | تاريخ العودة (`YYYY-MM-DD`) داخل الـ 3 أيام |

### 4. خريطة مقاعد الرحلة
`GET /api/v1/trips/{trip_id}/seats`

يرجع `grid` مقسم إلى صفوف (`row_label`, `left`, `right`) وكل مقعد يحتوي على `seat_no` و `status` (`available` أو `booked`).

---

## ثانياً: واجهات تطبيق العميل (`role: client`)

كل الروابط التالية تحتاج هيدر `Authorization: Bearer <CLIENT_TOKEN>`.

### 1. تأكيد حجز جديد (ذهاب بس أو ذهاب وعودة)
`POST /api/v1/client/bookings`

#### مثال حجز ذهاب بس (One Way)
```json
{
  "trip_type": "one_way",
  "outbound_trip_id": 1,
  "outbound_seats": ["B3", "B4"],
  "passenger_name": "يوسف إبراهيم",
  "passenger_phone": "01000000007",
  "payment_method": "mock_card"
}
```

#### مثال حجز ذهاب وعودة (Round Trip)
```json
{
  "trip_type": "round_trip",
  "outbound_trip_id": 1,
  "outbound_seats": ["A3"],
  "return_trip_id": 4,
  "return_seats": ["B1"],
  "payment_method": "mock_wallet"
}
```

- يرجع `201 Created` مع تفاصيل الحجز (`booking_reference`) وكل التذاكر (`tickets`) وبها `ticket_number` و `qr_token` و `seat_no` و `leg_type`.

### 2. عرض حجوزات العميل
`GET /api/v1/client/bookings`

### 3. عرض تفاصيل حجز محدد بالمرجع
`GET /api/v1/client/bookings/{booking_reference}`

### 4. إلغاء حجز
`POST /api/v1/client/bookings/{booking_reference}/cancel`

```json
{
  "reason": "تغيير خطة السفر"
}
```

---

## ثالثاً: واجهات تطبيق المشرف (`role: supervisor`)

كل الروابط التالية تحتاج هيدر `Authorization: Bearer <SUPERVISOR_TOKEN>`.

### 1. رحلات المشرف المكلف بيها
`GET /api/v1/supervisor/trips?date=2026-11-27&status=scheduled`

### 2. كشف ركاب الرحلة وخريطة المقاعد (Manifest)
`GET /api/v1/supervisor/trips/{trip_id}`

يرجع تفاصيل الرحلة، وخريطة المقاعد، وقائمة كل التذاكر النشطة (`manifest`) مع `boarding_status` وملخص الأعداد (`total_seats`, `booked_count`, `boarded_count`, `pending_count`).

### 3. مسح QR التذكرة وتسجيل صعود الراكب
`POST /api/v1/supervisor/tickets/scan`

```json
{
  "qr_token": "8f3c...<64_char_token>",
  "trip_id": 1
}
```
*(يمكن أيضاً إرسال `ticket_number` بدلاً من `qr_token`).*

- يتحقق السيرفر أن التذكرة تابعة لرحلة يشرف عليها هذا المشرف فقط، وأنها غير ملغية، ولم يتم مسحها مسبقاً، ثم يحولها إلى `boarded`.

### 4. تحديث حالة الرحلة
`PATCH /api/v1/supervisor/trips/{trip_id}/status`

```json
{
  "status": "boarding"
}
```
القيم المسموح بها: `boarding` (جاري الصعود) | `departed` (اتحركت) | `arrived` (وصلت بالسلامة).
