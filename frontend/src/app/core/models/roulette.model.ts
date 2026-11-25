export type RouletteBetType =
  | 'straight'
  | 'split'
  | 'red'
  | 'black'
  | 'even'
  | 'odd'
  | 'low'
  | 'high'
  | 'dozen1'
  | 'dozen2'
  | 'dozen3'
  | 'col1'
  | 'col2'
  | 'col3';

export interface RouletteBet {
  type: RouletteBetType;
  amount: number;
  number?: number;
  numbers?: number[];
}

export interface RouletteSettledBet extends RouletteBet {
  won: boolean;
  payout: number;
}

export interface RouletteResult {
  result_number: number;
  result_color: 'red' | 'black' | 'green';
  bets: RouletteSettledBet[];
  total_wager: number;
  total_payout: number;
  net: number;
  karma_points: number;
}
