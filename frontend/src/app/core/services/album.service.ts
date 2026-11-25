import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { AlbumPackResult, AlbumPhoto, AlbumTrade } from '../models/album.model';

@Injectable({ providedIn: 'root' })
export class AlbumService {
  private base = `${environment.apiUrl}/groups`;

  constructor(private http: HttpClient) {}

  collection(groupId: number): Observable<AlbumPhoto[]> {
    return this.http.get<AlbumPhoto[]>(`${this.base}/${groupId}/album/collection`);
  }

  uploadPhoto(groupId: number, payload: { image_url: string }): Observable<AlbumPhoto> {
    return this.http.post<AlbumPhoto>(`${this.base}/${groupId}/album/photos`, payload);
  }

  /** Uploads a picked file (gallery/camera) to storage and returns its URL — pass that into uploadPhoto(). */
  uploadImage(file: File): Observable<{ path: string; url: string }> {
    const formData = new FormData();
    formData.append('image', file);
    return this.http.post<{ path: string; url: string }>(`${environment.apiUrl}/media`, formData);
  }

  openPack(groupId: number): Observable<AlbumPackResult> {
    return this.http.post<AlbumPackResult>(`${this.base}/${groupId}/album/packs`, {});
  }

  /** One per group per calendar day, no karma cost. */
  freePack(groupId: number): Observable<AlbumPackResult> {
    return this.http.post<AlbumPackResult>(`${this.base}/${groupId}/album/free-pack`, {});
  }

  /** Admin-only moderation: removes a photo from the group's pool for everyone. */
  deletePhoto(groupId: number, photoId: number): Observable<unknown> {
    return this.http.delete(`${this.base}/${groupId}/album/photos/${photoId}`);
  }

  listTrades(groupId: number): Observable<AlbumTrade[]> {
    return this.http.get<AlbumTrade[]>(`${this.base}/${groupId}/album/trades`);
  }

  proposeTrade(
    groupId: number,
    payload: { to_user_id: number; offered_photo_id: number; requested_photo_id: number }
  ): Observable<AlbumTrade> {
    return this.http.post<AlbumTrade>(`${this.base}/${groupId}/album/trades`, payload);
  }

  respondTrade(tradeId: number, accept: boolean): Observable<AlbumTrade> {
    return this.http.post<AlbumTrade>(`${environment.apiUrl}/album-trades/${tradeId}/respond`, { accept });
  }

  cancelTrade(tradeId: number): Observable<AlbumTrade> {
    return this.http.post<AlbumTrade>(`${environment.apiUrl}/album-trades/${tradeId}/cancel`, {});
  }
}
