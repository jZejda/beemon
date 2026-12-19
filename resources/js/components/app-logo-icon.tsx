import type { SVGAttributes } from 'react';

/** Včelí plástev: šestiúhelník s vykrojeným středem. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M12 1 21.5 6.5v11L12 23 2.5 17.5v-11L12 1Zm0 6-4.33 2.5v5L12 17l4.33-2.5v-5L12 7Z"
            />
        </svg>
    );
}
