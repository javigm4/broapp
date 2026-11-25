export interface Fine {
  id: number;
  group_id: number;
  user_id: number;
  created_by: number;
  reason: string;
  evidence_url: string | null;
  status: 'pendiente' | 'aceptada' | 'apelada' | 'anulada';
  vote_id: number | null;
  accused?: { id: number; name: string; nickname?: string | null; avatar_url: string | null };
  accuser?: { id: number; name: string; nickname?: string | null; avatar_url: string | null };
}
