import { Form, Head, router } from '@inertiajs/react';
import { Clock, Pencil, Plus, X } from 'lucide-react';
import { useState } from 'react';
import BookController from '@/actions/App/Domains/Reading/Http/Controllers/BookController';
import ReadingSessionController from '@/actions/App/Domains/Reading/Http/Controllers/ReadingSessionController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
import { SelectField, TextField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { BookCover } from '@/features/books/book-cover';
import { CoverPicker } from '@/features/books/cover-picker';
import { ReadingTimer } from '@/features/books/reading-timer';
import { formatDate, options } from '@/lib/format';
import { destroy, index } from '@/routes/books';
import { destroy as destroySession } from '@/routes/books/sessions';

type BookStatus = 'reading' | 'want_to_read' | 'finished';

type Book = {
    id: number;
    title: string;
    author: string | null;
    cover_url: string | null;
    status: BookStatus;
    finished_on: string | null;
    total_minutes: number;
    last_read_on: string | null;
};

type Session = {
    id: number;
    book_id: number;
    read_on: string;
    minutes: number;
};

type Props = {
    today: string;
    statuses: BookStatus[];
    books: Book[];
    log: Session[];
};

/** "45 min", "1 h", "2 h 5 min". */
function duration(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) {
        return `${rest} min`;
    }

    return rest === 0 ? `${hours} h` : `${hours} h ${rest} min`;
}

