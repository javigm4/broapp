import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { BlackjackLobbyState, BlackjackResponse } from '../models/blackjack.model';

@Injectable({ providedIn: 'root' })
export class BlackjackService {
  private base = `${environment.apiUrl}/groups`;

  constructor(private http: HttpClient) {}

  /** The caller's in-progress hand for this group, if any — used to resume after navigating away. */
  active(groupId: number): Observable<BlackjackResponse> {
    return this.http.get<BlackjackResponse>(`${this.base}/${groupId}/blackjack/active`);
  }

  start(groupId: number, bet: number): Observable<BlackjackResponse> {
    return this.http.post<BlackjackResponse>(`${this.base}/${groupId}/blackjack/start`, { bet });
  }

  hit(gameId: number): Observable<BlackjackResponse> {
    return this.http.post<BlackjackResponse>(`${environment.apiUrl}/blackjack-games/${gameId}/hit`, {});
  }

  stand(gameId: number): Observable<BlackjackResponse> {
    return this.http.post<BlackjackResponse>(`${environment.apiUrl}/blackjack-games/${gameId}/stand`, {});
  }

  lobby(groupId: number): Observable<{ lobby: BlackjackLobbyState }> {
    return this.http.get<{ lobby: BlackjackLobbyState }>(`${this.base}/${groupId}/blackjack/lobby`);
  }

  joinLobby(groupId: number): Observable<{ lobby: BlackjackLobbyState }> {
    return this.http.post<{ lobby: BlackjackLobbyState }>(`${this.base}/${groupId}/blackjack/lobby/join`, {});
  }

  leaveLobby(groupId: number): Observable<unknown> {
    return this.http.post(`${this.base}/${groupId}/blackjack/lobby/leave`, {});
  }
}
