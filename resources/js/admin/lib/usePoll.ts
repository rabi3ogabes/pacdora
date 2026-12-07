import { useEffect, useRef } from 'react';

/** Calls `tick` every `ms` while `active`; skips ticks while the tab is hidden. */
export function usePoll(active: boolean, ms: number, tick: () => void) {
    const saved = useRef(tick);
    saved.current = tick;
    useEffect(() => {
        if (!active) return;
        const timer = window.setInterval(() => { if (!document.hidden) saved.current(); }, ms);
        return () => window.clearInterval(timer);
    }, [active, ms]);
}
