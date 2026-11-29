export interface CambioPasswordInput {
  password_actual: string;
  password_nueva: string;
  password_confirmacion: string;
}
export interface ResetPasswordInput {
  password: string;
}
