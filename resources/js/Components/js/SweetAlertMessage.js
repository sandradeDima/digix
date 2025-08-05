

export default {

    async mostrarMensajeConfirmacion(callBackFunction) {
        let resp = false;
        await Swal.fire({
            title: '¿Estas seguro de eliminar este registro?',
            text: "No podras revertir esto!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            // confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar!',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                resp = true;
            }
            if (result.isDismissed) {
                resp = false;
            }

        });
        return resp;
    },
    async accion_con_confirmation(title, text = "No podras revertir esto!",btnConfirm = true, icon = 'warning') {
        let resp = false;
        await Swal.fire({
            title: title,
            html: text,
            icon: icon,
            showCancelButton: true,
            showConfirmButton: btnConfirm,
            confirmButtonColor: '#28a745',
            // confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, ejecutar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                resp = true;
            }
            if (result.isDismissed) {
                resp = false;
            }

        });
        return resp;
    },
    async erp_register_confirmation() {
        let resp = false;
        await Swal.fire({
            title: '¿Estas seguro de  registrar en el ERP?',
            text: "No podras revertir esto!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#000000',
            // confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, ERP!',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                resp = true;
            }
            if (result.isDismissed) {
                resp = false;
            }

        });
        return resp;
    },
    showSweetMessage(success, message) {
        Swal.fire({
            title: success ? '¡Éxito!' : '¡Error!',
            text: message,
            icon: success ? 'success' : 'error',
            confirmButtonText: 'Aceptar',
        });
    },


    mostrarMensajeAlerta(resp, mensaje) {
        if (resp === true) {
            Swal.fire({
                confirmButtonColor: '#2D3748',
                title: "Éxito!",
                text: mensaje ? mensaje : 'Se ha ejecutado correctamente.',
                icon: "success",
                type: "success"
            })
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                html: mensaje ? mensaje : 'Ha ocurrido un error inesperado.',
                confirmButtonColor: '#2D3748',
            })

        }
    },
    mostrarMensajeErrorAlerta(  mensaje) {

          Swal.fire({
                icon: 'error',
                title: 'Error',
                html:   mensaje,
                confirmButtonColor: '#007bff',
            })
       
    },

}
