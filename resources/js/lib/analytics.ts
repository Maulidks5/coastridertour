import { router } from "@inertiajs/react";

type Choice = "allowed" | "declined" | null;
type Parameters = Record<string, string | boolean>;
declare global {
  interface Window {
    dataLayer?: unknown[];
    gtag?: (...args: unknown[]) => void;
    [key: `ga-disable-${string}`]: boolean | undefined;
  }
}

export const analyticsPreferenceKey = "coast-rider-analytics";
export const openAnalyticsSettings = "coast-rider-cookie-settings";

export const analyticsId = (() => {
  const id = document.querySelector<HTMLMetaElement>("meta[name=google-analytics-measurement-id]")?.content.trim();
  return id && /^G-[A-Z0-9]+$/.test(id) ? id : null;
})();

let choice: Choice = null;
let started = false;
let pagePath: string | null = null;
let lastLocation: string | null = null;

export function readAnalyticsChoice(): Choice {
  try {
    const saved = localStorage.getItem(analyticsPreferenceKey);
    return saved === "allowed" || saved === "declined" ? saved : null;
  } catch {
    return choice;
  }
}

export function saveAnalyticsChoice(next: Exclude<Choice, null>) {
  try {
    localStorage.setItem(analyticsPreferenceKey, next);
  } catch {
    // Use the visitor's choice for this page when browser storage is unavailable.
  }
  applyAnalyticsChoice(next);
}

export function analyticsPagePath(url: string): string | null {
  const path = new URL(url, window.location.origin).pathname.replace(/\/+$/, "") || "/";
  if (/^\/booking\/[^/]+\/success$/.test(path)) return "/booking/success";
  if (/^\/transfer-booking\/[^/]+\/success$/.test(path)) return "/transfer-booking/success";
  if (/^\/(?:tours|safaris|book)(?:\/[a-z0-9_-]+)?$/.test(path) || /^\/safaris\/[a-z0-9_-]+\/request$/.test(path)) {
    return path;
  }
  const publicPages = ["/", "/about", "/contact", "/transfers", "/feedback", "/kilimanjaro", "/privacy-policy",
    "/terms-and-conditions", "/booking-cancellation-policy", "/refund-policy"];
  return publicPages.includes(path) ? path : null;
}

function initialReferrer() {
  return /^https?:\/\//.test(document.referrer) ? new URL(document.referrer).origin : "";
}

function startTag(id: string) {
  window.dataLayer ??= [];
  window.gtag ??= function () {
    window.dataLayer?.push(arguments);
  };

  const pageLocation = new URL(pagePath ?? "/", window.location.origin).href;
  window.gtag("js", new Date());
  window.gtag("config", id, {
    send_page_view: false,
    allow_google_signals: false,
    allow_ad_personalization_signals: false,
    cookie_domain: window.location.hostname,
    page_location: pageLocation,
    page_referrer: initialReferrer(),
  });

  const script = document.createElement("script");
  script.async = true;
  script.src = `https://www.googletagmanager.com/gtag/js?id=${id}`;
  document.head.appendChild(script);
  started = true;
}

function updatePageView() {
  if (!analyticsId) return;
  const enabled = choice === "allowed" && pagePath !== null;
  window[`ga-disable-${analyticsId}`] = !enabled;
  if (!enabled) return;

  if (!started) startTag(analyticsId);
  const location = new URL(pagePath!, window.location.origin).href;
  if (location === lastLocation) return;

  const context = { page_location: location, page_referrer: lastLocation ?? initialReferrer() };
  window.gtag?.("set", context);
  window.gtag?.("event", "page_view", { ...context, send_to: analyticsId });
  lastLocation = location;
}

function applyAnalyticsChoice(next: Choice) {
  choice = next;
  if (next !== "allowed") {
    lastLocation = null;
    for (const cookie of document.cookie.split(";")) {
      const name = cookie.split("=")[0].trim();
      if (name === "_ga" || name.startsWith("_ga_")) {
        document.cookie = `${name}=; Max-Age=0; Path=/`;
        document.cookie = `${name}=; Max-Age=0; Path=/; Domain=${window.location.hostname}`;
      }
    }
  }
  updatePageView();
}

function trackEvent(event: string, parameters: Parameters = {}) {
  if (!analyticsId || choice !== "allowed" || !pagePath) return;
  window.gtag?.("event", event, {
    ...parameters,
    page_location: new URL(pagePath, window.location.origin).href,
    send_to: analyticsId,
  });
}

function trackBooking(service: unknown) {
  if (service === "tour" || service === "safari" || service === "transfer") {
    trackEvent("generate_lead", { service_type: service });
  }
}

function trackWhatsApp(event: MouseEvent) {
  if (event.type === "auxclick" && event.button !== 1) return;
  const anchor = event.target instanceof Element ? event.target.closest("a[href]") : null;
  if (!(anchor instanceof HTMLAnchorElement)) return;
  if (["wa.me", "api.whatsapp.com", "web.whatsapp.com"].includes(anchor.hostname)) {
    trackEvent("whatsapp_click");
  }
}

export function initializeAnalytics(initialPage: { url: string }) {
  if (!analyticsId) return;

  pagePath = analyticsPagePath(initialPage.url);
  applyAnalyticsChoice(readAnalyticsChoice());
  router.on("navigate", ({ detail: { page } }) => {
    pagePath = analyticsPagePath(page.url);
    if (!pagePath) lastLocation = null;
    updatePageView();
  });
  router.on("flash", ({ detail: { flash } }) => trackBooking(flash.bookingAnalytics));

  document.addEventListener("click", trackWhatsApp, true);
  document.addEventListener("auxclick", trackWhatsApp, true);
  window.addEventListener("storage", ({ key }) => {
    if (key === analyticsPreferenceKey || key === null) applyAnalyticsChoice(readAnalyticsChoice());
  });
}
