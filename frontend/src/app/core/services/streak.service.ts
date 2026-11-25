import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { StreakStatus } from '../models/streak.model';

/** Read-only — the streak itself advances server-side as a side effect of posting or uploading a flash, not through any call this service makes. */
@Injectable({ providedIn: 'root' })
export class StreakService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  status(): Observable<StreakStatus> {
    return this.http.get<StreakStatus>(`${this.base}/streak`);
  }
}
