import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Fine } from '../models/fine.model';

@Injectable({ providedIn: 'root' })
export class FineService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  listForGroup(groupId: number): Observable<Fine[]> {
    return this.http.get<Fine[]>(`${this.base}/groups/${groupId}/fines`);
  }

  create(groupId: number, payload: { user_id: number; reason: string; evidence_url?: string }): Observable<Fine> {
    return this.http.post<Fine>(`${this.base}/groups/${groupId}/fines`, payload);
  }

  accept(fineId: number): Observable<Fine> {
    return this.http.post<Fine>(`${this.base}/fines/${fineId}/accept`, {});
  }

  appeal(fineId: number): Observable<Fine> {
    return this.http.post<Fine>(`${this.base}/fines/${fineId}/appeal`, {});
  }
}
