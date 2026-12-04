import type { SVGAttributes } from 'react';

/**
 * The app mark, the same as the installed app icon: you at the centre, the ring of your days,
 * and a terracotta point in orbit for what needs you today.
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 512 512"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden
        >
            <rect width="512" height="512" rx="116" fill="#271d17" />
            <circle
                cx="256"
                cy="256"
                r="128"
                fill="none"
                stroke="#faf6ee"
                strokeWidth="34"
            />
            <path
                d="M329.6 256h18.7M256 329.6v18.7M182.4 256h-18.7M256 182.4v-18.7"
                stroke="#faf6ee"
                strokeWidth="12"
                strokeLinecap="round"
                opacity="0.55"
            />
            <circle cx="256" cy="256" r="30" fill="#faf6ee" />
            <circle
                cx="338.3"
                cy="157.9"
                r="50"
                fill="#c35f36"
                stroke="#271d17"
                strokeWidth="20"
            />
        </svg>
    );
}
