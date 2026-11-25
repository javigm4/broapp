import { Component, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { AuthService } from '../../core/services/auth.service';

@Component({
  selector: 'app-email-verified',
  templateUrl: './email-verified.page.html',
  styleUrls: ['./email-verified.page.scss'],
  standalone: false,
})
export class EmailVerifiedPage implements OnInit {
  ok = false;

  constructor(private route: ActivatedRoute, private router: Router, private auth: AuthService) {}

  ngOnInit(): void {
    this.ok = this.route.snapshot.queryParamMap.get('status') === 'ok';

    // If this device is still logged in as the account that just got verified, refresh the
    // cached user so the rest of the app (and the gate, if they go back to it) sees it immediately.
    if (this.ok && this.auth.isAuthenticated()) {
      this.auth.getMe().subscribe();
    }
  }

  continue(): void {
    this.router.navigateByUrl(this.auth.isAuthenticated() ? '/groups' : '/auth/login', { replaceUrl: true });
  }
}
