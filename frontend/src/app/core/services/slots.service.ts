import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { SlotsSpinResult } from '../models/slots.model';

@Injectable({ providedIn: 'root' })
export class SlotsService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  spin(groupId: number, bet: number): Observable<SlotsSpinResult> {
    return this.http.post<SlotsSpinResult>(`${this.base}/groups/${groupId}/slots/spin`, { bet });
  }
}
