import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import type { EditScope } from '@/types/calendar';

export const SCOPE_LABELS: Record<EditScope, string> = {
    this: 'Solo esta reserva',
    following: 'Esta y las siguientes',
    all: 'Todas las reservas de la serie',
};

export type ScopeRequest = {
    action: 'save' | 'delete';
    /** Moving to another date only applies to one occurrence. */
    onlyThis?: boolean;
};

type Props = {
    request: ScopeRequest | null;
    onAnswer: (scope: EditScope | null) => void;
};

/**
 * Asks which occurrences of a series a change or delete applies to.
 */
export function SeriesScopeDialog({ request, onAnswer }: Props) {
    const [scope, setScope] = useState<EditScope>('this');

    useEffect(() => {
        if (request) {
            setScope('this');
        }
    }, [request]);

    const isDelete = request?.action === 'delete';

    return (
        <Dialog
            open={request !== null}
            onOpenChange={(open) => !open && onAnswer(null)}
        >
            <DialogContent className="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>
                        {isDelete
                            ? 'Eliminar reserva recurrente'
                            : 'Cambiar reserva recurrente'}
                    </DialogTitle>
                    <DialogDescription>
                        Esta reserva forma parte de una serie semanal.
                    </DialogDescription>
                </DialogHeader>

                <RadioGroup
                    value={scope}
                    onValueChange={(v) => setScope(v as EditScope)}
                    className="gap-3"
                >
                    {(Object.keys(SCOPE_LABELS) as EditScope[]).map((s) => (
                        <div key={s} className="flex items-center gap-2">
                            <RadioGroupItem
                                value={s}
                                id={`scope-${s}`}
                                disabled={request?.onlyThis && s !== 'this'}
                            />
                            <Label
                                htmlFor={`scope-${s}`}
                                className="font-normal"
                            >
                                {SCOPE_LABELS[s]}
                            </Label>
                        </div>
                    ))}
                </RadioGroup>

                {request?.onlyThis && (
                    <p className="text-sm text-muted-foreground">
                        Al moverla a otro día, solo cambia esta reserva.
                    </p>
                )}

                <DialogFooter>
                    <Button variant="outline" onClick={() => onAnswer(null)}>
                        Cancelar
                    </Button>
                    <Button
                        variant={isDelete ? 'destructive' : 'default'}
                        onClick={() => onAnswer(scope)}
                    >
                        {isDelete ? 'Eliminar' : 'Guardar'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
