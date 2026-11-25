export type SlotSymbol = 'cherry' | 'lemon' | 'bell' | 'star' | 'diamond' | 'seven';

export type SlotReel = [SlotSymbol, SlotSymbol, SlotSymbol];

export interface SlotsSpinResult {
  reels: SlotReel[];
  outcome: 'triple' | 'pair' | 'none';
  symbol: SlotSymbol | null;
  multiplier: number;
  bet: number;
  payout: number;
  net: number;
  karma_points: number;
}
