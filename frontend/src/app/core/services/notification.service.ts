import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { ToastController } from '@ionic/angular';
import { BehaviorSubject, Observable, tap } from 'rxjs';
import { environment } from '../../../environments/environment';
import { notificationLabel } from '../models/notification-label';
import { AppNotification, NotificationPreference } from '../models/notification.model';
import { RealtimeService } from './realtime.service';

interface LiveNotificationEvent {
  id: number;
  type: string;
  payload: Record<string, unknown> | null;
  created_at: string;
}

@Injectable({ providedIn: 'root' })
export class NotificationService {
  private base = environment.apiUrl;
  private initialized = false;

  unreadCount$ = new BehaviorSubject<number>(0);

  constructor(
    private http: HttpClient,
    private realtime: RealtimeService,
    private toastCtrl: ToastController,
    private router: Router
  ) {}

  /** Loads the current unread count and starts listening for live ones. Safe to call repeatedly. */
  init(userId: number): void {
    if (this.initialized) return;
    this.initialized = true;

    this.list().subscribe((notifications) => {
      this.unreadCount$.next(notifications.filter((n) => !n.read_at).length);
    });

    this.realtime.onUserEvent<LiveNotificationEvent>(userId, 'notification.created', (event) => {
      this.unreadCount$.next(this.unreadCount$.value + 1);
      this.showLiveToast(event);
    });
  }

  /** Tears down the live connection on logout so a different user logging in on the same tab gets a fresh one. */
  reset(): void {
    this.initialized = false;
    this.unreadCount$.next(0);
    this.realtime.disconnect();
  }

  private async showLiveToast(event: LiveNotificationEvent): Promise<void> {
    const destination = this.routeFor(event.type, event.payload);
    const toast = await this.toastCtrl.create({
      message: notificationLabel(event.type, event.payload),
      duration: 4000,
      position: 'top',
      color: event.type === 'proximity.alert' ? 'primary' : 'dark',
      buttons: [{ text: 'Ver', handler: () => this.router.navigateByUrl(destination) }],
    });
    await toast.present();
  }

  routeFor(type: string, payload: Record<string, unknown> | null): string {
    const groupId = Number(payload?.['group_id'] ?? 0);

    if (type === 'vote.created' && groupId) {
      return `/groups/${groupId}/votes`;
    }

    if (type === 'group.contract_updated' && groupId) {
      return `/groups/${groupId}/contract`;
    }

    if ((type === 'challenge.created' || type === 'challenge.completed') && groupId) {
      return `/groups/${groupId}/challenges`;
    }

    if (
      (type === 'album.pack_opened' ||
        type === 'album.photo_added' ||
        type === 'album.completed' ||
        type === 'album.trade_proposed' ||
        type === 'album.trade_accepted' ||
        type === 'album.trade_declined' ||
        type === 'album.trade_cancelled') &&
      groupId
    ) {
      return `/groups/${groupId}/album`;
    }

    if (type === 'lost_item.reported' && groupId) {
      return `/groups/${groupId}/lost-items`;
    }

    if (type === 'sos.triggered' && groupId) {
      return `/groups/${groupId}/seguridad`;
    }

    if (type === 'checkers.searching' && groupId) {
      return `/groups/${groupId}/games/checkers`;
    }

    if ((type === 'post.created' || type === 'post.commented' || type === 'post.liked') && groupId) {
      return `/groups/${groupId}/feed`;
    }

    if (type === 'counter.entry_logged' && groupId) {
      return `/groups/${groupId}/counters`;
    }

    if (type === 'group.member_joined' && groupId) {
      return `/groups/${groupId}/group`;
    }

    if (type === 'proximity.alert' && groupId) {
      return `/groups/${groupId}/seguridad`;
    }

    if (type === 'report.created' && groupId) {
      return `/groups/${groupId}/reports`;
    }

    if (type === 'album.free_pack_ready' && groupId) {
      return `/groups/${groupId}/album`;
    }

    if (type === 'streak.at_risk' || type === 'engagement.inactive') {
      return '/groups';
    }

    return '/notifications';
  }

  list(): Observable<AppNotification[]> {
    return this.http.get<AppNotification[]>(`${this.base}/notifications`);
  }

  markRead(id: number): Observable<AppNotification> {
    return this.http
      .post<AppNotification>(`${this.base}/notifications/${id}/read`, {})
      .pipe(tap(() => this.unreadCount$.next(Math.max(0, this.unreadCount$.value - 1))));
  }

  markAllRead(): Observable<unknown> {
    return this.http.post(`${this.base}/notifications/read-all`, {}).pipe(tap(() => this.unreadCount$.next(0)));
  }

  preferences(): Observable<NotificationPreference[]> {
    return this.http.get<NotificationPreference[]>(`${this.base}/notification-preferences`);
  }

  updatePreference(eventType: string, enabled: boolean): Observable<NotificationPreference> {
    return this.http.put<NotificationPreference>(`${this.base}/notification-preferences/${eventType}`, {
      enabled,
    });
  }
}
