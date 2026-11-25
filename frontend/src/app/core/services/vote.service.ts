import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Vote } from '../models/vote.model';

@Injectable({ providedIn: 'root' })
export class VoteService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  listForGroup(groupId: number): Observable<Vote[]> {
    return this.http.get<Vote[]>(`${this.base}/groups/${groupId}/votes`);
  }

  create(groupId: number, payload: { question: string; options: string[]; expires_at?: string }): Observable<Vote> {
    return this.http.post<Vote>(`${this.base}/groups/${groupId}/votes`, payload);
  }

  get(voteId: number): Observable<Vote> {
    return this.http.get<Vote>(`${this.base}/votes/${voteId}`);
  }

  respond(voteId: number, optionIndex: number): Observable<Vote> {
    return this.http.post<Vote>(`${this.base}/votes/${voteId}/respond`, { option_index: optionIndex });
  }
}
