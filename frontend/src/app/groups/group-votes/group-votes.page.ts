import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { Vote } from '../../core/models/vote.model';
import { VoteService } from '../../core/services/vote.service';
import { GroupService } from '../../core/services/group.service';

@Component({
  selector: 'app-group-votes',
  templateUrl: './group-votes.page.html',
  styleUrls: ['./group-votes.page.scss'],
  standalone: false,
})
export class GroupVotesPage implements OnInit, OnDestroy {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  votes: Vote[] = [];
  loading = true;
  isAdmin = false;
  groupName = 'Grupo';

  showCreateForm = false;
  newQuestion = '';
  newOptions: string[] = ['', ''];
  creating = false;

  /** Only reachable from the "Más" menu — defaultHref="." doesn't resolve to a real route, so back would silently do nothing. */
  get backHref(): string {
    return `/groups/${this.groupId}/mas`;
  }

  constructor(
    private route: ActivatedRoute,
    private voteService: VoteService,
    private groupService: GroupService,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe((group) => {
      this.groupName = group.name;
      this.isAdmin = group.pivot?.role === 'admin';
      this.cd.detectChanges();
    });
    this.load();

    document.addEventListener('visibilitychange', this.onVisibilityChange);
  }

  ngOnDestroy(): void {
    document.removeEventListener('visibilitychange', this.onVisibilityChange);
  }

  /** A missed realtime update while backgrounded is gone for good — catch up by refetching on return. */
  private onVisibilityChange = (): void => {
    if (document.visibilityState === 'visible') {
      this.load();
    }
  };

  ionViewWillEnter(): void {
    this.load();
  }

  load(): void {
    this.loading = true;
    this.voteService.listForGroup(this.groupId).subscribe({
      next: (votes) => {
        this.votes = votes;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  toggleCreateForm(): void {
    this.showCreateForm = !this.showCreateForm;
    this.newQuestion = '';
    this.newOptions = ['', ''];
  }

  trackByIndex(index: number): number {
    return index;
  }

  addOption(): void {
    if (this.newOptions.length < 8) this.newOptions.push('');
  }

  removeOption(index: number): void {
    if (this.newOptions.length > 2) this.newOptions.splice(index, 1);
  }

  createVote(): void {
    const question = this.newQuestion.trim();
    const options = this.newOptions.map((o) => o.trim()).filter(Boolean);
    if (!this.isAdmin || !question || options.length < 2 || this.creating) return;

    this.creating = true;
    this.voteService.create(this.groupId, { question, options }).subscribe({
      next: (vote) => {
        this.votes = [vote, ...this.votes];
        this.creating = false;
        this.toggleCreateForm();
        this.cd.detectChanges();
      },
      error: () => {
        this.creating = false;
        this.cd.detectChanges();
      },
    });
  }

  respond(vote: Vote, optionIndex: number): void {
    if (vote.is_expired) return;

    this.voteService.respond(vote.id, optionIndex).subscribe({
      next: (updated) => {
        const index = this.votes.findIndex((v) => v.id === updated.id);
        if (index !== -1) this.votes[index] = updated;
        this.cd.detectChanges();
      },
    });
  }

  percentage(vote: Vote, optionIndex: number): number {
    if (!vote.total_responses) return 0;
    return Math.round((vote.tally[optionIndex] / vote.total_responses) * 100);
  }
}
