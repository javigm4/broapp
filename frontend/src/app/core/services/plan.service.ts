import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Plan } from '../models/plan.model';
import { PlanMessage } from '../models/plan-message.model';

export interface PlanPayload {
  title: string;
  description?: string;
  location?: string;
  starts_at: string;
  ends_at?: string;
}

@Injectable({ providedIn: 'root' })
export class PlanService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  listForGroup(groupId: number): Observable<Plan[]> {
    return this.http.get<Plan[]>(`${this.base}/groups/${groupId}/plans`);
  }

  create(groupId: number, payload: PlanPayload): Observable<Plan> {
    return this.http.post<Plan>(`${this.base}/groups/${groupId}/plans`, payload);
  }

  update(planId: number, payload: Partial<PlanPayload>): Observable<Plan> {
    return this.http.patch<Plan>(`${this.base}/plans/${planId}`, payload);
  }

  delete(planId: number): Observable<unknown> {
    return this.http.delete(`${this.base}/plans/${planId}`);
  }

  /** A short-lived signed URL for the .ics file — see PlanController::icsLink(). */
  icsLink(planId: number): Observable<{ url: string }> {
    return this.http.get<{ url: string }>(`${this.base}/plans/${planId}/ics-link`);
  }

  listMessages(planId: number): Observable<PlanMessage[]> {
    return this.http.get<PlanMessage[]>(`${this.base}/plans/${planId}/messages`);
  }

  sendMessage(planId: number, body: string): Observable<PlanMessage> {
    return this.http.post<PlanMessage>(`${this.base}/plans/${planId}/messages`, { body });
  }
}
