export interface MemberLocation {
  user_id: number;
  name: string;
  avatar_url: string | null;
  latitude: number;
  longitude: number;
  updated_at: string;
  is_me: boolean;
}
