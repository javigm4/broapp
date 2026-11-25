import { PostAuthor } from './post.model';

export interface PlanMessage {
  id: number;
  plan_id: number;
  user_id: number;
  body: string;
  created_at: string;
  author?: PostAuthor;
}
