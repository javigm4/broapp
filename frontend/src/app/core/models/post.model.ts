export interface PostAuthor {
  id: number;
  name: string;
  avatar_url: string | null;
  /** This group's mote for them, if an admin set one — prefer this over `name` wherever it's shown. */
  nickname?: string | null;
}

export interface Comment {
  id: number;
  post_id: number;
  user_id: number;
  body: string;
  created_at: string;
  author?: PostAuthor;
  /** Only ever present for admins — everyone else never receives a hidden comment at all. */
  hidden_at?: string | null;
}

export interface Like {
  id: number;
  post_id: number;
  user_id: number;
  user?: PostAuthor;
}

export interface PhotoChainChallenge {
  id: number;
  group_id: number;
  created_by: number;
  prompt: string;
  status: 'active' | 'completed';
  creator?: PostAuthor;
}

export interface PostVote {
  id: number;
  question: string;
  options: string[];
  tally: number[];
  total_responses: number;
  my_response: number | null;
  is_expired: boolean;
}

export interface PostCounter {
  id: number;
  name: string;
  type: 'individual' | 'group';
  target_at: string | null;
  total: number;
  streak: number;
  subject?: PostAuthor | null;
}

export interface Post {
  id: number;
  group_id: number;
  user_id: number | null;
  body: string | null;
  is_anonymous: boolean;
  image_path: string | null;
  photo_chain_challenge_id: number | null;
  parent_post_id: number | null;
  vote_id: number | null;
  counter_id: number | null;
  created_at: string;
  author?: PostAuthor | null;
  comments?: Comment[];
  likes?: Like[];
  likes_count?: number;
  liked_by_me?: boolean;
  is_mine?: boolean;
  vote?: PostVote | null;
  counter?: PostCounter | null;
  /** Only ever present for admins — everyone else never receives a hidden post at all. */
  hidden_at?: string | null;
}

export interface PaginatedPosts {
  data: Post[];
  current_page: number;
  last_page: number;
  total: number;
}
