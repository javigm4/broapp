import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { MemberLocation } from '../models/location.model';

@Injectable({ providedIn: 'root' })
export class LocationService {
  private base = `${environment.apiUrl}/groups`;

  constructor(private http: HttpClient) {}

  list(groupId: number): Observable<MemberLocation[]> {
    return this.http.get<MemberLocation[]>(`${this.base}/${groupId}/locations`);
  }

  setSharing(groupId: number, enabled: boolean): Observable<unknown> {
    return this.http.patch(`${this.base}/${groupId}/location-sharing`, { enabled });
  }

  update(groupId: number, latitude: number, longitude: number): Observable<unknown> {
    return this.http.post(`${this.base}/${groupId}/location`, { latitude, longitude });
  }

  /**
   * Coordinates are best-effort: if the caller couldn't get a fresh GPS fix
   * in time, the backend falls back to their last shared location instead
   * of failing outright — an SOS button can't depend on a slow/blocked fix.
   */
  triggerSos(groupId: number, coords?: { latitude: number; longitude: number }): Observable<{ name: string; phone: string; distance_meters: number }> {
    return this.http.post<{ name: string; phone: string; distance_meters: number }>(
      `${this.base}/${groupId}/sos`,
      coords ?? {}
    );
  }
}
