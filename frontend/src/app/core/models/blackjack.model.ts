export interface BlackjackGameState {
  id: number;
  bet: number;
  status: 'player_turn' | 'finished';
  outcome: 'win' | 'lose' | 'push' | 'blackjack' | null;
  payout: number | null;
  player_cards: string[];
  player_value: number;
  dealer_cards: string[];
  dealer_value: number | null;
}

export interface BlackjackResponse {
  game: BlackjackGameState | null;
  karma_points: number;
}

export interface BlackjackQueuePlayer {
  user_id: number;
  name: string;
  avatar_url: string | null;
}

export interface BlackjackActiveHand {
  status: 'player_turn' | 'finished';
  bet: number;
  player_cards: string[];
  player_value: number;
  dealer_cards: string[];
  dealer_value: number | null;
  outcome: 'win' | 'lose' | 'push' | 'blackjack' | null;
  payout: number | null;
}

export interface BlackjackLobbyState {
  active_user_id: number | null;
  active_user_name: string | null;
  active_user_avatar: string | null;
  active_hand: BlackjackActiveHand | null;
  turn_deadline: string | null;
  queue: BlackjackQueuePlayer[];
}
