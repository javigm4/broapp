import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { SocialGameMode, SocialGamePrivateState, SocialGamePublicState } from '../models/social-game.model';

@Injectable({ providedIn: 'root' })
export class SocialGameService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  active(groupId: number): Observable<{ game: SocialGamePublicState | null }> {
    return this.http.get<{ game: SocialGamePublicState | null }>(`${this.base}/groups/${groupId}/social-games/active`);
  }

  create(groupId: number, mode: SocialGameMode): Observable<{ game: SocialGamePublicState }> {
    return this.http.post<{ game: SocialGamePublicState }>(`${this.base}/groups/${groupId}/social-games`, { mode });
  }

  join(gameId: number): Observable<{ game: SocialGamePublicState }> {
    return this.http.post<{ game: SocialGamePublicState }>(`${this.base}/social-games/${gameId}/join`, {});
  }

  leave(gameId: number): Observable<{ game: SocialGamePublicState }> {
    return this.http.post<{ game: SocialGamePublicState }>(`${this.base}/social-games/${gameId}/leave`, {});
  }

  start(gameId: number): Observable<{ game: SocialGamePublicState }> {
    return this.http.post<{ game: SocialGamePublicState }>(`${this.base}/social-games/${gameId}/start`, {});
  }

  me(gameId: number): Observable<{ player: SocialGamePrivateState | null }> {
    return this.http.get<{ player: SocialGamePrivateState | null }>(`${this.base}/social-games/${gameId}/me`);
  }

  nightAction(gameId: number, targetId: number | null): Observable<{ game: SocialGamePublicState }> {
    return this.http.post<{ game: SocialGamePublicState }>(`${this.base}/social-games/${gameId}/night-action`, {
      target_id: targetId,
    });
  }

  vote(gameId: number, targetId: number | null): Observable<{ game: SocialGamePublicState }> {
    return this.http.post<{ game: SocialGamePublicState }>(`${this.base}/social-games/${gameId}/vote`, {
      target_id: targetId,
    });
  }

  advance(gameId: number): Observable<{ game: SocialGamePublicState }> {
    return this.http.post<{ game: SocialGamePublicState }>(`${this.base}/social-games/${gameId}/advance`, {});
  }
}
