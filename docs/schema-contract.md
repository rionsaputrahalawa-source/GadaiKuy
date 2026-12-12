# Kontrak data GadaiKuy

Semua tabel domain mempunyai id integer serta created_at dan updated_at, kecuali notifications (UUID), tariff/settings (konfigurasi), dan tabel bawaan Laravel yang mengikuti konvensinya. Semua nominal berupa integer rupiah. Tarif dan persentase disimpan dalam basis points (100 = 1%, 8000 = 80%).

- users: name, email (unique), employee_id (nullable, unique), password, role (admin, petugas, nasabah), phone (nullable), address (nullable), identity_path (nullable), verified_at (nullable), is_active (default true), email_verified_at, remember_token.
- categories: name (unique), is_active.
- settings: key (primary), value (string). Keys max_loan_bps=8000, admin_fee=25000, fine_daily_bps=100, fine_max_days=7.
- tariffs: days (unique), interest_bps, is_active. Default 14/100, 30/200, 60/400.
- applications: reference (unique), user_id, category_id, type (online/direct), item_name, brand, model, purchase_year, condition, accessories, notes, photos (JSON), status (submitted/estimated/inspection/offered/agreed/rejected/cancelled/disbursed), estimate, appraisal, inspection_notes, requested_amount, tenor, terms_snapshot (JSON), inspected_by, inspected_at, agreed_at, rejection_reason.
- loans: number, user_id, application_id (unique), officer_id, principal, appraisal, tenor_days, interest_rate_bp, interest_amount, admin_fee, net_disbursed, receipt_snapshot (identitas dan barang pada saat pencairan), originated_on, due_on, original_due_on, daily_fine_bp, fine_cap_days, max_ltv_bp, carried_fine, qr_token, settled_at, status (active,auction_review,auction,settled,sold).
- payments: loan_id, requested_by, reference, type (settlement,extension,auction), status (pending,confirmed,rejected), principal_amount, interest_amount, fine_amount, total, tenor_days, rate_bp, due_before, due_after, confirmed_at, confirmed_by.
- inventory_items: loan_id (unique), location, shelf, stored_at, status (stored/ready/returned/sold), released_at, released_by.
- auctions: loan_id (unique), requested_by, reviewed_by, status (submitted/pending/approved/rejected/in_progress/sold/completed), sale_amount, principal_amount, interest_amount, fine_amount, surplus, shortfall, notes, sale_reference, sold_at, completed_at. auction_events tracks state changes.
- audit_logs: user_id (nullable), action, entity_type, entity_id (nullable), details (nullable JSON).
- notifications: standard Laravel id UUID, type, notifiable_type='App\\Models\\User', notifiable_id, data (JSON with title, message, optional url), read_at, timestamps. Additional event_key (nullable, unique) for idempotent reminders.

Routes provided by documents: reports.index GET /laporan, reports.pdf GET /laporan/pdf (?type=&from=&to=) admin; loans.receipt GET /transaksi/{loan}/bukti permitted owner and staff; qr.show GET /verifikasi/{token} staff. Scheduled command gadai:pengingat.
