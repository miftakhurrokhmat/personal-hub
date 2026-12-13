<div>
    <x-filament-panels::header
        :actions="$actions"
        :breadcrumbs="$breadcrumbs"
        :heading="$heading"
        :subheading="$subheading" />

    <style>
        .fi-tabs {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem !important;
            background: transparent !important;
            border: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin-top: 0.5rem;
        }

        @media (min-width: 768px) {
            .fi-tabs {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (min-width: 1280px) {
            .fi-tabs {
                grid-template-columns: repeat(6, minmax(0, 1fr));
            }
        }

        .fi-tabs-item {
            display: flex !important;
            flex-direction: column-reverse !important;
            align-items: flex-start !important;
            justify-content: space-between !important;
            gap: 0.35rem !important;
            padding: 1rem 1.15rem !important;
            border-radius: 0.75rem !important;
            background-color: #ffffff !important;
            border: 1px solid #e5e7eb !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
            transition: all 0.15s ease !important;
            min-height: 5.5rem;
        }

        .dark .fi-tabs-item {
            background-color: #111827 !important;
            border-color: #374151 !important;
        }

        .fi-tabs-item:hover {
            border-color: #10b981 !important;
            transform: translateY(-1px);
        }

        .fi-tabs-item-active {
            border-color: #10b981 !important;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2) !important;
            background-color: #ecfdf5 !important;
        }

        .dark .fi-tabs-item-active {
            background-color: rgba(16, 185, 129, 0.12) !important;
        }

        .fi-tabs-item-label {
            font-size: 0.875rem !important;
            font-weight: 600 !important;
            color: #4b5563 !important;
        }

        .dark .fi-tabs-item-label {
            color: #d1d5db !important;
        }

        .fi-tabs-item-active .fi-tabs-item-label {
            color: #065f46 !important;
        }

        .dark .fi-tabs-item-active .fi-tabs-item-label {
            color: #6ee7b7 !important;
        }

        .fi-tabs-item .fi-badge {
            font-size: 1.35rem !important;
            font-weight: 700 !important;
            line-height: 1.2 !important;
            padding: 0.15rem 0.5rem !important;
            border-radius: 0.5rem !important;
        }
    </style>
</div>