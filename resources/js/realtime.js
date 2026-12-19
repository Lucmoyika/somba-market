function showRealtimeMessage(message) {
    const text = message?.message || message?.sender_name || message?.order_number;
    if (typeof text !== 'string' || text.length === 0) return;

    const toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.className = 'fixed bottom-4 right-4 z-[100] max-w-sm rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white shadow-xl';

    const url = message.url;
    if (typeof url === 'string' && url.startsWith('/') && !url.startsWith('//')) {
        const link = document.createElement('a');
        link.href = url;
        link.textContent = text;
        link.className = 'underline decoration-white/40 underline-offset-2';
        toast.append(link);
    } else {
        toast.textContent = text;
    }

    document.body.append(toast);
    window.setTimeout(() => toast.remove(), 6000);
}

document.addEventListener('DOMContentLoaded', () => {
    if (!window.Echo) return;

    const userId = document.body.dataset.userId;
    if (userId) {
        window.Echo.private(`App.Models.User.${userId}`)
            .notification((notification) => showRealtimeMessage(notification));
    }

    document.querySelectorAll('[data-order-channel]').forEach((element) => {
        const orderId = element.dataset.orderChannel;
        if (!orderId) return;

        window.Echo.private(`orders.${orderId}`)
            .listen('.order.status.updated', (event) => showRealtimeMessage({
                message: `${event.order_number}: ${event.status}`,
            }))
            .listen('.payment.status.updated', (event) => showRealtimeMessage({
                message: `${event.order_number}: payment ${event.status}`,
            }));
    });

    document.querySelectorAll('[data-order-conversation-channel]').forEach((element) => {
        const orderId = element.dataset.orderConversationChannel;
        if (!orderId) return;

        window.Echo.private(`order-conversations.${orderId}`)
            .listen('.marketplace.message.sent', (event) => showRealtimeMessage({
                message: `${event.sender_name}: ${event.body}`,
            }));
    });

    document.querySelectorAll('[data-service-booking-channel]').forEach((element) => {
        const bookingId = element.dataset.serviceBookingChannel;
        if (!bookingId) return;

        window.Echo.private(`service-bookings.${bookingId}`)
            .listen('.marketplace.message.sent', (event) => showRealtimeMessage({
                message: `${event.sender_name}: ${event.body}`,
            }));
    });
});
