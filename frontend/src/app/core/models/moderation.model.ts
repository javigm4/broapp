export interface BlockedUser {
  id: number;
  name: string;
  avatar_url: string | null;
}

export type ReportableType = 'post' | 'comment' | 'flash' | 'user';

export interface Report {
  id: number;
  group_id: number;
  reporter_id: number;
  reported_user_id: number | null;
  reportable_type: ReportableType;
  reportable_id: number;
  reason: string;
  status: 'pending' | 'reviewed';
  created_at: string;
  reporter?: { id: number; name: string; nickname?: string | null; avatar_url: string | null };
  reportedUser?: { id: number; name: string; nickname?: string | null; avatar_url: string | null };
}
