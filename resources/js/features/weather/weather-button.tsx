import { Link } from '@inertiajs/react';
import {
    Cloud,
    CloudDrizzle,
    CloudFog,
    CloudLightning,
    CloudMoon,
    CloudRain,
    CloudSnow,
    CloudSun,
    Moon,
    Sun,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { formatDate } from '@/lib/format';
import { edit as editHousehold } from '@/routes/household';

export type WeatherReport = {
    place: string;
    current: {
        temperature: number;
        feels_like: number;
        code: number;
        is_day: boolean;
        wind: number;
    };
    days: {
        date: string;
        code: number;
        high: number;
        low: number;
        precipitation_chance: number | null;
    }[];
};

/**
 * The words and icon for a WMO weather code, as Open-Meteo reports them.
 */
function conditions(
    code: number,
    isDay = true,
): { label: string; icon: LucideIcon } {
    if (code === 0) {
        return { label: 'Clear', icon: isDay ? Sun : Moon };
    }

    if (code <= 2) {
        return { label: 'Partly cloudy', icon: isDay ? CloudSun : CloudMoon };
    }

    if (code === 3) {
        return { label: 'Cloudy', icon: Cloud };
    }

    if (code <= 48) {
        return { label: 'Fog', icon: CloudFog };
    }

    if (code <= 57) {
        return { label: 'Drizzle', icon: CloudDrizzle };
    }

    if (code <= 67 || (code >= 80 && code <= 82)) {
        return {
            label: code >= 80 ? 'Showers' : 'Rain',
            icon: CloudRain,
        };
    }

    if (code <= 77 || code === 85 || code === 86) {
        return { label: 'Snow', icon: CloudSnow };
    }

    return { label: 'Thunderstorms', icon: CloudLightning };
}

/**
 * The current temperature and conditions; opens the next seven days.
 */
export function WeatherButton({
    weather,
    hasLocation,
    today,
}: {
    weather: WeatherReport | null | undefined;
    hasLocation: boolean;
    today: string;
}) {
    if (!hasLocation) {
        return (
            <Button variant="ghost" asChild>
                <Link href={editHousehold()}>
                    <CloudSun aria-hidden />
                    Add weather
                </Link>
            </Button>
        );
    }

    if (weather === undefined) {
        return (
            <div
                className="h-9 w-32 animate-pulse rounded-md bg-muted"
                aria-label="Loading the weather"
            />
        );
    }

    if (weather === null) {
        return null;
    }

    const now = conditions(weather.current.code, weather.current.is_day);
    const NowIcon = now.icon;

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button
                    variant="outline"
                    aria-label={`${weather.current.temperature}°, ${now.label}. Show the 7-day forecast`}
                >
                    <NowIcon aria-hidden />
                    <span className="tabular-nums">
                        {weather.current.temperature}°
                    </span>
                    <span className="hidden text-muted-foreground sm:inline">
                        {now.label}
                    </span>
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>{weather.place}</DialogTitle>
                <DialogDescription>
                    {weather.current.temperature}° and {now.label.toLowerCase()}
                    . Feels like {weather.current.feels_like}°, wind{' '}
                    {weather.current.wind} mph.
                </DialogDescription>
                <ul className="divide-y surface text-sm">
                    {weather.days.map((day) => {
                        const forecast = conditions(day.code);
                        const DayIcon = forecast.icon;

                        return (
                            <li
                                key={day.date}
                                className="grid grid-cols-[5.5rem_1.25rem_1fr_auto] items-center gap-3 p-3"
                            >
                                <span className="font-medium">
                                    {day.date === today
                                        ? 'Today'
                                        : formatDate(day.date, {
                                              weekday: 'short',
                                              month: 'short',
                                              day: 'numeric',
                                          })}
                                </span>
                                <DayIcon
                                    aria-hidden
                                    className="size-5 text-muted-foreground"
                                />
                                <span className="min-w-0 truncate">
                                    {forecast.label}
                                    {day.precipitation_chance !== null &&
                                        day.precipitation_chance >= 20 && (
                                            <span className="text-muted-foreground">
                                                {' · '}
                                                {day.precipitation_chance}%
                                            </span>
                                        )}
                                </span>
                                <span className="tabular-nums">
                                    {day.high}°{' '}
                                    <span className="text-muted-foreground">
                                        {day.low}°
                                    </span>
                                </span>
                            </li>
                        );
                    })}
                </ul>
            </DialogContent>
        </Dialog>
    );
}
