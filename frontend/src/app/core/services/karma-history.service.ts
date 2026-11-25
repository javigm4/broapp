import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { KarmaHistoryPeriod } from '../models/karma-history.model';

@Injectable({ providedIn: 'root' })
export class KarmaHistoryService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  list(groupId: number): Observable<KarmaHistoryPeriod[]> {
    return this.http.get<KarmaHistoryPeriod[]>(`${this.base}/groups/${groupId}/karma-history`);
  }
}
