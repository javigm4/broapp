export type SocialGameMode = 'impostor' | 'werewolf';
export type SocialGameStatus = 'lobby' | 'night' | 'day_discussion' | 'day_vote' | 'finished';

export interface SocialGamePlayerPublic {
  user_id: number;
  name: string;
  avatar_url: string | null;
  alive: boolean;
  /** Only ever set once this player is dead or the game is finished — never leaks a living player's role. */
  role: string | null;
}

export interface SocialGamePublicState {
  id: number;
  mode: SocialGameMode;
  label: string;
  evil_label: string;
  good_label: string;
  status: SocialGameStatus;
  day_number: number;
  winner: string | null;
  players: SocialGamePlayerPublic[];
  last_death: { user_id: number; name: string } | null;
  last_eliminated: { user_id: number; name: string; role: string | null } | null;
  acted_count: number;
  required_count: number;
}

export interface SocialGamePrivateState {
  role: string;
  is_evil: boolean;
  alive: boolean;
  needs_night_action: boolean;
  has_voted: boolean;
}
