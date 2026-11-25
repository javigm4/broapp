import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute, ActivatedRouteSnapshot } from '@angular/router';
import { PlanMessage } from '../../core/models/plan-message.model';
import { PlanService } from '../../core/services/plan.service';
import { AuthService } from '../../core/services/auth.service';
import { RealtimeService } from '../../core/services/realtime.service';

@Component({
  selector: 'app-group-plan-chat',
  templateUrl: './group-plan-chat.page.html',
  styleUrls: ['./group-plan-chat.page.scss'],
  standalone: false,
})
export class GroupPlanChatPage implements OnInit, OnDestroy {
  groupId = Number(this.findParam(this.route.snapshot, 'id'));
  planId = Number(this.route.snapshot.paramMap.get('planId'));
  planTitle = this.route.snapshot.queryParamMap.get('title') || 'Plan';

  messages: PlanMessage[] = [];
  loading = true;
  sending = false;
  newBody = '';
  currentUserId: number | null = null;

  private stopListening: (() => void) | null = null;

  get backHref(): string {
    return `/groups/${this.groupId}/planes`;
  }

  constructor(
    private route: ActivatedRoute,
    private planService: PlanService,
    private auth: AuthService,
    private realtime: RealtimeService,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
      this.cd.detectChanges();
    });

    this.load();

    this.stopListening = this.realtime.onGroupEvent<{ message: PlanMessage }>(
      this.groupId,
      'plan.message.created',
      ({ message }) => {
        if (message.plan_id !== this.planId) return;
        if (this.messages.some((m) => m.id === message.id)) return;
        this.messages = [...this.messages, message];
        this.cd.detectChanges();
      }
    );

    document.addEventListener('visibilitychange', this.onVisibilityChange);
  }

  ngOnDestroy(): void {
    this.stopListening?.();
    document.removeEventListener('visibilitychange', this.onVisibilityChange);
  }

  private onVisibilityChange = (): void => {
    if (document.visibilityState === 'visible') {
      this.load();
    }
  };

  load(): void {
    this.loading = true;
    this.planService.listMessages(this.planId).subscribe({
      next: (messages) => {
        this.messages = messages;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  send(): void {
    const body = this.newBody.trim();
    if (!body || this.sending) return;

    this.sending = true;
    this.planService.sendMessage(this.planId, body).subscribe({
      next: (message) => {
        // The realtime broadcast for this same message can beat the HTTP
        // response back (it's pushed the instant the server creates it,
        // while this response still has the round trip to finish), so this
        // needs the same "already have it" guard as the socket handler.
        if (!this.messages.some((m) => m.id === message.id)) {
          this.messages = [...this.messages, message];
        }
        this.newBody = '';
        this.sending = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.sending = false;
        this.cd.detectChanges();
      },
    });
  }

  isMine(message: PlanMessage): boolean {
    return message.user_id === this.currentUserId;
  }

  /** Walks up the route tree for a param — group id lives on an ancestor segment (groups/:id), not this leaf route. */
  private findParam(snapshot: ActivatedRouteSnapshot | null, key: string): string | null {
    for (let node: ActivatedRouteSnapshot | null = snapshot; node; node = node.parent) {
      const value = node.paramMap.get(key);
      if (value !== null) return value;
    }
    return null;
  }
}
