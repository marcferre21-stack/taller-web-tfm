import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthService } from './auth.service';

/** Només deixa entrar al panell el personal del taller (administrador o mecànic). */
export const adminGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  return auth.isStaff() ? true : inject(Router).createUrlTree(['/acces']);
};

/** Seccions només per a l'administrador (serveis i comptes): el mecànic torna al panell de cites. */
export const adminOnlyGuard: CanActivateFn = () => {
  const auth = inject(AuthService);
  const router = inject(Router);
  if (!auth.isStaff()) return router.createUrlTree(['/acces']);
  return auth.isAdmin() ? true : router.createUrlTree(['/admin']);
};
