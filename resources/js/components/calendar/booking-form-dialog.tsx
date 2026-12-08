import { usePage } from '@inertiajs/react';
import { Lock, Repeat, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import {
    countOccurrences,
    formatDate,
    inOffice,
    maxSeriesEndDate,
    timeOptions,
} from '@/lib/office-time';
import type {
    BookingDetail,
    BookingFormValues,
    EditScope,
    RoomOption,
} from '@/types/calendar';
import { SCOPE_LABELS } from './series-scope-dialog';

const WEEKDAYS = [
    { value: 1, short: 'L', long: 'lunes' },
    { value: 2, short: 'M', long: 'martes' },
    { value: 3, short: 'X', long: 'miércoles' },
    { value: 4, short: 'J', long: 'jueves' },
    { value: 5, short: 'V', long: 'viernes' },
];

type Props = {
    rooms: RoomOption[];
    initial: BookingFormValues;
    /** Present when editing an existing booking. */
    detail: BookingDetail | null;
    errors: Record<string, string>;
    submitting: boolean;
    onSubmit: (values: BookingFormValues) => void;
    onDelete?: () => void;
    onClose: () => void;
};

/**
 * Create or edit a booking. Remount it (React key) for each booking it opens.
 */
export function BookingFormDialog({
    rooms,
    initial,
    detail,
    errors,
    submitting,
    onSubmit,
    onDelete,
    onClose,
}: Props) {
    const { office } = usePage().props;
    const [values, setValues] = useState<BookingFormValues>(initial);
    const times = useMemo(() => timeOptions(office), [office]);

    const isEdit = detail !== null;
    const readOnly = detail !== null && !detail.editable;
    const series = detail?.series ?? null;
    const dateChanged = series !== null && values.date !== detail?.date;
    const scope: EditScope = dateChanged ? 'this' : values.scope;

    const set = <K extends keyof BookingFormValues>(
        key: K,
        value: BookingFormValues[K],
    ) => setValues((v) => ({ ...v, [key]: value }));

    const setStart = (start: string) =>
        setValues((v) => {
            if (v.end_time > start) {
                return { ...v, start_time: start };
            }

            // Keep the duration when the start moves past the end.
            const duration = minutes(v.end_time) - minutes(v.start_time);
            const end = Math.min(
                minutes(start) + Math.max(duration, office.slotMinutes),
                minutes(office.businessHours.end),
            );

            return { ...v, start_time: start, end_time: fromMinutes(end) };
        });

    const setExtend = (extend: boolean) =>
        setValues((v) => {
            const max = maxSeriesEndDate(office, extend);
            const thisYearMax = maxSeriesEndDate(office, false);

            return {
                ...v,
                extend,
                until:
                    extend && v.until === thisYearMax
                        ? max
                        : v.until > max
                          ? max
                          : v.until,
            };
        });

    const occurrences =
        !isEdit && values.repeat
            ? countOccurrences(values.date, values.until, values.weekdays)
            : 0;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        onSubmit({ ...values, scope });
    };

    const error = (...fields: string[]) =>
        fields.map((f) => errors[f]).find(Boolean);

    const title = readOnly
        ? 'Reserva'
        : isEdit
          ? 'Editar reserva'
          : 'Nueva reserva';

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[95dvh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    {detail && <Metadata detail={detail} />}
                    {!detail && (
                        <DialogDescription>
                            Horario de oficina: lunes a viernes,{' '}
                            {office.businessHours.start}–
                            {office.businessHours.end}.
                        </DialogDescription>
                    )}
                </DialogHeader>

                {readOnly && (
                    <Alert>
                        <Lock />
                        <AlertDescription>
                            {detail.room_deleted
                                ? 'La sala de esta reserva fue eliminada. Un administrador puede restaurarla en «Salas» para editarla.'
                                : `Esta reserva la creó ${detail.created_by ?? 'otra persona'}. Solo esa persona o un administrador puede modificarla.`}
                        </AlertDescription>
                    </Alert>
                )}

                <form onSubmit={submit} className="grid gap-4">
                    <fieldset
                        disabled={readOnly || submitting}
                        className="contents"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="booking-room">Sala</Label>
                            {readOnly ? (
                                <Input
                                    id="booking-room"
                                    value={
                                        detail?.room_deleted
                                            ? `${detail.room} (eliminada)`
                                            : (detail?.room ?? '')
                                    }
                                    readOnly
                                />
                            ) : (
                                <Select
                                    value={values.room_id?.toString() ?? ''}
                                    onValueChange={(v) =>
                                        set('room_id', Number(v))
                                    }
                                >
                                    <SelectTrigger id="booking-room">
                                        <SelectValue placeholder="Elige una sala" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {rooms.map((room) => (
                                            <SelectItem
                                                key={room.id}
                                                value={room.id.toString()}
                                            >
                                                <span
                                                    className="size-2.5 rounded-full"
                                                    style={{
                                                        backgroundColor:
                                                            room.color,
                                                    }}
                                                />
                                                {room.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            )}
                            <InputError message={error('room_id')} />
                        </div>

                        <div className="grid grid-cols-[1fr_auto_auto] gap-2 sm:gap-3">
                            <div className="grid gap-2">
                                <Label htmlFor="booking-date">Fecha</Label>
                                <Input
                                    id="booking-date"
                                    type="date"
                                    required
                                    value={values.date}
                                    onChange={(e) =>
                                        set('date', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="booking-start">Inicio</Label>
                                <TimeSelect
                                    id="booking-start"
                                    value={values.start_time}
                                    options={times.slice(0, -1)}
                                    onChange={setStart}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="booking-end">Fin</Label>
                                <TimeSelect
                                    id="booking-end"
                                    value={values.end_time}
                                    options={times.filter(
                                        (t) => t > values.start_time,
                                    )}
                                    onChange={(v) => set('end_time', v)}
                                />
                            </div>
                            <InputError
                                className="col-span-3"
                                message={error(
                                    'date',
                                    'start_time',
                                    'end_time',
                                )}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="booking-description">
                                Descripción
                            </Label>
                            <Textarea
                                id="booking-description"
                                required
                                maxLength={1000}
                                rows={3}
                                placeholder="Ej.: Reunión de equipo de ventas"
                                value={values.description}
                                onChange={(e) =>
                                    set('description', e.target.value)
                                }
                            />
                            <InputError message={error('description')} />
                        </div>

                        {!isEdit && (
                            <RepeatFields
                                values={values}
                                occurrences={occurrences}
                                errors={errors}
                                onRepeatChange={(v) => set('repeat', v)}
                                onWeekdaysChange={(v) => set('weekdays', v)}
                                onUntilChange={(v) => set('until', v)}
                                onExtendChange={setExtend}
                            />
                        )}

                        {series && !readOnly && (
                            <SeriesEditFields
                                series={series}
                                values={values}
                                scope={scope}
                                dateChanged={dateChanged}
                                errors={errors}
                                onScopeChange={(v) => set('scope', v)}
                                onUntilChange={(v) => set('until', v)}
                                onExtendChange={setExtend}
                            />
                        )}
                    </fieldset>

                    {error('scope') && <InputError message={error('scope')} />}

                    <DialogFooter className="gap-2 sm:justify-between">
                        <div>
                            {isEdit && !readOnly && onDelete && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="text-destructive hover:text-destructive"
                                    disabled={submitting}
                                    onClick={onDelete}
                                >
                                    <Trash2 /> Eliminar
                                </Button>
                            )}
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={onClose}
                            >
                                {readOnly ? 'Cerrar' : 'Cancelar'}
                            </Button>
                            {!readOnly && (
                                <Button type="submit" disabled={submitting}>
                                    {submitting && <Spinner />}
                                    Guardar
                                </Button>
                            )}
                        </div>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function TimeSelect({
    id,
    value,
    options,
    onChange,
}: {
    id: string;
    value: string;
    options: string[];
    onChange: (value: string) => void;
}) {
    return (
        <Select value={value} onValueChange={onChange}>
            <SelectTrigger id={id} className="w-24">
                <SelectValue />
            </SelectTrigger>
            <SelectContent className="max-h-64">
                {options.map((t) => (
                    <SelectItem key={t} value={t}>
                        {t}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

function RepeatFields({
    values,
    occurrences,
    errors,
    onRepeatChange,
    onWeekdaysChange,
    onUntilChange,
    onExtendChange,
}: {
    values: BookingFormValues;
    occurrences: number;
    errors: Record<string, string>;
    onRepeatChange: (v: boolean) => void;
    onWeekdaysChange: (v: number[]) => void;
    onUntilChange: (v: string) => void;
    onExtendChange: (v: boolean) => void;
}) {
    const weekdayError = Object.entries(errors).find(([k]) =>
        k.startsWith('repeat.weekdays'),
    )?.[1];

    return (
        <div className="grid gap-3 rounded-lg border p-3">
            <div className="flex items-center gap-2">
                <Switch
                    id="booking-repeat"
                    checked={values.repeat}
                    onCheckedChange={onRepeatChange}
                />
                <Label
                    htmlFor="booking-repeat"
                    className="flex items-center gap-1.5"
                >
                    <Repeat className="size-4" /> Repetir semanalmente
                </Label>
            </div>

            {values.repeat && (
                <>
                    <div className="grid gap-2">
                        <Label id="booking-weekdays-label">Días</Label>
                        <ToggleGroup
                            type="multiple"
                            variant="outline"
                            aria-labelledby="booking-weekdays-label"
                            value={values.weekdays.map(String)}
                            onValueChange={(v) =>
                                onWeekdaysChange(
                                    v.map(Number).sort((a, b) => a - b),
                                )
                            }
                            className="justify-start"
                        >
                            {WEEKDAYS.map((d) => (
                                <ToggleGroupItem
                                    key={d.value}
                                    value={String(d.value)}
                                    aria-label={d.long}
                                    title={d.long}
                                    className="w-10 data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                                >
                                    {d.short}
                                </ToggleGroupItem>
                            ))}
                        </ToggleGroup>
                        <InputError message={weekdayError} />
                    </div>

                    <UntilField
                        id="booking-until"
                        min={values.date}
                        values={values}
                        error={errors['repeat.end_date']}
                        onUntilChange={onUntilChange}
                        onExtendChange={onExtendChange}
                    />

                    <p
                        className="text-sm text-muted-foreground"
                        aria-live="polite"
                    >
                        {occurrences === 0
                            ? 'Ninguna fecha coincide con los días elegidos.'
                            : occurrences === 1
                              ? 'Se creará 1 reserva.'
                              : `Se crearán ${occurrences} reservas.`}
                    </p>
                </>
            )}
        </div>
    );
}

function SeriesEditFields({
    series,
    values,
    scope,
    dateChanged,
    errors,
    onScopeChange,
    onUntilChange,
    onExtendChange,
}: {
    series: NonNullable<BookingDetail['series']>;
    values: BookingFormValues;
    scope: EditScope;
    dateChanged: boolean;
    errors: Record<string, string>;
    onScopeChange: (v: EditScope) => void;
    onUntilChange: (v: string) => void;
    onExtendChange: (v: boolean) => void;
}) {
    const days = WEEKDAYS.filter((d) => series.weekdays.includes(d.value))
        .map((d) => d.long)
        .join(', ');

    return (
        <div className="grid gap-3 rounded-lg border p-3">
            <p className="flex items-start gap-1.5 text-sm">
                <Repeat className="mt-0.5 size-4 shrink-0" />
                <span>
                    Serie semanal ({days}), hasta el{' '}
                    {formatDate(series.end_date, true)} · {series.count}{' '}
                    {series.count === 1 ? 'reserva' : 'reservas'}. Los días de
                    la serie no se pueden cambiar.
                </span>
            </p>

            <div className="grid gap-2">
                <Label>Aplicar los cambios a</Label>
                <RadioGroup
                    value={scope}
                    onValueChange={(v) => onScopeChange(v as EditScope)}
                    className="gap-2"
                >
                    {(Object.keys(SCOPE_LABELS) as EditScope[]).map((s) => (
                        <div key={s} className="flex items-center gap-2">
                            <RadioGroupItem
                                value={s}
                                id={`form-scope-${s}`}
                                disabled={dateChanged && s !== 'this'}
                            />
                            <Label
                                htmlFor={`form-scope-${s}`}
                                className="font-normal"
                            >
                                {SCOPE_LABELS[s]}
                            </Label>
                        </div>
                    ))}
                </RadioGroup>
                {dateChanged && (
                    <p className="text-sm text-muted-foreground">
                        Al cambiar la fecha, solo cambia esta reserva.
                    </p>
                )}
            </div>

            {scope === 'all' && (
                <UntilField
                    id="booking-series-until"
                    min={series.start_date}
                    values={values}
                    error={errors['end_date']}
                    onUntilChange={onUntilChange}
                    onExtendChange={onExtendChange}
                />
            )}
        </div>
    );
}

function UntilField({
    id,
    min,
    values,
    error,
    onUntilChange,
    onExtendChange,
}: {
    id: string;
    min: string;
    values: BookingFormValues;
    error?: string;
    onUntilChange: (v: string) => void;
    onExtendChange: (v: boolean) => void;
}) {
    const { office } = usePage().props;

    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>Hasta</Label>
            <Input
                id={id}
                type="date"
                required
                className="w-auto"
                min={min}
                max={maxSeriesEndDate(office, values.extend)}
                value={values.until}
                onChange={(e) => onUntilChange(e.target.value)}
            />
            {office.canExtendToNextYear && (
                <div className="flex items-center gap-2">
                    <Checkbox
                        id={`${id}-extend`}
                        checked={values.extend}
                        onCheckedChange={(c) => onExtendChange(c === true)}
                    />
                    <Label htmlFor={`${id}-extend`} className="font-normal">
                        Extender al próximo año
                    </Label>
                </div>
            )}
            <InputError message={error} />
        </div>
    );
}

function Metadata({ detail }: { detail: BookingDetail }) {
    const { office } = usePage().props;
    const when = (iso: string) =>
        inOffice(iso, office).toFormat('d LLL').replaceAll('.', '');
    const parts: string[] = [];

    if (detail.created_by && detail.created_at) {
        parts.push(
            `Creada por ${detail.created_by} el ${when(detail.created_at)}`,
        );
    }

    if (detail.updated_by && detail.updated_at) {
        parts.push(
            `Editada por ${detail.updated_by} el ${when(detail.updated_at)}`,
        );
    }

    return (
        <DialogDescription>
            {parts.length > 0 ? parts.join(' · ') : 'Reserva existente'}
        </DialogDescription>
    );
}

function minutes(time: string): number {
    const [h, m] = time.split(':').map(Number);

    return h * 60 + m;
}

function fromMinutes(total: number): string {
    return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
}
