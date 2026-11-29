import { Component, inject, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { form, FormField, FormRoot, maxLength, minLength, required, RootFieldContext, validate } from '@angular/forms/signals';
import { UsuarioService } from '../../../shared/services/usuario-service';

interface ResetPasswordDialogData {
  usuarioId: number;
  nombre: string;
}

type ResetForm = {
  password: string;
  confirmacion: string;
};

@Component({
  imports: [
    MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField
  ],
  selector: 'app-frm-reset-password',
  styleUrl: './frm-reset-password.css',
  templateUrl: './frm-reset-password.html',
})
export class FrmResetPassword {
  private readonly dialogRef = inject(MatDialogRef<FrmResetPassword, boolean>);
  private readonly srvUsuario = inject(UsuarioService);
  readonly data = inject<ResetPasswordDialogData>(MAT_DIALOG_DATA);
  error = signal('');

  objReset = signal<ResetForm>({
    password: '',
    confirmacion: ''
  });

  frmReset = form(this.objReset, (s) => {
    required(s.password, {message: 'La contraseña temporal es requerida'});
    minLength(s.password, 8, {message: 'La contraseña debe tener al menos 8 caracteres'});
    maxLength(s.password, 64, {message: 'La contraseña no puede tener más de 64 caracteres'});
    validate(s.password, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
      const value = context.value();
      return !value || /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/.test(value)
        ? null
        : { kind: 'pattern', message: 'La contraseña debe incluir mayúscula, minúscula, número y símbolo (#$@*)' };
    });

    required(s.confirmacion, {message: 'La confirmación es requerida'});
    validate(s.confirmacion, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
      return context.value() !== this.objReset().password
        ? { kind: 'coincide', message: 'La confirmación no coincide' }
        : null;
    });
  }, {
    submission: {
      action: async () => {
        this.restablecer();
      }
    }
  });

  private restablecer() {
    this.error.set('');
    this.srvUsuario.resetearPassword(this.data.usuarioId, { password: this.objReset().password }).subscribe({
      complete: () => this.dialogRef.close(true),
      error: (error: HttpErrorResponse) => {
        this.error.set(typeof error.error?.error === 'string'
          ? error.error.error
          : error.error?.errors ? Object.values(error.error.errors).join(' ') : 'No se pudo restablecer la contraseña');
      }
    });
  }
}
