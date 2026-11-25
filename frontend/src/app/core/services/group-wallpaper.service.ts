import { Injectable } from '@angular/core';
import { BehaviorSubject, Observable } from 'rxjs';
import { map } from 'rxjs/operators';

interface WallpaperState {
  url: string | null;
  hidden: boolean;
}

/**
 * Shared between GroupTabsPage (renders the background) and GroupDetailPage
 * (lets an admin change it / a member hide it) so the wallpaper updates live
 * across the group's tabs without a reload.
 */
@Injectable({ providedIn: 'root' })
export class GroupWallpaperService {
  private state$ = new BehaviorSubject<WallpaperState>({ url: null, hidden: false });

  /** null when there's nothing to show — either no wallpaper is set, or this user hid it. */
  readonly visibleUrl$: Observable<string | null> = this.state$.pipe(
    map((state) => (state.hidden ? null : state.url))
  );

  set(url: string | null, hidden: boolean): void {
    this.state$.next({ url, hidden });
  }

  setUrl(url: string | null): void {
    this.state$.next({ ...this.state$.value, url });
  }

  setHidden(hidden: boolean): void {
    this.state$.next({ ...this.state$.value, hidden });
  }

  clear(): void {
    this.state$.next({ url: null, hidden: false });
  }
}
