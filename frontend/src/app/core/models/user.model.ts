export interface User {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  birthdate: string | null;
  avatar_url: string | null;
  is_premium: boolean;
  email_verified_at: string | null;
}

export interface AuthResponse {
  user: User;
  token: string;
}
