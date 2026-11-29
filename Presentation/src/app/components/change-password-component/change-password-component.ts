import { Component, inject, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { Router } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, FormRoot, maxLength, minLength, required, RootFieldContext, validate } from '@angular/forms/signals';
import { UsuarioService } from '../../shared/services/usuario-service';
import { CambioPasswordInput } from '../../shared/models/usuario-model';
import { DialogoGeneral } from '../forms/dialogo-general/dialogo-general';

@Component({
  imports: [MatCardModule, MatButtonModule, MatDialogModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField],
  selector: 'app-change-password-component',
  styleUrl: './change-password-component.css',
  templateUrl: './change-password-component.html',
})
export class ChangePasswordComponent {
  private readonly srvUsuario = inject(UsuarioService);
  private readonly router = inject(Router);
  dialog = inject(MatDialog);

  objPassword = signal<CambioPasswordInput>({
    password_actual: '',
    password_nueva: '',
    password_confirmacion: ''
  });

  frmPassword = form(this.objPassword, (s) => {
    required(s.password_actual, {message: 'La contraseña actual es requerida'});

    required(s.password_nueva, {message: 'La nueva contraseña es requerida'});
    minLength(s.password_nueva, 8, {message: 'La contraseña debe tener al menos 8 caracteres'});
    maxLength(s.password_nueva, 64, {message: 'La contraseña no puede tener más de 64 caracteres'});
    validate(s.password_nueva, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
      const value = context.value();
      if (value && value === this.objPassword().password_actual) {
        return { kind: 'igual', message: 'La nueva contraseña debe ser distinta de la actual' };
      }
      return !value || /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/.test(value)
        ? null
        : { kind: 'pattern', message: 'La contraseña debe incluir mayúscula, minúscula, número y símbolo (#$@*)' };
    });

    required(s.password_confirmacion, {message: 'La confirmación es requerida'});
    validate(s.password_confirmacion, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
      return context.value() !== this.objPassword().password_nueva
        ? { kind: 'coincide', message: 'La confirmación no coincide con la nueva contraseña' }
        : null;
    });
  }, {
    submission: {
      action: async () => {
        this.guardar();
      }
    }
  });

  private alertar(icono: string, mensaje: string, textoAceptar: string) {
    return this.dialog.open(DialogoGeneral, {
      width: '30vw',
      maxWidth: '20rem',
      data: {
        icono: icono,
        texto: mensaje,
        textoAceptar: textoAceptar
      }
    });
  }

  private guardar() {
    this.srvUsuario.cambiarPassword(this.objPassword()).subscribe({
      complete: () => {
        this.alertar('check', 'Contraseña actualizada', ' Aceptar ')
          .afterClosed().subscribe(() => this.router.navigate(['/home']));
      },
      error: (error: HttpErrorResponse) => {
        const mensaje = typeof error.error?.error === 'string'
          ? error.error.error
          : error.error?.errors ? Object.values(error.error.errors).join(' ') : 'No se pudo cambiar la contraseña';
        this.alertar('error', mensaje, ' Aceptar ');
      }
    });
  }

  onCancel() {
    this.router.navigate(['/home']);
  }
}
