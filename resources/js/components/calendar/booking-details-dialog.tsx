import { usePage } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { formatDay, formatTimeRange } from '@/lib/office-time';
import type { SelectedEvent } from '@/types/calendar';

type Props = {
    event: SelectedEvent | null;
    onClose: () => void;
};

/**
 * Read-only booking details (public calendar).
 */
export function BookingDetailsDialog({ event, onClose }: Props) {
    const { office } = usePage().props;

    return (
        <Dialog
            open={event !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                {event && (
                    <>
                        <DialogHeader>
                            <DialogTitle className="flex items-center gap-2">
                                <span
                                    className="size-3 shrink-0 rounded-full"
                                    style={{ backgroundColor: event.color }}
                                />
                                {event.props.room}
                                {event.props.roomDeleted && (
                                    <Badge variant="secondary">
                                        sala eliminada
                                    </Badge>
                                )}
                            </DialogTitle>
                            <DialogDescription>
                                {formatDay(event.start, office)} ·{' '}
                                {formatTimeRange(
                                    event.start,
                                    event.end,
                                    office,
                                )}
                            </DialogDescription>
                        </DialogHeader>
                        <p className="text-sm whitespace-pre-wrap">
                            {event.props.description}
                        </p>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
