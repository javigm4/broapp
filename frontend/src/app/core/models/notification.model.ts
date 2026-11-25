export interface AppNotification {
  id: number;
  user_id: number;
  type: string;
  payload: Record<string, unknown> | null;
  read_at: string | null;
  created_at: string;
}

export interface NotificationPreference {
  event_type: string;
  enabled: boolean;
}
