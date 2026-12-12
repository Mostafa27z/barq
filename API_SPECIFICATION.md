# Zajel Run — Backend API Specification

**Generated from Flutter codebase analysis** (`e:\flutter_priojects\zajel_run\lib\`)  
**Base URL:** `https://favored-lightpink-curlew-28.hostingersite.com/api` ([api_constants.dart](lib/core/network/api_constants.dart))

---

## 1. Overview

This document specifies every backend API endpoint required by the **Zajel Run** Flutter application across its passenger, driver, and supervisor flows. Each endpoint is derived directly from the Flutter UI screens, widgets, Cubits, data sources, and models.

### Global Request & Auth Conventions
- **Transport:** HTTPS REST JSON (`Dio` client in [api_client.dart](lib/core/network/api_client.dart)).
- **Default Headers** ([api_interceptor.dart](lib/core/network/api_interceptor.dart)):
  - `Accept: application/json`
  - `Content-Type: application/json`
  - `Authorization: Bearer <token>` (automatically attached when a token is stored in `TokenManager` via `flutter_secure_storage`)
- **Localization:** App supports `ar` and `en` ([main.dart](lib/main.dart)). Some auth payloads pass `"lang": "en" | "ar"`. Note: `ApiInterceptor` does not currently send an `Accept-Language` or `X-Lang` header automatically.
- **User Roles** ([user_role.dart](lib/core/enum/user_role.dart)):
  - `"client"` → mapped to `UserRole.passenger`
  - `"driver"` → mapped to `UserRole.driver`
  - `"supervisor"` → mapped to `UserRole.supervisor`
  - Any other `role` string causes `FormatException` on login.

### Global Error Handling Expectations (`ServerFailure.fromResponse` in [errors.dart](lib/core/error/errors.dart))
The Flutter client maps HTTP status codes as follows:
- **`400`**: Displays hardcoded `"Bad request"` (response body ignored).
- **`401`**: Displays hardcoded `"email or password is wrong"` (**Note:** Flutter does not distinguish expired tokens from invalid login credentials).
- **`403`**: Displays hardcoded `"Forbidden (API blocked)"` (response body ignored).
- **`422`**: **Strictly requires** `{ "message": "<string>" }` at the root JSON object (`response['message'] as String`). Missing or non-string `message` throws a runtime cast error in Flutter.
- **`429`**: Displays `"API limit reached"`.
- **`500`**: Displays `"Internal server error"`.
- **Other codes**: Displays `"Unexpected error: $statusCode | $response"`.

### Implementation Status Legend
- **Wired in Flutter**: DataSource/Cubit/UI already calls this endpoint and parses the response.
- **Defined in `ApiEndpoints` only**: Path constant exists in [api_endpoints.dart](lib/core/network/api_endpoints.dart), not yet wired to a DataSource/UI.
- **UI-only / Proposed**: Screen or widget exists with hardcoded/placeholder data and requires a backend endpoint.

> **Note on Existing Reference Docs:** Two markdown files exist in the repository root ([AUTHENTICATION_API (3).md](AUTHENTICATION_API%20(3).md) and [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md)). Where the Flutter code conflicts with or lacks features described in those docs, the discrepancies are explicitly flagged under **Ambiguities / Open Questions**.

---

## 2. Endpoints Summary Table

| # | Feature | Method | Path | Auth | UI Screen / Widget | Status in Flutter | Purpose |
|---|---|---|---|---|---|---|---|
| 1 | Authentication | `POST` | `/auth/login` | Public | `LoginPage` | Wired in Flutter | Authenticate user by email/phone & password |
| 2 | Authentication | `POST` | `/auth/social` | Public | `LoginPage` (`Customoption`) | Wired in Flutter | Sign in / register via Firebase social token |
| 3 | Authentication | `POST` | `/auth/register` | Public | `Sinup` | Wired in Flutter | Register a new passenger (`client`) account |
| 4 | Authentication | `POST` | `/auth/email/send-otp` | Bearer | `VerifyAccount` (`ResendCodeTimer`) | Defined in `ApiEndpoints` only | Send/resend 6-digit email verification OTP |
| 5 | Authentication | `POST` | `/auth/email/verify-otp` | Bearer | `VerifyAccount` (`OtpPurpose.register`) | Buggy wiring in Flutter | Verify registration email with 6-digit OTP |
| 6 | Authentication | `POST` | `/auth/forgot-password` | Public | `Forgotpassword` / `VerifyAccount` | Wired in Flutter | Send password-reset OTP to email |
| 7 | Authentication | `POST` | `/auth/verify-reset-otp` | Public | `VerifyAccount` (`OtpPurpose.resetPassword`) | Wired in Flutter | Verify password-reset 6-digit OTP |
| 8 | Authentication | `POST` | `/auth/reset-password` | Public | `Resetpassword` | Defined in `ApiEndpoints` only | Set new password after OTP verification |
| 9 | Authentication | `POST` | `/auth/logout` | Bearer | `MyProfile` (`LogoutDialog`) | Defined in `ApiEndpoints` only | Revoke current device Bearer token |
| 10 | Authentication | `POST` | `/auth/logout-all` | Bearer | *(No UI trigger yet)* | Defined in `ApiEndpoints` only | Revoke all Bearer tokens for user |
| 11 | Search | `GET` | `/v1/cities` | Public | `BookingCitiesSelector` | Wired in Flutter | List active cities & stations |
| 12 | Search | `GET` | `/v1/booking-dates` | Public | `BookingDateField` / `HorizontalCalendar` | Defined in `ApiEndpoints` only | Get bookable dates (3-day window) |
| 13 | Search | `GET` | `/v1/trips/search` | Public | `Reservationcard` / `Reservationpage` | Wired in Flutter | Search one-way or round-trip bus trips |
| 14 | Search | `GET` | `/v1/routes` *(proposed)* | Public | `RoutesList` / `Googlemapview` / `Businfoitem` | UI-only / Proposed | List fixed bus routes / search buses |
| 15 | Booking | `POST` | `/bookings/create` *(or `/v1/client/bookings`)* | Bearer (`client`) | `PassanegerDetiails` | Defined in `ApiEndpoints` only | Create seat reservation / booking |
| 16 | Booking | `GET` | `/bookings` *(or `/v1/client/tickets`)* | Bearer (`client`) | `MyTeicet` | Defined in `ApiEndpoints` only | List user's bookings/tickets by tab status |
| 17 | Booking | `GET` | `/bookings/{id}` *(or `/v1/client/bookings/{ref}`)* | Bearer (`client`) | `Ticetdatiels` (`TestQrPage`) | UI-only / Proposed | Get single ticket/booking details & QR data |
| 18 | Booking | `POST` | `/bookings/{id}/cancel` *(proposed)* | Bearer (`client`) | `MyTeicet` (`Cancelled` tab) | UI-only / Proposed | Cancel an ongoing booking & release seats |
| 19 | Trips | `GET` | `/v1/ads` *(proposed)* | Public | `Homepage` (`Advertisements`) | UI-only / Proposed | Fetch hot news / promotional banners |
| 20 | Trips | `GET` | `/v1/trips/{tripId}/seats` | Public | `SlecetYourSeat` (`BusSeatSelector`) | Wired in Flutter | Get bus seat grid & availability for a trip |
| 21 | Trips | `GET` | `/trips` *(or `/v1/supervisor/trips`)* | Bearer (`driver`/`supervisor`) | `DriverHome` / `Supervisorhome` | Defined in `ApiEndpoints` only | List trips assigned to driver/supervisor |
| 22 | Trips | `GET` | `/trips/details` *(or `/v1/trips/{tripId}/stops`)* | Bearer (`driver`/`supervisor`) | `TripDetailsPage` | Defined in `ApiEndpoints` only | Get trip stops, stats, boarding code, manifest |
| 23 | Trips | `PATCH` | `/v1/trips/{tripId}/status` *(proposed)* | Bearer (`driver`/`supervisor`) | `TripSlideControllerWidget` | UI-only / Proposed | Start or end trip (`boarding`/`departed`/`arrived`) |
| 24 | Trips | `POST` | `/v1/trips/{tripId}/location` *(proposed)* | Bearer (`driver`) | `TripSlideControllerWidget` | UI-only / Proposed | Stream/update live bus GPS coordinates |
| 25 | Trips | `GET` | `/v1/trips/{tripId}/location` *(proposed)* | Public / Bearer | `BusInfo` (`Googlemapview`) | UI-only / Proposed | Read live bus GPS location for map tracking |
| 26 | Trips | `PATCH` | `/v1/trips/{tripId}/stops/{stopId}` *(proposed)* | Bearer (`driver`/`supervisor`) | `RouteStopsTimelineWidget` | UI-only / Proposed | Skip stop (when 0 riders) or mark arrived/next |
| 27 | Trips | `POST` | `/v1/supervisor/tickets/scan` *(proposed)* | Bearer (`supervisor`) | `Supervisorhome` | UI-only / Proposed | Scan passenger QR code to mark boarded |
| 28 | Profile | `GET` | `/auth/me` | Bearer | `Splashbody` / `Customappbar` / `MyProfile` | Defined in `ApiEndpoints` only | Fetch authenticated user profile |
| 29 | Profile | `PUT` | `/auth/profile` *(proposed)* | Bearer | `MyProfile` (`My Account`) | UI-only / Proposed | Update user name, phone, email, avatar |
| 30 | Profile | `PUT` | `/auth/change-password` | Bearer | `MyProfile` (`Password Manager`) | Defined in `ApiEndpoints` only | Change password while logged in |
| 31 | Profile | `GET` | `/v1/notifications` *(proposed)* | Bearer | `Customappbar` / `NotificationsScreen` | UI-only / Proposed | List user notifications & unread count |
| 32 | Profile | `PATCH` | `/v1/notifications/{id}/read` *(proposed)* | Bearer | `NotificationsScreen` | UI-only / Proposed | Mark one notification as read |
| 33 | Profile | `PATCH` | `/v1/notifications/read-all` *(proposed)* | Bearer | `NotificationsScreen` | UI-only / Proposed | Mark all notifications as read |
| 34 | Profile | `GET` | `/v1/help-center` *(proposed)* | Public / Bearer | `MyProfile` (`Help Center`) | UI-only / Proposed | Fetch FAQs / support contact info |
| 35 | Payments | `POST` | `/v1/payments/quote` *(proposed)* | Bearer (`client`) | `PassanegerDetiails` (`PaymentDetials`) | UI-only / Proposed | Calculate subtotal, tax, discount, and total |
| 36 | Payments | `POST` | `/v1/payments/initiate` *(proposed)* | Bearer (`client`) | `PassanegerDetiails` (`PaymentMethodDropdown`) | UI-only / Proposed | Initiate payment (Vodafone/Orange Cash, InstaPay) |

---

## 3. Detailed Endpoint Specifications

---

## Feature: Authentication

### 1. Login
- **Endpoint:** `POST /auth/login` ([api_endpoints.dart#L5](lib/core/network/api_endpoints.dart#L5))
- **Auth Requirement:** Public (no token required)
- **Data Action:** Reads user credentials, creates a session Bearer token.
- **UI Trigger & Shape Source:**
  - Triggered by **Login** button in `LoginPage` ([login.dart#L130-L138](lib/features/auth/persention/view/login.dart#L130-L138)) → `AuthCubit.login` → `RemoteAuthDataSource.login`.
  - Response parsed by `LoginModel`, `Data`, `User` ([login_model.dart](lib/features/auth/data/models/login_model/login_model.dart), [data.dart](lib/features/auth/data/models/login_model/data.dart), [user.dart](lib/features/auth/data/models/login_model/user.dart)).
  - `AuthRepositoryImpl.loginRepo` ([auth_repository_impl.dart#L38](lib/features/auth/data/repo/auth_repository_impl.dart#L38)) forces `response.data!.token!` non-null.
  - `LoginPage` routes on `state.loginModel.data!.user!.role!` via `UserRole.fromString` ([user_role.dart#L6-L20](lib/core/enum/user_role.dart#L6-L20)).

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `login` | `string` | Yes | Email address or Egyptian mobile (`^01[0125][0-9]{8}$` per `Validators.validateEmailOrPhone`) |
| `password` | `string` | Yes | Account password |
| `device_name` | `string` | No | Device identifier (hardcoded `"flutter_ios"` in `login.dart#L135`) |

```json
{
  "login": "mafdysaad366@gmail.com",
  "password": "Password123",
  "device_name": "flutter_ios"
}
```

#### Response Body (`200 OK`)
| Field | Type | Description |
|---|---|---|
| `success` | `boolean` | Operation status |
| `message` | `string` | Human-readable status message |
| `data.token` | `string` | **Required non-null** Bearer token saved to secure storage |
| `data.token_type` | `string` | `"Bearer"` |
| `data.user.id` | `integer` | User ID |
| `data.user.name` | `string` | Full name |
| `data.user.phone` | `string \| null` | Phone number |
| `data.user.email` | `string \| null` | Email address |
| `data.user.role` | `string` | **Required non-null**: `"client"`, `"driver"`, or `"supervisor"` |
| `data.user.role_label` | `string` | Localized role display name |
| `data.user.national_id` | `string \| null` | National ID |
| `data.user.is_active` | `boolean` | Account active flag |
| `data.user.email_verified_at` | `string \| null` | ISO-8601 timestamp or `null` |
| `data.user.created_at` | `string (ISO-8601)` | Created timestamp (parsed via `DateTime.parse`) |
| `data.user.updated_at` | `string (ISO-8601)` | Updated timestamp (parsed via `DateTime.parse`) |

```json
{
  "success": true,
  "message": "Logged in successfully.",
  "data": {
    "user": {
      "id": 7,
      "name": "Mafdy Saad",
      "phone": "01022102989",
      "email": "mafdysaad366@gmail.com",
      "role": "client",
      "role_label": "Passenger",
      "national_id": null,
      "is_active": true,
      "email_verified_at": "2026-12-01T10:00:00.000000Z",
      "created_at": "2026-11-29T12:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z"
    },
    "token": "2|abc123tokenvalue",
    "token_type": "Bearer"
  }
}
```

- **Error Cases Handled by UI:** `401` (wrong credentials), `403` (inactive/blocked user), `422` (`{"message": "..."}`), `429`, `500`.
- **Ambiguities / Open Questions:**
  - `login.dart#L135` hardcodes `"device_name": "flutter_ios"` even on Android.
  - `login.dart#L118` passes `rememberMe: true` with an empty `onRememberChanged: (v) {}` callback; token is always persisted unconditionally.

---

### 2. Social Login (Google / Facebook)
- **Endpoint:** `POST /auth/social` ([api_endpoints.dart#L15](lib/core/network/api_endpoints.dart#L15))
- **Auth Requirement:** Public
- **Data Action:** Verifies OAuth/Firebase token, creates or links user, issues Bearer token.
- **UI Trigger & Shape Source:**
  - Triggered by **Login With Facebook** / **Login With Google** in `Customoption` ([custom_option.dart](lib/features/auth/persention/view/widgets/custom_option.dart)) inside `LoginPage` ([login.dart#L142-L149](lib/features/auth/persention/view/login.dart#L142-L149)) → `FirebaseSocialAuthDataSource.buildSocialLoginData` ([firebase_social_auth_data_source.dart#L56-L73](lib/features/auth/data/data_sources/firebase_social_auth_data_source.dart#L56-L73)).
  - Response parsed by `LoginModel` ([login_model.dart](lib/features/auth/data/models/login_model/login_model.dart)).

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `provider` | `string` | Yes | `"google"` or `"facebook"` (`"apple"` unimplemented in Flutter) |
| `token` | `string` | Yes | Firebase ID token from `credential.user.getIdToken()` |
| `device_name` | `string` | No | Hardcoded `"flutter_android"` |

```json
{
  "provider": "google",
  "token": "eyJhbGciOiJSUzI1NiIsImtpZCI6...",
  "device_name": "flutter_android"
}
```

#### Response Body (`200 OK` / `201 Created`)
Matches `LoginModel` (`login_model/*`).

```json
{
  "success": true,
  "message": "Authenticated successfully.",
  "data": {
    "user": {
      "id": 10,
      "name": "Mafdy Saad",
      "phone": null,
      "email": "mafdysaad366@gmail.com",
      "role": "client",
      "role_label": "Passenger",
      "national_id": null,
      "is_active": true,
      "email_verified_at": "2026-12-04T15:50:00.000000Z",
      "created_at": "2026-12-04T15:50:00.000000Z",
      "updated_at": "2026-12-04T15:50:00.000000Z"
    },
    "token": "3|xyztokenvalue",
    "token_type": "Bearer"
  }
}
```

- **Error Cases Handled by UI:** `401`, `403`, `422` (`{"message": "..."}`), `500`, plus client-side `GoogleSignInException`.
- **Ambiguities / Open Questions:**
  1. **Token mismatch with backend docs:** `FirebaseSocialAuthDataSource.buildSocialLoginData` sends the **Firebase ID token** (`user.getIdToken()`), whereas [AUTHENTICATION_API (3).md](AUTHENTICATION_API%20(3).md#L291-L297) states the backend validates raw Google `idToken` / Facebook `accessToken` directly against Google/Facebook APIs. Backend and mobile must agree on which token is sent.
  2. **Swapped methods in Flutter:** `AuthRepositoryImpl.loginWithfacebook` calls `signInWithGoogle()`, `loginWithgoogle` calls `signInWithFacebook()`, and `login.dart` wires both buttons to `loginWithFacebook()`.
  3. **Missing phone flow:** `User` model (`login_model/user.dart`) does not parse `needs_phone` or `avatar`, and the app has no screen to prompt social users for a mandatory phone number.

---

### 3. Register Account
- **Endpoint:** `POST /auth/register` ([api_endpoints.dart#L6](lib/core/network/api_endpoints.dart#L6))
- **Auth Requirement:** Public
- **Data Action:** Creates a new `client` user and returns an access token.
- **UI Trigger & Shape Source:**
  - Triggered by **Create Account** button in `Sinup` ([sinup.dart#L209-L218](lib/features/auth/persention/view/sinup.dart#L209-L218)) → `AuthCubit.register` → `RemoteAuthDataSource.register`.
  - Response parsed by `RegisterModel` ([register_model.dart](lib/features/auth/data/models/register_model/register_model.dart), [data.dart](lib/features/auth/data/models/register_model/data.dart), [user.dart](lib/features/auth/data/models/register_model/user.dart)).
  - `AuthRepositoryImpl.registerRepo` ([auth_repository_impl.dart#L29](lib/features/auth/data/repo/auth_repository_impl.dart#L29)) immediately saves `response.data!.token!`, then `Sinup` navigates to `VerifyAccount` (`OtpPurpose.register`).

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `name` | `string` | Yes | User name (5–30 chars; UI currently enforces `^[a-zA-Z0-9_]+$`) |
| `phone` | `string` | Yes | Phone number (`^\+?[0-9]{7,15}$`, max 11 chars in `sinup.dart#L128`) |
| `email` | `string` | Yes (in UI) | Email address |
| `password` | `string` | Yes | 8–14 chars, uppercase + lowercase + digit |
| `password_confirmation` | `string` | Yes | Must match `password` |
| `lang` | `string` | No | Hardcoded `"en"` in `sinup.dart#L216` |
| `device_name` | `string` | No | Hardcoded `"flutter_android"` |

```json
{
  "name": "Mafdy_Saad",
  "phone": "01022102989",
  "email": "mafdysaad366@gmail.com",
  "password": "Password1",
  "password_confirmation": "Password1",
  "lang": "en",
  "device_name": "flutter_android"
}
```

#### Response Body (`201 Created` / `200 OK`)
Identical structure to `LoginModel` (`RegisterModel`). `data.token` must be non-null.

```json
{
  "success": true,
  "message": "Account created successfully. Verification code sent.",
  "data": {
    "user": {
      "id": 9,
      "name": "Mafdy_Saad",
      "phone": "01022102989",
      "email": "mafdysaad366@gmail.com",
      "role": "client",
      "role_label": "Passenger",
      "national_id": null,
      "is_active": true,
      "email_verified_at": null,
      "created_at": "2026-12-12T12:00:00.000000Z",
      "updated_at": "2026-12-12T12:00:00.000000Z"
    },
    "token": "1|raC6y5Y9PjN7VvEa1t4gD7nK",
    "token_type": "Bearer"
  }
}
```

- **Error Cases Handled by UI:** `422` (`{"message": "..."}` for duplicate email/phone or invalid fields), `400`, `429`, `500`.
- **Ambiguities / Open Questions:**
  - `Sinup` validates Full Name with `'username'` regex (`no spaces`) and requires `email`, whereas [AUTHENTICATION_API (3).md](AUTHENTICATION_API%20(3).md) treats `name` as free-text full name and `email` as optional.
  - `Sinup` sends `"lang": "en"` hardcoded instead of `l10n.lang`, and caps `phone` at 11 chars in `Validators.validInput`.

---

### 4. Send / Resend Email Verification OTP
- **Endpoint:** `POST /auth/email/send-otp` ([api_endpoints.dart#L13](lib/core/network/api_endpoints.dart#L13))
- **Auth Requirement:** Bearer Token required
- **Data Action:** Creates and emails a 6-digit verification OTP to the authenticated user's registered email.
- **UI Trigger & Shape Source:**
  - Intended for **Resend Code** (`ResendCodeTimer`) in `VerifyAccount` ([verify_account.dart#L152-L157](lib/features/auth/persention/view/verify_account.dart#L152-L157)) when `purpose == OtpPurpose.register`.
  - Currently defined in `ApiEndpoints.verifyRegisterOtp` (note misleading constant name `verifyRegisterOtp` pointing to `/auth/email/send-otp`), not yet implemented in `RemoteAuthDataSource`.

#### Request Body
Empty body (or optional `{"lang": "en" | "ar"}`). Identified via Bearer token.

```json
{
  "lang": "en"
}
```

#### Response Body (`200 OK`)
| Field | Type | Description |
|---|---|---|
| `success` | `boolean` | Operation status |
| `message` | `string` | Confirmation message |
| `data.expires_in_minutes` | `integer` | OTP TTL in minutes |

```json
{
  "success": true,
  "message": "Verification OTP sent to your email.",
  "data": {
    "expires_in_minutes": 10
  }
}
```

- **Error Cases Handled by UI:** `401` (unauthenticated), `422` (`{"message": "..."}`, e.g., already verified or no email), `429` (cooldown), `500`.
- **Ambiguities / Open Questions:**
  - `VerifyAccount.onResend` (`verify_account.dart#L154`) currently calls `forgotPassword` even during registration (`OtpPurpose.register`) instead of `POST /auth/email/send-otp`.

---

### 5. Verify Registration Email OTP
- **Endpoint:** `POST /auth/email/verify-otp` *(inferred from [AUTHENTICATION_API (3).md](AUTHENTICATION_API%20(3).md#L262) — missing from `ApiEndpoints`)*
- **Auth Requirement:** Bearer Token required (saved on `/auth/register`)
- **Data Action:** Verifies the 6-digit OTP and updates `email_verified_at` on the user record.
- **UI Trigger & Shape Source:**
  - Triggered when completing the 6-digit `Pinput` field in `VerifyAccount` ([verify_account.dart#L128](lib/features/auth/persention/view/verify_account.dart#L128)) with `purpose == OtpPurpose.register`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `otp` | `string` | Yes | 6-digit verification code |
| `lang` | `string` | No | `"en"` or `"ar"` |

```json
{
  "otp": "123456",
  "lang": "en"
}
```

#### Response Body (`200 OK`)
Flutter (`AuthCubit.verifyRegisterOtp`) ignores response body and checks only 2xx status before navigating to `kPassangerHome`.

```json
{
  "success": true,
  "message": "Email verified successfully.",
  "data": null
}
```

- **Error Cases Handled by UI:** `401`, `422` (`{"message": "..."}` for invalid/expired OTP), `429`, `500`.
- **Ambiguities / Open Questions:**
  - **Client bug:** `RemoteAuthDataSource.verifyRegisterOtp()` ([remoteDataSource.dart#L29-L31](lib/features/auth/data/data_sources/remoteDataSource.dart#L29-L31)) currently calls `POST /auth/verify-reset-otp` with **no body** instead of `POST /auth/email/verify-otp` with `{"otp": "..."}`.
  - Also, `VerifyAccount` navigates to `kPassangerHome` directly after registration OTP verification, assuming every self-registered user is `passenger` (`client`).

---

### 6. Forgot Password
- **Endpoint:** `POST /auth/forgot-password` ([api_endpoints.dart#L11](lib/core/network/api_endpoints.dart#L11))
- **Auth Requirement:** Public
- **Data Action:** Generates and emails a 6-digit password-reset OTP.
- **UI Trigger & Shape Source:**
  - Triggered by **Send Code** button in `Forgotpassword` ([forgotpassword.dart#L116-L118](lib/features/auth/persention/view/forgotpassword.dart#L116-L118)) and **Resend Code** in `VerifyAccount` ([verify_account.dart#L154-L156](lib/features/auth/persention/view/verify_account.dart#L154-L156)).
  - `RemoteAuthDataSource.forgotpassword` ([remoteDataSource.dart#L22](lib/features/auth/data/data_sources/remoteDataSource.dart#L22)) strictly reads `respons.data["message"]` as `String`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `email` | `string` | Yes | User's email address |

```json
{
  "email": "mafdysaad366@gmail.com"
}
```

#### Response Body (`200 OK`)
| Field | Type | Description |
|---|---|---|
| `success` | `boolean` | Operation status |
| `message` | `string` | **Required non-null** message read directly by `RemoteAuthDataSource.forgotpassword` |

```json
{
  "success": true,
  "message": "Password reset code sent to your email."
}
```

- **Error Cases Handled by UI:** `422` (`{"message": "..."}` e.g. email not found), `429`, `500`.
- **Ambiguities / Open Questions:**
  - `Forgotpassword` validates the field with `Validators.validateEmailOrPhone`, meaning a user can enter a phone number, yet the client always submits `{"email": "..."}`. Clarify whether `/auth/forgot-password` only supports email or also SMS/phone lookup via `"email"`/`"login"`.

---

### 7. Verify Reset Password OTP
- **Endpoint:** `POST /auth/verify-reset-otp` ([api_endpoints.dart#L12](lib/core/network/api_endpoints.dart#L12))
- **Auth Requirement:** Public
- **Data Action:** Reads/validates the password-reset OTP without consuming it.
- **UI Trigger & Shape Source:**
  - Triggered by `Pinput.onCompleted` in `VerifyAccount` ([verify_account.dart#L123-L127](lib/features/auth/persention/view/verify_account.dart#L123-L127)) when `purpose == OtpPurpose.resetPassword`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `email` | `string` | Yes | User's email address |
| `otp` | `string` | Yes | 6-digit OTP code |
| `lang` | `string` | No | `"en"` or `"ar"` (`l10n.lang`) |

```json
{
  "email": "mafdysaad366@gmail.com",
  "otp": "123456",
  "lang": "en"
}
```

#### Response Body (`200 OK`)
`RemoteAuthDataSource.verifyRessetOtp` ignores body and treats any 2xx response as valid (`VerifyOtpSuccess` → navigates to `Resetpassword`).

```json
{
  "success": true,
  "message": "OTP is valid."
}
```

- **Error Cases Handled by UI:** `422` (`{"message": "..."}` invalid/expired OTP), `429`, `500`.

---

### 8. Reset Password
- **Endpoint:** `POST /auth/reset-password` ([api_endpoints.dart#L14](lib/core/network/api_endpoints.dart#L14))
- **Auth Requirement:** Public
- **Data Action:** Updates user password using the verified OTP and invalidates old tokens.
- **UI Trigger & Shape Source:**
  - Intended for **Reset** button in `Resetpassword` ([resetPassword.dart#L115-L121](lib/features/auth/persention/view/resetPassword.dart#L115-L121)), which currently has an empty `onpressed: () {}`. `AuthState` already defines `ResetPasswordLoding` and `ResetPasswordSuccess`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `email` | `string` | Yes | User's email address |
| `otp` | `string` | Yes | 6-digit OTP verified in previous step |
| `password` | `string` | Yes | New password (8–14 chars, uppercase + lowercase + digit) |
| `password_confirmation` | `string` | Yes | Must match `password` |

```json
{
  "email": "mafdysaad366@gmail.com",
  "otp": "123456",
  "password": "NewPassword1",
  "password_confirmation": "NewPassword1"
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Password has been reset successfully."
}
```

- **Error Cases Handled by UI:** `422` (`{"message": "..."}` expired OTP / weak password), `429`, `500`.
- **Ambiguities / Open Questions:**
  - `VerifyAccount` navigates to `Approutes.kResetPassword` without passing `email` or `otp` in `state.extra` ([approutes.dart#L68-L71](lib/core/router/approutes.dart#L68-L71)). Flutter will need to forward `email` & `otp` (or store a reset token) before wiring `Resetpassword`.
  - Also `Resetpassword` currently uses `Validators.validInput(..., 'confirmpassword_singup')` which falls through to length validation instead of `'confirmPassword'` equality check.

---

### 9. Logout
- **Endpoint:** `POST /auth/logout` ([api_endpoints.dart#L7](lib/core/network/api_endpoints.dart#L7))
- **Auth Requirement:** Bearer Token required
- **Data Action:** Deletes/revokes the current Bearer token.
- **UI Trigger & Shape Source:**
  - Intended for `LogoutDialog.onConfirm` in `MyProfile` ([myprofile.dart#L68-L76](lib/features/passenger/profile/myprofile.dart#L68-L76)), which currently has TODO comments (`// Logout logic`, `// Clear token`) and navigates to `/Login` without calling the API.

#### Request Body
Empty body (token read from `Authorization` header).

```json
{}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Logged out successfully."
}
```

- **Error Cases Handled by UI:** `401`, `500`.
- **Ambiguities / Open Questions:**
  - In `MyProfile` ([myprofile.dart#L66](lib/features/passenger/profile/myprofile.dart#L66)), the menu item label reads `l10n.login` instead of `l10n.logout`.

---

### 10. Logout All Devices
- **Endpoint:** `POST /auth/logout-all` ([api_endpoints.dart#L10](lib/core/network/api_endpoints.dart#L10))
- **Auth Requirement:** Bearer Token required
- **Data Action:** Revokes all active Bearer tokens for the authenticated user across all devices.
- **UI Trigger & Shape Source:** Defined in `ApiEndpoints.logoutAll`, no UI trigger currently exists in `MyProfile` or Settings.

#### Request Body
```json
{}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Logged out from all devices."
}
```

- **Error Cases Handled by UI:** `401`, `500`.

---

## Feature: Search

### 11. List Active Cities
- **Endpoint:** `GET /v1/cities` ([api_endpoints.dart#L18](lib/core/network/api_endpoints.dart#L18))
- **Auth Requirement:** Public (Bearer sent if logged in)
- **Data Action:** Reads active departure/arrival cities and stations.
- **UI Trigger & Shape Source:**
  - Triggered automatically on `ShellRoute` init ([approutes.dart#L118](lib/core/router/approutes.dart#L118)) → `BookingCubit.featchCitesCubit` → `RemoteBookingDataSourc.getCitiesList` ([remoteDataSource.dart#L11-L15](lib/features/passenger/booking/data/data_sources/remoteDataSource.dart#L11-L15)).
  - Strictly reads `respons.data['data']['cities']` and parses each element into `CitieModel` ([citie_model.dart](lib/features/passenger/booking/data/models/citie_model.dart)), consumed by `BookingCitiesSelector` ([BookingCitiesSelector.dart](lib/features/passenger/booking/persention/view/homepage/widgets/BookingCitiesSelector.dart)).

#### Request Query Parameters
None.

```json
{}
```

#### Response Body (`200 OK`)
| Field | Type | Description |
|---|---|---|
| `success` | `boolean` | Operation status |
| `message` | `string` | Status message |
| `data.cities` | `array<CitieModel>` | **Required wrapper key** `data.cities` |
| `data.cities[].id` | `integer` | City ID |
| `data.cities[].name` | `string` | City name displayed in `BookingCitiesSelector` |
| `data.cities[].code` | `string` | Short station/city code (e.g. `"CAI"`) |
| `data.cities[].station_name` | `string` | Bus station name |
| `data.cities[].is_active` | `boolean` | Active flag |

```json
{
  "success": true,
  "message": "Cities fetched successfully.",
  "data": {
    "cities": [
      {
        "id": 1,
        "name": "Cairo",
        "code": "CAI",
        "station_name": "Ramses Station",
        "is_active": true
      },
      {
        "id": 2,
        "name": "Assiut",
        "code": "ATZ",
        "station_name": "Assiut Central Station",
        "is_active": true
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `BookingState.cities.failure(message)` (`BookingCitiesSelector` currently shows loading spinner or `'No cities available'` if `data` is empty; does not display `citeState.error`).
- **Ambiguities / Open Questions:**
  - `BookingCitiesSelector` currently displays only `city.name` and passes `cityNames.first` as the initial `selectedItem` for both dropdowns, while `Reservationcard` ([reservationCard.dart#L190-L191](lib/features/passenger/booking/persention/view/homepage/widgets/reservationCard.dart#L190-L191)) hardcodes `"from_city_id": 1` and `"to_city_id": 2` instead of mapping selected names back to `CitieModel.id`.

---

### 12. Get Available Booking Dates
- **Endpoint:** `GET /v1/booking-dates` ([api_endpoints.dart#L19](lib/core/network/api_endpoints.dart#L19))
- **Auth Requirement:** Public
- **Data Action:** Reads available travel dates within the booking window (optionally filtered by route).
- **UI Trigger & Shape Source:**
  - `ApiEndpoints.bookinDates` is defined in `api_endpoints.dart`, not yet wired.
  - UI widgets needing this data: `BookingDateField` ([BookingDateField.dart#L36-L37](lib/core/widgets/BookingDateField.dart#L36-L37), currently hardcodes `Today` to `Today + 2 days`) and `HorizontalCalendar` ([horizontalCalendar.dart#L33-L45](lib/features/passenger/reservation/widgets/horizontalCalendar.dart#L33-L45), shows 30 days with 3 selectable).

#### Request Query Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `from_city_id` | `integer` | No | Filter dates having trips from this city |
| `to_city_id` | `integer` | No | Filter dates having trips to this city |

```json
{
  "query": {
    "from_city_id": 1,
    "to_city_id": 2
  }
}
```

#### Response Body (`200 OK`)
*(No Dart model exists in Flutter yet; shape below aligns with `HorizontalCalendar` & [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L81-L99).)*

| Field | Type | Description |
|---|---|---|
| `success` | `boolean` | Operation status |
| `message` | `string` | Status message |
| `data.dates` | `array<object>` | List of bookable dates |
| `data.dates[].date` | `string (Y-m-d)` | ISO date |
| `data.dates[].label` | `string` | e.g. `"Today"`, `"Tomorrow"` |
| `data.dates[].day_name` | `string` | Weekday label |
| `data.dates[].day_number` | `string` | Day of month |
| `data.dates[].month_name` | `string` | Month name |
| `data.dates[].trips_count` | `integer` | Number of available trips |
| `data.window_days` | `integer` | Booking window length (e.g. `3`) |

```json
{
  "success": true,
  "message": "Available booking dates.",
  "data": {
    "dates": [
      {
        "date": "2026-12-12",
        "label": "Today",
        "day_name": "Sat",
        "day_number": "12",
        "month_name": "December",
        "trips_count": 3
      }
    ],
    "window_days": 3
  }
}
```

- **Error Cases Handled by UI:** `422` (`{"message": "..."}` when `from_city_id == to_city_id` or city not found), `500`.
- **Ambiguities / Open Questions:**
  - Flutter has no model or Cubit call for `/v1/booking-dates` yet. Also `HorizontalCalendar.onDateSelected` in `Reservationpage` ([reservationpage.dart#L70-L72](lib/features/passenger/reservation/reservationpage.dart#L70-L72)) is empty; tapping a date in `HorizontalCalendar` is intended to re-query `/v1/trips/search` or filter results.

---

### 13. Search Trips
- **Endpoint:** `GET /v1/trips/search` ([api_endpoints.dart#L20](lib/core/network/api_endpoints.dart#L20))
- **Auth Requirement:** Public
- **Data Action:** Searches available outbound (and optional return) bus trips for a route and date(s).
- **UI Trigger & Shape Source:**
  - Triggered by **Search Ticket** button in `Reservationcard` ([reservationCard.dart#L189-L197](lib/features/passenger/booking/persention/view/homepage/widgets/reservationCard.dart#L189-L197)) → `BookingCubit.featchTripsCubit` → `RemoteBookingDataSourc.searchTrips` ([remoteDataSource.dart#L17-L21](lib/features/passenger/booking/data/data_sources/remoteDataSource.dart#L17-L21)).
  - Strictly reads `respons.data['data']` into `SearchTripsModel` ([search_trips_model.dart](lib/features/passenger/booking/data/models/search_trips_model/search_trips_model.dart)), where each item in `outbound_trips` and `return_trips` is parsed by `TripModel` ([trip_model.dart](lib/features/passenger/booking/data/models/trip_model/trip_model.dart)).
  - Rendered by `Slectedticketcard` ([slectedTicketcard.dart](lib/features/passenger/reservation/widgets/slectedTicketcard.dart)), `Reservationpage` ([reservationpage.dart](lib/features/passenger/reservation/reservationpage.dart)), and `TicketCard` ([TicketCard.dart](lib/features/passenger/ticket/widgets/TicketCard.dart)).

#### Request Query Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `from_city_id` | `integer` | Yes | Origin city ID |
| `to_city_id` | `integer` | Yes | Destination city ID (`!= from_city_id`) |
| `date` | `string (yyyy-MM-dd)` | Yes | Outbound travel date |
| `trip_type` | `string` | Yes | `"round_trip"` or `"one_way"` |
| `return_date` | `string (yyyy-MM-dd) \| null` | If `round_trip` | Return travel date (`>= date`). Sent as `null` by Flutter when `one_way`. |

```json
{
  "query": {
    "from_city_id": 1,
    "to_city_id": 2,
    "date": "2026-12-12",
    "trip_type": "round_trip",
    "return_date": "2026-12-13"
  }
}
```

#### Response Body (`200 OK`)
| Field | Type | Description |
|---|---|---|
| `success` | `boolean` | Operation status |
| `message` | `string` | Status message |
| `data.trip_type` | `string` | `"one_way"` or `"round_trip"` |
| `data.date` | `string` | Outbound date (`yyyy-MM-dd`) |
| `data.return_date` | `string \| null` | Return date or `null` |
| `data.from_city` | `FromCity` (`id, name, code, station_name, is_active`) | Used in `Slectedticketcard` (`code`, `name`) |
| `data.to_city` | `ToCity` (`id, name, code, station_name, is_active`) | Used in `Slectedticketcard` (`code`, `name`) |
| `data.has_outbound` | `boolean` | Whether outbound trips exist |
| `data.has_return` | `boolean` | Whether return trips exist |
| `data.outbound_trips` | `array<TripModel>` | Outbound trip list (default `[]`) |
| `data.return_trips` | `array<TripModel>` | Return trip list (default `[]`) |
| `data.*_trips[].id` | `integer` | Trip ID (passed to `/v1/trips/{tripId}/seats`) |
| `data.*_trips[].trip_code` | `string` | Shown in `TicketCard` header |
| `data.*_trips[].bus` | `BusModel` | `id, name, company_name, seat_class, plate_number, total_seats, columns_layout` |
| `data.*_trips[].from_city` | `TripCityModel` | `id, name, code, station_name, is_active` |
| `data.*_trips[].to_city` | `TripCityModel` | `id, name, code, station_name, is_active` |
| `data.*_trips[].departure_date` | `string` | ISO date |
| `data.*_trips[].departure_time` | `string` | Formatted departure time (e.g. `"10:00 AM"`) |
| `data.*_trips[].departure_date_formatted` | `string` | Display date string |
| `data.*_trips[].arrival_time` | `string` | Formatted arrival time |
| `data.*_trips[].arrival_date_formatted` | `string` | Display arrival date |
| `data.*_trips[].duration_minutes` | `integer` | Duration in minutes |
| `data.*_trips[].duration_formatted` | `string` | Shown in `TicketCard` (`"3h 00m"`) |
| `data.*_trips[].price` | `number (int \| float)` | Ticket price (shown in `TicketCard`) |
| `data.*_trips[].round_trip_discount` | `number (int \| float)` | Discount amount/percent |
| `data.*_trips[].available_seats` | `integer` | Remaining seats |
| `data.*_trips[].booked_seats_count` | `integer` | Booked seats count |
| `data.*_trips[].status` | `string` | Trip status |
| `data.*_trips[].status_label` | `string` | Display status |

```json
{
  "success": true,
  "message": "Trips found.",
  "data": {
    "trip_type": "round_trip",
    "date": "2026-12-12",
    "return_date": "2026-12-13",
    "from_city": {
      "id": 1,
      "name": "Cairo",
      "code": "CAI",
      "station_name": "Ramses Station",
      "is_active": true
    },
    "to_city": {
      "id": 2,
      "name": "Assiut",
      "code": "ATZ",
      "station_name": "Assiut Central Station",
      "is_active": true
    },
    "has_outbound": true,
    "has_return": true,
    "outbound_trips": [
      {
        "id": 12,
        "trip_code": "TRP-20261212-01",
        "from_city": {
          "id": 1,
          "name": "Cairo",
          "code": "CAI",
          "station_name": "Ramses Station",
          "is_active": true
        },
        "to_city": {
          "id": 2,
          "name": "Assiut",
          "code": "ATZ",
          "station_name": "Assiut Central Station",
          "is_active": true
        },
        "bus": {
          "id": 3,
          "name": "Barq VIP 01",
          "company_name": "Barq Transport",
          "seat_class": "VIP",
          "plate_number": "ABC-123",
          "total_seats": 29,
          "columns_layout": "2+2"
        },
        "departure_date": "2026-12-12",
        "departure_time": "10:00 AM",
        "departure_date_formatted": "Sat, 12 Dec 2026",
        "arrival_time": "03:00 PM",
        "arrival_date_formatted": "Sat, 12 Dec 2026",
        "duration_minutes": 300,
        "duration_formatted": "5h 00m",
        "price": 180,
        "round_trip_discount": 20,
        "available_seats": 18,
        "booked_seats_count": 11,
        "status": "scheduled",
        "status_label": "Scheduled"
      }
    ],
    "return_trips": []
  }
}
```

- **Error Cases Handled by UI:** `Homepage` listens to `state.trips.status == RequestStatus.failure` and displays a SnackBar (`422` `{"message": "..."}`, `400`, `500`, network errors).
- **Ambiguities / Open Questions:**
  - `Reservationcard` sends `"return_date": null` as a query parameter on `one_way` searches; backend must treat `null` / empty `return_date` as omitted when `trip_type=one_way`.
  - Unused models `OutboundTrip` ([outbound_trip.dart](lib/features/passenger/booking/data/models/search_trips_model/outbound_trip.dart)) and `ReturnTrip` ([return_trip.dart](lib/features/passenger/booking/data/models/search_trips_model/return_trip.dart)) type `price` as `int?` and include `departure_at`, `arrival_at`, `stops`, whereas `TripModel` (actually used) types `price` as `num?`. Ensure `price` is numeric consistently.

---

### 14. List Bus Routes / Search Bus Info *(Proposed)*
- **Endpoint:** `GET /v1/routes` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Public
- **Data Action:** Reads available bus lines/routes and stops for passenger lookup.
- **UI Trigger & Shape Source:**
  - `RoutesList` ([routes_list.dart](lib/core/widgets/routes_list.dart), shows hardcoded route cards e.g. `'خط القصر العيني أسيوط'`), `Businfoitem` ([businfoitem.dart](lib/features/passenger/busIfo/widgets/businfoitem.dart)), `Searchforbus` ([searchforbus.dart](lib/features/passenger/busIfo/widgets/searchforbus.dart)), and `Googlemapview` ([googleMapView.dart](lib/features/passenger/busIfo/googleMapView.dart)).
  - Currently `Googlemapview` calls Google Places Autocomplete & Google Routes v2 directly using a client-side API key (`Googlemapplacesservices` in [googleMapPlacesServices.dart](lib/features/passenger/busIfo/utils/google_mapp_places_services/googleMapPlacesServices.dart)) rather than a backend endpoint.

#### Request Query Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `search` | `string` | No | Filter by route name, code, or bus number |

```json
{
  "query": {
    "search": "Assiut"
  }
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Routes fetched successfully.",
  "data": {
    "routes": [
      {
        "id": 1,
        "name": "Qasr El Ainy - Assiut",
        "code": "104",
        "image_url": "https://favored-lightpink-curlew-28.hostingersite.com/storage/routes/104.png",
        "stops_count": 7,
        "active_buses_count": 2
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `400`, `500` (no error handling implemented yet in `BusInfo`).
- **Ambiguities / Open Questions:**
  - Confirm whether `BusInfo` (`Googlemapview`) should fetch fixed company bus routes and live bus GPS from the backend, or remain a Google Maps destination-routing screen.

---

## Feature: Booking

### 15. Create Booking
- **Endpoint:** `POST /bookings/create` ([api_endpoints.dart#L28](lib/core/network/api_endpoints.dart#L28)) — *Note: [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L186) specifies `POST /v1/client/bookings`*
- **Auth Requirement:** Bearer Token (`role: client`)
- **Data Action:** Creates a passenger booking (one-way or round-trip), locks selected seats, and generates ticket(s).
- **UI Trigger & Shape Source:**
  - Triggered by **Pay** button in `PassanegerDetiails` ([passaneger_detiails.dart#L51-L59](lib/features/passenger/reservation/passaneger_detiails.dart#L51-L59)) after seat selection in `SlecetYourSeat` ([slecet_your_seat.dart](lib/features/passenger/reservation/slecet_your_seat.dart)), viewing `ContactInfor` ([contact_infor.dart](lib/features/passenger/reservation/widgets/contact_infor.dart)), `PaymentDetials` ([payment_detials.dart](lib/features/passenger/reservation/widgets/payment_detials.dart)), and `PaymentMethodDropdown` ([payment_method.dart](lib/features/passenger/reservation/widgets/payment_method.dart)).
  - Currently `onpressed` navigates directly to `kTicetdatiels` without calling an API.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `trip_type` | `string` | Yes | `"one_way"` or `"round_trip"` |
| `outbound_trip_id` | `integer` | Yes | Selected outbound `TripModel.id` |
| `outbound_seats` | `array<string>` | Yes | Selected seat numbers from `BusSeatSelector` (e.g. `["A1", "A2"]`) |
| `outbound_stop_id` | `integer` | No | Optional boarding stop ID |
| `return_trip_id` | `integer` | If `round_trip` | Selected return `TripModel.id` |
| `return_seats` | `array<string>` | If `round_trip` | Selected return seat numbers |
| `return_stop_id` | `integer` | No | Optional return boarding stop ID |
| `passenger_name` | `string` | No | Passenger name (defaults to authenticated user) |
| `passenger_phone` | `string` | No | Passenger phone (`ContactInfor`) |
| `passenger_email` | `string` | No | Passenger email (`ContactInfor`) |
| `payment_method` | `string` | Ambiguous | From `PaymentMethod`: `"vodafone"` \| `"orange"` \| `"instapay"` (or cash/hold) |

```json
{
  "trip_type": "one_way",
  "outbound_trip_id": 12,
  "outbound_seats": ["B3", "B4"],
  "passenger_name": "Mafdy Saad",
  "passenger_phone": "01022102989",
  "passenger_email": "mafdysaad366@gmail.com",
  "payment_method": "vodafone"
}
```

#### Response Body (`201 Created`)
```json
{
  "success": true,
  "message": "Booking created successfully.",
  "data": {
    "booking": {
      "id": 45,
      "booking_reference": "BK-20261212-8492",
      "status": "pending_confirmation",
      "trip_type": "one_way",
      "subtotal": 360,
      "tax": 0,
      "discount": 0,
      "total_amount": 360,
      "currency": "EGP",
      "payment_method": "vodafone",
      "expires_at": "2026-12-12T15:03:00.000000Z",
      "tickets": [
        {
          "id": 101,
          "ticket_number": "TKT-482910",
          "seat_no": "B3",
          "passenger_name": "Mafdy Saad",
          "status": "pending_confirmation",
          "qr_token": "8f3c9d...64_char_token",
          "trip": {
            "id": 12,
            "trip_code": "TRP-20261212-01"
          }
        }
      ]
    }
  }
}
```

- **Error Cases Handled by UI:** `401` (unauthenticated), `409` (`SEAT_TAKEN` — seat booked concurrently; should return updated `SeatsMapModel` format), `422` (`{"message": "..."}` validation error), `500`.
- **Ambiguities / Open Questions:**
  1. **Endpoint path mismatch:** `ApiEndpoints.createBooking` is `/bookings/create`, while [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L186) defines `/v1/client/bookings`.
  2. **Round-trip selection flow incomplete in Flutter:** `Reservationpage` has Outbound/Return tabs, but `SlecetYourSeat` only takes one `TripModel` and doesn't forward selected seats to `PassanegerDetiails`.
  3. **Seat type (`SeatCatigo`):** [seat_catigo.dart](lib/features/passenger/reservation/widgets/seat_catigo.dart) defines unused `'S Chair (A)'`, `'S Chair (E)'`, `'S Chair (I)'` options; confirm if seat categories exist.
  4. **Hold vs. instant payment:** See Payments section (#36).

---

### 16. List My Bookings / Tickets
- **Endpoint:** `GET /bookings` ([api_endpoints.dart#L27](lib/core/network/api_endpoints.dart#L27)) — *Note: [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L243-L275) defines `GET /v1/client/tickets` and `GET /v1/client/bookings`*
- **Auth Requirement:** Bearer Token (`role: client`)
- **Data Action:** Reads the authenticated passenger's tickets/bookings grouped or filtered by status.
- **UI Trigger & Shape Source:**
  - `MyTeicet` ([myticet.dart](lib/features/passenger/ticket/myticet.dart)) with `CustomTicketTabs` ([customtickettabs.dart](lib/features/passenger/ticket/widgets/customtickettabs.dart)) having 3 tabs:
    - `0`: `ongoing`
    - `1`: `completed`
    - `2`: `cancelled`
  - Each item is wrapped in `TicketModel` ([ticketmodel.dart](lib/features/passenger/ticket/modles/ticketmodel.dart)) and rendered by `TicketCard` ([TicketCard.dart](lib/features/passenger/ticket/widgets/TicketCard.dart)), which expects `TripModel` fields (`bus.company_name`, `trip_code`, `price`, `from_city.name`, `from_city.station_name`, `to_city.name`, `to_city.station_name`, `departure_time`, `departure_date_formatted`, `arrival_time`, `arrival_date_formatted`, `duration_formatted`).

#### Request Query Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `status` | `string` | No | `"ongoing"` \| `"completed"` \| `"cancelled"` (or return all statuses) |

```json
{
  "query": {
    "status": "ongoing"
  }
}
```

#### Response Body (`200 OK`)
*(Shape below includes nested `trip` matching `TicketCard` / `TripModel` AND flat ticket metadata for `Ticetdatiels`.)*

```json
{
  "success": true,
  "message": "Bookings fetched successfully.",
  "data": {
    "tickets": [
      {
        "id": 101,
        "booking_reference": "BK-20261212-8492",
        "ticket_number": "TKT-482910",
        "status": "ongoing",
        "seat_number": "B3",
        "qr_token": "8f3c9d...64_char_token",
        "trip": {
          "id": 12,
          "trip_code": "TRP-20261212-01",
          "bus": {
            "id": 3,
            "name": "Barq VIP 01",
            "company_name": "Barq Transport",
            "seat_class": "VIP",
            "plate_number": "ABC-123",
            "total_seats": 29,
            "columns_layout": "2+2"
          },
          "from_city": {
            "id": 1,
            "name": "Cairo",
            "code": "CAI",
            "station_name": "Ramses Station",
            "is_active": true
          },
          "to_city": {
            "id": 2,
            "name": "Assiut",
            "code": "ATZ",
            "station_name": "Assiut Central Station",
            "is_active": true
          },
          "departure_date": "2026-12-12",
          "departure_time": "10:00 AM",
          "departure_date_formatted": "Sat, 12 Dec 2026",
          "arrival_time": "03:00 PM",
          "arrival_date_formatted": "Sat, 12 Dec 2026",
          "duration_minutes": 300,
          "duration_formatted": "5h 00m",
          "price": 180,
          "round_trip_discount": 20,
          "available_seats": 17,
          "booked_seats_count": 12,
          "status": "scheduled",
          "status_label": "Scheduled"
        }
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `401`, `500` (empty state renders `'No Tickets Found'`).
- **Ambiguities / Open Questions:**
  - **Path & Model conflict:** `ApiEndpoints.bookings` is `/bookings`, while [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md) uses `/v1/client/tickets` (flat object) and `/v1/client/bookings`. Meanwhile `TicketCard` in Flutter strictly reads nested `TripModel` properties (`ticket.bus?.companyName`, `ticket.fromCity?.stationName`, etc.) and `TicketModel` ([ticketmodel.dart](lib/features/passenger/ticket/modles/ticketmodel.dart)) only holds `TripModel`. Backend and Flutter must align on nested `trip` vs flat fields and exact status enum (`ongoing`/`completed`/`cancelled` vs `pending_confirmation`/`confirmed`/`expired`/`cancelled`).

---

### 17. Get Ticket / Booking Details
- **Endpoint:** `GET /bookings/{bookingReference}` *(or `/v1/client/bookings/{bookingReference}`)*
- **Auth Requirement:** Bearer Token (`role: client`)
- **Data Action:** Reads full details of a booking/ticket including passenger list, contact details, and QR payload.
- **UI Trigger & Shape Source:**
  - Triggered by tapping a ticket in `MyTeicet` ([myticet.dart#L95-L103](lib/features/passenger/ticket/myticet.dart#L95-L103)) or completing booking in `PassanegerDetiails` → navigates to `Ticetdatiels` ([ticetdatiels.dart](lib/features/passenger/ticket/widgets/ticetdatiels.dart)) containing `TicketCard`, passenger rows (`Passenger 01`, `Passenger 02` with name + label/seat), contact rows (`email`, `phone`), and `TestQrPage` ([test_qr_page.dart](lib/core/widgets/test_qr_page.dart)).

#### Request Path Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `bookingReference` | `string` (or `int` ID) | Yes | Booking ID or reference code |

```json
{
  "path": {
    "bookingReference": "BK-20261212-8492"
  }
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Booking details fetched successfully.",
  "data": {
    "booking": {
      "id": 45,
      "booking_reference": "BK-20261212-8492",
      "status": "confirmed",
      "trip": {
        "id": 12,
        "trip_code": "TRP-20261212-01",
        "bus": {
          "id": 3,
          "name": "Barq VIP 01",
          "company_name": "Barq Transport",
          "seat_class": "VIP",
          "plate_number": "ABC-123",
          "total_seats": 29,
          "columns_layout": "2+2"
        },
        "from_city": {
          "id": 1,
          "name": "Cairo",
          "code": "CAI",
          "station_name": "Ramses Station",
          "is_active": true
        },
        "to_city": {
          "id": 2,
          "name": "Assiut",
          "code": "ATZ",
          "station_name": "Assiut Central Station",
          "is_active": true
        },
        "departure_date": "2026-12-12",
        "departure_time": "10:00 AM",
        "departure_date_formatted": "Sat, 12 Dec 2026",
        "arrival_time": "03:00 PM",
        "arrival_date_formatted": "Sat, 12 Dec 2026",
        "duration_minutes": 300,
        "duration_formatted": "5h 00m",
        "price": 180,
        "round_trip_discount": 20,
        "available_seats": 17,
        "booked_seats_count": 12,
        "status": "scheduled",
        "status_label": "Scheduled"
      },
      "passengers": [
        {
          "label": "Passenger 01",
          "name": "Mafdy Saad",
          "seat_number": "B3",
          "passenger_type": "adult"
        }
      ],
      "contact": {
        "email": "mafdysaad366@gmail.com",
        "phone": "+201022102989"
      },
      "qr_payload": {
        "bookingId": "BK-20261212-8492",
        "passengerName": "Mafdy Saad",
        "tripId": "TRP-20261212-01",
        "seatNumber": "B3",
        "status": "confirmed",
        "qr_token": "8f3c9d...64_char_token"
      }
    }
  }
}
```

- **Error Cases Handled by UI:** `401`, `403`, `404`, `500`.
- **Ambiguities / Open Questions:**
  - `TestQrPage` ([test_qr_page.dart#L8-L16](lib/core/widgets/test_qr_page.dart#L8-L16)) encodes a JSON string (`bookingId`, `passengerName`, `tripId`, `seatNumber`, `status`), whereas [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L343-L350) expects a 64-char `qr_token` string (or `ticket_number`) when scanned by the supervisor. Align on exact QR format.

---

### 18. Cancel Booking *(Proposed)*
- **Endpoint:** `POST /bookings/{bookingReference}/cancel` *(or `/v1/client/bookings/{bookingReference}/cancel` per [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L281))*
- **Auth Requirement:** Bearer Token (`role: client`)
- **Data Action:** Cancels a booking (or return leg only) and frees locked seats.
- **UI Trigger & Shape Source:**
  - Implied by the `Cancelled` tab in `MyTeicet` ([myticet.dart#L34](lib/features/passenger/ticket/myticet.dart#L34)); no Cancel button exists in `Ticetdatiels` yet.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `reason` | `string` | No | Cancellation reason |
| `leg` | `string` | No | `"all"` (default), `"outbound"`, or `"return"` |

```json
{
  "reason": "Change of travel plans",
  "leg": "all"
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Booking cancelled successfully.",
  "data": {
    "booking_reference": "BK-20261212-8492",
    "status": "cancelled"
  }
}
```

- **Error Cases Handled by UI:** `401`, `422` (`{"message": "..."}` e.g. already cancelled, expired, trip departed, already boarded), `500`.

---

## Feature: Trips

### 19. Get Hot News / Advertisements *(Proposed)*
- **Endpoint:** `GET /v1/ads` *(not yet in `ApiEndpoints`)*
- **Auth Requirement:** Public
- **Data Action:** Reads active promotional banners / hot news for the passenger home carousel.
- **UI Trigger & Shape Source:**
  - `BookingState.advertisements` (`RequestState<List<AdModel>>` in [booking_cubit_state.dart#L5,63](lib/features/passenger/booking/persention/view_model/cubit/booking_cubit/booking_cubit_state.dart#L5)) and `Advertisements` ([advertisements.dart](lib/features/passenger/booking/persention/view/homepage/widgets/advertisements.dart)) rendering `CustomNewsCard` ([custom_News_card.dart](lib/core/widgets/custom_News_card.dart)), which expects `image`, `title`, `author`, `date` (and auto-advances every 5s via `AdsCubit`).
  - `Homepage` ([homepage.dart#L70-L80](lib/features/passenger/booking/persention/view/homepage/homepage.dart#L70-L80)) also shows a `"See All"` label (currently non-interactive `Text`).

#### Request Query Parameters
None.

```json
{}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Ads fetched successfully.",
  "data": {
    "ads": [
      {
        "id": 1,
        "title": "Your Next Journey Starts Here!",
        "description": "Book your bus ticket with ease and enjoy a comfortable journey.",
        "author": "Barq Bus",
        "date": "21 Aug, 2025",
        "image_url": "https://favored-lightpink-curlew-28.hostingersite.com/storage/ads/banner.jpg",
        "duration_seconds": 5,
        "sort_order": 1,
        "is_active": true
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `500` (currently `AdModel` is an empty class and `Advertisements` uses static assets).
- **Ambiguities / Open Questions:**
  - `CustomNewsCard` expects `author` and `date` strings, whereas [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L162-L173) specifies `title`, `description`, `image_url`, `duration_seconds`, `sort_order`, `is_active` without `author` or `date`. Confirm which fields are needed.

---

### 20. Get Trip Seat Map
- **Endpoint:** `GET /v1/trips/{tripId}/seats` ([remoteDataSource.dart#L24](lib/features/passenger/booking/data/data_sources/remoteDataSource.dart#L24))
- **Auth Requirement:** Public
- **Data Action:** Reads bus seat layout and current booked/available seat statuses for a trip.
- **UI Trigger & Shape Source:**
  - Triggered on tapping a `TicketCard` in `Reservationpage` ([reservationpage.dart#L144](lib/features/passenger/reservation/reservationpage.dart#L144)) → `BookingCubit.featchseatsMapCubit(trip.id!)` → `RemoteBookingDataSourc.seatsMap`.
  - Strictly reads `respons.data['data']` into `SeatsMapModel` ([seats_map_model.dart](lib/features/passenger/booking/data/models/seats_map_model/seats_map_model.dart)), `Grid` ([grid.dart](lib/features/passenger/booking/data/models/seats_map_model/grid.dart)), and `SeatModel` ([seatemodel.dart](lib/features/passenger/booking/data/models/seats_map_model/seatemodel.dart)).
  - Rendered by `SlecetYourSeat` ([slecet_your_seat.dart](lib/features/passenger/reservation/slecet_your_seat.dart)) and `BusSeatSelector` ([bus_seat_selector.dart](lib/features/passenger/reservation/widgets/bus_seat_selector.dart)).

#### Request Path Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `tripId` | `integer` | Yes | `TripModel.id` |

```json
{
  "path": {
    "tripId": 12
  }
}
```

#### Response Body (`200 OK`)
| Field | Type | Description |
|---|---|---|
| `success` | `boolean` | Operation status |
| `message` | `string` | Status message |
| `data.trip_id` | `integer` | Trip ID |
| `data.trip_code` | `string` | Trip code |
| `data.bus_name` | `string` | Bus name |
| `data.columns_layout` | `string` | e.g. `"2+2"` |
| `data.total_seats` | `integer` | Total seats |
| `data.booked_count` | `integer` | Booked seats count |
| `data.available_count` | `integer` | Available seats count |
| `data.booked_seats` | `array<SeatModel>` | **Array of `{seat_no, status}` objects** (see ambiguity below!) |
| `data.grid` | `array<Grid>` | **Required non-null** rows |
| `data.grid[].row_label` | `string` | Row identifier (e.g. `"1"`) |
| `data.grid[].left` | `array<SeatModel>` | Left-side seats (`{seat_no, status}`) |
| `data.grid[].right` | `array<SeatModel>` | Right-side seats (`{seat_no, status}`) |
| `SeatModel.seat_no` | `string` | Seat label (e.g. `"A1"`) |
| `SeatModel.status` | `string` | `"available"` or `"booked"` (`BusSeatSelector` checks `status?.toLowerCase() == 'booked'`) |

```json
{
  "success": true,
  "message": "Seats map fetched successfully.",
  "data": {
    "trip_id": 12,
    "trip_code": "TRP-20261212-01",
    "bus_name": "Barq VIP 01",
    "columns_layout": "2+2",
    "total_seats": 29,
    "booked_count": 2,
    "available_count": 27,
    "booked_seats": [
      { "seat_no": "1A", "status": "booked" },
      { "seat_no": "1B", "status": "booked" }
    ],
    "grid": [
      {
        "row_label": "1",
        "left": [
          { "seat_no": "1A", "status": "booked" },
          { "seat_no": "1B", "status": "booked" }
        ],
        "right": [
          { "seat_no": "1C", "status": "available" },
          { "seat_no": "1D", "status": "available" }
        ]
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `SlecetYourSeat` renders `state.seatMap.error.toString()` on `RequestStatus.failure` (`404`, `500`, network errors).
- **Ambiguities / Open Questions:**
  1. **`booked_seats` schema conflict:** `SeatsMapModel.fromJson` ([seats_map_model.dart#L36-L38](lib/features/passenger/booking/data/models/seats_map_model/seats_map_model.dart#L36-L38)) parses `booked_seats` as `List<SeatModel>` (`{ "seat_no": "...", "status": "..." }`), whereas [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L234) shows `booked_seats: ["B3"]` (array of strings), which will crash `SeatsMapModel.fromJson`!
  2. **Hardcoded 7-row bus layout:** `BusSeatSelector` ([bus_seat_selector.dart#L186](lib/features/passenger/reservation/widgets/bus_seat_selector.dart#L186)) hardcodes `isLastRow: index == 6` (combining `left + right` into 5 seats on the 7th row) and expects `grid` to be non-null (`rows!.isEmpty`).
  3. **Status string:** `BusSeatSelector` only treats `'booked'` as unavailable; `'held'` or `'locked'` seats must be returned as `'booked'` (or Flutter updated).

---

### 21. List Assigned Trips (Driver / Supervisor)
- **Endpoint:** `GET /trips` ([api_endpoints.dart#L23](lib/core/network/api_endpoints.dart#L23)) — *Note: [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L330) uses `GET /v1/supervisor/trips`*
- **Auth Requirement:** Bearer Token (`role: driver` or `supervisor`)
- **Data Action:** Reads trips assigned to the authenticated driver or supervisor.
- **UI Trigger & Shape Source:**
  - `DriverHome` ([driver_home.dart](lib/features/driver/pages/driver_home.dart)) renders `TripCard` ([trip_card.dart](lib/features/driver/widgets/trip_card.dart)), which expects: `title` (e.g. `"Today"`, `"ONGOING"`), `time`, `route`, `ridersBoarded`, `totalRiders`, `currentStep`, `totalSteps`, `status`, `imageUrl`.
  - `Supervisorhome` ([supervisorHome.dart](lib/features/supervisor/supervisorHome.dart)) is currently a placeholder screen.

#### Request Query Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `date` | `string (yyyy-MM-dd)` | No | Filter trips by date |
| `status` | `string` | No | e.g. `"scheduled"`, `"ongoing"`, `"boarding"`, `"departed"`, `"arrived"` |

```json
{
  "query": {
    "date": "2026-12-12",
    "status": "scheduled"
  }
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Assigned trips fetched successfully.",
  "data": {
    "trips": [
      {
        "id": 12,
        "trip_code": "TRP-20261212-01",
        "title": "Today",
        "time": "10:00 - 11:15 AM",
        "route": "(104) Bukit Panjang - Bukit Gombak",
        "riders_boarded": 2,
        "total_riders": 14,
        "current_step": 2,
        "total_steps": 7,
        "status": "ONGOING",
        "image_url": null
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `401`, `403` (non-driver/supervisor role), `500`.
- **Ambiguities / Open Questions:**
  - `ApiEndpoints.trips` is `/trips`, whereas [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L330) specifies `/v1/supervisor/trips` and does not specify a separate `/v1/driver/trips` endpoint (while Flutter has distinct `UserRole.driver` → `DriverApp` and `UserRole.supervisor` → `Supervisorhome` routes).

---

### 22. Get Trip Details, Stops & Manifest (Driver / Supervisor)
- **Endpoint:** `GET /trips/details` *(or `GET /v1/trips/{tripId}/stops` / `GET /v1/supervisor/trips/{tripId}` — [api_endpoints.dart#L24](lib/core/network/api_endpoints.dart#L24))*
- **Auth Requirement:** Bearer Token (`role: driver` or `supervisor`)
- **Data Action:** Reads route title, distance/duration/riders stats, boarding code, ordered stops (`Stop` / `StopItemModel`), and passenger manifest.
- **UI Trigger & Shape Source:**
  - `TripDetailsPage` ([trip_details_page.dart](lib/features/driver/pages/trip_details_page.dart)):
    - `StatsRowWidget` ([status_row_widget.dart](lib/features/driver/widgets/status_row_widget.dart)): distance (`"41.04 km"`), duration (`"1h 15m"`), riders count (`"12 Riders"`).
    - `BoardingCodeBanner` ([boardingCodeBanner.dart](lib/features/driver/widgets/boardingCodeBanner.dart)): `code` (`"123"`).
    - `RouteStopsTimelineWidget` ([routeStopsTimelineWidget.dart](lib/features/driver/widgets/routeStopsTimelineWidget.dart)) & `StopItemModel` ([stopItemModel.dart](lib/features/driver/widgets/stopItemModel.dart)) + `Stop` ([stop.dart](lib/features/passenger/booking/data/models/search_trips_model/stop.dart)): expects exact snake_case keys `id`, `order_number`, `time_label`, `scheduled_at`, `title`, `riders_count`, `image_url`, `asset_image_path`, `is_next_stop`, `is_expanded_by_default`, `theme_variant` (`"teal"` \| `"rose"`), `arrived_at`, `has_no_riders`, `has_image`.

#### Request Path / Query Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `trip_id` | `integer` | Yes | Trip ID (path param `{tripId}` or query param) |

```json
{
  "query": {
    "trip_id": 12
  }
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Trip details fetched successfully.",
  "data": {
    "trip_id": 12,
    "trip_code": "TRP-20261212-01",
    "route_title": "(104) Bukit Panjang - Bukit Gombak",
    "distance_label": "41.04 km",
    "duration_label": "1h 15m",
    "riders_count": 12,
    "boarding_code": "123",
    "status": "scheduled",
    "stops": [
      {
        "id": "1",
        "order_number": 1,
        "time_label": "10:00 AM",
        "scheduled_at": "2026-12-12T10:00:00+02:00",
        "title": "Opp Pasir Ris Stn Exit A",
        "riders_count": 6,
        "image_url": "https://example.com/stop1.jpg",
        "asset_image_path": null,
        "is_next_stop": true,
        "is_expanded_by_default": true,
        "theme_variant": "teal",
        "arrived_at": null,
        "has_no_riders": false,
        "has_image": true
      },
      {
        "id": "2",
        "order_number": 2,
        "time_label": "10:15 AM",
        "scheduled_at": "2026-12-12T10:15:00+02:00",
        "title": "Senja Station",
        "riders_count": 0,
        "image_url": null,
        "asset_image_path": null,
        "is_next_stop": false,
        "is_expanded_by_default": false,
        "theme_variant": "rose",
        "arrived_at": null,
        "has_no_riders": true,
        "has_image": false
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `401`, `403`, `404`, `500`.
- **Ambiguities / Open Questions:**
  - `ApiEndpoints.tripDetails` is `/trips/details` (without `{tripId}`), whereas `Stop` model (`stop.dart`) sits inside `search_trips_model/` and matches [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L121)'s `/v1/trips/{trip_id}/stops`. Clarify final path and whether `manifest` (passenger list) is returned here for `Supervisorhome`.

---

### 23. Update Trip Status (Start / End Trip) *(Proposed)*
- **Endpoint:** `PATCH /v1/trips/{tripId}/status` *(or `/v1/supervisor/trips/{tripId}/status`)*
- **Auth Requirement:** Bearer Token (`role: driver` or `supervisor`)
- **Data Action:** Transitions trip lifecycle status (`scheduled` → `boarding` / `departed` → `arrived`).
- **UI Trigger & Shape Source:**
  - `TripSlideControllerWidget` ([slideActionPill.dart](lib/features/driver/widgets/slideActionPill.dart)) inside `TripDetailsPage`:
    - Slide right (`"Start Trip"`) invokes `onStartLiveLocation`.
    - Tap active pill (`"End Trip"`) invokes `onCompletedTap` / `onStopLiveLocation`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `status` | `string` | Yes | `"boarding"` \| `"departed"` \| `"arrived"` |

```json
{
  "status": "departed"
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Trip status updated.",
  "data": {
    "trip_id": 12,
    "status": "departed"
  }
}
```

- **Error Cases Handled by UI:** `401`, `403`, `422` (`{"message": "..."}` invalid transition), `500`.

---

### 24. Update Driver Live Location *(Proposed)*
- **Endpoint:** `POST /v1/trips/{tripId}/location` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Bearer Token (`role: driver`)
- **Data Action:** Updates the bus's real-time GPS coordinates while the trip is active.
- **UI Trigger & Shape Source:**
  - Triggered periodically while `TripSlideControllerWidget` ([slideActionPill.dart#L24-L25](lib/features/driver/widgets/slideActionPill.dart#L24-L25)) is in active trip mode (`onStartLiveLocation` → stop on `onStopLiveLocation`).

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `latitude` | `number (double)` | Yes | Current latitude |
| `longitude` | `number (double)` | Yes | Current longitude |
| `bearing` | `number (double)` | No | Heading in degrees (`0–360`) |
| `speed` | `number (double)` | No | Speed in m/s or km/h |
| `recorded_at` | `string (ISO-8601)` | No | Client GPS timestamp |

```json
{
  "latitude": 26.5591,
  "longitude": 31.6957,
  "bearing": 145.2,
  "speed": 62.5,
  "recorded_at": "2026-12-12T10:15:30Z"
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Location updated."
}
```

- **Error Cases Handled by UI:** `401`, `403`, `422` (`{"message": "..."}`), `500`.
- **Ambiguities / Open Questions:**
  - Confirm whether live tracking uses REST polling (`POST`/`GET`) or WebSockets/Firebase Realtime DB/Firestore.

---

### 25. Read Live Bus Location *(Proposed)*
- **Endpoint:** `GET /v1/trips/{tripId}/location` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Public or Bearer Token (`role: client`)
- **Data Action:** Reads the latest GPS position and bearing of the bus for an active trip.
- **UI Trigger & Shape Source:**
  - `BusInfo` / `Googlemapview` ([googleMapView.dart#L55-L58,L338-L355](lib/features/passenger/busIfo/googleMapView.dart#L338-L355)), which currently animates a `bus` marker (`LatLng`, `rotation` bearing) using a local timer.

#### Request Path Parameters
| Param | Type | Required | Description |
|---|---|---|---|
| `tripId` | `integer` | Yes | Active trip ID |

```json
{
  "path": {
    "tripId": 12
  }
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Bus location fetched.",
  "data": {
    "trip_id": 12,
    "latitude": 26.5591,
    "longitude": 31.6957,
    "bearing": 145.2,
    "updated_at": "2026-12-12T10:15:30Z"
  }
}
```

- **Error Cases Handled by UI:** `404` (trip not active), `500`.

---

### 26. Update Stop Status (Skip / Arrive / Next) *(Proposed)*
- **Endpoint:** `PATCH /v1/trips/{tripId}/stops/{stopId}` *(or `/v1/supervisor/trips/{tripId}/stops/{stopId}/arrive` & `/next`)*
- **Auth Requirement:** Bearer Token (`role: driver` or `supervisor`)
- **Data Action:** Marks a stop as skipped (when `has_no_riders == true`), arrived (`arrived_at`), or next stop (`is_next_stop`).
- **UI Trigger & Shape Source:**
  - `RouteStopsTimelineWidget` ([routeStopsTimelineWidget.dart#L7-L8,L272-L297](lib/features/driver/widgets/routeStopsTimelineWidget.dart#L272-L297)) exposes `onSkipStop` (renders **"Skip Stop"** button only when `stop.hasNoRiders == true`) and `onStopTap`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `action` | `string` | Yes | `"skip"` \| `"arrive"` \| `"set_next"` |

```json
{
  "action": "skip"
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Stop status updated.",
  "data": {
    "stop_id": "2",
    "arrived_at": null,
    "skipped": true,
    "is_next_stop": false
  }
}
```

- **Error Cases Handled by UI:** `401`, `403`, `422` (`{"message": "..."}` e.g. cannot skip stop with `riders_count > 0`), `500`.

---

### 27. Scan Ticket QR / Board Passenger *(Proposed)*
- **Endpoint:** `POST /v1/supervisor/tickets/scan` *(from [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L343) — no UI implemented in `Supervisorhome` yet)*
- **Auth Requirement:** Bearer Token (`role: supervisor`)
- **Data Action:** Validates a passenger ticket QR token and marks the passenger as boarded.
- **UI Trigger & Shape Source:**
  - `Supervisorhome` ([supervisorHome.dart](lib/features/supervisor/supervisorHome.dart)) is currently a stub (`Text('Driver home')`), routed to when `role == 'supervisor'`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `qr_token` | `string` | Conditional | QR token from passenger ticket (or `ticket_number`) |
| `ticket_number` | `string` | Conditional | Alternative human-readable ticket number |
| `trip_id` | `integer` | Yes | Active trip ID supervised by caller |

```json
{
  "qr_token": "8f3c9d...64_char_token",
  "trip_id": 12
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Passenger boarded successfully.",
  "data": {
    "ticket_number": "TKT-482910",
    "passenger_name": "Mafdy Saad",
    "seat_number": "B3",
    "boarding_status": "boarded"
  }
}
```

- **Error Cases Handled by UI:** `401`, `403`, `422` (`{"message": "..."}` invalid ticket, wrong trip, already boarded, cancelled), `500`.

---

## Feature: Profile

### 28. Get Current User Profile
- **Endpoint:** `GET /auth/me` ([api_endpoints.dart#L8](lib/core/network/api_endpoints.dart#L8))
- **Auth Requirement:** Bearer Token required
- **Data Action:** Reads the authenticated user's profile and verifies session validity.
- **UI Trigger & Shape Source:**
  - `Customappbar` ([customappbar.dart#L28](lib/features/passenger/booking/persention/view/homepage/widgets/customappbar.dart#L28)) displays user `name` (currently hardcoded `"Mafdy Saad"`).
  - `MyProfile` ([myprofile.dart#L33-L43](lib/features/passenger/profile/myprofile.dart#L33-L43)) displays `name`, `email`, and `CustomAvatar` ([custom_Avatar copy.dart](lib/features/passenger/profile/widgets/custom_Avatar%20copy.dart)).
  - `ContactInfor` ([contact_infor.dart](lib/features/passenger/reservation/widgets/contact_infor.dart)) displays `email` and `phone`.
  - `Splashbody` ([splashbody.dart](lib/features/passenger/splash/views/splashbody.dart)) currently ignores stored tokens and goes straight to `/Login`.
  - Expected user object shape: `User` ([login_model/user.dart](lib/features/auth/data/models/login_model/user.dart)).

#### Request Query Parameters
None.

```json
{}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Profile fetched successfully.",
  "data": {
    "user": {
      "id": 7,
      "name": "Mafdy Saad",
      "phone": "01022102989",
      "email": "mafdysaad366@gmail.com",
      "role": "client",
      "role_label": "Passenger",
      "national_id": null,
      "is_active": true,
      "email_verified_at": "2026-12-01T10:00:00.000000Z",
      "created_at": "2026-11-29T12:00:00.000000Z",
      "updated_at": "2026-12-01T10:00:00.000000Z"
    }
  }
}
```

- **Error Cases Handled by UI:** `401` (expired/invalid token → clear token and route to `kLogin`), `403`, `500`.
- **Ambiguities / Open Questions:**
  - `User` model (`login_model/user.dart`) has no `avatar` / `avatar_url` field yet, though `CustomAvatar` displays a user photo.

---

### 29. Update Profile *(Proposed)*
- **Endpoint:** `PUT /auth/profile` *(not yet in `ApiEndpoints`; referenced in [AUTHENTICATION_API (3).md](AUTHENTICATION_API%20(3).md#L217))*
- **Auth Requirement:** Bearer Token required
- **Data Action:** Updates user `name`, `phone`, `email` (and optionally `national_id` / `avatar`).
- **UI Trigger & Shape Source:**
  - Triggered by **My Account** item in `MyProfile` ([myprofile.dart#L44-L48](lib/features/passenger/profile/myprofile.dart#L44-L48)), currently `onTap: () {}`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `name` | `string` | Yes | Updated name |
| `phone` | `string` | Yes | Unique phone number |
| `email` | `string` | No | Unique email address |
| `national_id` | `string` | No | Optional national ID |

```json
{
  "name": "Mafdy Saad",
  "phone": "01022102989",
  "email": "mafdysaad366@gmail.com"
}
```

#### Response Body (`200 OK`)
Returns updated `User` matching `login_model/user.dart`.

```json
{
  "success": true,
  "message": "Profile updated successfully.",
  "data": {
    "user": {
      "id": 7,
      "name": "Mafdy Saad",
      "phone": "01022102989",
      "email": "mafdysaad366@gmail.com",
      "role": "client",
      "role_label": "Passenger",
      "national_id": null,
      "is_active": true,
      "email_verified_at": "2026-12-01T10:00:00.000000Z",
      "created_at": "2026-11-29T12:00:00.000000Z",
      "updated_at": "2026-12-12T14:00:00.000000Z"
    }
  }
}
```

- **Error Cases Handled by UI:** `401`, `422` (`{"message": "..."}` duplicate phone/email), `500`.

---

### 30. Change Password
- **Endpoint:** `PUT /auth/change-password` ([api_endpoints.dart#L9](lib/core/network/api_endpoints.dart#L9))
- **Auth Requirement:** Bearer Token required
- **Data Action:** Updates the authenticated user's password after verifying current password.
- **UI Trigger & Shape Source:**
  - Triggered by **Password Manager** item in `MyProfile` ([myprofile.dart#L49-L53](lib/features/passenger/profile/myprofile.dart#L49-L53)), currently `onTap: () {}`.

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `current_password` | `string` | Yes | Existing password |
| `password` | `string` | Yes | New password |
| `password_confirmation` | `string` | Yes | Must match `password` |

```json
{
  "current_password": "Password123",
  "password": "NewPassword456",
  "password_confirmation": "NewPassword456"
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Password changed successfully."
}
```

- **Error Cases Handled by UI:** `401`, `422` (`{"message": "..."}` wrong `current_password` or weak password), `500`.

---

### 31. List Notifications *(Proposed)*
- **Endpoint:** `GET /v1/notifications` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Bearer Token required
- **Data Action:** Reads user notifications and unread badge count.
- **UI Trigger & Shape Source:**
  - `NotificationIcon` ([notifiction_icon.dart](lib/features/passenger/booking/persention/view/homepage/widgets/notifiction_icon.dart)) in `Customappbar` ([customappbar.dart#L32-L37](lib/features/passenger/booking/persention/view/homepage/widgets/customappbar.dart#L32-L37), hardcoded `count: 2`).
  - `NotificationsScreen` ([notifiction_screen.dart](lib/features/passenger/booking/persention/view/homepage/notifiction_screen.dart)) & `AppNotification` ([notifictionModel.dart](lib/features/passenger/booking/persention/view/homepage/widgets/notifictionModel.dart)), expecting: `id` (`int`), `title` (`String`), `body` (`String`), `date` (`String`), `is_read` (`bool`, mapped to `isRead`).

#### Request Query Parameters
None (or optional pagination `page`).

```json
{}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Notifications fetched.",
  "data": {
    "unread_count": 2,
    "notifications": [
      {
        "id": 1,
        "title": "Bus arriving soon",
        "body": "Your bus is 1 km away from your stop.",
        "date": "12/11/2026",
        "is_read": false
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `401`, `500` (empty list renders `l10n.noNotifications`).

---

### 32. Mark Notification as Read *(Proposed)*
- **Endpoint:** `PATCH /v1/notifications/{notificationId}/read` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Bearer Token required
- **Data Action:** Updates `is_read = true` on a single notification.
- **UI Trigger & Shape Source:**
  - Tapping a notification card in `NotificationsScreen` ([notifiction_screen.dart#L31-L37,L73](lib/features/passenger/booking/persention/view/homepage/notifiction_screen.dart#L31-L37)).

#### Request Body
```json
{}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Notification marked as read.",
  "data": {
    "id": 1,
    "is_read": true,
    "unread_count": 1
  }
}
```

- **Error Cases Handled by UI:** `401`, `404`, `500`.

---

### 33. Mark All Notifications as Read *(Proposed)*
- **Endpoint:** `PATCH /v1/notifications/read-all` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Bearer Token required
- **Data Action:** Marks all notifications for the current user as read.
- **UI Trigger & Shape Source:**
  - **Mark all read** button in `NotificationsScreen` ([notifiction_screen.dart#L39-L47,L57-L60](lib/features/passenger/booking/persention/view/homepage/notifiction_screen.dart#L39-L47)).

#### Request Body
```json
{}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "All notifications marked as read.",
  "data": {
    "unread_count": 0
  }
}
```

- **Error Cases Handled by UI:** `401`, `500`.

---

### 34. Help Center / Settings *(Proposed / Ambiguous)*
- **Endpoint:** `GET /v1/help-center` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Public or Bearer Token
- **Data Action:** Reads FAQs and customer-support contact channels.
- **UI Trigger & Shape Source:**
  - **Help Center** and **Settings** items in `MyProfile` ([myprofile.dart#L54-L63](lib/features/passenger/profile/myprofile.dart#L54-L63)), both currently `onTap: () {}`.

#### Request Query Parameters
None.

```json
{}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Help center content fetched.",
  "data": {
    "support_phone": "+201000000000",
    "whatsapp": "+201000000000",
    "faqs": [
      {
        "id": 1,
        "question": "How do I cancel my ticket?",
        "answer": "Open My Tickets, select your booking, and tap Cancel."
      }
    ]
  }
}
```

- **Error Cases Handled by UI:** `500`.
- **Ambiguities / Open Questions:**
  - Clarify whether **Help Center** is static client text or backend-driven FAQs/support tickets, and whether **Settings** (language `ar`/`en`, push toggles) syncs with the backend.

---

## Feature: Payments

### 35. Calculate Fare / Payment Quote *(Proposed)*
- **Endpoint:** `POST /v1/payments/quote` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Bearer Token (`role: client`)
- **Data Action:** Reads/computes fare breakdown (`subtotal`, `tax`, `round_trip_discount`, `total`) for selected trips and seats before checkout.
- **UI Trigger & Shape Source:**
  - `PaymentDetials` ([payment_detials.dart](lib/features/passenger/reservation/widgets/payment_detials.dart)) inside `PassanegerDetiails` ([passaneger_detiails.dart#L46](lib/features/passenger/reservation/passaneger_detiails.dart#L46)), which displays `Subtotal` (`80 LE`), `Tax` (`10 LE`), and `Total` (`90 LE`).

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `trip_type` | `string` | Yes | `"one_way"` or `"round_trip"` |
| `outbound_trip_id` | `integer` | Yes | Outbound trip ID |
| `outbound_seats_count` | `integer` | Yes | Number of selected outbound seats |
| `return_trip_id` | `integer` | If `round_trip` | Return trip ID |
| `return_seats_count` | `integer` | If `round_trip` | Number of selected return seats |

```json
{
  "trip_type": "one_way",
  "outbound_trip_id": 12,
  "outbound_seats_count": 2
}
```

#### Response Body (`200 OK`)
| Field | Type | Description |
|---|---|---|
| `data.subtotal` | `number` | Base fare before tax/discount |
| `data.tax` | `number` | Tax / service fee |
| `data.discount` | `number` | Round-trip or promo discount |
| `data.total` | `number` | Final payable amount |
| `data.currency` | `string` | e.g. `"LE"` / `"EGP"` |

```json
{
  "success": true,
  "message": "Fare calculated.",
  "data": {
    "subtotal": 360,
    "tax": 10,
    "discount": 0,
    "total": 370,
    "currency": "EGP"
  }
}
```

- **Error Cases Handled by UI:** `422` (`{"message": "..."}`), `500`.
- **Ambiguities / Open Questions:**
  - `TripModel` includes `price` and `round_trip_discount` without a `tax` field, whereas `PaymentDetials` displays `Tax` (`10 LE`). Clarify whether tax is server-computed, a fixed fee, or omitted.

---

### 36. Initiate Payment *(Proposed / Ambiguous)*
- **Endpoint:** `POST /v1/payments/initiate` *(proposed — not in `ApiEndpoints`)*
- **Auth Requirement:** Bearer Token (`role: client`)
- **Data Action:** Initiates payment for a pending booking using the chosen wallet/method.
- **UI Trigger & Shape Source:**
  - `PaymentMethodDropdown` ([payment_method.dart](lib/features/passenger/reservation/widgets/payment_method.dart)) exposes `PaymentMethod` enum values:
    - `vodafone` (`"Vodafone Cash"`)
    - `orange` (`"Orange Cash"`)
    - `instapay` (`"InstaPay"`)
  - Triggered by **Pay** button in `PassanegerDetiails` ([passaneger_detiails.dart#L51-L59](lib/features/passenger/reservation/passaneger_detiails.dart#L51-L59)).

#### Request Body
| Field | Type | Required | Description |
|---|---|---|---|
| `booking_reference` | `string` | Yes | Reference from `Create Booking` |
| `payment_method` | `string` | Yes | `"vodafone"` \| `"orange"` \| `"instapay"` |
| `wallet_phone` | `string` | Conditional | Mobile wallet number (required by Vodafone/Orange Cash gateways; no input field exists in UI yet) |

```json
{
  "booking_reference": "BK-20261212-8492",
  "payment_method": "vodafone",
  "wallet_phone": "01022102989"
}
```

#### Response Body (`200 OK`)
```json
{
  "success": true,
  "message": "Payment initiated.",
  "data": {
    "payment_id": "PAY-99102",
    "status": "pending",
    "payment_url": "https://gateway.example.com/pay/PAY-99102",
    "expires_at": "2026-12-12T15:03:00.000000Z"
  }
}
```

- **Error Cases Handled by UI:** `401`, `422` (`{"message": "..."}` expired booking / invalid wallet), `502` / `500` (payment gateway failure).
- **Ambiguities / Open Questions (CRITICAL):**
  - **Product conflict with existing backend doc:** [BUS_BOOKING_API (2).md](BUS_BOOKING_API%20(2).md#L19-L21) explicitly states there is **no in-app payment gateway** (*"بدون بوابة دفع في التطبيق"*), and bookings are held as `pending_confirmation` until customer service confirms via phone/WhatsApp. However, the Flutter UI (`PassanegerDetiails`) has a `PaymentMethodDropdown` (`Vodafone Cash`, `Orange Cash`, `InstaPay`) and a `Pay` button. Product and backend teams must decide whether to implement gateway payment endpoints or remove/repurpose the Pay UI as a booking-hold confirmation.
  - There is also no UI input field for wallet phone number / InstaPay IPA, nor any payment callback/WebView/polling flow in Flutter.
