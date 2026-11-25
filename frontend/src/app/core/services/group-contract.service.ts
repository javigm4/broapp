import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { GroupContract } from '../models/group-contract.model';

@Injectable({ providedIn: 'root' })
export class GroupContractService {
  private base = `${environment.apiUrl}/groups`;

  constructor(private http: HttpClient) {}

  /** Empty object (no `id`) when the group has no contract yet — see GroupContractController::show(). */
  get(groupId: number): Observable<Partial<GroupContract>> {
    return this.http.get<Partial<GroupContract>>(`${this.base}/${groupId}/contract`);
  }

  update(groupId: number, body: string): Observable<GroupContract> {
    return this.http.put<GroupContract>(`${this.base}/${groupId}/contract`, { body });
  }

  accept(groupId: number): Observable<unknown> {
    return this.http.post(`${this.base}/${groupId}/contract/accept`, {});
  }
}
