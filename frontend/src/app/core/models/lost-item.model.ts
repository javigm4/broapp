export interface LostItem {
  id: number;
  group_id: number;
  reported_by: number;
  title: string;
  description: string | null;
  status: 'perdido' | 'recuperado';
  recovered_at: string | null;
  reporter?: { id: number; name: string; nickname?: string | null; avatar_url: string | null };
  recoverer?: { id: number; name: string; nickname?: string | null; avatar_url: string | null } | null;
}
