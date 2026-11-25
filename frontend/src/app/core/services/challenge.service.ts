import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Challenge } from '../models/challenge.model';

@Injectable({ providedIn: 'root' })
export class ChallengeService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  listForGroup(groupId: number): Observable<Challenge[]> {
    return this.http.get<Challenge[]>(`${this.base}/groups/${groupId}/challenges`);
  }

  create(
    groupId: number,
    payload: { title: string; description?: string; karma_reward: number; target_user_id?: number }
  ): Observable<Challenge> {
    return this.http.post<Challenge>(`${this.base}/groups/${groupId}/challenges`, payload);
  }

  complete(challengeId: number, completedBy?: number): Observable<Challenge> {
    return this.http.post<Challenge>(`${this.base}/challenges/${challengeId}/complete`, {
      completed_by: completedBy,
    });
  }
}
