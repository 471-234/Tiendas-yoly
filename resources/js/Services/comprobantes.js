
import { ref } from 'vue';
import api from './auth.js';

export function usarDescargaComprobante() {

    const descargando = ref(null);
    const errorDescarga = ref('');

    async function descargarComprobante(pago) {

        if (!pago?.comprobante || descargando.value !== null) return;

        descargando.value = pago.id;
        errorDescarga.value = '';

        try {

            const respuesta = await api.get(
                `/pagos/${pago.id}/comprobante`,
                {
                    responseType: 'blob',
                    headers: {
                        Accept: 'application/json'
                    }
                }
            );

            const extension = String(pago.comprobante)
                .split('.')
                .pop()
                .toLowerCase();

            const permitidas = ['jpg', 'jpeg', 'png', 'pdf'];

            const nombre = `comprobante-pago-${pago.id}.${
                permitidas.includes(extension) ? extension : 'bin'
            }`;

            const url = URL.createObjectURL(respuesta.data);

            const enlace = document.createElement('a');

            enlace.href = url;
            enlace.download = nombre;

            document.body.appendChild(enlace);

            try {
                enlace.click();
            } finally {
                enlace.remove();

                setTimeout(() => {
                    URL.revokeObjectURL(url);
                }, 1000);
            }

        } catch (e) {

            const estado = e.response?.status;

            errorDescarga.value = ({
                401: 'Tu sesión ha expirado. Iniciá sesión nuevamente.',
                403: 'No tenés permiso para descargar este comprobante.',
                404: 'El comprobante no está disponible.'
            })[estado] || 'No se pudo descargar el comprobante. Intentá nuevamente.';

        } finally {
            descargando.value = null;
        }
    }

    return {
        descargando,
        errorDescarga,
        descargarComprobante
    };
}
