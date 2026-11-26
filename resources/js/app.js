import './bootstrap';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Swal from 'sweetalert2';

window.Swal = Swal;
// To be used to load the emoji-picker-element file when the conversation is opened only(code splitting)
// You will see a separate file generated when buildng the app for production which contains the emoji-picker-element
window.loadEmojiPicker = function() {
    return import('emoji-picker-element');
};

Alpine.store('sidebar', {
    isOpen: false,
    toggle() {
        this.isOpen = !this.isOpen;
    },
});

function initializeTheme() {
    let savedTheme = null;

    try {
        savedTheme = localStorage.getItem('theme');
    } catch (error) {
        // Use the system preference when browser storage is unavailable.
    }

    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = savedTheme === 'dark' || (savedTheme !== 'light' && prefersDark);

    document.documentElement.classList.toggle('dark', isDark);
    window.dispatchEvent(new CustomEvent('theme-updated', { detail: { isDark } }));
}

initializeTheme();
document.addEventListener('livewire:navigated', initializeTheme);

Livewire.start();