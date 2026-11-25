export interface Vote {
  id: number;
  group_id: number;
  created_by: number;
  question: string;
  options: string[];
  type: string;
  context_type: string | null;
  context_id: number | null;
  expires_at: string | null;
  resolved_at: string | null;
  creator?: { id: number; name: string; avatar_url: string | null };
  tally: number[];
  total_responses: number;
  my_response: number | null;
  is_expired: boolean;
}
