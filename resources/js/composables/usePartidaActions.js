// composables/usePartidaActions.js
import axios from "axios";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";

export function usePartidaActions(reloadPage) {

    const apiCall = async (url, data, successMsg) => {
        try {
            const resp = await axios.post(url, data);
            console.log("resp apiCall", resp);
            if (resp.data.code === 200 || resp.status === 200) {
                Sweetpage_message.toast_success(successMsg || resp.data.message, resp.data.icon);
                reloadPage();
                return true;
            }
            Sweetpage_message.show_message_alert(false, resp.data.message);
        } catch (error) {
            Sweetpage_message.show_message_alert(false, error.response?.data?.message || "Error de servidor");
        }
        return false;
    };

    return { apiCall };
}