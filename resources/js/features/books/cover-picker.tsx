import { useHttp } from '@inertiajs/react';
import { Check, ImageOff, Loader2, Search } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { BookCover } from '@/features/books/book-cover';
import { cn } from '@/lib/utils';
import { covers as coversRoute } from '@/routes/books';

/**
 * Lets a reader swap a book's cover for another edition from Open Library, their own image
 * link, or none. Only sends `cover_url` once they change it, so the form otherwise keeps
 * finding the cover from the title.
 */
export function CoverPicker({
    book,
    error,
}: {
    book: { id: number; title: string; cover_url: string | null };
    error?: string;
}) {
    const { submit } = useHttp();
    const [choices, setChoices] = useState<string[] | null>(null);
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    const [picked, setPicked] = useState<string | null | undefined>(undefined);
    const current = picked === undefined ? book.cover_url : picked;

    const findCovers = async () => {
        setLoading(true);
        setFailed(false);

        try {
            const response = (await submit(coversRoute(book.id))) as {
                covers: string[];
            };
            setChoices(response.covers);
        } catch {
            setFailed(true);
        } finally {
            setLoading(false);
        }
    };

    return (
        <fieldset className="space-y-3">
            <legend className="text-sm font-medium">Cover</legend>
            {picked !== undefined && (
                <input type="hidden" name="cover_url" value={picked ?? ''} />
            )}

            <div className="flex items-start gap-4">
                <BookCover
                    key={current ?? 'none'}
                    url={current}
                    title={book.title}
                    className="w-16"
                />
                <div className="space-y-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={loading}
                        onClick={findCovers}
                    >
                        {loading ? (
                            <Loader2 aria-hidden className="animate-spin" />
                        ) : (
                            <Search aria-hidden />
                        )}
                        {choices ? 'Search again' : 'Choose a different cover'}
                    </Button>
                    {current && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => setPicked(null)}
                        >
                            <ImageOff aria-hidden />
                            No cover
                        </Button>
                    )}
                </div>
            </div>

            {failed && (
                <p className="text-sm text-destructive-foreground">
                    Open Library could not be reached. Try again, or paste an
                    image link below.
                </p>
            )}

            {choices && choices.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No covers found for this title. Check the title and author,
                    or paste an image link below.
                </p>
            )}

            {choices && choices.length > 0 && (
                <ul className="grid grid-cols-4 gap-2 sm:grid-cols-6">
                    {choices.map((url) => (
                        <li key={url}>
                            <button
                                type="button"
                                onClick={() => setPicked(url)}
                                aria-pressed={current === url}
                                aria-label="Use this cover"
                                className={cn(
                                    'relative block w-full rounded-sm ring-offset-2 ring-offset-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                    current === url && 'ring-2 ring-primary',
                                )}
                            >
                                <BookCover
                                    url={url}
                                    title={book.title}
                                    className="w-full"
                                />
                                {current === url && (
                                    <Check
                                        aria-hidden
                                        className="absolute top-1 right-1 size-4 rounded-full bg-primary p-0.5 text-primary-foreground"
                                    />
                                )}
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            <div className="grid gap-2">
                <Label htmlFor={`cover-link-${book.id}`}>
                    Or paste an image link
                </Label>
                <Input
                    id={`cover-link-${book.id}`}
                    type="url"
                    inputMode="url"
                    placeholder="https://…"
                    value={picked && !choices?.includes(picked) ? picked : ''}
                    onChange={(event) =>
                        setPicked(event.target.value.trim() || undefined)
                    }
                />
                <InputError message={error} />
            </div>
        </fieldset>
    );
}
