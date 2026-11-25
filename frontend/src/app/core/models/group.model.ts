export interface GroupInvite {
  id: number;
  group_id: number;
  code: string;
  expires_at: string | null;
}

export interface GroupMemberSummary {
  id: number;
  name: string;
  avatar_url: string | null;
  pivot: {
    role: 'admin' | 'member';
    nickname: string | null;
    karma_points: number;
    joined_at: string;
  };
}

export interface Group {
  id: number;
  name: string;
  description: string | null;
  avatar_url: string | null;
  theme_color: string | null;
  wallpaper_url: string | null;
  created_by: number;
  super_admin_id: number | null;
  members_count?: number;
  members?: GroupMemberSummary[];
  invite?: GroupInvite;
  pivot?: {
    role: 'admin' | 'member';
    nickname: string | null;
    karma_points: number;
    hide_wallpaper: boolean;
    share_location: boolean;
    joined_at: string;
  };
}
