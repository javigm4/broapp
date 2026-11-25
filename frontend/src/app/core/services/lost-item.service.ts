import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { LostItem } from '../models/lost-item.model';

@Injectable({ providedIn: 'root' })
export class LostItemService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  listForGroup(groupId: number): Observable<LostItem[]> {
    return this.http.get<LostItem[]>(`${this.base}/groups/${groupId}/lost-items`);
  }

  report(groupId: number, payload: { title: string; description?: string }): Observable<LostItem> {
    return this.http.post<LostItem>(`${this.base}/groups/${groupId}/lost-items`, payload);
  }

  markRecovered(itemId: number): Observable<LostItem> {
    return this.http.post<LostItem>(`${this.base}/lost-items/${itemId}/recover`, {});
  }
}
