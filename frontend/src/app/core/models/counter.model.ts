export interface CounterPerson {
  id: number;
  name: string;
  avatar_url: string | null;
  nickname?: string | null;
}

export interface CounterEntry {
  id: number;
  counter_id: number;
  user_id: number;
  amount: number;
  note: string | null;
  created_at: string;
  user?: CounterPerson;
}

export interface Counter {
  id: number;
  group_id: number;
  created_by: number;
  subject_user_id: number | null;
  name: string;
  type: 'individual' | 'group';
  target_at: string | null;
  total: number;
  streak: number;
  creator?: CounterPerson;
  subject?: CounterPerson | null;
}

export interface CounterEntryResult {
  entry: CounterEntry;
  total: number;
  streak: number;
}
