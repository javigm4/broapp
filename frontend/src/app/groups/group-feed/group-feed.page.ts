import { ChangeDetectorRef, Component, ElementRef, OnDestroy, OnInit, ViewChild } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { AlertController, LoadingController } from '@ionic/angular';
import { Subscription } from 'rxjs';
import { FlashGroup } from '../../core/models/flash.model';
import { Comment, Post, PostVote } from '../../core/models/post.model';
import { PostService } from '../../core/services/post.service';
import { FlashService } from '../../core/services/flash.service';
import { GroupService } from '../../core/services/group.service';
import { AuthService } from '../../core/services/auth.service';
import { NotificationService } from '../../core/services/notification.service';
import { ModerationUiService } from '../../core/services/moderation-ui.service';
import { RealtimeService } from '../../core/services/realtime.service';
import { VoteService } from '../../core/services/vote.service';

@Component({
  selector: 'app-group-feed',
  templateUrl: './group-feed.page.html',
  styleUrls: ['./group-feed.page.scss'],
  standalone: false,
})
export class GroupFeedPage implements OnInit, OnDestroy {
  @ViewChild('flashFileInput') flashFileInputRef?: ElementRef<HTMLInputElement>;

  groupId = Number(this.route.snapshot.paramMap.get('id'));
  posts: Post[] = [];
  flashGroups: FlashGroup[] = [];
  uploadingFlash = false;
  currentUserName = 'Yo';
  currentUserAvatarUrl: string | null = null;
  loading = true;
  posting = false;
  newPostBody = '';
  isAnonymous = false;
  selectedImage: File | null = null;
  selectedImagePreviewUrl: string | null = null;
  uploadingImage = false;
  currentUserId: number | null = null;
  openCommentBoxFor: number | null = null;
  newCommentBody = '';
  unreadCount = 0;
  lightboxUrl: string | null = null;
  groupName = 'Grupo';
  isAdmin = false;
  expandedComments = new Set<number>();

  private currentPage = 1;
  private lastPage = 1;
  loadingMore = false;

  private stopListening: (() => void) | null = null;
  private stopVoteListening: (() => void) | null = null;
  private unreadSub: Subscription | null = null;

  constructor(
    private route: ActivatedRoute,
    private router: Router,
    private postService: PostService,
    private flashService: FlashService,
    private groupService: GroupService,
    private auth: AuthService,
    private notificationService: NotificationService,
    private realtime: RealtimeService,
    private voteService: VoteService,
    private moderationUi: ModerationUiService,
    private alertCtrl: AlertController,
    private loadingCtrl: LoadingController,
    private cd: ChangeDetectorRef
  ) {}

  get myFlashGroup(): FlashGroup | undefined {
    return this.flashGroups.find((fg) => fg.is_mine);
  }

