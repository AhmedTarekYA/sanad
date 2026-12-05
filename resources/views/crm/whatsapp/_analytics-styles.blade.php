<style>
        .wa-rp {
            --wa-rp-brand: #4a5cff;
            --wa-rp-ink: #0b0c10;
            --wa-rp-muted: #6b7080;
            --wa-rp-border: #e7e8ee;
            --wa-rp-card: #fff;
            --wa-rp-chip: #f1f2f5;
            --wa-rp-track: #eef0f4;
            color: var(--wa-rp-ink);
        }

        [data-pc-theme="dark"] .wa-rp {
            --wa-rp-ink: #f3f4f7;
            --wa-rp-muted: #9a9fb0;
            --wa-rp-border: rgba(255, 255, 255, 0.08);
            --wa-rp-card: #1b1d26;
            --wa-rp-chip: rgba(255, 255, 255, 0.07);
            --wa-rp-track: rgba(255, 255, 255, 0.08);
        }

        .wa-rp-head {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
        }

        .wa-rp-title {
            margin: 0 0 4px;
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--wa-rp-ink);
        }

        .wa-rp-subtitle {
            margin: 0;
            color: var(--wa-rp-muted);
            font-size: 0.95rem;
        }

        .wa-rp-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .wa-rp-periods {
            display: inline-flex;
            padding: 4px;
            gap: 2px;
            border: 1px solid var(--wa-rp-border);
            border-radius: 14px;
            background: var(--wa-rp-card);
        }

        .wa-days-btn {
            border: 0;
            background: transparent;
            color: var(--wa-rp-muted);
            font-size: 0.8rem;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .wa-days-btn:hover {
            color: var(--wa-rp-ink);
        }

        .wa-days-btn.is-active {
            pointer-events: none;
            background: var(--wa-rp-chip);
            color: var(--wa-rp-ink);
        }

        .wa-days-btn:disabled {
            opacity: 0.6;
        }

        .wa-rp-export {
            border: 0;
            background: var(--wa-rp-ink);
            color: var(--wa-rp-card);
            font-size: 0.8rem;
            font-weight: 700;
            padding: 12px 20px;
            border-radius: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: opacity 0.15s ease;
        }

        .wa-rp-export:hover {
            opacity: 0.88;
        }

        .wa-rp-card {
            background: var(--wa-rp-card);
            border: 1px solid var(--wa-rp-border);
            border-radius: 20px;
            height: 100%;
        }

        .wa-stat-card {
            padding: 20px 18px;
        }

        .wa-stat-label {
            color: var(--wa-rp-muted);
            font-size: 0.9rem;
            margin-bottom: 6px;
        }

        .wa-stat-value {
            font-size: 2.25rem;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.02em;
            color: var(--wa-rp-ink);
            margin-bottom: 10px;
            font-variant-numeric: tabular-nums;
        }

        .wa-stat-value--name {
            font-size: 1.25rem;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .wa-rp-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 9px;
            border-radius: 8px;
            background: var(--wa-rp-chip);
            color: var(--wa-rp-ink);
            font-size: 0.72rem;
            font-weight: 600;
        }

        .wa-rp-panel {
            padding: 20px 18px;
            display: flex;
            flex-direction: column;
        }

        .wa-rp-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }

        .wa-rp-panel-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 800;
            color: var(--wa-rp-ink);
        }

        .wa-rp-legend {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(74, 92, 255, 0.1);
            color: var(--wa-rp-brand);
            font-size: 0.72rem;
            font-weight: 700;
        }

        .wa-trend {
            flex: 1 1 auto;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 14px;
            min-height: 320px;
            padding-top: 10px;
        }

        .wa-trend-col {
            flex: 1 1 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            height: 320px;
            min-width: 0;
        }

        .wa-trend-bar {
            width: 100%;
            max-width: 44px;
            border-radius: 10px;
            background: var(--wa-rp-brand);
            transition: height 0.4s ease, opacity 0.15s ease;
        }

        .wa-trend-col:hover .wa-trend-bar {
            opacity: 0.85;
        }

        .wa-trend-value {
            font-size: 0.72rem;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--wa-rp-muted);
            font-variant-numeric: tabular-nums;
        }

        .wa-trend-label {
            margin-top: 10px;
            font-size: 0.8rem;
            color: var(--wa-rp-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .wa-source-row {
            padding: 12px 0;
            border-bottom: 1px solid var(--wa-rp-border);
        }

        .wa-source-row:first-child {
            padding-top: 0;
        }

        .wa-source-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
            font-size: 0.92rem;
            color: var(--wa-rp-ink);
        }

        .wa-source-count {
            color: var(--wa-rp-muted);
            font-size: 0.85rem;
            font-variant-numeric: tabular-nums;
        }

        .wa-source-track {
            height: 6px;
            border-radius: 999px;
            background: var(--wa-rp-track);
            overflow: hidden;
        }

        .wa-source-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--wa-rp-brand);
            transition: width 0.4s ease;
        }

        .wa-rp-empty {
            color: var(--wa-rp-muted);
            text-align: center;
            padding: 32px 0;
            width: 100%;
        }

        .wa-trend .wa-rp-empty {
            align-self: center;
        }

        @media (max-width: 575.98px) {
            .wa-rp-title {
                font-size: 1.5rem;
            }

            .wa-rp-actions {
                width: 100%;
                justify-content: space-between;
            }

            .wa-trend,
            .wa-trend-col {
                min-height: 220px;
                height: 220px;
            }

            .wa-trend {
                gap: 6px;
            }
        }
    </style>
