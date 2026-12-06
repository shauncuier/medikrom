import type { SVGAttributes } from 'react';

const strokeWidths = { sm: 6, md: 4, lg: 3.5 } as const;

type AppLogoIconProps = SVGAttributes<SVGElement> & {
    size?: keyof typeof strokeWidths;
};

export default function AppLogoIcon({
    size = 'md',
    ...props
}: AppLogoIconProps) {
    return (
        <svg
            aria-hidden="true"
            {...props}
            viewBox="0 0 48 48"
            xmlns="http://www.w3.org/2000/svg"
        >
            <rect width="48" height="48" rx="12" className="fill-primary" />
            <path
                d="M8 26h8l4-10 5 17 4-12 3 5h8"
                fill="none"
                strokeWidth={strokeWidths[size]}
                strokeLinecap="round"
                strokeLinejoin="round"
                className="stroke-primary-foreground"
            />
        </svg>
    );
}
