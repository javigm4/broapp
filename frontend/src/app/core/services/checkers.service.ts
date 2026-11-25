import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { CheckersGameState, CheckersOpenGame } from '../models/checkers.model';

@Injectable({ providedIn: 'root' })
export class CheckersService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  mine(groupId: number): Observable<{ game: CheckersGameState | null }> {
    return this.http.get<{ game: CheckersGameState | null }>(`${this.base}/groups/${groupId}/checkers/mine`);
  }

  open(groupId: number): Observable<{ games: CheckersOpenGame[] }> {
    return this.http.get<{ games: CheckersOpenGame[] }>(`${this.base}/groups/${groupId}/checkers/open`);
  }

  search(groupId: number): Observable<{ game: CheckersGameState }> {
    return this.http.post<{ game: CheckersGameState }>(`${this.base}/groups/${groupId}/checkers/search`, {});
  }

  playAi(groupId: number): Observable<{ game: CheckersGameState }> {
    return this.http.post<{ game: CheckersGameState }>(`${this.base}/groups/${groupId}/checkers/play-ai`, {});
  }

  cancel(gameId: number): Observable<unknown> {
    return this.http.post(`${this.base}/checkers-games/${gameId}/cancel`, {});
  }

  join(gameId: number): Observable<{ game: CheckersGameState }> {
    return this.http.post<{ game: CheckersGameState }>(`${this.base}/checkers-games/${gameId}/join`, {});
  }

  move(gameId: number, from: [number, number], to: [number, number]): Observable<{ game: CheckersGameState }> {
    return this.http.post<{ game: CheckersGameState }>(`${this.base}/checkers-games/${gameId}/move`, { from, to });
  }

  resign(gameId: number): Observable<{ game: CheckersGameState }> {
    return this.http.post<{ game: CheckersGameState }>(`${this.base}/checkers-games/${gameId}/resign`, {});
  }
}
