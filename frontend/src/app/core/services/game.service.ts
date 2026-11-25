import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';

@Injectable({ providedIn: 'root' })
export class GameService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  /**
   * Pays out every time — no "already claimed this level" gate. `amount`
   * overrides the default 2-karma payout (e.g. Flappy pays 1 karma per pipe
   * instead of a flat amount per level).
   */
  claimLevel(
    groupId: number,
    game: string,
    level: number,
    amount?: number
  ): Observable<{ awarded: boolean; karma_awarded: number; karma_points: number }> {
    return this.http.post<{ awarded: boolean; karma_awarded: number; karma_points: number }>(
      `${this.base}/groups/${groupId}/games/claim`,
      { game, level, amount }
    );
  }
}
