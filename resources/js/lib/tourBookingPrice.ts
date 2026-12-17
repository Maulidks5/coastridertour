import { estimatePerAdult } from "@/lib/perAdultPricing";
import type { TourPricing } from "@/types/tour";

export function estimateTourBooking(
  pricing: TourPricing,
  price: number,
  bookingType: "shared" | "private",
  adults: number,
  ages: number[],
) {
  if (pricing.perAdultRates) {
    return estimatePerAdult(pricing.perAdultRates, adults, ages);
  }

  if (bookingType === "private") {
    const guests = adults + ages.length;
    const tier = pricing.privateTiers.find(({ min, max }) => guests >= min && guests <= max);
    if (tier?.price == null) return null;

    return tier.price + (pricing.privateChildSupplement ?? 0) * ages.length;
  }

  const children = ages.filter((age) => age >= 4).length;
  const infants = ages.length - children;
  const regularAdultPrice = pricing.sharedAdultPrice ?? (price > 0 ? price : null);
  if (regularAdultPrice === null) return null;
  if ((children > 0 && pricing.sharedChildPrice === null) || (infants > 0 && pricing.sharedInfantPrice === null)) {
    return null;
  }

  const adultPrice = adults + children >= 6
    ? pricing.sharedGroupAdultPrice ?? regularAdultPrice
    : regularAdultPrice;

  return adultPrice * adults + (pricing.sharedChildPrice ?? 0) * children + (pricing.sharedInfantPrice ?? 0) * infants;
}
