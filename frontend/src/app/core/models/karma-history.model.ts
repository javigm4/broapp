export interface KarmaHistoryRankingRow {
  rank: number;
  user_id: number;
  name: string;
  avatar_url: string | null;
  karma_points: number;
}

export interface KarmaHistoryPeriod {
  period: string; // 'YYYY-MM'
  average: number;
  ranking: KarmaHistoryRankingRow[];
}
