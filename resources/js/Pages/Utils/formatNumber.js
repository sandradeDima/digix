
export function abreviarNumero(valor) {
  if (valor >= 1_000_000) return (valor / 1_000_000).toFixed(1).replace(/\.0$/, '') + 'M';
  if (valor >= 1_000) return (valor / 1_000).toFixed(1).replace(/\.0$/, '') + 'K';
  return valor.toString();
}
export function formatearMoneda(valor) {
    return Number(valor).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

