const P: Record<string, string> = {
    home: 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
    building: 'M4 21V5l8-3 8 3v16M9 21v-5h6v5M8 9h2M14 9h2M8 13h2M14 13h2',
    users: 'M9 11a3 3 0 100-6 3 3 0 000 6zM3 20c0-3 3-5 6-5s6 2 6 5M17 11a3 3 0 100-6M21 20c0-2-1.5-4-4-4.6',
    user: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-4 4-6 8-6s8 2 8 6',
    route: 'M5 19a2 2 0 100-4 2 2 0 000 4zM19 9a2 2 0 100-4 2 2 0 000 4zM7 17h6a4 4 0 004-4V9M5 15V9a4 4 0 014-4h2',
    form: 'M7 3h8l4 4v14H7zM15 3v5h4M10 12h6M10 16h6',
    scale: 'M12 3v18M5 7h14M5 7l-3 7a3 3 0 006 0zM19 7l-3 7a3 3 0 006 0z',
    bank: 'M3 9l9-6 9 6M5 10v8M9 10v8M15 10v8M19 10v8M3 21h18',
    book: 'M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2zM4 19a2 2 0 012-2h13',
    check: 'M5 12l4 4 10-10M3 5h18v14H3z',
    trophy: 'M8 4h8v6a4 4 0 01-8 0zM5 4H3v3a3 3 0 003 3M19 4h2v3a3 3 0 01-3 3M12 14v4M8 21h8M10 18h4',
    task: 'M9 11l2 2 4-4M5 4h14v17H5zM9 4v3h6V4',
    lab: 'M9 3h6M10 3v6l-6 10a2 2 0 002 3h12a2 2 0 002-3l-6-10V3',
    chart: 'M4 20V10M10 20V4M16 20v-8M22 20H2',
    plan: 'M5 4h14v16H5zM9 9h6M9 13h6M9 17h3',
    badge: 'M12 15a6 6 0 100-12 6 6 0 000 12zM8 14l-2 7 6-3 6 3-2-7',
    key: 'M15 8a4 4 0 11-3.5 6L3 14v3h3v-2h2v-2l3.5-.5A4 4 0 0115 8z',
    bell: 'M6 8a6 6 0 1112 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 003.4 0',
    source: 'M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3A4 4 0 0011 18.7l1-1',
    gear: 'M12 15a3 3 0 100-6 3 3 0 000 6zM19 12l2-1-2-4-2 .5-1.5-1.2L15 4h-4l-.5 2.3L9 7.5 7 7 5 11l2 1v0l-2 1 2 4 2-.5 1.5 1.2L11 20h4l.5-2.3L17 16.5l2 .5 2-4z',
    globe: 'M12 21a9 9 0 100-18 9 9 0 000 18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
    play: 'M8 5v14l11-7z',
    arrow: 'M19 12H5M11 6l-6 6 6 6',
    flag: 'M5 21V4h11l-1.5 4L16 12H5',
    lock: 'M6 11h12v10H6zM8 11V7a4 4 0 018 0v4',
    star: 'M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.5 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z',
    eye: 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 15a3 3 0 100-6 3 3 0 000 6z',
    plus: 'M12 5v14M5 12h14',
};
export default function Icon({ name, size = 20, className = '' }: { name: string; size?: number; className?: string }) {
    return (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" className={className}>
            <path d={P[name] || P.home} />
        </svg>
    );
}
