import { Clerk } from '@clerk/clerk-js';

const root = document.querySelector('[data-clerk-root]');
if (root) {
    const status = root.querySelector('[data-clerk-status]');
    const mount = root.querySelector('[data-clerk-mount]');
    const proceed = root.querySelector('[data-clerk-continue]');
    const signout = root.querySelector('[data-clerk-signout]');
    const passwordArea = root.querySelector('[data-clerk-password]');
    const password = root.querySelector('#clerk-local-password');
    const clerk = new Clerk(root.dataset.key);
    let busy = false;
    const message = text => { status.textContent = text; };

    async function initialize() {
        try {
            await clerk.load();
            const render = () => {
                const signedIn = Boolean(clerk.session);
                if (signedIn) {
                    if (mount.childElementCount) clerk.unmountSignIn(mount);
                    message('Clerk account signed in. Continue only if this is your Academics account.');
                } else if (!mount.childElementCount) {
                    message('Sign in to your Clerk account.');
                    clerk.mountSignIn(mount, {
                        routing: 'hash',
                        signInForceRedirectUrl: window.location.origin + window.location.pathname,
                        signInFallbackRedirectUrl: window.location.origin + window.location.pathname,
                        withSignUp: false,
                    });
                }
                proceed.hidden = !signedIn;
                signout.hidden = !signedIn;
                if (passwordArea) passwordArea.hidden = !signedIn;
            };
            render();
            clerk.addListener(render);
        } catch {
            message('Secure sign-in is unavailable. Return to your existing ERP password login.');
        }
    }
    proceed.addEventListener('click', async () => {
        if (busy || !clerk.session) return;
        if (password && !password.value) {
            message('Enter your existing ERP password first.');
            return;
        }
        busy = true;
        proceed.disabled = true;
        try {
            const token = await clerk.session.getToken({ skipCache: true });
            if (!token) throw new Error('missing token');
            const response = await fetch(root.dataset.endpoint, {
                method: 'POST', credentials: 'same-origin',
                headers: {'Authorization': 'Bearer ' + token, 'Accept': 'application/json',
                    'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf},
                body: JSON.stringify(password ? {password: password.value} : {}),
            });
            const body = await response.json();
            if (!response.ok) {
                message(body.message || 'Sign-in could not be verified.');
            } else if (typeof body.redirect === 'string' && /^\/(?!\/)/.test(body.redirect)) {
                window.location.assign(body.redirect);
            } else {
                message(body.message || 'Account connected. Sign out of Clerk before using a new session.');
                proceed.hidden = true;
            }
        } catch {
            message('Sign-in could not be completed. Try your existing ERP login or switch Clerk account.');
        } finally {
            if (password) password.value = '';
            busy = false;
            proceed.disabled = false;
        }
    });
    signout.addEventListener('click', async () => {
        if (busy) return;
        try {
            await clerk.signOut({ sessionId: clerk.session?.id, redirectUrl: window.location.origin + window.location.pathname });
        } catch {
            message('Clerk sign-out could not be confirmed. Try again or return to the ERP login.');
        }
    });
    initialize();
}
