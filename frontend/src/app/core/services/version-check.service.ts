import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { firstValueFrom } from 'rxjs';

/**
 * After every deploy, the server's static files are wiped and replaced
 * wholesale (no versioned/incremental rollout) — so a tab left open across a
 * deploy keeps running JS that references chunk files which no longer
 * exist. The next lazy-loaded page then fails to load ("Constructor for
 * ion-input was not found" and the like), which looks like a random broken
 * feature rather than what it actually is: a stale build. This polls a
 * small version marker (rewritten by every deploy) and flags when what's
 * running no longer matches what's live, so the app can prompt a reload
 * instead of failing silently.
 */
@Injectable({ providedIn: 'root' })
export class VersionCheckService {
  private knownVersion: string | null = null;
  private notified = false;

  constructor(private http: HttpClient) {}

  async init(): Promise<void> {
    this.knownVersion = await this.fetchVersion();
  }

  /** Returns true (once) the first time a newer build is detected. */
  async checkForUpdate(): Promise<boolean> {
    if (this.notified || !this.knownVersion) return false;

    const latest = await this.fetchVersion();
    if (latest && latest !== this.knownVersion) {
      this.notified = true;
      return true;
    }
    return false;
  }

  reload(): void {
    window.location.reload();
  }

  private async fetchVersion(): Promise<string | null> {
    try {
      const result = await firstValueFrom(
        this.http.get<{ version: string }>(`/version.json?_=${Date.now()}`)
      );
      return result.version;
    } catch {
      return null;
    }
  }
}
