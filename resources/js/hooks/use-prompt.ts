import { useCallback, useRef, useState } from 'react';

/**
 * Await a dialog's answer: `const scope = await ask(request)`. The dialog renders from
 * `request` (null when closed) and calls `answer(value)` once.
 */
export function usePrompt<Request, Answer>() {
    const [request, setRequest] = useState<Request | null>(null);
    const resolver = useRef<((answer: Answer) => void) | null>(null);

    const ask = useCallback(
        (next: Request) =>
            new Promise<Answer>((resolve) => {
                resolver.current = resolve;
                setRequest(next);
            }),
        [],
    );

    const answer = useCallback((value: Answer) => {
        resolver.current?.(value);
        resolver.current = null;
        setRequest(null);
    }, []);

    return { request, ask, answer };
}
