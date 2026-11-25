import { Component, OnInit } from '@angular/core';
import { FormBuilder, Validators } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { LoadingController, AlertController } from '@ionic/angular';
import { PENDING_INVITE_KEY } from '../../core/models/pending-invite';
import { AuthService } from '../../core/services/auth.service';
import { GroupService } from '../../core/services/group.service';

@Component({
  selector: 'app-group-join',
  templateUrl: './group-join.page.html',
  styleUrls: ['./group-join.page.scss'],
  standalone: false,
})
export class GroupJoinPage implements OnInit {
  form = this.fb.group({
    code: ['', [Validators.required, Validators.maxLength(12)]],
  });

  /** True once we know a deep-linked code needs an account first — shows the login/register prompt instead of the form. */
  needsAuth = false;

  private joining = false;
  private joined = false;

  constructor(
    private fb: FormBuilder,
    private groupService: GroupService,
    private auth: AuthService,
    private route: ActivatedRoute,
    private router: Router,
    private loadingCtrl: LoadingController,
    private alertCtrl: AlertController
  ) {}

  ngOnInit(): void {
    this.checkAuthAndJoin();
  }

  /**
   * Ionic's router outlet caches visited pages for the swipe-back gesture,
   * so going to /auth/register or /auth/login and back here often REUSES
   * this same page instance instead of creating a fresh one — ngOnInit
   * never fires again, leaving a stale "needsAuth" prompt forever even
   * after the user has logged in. ionViewWillEnter fires every time the
   * page becomes active again, cached or not, so it re-checks auth state
   * and finishes the join automatically once they're signed in.
   */
  ionViewWillEnter(): void {
    this.checkAuthAndJoin();
  }

  private checkAuthAndJoin(): void {
    if (this.joined || this.joining) return;

    const code = this.route.snapshot.paramMap.get('code');
    if (!code) return;

    this.form.patchValue({ code: code.toUpperCase() });

    if (this.auth.isAuthenticated()) {
      this.needsAuth = false;
      this.submit();
      return;
    }

    sessionStorage.setItem(PENDING_INVITE_KEY, code);
    this.needsAuth = true;
  }

  async submit(): Promise<void> {
    if (this.form.invalid || this.joining || this.joined) {
      this.form.markAllAsTouched();
      return;
    }

    this.joining = true;
    const loading = await this.loadingCtrl.create({ message: 'Uniéndote...' });
    await loading.present();

    this.groupService.join(this.form.value.code!).subscribe({
      next: async (group) => {
        this.joined = true;
        this.joining = false;
        await loading.dismiss();
        sessionStorage.removeItem(PENDING_INVITE_KEY);
        this.router.navigate(['/groups', group.id], { replaceUrl: true });
      },
      error: async (err) => {
        this.joining = false;
        await loading.dismiss();

        // Already a member (e.g. this same link was used once before) —
        // that's effectively success, not an error worth showing.
        if (err?.status === 409) {
          this.joined = true;
          sessionStorage.removeItem(PENDING_INVITE_KEY);
          this.router.navigateByUrl('/groups', { replaceUrl: true });
          return;
        }

        const alert = await this.alertCtrl.create({
          header: 'Ups',
          message: err?.error?.message ?? 'Código no válido.',
          buttons: ['OK'],
        });
        await alert.present();
      },
    });
  }
}
