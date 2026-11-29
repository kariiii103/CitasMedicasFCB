import { inject, Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { CambioPasswordInput, ResetPasswordInput } from '../models/usuario-model';
import { environment } from '../../../environments/environment';

const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class UsuarioService {
  private readonly http = inject(HttpClient);

  cambiarPassword(datos: CambioPasswordInput) {
    return this.http.patch<any>(`${_SERVIDOR}/usuarios/password`, datos);
  }

  resetearPassword(usuarioId: number, datos: ResetPasswordInput) {
    return this.http.patch<any>(`${_SERVIDOR}/usuarios/reset-password/${usuarioId}`, datos);
  }
}
