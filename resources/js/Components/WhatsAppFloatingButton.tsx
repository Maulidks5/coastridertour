import { MessageCircle } from "lucide-react";
import { getWhatsAppLink, useSiteConfig } from "@/config/site";

export function WhatsAppFloatingButton() {
    const site = useSiteConfig();
    if (!site.whatsappNumber) return null;

    return (
        <a
            href={getWhatsAppLink("Hello Coast Rider Tour Company Limited, I would like help planning a Zanzibar tour.", site)}
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Chat with Coast Rider Tour Company Limited on WhatsApp"
            className="fixed bottom-[max(0.75rem,env(safe-area-inset-bottom))] right-3 z-30 inline-flex h-12 w-12 justify-center sm:bottom-6 sm:h-14 sm:w-auto items-center gap-2 rounded-full bg-[#25D366] font-bold sm:px-4 text-white shadow-[0_14px_35px_-8px_rgb(3_37_67/0.55)] transition hover:-translate-y-0.5 hover:brightness-95 sm:right-6"
        >
            <MessageCircle className="h-6 w-6" />
            <span className="hidden pr-1 text-sm sm:inline">Plan your tour</span>
        </a>
    );
}
