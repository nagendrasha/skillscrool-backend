# SkillScroll Backend API

> **Scroll Less. Learn More.**

SkillScroll is an Android-first short-video learning platform. This repository contains **Milestone 1: Backend Foundation** built with **Laravel 12**, **PostgreSQL**, and **Laravel Sanctum** using UUID primary keys and a versioned REST API (`v1`).

---

## Technology Stack

- **Framework:** Laravel 12 (`v12.x`, latest stable compatible with PHP 8.2)
- **Language:** PHP 8.2+
- **Database:** PostgreSQL 18 (verified locally; works with PostgreSQL 14+)
- **Object Storage:** Cloudflare R2 (S3-compatible via `league/flysystem-aws-s3-v3`)
- **Authentication:** Laravel Sanctum (token-based Bearer auth for mobile apps)
- **Primary Keys:** UUID (`uuid` / `uuidMorphs` for Sanctum tokens)
- **API Architecture:** REST API (`v1`) with standardized JSON envelopes
- **Testing:** PHPUnit + Laravel Feature Tests (dedicated `skillscroll_test` DB)
- **API Testing:** Postman Collection v2.1 included

---

## Project Structure

```text
app/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       └── V1/
│   │           ├── AuthController.php
│   │           └── CategoryController.php
│   ├── Requests/
│   │   └── Api/
│   │       └── V1/
│   │           ├── LoginRequest.php
│   │           └── RegisterRequest.php
│   └── Resources/
│       └── Api/
│           └── V1/
│               ├── CategoryResource.php
│               └── UserResource.php
├── Models/
│   ├── Category.php
│   ├── User.php
│   └── Video.php
├── Policies/
├── Services/
│   └── AuthService.php
└── Traits/
    └── ApiResponse.php

database/
├── factories/
│   ├── CategoryFactory.php
│   └── UserFactory.php
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 0001_01_01_000001_create_cache_table.php
│   ├── 0001_01_01_000002_create_jobs_table.php
│   ├── 2026_12_22_071500_create_personal_access_tokens_table.php
│   ├── 2026_12_22_072000_create_categories_table.php
│   └── 2026_12_22_072001_create_videos_table.php
└── seeders/
    ├── CategorySeeder.php
    └── DatabaseSeeder.php

postman/
└── SkillScroll_API_v1.postman_collection.json

routes/
└── api.php
```

---

## Installation & Setup

1. **Install dependencies:**
   ```bash
   composer install
   ```

2. **Create environment file & generate app key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure PostgreSQL in `.env`:**
   Never hardcode database credentials in source code or commit `.env` to Git.
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=skillscroll
   DB_USERNAME=postgres
   DB_PASSWORD=your_postgres_password
   ```
   > **CORS:** For web/browser clients or stricter environments, configure `CORS_ALLOWED_ORIGINS` (defaults to `*` for mobile API access).

4. **Create PostgreSQL databases:**
   ```bash
   createdb -U postgres skillscroll
   createdb -U postgres skillscroll_test
   ```
   Or using `psql`:
   ```sql
   CREATE DATABASE skillscroll;
   CREATE DATABASE skillscroll_test;
   ```

5. **Run migrations:**
   ```bash
   php artisan migrate
   ```

6. **Run database seeders:**
   ```bash
   php artisan db:seed
   ```
   This runs `CategorySeeder`, which idempotently seeds the 6 initial active categories:
   - Technology
   - Education
   - Fitness
   - Finance
   - Creativity
   - Lifestyle

   To run only the category seeder:
   ```bash
   php artisan db:seed --class=CategorySeeder
   ```

7. **Start the local development server:**
   ```bash
   php artisan serve
   ```
   The API will be available at `http://127.0.0.1:8000/api/v1`.

---

## Running Automated Tests

Feature tests run against the separate **`skillscroll_test`** PostgreSQL database (configured in `phpunit.xml`), so the development database (`skillscroll`) is never modified or wiped.

```bash
php artisan test
```

> Make sure `skillscroll_test` exists and PostgreSQL credentials in `.env` (or your shell environment) allow connecting to it.

---

## Response Format

### Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {}
}
```

### Error Response
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {}
}
```

