import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'com.broapp.app',
  appName: 'BroApp',
  webDir: 'www',
  android: {
    // Required by @capacitor-community/background-geolocation so its
    // foreground-service notification keeps the WebView bridge alive
    // while the app is backgrounded.
    useLegacyBridge: true,
  },
};

export default config;
