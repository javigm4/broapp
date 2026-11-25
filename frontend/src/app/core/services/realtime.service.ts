import { Injectable } from '@angular/core';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { environment } from '../../../environments/environment';
import { AuthService } from './auth.service';

@Injectable({ providedIn: 'root' })
export class RealtimeService {
  private echo: Echo<'reverb'> | null = null;

  constructor(private auth: AuthService) {}

  private connect(): Echo<'reverb'> | null {
    const token = this.auth.getToken();
    if (!token) return null;

    if (this.echo) return this.echo;

    this.echo = new Echo({
      broadcaster: 'reverb',
      key: environment.reverb.key,
      wsHost: environment.reverb.host,
      wsPort: environment.reverb.port,
      wssPort: environment.reverb.port,
      forceTLS: environment.reverb.scheme === 'https',
      enabledTransports: ['ws', 'wss'],
      authEndpoint: `${environment.apiUrl}/broadcasting/auth`,
      auth: {
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: 'application/json',
        },
      },
      Pusher,
    });

    return this.echo;
  }

  /** Subscribes to a group's private channel. Returns an unsubscribe function. */
  onGroupEvent<T>(groupId: number, eventName: string, callback: (payload: T) => void): () => void {
    const echo = this.connect();
    if (!echo) return () => {};

    const channelName = `group.${groupId}`;
    echo.private(channelName).listen(`.${eventName}`, callback);

    return () => echo.leaveChannel(`private-${channelName}`);
  }

  /** Subscribes to the current user's private notification channel. */
  onUserEvent<T>(userId: number, eventName: string, callback: (payload: T) => void): () => void {
    const echo = this.connect();
    if (!echo) return () => {};

    const channelName = `App.Models.User.${userId}`;
    echo.private(channelName).listen(`.${eventName}`, callback);

    return () => echo.leaveChannel(`private-${channelName}`);
  }

  disconnect(): void {
    this.echo?.disconnect();
    this.echo = null;
  }
}
