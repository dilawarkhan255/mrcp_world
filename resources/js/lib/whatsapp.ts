/**
 * The site's WhatsApp chat link (shared prop links.whatsapp_chat) with a ready message about a
 * payment. Only a wa.me number link takes a message; a group invite link is returned unchanged.
 */
export const PAYMENT_HELP_MESSAGE = 'Hi MRCP World, I need help with my payment.';

export function whatsappHelpLink(link: string | null, message: string = PAYMENT_HELP_MESSAGE): string | null {
    if (!link) return null;
    return link.startsWith('https://wa.me/') ? `${link}?text=${encodeURIComponent(message)}` : link;
}
