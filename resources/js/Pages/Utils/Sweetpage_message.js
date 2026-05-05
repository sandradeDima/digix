// import Swal from 'sweetalert2'

export default {

    async delete_register_confirmation() {
        let resp = false;
        await Swal.fire({
            title: '¿Estas seguro de eliminar este registro?',
            text: "No podras revertir esto!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: 'red',
            cancelButtonColor: 'darkgray',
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
    async accion_con_confirmation(title) {
        let resp = false;
        await Swal.fire({
            title: title,
            text: "No podras revertir esto!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: 'red',
            cancelButtonColor: 'darkgray',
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
    async accion_message_confirmation(title, text = 'No podras revertir esto!') {
        let resp = false;
        await Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: 'green',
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


    show_message_alert(resp, mensaje) {
        if (resp === true) {
            Swal.fire({
                confirmButtonColor: '#000000',
                title: "Éxito!",
                text: mensaje ? mensaje : 'Se ha ejecutado correctamente.',
                icon: "success",
                type: "success"
            })
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: mensaje ? mensaje : 'Ha ocurrido un error inesperado.',
                confirmButtonColor: '#000000',
            })

        }
    },
    toast_success(title, icon = "success") {
        Swal.mixin({
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 3000,
            // timerProgressBar: true,
            // didOpen: (toast) => {
            //     toast.onmouseenter = Swal.stopTimer;
            //     toast.onmouseleave = Swal.resumeTimer;
            // }
        }).fire({
            icon: icon,
            title: title ?? 'Éxito!'
        });
    },

    toast_error(title) {
        Swal.mixin({
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
            }
        }).fire({
            icon: "error",
            title: title ?? 'Oops...'
        });
    }

}
