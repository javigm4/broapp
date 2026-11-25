export const environment = {
  production: true,
  apiUrl: 'https://api.your-domain.com/api',
  devAutoLogin: null as { email: string; password: string } | null,
  reverb: {
    key: 'your-reverb-app-key',
    host: 'api.your-domain.com',
    port: 443,
    scheme: 'https' as 'http' | 'https',
  },
};
