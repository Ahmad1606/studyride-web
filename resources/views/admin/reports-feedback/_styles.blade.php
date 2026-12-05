<style>
    /* ===== Reports & Feedback (shared by both tabs) ===== */

    .rf-subtitle { color: #8994a5; font-size: 14px; }
    .rf-muted { color: #8994a5; font-size: 13px; }
    .rf-alert { font-size: 14px; border-radius: 10px; }

    /* Tabs */
    .rf-tabs { display: flex; flex-wrap: wrap; gap: 6px; border-bottom: 1px solid #e4e9ee; margin-bottom: 22px; }
    .rf-tab { display: inline-flex; align-items: center; gap: 8px; padding: 11px 18px; font-size: 15px; font-weight: 600; color: #4b5a70; text-decoration: none; border-bottom: 3px solid transparent; margin-bottom: -1px; }
    .rf-tab:hover { color: #08bbd0; }
    .rf-tab.active { color: #08bbd0; border-bottom-color: #08bbd0; }

    /* Cards */
    .rf-card { border: 1px solid #edf0f3; border-radius: 14px; background: #ffffff; box-shadow: 0 2px 10px rgba(23, 37, 58, 0.05); }
    .rf-stat { display: flex; align-items: center; gap: 14px; padding: 18px; height: 100%; text-decoration: none; color: inherit; transition: border-color .15s, box-shadow .15s; }
    a.rf-stat:hover { border-color: #bfeef4; color: inherit; }
    .rf-stat.active { border-color: #08bbd0; box-shadow: 0 0 0 2px rgba(8, 187, 208, 0.18); }
    .rf-stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 21px; flex-shrink: 0; }
    .rf-icon-cyan   { background: #e5f7fa; color: #08aabd; }
    .rf-icon-green  { background: #e8f8ef; color: #1f9d55; }
    .rf-icon-amber  { background: #fff4df; color: #e18a00; }
    .rf-icon-blue   { background: #e9f2ff; color: #2869e6; }
    .rf-icon-orange { background: #fff3df; color: #ef8700; }
    .rf-icon-red    { background: #fff1f2; color: #dc3545; }
    .rf-stat-number { color: #17253a; font-size: 26px; font-weight: 700; line-height: 1.1; }
    .rf-stat-label { color: #4b5a70; font-size: 14px; font-weight: 600; }
    .rf-stat-sub { color: #8994a5; font-size: 12.5px; }

    .rf-section-title { color: #17253a; font-size: 17px; font-weight: 700; margin-bottom: 2px; }
    .rf-section-subtitle { color: #8994a5; font-size: 13.5px; margin-bottom: 0; }

    /* Form */
    .rf-label { display: block; color: #5e6b7d; font-size: 13px; font-weight: 600; margin-bottom: 5px; }
    .rf-input { font-size: 14px; border-color: #e1e6eb; min-height: 40px; }
    .rf-input:focus { border-color: #08bbd0; box-shadow: 0 0 0 0.2rem rgba(8, 187, 208, 0.15); }
    .rf-input-icon { background: #f8fafb; border-color: #e1e6eb; color: #8994a5; }

    /* Buttons */
    .rf-btn-primary { background: #08bbd0; border: 1px solid #08bbd0; color: #fff; font-size: 14px; font-weight: 600; min-height: 40px; }
    .rf-btn-primary:hover { background: #2c7c96; border-color: #2c7c96; color: #fff; }
    .rf-btn-outline { background: #fff; border: 1px solid #08bbd0; color: #08aabd; font-size: 14px; font-weight: 600; min-height: 40px; }
    .rf-btn-outline:hover { background: #e5f7fa; color: #2c7c96; }
    .rf-btn-light { background: #f4f6f8; border: 1px solid #e7ebef; color: #4b5a70; font-size: 14px; min-height: 40px; }
    .rf-btn-light:hover { background: #e9edf1; color: #17253a; }
    .rf-btn-danger { background: #dc3545; border: 1px solid #dc3545; color: #fff; font-size: 14px; font-weight: 600; }
    .rf-btn-danger:hover { background: #b62a37; color: #fff; }
    .rf-btn-delete-text { background: transparent; border: none; color: #dc3545; font-size: 14px; font-weight: 600; }
    .rf-btn-delete-text:hover { background: #fff1f2; color: #dc3545; }

    .rf-action-btn { width: 38px; height: 38px; padding: 0; border: none; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; text-decoration: none; }
    .rf-action-view { background: #e5f7fa; color: #08aabd; }
    .rf-action-view:hover { background: #08bbd0; color: #fff; }
    .rf-action-print { background: #eef2ff; color: #4f5bd5; }
    .rf-action-print:hover { background: #4f5bd5; color: #fff; }
    .rf-action-delete { background: #fff1f2; color: #dc3545; }
    .rf-action-delete:hover { background: #dc3545; color: #fff; }

    /* Quick range chips */
    .rf-chip-link { display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 600; background: #f4f6f8; color: #4b5a70; text-decoration: none; border: 1px solid #e7ebef; }
    .rf-chip-link:hover, .rf-chip-link.active { background: #e5f7fa; color: #08aabd; border-color: #bfeef4; }

    /* Table */
    .rf-table { font-size: 14.5px; }
    .rf-table thead th { background: #f8fafb; color: #8994a5; font-size: 12.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; border-bottom: 1px solid #edf0f3; padding: 12px 14px; white-space: nowrap; }
    .rf-table tbody td { color: #4b5a70; border-bottom: 1px solid #f1f3f5; padding: 14px; vertical-align: middle; }
    .rf-table tbody tr:hover { background: #fbfdfe; }
    .rf-strong { color: #17253a; font-weight: 600; }
    .rf-description { max-width: 320px; }
    .rf-rating { color: #ef8700; font-weight: 700; white-space: nowrap; }
    .rf-empty-icon { font-size: 38px; color: #c5ccd5; }

    /* Badges */
    .rf-badge { display: inline-flex; align-items: center; gap: 5px; padding: 5px 11px; border-radius: 20px; font-size: 13px; font-weight: 600; white-space: nowrap; }
    .rf-type-feedback  { background: #e5f7fa; color: #08aabd; }
    .rf-type-delay     { background: #fff4df; color: #c97a00; }
    .rf-type-driver    { background: #fff1f2; color: #dc3545; }
    .rf-type-condition { background: #f3ecff; color: #7c4dcc; }
    .rf-type-crowd     { background: #e9f2ff; color: #2869e6; }
    .rf-type-app       { background: #eef1f5; color: #4b5a70; }
    .rf-type-other     { background: #f4f6f8; color: #718096; }
    .rf-status-running   { background: #e8f8ef; color: #1f9d55; }
    .rf-status-completed { background: #e5f7fa; color: #2c7c96; }
    .rf-status-other     { background: #f4f6f8; color: #718096; }
    .rf-checkin-in  { background: #e8f8ef; color: #1f9d55; }
    .rf-checkin-out { background: #eef1f5; color: #4b5a70; }
    .rf-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; display: inline-block; }

    /* Modal */
    .rf-modal { border: none; border-radius: 16px; overflow: hidden; }
    .rf-modal .modal-header { border-bottom: 1px solid #edf0f3; padding: 18px 24px; }
    .rf-modal .modal-footer { border-top: 1px solid #edf0f3; padding: 14px 24px; }
    .rf-modal .modal-title { color: #17253a; font-size: 18px; font-weight: 700; }
    .rf-detail-block { background: #f8fafb; border: 1px solid #edf0f3; border-radius: 12px; padding: 16px 18px; }
    .rf-detail-title { color: #2c7c96; font-size: 13.5px; font-weight: 700; margin-bottom: 10px; }
    .rf-detail-row { display: flex; justify-content: space-between; gap: 14px; font-size: 14px; padding: 5px 0; }
    .rf-detail-row span { color: #8994a5; }
    .rf-detail-row strong { color: #17253a; text-align: right; word-break: break-word; }
    .rf-description-full { color: #17253a; font-size: 15px; line-height: 1.65; white-space: pre-line; }
    .rf-route-line { color: #17253a; font-size: 14px; line-height: 1.9; }

    /* Pagination */
    .pagination { margin-bottom: 0; }
    .pagination .page-link { font-size: 14px; color: #2c7c96; }
    .pagination .page-item.active .page-link { background: #08bbd0; border-color: #08bbd0; color: #fff; }
</style>