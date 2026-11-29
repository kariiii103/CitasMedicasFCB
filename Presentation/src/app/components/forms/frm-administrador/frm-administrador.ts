import { Component, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { AdministradorCreateInput, AdministradorModel, AdministradorUpdateInput } from '../../../shared/models/administrador-model';
import { form, FormField, FormRoot, maxLength, minLength, required, RootFieldContext, SchemaPath, validate } from '@angular/forms/signals';

function matchesPattern(
  field: SchemaPath<string>,
  pattern: RegExp,
  message: string,
  optional = false,
) {
  return validate(field, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
    const value = context.value();
    return (optional && !value) || pattern.test(value)
      ? null
      : { kind: 'pattern', message };
  });
}

interface AdministradorDialogData {
  title: string;
  data?: AdministradorModel;
}

@Component({
  imports: [
    MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField
  ],
  selector: 'app-frm-administrador',
  styleUrl: './frm-administrador.css',
  templateUrl: './frm-administrador.html',
})
export class FrmAdministrador implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmAdministrador, AdministradorCreateInput | AdministradorUpdateInput | undefined>);
  private readonly data = inject<AdministradorDialogData>(MAT_DIALOG_DATA);
  readonly isEditing = this.data.data !== undefined;

  objAdministrador = signal<AdministradorCreateInput>({
    nombre_completo: '',
    username: '',
    password: ''
  });

  frmAdministrador = form(this.objAdministrador, (s) => {
    required(s.nombre_completo, {message: "El nombre es requerido"});
    minLength(s.nombre_completo, 11, {message: "El nombre debe tener al menos 11 caracteres"});
    maxLength(s.nombre_completo, 150, {message: "El nombre no puede tener más de 150 caracteres"});
    matchesPattern(s.nombre_completo, /^[A-Za-zÑñÁÉÍÓÚáéíóú]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóú]{2,}){1,3}$/, "Formato de nombre inválido");

    required(s.username, {message: 'Nombre de usuario es requerido'});
    validate(s.username, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
      const value = context.value();
      if (this.isEditing && value === this.data.data?.username) {
        return null;
      }
      return /^[a-z0-9]{8,16}$/.test(value)
        ? null
        : { kind: 'pattern', message: 'El usuario debe tener entre 8 y 16 letras minúsculas o números' };
    });

    if (!this.isEditing) {
      required(s.password!, {message: 'Contraseña es requerido'});
      minLength(s.password!, 8, {message: "La contraseña debe tener al menos 8 caracteres"});
      maxLength(s.password!, 64, {message: "La contraseña no puede tener más de 64 caracteres"});
      matchesPattern(s.password!, /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/, "La contraseña debe incluir mayúscula, minúscula, número y símbolo (#$@*)");
    }
  }, {
    submission: {
      action: async () => {
        this.dialogRef.close(this.isEditing ? this.cambios() : this.objAdministrador());
      }
    }
  });

  private cambios(): AdministradorUpdateInput {
    const administrador = this.objAdministrador();
    return administrador.username === this.data.data?.username
      ? { nombre_completo: administrador.nombre_completo }
      : { nombre_completo: administrador.nombre_completo, username: administrador.username };
  }

  ngOnInit() : void {
    this.titulo = this.data.title;
    if (this.data.data) {
      this.objAdministrador.set({
        nombre_completo: this.data.data.nombre_completo,
        username: this.data.data.username,
        password: ''
      });
    }
  }
}
