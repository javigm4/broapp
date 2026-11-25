import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { NotificationPreference } from '../../core/models/notification.model';
import { NotificationService } from '../../core/services/notification.service';
import { WebPushService } from '../../core/services/web-push.service';

const LABELS: Record<string, string> = {
  'post.created': 'Nuevo post en el grupo',
  'post.commented': 'Comentarios en tus posts',
  'post.liked': 'Likes en tus posts',
  'counter.entry_logged': 'Movimiento en los contadores',
  'group.member_joined': 'Nuevos miembros en el grupo',
  'challenge.created': 'Nuevos retos en el grupo',
  'challenge.completed': 'Retos completados',
  'album.pack_opened': 'Sobres abiertos',
  'album.photo_added': 'Nuevas fotos del álbum',
  'album.completed': 'Álbum completado',
  'lost_item.reported': 'Objetos perdidos',
  'proximity.alert': 'Alertas de cercanía (cada 100 m desde 500 m)',
  'streak.at_risk': 'Aviso cuando tu racha está en riesgo',
  'album.free_pack_ready': 'Aviso de sobre gratis sin reclamar',
  'engagement.inactive': 'Recordatorio si llevas días sin entrar',
};

@Component({
  selector: 'app-notification-preferences',
  templateUrl: './notification-preferences.page.html',
  styleUrls: ['./notification-preferences.page.scss'],
  standalone: false,
})
export class NotificationPreferencesPage implements OnInit {
  preferences: NotificationPreference[] = [];
  loading = true;

  pushSupported = this.webPush.isSupported;
  pushEnabled = false;
  pushDenied = false;
  pushBusy = false;

  constructor(
    private notificationService: NotificationService,
    private webPush: WebPushService,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.notificationService.preferences().subscribe({
      next: (preferences) => {
        this.preferences = preferences;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });

    this.pushDenied = this.webPush.permission === 'denied';
    this.webPush.isSubscribed().then((subscribed) => {
      this.pushEnabled = subscribed;
      this.cd.detectChanges();
    });
  }

  async togglePush(): Promise<void> {
    if (this.pushBusy) return;
    this.pushBusy = true;

    try {
      if (this.pushEnabled) {
        await this.webPush.unsubscribe();
        this.pushEnabled = false;
      } else {
        this.pushEnabled = await this.webPush.subscribe();
        this.pushDenied = this.webPush.permission === 'denied';
      }
    } finally {
      this.pushBusy = false;
      this.cd.detectChanges();
    }
  }

  label(eventType: string): string {
    return LABELS[eventType] ?? eventType;
  }

  toggle(preference: NotificationPreference): void {
    const enabled = !preference.enabled;
    this.notificationService.updatePreference(preference.event_type, enabled).subscribe({
      next: () => {
        preference.enabled = enabled;
        this.cd.detectChanges();
      },
    });
  }
}
