<style>
    @page { margin: 0px; }
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 12px;
        color: #23283B;
        margin: 0;
        padding: 0;
        background: #EEF1FC;
    }
    .statement-page {
        padding: 34px 38px 34px 38px;
    }

    /* Header banner */
    .statement-banner {
        text-align: center;
        padding: 4px 0 20px 0;
    }
    .statement-banner img { width: 130px; }
    .statement-banner .bank-name {
        font-size: 12px;
        font-weight: 400;
        letter-spacing: 1px;
        color: #6E7BA6;
        margin-top: 6px;
    }
    .statement-banner .doc-title {
        font-size: 19px;
        font-weight: 700;
        color: #14203F;
        margin-top: 6px;
    }

    /* Card */
    .statement-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 24px 28px;
        margin-bottom: 18px;
    }
    .statement-card h3.statement-section-title {
        font-size: 14px;
        font-weight: 700;
        color: #14203F;
        margin: 0 0 16px 2px;
    }

    table.statement-grid { width: 100%; border-collapse: collapse; }
    table.statement-grid td {
        vertical-align: top;
        padding: 0 10px 18px 0;
        width: 25%;
    }
    table.statement-grid .label {
        font-size: 12.5px;
        font-weight: 700;
        color: #14203F;
        margin-bottom: 5px;
    }
    table.statement-grid .value {
        font-size: 13px;
        font-weight: 400;
        color: #23283B;
    }

    /* Data table (transactions, repayments, etc.) */
    table.statement-table { width: 100%; border-collapse: collapse; }
    table.statement-table thead th {
        background: #EEF1FC;
        color: #14203F;
        font-size: 11.5px;
        font-weight: 700;
        text-align: left;
        padding: 12px 12px;
    }
    table.statement-table thead th.num { text-align: right; }
    table.statement-table tbody td {
        padding: 12px 12px;
        font-size: 11.5px;
        color: #33384A;
        vertical-align: top;
    }
    table.statement-table tbody td.num { text-align: right; white-space: nowrap; }
    table.statement-table tbody tr.odd { background: #F7F8FD; }

    /* Watermark */
    .statement-watermark {
        position: fixed;
        top: 560px;
        left: 50%;
        width: 620px;
        margin-left: -310px;
        opacity: 0.06;
        z-index: 10;
    }
    .statement-watermark img {
        width: 100%;
        transform: rotate(-28deg);
    }

    /* Footer (normal flow, so it only renders once — at the end of the
       document, on the last page — instead of repeating on every page) */
    .statement-footer {
        margin: 24px 38px 34px 38px;
        background: #ffffff;
        border-radius: 16px;
        padding: 22px 26px;
        page-break-inside: avoid;
    }
    .statement-footer > table { width: 100%; border-collapse: collapse; }
    .statement-footer .flogo { width: 130px; vertical-align: top; padding-top: 4px; }
    .statement-footer .flogo img { width: 90px; }

    table.statement-contact-grid { width: 100%; border-collapse: collapse; margin-top: 14px; }
    table.statement-contact-grid td { padding: 5px 10px 5px 0; font-size: 11px; color: #33384A; vertical-align: middle; }
    table.statement-contact-grid .icon {
        display: inline-block;
        width: 18px; height: 18px;
        line-height: 18px;
        text-align: center;
        border-radius: 50%;
        background: #E4E9FA;
        color: #3557C7;
        font-size: 10px;
        margin-right: 8px;
    }

    .statement-footer .fstamp-cell { width: 190px; vertical-align: middle; text-align: right; }
    .statement-footer .fstamp {
        display: inline-block;
        border: 1.5px solid #7C93E8;
        border-radius: 8px;
        padding: 10px 14px;
        text-align: left;
        width: 170px;
    }
    .statement-footer .fstamp table { width: 100%; border-collapse: collapse; }
    .statement-footer .fstamp .slogo { width: 34px; vertical-align: middle; }
    .statement-footer .fstamp .slogo img { width: 28px; }
    .statement-footer .fstamp .stitle { font-size: 8px; font-weight: 700; color: #14203F; line-height: 1.3; padding-left: 6px; }
    .statement-footer .fstamp .ssub { font-size: 6.5px; font-weight: 700; color: #14203F; }
    .statement-footer .fstamp-sign {
        margin-top: 10px;
        text-align: center;
        border-top: 1px solid #C7CFEA;
        padding-top: 4px;
        font-size: 7px;
        color: #9AA4C7;
    }
</style>
