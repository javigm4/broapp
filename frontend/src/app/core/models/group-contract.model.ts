export interface GroupContract {
  id: number;
  group_id: number;
  updated_by: number;
  body: string;
  version: number;
  needs_acceptance: boolean;
}
