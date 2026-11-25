import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { BlockedUser, Report, ReportableType } from '../models/moderation.model';

@Injectable({ providedIn: 'root' })
export class ModerationService {
  constructor(private http: HttpClient) {}

  myBlocks(): Observable<BlockedUser[]> {
    return this.http.get<BlockedUser[]>(`${environment.apiUrl}/blocks`);
  }

  block(userId: number): Observable<{ message: string }> {
    return this.http.post<{ message: string }>(`${environment.apiUrl}/users/${userId}/block`, {});
  }

  unblock(userId: number): Observable<{ message: string }> {
    return this.http.delete<{ message: string }>(`${environment.apiUrl}/users/${userId}/block`);
  }

  report(payload: {
    group_id: number;
    reportable_type: ReportableType;
    reportable_id: number;
    reason: string;
  }): Observable<{ message: string }> {
    return this.http.post<{ message: string }>(`${environment.apiUrl}/reports`, payload);
  }

  groupReports(groupId: number): Observable<Report[]> {
    return this.http.get<Report[]>(`${environment.apiUrl}/groups/${groupId}/reports`);
  }

  markReviewed(reportId: number): Observable<Report> {
    return this.http.post<Report>(`${environment.apiUrl}/reports/${reportId}/review`, {});
  }
}
