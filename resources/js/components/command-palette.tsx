import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { extraCommands, navigationGroups } from '@/lib/navigation';
import { cn, toUrl } from '@/lib/utils';

const commands = [
    ...navigationGroups.flatMap((group) => group.items),
    ...extraCommands,
];

export function CommandPalette() {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [selected, setSelected] = useState(0);

    const matches = commands.filter((command) =>
        command.title.toLowerCase().includes(query.trim().toLowerCase()),
    );

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if (
                event.key.toLowerCase() === 'k' &&
                (event.metaKey || event.ctrlKey)
            ) {
                event.preventDefault();
                setOpen((value) => !value);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    const changeOpen = (value: boolean) => {
        setOpen(value);
        setQuery('');
        setSelected(0);
    };

    const run = (index: number) => {
        const command = matches[index];

        if (command) {
            changeOpen(false);
            router.visit(toUrl(command.href));
        }
    };

    return (
        <>
            <Button
                variant="outline"
                size="sm"
                className="text-muted-foreground"
                onClick={() => changeOpen(true)}
                data-test="command-palette-button"
            >
                <Search />
                <span>Go to</span>
                <kbd className="hidden text-xs sm:inline">⌘K</kbd>
            </Button>

            <Dialog open={open} onOpenChange={changeOpen}>
                <DialogContent className="gap-3">
                    <DialogTitle>Go to</DialogTitle>
                    <DialogDescription className="sr-only">
                        Type to filter, use the arrow keys, then press Enter.
                    </DialogDescription>
                    <Input
                        autoFocus
                        aria-label="Search destinations"
                        name="command"
                        autoComplete="off"
                        placeholder="Search…"
                        value={query}
                        onChange={(event) => {
                            setQuery(event.target.value);
                            setSelected(0);
                        }}
                        onKeyDown={(event) => {
                            if (event.key === 'ArrowDown') {
                                event.preventDefault();
                                setSelected(
                                    Math.min(selected + 1, matches.length - 1),
                                );
                            } else if (event.key === 'ArrowUp') {
                                event.preventDefault();
                                setSelected(Math.max(selected - 1, 0));
                            } else if (event.key === 'Enter') {
                                event.preventDefault();
                                run(selected);
                            }
                        }}
                    />
                    <ul className="max-h-64 overflow-y-auto">
                        {matches.map((command, index) => (
                            <li key={command.title}>
                                <button
                                    type="button"
                                    aria-current={index === selected}
                                    className={cn(
                                        'flex w-full items-center gap-2 rounded-md px-2 py-2 text-left text-sm',
                                        index === selected && 'bg-accent',
                                    )}
                                    onMouseEnter={() => setSelected(index)}
                                    onClick={() => run(index)}
                                >
                                    {command.icon && (
                                        <command.icon className="size-4" />
                                    )}
                                    {command.title}
                                </button>
                            </li>
                        ))}
                        {matches.length === 0 && (
                            <li className="px-2 py-2 text-sm text-muted-foreground">
                                Nothing matches.
                            </li>
                        )}
                    </ul>
                </DialogContent>
            </Dialog>
        </>
    );
}
