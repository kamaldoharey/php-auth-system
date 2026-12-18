/**
 * Client-side helpers for the registration form.
 *
 * These checks are only for convenience (instant feedback); the server
 * re-validates everything in reg.php, because browser checks can be bypassed.
 */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('register-form');
    if (!form) return; // script is only relevant on the registration page

    const password = form.querySelector('#password');
    const confirm = form.querySelector('#password_confirm');

    // Mark the confirm field invalid while it differs from the password, so the
    // browser blocks submission and shows the message next to the field.
    const checkMatch = () => {
        confirm.setCustomValidity(
            confirm.value && confirm.value !== password.value ? 'Passwords do not match.' : ''
        );
    };

    password.addEventListener('input', checkMatch);
    confirm.addEventListener('input', checkMatch);
});
