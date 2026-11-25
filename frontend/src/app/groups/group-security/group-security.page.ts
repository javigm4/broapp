import { ChangeDetectorRef, Component, ElementRef, OnDestroy, OnInit, ViewChild } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController, ToastController } from '@ionic/angular';
import * as L from 'leaflet';
import { Subscription, interval, of } from 'rxjs';
import { catchError, switchMap } from 'rxjs/operators';
import { MemberLocation } from '../../core/models/location.model';
import { BackgroundLocationService } from '../../core/services/background-location.service';
import { GroupService } from '../../core/services/group.service';
import { LocationService } from '../../core/services/location.service';

const REFRESH_MS = 15000;
const DEFAULT_CENTER: L.LatLngTuple = [40.4168, -3.7038]; // Madrid — shown until a real fix arrives

@Component({
  selector: 'app-group-security',
  templateUrl: './group-security.page.html',
  styleUrls: ['./group-security.page.scss'],
  standalone: false,
})
export class GroupSecurityPage implements OnInit, OnDestroy {
  @ViewChild('mapEl', { static: true }) mapEl!: ElementRef<HTMLDivElement>;

  groupId = Number(this.route.snapshot.paramMap.get('id'));
  sharing = false;
  loading = true;
  geoError: string | null = null;
  sosBusy = false;
  readonly isNativeApp = this.backgroundLocation.isSupported;

  private map?: L.Map;
  private markers = new Map<number, L.Marker>();
  private watchId: number | null = null;
  private refreshSub?: Subscription;
  private hasCenteredMap = false;

  constructor(
    private route: ActivatedRoute,
    private groupService: GroupService,
    private locationService: LocationService,
    private backgroundLocation: BackgroundLocationService,
    private toastCtrl: ToastController,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.map = L.map(this.mapEl.nativeElement, { zoomControl: true }).setView(DEFAULT_CENTER, 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
      maxZoom: 19,
    }).addTo(this.map);

