import { ChangeDetectorRef, Component, OnInit } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { AlertController } from '@ionic/angular';
import { Post } from '../../core/models/post.model';
import { PostService } from '../../core/services/post.service';
import { AuthService } from '../../core/services/auth.service';
import { GroupService } from '../../core/services/group.service';

@Component({
  selector: 'app-group-posts-archive',
  templateUrl: './group-posts-archive.page.html',
  styleUrls: ['./group-posts-archive.page.scss'],
  standalone: false,
})
export class GroupPostsArchivePage implements OnInit {
  groupId = Number(this.route.snapshot.paramMap.get('id'));
  posts: Post[] = [];
  loading = true;
  currentUserId: number | null = null;
  groupName = 'Grupo';
  isAdmin = false;

  /** Only reachable from "Info y ajustes del grupo" — defaultHref="." doesn't resolve to a real route, so back would silently do nothing. */
  get backHref(): string {
    return `/groups/${this.groupId}/group`;
  }

  private currentPage = 1;
  private lastPage = 1;

  constructor(
    private route: ActivatedRoute,
    private postService: PostService,
    private auth: AuthService,
    private groupService: GroupService,
    private alertCtrl: AlertController,
    private cd: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    this.groupService.get(this.groupId).subscribe((group) => {
      this.groupName = group.name;
      this.isAdmin = group.pivot?.role === 'admin';
      this.cd.detectChanges();
    });
    this.auth.currentUser$.subscribe((user) => {
      this.currentUserId = user?.id ?? null;
    });
    this.load();
  }

  load(): void {
    this.loading = true;
    this.postService.archive(this.groupId, 1).subscribe({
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

    this.postService.archive(this.groupId, this.currentPage + 1).subscribe({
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

  toggleLike(post: Post): void {
    const action = post.liked_by_me ? this.postService.unlike(post.id) : this.postService.like(post.id);
    action.subscribe({
      next: (res) => {
        post.likes_count = res.likes_count;
        post.liked_by_me = !post.liked_by_me;
        this.cd.detectChanges();
      },
    });
  }

  async showLikers(post: Post): Promise<void> {
    if (!post.likes?.length) return;
    const names = post.likes.map((like) => like.user?.nickname || like.user?.name || 'Alguien');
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

  /** Matches PostPolicy::delete() — own post, but only within 30 minutes of posting; admins can always delete. */
  canDelete(post: Post): boolean {
    if (this.isAdmin) return true;
    if (!post.is_mine) return false;

    const ageMinutes = (Date.now() - new Date(post.created_at).getTime()) / 60000;
    return ageMinutes <= 30;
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
}
