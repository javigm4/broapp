export interface Plan {
  id: number;
  group_id: number;
  created_by: number;
  title: string;
  description: string | null;
  location: string | null;
  starts_at: string;
  ends_at: string | null;
  creator?: {
    id: number;
    name: string;
    nickname?: string | null;
    avatar_url: string | null;
  };
}