    this.groupService.get(this.groupId).subscribe({
      next: (group) => {
        this.sharing = group.pivot?.share_location ?? false;
        this.loading = false;
        this.cd.detectChanges();
        this.refreshOnce();
        if (this.sharing) this.startLiveTracking();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  ngOnDestroy(): void {
    this.stopLiveTracking();
    // Deliberately NOT stopping backgroundLocation here — leaving this page
    // (switching tabs, closing the app) must not kill background tracking.
    // Only toggleSharing(false) does that; that's the whole point of it.
    this.map?.remove();
  }

  async toggleSharing(): Promise<void> {
    const next = !this.sharing;

    if (next) {
      const granted = await this.requestLocationPermission();
      if (!granted) return;
    }

    this.locationService.setSharing(this.groupId, next).subscribe({
      next: () => {
        this.sharing = next;
        this.cd.detectChanges();
        if (next) {
          this.startLiveTracking();
          this.backgroundLocation.requestBatteryExemption();
        } else {
          this.stopLiveTracking();
          this.backgroundLocation.stop();
          this.refreshOnce();
        }
      },
      error: async () => {
        const toast = await this.toastCtrl.create({ message: 'No se pudo actualizar tu preferencia.', duration: 2000 });
        await toast.present();
      },
    });
  }

  async confirmSos(): Promise<void> {
    if (this.sosBusy) return;

    const alert = await this.alertCtrl.create({
      header: '¿Activar SOS?',
      message: 'Llamaremos al colega del grupo que esté más cerca de ti ahora mismo. Avisaremos también al resto.',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        { text: 'Activar SOS', role: 'destructive', handler: () => this.triggerSos() },
      ],
    });
    await alert.present();
  }

  /**
   * Tries for a fresh GPS fix, but only briefly — this is an emergency
   * button, so it can't sit there waiting on a slow or stuck fix (e.g. an
   * ongoing background location watch can starve a fresh one-off request).
   * Either way it calls the backend, which falls back to the caller's last
   * shared location when no fresh coordinates come through in time.
   */
  private triggerSos(): void {
    this.sosBusy = true;
    this.cd.detectChanges();

    if (!('geolocation' in navigator)) {
      this.sendSos();
      return;
    }

    let settled = false;
    const finish = (coords?: { latitude: number; longitude: number }) => {
      if (settled) return;
      settled = true;
      this.sendSos(coords);
    };

    navigator.geolocation.getCurrentPosition(
      (pos) => finish({ latitude: pos.coords.latitude, longitude: pos.coords.longitude }),
      () => finish(undefined),
      { enableHighAccuracy: true, timeout: 4000, maximumAge: 60000 }
    );
    // Belt-and-braces: some environments never invoke either geolocation
    // callback at all (e.g. a stuck background watch) — don't let the
    // button hang forever waiting for a callback that may never come.
    setTimeout(() => finish(undefined), 4500);
  }

  private sendSos(coords?: { latitude: number; longitude: number }): void {
    this.locationService.triggerSos(this.groupId, coords).subscribe({
      next: (result) => {
        this.sosBusy = false;
        this.cd.detectChanges();
        window.location.href = `tel:${result.phone}`;
      },
      error: (err) => {
        this.sosBusy = false;
        this.cd.detectChanges();
        this.showSosError(err?.error?.message ?? 'No se pudo activar el SOS.');
      },
    });
  }

  private async showSosError(message: string): Promise<void> {
    const alert = await this.alertCtrl.create({ header: 'SOS', message, buttons: ['OK'] });
    await alert.present();
  }

  requestBatteryExemption(): void {
    this.backgroundLocation.requestBatteryExemption();
  }

  private requestLocationPermission(): Promise<boolean> {
    return new Promise((resolve) => {
      if (!('geolocation' in navigator)) {
        this.geoError = 'Este dispositivo no soporta geolocalización.';
        resolve(false);
        return;
      }

      navigator.geolocation.getCurrentPosition(
        () => {
          this.geoError = null;
          this.cd.detectChanges();
          resolve(true);
        },
        () => {
          this.geoError = 'Necesitamos permiso de ubicación para activar esto.';
          this.cd.detectChanges();
          resolve(false);
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    });
  }

  /**
   * Inside the native app, location pushes go through BackgroundLocationService
   * (survives backgrounding/screen-off — see ionViewWillLeave, which
   * deliberately does NOT stop it). In a plain browser there's no such
   * thing as OS-level background execution for a web page, so it falls
   * back to navigator.geolocation, which only works while this tab is open.
   */
  private startLiveTracking(): void {
    if (this.backgroundLocation.isSupported) {
      this.backgroundLocation.start(this.groupId).then((ok) => {
        if (!ok) {
          this.geoError = 'No se pudo activar el rastreo en segundo plano.';
          this.cd.detectChanges();
        }
      });
    } else if (this.watchId === null && 'geolocation' in navigator) {
      this.watchId = navigator.geolocation.watchPosition(
        (pos) => this.pushLocation(pos.coords.latitude, pos.coords.longitude),
        () => {
          this.geoError = 'No se pudo obtener tu ubicación.';
          this.cd.detectChanges();
        },
        { enableHighAccuracy: true, maximumAge: 10000, timeout: 15000 }
      );
    }

    this.startMapRefresh();
  }

  /**
   * A single failed poll (network blip, momentary auth hiccup, app coming
   * back from background) must never kill the whole interval — without the
   * catchError, an error inside switchMap terminates the outer subscription
   * for good, silently freezing the member markers until the page reloads.
   */
  private startMapRefresh(): void {
    if (!this.refreshSub) {
      this.refreshSub = interval(REFRESH_MS)
        .pipe(
          switchMap(() =>
            this.locationService.list(this.groupId).pipe(catchError(() => of(null)))
          )
        )
        .subscribe((locations) => {
          if (locations) this.renderAll(locations);
        });
    }
  }

  private stopMapRefresh(): void {
    this.refreshSub?.unsubscribe();
    this.refreshSub = undefined;
  }

  /** Tears down the web-only watch; the native background watcher is stopped only by toggleSharing(false). */
  private stopLiveTracking(): void {
    if (this.watchId !== null) {
      navigator.geolocation.clearWatch(this.watchId);
      this.watchId = null;
    }
    this.stopMapRefresh();
  }

  /**
   * Leaving this tab always stops the on-screen map polling (pointless
   * while nobody's looking at it) and the web-only GPS watch. The native
   * background watcher is intentionally left running — that's the feature.
   */
  ionViewWillLeave(): void {
    this.stopMapRefresh();
    if (!this.backgroundLocation.isSupported && this.watchId !== null) {
      navigator.geolocation.clearWatch(this.watchId);
      this.watchId = null;
    }
  }

  ionViewDidEnter(): void {
    // The map is created before the page's enter transition finishes, so Leaflet
    // can size itself against a zero-height container and only fetch a corner of
    // the tile grid — recompute once the view has settled to its final size.
    setTimeout(() => this.map?.invalidateSize(), 100);

    if (this.sharing) {
      this.startLiveTracking();
      this.refreshOnce();
    }
  }

  private pushLocation(lat: number, lng: number): void {
    this.locationService.update(this.groupId, lat, lng).subscribe(() => this.refreshOnce());
  }

  private refreshOnce(): void {
    this.locationService.list(this.groupId).subscribe((locations) => this.renderAll(locations));
  }

  private renderAll(locations: MemberLocation[]): void {
    const currentIds = new Set(locations.map((loc) => loc.user_id));

    for (const [userId, marker] of this.markers) {
      if (!currentIds.has(userId)) {
        marker.remove();
        this.markers.delete(userId);
      }
    }

    locations.forEach((loc) => this.renderMarker(loc));

    if (!this.hasCenteredMap && locations.length) {
      const me = locations.find((loc) => loc.is_me) ?? locations[0];
      this.map?.setView([me.latitude, me.longitude], 15);
      this.hasCenteredMap = true;
    }
  }

  private renderMarker(loc: MemberLocation): void {
    if (!this.map) return;

    const existing = this.markers.get(loc.user_id);
    if (existing) {
      existing.setLatLng([loc.latitude, loc.longitude]);
      return;
    }

    const icon = L.divIcon({
      className: `member-marker${loc.is_me ? ' member-marker--me' : ''}`,
      html: `<span>${this.initials(loc.name)}</span>`,
      iconSize: [36, 36],
    });

    const marker = L.marker([loc.latitude, loc.longitude], { icon })
      .addTo(this.map)
      .bindPopup(loc.is_me ? 'Tú' : loc.name);

    this.markers.set(loc.user_id, marker);
  }

  private initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() ?? '')
      .join('');
  }
}
