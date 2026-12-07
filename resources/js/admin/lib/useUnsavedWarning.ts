import { router } from '@inertiajs/react';
import { useEffect } from 'react';

/** Warns before the editor loses unsaved changes, both on tab close and on in-app navigation. */
export function useUnsavedWarning(dirty: boolean) {
    useEffect(() => {
        if (!dirty) return;
        const beforeUnload = (e: BeforeUnloadEvent) => e.preventDefault();
        window.addEventListener('beforeunload', beforeUnload);
        const off = router.on('before', (event) => {
            const method = event.detail.visit.method;
            if (method === 'get' && !window.confirm('You have unsaved changes. Leave without saving?')) {
                event.preventDefault();
            }
        });
        return () => {
            window.removeEventListener('beforeunload', beforeUnload);
            off();
        };
    }, [dirty]);
}
