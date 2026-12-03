export function ProgressBar({
    percent,
    label = 'Progress',
}: {
    percent: number | null;
    label?: string;
}) {
    if (percent === null) {
        return (
            <span className="text-xs text-muted-foreground">
                Nothing measured yet
            </span>
        );
    }

    return (
        <span className="flex items-center gap-2">
            <span
                role="progressbar"
                aria-label={label}
                aria-valuenow={percent}
                aria-valuemin={0}
                aria-valuemax={100}
                className="h-2 w-24 overflow-hidden rounded-full bg-muted"
            >
                <span
                    className="block h-full rounded-full bg-primary"
                    style={{ width: `${percent}%` }}
                />
            </span>
            <span className="text-xs tabular-nums">{percent}%</span>
        </span>
    );
}
