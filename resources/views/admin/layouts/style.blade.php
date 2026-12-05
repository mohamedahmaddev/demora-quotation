<style>
    :root { --brown:#5a3d24; --brown-2:#6d4c2f; --gold:#b8893b; --cream:#faf6ef; }
    html { -webkit-text-size-adjust: 100%; }
    body {
        font-family: 'Inter','Cairo',system-ui,sans-serif;
        background: var(--cream);
        background-image:
            radial-gradient(900px 500px at 8% -5%, rgba(184,137,59,.28), transparent 60%),
            radial-gradient(800px 600px at 100% 10%, rgba(109,76,47,.22), transparent 60%),
            radial-gradient(700px 500px at 40% 110%, rgba(232,211,162,.45), transparent 60%);
        background-attachment: fixed;
        color: #2a1d12;
        overflow-x: hidden;
    }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24; }
    [lang="ar"], [dir="rtl"], .font-ar { font-family: 'Cairo','Inter',sans-serif; }

    /* Glass surfaces: every card / panel / table wrapper in the app */
    .bg-surface-container-lowest, .bg-white:not(button):not(input):not(select):not(textarea):not(kbd) {
        position: relative;
        background-color: rgba(255,255,255,.34) !important;
        background-image: linear-gradient(157deg, rgba(255,255,255,.72) 0%, rgba(255,255,255,.16) 38%, rgba(255,255,255,.30) 72%, rgba(255,255,255,.52) 100%) !important;
        -webkit-backdrop-filter: blur(24px) saturate(1.7);
        backdrop-filter: blur(24px) saturate(1.7);
        border-color: rgba(255,255,255,.85) !important;
        box-shadow: 0 12px 38px rgba(74,50,32,.13), inset 0 1px 0 rgba(255,255,255,.98), inset 0 -1px 0 rgba(255,255,255,.30) !important;
    }
    .glass {
        position: relative;
        background: linear-gradient(158deg, rgba(255,255,255,.62) 0%, rgba(255,255,255,.20) 42%, rgba(255,255,255,.38) 100%);
        -webkit-backdrop-filter: blur(26px) saturate(1.8);
        backdrop-filter: blur(26px) saturate(1.8);
        border: 1px solid rgba(255,255,255,.9);
        box-shadow: 0 20px 55px rgba(74,50,32,.17), inset 0 1px 0 rgba(255,255,255,1), inset 0 -22px 46px rgba(255,255,255,.16);
    }
    /* Diagonal sheen across glass panels */
    .glass::after, main .bg-surface-container-lowest::after {
        content: ''; position: absolute; inset: 0; pointer-events: none; border-radius: inherit;
        background: linear-gradient(115deg, rgba(255,255,255,.55) 0%, rgba(255,255,255,0) 28%, rgba(255,255,255,0) 70%, rgba(255,255,255,.22) 100%);
        opacity: .85;
    }
    main .border-outline-variant, main .border-slate-100, main .border-slate-200 { border-color: rgba(184,137,59,.22) !important; }
    main .rounded-lg, main .rounded-xl { border-radius: 1rem !important; }
    main .rounded-DEFAULT, main .rounded { border-radius: .6rem !important; }
    main .shadow-sm { box-shadow: 0 6px 24px rgba(74,50,32,.08) !important; }
    main input:not([type=checkbox]):not([type=file]), main select, main textarea {
        background-color: rgba(255,255,255,.75); border-radius: .6rem;
    }
    main input:focus, main select:focus, main textarea:focus { border-color: var(--gold) !important; box-shadow: 0 0 0 3px rgba(184,137,59,.25) !important; outline: none; }
    thead tr, thead { background: rgba(184,137,59,.10) !important; }
    tbody tr:hover { background: rgba(184,137,59,.07); }

    /* Tables scroll sideways instead of breaking the page on phones */
    main .overflow-hidden:has(> table), main .overflow-x-auto { overflow-x: auto !important; -webkit-overflow-scrolling: touch; }
    main table { min-width: 560px; }

    /* Layout shell */
    #sidebar { transition: transform .25s ease; }
    @media (max-width: 767px) {
        #sidebar { transform: translateX(-105%); }
        body.nav-open #sidebar { transform: translateX(0); }
        main > div, main .p-6, main .md\:p-10 { padding-left: 1rem !important; padding-right: 1rem !important; }
        main h1, main h2 { font-size: 1.5rem !important; line-height: 2rem !important; }
        main form .grid { grid-template-columns: minmax(0,1fr) !important; }
        main .flex-row.justify-between, main .lg\:flex-row { flex-wrap: wrap; }
    }

    /* Quotation builder: item rows become stacked cards on phones */
    @media (max-width: 767px) {
        main table:has(#items-body) { min-width: 0 !important; }
        main table:has(#items-body) thead { display: none; }
        #items-body, #items-body tr, #items-body td { display: block; }
        #items-body tr { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; padding: 1rem; margin-bottom: .9rem;
            background: rgba(255,255,255,.6); border: 1px solid rgba(184,137,59,.25); border-radius: 1rem; position: relative; }
        #items-body td { padding: 0 !important; }
        #items-body td:nth-child(1), #items-body .cell-product { display: none; }
        #items-body td:nth-child(2) { display: block; position: absolute; top: .6rem; width: 52px; height: 52px; padding: 0 !important; }
        #items-body td:nth-child(2) { left: .7rem !important; right: auto !important; }
        #items-body td:nth-child(2) > div { width: 52px !important; height: 52px !important; border-radius: 12px; }
        #items-body .cell-name { grid-column: 1 / -1; grid-row: 1; padding-top: 2.6rem !important; }
        #items-body .cell-qty { grid-column: 1; grid-row: 2; }
        #items-body .cell-price { grid-column: 2; grid-row: 2; }
        #items-body .cell-total { grid-column: 1 / -1; grid-row: 3; text-align: start; font-size: 1rem; color:#4a3220; }
        #items-body .cell-qty::before { content: 'Qty'; display:block; font-size:.7rem; color:#8c7a66; margin-bottom:.15rem; }
        #items-body .cell-price::before { content: 'Unit price'; display:block; font-size:.7rem; color:#8c7a66; margin-bottom:.15rem; }
        #items-body .cell-total::before { content: 'Line total: '; font-weight: 400; color:#8c7a66; font-size:.8rem; }
        html[dir="rtl"] #items-body .cell-qty::before { content: 'الكمية'; }
        html[dir="rtl"] #items-body .cell-price::before { content: 'سعر الوحدة'; }
        html[dir="rtl"] #items-body .cell-total::before { content: 'إجمالي البند: '; }
        #items-body td:nth-child(8) { position: absolute; top: .3rem; }
        #items-body td:nth-child(8) { right: .3rem !important; left: auto !important; }
        html[dir="rtl"] #items-body td:nth-child(5)::before { content: 'الكمية'; }
        html[dir="rtl"] #items-body td:nth-child(6)::before { content: 'سعر الوحدة'; }
        html[dir="rtl"] #items-body td:nth-child(7)::before { content: 'إجمالي البند: '; }
    }
    ::-webkit-scrollbar { width: 7px; height: 7px; }
    ::-webkit-scrollbar-thumb { background: #d3c4ac; border-radius: 4px; }

    /* Arabic (RTL): mirror the shell so the sidebar sits on the right. */
    html[dir="rtl"] #sidebar { left: auto; right: 0; border-radius: 24px 0 0 24px; }
    html[dir="rtl"] main { margin-left: 0; margin-right: 16rem; }
    @media (max-width: 767px) {
        html[dir="rtl"] main { margin-right: 0; }
        html[dir="rtl"] #sidebar { transform: translateX(105%); }
        html[dir="rtl"] body.nav-open #sidebar { transform: translateX(0); }
    }
</style>
