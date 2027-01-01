/** vehicle_type as people read it. Orion keeps track of both kinds. */
export const VEHICLE_TYPES = { dot: 'DOT', 'non-dot': 'Non-DOT' };

export const formatGvwr = (pounds) => (pounds ? `${Number(pounds).toLocaleString('en-US')} lb` : null);
