<?php
/**
 * TicketController (admin) — مشاهده و پاسخ‌دهی تیکت‌ها.
 */
final class AdminTicketController extends AdminBaseController
{
    public function index(): void
    {
        $f = ['status' => (string) get('status', '')];
        $this->admin('tickets/index', [
            'title'        => 'تیکت‌ها',
            'admin_active' => 'tickets',
            'tickets'      => Ticket::listing($f),
            'filters'      => $f,
        ]);
    }

    public function show(array $params): void
    {
        $ticket = Ticket::findById((int) ($params['id'] ?? 0));
        if (!$ticket) {
            abort(404);
        }
        $this->admin('tickets/show', [
            'title'        => 'تیکت ' . e($ticket['ticket_code']),
            'admin_active' => 'tickets',
            'ticket'       => $ticket,
            'messages'     => Ticket::messages((int) $ticket['id']),
        ]);
    }

    public function reply(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        if (!Ticket::findById($id)) {
            abort(404);
        }
        $body = trim((string) post('body', ''));
        if (mb_strlen($body) < 1) {
            flash('admin_err', 'متن پاسخ خالی است.');
            redirect('/admin/tickets/' . $id);
        }
        Ticket::reply($id, (int) Auth::id(), $body);
        flash('admin_ok', 'پاسخ ارسال شد.');
        redirect('/admin/tickets/' . $id);
    }

    public function close(array $params): void
    {
        $this->requirePost();
        $id = (int) ($params['id'] ?? 0);
        Ticket::setStatus($id, 'closed');
        flash('admin_ok', 'تیکت بسته شد.');
        redirect('/admin/tickets/' . $id);
    }
}
