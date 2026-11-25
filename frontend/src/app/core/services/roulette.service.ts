import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { RouletteBet, RouletteResult } from '../models/roulette.model';

@Injectable({ providedIn: 'root' })
export class RouletteService {
  private base = `${environment.apiUrl}/groups`;

  constructor(private http: HttpClient) {}

  spin(groupId: number, bets: RouletteBet[]): Observable<RouletteResult> {
    return this.http.post<RouletteResult>(`${this.base}/${groupId}/roulette/spin`, { bets });
  }
}
