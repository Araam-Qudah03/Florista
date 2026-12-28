# florista_dashboard

أزهار فلوريستا shop dashboard (Baianati): the team's Android app for live orders, today's orders, the
shop status, advance bookings, products, reviews, sales and accounts. It talks to the site only through the API in `docs/API.md`.

## Build

The site address is set per build with `API_BASE` (see `lib/config.dart`):

```powershell
# Local test site, seen from the Android emulator (plain http allowed in debug builds only)
flutter build apk --debug --dart-define=API_BASE=http://10.0.2.2:8000

# The real shop (when the domain exists)
flutter build apk --release --dart-define=API_BASE=https://<shop domain>
```

On this Windows PC Avast scans HTTPS, so Gradle needs Windows' certificate store for its downloads:
`$env:JAVA_TOOL_OPTIONS='-Djavax.net.ssl.trustStoreType=Windows-ROOT'` before the build.

`android/app/google-services.json` (Firebase) is never committed. Without it the app builds and works on polling
only, and shows the "push off" banner.

## Accounts

- **Admin** (role `owner`): everything. Created or reset in `site/` with `php artisan shop:admin`; the password is typed
  at a hidden prompt.
- **Management** (role `staff`): what the admin turns on in «لوحة الأدمن» > «الحسابات والصلاحيات».

«الإدارة» in the bottom bar lists only what the account may use. «لوحة الأدمن» in the three-dot menu asks for the admin's
email and password again and locks after 10 minutes without use. The site checks every request itself.

A new product that is not fully on the site is kept in the app's private folder (`lib/services/product_draft_store.dart`).
