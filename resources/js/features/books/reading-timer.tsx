import { router } from '@inertiajs/react';
import { Pause, Play, RotateCcw, Save } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { SelectControl } from '@/components/select-control';
import { Button } from '@/components/ui/button';
import { BookCover } from '@/features/books/book-cover';
import { store as storeSession } from '@/routes/books/sessions';

const STORAGE_KEY = 'reading-stopwatch';

type TimerState = {
    bookId: number | null;
    /** When the stopwatch was last started or resumed, in ms since the epoch; null while paused. */
    resumedAt: number | null;
    /** Time already counted before the stopwatch was last resumed. */
    elapsedMs: number;
};

const initialState: TimerState = {
    bookId: null,
    resumedAt: null,
    elapsedMs: 0,
};

function loadState(): TimerState {
    try {
        const saved = window.localStorage.getItem(STORAGE_KEY);

        return saved
            ? { ...initialState, ...(JSON.parse(saved) as TimerState) }
            : initialState;
    } catch {
        return initialState;
    }
}

function elapsedAt(state: TimerState, now: number): number {
    return (
        state.elapsedMs + (state.resumedAt === null ? 0 : now - state.resumedAt)
    );
}

function clock(ms: number): string {
    const seconds = Math.max(0, Math.floor(ms / 1000));
    const hours = Math.floor(seconds / 3600);
    const minutes = String(Math.floor((seconds % 3600) / 60));
    const rest = String(seconds % 60).padStart(2, '0');

    return hours > 0
        ? `${hours}:${minutes.padStart(2, '0')}:${rest}`
        : `${minutes}:${rest}`;
}

/**
 * A stopwatch for reading whenever you pick up a book. Start it, read, then save the minutes
 * to the chosen book so they count toward today's reading. It keeps running across page
 * visits and reloads.
 */
export function ReadingTimer({
    books,
}: {
    books: { id: number; title: string; cover_url: string | null }[];
}) {
    const [state, setState] = useState<TimerState>(initialState);
    const [now, setNow] = useState(() => Date.now());
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setState(loadState());
    }, []);

    const update = useCallback((next: TimerState) => {
        setState(next);
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
    }, []);

    const running = state.resumedAt !== null;

    useEffect(() => {
        if (!running) {
            return;
        }

        setNow(Date.now());
        const interval = window.setInterval(() => setNow(Date.now()), 1000);

        return () => window.clearInterval(interval);
    }, [running]);

    const bookId =
        state.bookId !== null && books.some((book) => book.id === state.bookId)
            ? state.bookId
            : (books[0]?.id ?? null);
    const selectedBook = books.find((book) => book.id === bookId);
    const elapsed = elapsedAt(state, now);
    const minutes = Math.max(1, Math.round(elapsed / 60_000));
    const started = elapsed > 0 || running;
    const canSave = elapsed >= 30_000;

    const toggle = () => {
        const current = Date.now();
        update(
            running
                ? {
                      ...state,
                      bookId,
                      elapsedMs: elapsedAt(state, current),
                      resumedAt: null,
                  }
                : { ...state, bookId, resumedAt: current },
        );
        setNow(current);
    };

    const save = () => {
        if (bookId === null) {
            return;
        }

        const current = Date.now();
        const minutesRead = Math.max(
            1,
            Math.round(elapsedAt(state, current) / 60_000),
        );

        setSaving(true);
        router.post(
            storeSession.url(bookId),
            { minutes: minutesRead },
            {
                preserveScroll: true,
                onSuccess: () => update({ ...initialState, bookId }),
                onFinish: () => setSaving(false),
            },
        );
    };

    if (books.length === 0) {
        return (
            <p className="surface p-4 text-sm text-muted-foreground">
                Add a book you are reading to start the timer.
            </p>
        );
    }

    return (
        <div className="space-y-5 surface p-4">
            <SelectControl
                aria-label="Book"
                options={books.map((book) => ({
                    value: book.id,
                    label: book.title,
                }))}
                value={bookId}
                disabled={started}
                onValueChange={(value) =>
                    update({ ...state, bookId: Number(value) })
                }
            />

            <div className="flex items-center justify-center gap-5">
                {selectedBook && (
                    <BookCover
                        key={selectedBook.id}
                        url={selectedBook.cover_url}
                        title={selectedBook.title}
                        className="w-20"
                    />
                )}
                <div className="text-center">
                    <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        {running ? 'Reading' : started ? 'Paused' : 'Ready'}
                    </p>
                    <p
                        className="font-mono text-6xl font-light tabular-nums"
                        role="timer"
                        aria-live="off"
                    >
                        {clock(elapsed)}
                    </p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Saved time counts toward today's reading.
                    </p>
                </div>
            </div>

            <div className="flex flex-wrap justify-center gap-2">
                <Button onClick={toggle}>
                    {running ? <Pause aria-hidden /> : <Play aria-hidden />}
                    {running ? 'Pause' : started ? 'Resume' : 'Start'}
                </Button>
                <Button
                    variant="outline"
                    disabled={!canSave || saving}
                    onClick={save}
                >
                    <Save aria-hidden />
                    {canSave ? `Save ${minutes} min` : 'Save'}
                </Button>
                {started && (
                    <Button
                        variant="ghost"
                        onClick={() => update({ ...initialState, bookId })}
                    >
                        <RotateCcw aria-hidden />
                        Reset
                    </Button>
                )}
            </div>
        </div>
    );
}
