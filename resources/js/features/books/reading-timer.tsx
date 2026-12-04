import { router } from '@inertiajs/react';
import { Pause, Play, RotateCcw, Save, SkipForward } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { SelectControl } from '@/components/select-control';
import { Button } from '@/components/ui/button';
import { BookCover } from '@/features/books/book-cover';
import { cn } from '@/lib/utils';
import { store as storeSession } from '@/routes/books/sessions';

const STORAGE_KEY = 'reading-timer';
const BREAK_MINUTES = 5;
const FOCUS_CHOICES = [15, 25, 30, 45, 60];

type TimerState = {
    bookId: number | null;
    focusMinutes: number;
    phase: 'focus' | 'break';
    /** When the running phase was last resumed, in ms since the epoch; null while paused. */
    resumedAt: number | null;
    /** Time already spent in the current phase before it was last resumed. */
    phaseMs: number;
    /** Reading time from focus rounds already finished. */
    readMs: number;
};

const initialState: TimerState = {
    bookId: null,
    focusMinutes: 25,
    phase: 'focus',
    resumedAt: null,
    phaseMs: 0,
    readMs: 0,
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

function phaseElapsed(state: TimerState, now: number): number {
    return (
        state.phaseMs + (state.resumedAt === null ? 0 : now - state.resumedAt)
    );
}

/**
 * Move on to the next phase once the current one has run its length. A focus round adds
 * its full length to the reading time and starts the break; the break ends paused.
 */
function advance(state: TimerState, now: number): TimerState {
    const elapsed = phaseElapsed(state, now);

    if (state.phase === 'focus' && elapsed >= state.focusMinutes * 60_000) {
        chime();

        return {
            ...state,
            phase: 'break',
            readMs: state.readMs + state.focusMinutes * 60_000,
            phaseMs: 0,
            resumedAt: now,
        };
    }

    if (state.phase === 'break' && elapsed >= BREAK_MINUTES * 60_000) {
        chime();

        return { ...state, phase: 'focus', phaseMs: 0, resumedAt: null };
    }

    return state;
}

function chime(): void {
    try {
        const audio = new AudioContext();
        const tone = audio.createOscillator();
        const volume = audio.createGain();
        tone.frequency.value = 880;
        volume.gain.setValueAtTime(0.2, audio.currentTime);
        volume.gain.exponentialRampToValueAtTime(
            0.001,
            audio.currentTime + 1.2,
        );
        tone.connect(volume).connect(audio.destination);
        tone.start();
        tone.stop(audio.currentTime + 1.2);
    } catch {
        // Sound is a nicety; the countdown still shows the change.
    }
}

function clock(ms: number): string {
    const seconds = Math.max(0, Math.ceil(ms / 1000));

    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

/**
 * A Pomodoro timer for reading. Focus rounds add up as reading time for the chosen book until
 * the session is saved. It keeps running across page visits and reloads.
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

        const tick = () => {
            const current = Date.now();
            setNow(current);
            setState((previous) => {
                const next = advance(previous, current);

                if (next !== previous) {
                    window.localStorage.setItem(
                        STORAGE_KEY,
                        JSON.stringify(next),
                    );
                }

                return next;
            });
        };

        tick();
        const interval = window.setInterval(tick, 1000);

        return () => window.clearInterval(interval);
    }, [running]);

    const bookId =
        state.bookId !== null && books.some((book) => book.id === state.bookId)
            ? state.bookId
            : (books[0]?.id ?? null);
    const selectedBook = books.find((book) => book.id === bookId);
    const elapsed = phaseElapsed(state, now);
    const phaseLength =
        (state.phase === 'focus' ? state.focusMinutes : BREAK_MINUTES) * 60_000;
    const readMs = state.readMs + (state.phase === 'focus' ? elapsed : 0);
    const readMinutes = Math.round(readMs / 60_000);
    const started = readMs > 0 || elapsed > 0;

    const toggle = () => {
        const current = Date.now();
        update(
            running
                ? {
                      ...state,
                      bookId,
                      phaseMs: phaseElapsed(state, current),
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

        setSaving(true);
        router.post(
            storeSession.url(bookId),
            { minutes: Math.max(1, readMinutes) },
            {
                preserveScroll: true,
                onSuccess: () =>
                    update({
                        ...initialState,
                        bookId,
                        focusMinutes: state.focusMinutes,
                    }),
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
            <div className="grid gap-3 sm:grid-cols-[1fr_auto]">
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
                <SelectControl
                    aria-label="Focus length"
                    options={FOCUS_CHOICES.map((minutes) => ({
                        value: minutes,
                        label: `${minutes} min`,
                    }))}
                    value={state.focusMinutes}
                    disabled={started}
                    onValueChange={(value) =>
                        update({ ...state, focusMinutes: Number(value) })
                    }
                />
            </div>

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
                    <p
                        className={cn(
                            'text-xs font-medium tracking-wide uppercase',
                            state.phase === 'break'
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-muted-foreground',
                        )}
                    >
                        {state.phase === 'focus' ? 'Reading' : 'Break'}
                    </p>
                    <p
                        className="font-mono text-6xl font-light tabular-nums"
                        role="timer"
                        aria-live="off"
                    >
                        {clock(phaseLength - elapsed)}
                    </p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {readMinutes === 1
                            ? '1 minute read this session'
                            : `${readMinutes} minutes read this session`}
                    </p>
                </div>
            </div>

            <div className="flex flex-wrap justify-center gap-2">
                <Button onClick={toggle}>
                    {running ? <Pause aria-hidden /> : <Play aria-hidden />}
                    {running ? 'Pause' : started ? 'Resume' : 'Start'}
                </Button>
                {state.phase === 'break' && (
                    <Button
                        variant="outline"
                        onClick={() =>
                            update({
                                ...state,
                                phase: 'focus',
                                phaseMs: 0,
                                resumedAt: null,
                            })
                        }
                    >
                        <SkipForward aria-hidden />
                        Skip break
                    </Button>
                )}
                <Button
                    variant="outline"
                    disabled={readMs < 30_000 || saving}
                    onClick={save}
                >
                    <Save aria-hidden />
                    {readMs < 30_000
                        ? 'Save'
                        : `Save ${Math.max(1, readMinutes)} min`}
                </Button>
                {started && (
                    <Button
                        variant="ghost"
                        onClick={() =>
                            update({
                                ...initialState,
                                bookId,
                                focusMinutes: state.focusMinutes,
                            })
                        }
                    >
                        <RotateCcw aria-hidden />
                        Reset
                    </Button>
                )}
            </div>
        </div>
    );
}