### HTTP Status Codes
| Code | Meaning |
| --- | --- |
| `200` | OK |
| `201` | Created |
| `401` | Unauthorized (missing/invalid/revoked token or bad credentials) |
| `403` | Forbidden (inactive account / unauthorized action) |
| `404` | Not Found |
| `422` | Validation Error |
| `500` | Internal Server Error (internal details hidden when `APP_DEBUG=false`) |

---

## Authentication (Laravel Sanctum)

1. Call `POST /api/v1/register` or `POST /api/v1/login`.
2. Copy the returned `data.token` string.
3. Send the header on protected endpoints:
   ```http
   Authorization: Bearer <YOUR_TOKEN>
   Accept: application/json
   ```
4. Calling `POST /api/v1/logout` revokes **only** the current device token. Other active sessions/tokens remain valid.

> **Security:** Public registration always assigns `role: "user"` and `is_active: true`. Attempts to pass `role: "admin"` are ignored and mass-assignment protected on the `User` model. Passwords are hashed using Laravel's `Hash` facade and never returned in API responses.

---

## API Endpoints (`v1`)

Base URL: `http://127.0.0.1:8000/api/v1`

### 1. Register
- **Method & Path:** `POST /register`
- **Auth:** Public
- **Body (JSON):**
  ```json
  {
    "name": "Aarav Sharma",
    "username": "aarav_dev",
    "email": "aarav@example.com",
    "password": "Password123!",
    "password_confirmation": "Password123!",
    "device_name": "android-pixel-9"
  }
  ```
  - `device_name` is optional (defaults to `mobile-app`).
  - `username` must be 3–50 characters, alphanumeric/dashes/underscores, unique.
  - `password` must be at least 8 characters and match `password_confirmation`.
- **Response (`201 Created`):**
  ```json
  {
    "success": true,
    "message": "Registration successful",
    "data": {
      "user": {
        "id": "01948c7a-...",
        "name": "Aarav Sharma",
        "username": "aarav_dev",
        "email": "aarav@example.com",
        "phone": null,
        "avatar": null,
        "bio": null,
        "role": "user",
        "is_active": true,
        "email_verified_at": null,
        "created_at": "2026-12-22T07:15:00.000000Z",
        "updated_at": "2026-12-22T07:15:00.000000Z"
      },
      "token": "1|plainTextSanctumToken...",
      "token_type": "Bearer"
    }
  }
  ```

### 2. Login
- **Method & Path:** `POST /login`
- **Auth:** Public
- **Body (JSON):**
  ```json
  {
    "email": "aarav@example.com",
    "password": "Password123!",
    "device_name": "android-pixel-9"
  }
  ```
- **Response (`200 OK`):** Returns `data.user`, `data.token`, and `data.token_type`.
- **Errors:** `401` for invalid credentials, `403` for inactive accounts, `422` for validation failures.

### 3. Current User
- **Method & Path:** `GET /me`
- **Auth:** Required (`Bearer <token>`)
- **Response (`200 OK`):** Returns authenticated user profile under `data.user` without password or token secrets.

### 4. Logout
- **Method & Path:** `POST /logout`
- **Auth:** Required (`Bearer <token>`)
- **Response (`200 OK`):**
  ```json
  {
    "success": true,
    "message": "Logout successful",
    "data": {}
  }
  ```

### 5. Categories
- **Method & Path:** `GET /categories`
- **Auth:** Public
- **Query Parameters:**
  - `per_page` (optional, default `15`, max `100`)
  - `page` (optional, default `1`)
- **Response (`200 OK`):** Active categories only, ordered alphabetically by name:
  ```json
  {
    "success": true,
    "message": "Categories retrieved successfully",
    "data": {
      "items": [
        {
          "id": "01948c7a-...",
          "name": "Creativity",
          "slug": "creativity",
          "description": "Design, photography, storytelling, music, and creative workflows.",
          "thumbnail": null
        }
      ],
      "pagination": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 6,
        "from": 1,
        "to": 6
      }
    }
  }
  ```

---

## Postman Testing

1. Open Postman and click **Import**.
2. Select [`postman/SkillScroll_API_v1.postman_collection.json`](postman/SkillScroll_API_v1.postman_collection.json).
3. Verify the collection variable `base_url` is set to `http://127.0.0.1:8000/api/v1`.
4. Run **Auth → Register** (or **Login**). A Postman test script automatically saves `data.token` into the `token` collection variable.
5. Run **Auth → Current User (Me)**, **Categories → List Active Categories**, and **Auth → Logout** without manually pasting the Bearer token.

