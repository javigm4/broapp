import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { Router } from '@angular/router';
import { AppNotification } from '../../core/models/notification.model';
import { notificationLabel } from '../../core/models/notification-label';
import { NotificationService } from '../../core/services/notification.service';

@Component({
  selector: 'app-notification-list',
  templateUrl: './notification-list.page.html',
  styleUrls: ['./notification-list.page.scss'],
  standalone: false,
})
export class NotificationListPage implements OnInit {
  notifications: AppNotification[] = [];
  loading = true;

  constructor(
    private notificationService: NotificationService,
    private router: Router,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.load();
  }

  ionViewWillEnter(): void {
    this.load();
  }

  load(): void {
    this.loading = true;
    this.notificationService.list().subscribe({
      next: (notifications) => {
        this.notifications = notifications;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  label(notification: AppNotification): string {
    return notificationLabel(notification.type, notification.payload);
  }

  openNotification(notification: AppNotification): void {
    if (!notification.read_at) {
      this.markRead(notification);
    }

    const route = this.notificationService.routeFor(notification.type, notification.payload);
    if (route !== '/notifications') {
      this.router.navigateByUrl(route);
    }
  }

  markRead(notification: AppNotification): void {
    if (notification.read_at) return;

    this.notificationService.markRead(notification.id).subscribe({
      next: (updated) => {
        notification.read_at = updated.read_at;
        this.cd.detectChanges();
      },
    });
  }

  markAllRead(): void {
    this.notificationService.markAllRead().subscribe({
      next: () => {
        this.notifications.forEach((n) => (n.read_at = n.read_at ?? new Date().toISOString()));
        this.cd.detectChanges();
      },
    });
  }

  openPreferences(): void {
    this.router.navigateByUrl('/notifications/preferences');
  }
}
