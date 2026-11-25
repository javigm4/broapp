import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Group, GroupInvite } from '../models/group.model';

@Injectable({ providedIn: 'root' })
export class GroupService {
  private base = `${environment.apiUrl}/groups`;

  constructor(private http: HttpClient) {}

  list(): Observable<Group[]> {
    return this.http.get<Group[]>(this.base);
  }

  get(id: number): Observable<Group> {
    return this.http.get<Group>(`${this.base}/${id}`);
  }

  create(payload: { name: string; description?: string }): Observable<Group> {
    return this.http.post<Group>(this.base, payload);
  }

  join(code: string): Observable<Group> {
    return this.http.post<Group>(`${this.base}/join`, { code });
  }

  regenerateInvite(groupId: number): Observable<GroupInvite> {
    return this.http.post<GroupInvite>(`${this.base}/${groupId}/invite/regenerate`, {});
  }

  leave(groupId: number, userId: number): Observable<unknown> {
    return this.http.delete(`${this.base}/${groupId}/members/${userId}`);
  }

  /** Admin kicking someone else uses the exact same endpoint as leaving voluntarily. */
  removeMember(groupId: number, userId: number): Observable<unknown> {
    return this.http.delete(`${this.base}/${groupId}/members/${userId}`);
  }

  updateNickname(groupId: number, userId: number, nickname: string | null): Observable<unknown> {
    return this.http.patch(`${this.base}/${groupId}/members/${userId}/nickname`, { nickname });
  }

  updateRole(groupId: number, userId: number, role: 'admin' | 'member'): Observable<unknown> {
    return this.http.patch(`${this.base}/${groupId}/members/${userId}`, { role });
  }

  /** Admin-only: grants (positive) or takes away (negative) karma to any member, including themselves. */
  grantKarma(groupId: number, userId: number, amount: number): Observable<unknown> {
    return this.http.patch(`${this.base}/${groupId}/members/${userId}/karma`, { amount });
  }

  update(groupId: number, payload: Partial<Pick<Group, 'name' | 'description' | 'avatar_url' | 'theme_color' | 'wallpaper_url'>>): Observable<Group> {
    return this.http.patch<Group>(`${this.base}/${groupId}`, payload);
  }

  /** Admin-only, permanent — the group has no soft-delete, this can't be undone. */
  delete(groupId: number): Observable<unknown> {
    return this.http.delete(`${this.base}/${groupId}`);
  }

  /** Admin-only: uploads the image that becomes the group's wallpaper. */
  uploadWallpaper(file: File): Observable<{ path: string; url: string }> {
    const formData = new FormData();
    formData.append('image', file);
    return this.http.post<{ path: string; url: string }>(`${environment.apiUrl}/media`, formData);
  }

  /** Admin-only: uploads the image that becomes the group's icon/avatar. */
  uploadAvatar(file: File): Observable<{ path: string; url: string }> {
    const formData = new FormData();
    formData.append('image', file);
    return this.http.post<{ path: string; url: string }>(`${environment.apiUrl}/media`, formData);
  }

  /** Per-member: hide/show the group's wallpaper for the current user only. */
  setWallpaperHidden(groupId: number, hidden: boolean): Observable<{ hide_wallpaper: boolean }> {
    return this.http.patch<{ hide_wallpaper: boolean }>(`${this.base}/${groupId}/wallpaper-visibility`, { hidden });
  }
}