### Quick cURL Examples

```bash
# List active categories
curl -H "Accept: application/json" http://127.0.0.1:8000/api/v1/categories

# Register
curl -X POST http://127.0.0.1:8000/api/v1/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Aarav Sharma","username":"aarav_dev","email":"aarav@example.com","password":"Password123!","password_confirmation":"Password123!"}'

# Current user (replace TOKEN)
curl -H "Accept: application/json" \
  -H "Authorization: Bearer TOKEN" \
  http://127.0.0.1:8000/api/v1/me
```

---

## Milestone 2: Cloudflare R2 Configuration

Configure Cloudflare R2 credentials in `.env` (never hardcode keys or commit `.env`):

```env
VIDEO_STORAGE_DISK=r2
R2_ACCESS_KEY_ID=your_r2_access_key_id
R2_SECRET_ACCESS_KEY=your_r2_secret_access_key
R2_REGION=auto
R2_BUCKET=skillscroll-media
R2_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com
R2_PUBLIC_URL=https://media.yourdomain.com
R2_USE_PATH_STYLE_ENDPOINT=false
R2_PRESIGN_UPLOAD_TTL=900
R2_PRESIGN_READ_TTL=3600
VIDEO_MAX_SIZE_MB=100
VIDEO_MAX_DURATION_SECONDS=180
VIDEO_THUMBNAIL_MAX_SIZE_MB=5
```

- When `R2_PUBLIC_URL` is set (custom domain or R2 public bucket), `video_url` and `thumbnail_url` resolve directly through it.
- When `R2_PUBLIC_URL` is empty, short-lived signed GET URLs are generated automatically via `R2_PRESIGN_READ_TTL`.
- Direct mobile uploads use `POST /api/v1/videos/upload-url` to obtain short-lived presigned **PUT** URLs so large video binaries upload directly to Cloudflare R2 without passing through Laravel workers.

---

## Video Endpoints (`v1`)

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `GET` | `/videos` | Public | List approved videos (filter: `category_id`, `category_slug`, `language`, `search`, `per_page`) |
| `GET` | `/videos/{video}` | Optional | View approved video publicly; pending/rejected/removed visible only to owner or admin |
| `GET` | `/my-videos` | Bearer | List authenticated creator's own videos (filter: `status`, `per_page`) |
| `POST` | `/videos/upload-url` | Bearer | Generate presigned Cloudflare R2 PUT URLs for video & optional thumbnail |
| `POST` | `/videos` | Bearer | Register video metadata after direct-to-R2 upload (verifies R2 object existence) |
| `POST` | `/videos/direct-upload` | Bearer | Direct multipart upload fallback through backend to R2 (convenient for Postman) |
| `PATCH` | `/videos/{video}` | Bearer | Update editable metadata (`title`, `description`, `category_id`, `language`, `thumbnail_key`) |
| `DELETE` | `/videos/{video}` | Bearer | Soft-delete video (`status = removed`) and delete R2 objects (owner/admin only) |

### Recommended Android Upload Flow (Direct to R2)

1. **`POST /api/v1/videos/upload-url`**
   ```json
   {
     "content_type": "video/mp4",
     "file_size_bytes": 10485760,
     "thumbnail_content_type": "image/jpeg",
     "thumbnail_size_bytes": 256000
   }
   ```
2. **`PUT <data.video.url>`** from the Android client with header `Content-Type: video/mp4` and the raw video file body (repeat for `data.thumbnail` if requested).
3. **`POST /api/v1/videos`** with the returned `data.video.key` (and optional `data.thumbnail.key`) plus metadata (`category_id`, `title`, `description`, `duration_seconds`, `language`, `width`, `height`). Videos always start in `status: "pending"` until moderation approves them.

---

## Milestone 3: Admin Moderation (API & Blade Dashboard)

Create an administrator account securely from the CLI (no hardcoded admin credentials exist in the codebase):

```bash
php artisan skillscroll:create-admin
```

### Admin Moderation REST API (`v1`)

All endpoints require `auth:sanctum` **and** an active `admin` user (`401` if unauthenticated, `403` for non-admin users).

