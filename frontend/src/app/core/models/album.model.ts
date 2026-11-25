export interface AlbumPhoto {
  id: number;
  group_id: number;
  uploaded_by: number;
  image_url: string;
  created_at?: string;
  updated_at?: string;
  count?: number;
  uploader?: {
    id: number;
    name: string;
    avatar_url: string | null;
  };
}

export interface AlbumTrade {
  id: number;
  group_id: number;
  from_user_id: number;
  to_user_id: number;
  offered_photo_id: number;
  requested_photo_id: number;
  status: 'pending' | 'accepted' | 'declined' | 'cancelled';
  fromUser?: {
    id: number;
    name: string;
    nickname?: string | null;
    avatar_url: string | null;
  };
  toUser?: {
    id: number;
    name: string;
    nickname?: string | null;
    avatar_url: string | null;
  };
  offeredPhoto?: AlbumPhoto;
  requestedPhoto?: AlbumPhoto;
}

export interface AlbumPackResult {
  cards: Array<AlbumPhoto & { is_new: boolean }>;
  karma_points: number;
  album_completed: boolean;
}
