export const environment = {
  production: false,
  apiUrl: 'http://localhost:8000/api',
  devAutoLogin: {
    email: 'dev@broapp.test',
    password: 'password123',
  },
  reverb: {
    key: 'your-reverb-app-key',
    host: 'localhost',
    port: 8080,
    scheme: 'http' as 'http' | 'https',
  },
};
