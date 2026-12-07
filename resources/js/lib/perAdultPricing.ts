export type PerAdultRates = {
    adults: [number, number, number, number];
    child: number;
    infant: number;
    maxGuests: number;
};

export function estimatePerAdult(rates: PerAdultRates, adults: number, ages: number[]): number | null {
    if (adults + ages.length > rates.maxGuests) return null;

    const infants = ages.filter(age => age <= 2).length;
    return rates.adults[Math.min(adults, 4) - 1] * adults
        + rates.child * (ages.length - infants)
        + rates.infant * infants;
}
