import { PostAuthor } from './post.model';

export interface FlashItem {
  id: number;
  image_url: string;
  caption: string | null;
  created_at: string;
  expires_at: string;
  seen_by_me: boolean;
  /** Only ever present for admins — everyone else never receives a hidden flash at all. */
  hidden_at?: string | null;
}

export interface FlashGroup {
  user: PostAuthor;
  is_mine: boolean;
  flashes: FlashItem[];
  has_unseen: boolean;
}

export interface FlashViewer {
  user: PostAuthor;
  viewed_at: string;
}
