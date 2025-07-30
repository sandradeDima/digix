import Constantes from "./Constantes";
export default {
  validarIdRequerido(val, ctx, z) {
    const parsed = parseInt(val);
    if (isNaN(parsed)) {
      ctx.addIssue({
        code: z.ZodIssueCode.custom,
        message: Constantes.MENSAJE_VALIDACION.REQUERIDO,
      });
      return z.NEVER;
    }
    return parsed;
  }
}
