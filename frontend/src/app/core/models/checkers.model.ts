export type CheckersStatus = 'searching' | 'active' | 'finished';
export type CheckersCell = 'r' | 'R' | 'b' | 'B' | null;

export interface CheckersPlayer {
  id: number;
  name: string;
  avatar_url: string | null;
}

export interface CheckersLegalMove {
  from: [number, number];
  to: [number, number];
  capture: boolean;
  capturedPos: [number, number] | null;
}

export interface CheckersGameState {
  id: number;
  status: CheckersStatus;
  board: CheckersCell[][];
  turn: number | null;
  turn_deadline: string | null;
  must_continue_from: [number, number] | null;
  winner_id: number | null;
  vs_ai: boolean;
  legal_moves: CheckersLegalMove[];
  player1: CheckersPlayer;
  player2: CheckersPlayer | null;
}

export interface CheckersOpenGame {
  id: number;
  player1: CheckersPlayer;
}
