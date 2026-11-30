<style>

.card {
    border: 1px solid var(--rn-border-soft);
    box-shadow: var(--rn-shadow-sm);
    border-radius: 1.2rem;
    overflow: hidden;
}

.card-header {
    padding: 1rem 1.35rem;
    font-weight: 800;
    letter-spacing: -.01em;
}

.btn {
    font-weight: 800;
    transition: transform .18s ease, box-shadow .18s ease;
}

.btn-primary {
    box-shadow: 0 7px 18px rgba(245, 50, 122, .18);
}

.btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 22px rgba(245, 50, 122, .24);
}

.form-control,
.form-select {
    border-color: var(--rn-border);
    min-height: 2.8rem;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--rn-400);
    box-shadow: 0 0 0 .22rem rgba(245, 50, 122, .12);
}

.table thead th {
    background: var(--rn-50);
    color: var(--rn-700);
    font-size: .76rem;
    text-transform: uppercase;
    letter-spacing: .06em;
    border-bottom: 1px solid var(--rn-border);
}

.table td {
    vertical-align: middle;
}

.page-heading {
    font-family: var(--rn-font-display);
    font-size: clamp(1.5rem, 3vw, 2.2rem);
}

.page-subtitle {
    color: var(--rn-muted);
}

.master-timeline {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(48px, 1fr));
    gap: 4px;
}

.timeline-slot {
    font-size: .65rem;
    text-align: center;
    padding: .3rem .1rem;
    border-radius: .4rem;
    font-weight: 800;
}

.timeline-slot.is-busy {
    background: #f4dce5;
    color: #a43b64;
}

.timeline-slot.is-free {
    background: #e5f6ee;
    color: #25835e;
}

@media (max-width: 767px) {
    main.container {
        padding-top: 1.25rem;
    }

    .card-header {
        padding: .9rem 1rem;
    }

    .table {
        font-size: .85rem;
    }
}
</style>