export default function BooksIndex({ today, statuses, books, log }: Props) {
    const reading = books.filter((book) => book.status === 'reading');
    const wantToRead = books.filter((book) => book.status === 'want_to_read');
    const finished = books.filter((book) => book.status === 'finished');
    const titles = new Map(books.map((book) => [book.id, book.title]));
    const covers = new Map(books.map((book) => [book.id, book.cover_url]));
    const days = Map.groupBy(log, (session) => session.read_on);

    return (
        <>
            <Head title="Books" />
            <Page
                title="Books"
                description="What you're reading, and the time you spend with it. Private to you."
                actions={
                    <div className="flex gap-2">
                        {reading.length > 0 && (
                            <LogTimeDialog books={reading} today={today} />
                        )}
                        <AddBookDialog statuses={statuses} />
                    </div>
                }
            >
                <div className="grid gap-6 md:grid-cols-2 [&>*]:min-w-0">
                    <Section title="Reading timer">
                        <ReadingTimer books={reading} />
                    </Section>

                    <Section title="Reading now">
                        {reading.length === 0 ? (
                            <EmptyState>
                                No books in progress. Add the one on your
                                nightstand.
                            </EmptyState>
                        ) : (
                            <BookList books={reading} statuses={statuses} />
                        )}
                    </Section>
                </div>

                <Section title="Reading log">
                    {log.length === 0 ? (
                        <EmptyState>
                            Time you save from the timer shows here, by day.
                        </EmptyState>
                    ) : (
                        <div className="space-y-4">
                            {[...days].map(([day, sessions]) => (
                                <div key={day} className="space-y-2">
                                    <h3 className="flex items-baseline justify-between text-sm font-medium">
                                        <span>
                                            {day === today
                                                ? 'Today'
                                                : formatDate(day, {
                                                      weekday: 'long',
                                                      month: 'short',
                                                      day: 'numeric',
                                                      year: 'numeric',
                                                  })}
                                        </span>
                                        <span className="text-muted-foreground tabular-nums">
                                            {duration(
                                                sessions.reduce(
                                                    (total, session) =>
                                                        total + session.minutes,
                                                    0,
                                                ),
                                            )}
                                        </span>
                                    </h3>
                                    <ul className="divide-y surface text-sm">
                                        {sessions.map((session) => (
                                            <li
                                                key={session.id}
                                                className="flex items-center gap-3 p-3"
                                            >
                                                <BookCover
                                                    url={
                                                        covers.get(
                                                            session.book_id,
                                                        ) ?? null
                                                    }
                                                    title={
                                                        titles.get(
                                                            session.book_id,
                                                        ) ?? ''
                                                    }
                                                    className="w-6"
                                                />
                                                <span className="min-w-0 flex-1 truncate">
                                                    {titles.get(
                                                        session.book_id,
                                                    )}
                                                </span>
                                                <span className="tabular-nums">
                                                    {duration(session.minutes)}
                                                </span>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-7"
                                                    aria-label={`Remove ${duration(session.minutes)} of ${titles.get(session.book_id)}`}
                                                    onClick={() =>
                                                        router.delete(
                                                            destroySession.url(
                                                                session.id,
                                                            ),
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <X aria-hidden />
                                                </Button>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </div>
                    )}
                </Section>

                {wantToRead.length > 0 && (
                    <Section title="Want to read">
                        <BookList books={wantToRead} statuses={statuses} />
                    </Section>
                )}

                {finished.length > 0 && (
                    <Section title="Finished">
                        <BookList books={finished} statuses={statuses} />
                    </Section>
                )}
            </Page>
        </>
    );
}

function BookList({
    books,
    statuses,
}: {
    books: Book[];
    statuses: BookStatus[];
}) {
    return (
        <ul className="divide-y surface">
            {books.map((book) => (
                <li key={book.id} className="flex items-center gap-3 p-3">
                    <BookCover url={book.cover_url} title={book.title} />
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium">
                            {book.title}
                        </p>
                        <p className="flex flex-wrap gap-x-2 text-xs text-muted-foreground">
                            {book.author && <span>{book.author}</span>}
                            {book.total_minutes > 0 && (
                                <span className="inline-flex items-center gap-1">
                                    <Clock aria-hidden className="size-3" />
                                    {duration(book.total_minutes)}
                                </span>
                            )}
                            {book.finished_on ? (
                                <span>
                                    Finished {formatDate(book.finished_on)}
                                </span>
                            ) : (
                                book.last_read_on && (
                                    <span>
                                        Last read{' '}
                                        {formatDate(book.last_read_on)}
                                    </span>
                                )
                            )}
                        </p>
                    </div>
                    <EditBookDialog book={book} statuses={statuses} />
                </li>
            ))}
        </ul>
    );
}

function AddBookDialog({ statuses }: { statuses: BookStatus[] }) {
    return (
        <FormDialog
            title="Add a book"
            trigger={
                <Button size="sm">
                    <Plus aria-hidden />
                    Add a book
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...BookController.store.form()}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <TextField
                                label="Title"
                                name="title"
                                required
                                error={errors.title}
                            />
                            <TextField
                                label="Author"
                                name="author"
                                error={errors.author}
                            />
                            <SelectField
                                label="Status"
                                name="status"
                                defaultValue="reading"
                                options={options(statuses)}
                                error={errors.status}
                            />
                            <DialogFooter>
                                <Button disabled={processing}>Add book</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function EditBookDialog({
    book,
    statuses,
}: {
    book: Book;
    statuses: BookStatus[];
}) {
    return (
        <FormDialog
            title={`Edit ${book.title}`}
            className="sm:max-w-xl"
            trigger={
                <Button
                    variant="ghost"
                    size="sm"
                    aria-label={`Edit ${book.title}`}
                >
                    <Pencil aria-hidden />
                    Edit
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...BookController.update.form(book.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <TextField
                                label="Title"
                                name="title"
                                required
                                defaultValue={book.title}
                                error={errors.title}
                            />
                            <TextField
                                label="Author"
                                name="author"
                                defaultValue={book.author ?? ''}
                                error={errors.author}
                            />
                            <SelectField
                                label="Status"
                                name="status"
                                defaultValue={book.status}
                                options={options(statuses)}
                                error={errors.status}
                            />
                            <CoverPicker book={book} error={errors.cover_url} />
                            <DialogFooter className="sm:justify-between">
                                <DeleteButton
                                    href={destroy(book.id)}
                                    title={`Delete ${book.title}?`}
                                    description={`Its ${book.total_minutes > 0 ? `${duration(book.total_minutes)} of ` : ''}reading time is deleted too.`}
                                />
                                <Button disabled={processing}>Save</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function LogTimeDialog({ books, today }: { books: Book[]; today: string }) {
    return (
        <FormDialog
            title="Log reading time"
            description="For reading you did without the timer."
            trigger={
                <Button variant="outline" size="sm">
                    <Clock aria-hidden />
                    Log time
                </Button>
            }
        >
            {(close) => (
                <LogTimeForm books={books} today={today} onSuccess={close} />
            )}
        </FormDialog>
    );
}

function LogTimeForm({
    books,
    today,
    onSuccess,
}: {
    books: Book[];
    today: string;
    onSuccess: () => void;
}) {
    const [bookId, setBookId] = useState(books[0].id);

    return (
        <Form
            {...ReadingSessionController.store.form(bookId)}
            options={{ preserveScroll: true }}
            onSuccess={onSuccess}
            className="space-y-4"
        >
            {({ errors, processing }) => (
                <>
                    <SelectField
                        label="Book"
                        id="log-book"
                        options={books.map((book) => ({
                            value: book.id,
                            label: book.title,
                        }))}
                        value={bookId}
                        onValueChange={(value) => setBookId(Number(value))}
                    />
                    <div className="grid gap-3 sm:grid-cols-2">
                        <TextField
                            label="Date"
                            name="read_on"
                            type="date"
                            required
                            max={today}
                            defaultValue={today}
                            error={errors.read_on}
                        />
                        <TextField
                            label="Minutes"
                            name="minutes"
                            type="number"
                            min={1}
                            max={1440}
                            required
                            error={errors.minutes}
                        />
                    </div>
                    <DialogFooter>
                        <Button disabled={processing}>Save</Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}

BooksIndex.layout = { breadcrumbs: [{ title: 'Books', href: index() }] };
