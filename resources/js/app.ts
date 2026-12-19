import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = 'SICOP';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#ECC254',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();

// Enter en una casilla de formulario pasa a la siguiente; en la última, al botón de enviar.
document.addEventListener('keydown', (evento) => {
    const campo = evento.target;

    if (
        evento.key !== 'Enter' ||
        evento.isComposing ||
        !(
            campo instanceof HTMLInputElement ||
            campo instanceof HTMLSelectElement
        ) ||
        ['checkbox', 'radio', 'file', 'submit', 'button'].includes(
            campo.type,
        ) ||
        !campo.form
    ) {
        return;
    }

    const siguientes = Array.from(campo.form.elements).filter(
        (elemento): elemento is HTMLElement =>
            elemento instanceof HTMLElement &&
            !elemento.matches(':disabled, [readonly], [type="hidden"]') &&
            elemento.tabIndex >= 0 &&
            elemento.offsetParent !== null,
    );
    const siguiente = siguientes[siguientes.indexOf(campo) + 1];

    if (siguiente) {
        evento.preventDefault();
        siguiente.focus();
    }
});