| Method | Endpoint | Description |
| --- | --- | --- |
| `GET` | `/api/v1/admin/moderation/stats` | Queue counts (`pending`, `approved`, `rejected`, `removed`, `total`) |
| `GET` | `/api/v1/admin/videos` | Moderation queue including soft-deleted videos (filters: `status`, `category_id`, `language`, `search`, `per_page`) |
| `GET` | `/api/v1/admin/videos/{video}` | Inspect single video + full moderation audit log timeline |
| `POST` | `/api/v1/admin/videos/{video}/approve` | Approve & publish video (`published_at` set, clears `rejection_reason`, writes audit log) |
| `POST` | `/api/v1/admin/videos/{video}/reject` | Reject video with required `reason` (`min:5`), removes from public feed, writes audit log |
| `POST` | `/api/v1/admin/videos/{video}/remove` | Remove video with optional `reason` and optional `delete_media: true` to purge R2 objects |

### Laravel Blade Admin Dashboard

Visit `http://127.0.0.1:8000/admin/login` after creating an admin user via `skillscroll:create-admin`:
- `/admin/videos`: Queue stats, status tabs (`All`, `Pending`, `Approved`, `Rejected`, `Removed`), title search, quick approve
- `/admin/videos/{video}`: Video preview (via R2 URL), Approve / Reject (with reason) / Remove (with optional R2 deletion) forms, and moderation audit history

---

## Milestone 4: React Native Mobile App (`mobile/`)

The Android-first mobile app lives in `mobile/` and is built with **Expo (SDK 58)**, **React Native**, and **TypeScript**.

### Features Implemented
- **Login & Registration** connected to `/api/v1/login` and `/api/v1/register` with client validation, Laravel `422` field-level error display, and password visibility toggle
- **Secure Token Persistence** via `expo-secure-store` (Android Keystore / iOS Keychain) with automatic `/api/v1/me` session hydration and `401` sign-out handling
- **Learning Feed (`FeedScreen`)**:
  - Vertical snapping short-video feed (`FlatList` + `expo-video`) that auto-plays only the active visible card and pauses when scrolled away or tab blurred
  - Live **Category** filter chips (`GET /api/v1/categories`) and **Language** filter chips (`English`, `Hindi`, `Hinglish`)
  - Pull-to-refresh, infinite pagination, tap-to-pause/play, mute toggle, and graceful fallback when R2 media URLs are not yet configured
- **Profile Screen (`ProfileScreen`)**: Shows authenticated profile info, creator uploads list (`GET /api/v1/my-videos`) with moderation status badges & rejection reasons, and Sign Out (`POST /api/v1/logout`)

### Running the Mobile App

1. Start the Laravel API server (in the project root):
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
2. Configure the API URL in `mobile/.env` (copy from `mobile/.env.example`):
   - **Android Emulator:** `EXPO_PUBLIC_API_BASE_URL=http://10.0.2.2:8000/api/v1`
   - **Physical Android device (same Wi-Fi):** `EXPO_PUBLIC_API_BASE_URL=http://<YOUR_PC_LAN_IP>:8000/api/v1`
   - **iOS Simulator / Web:** `EXPO_PUBLIC_API_BASE_URL=http://127.0.0.1:8000/api/v1`
3. Start Expo:
   ```bash
   cd mobile
   npm start
   ```
4. Press `a` for Android emulator or scan the QR code with Expo Go.

---

## Milestone 5: Social Features (Likes, Comments, Follows & Saves)

### Social REST API (`v1`)

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `POST` | `/videos/{video}/like` | Bearer | Idempotently like an approved video (`is_liked`, `likes_count`) |
| `DELETE` | `/videos/{video}/like` | Bearer | Idempotently unlike a video |
| `POST` | `/videos/{video}/save` | Bearer | Idempotently bookmark an approved video (`is_saved`, `saves_count`) |
| `DELETE` | `/videos/{video}/save` | Bearer | Remove a saved video bookmark |
| `GET` | `/saved-videos` | Bearer | Paginated list of saved approved videos |
| `GET` | `/videos/{video}/comments` | Optional | Paginated comments for a video |
| `POST` | `/videos/{video}/comments` | Bearer | Post a comment (`body`, 1–1000 chars) |
| `DELETE` | `/comments/{comment}` | Bearer | Soft-delete comment (author, video owner, or admin) |
| `POST` | `/users/{user}/follow` | Bearer | Idempotently follow an active user (rejects self-follow) |
| `DELETE` | `/users/{user}/follow` | Bearer | Idempotently unfollow a user |
| `GET` | `/users/{user}/profile` | Optional | Public creator profile with follower/following/video counts |
| `GET` | `/users/{user}/followers` | Public | Paginated followers list |
| `GET` | `/users/{user}/following` | Public | Paginated following list |
| `GET` | `/following-feed` | Bearer | Approved videos from followed creators |

