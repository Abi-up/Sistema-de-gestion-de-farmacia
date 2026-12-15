const settingsForm = document.querySelector('[data-pharmacy-settings]');
if (settingsForm) {
    const phone = settingsForm.elements.telefono;
    const address = settingsForm.elements.direccion;
    const hours = settingsForm.elements.horario;
    const validateSettings = () => {
        const digits = phone.value.replace(/\D/g, '');
        phone.setCustomValidity(/^\+?[0-9 ()-]+$/.test(phone.value) && digits.length >= 10 && digits.length <= 15 && !/^(\d)\1+$/.test(digits) ? '' : 'Ingresa un teléfono válido de entre 10 y 15 dígitos.');
        address.setCustomValidity(address.value.trim().length >= 12 && /\p{L}{3}/u.test(address.value) && /\p{L}.*\s.*\p{L}/u.test(address.value) ? '' : 'Describe una dirección completa con calle y localidad o colonia.');
        const match = hours.value.match(/^([01]\d|2[0-3]):([0-5]\d) - ([01]\d|2[0-3]):([0-5]\d)$/);
        hours.setCustomValidity(match && hours.value.slice(0, 5) < hours.value.slice(8) ? '' : 'Usa HH:MM - HH:MM con cierre posterior a la apertura, por ejemplo 09:00 - 18:00.');
    };
    settingsForm.addEventListener('input', validateSettings);
    validateSettings();
}
