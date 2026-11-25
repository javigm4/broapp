import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { Comment, PaginatedPosts, Post } from '../models/post.model';

@Injectable({ providedIn: 'root' })
export class PostService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  /** The main Feed: only the last 7 days. Older posts live in the group's Posts archive. */
  feed(groupId: number, page = 1): Observable<PaginatedPosts> {
    return this.http.get<PaginatedPosts>(`${this.base}/groups/${groupId}/posts`, {
      params: { page, scope: 'recent' },
    });
  }

  /** Full history, no date cutoff — used by the group's Posts archive screen. */
  archive(groupId: number, page = 1): Observable<PaginatedPosts> {
    return this.http.get<PaginatedPosts>(`${this.base}/groups/${groupId}/posts`, {
      params: { page },
    });
  }

  create(groupId: number, payload: { body?: string; image_path?: string; is_anonymous?: boolean }): Observable<Post> {
    return this.http.post<Post>(`${this.base}/groups/${groupId}/posts`, payload);
  }

  uploadImage(file: File): Observable<{ path: string; url: string }> {
    const formData = new FormData();
    formData.append('image', file);
    return this.http.post<{ path: string; url: string }>(`${this.base}/media`, formData);
  }

  delete(postId: number): Observable<unknown> {
    return this.http.delete(`${this.base}/posts/${postId}`);
  }

  comment(postId: number, body: string): Observable<Comment> {
    return this.http.post<Comment>(`${this.base}/posts/${postId}/comments`, { body });
  }

  deleteComment(commentId: number): Observable<unknown> {
    return this.http.delete(`${this.base}/comments/${commentId}`);
  }

  like(postId: number): Observable<{ likes_count: number }> {
    return this.http.post<{ likes_count: number }>(`${this.base}/posts/${postId}/like`, {});
  }

  unlike(postId: number): Observable<{ likes_count: number }> {
    return this.http.delete<{ likes_count: number }>(`${this.base}/posts/${postId}/like`);
  }
}
