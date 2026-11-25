import { Injectable } from '@angular/core';
import { Capacitor, CapacitorHttp, registerPlugin } from '@capacitor/core';
import type { BackgroundGeolocationPlugin } from '@capacitor-community/background-geolocation';
import { environment } from '../../../environments/environment';
import { AuthService } from './auth.service';

const BackgroundGeolocation = registerPlugin<BackgroundGeolocationPlugin>('BackgroundGeolocation');

interface BatteryOptimizationPlugin {
  isIgnoringBatteryOptimizations(): Promise<{ value: boolean }>;
  requestIgnoreBatteryOptimizations(): Promise<void>;
}

const BatteryOptimization = registerPlugin<BatteryOptimizationPlugin>('BatteryOptimization');

/**
 * True background location — keeps pushing updates while the app is
 * backgrounded or the screen is off, via a foreground-service notification
 * on Android and background location mode on iOS. Only does anything inside
 * the native app shell; the plain web build (ng serve, or the app opened in
 * a browser) has no OS-level background execution at all, so it keeps using
 * the tab-foreground-only navigator.geolocation path in GroupSecurityPage.
 */
@Injectable({ providedIn: 'root' })
export class BackgroundLocationService {
  private watcherId: string | null = null;
  private activeGroupId: number | null = null;

  constructor(private auth: AuthService) {}

  get isSupported(): boolean {
    return Capacitor.isNativePlatform();
  }

  get isActive(): boolean {
    return this.watcherId !== null;
  }

  get activeFor(): number | null {
    return this.activeGroupId;
  }

  /**
   * Starts (or retargets) the background watcher for one group. Only one
   * group's background tracking can be active on a device at a time — if
   * another group was already being tracked, it's stopped first, so a
   * member is never silently pushing to a group they think they've turned
   * off.
   */
  async start(groupId: number): Promise<boolean> {
    if (!this.isSupported) return false;

    if (this.watcherId && this.activeGroupId === groupId) {
      return true;
    }

    if (this.watcherId) {
      await this.stop();
    }

    this.activeGroupId = groupId;

    try {
      this.watcherId = await BackgroundGeolocation.addWatcher(
        {
          backgroundTitle: 'BroApp',
          backgroundMessage: 'Compartiendo tu ubicación con el grupo.',
          requestPermissions: true,
          stale: false,
          distanceFilter: 30,
        },
        (location, error) => {
          if (error || !location) return;
          this.push(location.latitude, location.longitude);
        }
      );
      return true;
    } catch {
      this.activeGroupId = null;
      return false;
    }
  }

  async stop(): Promise<void> {
    if (!this.watcherId) return;

    await BackgroundGeolocation.removeWatcher({ id: this.watcherId }).catch(() => {});
    this.watcherId = null;
    this.activeGroupId = null;
  }

  /** Sends the user to the OS location-permission settings — useful once they've denied "Always". */
  openSettings(): Promise<void> {
    return BackgroundGeolocation.openSettings();
  }

  /**
   * Doze/battery-optimization killing the app is the main reason background
   * tracking dies after the screen's been off a while, well before anyone
   * force-closes anything — this asks Android for a one-time exemption.
   */
  async requestBatteryExemption(): Promise<void> {
    if (!this.isSupported) return;
    await BatteryOptimization.requestIgnoreBatteryOptimizations();
  }

  /**
   * Posts through the native HTTP bridge, not Angular's HttpClient — the
   * WebView's own fetch/XHR gets throttled by the OS a few minutes into the
   * background (Android in particular), which would silently stop location
   * pings from ever reaching the server even while the watcher itself kept
   * collecting GPS fixes fine.
   */
  private push(latitude: number, longitude: number): void {
    if (!this.activeGroupId) return;
    const token = this.auth.getToken();
    if (!token) return;

    CapacitorHttp.post({
      url: `${environment.apiUrl}/groups/${this.activeGroupId}/location`,
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      data: { latitude, longitude },
    }).catch(() => {
      // Best-effort — a dropped background ping isn't worth surfacing to the user.
    });
  }
}