  get otherFlashGroups(): FlashGroup[] {
    return this.flashGroups.filter((fg) => !fg.is_mine);
  }

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe((group) => {
      this.groupName = group.name;
      this.isAdmin = group.pivot?.role === 'admin';
      this.cd.detectChanges();
    });
    this.unreadSub = this.notificationService.unreadCount$.subscribe((count) => {
      this.unreadCount = count;
      this.cd.detectChanges();
    });

    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
      this.currentUserName = user?.name ?? 'Yo';
      this.currentUserAvatarUrl = user?.avatar_url ?? null;
      this.cd.detectChanges();
    });
    this.load();
    this.loadFlashes();

    this.stopListening = this.realtime.onGroupEvent<{ post: Post }>(
      this.groupId,
      'post.created',
      ({ post }) => {
        if (this.posts.some((p) => p.id === post.id)) return;
        this.posts = [post, ...this.posts];
        this.cd.detectChanges();
      }
    );

    this.stopVoteListening = this.realtime.onGroupEvent<{ vote_id: number; tally: number[]; total_responses: number }>(
      this.groupId,
      'vote.updated',
      ({ vote_id, tally, total_responses }) => {
        const post = this.posts.find((p) => p.vote?.id === vote_id);
        if (!post?.vote) return;
        post.vote = { ...post.vote, tally, total_responses };
        this.cd.detectChanges();
      }
    );

    document.addEventListener('visibilitychange', this.onVisibilityChange);
  }

  /**
   * A missed realtime event while the phone was locked/backgrounded is gone
   * for good — Reverb doesn't queue anything for a reconnecting client. The
   * socket reconnecting on its own isn't enough, so this re-fetches whenever
   * the tab becomes visible again, which is the only way to guarantee
   * catching up on whatever happened while away.
   */
  private onVisibilityChange = (): void => {
    if (document.visibilityState === 'visible') {
      this.load();
    }
  };

  ionViewWillEnter(): void {
    this.load();
    this.loadFlashes();
  }

  ngOnDestroy(): void {
    this.stopListening?.();
    this.stopVoteListening?.();
    this.unreadSub?.unsubscribe();
    document.removeEventListener('visibilitychange', this.onVisibilityChange);
  }

  load(): void {
    this.loading = true;
    this.currentPage = 1;
    this.postService.feed(this.groupId, 1).subscribe({
      next: (page) => {
        this.posts = page.data;
        this.currentPage = page.current_page;
        this.lastPage = page.last_page;
        this.loading = false;
        this.cd.detectChanges();
      },
      error: () => {
        this.loading = false;
        this.cd.detectChanges();
      },
    });
  }

  loadMore(event: Event): void {
    if (this.currentPage >= this.lastPage) {
      (event.target as HTMLIonInfiniteScrollElement).complete();
      (event.target as HTMLIonInfiniteScrollElement).disabled = true;
      return;
    }

    this.postService.feed(this.groupId, this.currentPage + 1).subscribe({
      next: (page) => {
        this.posts = [...this.posts, ...page.data];
        this.currentPage = page.current_page;
        this.lastPage = page.last_page;
        (event.target as HTMLIonInfiniteScrollElement).complete();
        this.cd.detectChanges();
      },
      error: () => (event.target as HTMLIonInfiniteScrollElement).complete(),
    });
  }

  private loadFlashes(): void {
    this.flashService.list(this.groupId).subscribe({
      next: (groups) => {
        this.flashGroups = groups;
        this.cd.detectChanges();
      },
    });
  }

  openFlashViewer(flashGroup: FlashGroup): void {
    this.router.navigate(['/groups', this.groupId, 'flashes', flashGroup.user.id]);
  }

  addFlashClick(event?: Event): void {
    event?.stopPropagation();
    if (this.uploadingFlash) return;
    this.flashFileInputRef?.nativeElement.click();
  }

  async onFlashFileSelected(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    input.value = '';
    if (!file || this.uploadingFlash) return;

    const alert = await this.alertCtrl.create({
      header: 'Nuevo flash',
      message: 'Se ve durante 24 horas. Puedes añadir un texto (opcional).',
      inputs: [{ name: 'caption', type: 'text', placeholder: 'Escribe algo...' }],
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        { text: 'Publicar', handler: (data) => this.publishFlash(file, data?.caption) },
      ],
    });
    await alert.present();
  }

  private publishFlash(file: File, caption?: string): void {
    this.uploadingFlash = true;
    this.flashService.uploadImage(file).subscribe({
      next: (res) => {
        this.flashService.create(this.groupId, { image_url: res.url, caption: caption?.trim() || undefined }).subscribe({
          next: () => {
            this.uploadingFlash = false;
            this.loadFlashes();
          },
          error: async (err) => {
            this.uploadingFlash = false;
            this.cd.detectChanges();
            await this.showError('No se pudo publicar el flash', err);
          },
        });
      },
      error: async (err) => {
        this.uploadingFlash = false;
        this.cd.detectChanges();
        await this.showError('No se pudo subir la foto', err);
      },
    });
  }

  onFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    this.selectedImage = file;
    this.selectedImagePreviewUrl = file ? URL.createObjectURL(file) : null;
  }

  clearSelectedImage(): void {
    this.selectedImage = null;
    this.selectedImagePreviewUrl = null;
  }

  async publish(): Promise<void> {
    const body = this.newPostBody.trim();
    if ((!body && !this.selectedImage) || this.posting) return;

    this.posting = true;

    const afterUpload = (imagePath?: string) => {
      this.postService
        .create(this.groupId, {
          body: body || undefined,
          image_path: imagePath,
          is_anonymous: this.isAnonymous,
        })
        .subscribe({
          next: (post) => {
            if (!this.posts.some((existingPost) => existingPost.id === post.id)) {
              this.posts = [post, ...this.posts];
            }
            this.newPostBody = '';
            this.isAnonymous = false;
            this.clearSelectedImage();
            this.posting = false;
            this.uploadingImage = false;
            this.cd.detectChanges();
          },
          error: async (err) => {
            this.posting = false;
            this.uploadingImage = false;
            this.cd.detectChanges();
            await this.showError('No se pudo publicar', err);
          },
        });
    };

    if (this.selectedImage) {
      this.uploadingImage = true;
      this.postService.uploadImage(this.selectedImage).subscribe({
        next: (res) => afterUpload(res.url),
        error: async (err) => {
          this.posting = false;
          this.uploadingImage = false;
          this.cd.detectChanges();
          await this.showError('No se pudo subir la foto', err);
        },
      });
    } else {
      afterUpload();
    }
  }

  private async showError(header: string, err: any): Promise<void> {
    const alert = await this.alertCtrl.create({
      header,
      message: err?.error?.message ?? 'Inténtalo de nuevo.',
      buttons: ['OK'],
    });
    await alert.present();
  }

  toggleLike(post: Post): void {
    const action = post.liked_by_me
      ? this.postService.unlike(post.id)
      : this.postService.like(post.id);

    action.subscribe({
      next: (res) => {
        post.likes_count = res.likes_count;
        post.liked_by_me = !post.liked_by_me;
        this.cd.detectChanges();
      },
    });
  }

  respondToVote(post: Post, optionIndex: number): void {
    if (!post.vote || post.vote.is_expired) return;

    this.voteService.respond(post.vote.id, optionIndex).subscribe({
      next: (updated) => {
        post.vote = {
          ...post.vote!,
          tally: updated.tally,
          total_responses: updated.total_responses,
          my_response: updated.my_response,
          is_expired: updated.is_expired,
        };
        this.cd.detectChanges();
      },
    });
  }

  votePercentage(vote: PostVote, optionIndex: number): number {
    if (!vote.total_responses) return 0;
    return Math.round((vote.tally[optionIndex] / vote.total_responses) * 100);
  }

  async showLikers(post: Post): Promise<void> {
    if (!post.likes?.length) return;

    const names = post.likes.map((like) => like.user?.name ?? 'Alguien');
    const alert = await this.alertCtrl.create({
      header: 'Le ha gustado a',
      message: names.join('<br>'),
      buttons: ['Cerrar'],
    });
    await alert.present();
  }

  likersSummary(post: Post): string {
    const names = (post.likes ?? []).map((like) => like.user?.nickname || like.user?.name || 'Alguien');
    if (names.length === 0) return '';
    if (names.length <= 2) return `Le gusta a ${names.join(' y ')}`;
    return `Le gusta a ${names[0]}, ${names[1]} y ${names.length - 2} más`;
  }

  toggleCommentBox(post: Post): void {
    this.openCommentBoxFor = this.openCommentBoxFor === post.id ? null : post.id;
    this.expandedComments.add(post.id);
    this.newCommentBody = '';
  }

  visibleComments(post: Post): Comment[] {
    const comments = post.comments ?? [];
    return this.expandedComments.has(post.id) ? comments : comments.slice(0, 2);
  }

  hasHiddenComments(post: Post): boolean {
    return !this.expandedComments.has(post.id) && (post.comments?.length ?? 0) > 2;
  }

  showAllComments(post: Post): void {
    this.expandedComments.add(post.id);
    this.cd.detectChanges();
  }

  canDeleteComment(comment: Comment): boolean {
    return comment.user_id === this.currentUserId || this.isAdmin;
  }

  async deleteComment(post: Post, comment: Comment): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: '¿Borrar comentario?',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Borrar',
          role: 'destructive',
          handler: () => {
            this.postService.deleteComment(comment.id).subscribe({
              next: () => {
                post.comments = (post.comments ?? []).filter((item) => item.id !== comment.id);
                this.cd.detectChanges();
              },
            });
          },
        },
      ],
    });
    await alert.present();
  }

  submitComment(post: Post): void {
    const body = this.newCommentBody.trim();
    if (!body) return;

    this.postService.comment(post.id, body).subscribe({
      next: (comment) => {
        post.comments = [comment, ...(post.comments ?? [])];
        this.newCommentBody = '';
        this.openCommentBoxFor = null;
        this.cd.detectChanges();
      },
      error: async (err) => {
        this.cd.detectChanges();
        await this.showError('No se pudo publicar el comentario', err);
      },
    });
  }

  async deletePost(post: Post): Promise<void> {
    const alert = await this.alertCtrl.create({
      header: '¿Borrar publicación?',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Borrar',
          role: 'destructive',
          handler: () => {
            this.postService.delete(post.id).subscribe({
              next: () => {
                this.posts = this.posts.filter((p) => p.id !== post.id);
                this.cd.detectChanges();
              },
            });
          },
        },
      ],
    });
    await alert.present();
  }

  /** Matches PostPolicy::delete() — own post, but only within 30 minutes of posting; admins can always delete. */
  canDelete(post: Post): boolean {
    if (this.isAdmin) return true;
    if (!post.is_mine) return false;

    const ageMinutes = (Date.now() - new Date(post.created_at).getTime()) / 60000;
    return ageMinutes <= 30;
  }

  canReport(post: Post): boolean {
    return !post.is_mine;
  }

  canReportComment(comment: Comment): boolean {
    return comment.user_id !== this.currentUserId;
  }

  async reportPost(post: Post): Promise<void> {
    await this.moderationUi.promptReport(this.groupId, 'post', post.id);
  }

  async reportComment(comment: Comment): Promise<void> {
    await this.moderationUi.promptReport(this.groupId, 'comment', comment.id);
  }

  async blockAuthor(userId: number | null, name: string): Promise<void> {
    if (!userId) return;
    await this.moderationUi.confirmBlock(userId, name, () => {
      this.posts = this.posts.filter((p) => p.user_id !== userId);
      this.cd.detectChanges();
    });
  }

  initials(name: string): string {
    return name
      .split(' ')
      .filter(Boolean)
      .slice(0, 2)
      .map((part) => part[0]?.toUpperCase() ?? '')
      .join('');
  }

  openLightbox(url: string): void {
    this.lightboxUrl = url;
  }

  closeLightbox(): void {
    this.lightboxUrl = null;
  }
}
