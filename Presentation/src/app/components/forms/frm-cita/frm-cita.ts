import { Component, signal, inject, OnInit } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatDividerModule } from '@angular/material/divider';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { CitaCreateInput, CitaModel, OpcionCatalogo } from '../../../shared/models/cita-model';
import { form, FormField, FormRoot, maxLength, required, RootFieldContext, validate } from '@angular/forms/signals';

interface CitaDialogData {
  title: string;
  data?: CitaModel;
  pacientes: OpcionCatalogo[];
  medicos: OpcionCatalogo[];
}

type CitaForm = {
  paciente_id: string;
  medico_id: string;
  fecha_hora: string;
  motivo: string;
};

@Component({
  imports: [
    MatDialogModule, MatDividerModule, MatButtonModule, MatFormFieldModule, MatInputModule,
    FormRoot, FormField
  ],
  selector: 'app-frm-cita',
  styleUrl: './frm-cita.css',
  templateUrl: './frm-cita.html',
})
export class FrmCita implements OnInit {
  titulo: string = "";
  private readonly dialogRef = inject(MatDialogRef<FrmCita, CitaCreateInput | undefined>);
  readonly data = inject<CitaDialogData>(MAT_DIALOG_DATA);

  objCita = signal<CitaForm>({
    paciente_id: '',
    medico_id: '',
    fecha_hora: '',
    motivo: ''
  });

  frmCita = form(this.objCita, (s) => {
    required(s.paciente_id, {message: "El paciente es requerido"});
    required(s.medico_id, {message: "El médico es requerido"});

    required(s.fecha_hora, {message: "La fecha y hora son requeridas"});
    validate(s.fecha_hora, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
      const value = context.value();
      return value && new Date(value) <= new Date()
        ? { kind: 'pasado', message: 'La fecha y hora deben ser posteriores a la actual' }
        : null;
    });

    maxLength(s.motivo, 500, {message: "El motivo no puede tener más de 500 caracteres"});
  }, {
    submission: {
      action: async () => {
        this.dialogRef.close(this.aCita());
      }
    }
  });

  private aCita(): CitaCreateInput {
    const cita = this.objCita();
    return {
      paciente_id: Number(cita.paciente_id),
      medico_id: Number(cita.medico_id),
      fecha_hora: cita.fecha_hora.slice(0, 16).replace('T', ' ') + ':00',
      motivo: cita.motivo.trim() === '' ? null : cita.motivo.trim()
    };
  }

  ngOnInit() : void {
    this.titulo = this.data.title;
    if (this.data.data) {
      this.objCita.set({
        paciente_id: this.data.data.paciente_id?.toString() ?? '',
        medico_id: this.data.data.medico_id?.toString() ?? '',
        fecha_hora: this.data.data.fecha_hora.slice(0, 16).replace(' ', 'T'),
        motivo: this.data.data.motivo ?? ''
      });
    }
  }
}
