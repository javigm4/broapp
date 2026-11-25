import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { firstValueFrom } from 'rxjs';
import { environment } from '../../../environments/environment';

/**
 * Browser push notifications — no native app, no app store. Works from the
 * plain web app: the service worker (push-sw.js) can show a system
 * notification even with every tab closed, as long as the subscription is
 * still registered with the browser's push service.
 */
@Injectable({ providedIn: 'root' })
export class WebPushService {
  private base = environment.apiUrl;

  constructor(private http: HttpClient) {}

  get isSupported(): boolean {
    return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
  }

  get permission(): NotificationPermission | 'unsupported' {
    return this.isSupported ? Notification.permission : 'unsupported';
  }

  async isSubscribed(): Promise<boolean> {
    if (!this.isSupported) return false;
    const registration = await navigator.serviceWorker.getRegistration('/push-sw.js');
    const subscription = await registration?.pushManager.getSubscription();
    return !!subscription;
  }

  /** Registers the service worker, asks for permission, subscribes, and tells the backend. */
  async subscribe(): Promise<boolean> {
    if (!this.isSupported) return false;

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') return false;

    const registration = await navigator.serviceWorker.register('/push-sw.js');
    await navigator.serviceWorker.ready;

    let subscription = await registration.pushManager.getSubscription();
    if (!subscription) {
      const { publicKey } = await firstValueFrom(
        this.http.get<{ publicKey: string }>(`${this.base}/push-subscriptions/vapid-public-key`)
      );
      subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: this.urlBase64ToUint8Array(publicKey),
      });
    }

    const json = subscription.toJSON();
    await firstValueFrom(
      this.http.post(`${this.base}/push-subscriptions`, {
        endpoint: json.endpoint,
        keys: json.keys,
      })
    );

    return true;
  }

  async unsubscribe(): Promise<void> {
    if (!this.isSupported) return;

    const registration = await navigator.serviceWorker.getRegistration('/push-sw.js');
    const subscription = await registration?.pushManager.getSubscription();
    if (!subscription) return;

    const endpoint = subscription.endpoint;
    await subscription.unsubscribe();
    await firstValueFrom(this.http.delete(`${this.base}/push-subscriptions`, { body: { endpoint } }));
  }

  private urlBase64ToUint8Array(base64String: string): BufferSource {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = atob(base64);
    const bytes = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; i++) {
      bytes[i] = rawData.charCodeAt(i);
    }
    return bytes.buffer;
  }
}
