# florista_dashboard

أزهار فلوريستا shop dashboard (Baianati): the team's Android app for live orders, waiter calls, today's orders and
the receiving switch. It talks to the site only through the API in `docs/API.md`.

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
