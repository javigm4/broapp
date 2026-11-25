import { Injectable } from '@angular/core';
import {
  HttpErrorResponse,
  HttpEvent,
  HttpHandler,
  HttpInterceptor,
  HttpRequest,
} from '@angular/common/http';
import { Observable, throwError } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { Router } from '@angular/router';
import { AuthService } from '../services/auth.service';

@Injectable()
export class AuthInterceptor implements HttpInterceptor {
  constructor(private auth: AuthService, private router: Router) {}

  intercept(req: HttpRequest<unknown>, next: HttpHandler): Observable<HttpEvent<unknown>> {
    const token = this.auth.getToken();

    const authorized = token
      ? req.clone({ setHeaders: { Authorization: `Bearer ${token}` } })
      : req;

    return next.handle(authorized).pipe(
      catchError((error: unknown) => {
        if (token && error instanceof HttpErrorResponse && error.status === 401) {
          this.auth.handleUnauthorized();
          void this.router.navigateByUrl('/auth/login', { replaceUrl: true });
        }

        // Safety net for any call that slips through before the login/register redirect catches
        // it (e.g. a deep link straight into a group page, or verification status changing
        // server-side mid-session) — the backend flags this case distinctly from an ordinary 403.
        if (
          token &&
          error instanceof HttpErrorResponse &&
          error.status === 403 &&
          error.error?.email_verification_required &&
          !this.router.url.startsWith('/auth/verify-email')
        ) {
          void this.router.navigateByUrl('/auth/verify-email', { replaceUrl: true });
        }

        return throwError(() => error);
      })
    );
  }
}
