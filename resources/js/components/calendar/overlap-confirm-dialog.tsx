import { TriangleAlert } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { Conflict } from '@/lib/api';
import { formatDate } from '@/lib/office-time';

export type OverlapRequest = { conflicts: Conflict[]; total: number };

type Props = {
    request: OverlapRequest | null;
    onAnswer: (confirmed: boolean) => void;
};

/**
 * Lists overlapping bookings (HTTP 409) and lets the admin save anyway.
 */
export function OverlapConfirmDialog({ request, onAnswer }: Props) {
    const count = request?.conflicts.length ?? 0;

    return (
        <Dialog
            open={request !== null}
            onOpenChange={(open) => !open && onAnswer(false)}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <TriangleAlert className="size-5 text-amber-500" />
                        Hay reservas que se superponen
                    </DialogTitle>
                    <DialogDescription>
                        {request && request.total > 1
                            ? `${count} de ${request.total} reservas se superponen con otras en la misma sala.`
                            : 'Ya hay una reserva en la misma sala a esa hora.'}
                    </DialogDescription>
                </DialogHeader>

                <ul className="max-h-64 space-y-2 overflow-y-auto text-sm">
                    {request?.conflicts.map((c) => (
                        <li
                            key={`${c.date}-${c.start}`}
                            className="rounded-md border p-2"
                        >
                            <div className="font-medium first-letter:uppercase">
                                {formatDate(c.date)} · {c.start}–{c.end}
                            </div>
                            <ul className="text-muted-foreground">
                                {c.conflicts_with.map((b) => (
                                    <li key={b.id} className="truncate">
                                        con «{b.description.split('\n')[0]}» (
                                        {b.start}–{b.end})
                                    </li>
                                ))}
                            </ul>
                        </li>
                    ))}
                </ul>

                <DialogFooter>
                    <Button variant="outline" onClick={() => onAnswer(false)}>
                        Cancelar
                    </Button>
                    <Button onClick={() => onAnswer(true)}>
                        Guardar de todos modos
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
