export interface Challenge {
  id: number;
  group_id: number;
  created_by: number;
  source: 'manual' | 'ai' | 'daily';
  title: string;
  description: string | null;
  karma_reward: number;
  target_user_id: number | null;
  status: 'pending' | 'completed';
  completed_by: number | null;
  completed_at: string | null;
  creator?: { id: number; name: string; nickname?: string | null; avatar_url: string | null };
  target?: { id: number; name: string; nickname?: string | null; avatar_url: string | null } | null;
  completer?: { id: number; name: string; nickname?: string | null; avatar_url: string | null } | null;
}
