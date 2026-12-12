# Jalon Solar — Android app (React Native / Expo SDK 58)

Roles: customer (shop, cart, orders, warranty cards, complaints, calculator), installer and dealer (warranty registration with S.N. scan, 5 mandatory checks, 1-minute installation video with resumable upload, resubmit), dealer (bulk order, ledger, scheme progress).

API server: `extra.apiUrl` in `app.json` (currently the Railway URL). Change it to your live domain before a Play Store build.

- Dev: `npm install && npx expo start` (needs a development build because of camera/video modules: `npx expo run:android`).
- APK: every push to `main` that touches `mobile/` builds an APK in GitHub Actions and publishes it at
  https://github.com/kameriyaharman/jalon-solar/releases/latest/download/jalon-solar.apk
  (signed with the default debug key — fine for testing/sideloading; use EAS or your own keystore for the Play Store).
- Play Store: `npx eas-cli build -p android --profile production` with your Expo account.
