import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { FlashGroup, FlashItem, FlashViewer } from '../models/flash.model';

@Injectable({ providedIn: 'root' })
export class FlashService {
  private base = `${environment.apiUrl}/groups`;

  constructor(private http: HttpClient) {}

  list(groupId: number): Observable<FlashGroup[]> {
    return this.http.get<FlashGroup[]>(`${this.base}/${groupId}/flashes`);
  }

  create(groupId: number, payload: { image_url: string; caption?: string }): Observable<FlashItem> {
    return this.http.post<FlashItem>(`${this.base}/${groupId}/flashes`, payload);
  }

  uploadImage(file: File): Observable<{ path: string; url: string }> {
    const formData = new FormData();
    formData.append('image', file);
    return this.http.post<{ path: string; url: string }>(`${environment.apiUrl}/media`, formData);
  }

  markViewed(flashId: number): Observable<unknown> {
    return this.http.post(`${environment.apiUrl}/flashes/${flashId}/view`, {});
  }

  viewers(flashId: number): Observable<FlashViewer[]> {
    return this.http.get<FlashViewer[]>(`${environment.apiUrl}/flashes/${flashId}/viewers`);
  }

  delete(flashId: number): Observable<unknown> {
    return this.http.delete(`${environment.apiUrl}/flashes/${flashId}`);
  }
}
