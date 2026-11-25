import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Counter, CounterEntry, CounterEntryResult, CounterPerson } from '../models/counter.model';

@Injectable({ providedIn: 'root' })
export class CounterService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  listForGroup(groupId: number): Observable<Counter[]> {
    return this.http.get<Counter[]>(`${this.base}/groups/${groupId}/counters`);
  }

  create(
    groupId: number,
    payload: { name: string; type: 'individual' | 'group'; subject_user_id?: number; target_at?: string }
  ): Observable<Counter> {
    return this.http.post<Counter>(`${this.base}/groups/${groupId}/counters`, payload);
  }

  addEntry(counterId: number, payload: { amount?: number; note?: string } = {}): Observable<CounterEntryResult> {
    return this.http.post<CounterEntryResult>(`${this.base}/counters/${counterId}/entries`, payload);
  }

  entries(counterId: number): Observable<CounterEntry[]> {
    return this.http.get<CounterEntry[]>(`${this.base}/counters/${counterId}/entries`);
  }

  /** Combined leaderboard across every "group"-type counter in the group. */
  groupRanking(groupId: number): Observable<Array<{ user_id: number; total: number; user?: CounterPerson }>> {
    return this.http.get<Array<{ user_id: number; total: number; user?: CounterPerson }>>(
      `${this.base}/groups/${groupId}/counters/ranking`
    );
  }

  delete(counterId: number): Observable<unknown> {
    return this.http.delete(`${this.base}/counters/${counterId}`);
  }
}