### Mobile App Integration
- `VideoFeedCard`: Optimistic **Like**, **Save**, and **Follow** buttons with live server-synced counts and rollback on error, plus a **Comments** bottom-sheet modal (`CommentsModal.tsx`).
- `FeedScreen`: **For You** / **Following** feed toggle.
- `ProfileScreen`: Follower/following/saved stats and **My Uploads** / **Saved** tab switcher.

---

## Milestone 6: Monetization (Google AdMob)

### Remote AdMob Configuration & Telemetry (`v1`)

- `GET /api/v1/ads/config` — public remote config returning `enabled`, `test_mode`, `banner_enabled`, `interstitial_enabled`, `feed_ad_interval`, and platform-specific AdMob unit IDs (always serves Google's official public sample/test unit IDs while `test_mode = true`)
- `POST /api/v1/ads/events` — records `impression`, `click`, or `skipped` telemetry for `feed_native`, `feed_banner`, or `interstitial`
- `PATCH /api/v1/admin/ads/config` & `GET /api/v1/admin/ads/stats` — admin-only remote config management and CTR summary
- **Blade Admin UI:** `/admin/ads` (linked from the top navigation bar)

### Mobile App (`mobile/`)
- Uses `react-native-google-mobile-ads` configured in `mobile/app.json` with Google's official **test** App IDs (`ca-app-pub-3940256099942544~3347511713` Android, `ca-app-pub-3940256099942544~1458002511` iOS).
- **Runtime-safe wrapper** (`src/config/admob.ts`): Initializes `MobileAds` and renders live `BannerAd` components on native Expo Development/Production builds (`npx expo prebuild` / `eas build --profile development`), while gracefully falling back to clean **Sponsored (Test Mode)** cards in Expo Go / Web so development never crashes.
- `FeedScreen` interleaves `FeedAdCard` every `feed_ad_interval` videos and displays `BannerAdBar` when enabled remotely.
- **Before Play Store / App Store release:** Replace the test App IDs in `mobile/app.json` and update real unit IDs in `/admin/ads` with **Test Mode** turned off.

---

## Scope Notes (Milestones 1–6)

Completed:
- **Milestone 1:** Laravel 12, PostgreSQL, UUID migrations/models, Sanctum auth APIs, Category API + seeder, automated tests, Postman collection.
- **Milestone 2:** Cloudflare R2 `r2` disk & `R2StorageService`, `VideoPolicy`, video metadata migration (dimensions, MIME, size, `published_at`, soft deletes), presigned direct-to-R2 upload URLs, metadata registration & verification, direct multipart upload fallback, public feed filtering, creator management (`my-videos`, `update`, `delete`).
- **Milestone 3:** `video_moderation_logs` audit table & model, `EnsureAdmin` middleware, `VideoModerationService`, Admin Moderation REST API (`/api/v1/admin/*`), Laravel Blade Admin Dashboard (`/admin/*`), and `skillscroll:create-admin` CLI command.
- **Milestone 4:** Expo React Native (TypeScript) mobile app in `mobile/` with secure Sanctum token auth, Login/Register screens, vertical Learning Feed with category/language filtering and `expo-video` playback, and Profile / My Uploads screen.
- **Milestone 5:** PostgreSQL social tables (`video_likes`, `video_saves`, `video_comments`, `user_follows` with self-follow CHECK constraint), denormalized atomic counters on `videos`, batch viewer state hydration (no N+1), `CommentPolicy`, Social REST API v1, and full React Native integration.
- **Milestone 6:** Remote AdMob config & analytics (`ad_settings`, `ad_events`), Ad API v1, `/admin/ads` Blade dashboard, `react-native-google-mobile-ads` integration with official test IDs and safe Expo Go / Web fallback.
#   s k i l l s c r o o l - b a c k e n d  
 