@extends('crm.layout')

@section('page-title', __('whatsapp_chat'))

@section('style')
    <style>
        .wb-assignee-filter { display: flex; align-items: center; gap: 8px; padding: 8px 12px; }
        .wb-assignee-filter select, .wb-assignment-select { min-width: 0; border: 1px solid var(--wb-border); border-radius: 8px; background: var(--wb-panel); color: var(--wb-text); padding: 7px 10px; }
        .wb-assignee-filter select { flex: 1; }
        .wb-assignment-control { display: inline-flex; align-items: center; gap: 7px; color: var(--wb-muted); }
        .wb-assignment-select { max-width: 190px; font-size: 12px; }
        .wb-conv-assignee { overflow: hidden; color: var(--wb-muted); font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
        .wb-assignment-event { width: fit-content; max-width: min(90%, 560px); margin: 8px auto; padding: 7px 12px; border: 1px solid var(--wb-border); border-radius: 12px; background: var(--wb-panel); color: var(--wb-muted); font-size: 12px; text-align: center; }
        .wb-assignment-event time { display: block; margin-top: 2px; font-size: 10px; }
        :root {
            --wb-green: #4a5cff;
            --wb-green-dark: #3a49d9;
            --wb-bg: #f6f7fb;
            --wb-panel: #ffffff;
            --wb-border: rgba(0, 0, 0, 0.08);
            --wb-muted: rgba(0, 0, 0, 0.55);
            --wb-text: rgba(0, 0, 0, 0.88);
            --wb-chat-bg: #f0f1f7;
            --wb-in-msg: #ffffff;
            --wb-out-msg: #e6e9ff;
        }

        [data-pc-theme="dark"] {
            --wb-bg: #1b1e2a;
            --wb-panel: #20232f;
            --wb-border: rgba(255, 255, 255, 0.07);
            --wb-muted: rgba(255, 255, 255, 0.45);
            --wb-text: rgba(255, 255, 255, 0.90);
            --wb-chat-bg: #181b26;
            --wb-in-msg: #262a38;
            --wb-out-msg: #2f3fd6;
        }

        [data-pc-theme="dark"] .wb-text {
            color: rgba(255, 255, 255, 0.88);
        }

        [data-pc-theme="dark"] .wb-timestamp,
        [data-pc-theme="dark"] .wb-conv-last,
        [data-pc-theme="dark"] .wb-conv-time {
            color: rgba(255, 255, 255, 0.45);
        }

        [data-pc-theme="dark"] .wb-conv-name {
            color: rgba(255, 255, 255, 0.90);
        }

        [data-pc-theme="dark"] .wb-search input,
        [data-pc-theme="dark"] .wb-compose input,
        [data-pc-theme="dark"] .wb-compose textarea {
            background: #262a38;
            color: rgba(255, 255, 255, 0.88);
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-pc-theme="dark"] .wb-search input::placeholder,
        [data-pc-theme="dark"] .wb-compose textarea::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }

        [data-pc-theme="dark"] .wb-conv-item:hover {
            background: rgba(255, 255, 255, 0.04);
        }

        [data-pc-theme="dark"] .wb-conv-item.is-active {
            background: rgba(58, 109, 240, 0.14);
            border-inline-start: 3px solid #3a6df0;
        }

        [data-pc-theme="dark"] .wb-icon-btn {
            color: rgba(255, 255, 255, 0.65);
        }

        [data-pc-theme="dark"] .wb-icon-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }

        [data-pc-theme="dark"] .wb-modal-content,
        [data-pc-theme="dark"] .wb-panel-right {
            background: #20232f;
            color: rgba(255, 255, 255, 0.88);
        }

        [data-pc-theme="dark"] .wb-settings-label {
            color: rgba(255, 255, 255, 0.5);
        }

        [data-pc-theme="dark"] .wb-settings-value {
            color: rgba(255, 255, 255, 0.88);
        }

        /* ── Comprehensive dark mode: fix all hardcoded #fff backgrounds ── */
        [data-pc-theme="dark"] .wb-sidebar-tools,
        [data-pc-theme="dark"] .wb-sidebar-tool,
        [data-pc-theme="dark"] .wb-search,
        [data-pc-theme="dark"] .wb-filter-row,
        [data-pc-theme="dark"] .wb-conversation-tabs,
        [data-pc-theme="dark"] .wb-conversation-tab,
        [data-pc-theme="dark"] .wb-chat-header,
        [data-pc-theme="dark"] .wb-quick-actions,
        [data-pc-theme="dark"] .wb-qa-btn,
        [data-pc-theme="dark"] .wb-quick-actions > .wb-qa-btn,
        [data-pc-theme="dark"] .wb-action-menu-toggle,
        [data-pc-theme="dark"] .wb-action-menu-panel,
        [data-pc-theme="dark"] .wb-icon-btn {
            background: #20232f;
            border-color: rgba(255, 255, 255, 0.07);
            color: rgba(255, 255, 255, 0.85);
        }

        [data-pc-theme="dark"] .wb-qa-btn:hover {
            background: #262a38;
            color: #fff;
        }

        [data-pc-theme="dark"] .wb-sidebar-tool {
            color: rgba(255, 255, 255, 0.72);
        }

        [data-pc-theme="dark"] .wb-sidebar-tool:hover {
            color: #fff;
            border-color: rgba(255, 255, 255, 0.15);
            background: #262a38;
        }

        [data-pc-theme="dark"] .wb-conversation-tab {
            border-color: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.65);
        }

        [data-pc-theme="dark"] .wb-conversation-tab:hover {
            background: #262a38;
            color: rgba(255, 255, 255, 0.9);
        }

        [data-pc-theme="dark"] .wb-action-menu-panel {
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.5);
        }

        [data-pc-theme="dark"] .wb-action-menu-panel .wb-qa-btn i {
            color: rgba(74, 92, 255, 0.9);
        }

        [data-pc-theme="dark"] .wb-filter-select {
            background: #262a38;
            color: rgba(255, 255, 255, 0.85);
            border-color: rgba(255, 255, 255, 0.07);
        }

        [data-pc-theme="dark"] .wb-search-input {
            background: #262a38;
            color: rgba(255, 255, 255, 0.85);
            border-color: rgba(255, 255, 255, 0.07);
        }

        [data-pc-theme="dark"] .wb-search-input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }

        [data-pc-theme="dark"] .wb-search-box i {
            color: rgba(255, 255, 255, 0.45);
        }

        [data-pc-theme="dark"] .wb-bubble {
            border-color: rgba(255, 255, 255, 0.04);
        }

        [data-pc-theme="dark"] .wb-conv-badge {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.72);
        }

        [data-pc-theme="dark"] .wb-unread {
            background: #f59e0b;
            color: #1b1e2a;
        }

        [data-pc-theme="dark"] .wb-empty {
            color: rgba(255, 255, 255, 0.45);
        }

        /* ── Compose / input area dark mode ── */
        [data-pc-theme="dark"] .wb-composer {
            background: #20232f;
            border-top-color: rgba(255, 255, 255, 0.07);
        }

        [data-pc-theme="dark"] .wb-composer-input {
            background: #262a38;
            color: rgba(255, 255, 255, 0.9);
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-pc-theme="dark"] .wb-composer-input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }

        [data-pc-theme="dark"] .wb-composer-input:focus {
            background: #262a38;
            border-color: rgba(58, 109, 240, 0.5);
            box-shadow: 0 0 0 3px rgba(58, 109, 240, 0.15);
        }

        [data-pc-theme="dark"] .wb-recording-indicator {
            background: #262a38;
        }

        [data-pc-theme="dark"] .wb-composer .wb-icon-btn {
            color: rgba(255, 255, 255, 0.6);
        }

        [data-pc-theme="dark"] .wb-composer .wb-icon-btn:hover,
        [data-pc-theme="dark"] .wb-composer .wb-icon-btn.is-open {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }

        [data-pc-theme="dark"] .wb-composer-tools-menu,
        [data-pc-theme="dark"] .wb-composer-tool {
            background: #20232f;
            color: rgba(255, 255, 255, 0.88);
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-pc-theme="dark"] .wb-composer-tools-menu {
            box-shadow: 0 18px 48px rgba(0, 0, 0, 0.5);
        }

        [data-pc-theme="dark"] .wb-composer-tool:hover {
            background: #262a38;
        }

        [data-pc-theme="dark"] .wb-reply-bar {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.07);
        }

        #whats-chat-root {
            min-height: 75vh;
        }

        .wb-inbox {
            display: flex;
            height: 78vh;
            background: var(--wb-bg);
            border: 1px solid var(--wb-border);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
        }

        body.wb-chat-expanded {
            overflow: hidden !important;
        }

        .wb-inbox.is-expanded {
            position: fixed !important;
            inset: 0 !important;
            z-index: 1060;
            width: 100vw !important;
            max-width: none !important;
            height: 100dvh !important;
            min-height: 0 !important;
            margin: 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        .wb-inbox.is-expanded .wb-chat,
        .wb-inbox.is-expanded .wb-sidebar {
            height: 100%;
        }

        .wb-chat-resize-btn .fa-compress {
            display: none;
        }

        .wb-chat-resize-btn.is-expanded .fa-expand {
            display: none;
        }

        .wb-chat-resize-btn.is-expanded .fa-compress {
            display: inline-block;
        }

        .wb-sidebar {
            width: 360px;
            max-width: 42%;
            background: var(--wb-panel);
            border-inline-end: 1px solid var(--wb-border);
            display: flex;
            flex-direction: column;
            min-width: 300px;
        }

        .wb-sidebar-header {
            height: 64px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(180deg, rgba(74, 92, 255, 0.08), rgba(74, 92, 255, 0.03));
            border-bottom: 1px solid var(--wb-border);
        }

        .wb-sidebar-tools {
            display: none;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            padding: 10px 14px;
            background: #fff;
            border-bottom: 1px solid var(--wb-border);
        }

        .wb-sidebar-tool {
            min-width: 0;
            height: 40px;
            padding: 0 12px;
            border: 1px solid var(--wb-border);
            border-radius: 8px;
            background: #fff;
            color: rgba(17, 27, 33, 0.76);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .wb-sidebar-tool:hover {
            color: var(--wb-green-dark);
            border-color: rgba(74, 92, 255, 0.24);
            background: rgba(74, 92, 255, 0.06);
            text-decoration: none;
        }

        .wb-sidebar-tool.is-primary {
            color: #fff;
            background: var(--wb-green-dark);
            border-color: var(--wb-green-dark);
        }

        .wb-sidebar-tool.is-primary:hover {
            color: #fff;
            background: #006f5c;
            border-color: #006f5c;
        }

        .wb-sidebar-tool:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .wb-sidebar-close,
        .wb-sidebar-backdrop {
            display: none !important;
        }

        .wb-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            color: var(--wb-text);
            letter-spacing: 0.2px;
        }

        .wb-wa-badge {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--wb-green);
            color: #fff;
            display: grid;
            place-items: center;
            box-shadow: 0 8px 18px rgba(74, 92, 255, 0.25);
            flex: 0 0 auto;
        }

        .wb-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .wb-icon-btn {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            border: 1px solid var(--wb-border);
            background: #fff;
            color: rgba(0, 0, 0, 0.65);
            text-decoration: none;
        }

        .wb-icon-btn:hover {
            color: rgba(0, 0, 0, 0.85);
            border-color: rgba(0, 0, 0, 0.12);
        }

        .wb-icon-btn.is-recording {
            color: #d93025;
            border-color: rgba(217, 48, 37, 0.28);
            background: rgba(217, 48, 37, 0.08);
        }

        .wb-mobile-back {
            display: none;
        }

        .wb-search {
            padding: 10px 14px;
            border-bottom: 1px solid var(--wb-border);
            background: #fff;
        }

        .wb-filter-row {
            padding: 0 14px 10px;
            border-bottom: 1px solid var(--wb-border);
            background: #fff;
        }

        .wb-conversation-tabs {
            display: flex;
            flex: 0 0 auto;
            gap: 6px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            padding: 10px 12px;
            overflow-x: auto;
            overflow-y: hidden;
            border-bottom: 1px solid var(--wb-border);
            background: #fff;
            scrollbar-width: thin;
            scrollbar-color: rgba(0, 128, 105, 0.35) transparent;
            overscroll-behavior-inline: contain;
        }

        .wb-conversation-tabs::-webkit-scrollbar {
            height: 5px;
        }

        .wb-conversation-tabs::-webkit-scrollbar-track {
            background: transparent;
        }

        .wb-conversation-tabs::-webkit-scrollbar-thumb {
            border-radius: 5px;
            background: rgba(0, 128, 105, 0.3);
        }

        .wb-conversation-tab {
            flex: 0 0 auto;
            min-height: 34px;
            padding: 0 12px;
            border: 1px solid rgba(17, 27, 33, 0.1);
            border-radius: 17px;
            background: #fff;
            color: rgba(17, 27, 33, 0.68);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .wb-conversation-tab:hover {
            color: var(--wb-green-dark);
            border-color: rgba(74, 92, 255, 0.25);
            background: rgba(74, 92, 255, 0.05);
        }

        .wb-conversation-tab.is-active {
            color: #fff;
            border-color: var(--wb-green-dark);
            background: var(--wb-green-dark);
            box-shadow: 0 4px 12px rgba(0, 128, 105, 0.18);
        }

        .wb-conversation-tab i {
            font-size: 11px;
        }

        .wb-filter-select {
            width: 100%;
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--wb-border);
            padding: 0 12px;
            outline: none;
            background: rgba(0, 0, 0, 0.02);
            color: var(--wb-text);
        }

        .wb-filter-select:focus {
            border-color: rgba(74, 92, 255, 0.35);
            box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.12);
            background: #fff;
        }

        .wb-search-box {
            position: relative;
        }

        .wb-search-box i {
            position: absolute;
            inset-inline-start: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(0, 0, 0, 0.45);
            font-size: 12px;
        }

        .wb-search-input {
            width: 100%;
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--wb-border);
            padding-inline-start: 36px;
            padding-inline-end: 12px;
            outline: none;
            background: rgba(0, 0, 0, 0.02);
        }

        .wb-search-input:focus {
            border-color: rgba(74, 92, 255, 0.35);
            box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.12);
            background: #fff;
        }

        .wb-conv-list {
            overflow: auto;
            padding: 6px 6px 10px;
            margin-top: 10px;
        }

        .wb-conv-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 10px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--wb-text);
            border: 1px solid transparent;
        }

        .wb-conv-item:hover {
            background: rgba(0, 0, 0, 0.03);
        }

        .wb-conv-item.is-active {
            background: rgba(74, 92, 255, 0.08);
            border-color: rgba(74, 92, 255, 0.14);
        }

        .wb-conv-create-order-btn {
            flex: 0 0 auto;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: 1px solid rgba(74, 92, 255, 0.22);
            background: rgba(74, 92, 255, 0.08);
            color: var(--wb-green-dark);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            opacity: 0;
            transition: opacity 0.15s ease, background 0.15s ease, color 0.15s ease;
            cursor: pointer;
            margin-inline-start: 6px;
            align-self: center;
        }

        .wb-conv-item:hover .wb-conv-create-order-btn {
            opacity: 1;
        }

        .wb-conv-create-order-btn:hover {
            background: var(--wb-green);
            color: #fff;
            border-color: var(--wb-green);
        }

        .wb-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(74, 92, 255, 0.12);
            color: var(--wb-green-dark);
            display: grid;
            place-items: center;
            font-weight: 700;
            flex: 0 0 auto;
            overflow: hidden;
        }

        .wb-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .wb-conv-main {
            flex: 1 1 auto;
            min-width: 0;
        }

        .wb-conv-top {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
        }

        .wb-conv-name {
            font-weight: 700;
            font-size: 14px;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-conv-time {
            font-size: 11px;
            color: rgba(0, 0, 0, 0.45);
            flex: 0 0 auto;
        }

        .wb-conv-preview {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 3px;
        }

        .wb-conv-snippet {
            font-size: 12px;
            color: var(--wb-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            min-width: 0;
        }

        .wb-conv-search-match {
            margin-top: 4px;
            color: var(--wb-muted);
            font-size: 12px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-conv-search-match mark {
            padding: 0 2px;
            border-radius: 3px;
            background: #ffe58f;
            color: inherit;
        }

        .wb-conv-badge {
            max-width: 45%;
            height: 24px;
            padding: 0 8px;
            border-radius: 999px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: rgba(0, 0, 0, 0.03);
            color: rgba(0, 0, 0, 0.72);
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex: 0 0 auto;
        }

        .wb-conv-badge-name {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-conv-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex: 0 0 auto;
            background: #dc3545;
        }

        .wb-conv-status-dot.is-open {
            background: #16a34a;
        }

        .wb-conv-status-dot.is-closed {
            background: #dc3545;
        }

        .wb-unread {
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 10px;
            background: var(--wb-green);
            color: #fff;
            font-size: 11px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
        }

        .wb-chat {
            position: relative;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            min-width: 0;
            background: var(--wb-panel);
        }

        .wb-chat-header {
            height: 64px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--wb-border);
            background: #fff;
        }

        .wb-chat-head-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .wb-contact-meta {
            min-width: 0;
        }

        .wb-window-summary {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 2px;
            font-size: 11px;
            line-height: 1.4;
            font-weight: 400;
            color: var(--wb-muted);
        }

        #wb-window-timer {
            font-variant-numeric: tabular-nums;
        }

        .wb-contact-name {
            font-weight: 800;
            color: var(--wb-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 52vw;
        }

        .wb-contact-status {
            font-size: 12px;
            color: var(--wb-muted);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        #wb-save-contact-btn[hidden] {
            display: none !important;
        }

        .wb-quick-actions {
            padding: 8px 14px;
            border-bottom: 1px solid var(--wb-border);
            background: #fff;
            display: flex;
            align-items: center;
            flex-wrap: nowrap;
            gap: 4px;
            min-height: 48px;
            overflow-x: auto;
        }

        .wb-quick-actions > .wb-qa-btn {
            width: auto;
            flex: 0 0 auto;
            min-height: 36px;
            padding: 0 14px;
            font-size: 12.5px;
            font-weight: 600;
            border-radius: 999px;
            border: 0;
            background: rgba(74, 92, 255, 0.08);
            color: #4a5cff;
            gap: 8px;
            transition: background .18s ease, color .18s ease, box-shadow .18s ease, transform .12s ease;
        }

        .wb-quick-actions > .wb-qa-btn i {
            font-size: 13px;
        }

        .wb-quick-actions > .wb-qa-btn:hover:not(:disabled) {
            background: rgba(74, 92, 255, 0.16);
            color: #1d4fb8;
            transform: translateY(-1px);
        }

        .wb-quick-actions > #wb-tag-btn {
            background: rgba(124, 58, 237, 0.08);
            color: #7c3aed;
        }

        .wb-quick-actions > #wb-tag-btn:hover:not(:disabled) {
            background: rgba(124, 58, 237, 0.16);
            color: #6d28d9;
        }

        .wb-quick-actions > #wb-note-btn {
            position: relative;
            background: rgba(217, 155, 0, 0.1);
            color: #a66d00;
        }

        .wb-quick-actions > #wb-note-btn:hover:not(:disabled) {
            background: rgba(217, 155, 0, 0.18);
            color: #8a5900;
        }

        .wb-quick-actions > #wb-contact-meta-btn {
            background: rgba(217, 155, 0, 0.1);
            color: #a66d00;
        }

        .wb-quick-actions > #wb-contact-meta-btn:hover:not(:disabled) {
            background: rgba(217, 155, 0, 0.18);
            color: #8a5900;
        }

        .wb-note-count {
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 9px;
            background: #d99b00;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .wb-quick-actions > #wb-resolve-btn {
            background: rgba(16, 185, 129, 0.1);
            color: #0d9488;
        }

        .wb-quick-actions > #wb-resolve-btn:hover:not(:disabled) {
            background: rgba(16, 185, 129, 0.18);
            color: #0b7a70;
        }

        .wb-contact-notes-banner {
            display: none;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 9px 14px;
            border: 0;
            border-bottom: 1px solid #f2d48a;
            background: linear-gradient(90deg, #fff8e1 0%, #ffefc2 100%);
            color: #7a5a06;
            font-size: 13px;
            text-align: start;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .wb-contact-notes-banner.is-visible {
            display: flex;
        }

        .wb-contact-notes-banner:hover,
        .wb-contact-notes-banner:focus-visible {
            background: linear-gradient(90deg, #fff2cc 0%, #ffe7a8 100%);
            outline: none;
        }

        .wb-contact-notes-banner > i {
            color: #d99b00;
            font-size: 15px;
            flex: 0 0 auto;
        }

        .wb-contact-notes-banner-text {
            flex: 1 1 auto;
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-weight: 500;
        }

        .wb-contact-notes-banner-count {
            flex: 0 0 auto;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 10px;
            background: #d99b00;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .wb-qa-btn {
            width: 100%;
            min-height: 42px;
            padding: 0 14px;
            border-radius: 8px;
            border: 0;
            background: #fff;
            color: rgba(17, 27, 33, 0.86);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-align: start;
        }

        .wb-qa-btn:hover {
            background: #f5f6f6;
            color: rgba(17, 27, 33, 0.96);
        }

        .wb-qa-btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .wb-action-menu {
            position: relative;
            flex: 0 0 auto;
        }

        .wb-action-menu-toggle {
            height: 34px;
            padding: 0 12px;
            border-radius: 999px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: #fff;
            color: rgba(17, 27, 33, 0.78);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .wb-action-menu-toggle:hover,
        .wb-action-menu.is-open .wb-action-menu-toggle {
            border-color: rgba(74, 92, 255, 0.24);
            color: var(--wb-green-dark);
            background: rgba(74, 92, 255, 0.06);
        }

        .wb-action-menu-toggle .fa-angle-down {
            font-size: 11px;
            transition: transform 0.16s ease;
        }

        .wb-action-menu.is-open .wb-action-menu-toggle .fa-angle-down {
            transform: rotate(180deg);
        }

        .wb-action-menu-panel {
            position: absolute;
            inset-block-start: calc(100% + 8px);
            inset-inline-start: 0;
            z-index: 30;
            width: 220px;
            padding: 6px;
            border-radius: 10px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: #fff;
            box-shadow: 0 18px 40px rgba(17, 27, 33, 0.16);
            display: none;
        }

        .wb-action-menu.is-open .wb-action-menu-panel {
            display: block;
        }

        .wb-action-menu-panel .wb-qa-btn i {
            width: 16px;
            color: rgba(74, 92, 255, 0.86);
        }

        .wb-action-menu-panel .wb-qa-btn+.wb-qa-btn {
            margin-top: 2px;
        }

        .wb-messages {
            flex: 1 1 auto;
            overflow: auto;
            padding: 14px 16px;
            background-color: var(--wb-chat-bg);
            background-image: url('/admin/assets/img/whatsapp_light.png');
            background-size: auto;
            background-repeat: repeat;
        }

        [data-pc-theme="dark"] .wb-messages {
            background-color: #181b26;
            background-image: url('/admin/assets/img/whatsapp_dark.png');
        }

        .wb-msg-older {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 2px 0 12px;
            padding: 6px 10px;
            font-size: 12px;
            line-height: 1.4;
            color: rgba(0, 0, 0, 0.5);
            text-align: center;
        }

        .wb-msg-older.is-start {
            font-size: 11.5px;
            letter-spacing: 0.2px;
            color: rgba(0, 0, 0, 0.42);
        }

        .wb-msg-older-spinner {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 2px solid rgba(0, 0, 0, 0.15);
            border-top-color: var(--crm-brand, #2d71f0);
            animation: wb-msg-older-spin 0.7s linear infinite;
        }

        @keyframes wb-msg-older-spin {
            to {
                transform: rotate(360deg);
            }
        }

        [data-pc-theme="dark"] .wb-msg-older {
            color: rgba(255, 255, 255, 0.55);
        }

        [data-pc-theme="dark"] .wb-msg-older.is-start {
            color: rgba(255, 255, 255, 0.45);
        }

        [data-pc-theme="dark"] .wb-msg-older-spinner {
            border-color: rgba(255, 255, 255, 0.2);
            border-top-color: var(--crm-brand, #2d71f0);
        }

        .wb-empty {
            height: 100%;
            display: grid;
            place-items: center;
            color: rgba(0, 0, 0, 0.55);
            text-align: center;
            padding: 24px;
        }

        .wb-msg {
            display: flex;
            margin: 6px 0;
        }

        .wb-msg--out {
            justify-content: flex-end;
        }

        .wb-bubble {
            width: fit-content;
            max-width: min(520px, 70%);
            padding: 8px 10px 6px;
            border-radius: 10px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            position: relative;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        }

        .wb-msg--in .wb-bubble {
            background: var(--wb-in-msg);
            border-top-left-radius: 4px;
        }

        .wb-msg--out .wb-bubble {
            background: var(--wb-out-msg);
            border-top-right-radius: 4px;
        }

        .wb-text {
            color: rgba(0, 0, 0, 0.85);
            font-size: 14px;
            font-weight: 400;
            line-height: 1.5;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .wb-image-trigger {
            display: block;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: zoom-in;
            max-width: 100%;
        }

        .wb-image-viewer {
            width: min(960px, calc(100vw - 32px));
            max-height: calc(100dvh - 32px);
            padding: 48px 16px 16px;
            border: 0;
            border-radius: 12px;
            background: #fff;
        }

        .wb-image-viewer::backdrop {
            background: rgba(0, 0, 0, 0.75);
        }

        .wb-image-viewer img {
            display: block;
            max-width: 100%;
            max-height: calc(100dvh - 112px);
            margin: auto;
            object-fit: contain;
        }

        .wb-file-confirm {
            width: min(420px, calc(100vw - 32px));
            max-height: calc(100dvh - 32px);
            padding: 20px 16px 16px;
            border: 0;
            border-radius: 12px;
            background: #fff;
        }

        .wb-file-confirm::backdrop {
            background: rgba(0, 0, 0, 0.6);
        }

        .wb-file-confirm-title {
            margin: 0 0 12px;
            font-size: 16px;
            font-weight: 600;
        }

        .wb-file-confirm-image {
            display: block;
            max-width: 100%;
            max-height: 240px;
            margin: 0 auto 12px;
            border-radius: 8px;
            object-fit: contain;
        }

        .wb-file-confirm-image[hidden] {
            display: none;
        }

        .wb-file-confirm-name {
            margin-bottom: 8px;
            font-size: 14px;
            color: #555;
            word-break: break-all;
        }

        .wb-file-confirm-caption {
            width: 100%;
            min-height: 64px;
            margin-bottom: 12px;
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font: inherit;
            resize: vertical;
        }

        .wb-file-confirm-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .wb-image-viewer-close {
            position: absolute;
            top: 8px;
            inset-inline-end: 8px;
            width: 36px;
            height: 36px;
            border: 0;
            border-radius: 50%;
            background: #f1f3f5;
            color: #212529;
            font-size: 24px;
            cursor: pointer;
        }

        .wb-media-img,
        .wb-media-video {
            display: block;
            max-width: 300px;
            width: 100%;
            height: auto;
            border-radius: 10px;
            margin-top: 6px;
        }

        .wb-media-video {
            background: #000;
        }

        .wb-video-placeholder {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 6px;
            padding: 10px 14px;
            border-radius: 10px;
            background: rgba(0, 0, 0, 0.06);
            color: rgba(0, 0, 0, 0.5);
            font-size: 13px;
        }

        [data-pc-theme="dark"] .wb-video-placeholder {
            background: rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.45);
        }

        .wb-audio-message-btn {
            margin-top: 6px;
            min-width: min(280px, 100%);
            min-height: 42px;
            border: 0;
            border-radius: 999px;
            padding: 8px 14px;
            background: rgba(255, 255, 255, 0.74);
            color: rgba(0, 0, 0, 0.78);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            text-align: start;
        }

        .wb-audio-message-btn:hover {
            background: rgba(255, 255, 255, 0.92);
        }

        .wb-audio-message-btn.is-active {
            color: var(--wb-green-dark);
            background: rgba(74, 92, 255, 0.12);
        }

        .wb-audio-message-btn i {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: var(--wb-green);
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 11px;
            flex: 0 0 auto;
        }

        .wb-audio-row {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
        }

        .wb-audio-dl-btn {
            flex: 0 0 auto;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.74);
            color: rgba(0, 0, 0, 0.6);
            display: grid;
            place-items: center;
            font-size: 13px;
            text-decoration: none;
        }

        .wb-audio-dl-btn:hover {
            background: rgba(255, 255, 255, 0.92);
            color: rgba(0, 0, 0, 0.85);
        }

        .wb-audio-message-btn {
            margin-top: 0;
        }

        .wb-audio-player {
            position: fixed;
            left: 50%;
            top: 76px;
            z-index: 1200;
            width: min(720px, calc(100vw - 32px));
            padding: 10px 12px;
            border-radius: 14px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 18px 40px rgba(17, 27, 33, 0.16);
            display: none;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
            align-items: center;
            backdrop-filter: blur(10px);
            transform: translateX(-50%);
        }

        .wb-audio-player.is-visible {
            display: grid;
        }

        .wb-audio-player-main {
            min-width: 0;
        }

        .wb-audio-player-title {
            margin-bottom: 6px;
            color: var(--wb-text);
            font-size: 12px;
            font-weight: 900;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-audio-player audio {
            width: 100%;
            height: 38px;
            display: block;
        }

        .wb-audio-speed-btn {
            height: 28px;
            padding: 0 8px;
            border-radius: 8px;
            border: 1px solid rgba(0, 0, 0, 0.12);
            background: #fff;
            color: rgba(0, 0, 0, 0.75);
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            line-height: 1;
        }

        .wb-audio-speed-btn:hover {
            border-color: rgba(74, 92, 255, 0.35);
            color: var(--wb-green-dark);
            background: rgba(74, 92, 255, 0.06);
        }

        .wb-audio-speed-btn.is-active {
            border-color: var(--wb-green-dark);
            background: var(--wb-green-dark);
            color: #fff;
        }

        .wb-audio-player-close {
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.06);
            color: rgba(0, 0, 0, 0.7);
            display: grid;
            place-items: center;
            flex: 0 0 auto;
        }

        @media (max-width: 768px) {
            .wb-audio-player {
                top: calc(env(safe-area-inset-top, 0px) + 12px);
                width: min(520px, calc(100vw - 20px));
                padding: 8px 10px;
                border-radius: 12px;
            }
        }

        .wb-doc {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 6px;
            padding: 10px 10px;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: rgba(255, 255, 255, 0.65);
        }

        .wb-msg--out .wb-doc {
            background: rgba(255, 255, 255, 0.45);
        }

        .wb-doc-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: rgba(0, 0, 0, 0.06);
            color: rgba(0, 0, 0, 0.75);
            font-weight: 900;
            font-size: 12px;
            letter-spacing: 0.3px;
            flex: 0 0 auto;
            text-transform: uppercase;
        }

        .wb-doc-info {
            min-width: 0;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .wb-doc-name {
            font-size: 13px;
            font-weight: 800;
            color: rgba(0, 0, 0, 0.86);
            text-decoration: none;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-doc-name:hover {
            text-decoration: underline;
        }

        .wb-doc-meta {
            font-size: 11px;
            color: rgba(0, 0, 0, 0.52);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-doc-action {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: rgba(255, 255, 255, 0.75);
            color: rgba(0, 0, 0, 0.68);
            text-decoration: none;
            flex: 0 0 auto;
        }

        .wb-doc-action:hover {
            color: rgba(0, 0, 0, 0.9);
            border-color: rgba(0, 0, 0, 0.14);
            background: rgba(255, 255, 255, 0.92);
        }

        .wb-media-label {
            display: inline-flex;
            align-items: center;
            padding: 4px 8px;
            border-radius: 999px;
            background: rgba(0, 0, 0, 0.05);
            color: rgba(0, 0, 0, 0.68);
            font-size: 12px;
            font-weight: 800;
            margin-bottom: 6px;
        }

        .wb-meta {
            display: flex;
            gap: 6px;
            justify-content: flex-end;
            align-items: center;
            margin-top: 4px;
            font-size: 11px;
            color: rgba(0, 0, 0, 0.45);
            user-select: none;
        }

        .wb-msg-sender {
            max-width: 180px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-weight: 600;
            color: rgba(0, 0, 0, 0.62);
        }

        .wb-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            min-height: 16px;
            flex: 0 0 auto;
            color: inherit;
            vertical-align: middle;
            font-size: 11px;
            font-weight: 400;
            line-height: 1.4;
            white-space: nowrap;
        }

        .wb-status-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            flex: 0 0 16px;
        }

        .wb-status svg {
            display: block;
            width: 16px;
            height: 16px;
        }

        .wb-status.is-delivered circle {
            fill: currentColor;
        }

        .wb-status.is-delivered path {
            stroke: var(--wb-green);
        }

        .wb-status.is-read .wb-status-icon {
            overflow: hidden;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            flex-basis: 18px;
            color: inherit;
            line-height: 1;
        }

        .wb-status.is-read img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .wb-status.is-failed {
            color: #d93025;
        }

        .wb-composer {
            padding: 8px 10px;
            background: #f0f2f5;
            border-top: 1px solid var(--wb-border);
            position: relative;
        }

        .wb-composer-inner {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .wb-composer .wb-icon-btn {
            width: 42px;
            height: 42px;
            border: 0;
            border-radius: 50%;
            background: transparent;
            color: #54656f;
            font-size: 17px;
        }

        .wb-composer .wb-icon-btn:hover,
        .wb-composer .wb-icon-btn.is-open {
            background: rgba(17, 27, 33, 0.08);
            color: #111b21;
        }

        .wb-composer-input {
            flex: 1 1 auto;
            min-width: 0;
            min-height: 44px;
            height: 44px;
            max-height: 140px;
            border-radius: 22px;
            border: 1px solid rgba(17, 27, 33, 0.08);
            background: #fff;
            padding: 11px 16px;
            line-height: 1.4;
            font-family: inherit;
            resize: none;
            overflow-y: auto;
            outline: none;
        }

        .wb-composer-input:focus {
            border-color: rgba(74, 92, 255, 0.35);
            box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.12);
            background: #fff;
        }

        .wb-recording-indicator {
            display: none;
            flex: 1 1 auto;
            min-width: 0;
            height: 44px;
            border-radius: 22px;
            background: #fff;
            border: 1px solid rgba(239, 68, 68, 0.35);
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.08);
            padding: 0 12px;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            animation: wb-recording-pulse-border 2s infinite ease-in-out;
        }

        .wb-recording-indicator.is-visible {
            display: flex;
        }

        .wb-recording-status {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            flex: 1 1 auto;
        }

        .wb-recording-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background-color: #ef4444;
            flex-shrink: 0;
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            animation: wb-recording-pulse-dot 1.2s infinite ease-in-out;
        }

        .wb-recording-timer {
            font-size: 15px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #ef4444;
            letter-spacing: 0.5px;
            flex-shrink: 0;
            min-width: 48px;
            direction: ltr;
            text-align: center;
        }

        .wb-recording-text {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-recording-waves {
            display: flex;
            align-items: center;
            gap: 3px;
            height: 18px;
            flex-shrink: 0;
        }

        .wb-recording-waves span {
            display: inline-block;
            width: 3px;
            background-color: #ef4444;
            border-radius: 3px;
            animation: wb-recording-wave 1s ease-in-out infinite;
        }

        .wb-recording-waves span:nth-child(1) {
            height: 6px;
            animation-delay: 0.0s;
        }

        .wb-recording-waves span:nth-child(2) {
            height: 14px;
            animation-delay: 0.15s;
        }

        .wb-recording-waves span:nth-child(3) {
            height: 18px;
            animation-delay: 0.3s;
        }

        .wb-recording-waves span:nth-child(4) {
            height: 12px;
            animation-delay: 0.45s;
        }

        .wb-recording-waves span:nth-child(5) {
            height: 8px;
            animation-delay: 0.6s;
        }

        .wb-recording-cancel-btn {
            width: 34px !important;
            height: 34px !important;
            min-width: 34px;
            border-radius: 50% !important;
            border: 1px solid rgba(239, 68, 68, 0.2) !important;
            background: rgba(239, 68, 68, 0.08) !important;
            color: #ef4444 !important;
            font-size: 14px !important;
            cursor: pointer;
            display: grid;
            place-items: center;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .wb-recording-cancel-btn:hover {
            background: #ef4444 !important;
            color: #fff !important;
            transform: scale(1.08);
        }

        @keyframes wb-recording-pulse-dot {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            }

            70% {
                transform: scale(1.15);
                box-shadow: 0 0 0 8px rgba(239, 68, 68, 0);
            }

            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }

        @keyframes wb-recording-pulse-border {

            0%,
            100% {
                border-color: rgba(239, 68, 68, 0.35);
            }

            50% {
                border-color: rgba(239, 68, 68, 0.75);
            }
        }

        @keyframes wb-recording-wave {

            0%,
            100% {
                transform: scaleY(0.4);
            }

            50% {
                transform: scaleY(1);
            }
        }

        .wb-composer .wb-icon-btn.is-recording {
            color: #fff !important;
            border-color: #ef4444 !important;
            background: #ef4444 !important;
            animation: wb-recording-pulse-dot 1.5s infinite;
        }

        .wb-composer-tools-menu {
            position: absolute;
            inset-inline-start: 10px;
            bottom: 62px;
            z-index: 55;
            width: 230px;
            padding: 6px;
            border: 1px solid rgba(17, 27, 33, 0.1);
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 18px 48px rgba(17, 27, 33, 0.2);
            display: none;
        }

        .wb-composer-tools-menu.is-open {
            display: block;
        }

        .wb-composer-tool {
            width: 100%;
            min-height: 46px;
            padding: 6px 10px;
            border: 0;
            border-radius: 8px;
            background: #fff;
            color: #111b21;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 700;
            text-align: start;
        }

        .wb-composer-tool:hover {
            background: #f5f6f6;
        }

        .wb-composer-tool:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .wb-emoji-picker {
            position: absolute;
            inset-inline-start: 58px;
            bottom: 62px;
            z-index: 55;
            width: 272px;
            max-height: 220px;
            overflow-y: auto;
            padding: 8px;
            border: 1px solid rgba(17, 27, 33, 0.1);
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 18px 48px rgba(17, 27, 33, 0.2);
            display: none;
        }

        .wb-emoji-picker.is-open {
            display: block;
        }

        .wb-emoji-picker-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 2px;
        }

        .wb-emoji-option {
            border: 0;
            background: transparent;
            font-size: 20px;
            line-height: 1;
            padding: 6px;
            border-radius: 6px;
            cursor: pointer;
        }

        .wb-emoji-option:hover {
            background: #f5f6f6;
        }

        [data-pc-theme="dark"] .wb-emoji-picker {
            background: #20232f;
            border-color: rgba(255, 255, 255, 0.08);
            box-shadow: 0 18px 48px rgba(0, 0, 0, 0.5);
        }

        [data-pc-theme="dark"] .wb-emoji-option:hover {
            background: #262a38;
        }

        .wb-composer-tool-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            color: #fff;
            flex: 0 0 auto;
        }

        .wb-composer-tool-icon.is-document {
            background: #7f66ff;
        }

        .wb-composer-tool-icon.is-quick {
            background: #f59e0b;
        }

        .wb-composer-tool-icon.is-offer {
            background: #10b981;
        }

        .wb-offers-panel {
            position: absolute;
            left: 12px;
            right: 12px;
            bottom: 68px;
            background: #fff;
            border: 1px solid var(--wb-border);
            border-radius: 14px;
            box-shadow: 0 18px 60px rgba(0,0,0,0.16);
            overflow: hidden;
            z-index: 50;
        }

        .wb-offers-list {
            max-height: 360px;
            overflow-y: auto;
        }

        .wb-offer-item {
            width: 100%;
            border: 0;
            background: transparent;
            text-align: start;
            font: inherit;
            color: var(--wb-text);
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-bottom: 1px solid rgba(0,0,0,0.06);
            cursor: pointer;
        }

        .wb-offer-item:hover {
            background: rgba(16,185,129,0.06);
        }

        .wb-offer-item-img {
            width: 52px;
            height: 44px;
            border-radius: 8px;
            object-fit: cover;
            flex-shrink: 0;
        }

        .wb-offer-item-price {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 6px;
            margin-top: 4px;
            color: var(--wb-text);
            font-size: 12px;
            font-variant-numeric: tabular-nums;
        }

        .wb-offer-item-price del {
            color: var(--wb-muted);
        }

        .wb-offer-item:focus-visible {
            outline: 2px solid var(--wb-green);
            outline-offset: -2px;
        }

        .wb-offer-item-info {
            flex: 1 1 auto;
            min-width: 0;
        }

        .wb-offer-item-name {
            font-weight: 700;
            font-size: 13px;
            color: rgba(0,0,0,0.85);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-offer-item-date {
            font-size: 11px;
            color: rgba(0,0,0,0.5);
            margin-top: 2px;
        }

        .wb-offer-item-desc {
            font-size: 12px;
            color: rgba(0,0,0,0.6);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 2px;
        }

        .wb-offer-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border: 1px solid rgba(16,185,129,0.25);
            border-radius: 12px;
            background: rgba(16,185,129,0.06);
            margin-bottom: 8px;
        }

        .wb-offer-bar-img {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            object-fit: cover;
            flex-shrink: 0;
        }

        .wb-offer-bar-info {
            flex: 1 1 auto;
            min-width: 0;
        }

        .wb-offer-bar-name {
            font-weight: 700;
            font-size: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-offer-bar-date {
            font-size: 11px;
            color: rgba(0,0,0,0.5);
            margin-top: 2px;
        }

        [data-pc-theme="dark"] .wb-offers-panel {
            background: #20232f;
            border-color: rgba(255,255,255,0.08);
            box-shadow: 0 18px 60px rgba(0,0,0,0.5);
        }

        [data-pc-theme="dark"] .wb-offer-item:hover {
            background: rgba(16,185,129,0.1);
        }

        [data-pc-theme="dark"] .wb-offer-item {
            border-bottom-color: var(--wb-border);
        }

        [data-pc-theme="dark"] .wb-offer-item-date,
        [data-pc-theme="dark"] .wb-offer-item-desc,
        [data-pc-theme="dark"] .wb-offer-bar-date {
            color: #aeb8c9;
        }

        [data-pc-theme="dark"] .wb-offer-bar-name {
            color: var(--wb-text);
        }

        [data-pc-theme="dark"] .wb-offer-item-name {
            color: rgba(255,255,255,0.88);
        }

        [data-pc-theme="dark"] .wb-offer-bar {
            background: rgba(16,185,129,0.1);
            border-color: rgba(16,185,129,0.3);
        }

        .wb-offer-bar-hint {
            font-size: 11px;
            color: rgba(0, 128, 105, 0.95);
            margin-top: 2px;
        }

        [data-pc-theme="dark"] .wb-offer-bar-hint {
            color: #4ade80;
        }

        .wb-offer-item-pick {
            flex: 0 0 auto;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            color: #0f9d6f;
            border: 1px solid rgba(16,185,129,0.35);
            background: rgba(16,185,129,0.08);
            font-size: 13px;
        }

        .wb-offers-head-tools {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1 1 auto;
            min-width: 0;
        }

        .wb-offers-sheet-title {
            display: none;
        }

        .wb-offers-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 22px 12px;
            color: rgba(0, 0, 0, 0.55);
            font-size: 13px;
        }

        [data-pc-theme="dark"] .wb-offers-loading {
            color: #aeb8c9;
        }

        /* Phones and the installed PWA: the picker is a full-screen sheet. Anchored
           to the visible viewport it cannot be clipped by the chat shell or end up
           under the on-screen keyboard, and every row gets a real touch target. */
        @media (max-width: 768px) {
            #whats-chat-root .wb-offers-panel {
                position: fixed;
                top: var(--wb-vv-top, 0px);
                left: 0;
                right: 0;
                bottom: auto;
                width: 100%;
                height: var(--wb-vv-height, 100dvh);
                max-height: var(--wb-vv-height, 100dvh);
                display: flex;
                flex-direction: column;
                border: 0;
                border-radius: 0;
                box-shadow: none;
                z-index: 1200;
                overscroll-behavior: contain;
            }

            #whats-chat-root .wb-offers-head {
                flex: 0 0 auto;
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
                padding: calc(env(safe-area-inset-top, 0px) + 12px) 12px 10px;
            }

            #whats-chat-root .wb-offers-sheet-title {
                display: block;
                font-size: 16px;
                font-weight: 800;
                color: rgba(0, 0, 0, 0.85);
            }

            #whats-chat-root .wb-offers-search {
                height: 44px;
                font-size: 16px;
            }

            #whats-chat-root #wb-offers-close {
                width: 44px;
                height: 44px;
                flex: 0 0 44px;
                border: 1px solid var(--wb-border);
                border-radius: 12px;
                background: rgba(0, 0, 0, 0.03);
                font-size: 17px;
            }

            #whats-chat-root .wb-offers-list {
                flex: 1 1 auto;
                max-height: none;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
                overscroll-behavior: contain;
                padding-bottom: calc(env(safe-area-inset-bottom, 0px) + 16px);
            }

            #whats-chat-root .wb-offer-item {
                min-height: 76px;
                padding: 12px 14px;
                gap: 12px;
                align-items: center;
                border-bottom: 0;
                -webkit-tap-highlight-color: rgba(16,185,129,0.12);
                touch-action: manipulation;
            }

            #whats-chat-root .wb-offer-item + .wb-offer-item {
                border-top: 1px solid rgba(0, 0, 0, 0.07);
            }

            #whats-chat-root .wb-offer-item-img {
                width: 56px;
                height: 56px;
                border-radius: 10px;
            }

            #whats-chat-root .wb-offer-item-name {
                font-size: 15px;
                line-height: 1.35;
                white-space: normal;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }

            #whats-chat-root .wb-offer-item-price {
                font-size: 13px;
                margin-top: 3px;
            }

            #whats-chat-root .wb-offer-item-date {
                font-size: 12px;
                margin-top: 2px;
            }

            #whats-chat-root .wb-offer-item-desc {
                display: none;
            }

            #whats-chat-root .wb-offer-item-pick {
                width: 34px;
                height: 34px;
                font-size: 14px;
            }

            [data-pc-theme="dark"] #whats-chat-root .wb-offers-sheet-title {
                color: rgba(255, 255, 255, 0.9);
            }

            [data-pc-theme="dark"] #whats-chat-root #wb-offers-close {
                background: rgba(255, 255, 255, 0.06);
            }

            [data-pc-theme="dark"] #whats-chat-root .wb-offer-item + .wb-offer-item {
                border-top-color: var(--wb-border);
            }

            [data-pc-theme="dark"] #whats-chat-root .wb-offer-item-pick {
                color: #4ade80;
            }
        }

        .wb-composer-error {
            margin-top: 8px;
            padding: 8px 10px;
            border-radius: 12px;
            border: 1px solid rgba(220, 53, 69, 0.25);
            background: rgba(220, 53, 69, 0.08);
            color: rgba(176, 42, 55, 0.95);
            font-size: 13px;
            display: none;
        }

        .wb-reply-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid var(--wb-border);
            border-radius: 12px;
            background: rgba(0, 0, 0, 0.03);
            margin-bottom: 10px;
        }

        .wb-reply-side {
            width: 4px;
            height: 34px;
            border-radius: 999px;
            background: var(--wb-green);
            flex: 0 0 auto;
        }

        .wb-reply-content {
            min-width: 0;
            flex: 1 1 auto;
        }

        .wb-reply-title {
            font-size: 12px;
            font-weight: 800;
            color: var(--wb-green-dark);
            margin-bottom: 2px;
        }

        .wb-reply-snippet {
            font-size: 12px;
            color: rgba(0, 0, 0, 0.7);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-reply-close {
            border: 0;
            background: transparent;
            color: rgba(0, 0, 0, 0.55);
            padding: 6px;
            border-radius: 10px;
            cursor: pointer;
            flex: 0 0 auto;
        }

        .wb-reply-close:hover {
            background: rgba(0, 0, 0, 0.06);
        }

        /* Quoted reply inside a bubble, WhatsApp style: a coloured bar on the
           leading edge, the sender name in that colour on one line, then up to two
           lines of the quoted content. The block takes the bubble's own tint, a
           shade darker. */
        .wb-reply-quote {
            position: relative;
            display: block;
            max-width: 100%;
            margin-bottom: 6px;
            padding-block: 5px;
            padding-inline: 12px 9px;
            border-radius: 6px;
            background: rgba(17, 27, 33, 0.07);
            cursor: pointer;
            overflow: hidden;
            text-align: start;
            transition: background .15s ease;
        }

        .wb-reply-quote::before {
            content: '';
            position: absolute;
            inset-block: 0;
            inset-inline-start: 0;
            width: 4px;
            background: var(--wb-quote-accent, #4a5cff);
        }

        .wb-reply-quote:hover {
            background: rgba(17, 27, 33, 0.11);
        }

        .wb-reply-quote-title {
            font-size: 12px;
            font-weight: 700;
            line-height: 1.3;
            color: var(--wb-quote-accent, #4a5cff);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-reply-quote-body {
            font-size: 12.5px;
            line-height: 1.35;
            color: rgba(0, 0, 0, 0.62);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        .wb-reply-quote-body.is-deleted {
            font-style: italic;
        }

        .wb-msg--out .wb-reply-quote {
            --wb-quote-accent: #e2e6ff;
            background: rgba(0, 0, 0, 0.16);
        }

        .wb-msg--out .wb-reply-quote:hover {
            background: rgba(0, 0, 0, 0.22);
        }

        .wb-msg--out .wb-reply-quote-body {
            color: rgba(255, 255, 255, 0.86);
        }

        [data-pc-theme="dark"] .wb-reply-quote {
            background: rgba(255, 255, 255, 0.08);
        }

        [data-pc-theme="dark"] .wb-reply-quote-title {
            color: var(--wb-quote-accent, #9db0ff);
        }

        [data-pc-theme="dark"] .wb-reply-quote-body {
            color: rgba(255, 255, 255, 0.78);
        }

        [data-pc-theme="dark"] .wb-msg--out .wb-reply-quote {
            --wb-quote-accent: #eef1ff;
            background: rgba(255, 255, 255, 0.18);
        }

        .wb-send-btn {
            flex: 0 0 auto;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 0;
            background: var(--wb-green);
            color: #fff;
            display: grid;
            place-items: center;
        }

        .wb-send-btn:hover {
            background: var(--wb-green-dark);
        }

        .wb-qr-panel {
            position: absolute;
            left: 12px;
            right: 12px;
            bottom: 68px;
            background: #fff;
            border: 1px solid var(--wb-border);
            border-radius: 14px;
            box-shadow: 0 18px 60px rgba(0, 0, 0, 0.16);
            overflow: hidden;
            z-index: 50;
        }

        .wb-qr-head {
            padding: 10px 12px;
            border-bottom: 1px solid var(--wb-border);
            display: flex;
            gap: 10px;
            align-items: center;
            background: linear-gradient(180deg, rgba(74, 92, 255, 0.08), rgba(74, 92, 255, 0.02));
        }

        .wb-qr-search {
            flex: 1 1 auto;
            height: 38px;
            border-radius: 12px;
            border: 1px solid var(--wb-border);
            background: rgba(0, 0, 0, 0.02);
            padding: 0 12px;
            outline: none;
        }

        .wb-qr-list {
            max-height: 320px;
            overflow: auto;
        }

        .wb-qr-item {
            padding: 10px 12px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            cursor: pointer;
        }

        .wb-qr-item:hover {
            background: rgba(74, 92, 255, 0.06);
        }

        .wb-qr-title {
            font-weight: 900;
            color: rgba(0, 0, 0, 0.82);
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .wb-qr-shortcut {
            display: inline-flex;
            align-items: center;
            height: 22px;
            padding: 0 8px;
            border-radius: 999px;
            border: 1px solid rgba(74, 92, 255, 0.18);
            background: rgba(74, 92, 255, 0.08);
            color: rgba(0, 128, 105, 0.95);
            font-size: 12px;
            font-weight: 900;
        }

        .wb-qr-body {
            margin-top: 4px;
            font-size: 12px;
            color: rgba(0, 0, 0, 0.6);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-modal {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            z-index: 2000;
        }

        .wb-modal.is-open {
            display: flex;
        }

        .wb-modal-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.46);
            backdrop-filter: blur(2px);
        }

        .wb-modal-card {
            position: relative;
            width: min(560px, 96vw);
            max-height: 90vh;
            background: #fff;
            border-radius: 22px;
            overflow: hidden;
            border: 1px solid rgba(15, 23, 42, 0.06);
            font-family: 'IBM Plex Sans Arabic', 'Thmanya', sans-serif;
            box-shadow:
                0 8px 22px rgba(15, 23, 42, 0.07),
                0 24px 64px rgba(15, 23, 42, 0.16);
            display: flex;
            flex-direction: column;
        }

        .wb-modal-header {
            height: 60px;
            padding: 0 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--wb-border);
            background: linear-gradient(180deg, rgba(74, 92, 255, 0.07), rgba(74, 92, 255, 0.02));
        }

        .wb-modal-header .wb-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: 1px solid var(--wb-border);
            background: #fff;
            color: rgba(0, 0, 0, 0.6);
            transition: all 0.15s ease;
        }

        .wb-modal-header .wb-icon-btn:hover {
            color: var(--bs-primary, #4a5cff);
            border-color: rgba(74, 92, 255, 0.35);
            background: rgba(74, 92, 255, 0.08);
        }

        .wb-modal-title {
            font-weight: 800;
            font-size: 16px;
            color: rgba(0, 0, 0, 0.88);
            letter-spacing: 0.2px;
        }

        .wb-modal-body {
            padding: 18px 18px 20px;
            overflow: auto;
        }

        .wb-contact-list {
            margin-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .wb-contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid rgba(15, 23, 42, 0.06);
            background: #fff;
            cursor: pointer;
            transition: all 0.15s ease;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .wb-contact-item:hover {
            border-color: rgba(74, 92, 255, 0.28);
            background: rgba(74, 92, 255, 0.04);
            transform: translateY(-1px);
        }

        .wb-contact-item.is-checked {
            border-color: rgba(74, 92, 255, 0.45);
            background: rgba(74, 92, 255, 0.06);
            box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.08);
        }

        .wb-contact-item .wb-tag-check {
            width: 20px;
            height: 20px;
            accent-color: var(--bs-primary, #4a5cff);
            cursor: pointer;
            flex: 0 0 auto;
        }

        .wb-tag-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            flex: 0 0 auto;
            box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.9);
        }

        .wb-contact-main {
            min-width: 0;
            flex: 1 1 auto;
        }

        .wb-modal .wb-contact-name {
            font-weight: 800;
            font-size: 14px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-modal .wb-contact-phone {
            font-size: 12px;
            color: rgba(0, 0, 0, 0.55);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-load-more {
            width: 100%;
            height: 42px;
            border-radius: 12px;
            margin-top: 10px;
            border: 1px solid var(--wb-border);
            background: #fff;
            color: rgba(0, 0, 0, 0.75);
            font-weight: 700;
        }

        .wb-load-more:hover {
            border-color: rgba(0, 0, 0, 0.14);
            color: rgba(0, 0, 0, 0.9);
        }

        .wb-pills {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .wb-pill {
            height: 30px;
            padding: 0 10px;
            border-radius: 999px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: #fff;
            color: rgba(0, 0, 0, 0.72);
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            user-select: none;
        }

        .wb-pill.is-open {
            border-color: rgba(74, 92, 255, 0.25);
            color: rgba(0, 128, 105, 0.95);
            background: rgba(74, 92, 255, 0.07);
        }

        .wb-pill.is-resolved {
            border-color: rgba(34, 34, 34, 0.2);
            color: rgba(0, 0, 0, 0.75);
            background: rgba(0, 0, 0, 0.04);
        }

        .wb-tag-pill {
            height: 26px;
            padding: 0 10px;
            border-radius: 999px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: rgba(0, 0, 0, 0.03);
        }

        .wb-tag-remove {
            width: 18px;
            height: 18px;
            border-radius: 999px;
            border: 0;
            background: rgba(0, 0, 0, 0.06);
            color: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }

        .wb-tag-remove:hover {
            background: rgba(0, 0, 0, 0.12);
        }

        .wb-form-row {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .wb-input {
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--wb-border);
            padding: 0 12px;
            outline: none;
            background: rgba(0, 0, 0, 0.02);
            min-width: 220px;
        }

        .wb-color-picker {
            width: 56px;
            min-width: 56px;
            padding: 0;
        }

        .wb-input:focus {
            border-color: rgba(74, 92, 255, 0.35);
            box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.12);
            background: #fff;
        }

        .wb-textarea {
            width: 100%;
            min-height: 110px;
            border-radius: 12px;
            border: 1px solid var(--wb-border);
            padding: 10px 12px;
            outline: none;
            background: rgba(0, 0, 0, 0.02);
            resize: vertical;
        }

        .wb-textarea:focus {
            border-color: rgba(74, 92, 255, 0.35);
            box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.12);
            background: #fff;
        }

        .wb-primary {
            height: 40px;
            padding: 0 14px;
            border-radius: 12px;
            border: 1px solid rgba(74, 92, 255, 0.25);
            background: var(--wb-green);
            color: #fff;
            font-weight: 800;
        }

        .wb-primary:hover {
            background: var(--wb-green-dark);
        }

        .wb-secondary {
            height: 40px;
            padding: 0 14px;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            background: #fff;
            color: rgba(0, 0, 0, 0.75);
            font-weight: 800;
        }

        .wb-note-item {
            padding: 10px 10px;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            background: #fff;
        }

        .wb-note-meta {
            font-size: 12px;
            color: rgba(0, 0, 0, 0.55);
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        .wb-contact-meta-panel {
            position: fixed;
            inset: 0;
            display: none;
            align-items: flex-end;
            justify-content: flex-end;
            z-index: 1900;
        }

        .wb-contact-meta-panel.is-open {
            display: flex;
        }

        .wb-contact-meta-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.46);
            backdrop-filter: blur(2px);
        }

        .wb-contact-meta-card {
            position: relative;
            width: min(420px, 92vw);
            height: 100%;
            background: var(--wb-panel);
            border: 0;
            border-radius: 0;
            box-shadow: -18px 0 60px rgba(17, 27, 33, 0.22);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        [dir="rtl"] .wb-contact-meta-card {
            box-shadow: 18px 0 60px rgba(17, 27, 33, 0.22);
        }

        .wb-contact-meta-header {
            height: 64px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--wb-border);
            background: linear-gradient(180deg, rgba(74, 92, 255, 0.08), rgba(74, 92, 255, 0.02));
        }

        .wb-contact-meta-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            color: var(--wb-text);
        }

        .wb-contact-meta-title i {
            color: var(--wb-green-dark);
        }

        .wb-contact-meta-body {
            padding: 12px 14px 16px;
            overflow: auto;
            flex: 1 1 auto;
        }

        .wb-notes-section {
            margin-top: 4px;
        }

        .wb-notes-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }

        .wb-notes-section-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 800;
            color: var(--wb-text);
            font-size: 14px;
        }

        .wb-notes-section-title i {
            color: var(--wb-green-dark);
        }

        .wb-notes-section-count {
            min-width: 22px;
            height: 22px;
            padding: 0 6px;
            border-radius: 999px;
            background: rgba(74, 92, 255, 0.12);
            color: var(--wb-green-dark);
            font-size: 11px;
            font-weight: 800;
            display: grid;
            place-items: center;
        }

        .wb-contact-note-item {
            padding: 10px;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            background: #fff;
            margin-bottom: 8px;
        }

        .wb-contact-note-meta {
            font-size: 12px;
            color: rgba(0, 0, 0, 0.55);
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        .wb-contact-note-author {
            font-weight: 700;
            color: var(--wb-green-dark);
        }

        .wb-contact-note-actions {
            display: flex;
            gap: 6px;
            margin-top: 8px;
        }

        .wb-contact-note-edit {
            flex: 1 1 auto;
            min-width: 0;
        }

        .wb-contact-note-edit-input {
            width: 100%;
            min-height: 70px;
            border-radius: 10px;
            border: 1px solid var(--wb-border);
            padding: 8px 10px;
            outline: none;
            background: rgba(0, 0, 0, 0.02);
            resize: vertical;
            font: inherit;
        }

        .wb-contact-note-edit-input:focus {
            border-color: rgba(74, 92, 255, 0.35);
            box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.12);
            background: #fff;
        }

        .wb-settings-section-divider {
            height: 1px;
            margin: 14px 0;
            background: var(--wb-border);
        }

        .wb-msg.is-highlighted .wb-bubble {
            border-color: rgba(74, 92, 255, 0.55);
            box-shadow: 0 0 0 4px rgba(74, 92, 255, 0.16);
        }

        .wb-search-results {
            margin-top: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-height: 160px;
        }

        .wb-search-result {
            padding: 12px;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            background: #fff;
            cursor: pointer;
        }

        .wb-search-result:hover {
            border-color: rgba(74, 92, 255, 0.24);
            background: rgba(74, 92, 255, 0.04);
        }

        .wb-search-result-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            color: rgba(0, 0, 0, 0.55);
            margin-bottom: 6px;
        }

        .wb-search-result-body {
            color: rgba(0, 0, 0, 0.84);
            font-size: 14px;
            line-height: 1.5;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .wb-settings-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .wb-customer-snapshot {
            margin-bottom: 14px;
        }

        .wb-customer-snapshot-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
        }

        .wb-customer-snapshot-title {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--wb-text);
            font-size: 14px;
            font-weight: 800;
        }

        .wb-customer-snapshot-title i {
            color: var(--wb-green-dark);
        }

        .wb-customer-snapshot-label {
            color: var(--wb-muted);
            font-size: 11px;
        }

        .wb-customer-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .wb-customer-info-item {
            min-width: 0;
            min-height: 76px;
            padding: 12px;
            border: 1px solid rgba(17, 27, 33, 0.08);
            border-radius: 8px;
            background: #fff;
            display: grid;
            grid-template-columns: 36px minmax(0, 1fr);
            align-items: center;
            gap: 10px;
        }

        .wb-customer-info-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(74, 92, 255, 0.1);
            color: var(--wb-green-dark);
            display: grid;
            place-items: center;
            font-size: 14px;
        }

        .wb-customer-info-content {
            min-width: 0;
        }

        .wb-customer-info-label {
            margin-bottom: 4px;
            color: var(--wb-muted);
            font-size: 11px;
            font-weight: 700;
        }

        .wb-customer-info-value {
            color: var(--wb-text);
            font-size: 13px;
            font-weight: 800;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .wb-customer-info-value.is-empty {
            color: rgba(17, 27, 33, 0.35);
            font-weight: 600;
        }

        .wb-settings-section-divider {
            height: 1px;
            margin-bottom: 14px;
            background: var(--wb-border);
        }

        .wb-settings-item {
            padding: 12px;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            background: rgba(0, 0, 0, 0.015);
        }

        .wb-settings-label {
            font-size: 12px;
            color: rgba(0, 0, 0, 0.55);
            margin-bottom: 6px;
        }

        .wb-settings-value {
            color: rgba(0, 0, 0, 0.84);
            font-weight: 700;
            line-height: 1.45;
            word-break: break-word;
        }

        .wb-settings-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 14px;
        }

        .wb-settings-actions .wb-secondary,
        .wb-settings-actions .wb-primary {
            flex: 1 1 220px;
            justify-content: center;
            display: inline-flex;
            align-items: center;
        }

        .wb-account-tabs {
            margin-bottom: 14px;
            position: relative;
        }

        .wb-account-tabs-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 0 0 12px;
        }

        .wb-account-tabs-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            color: var(--wb-text);
        }

        .wb-account-tabs-sub {
            font-size: 12px;
            color: var(--wb-muted);
            white-space: nowrap;
        }

        .wb-account-mobile-toggle {
            display: none;
        }

        .wb-account-tabs-list {
            display: grid;
            grid-template-columns: repeat(var(--wb-accounts-columns, 1), minmax(0, 1fr));
            gap: 12px;
        }

        .wb-acc-item {
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 16px;
            position: relative;
            border: 1px solid rgba(0, 0, 0, 0.05);
            background: linear-gradient(180deg, #ffffff, #fbfbfb);
            transition: transform 120ms ease, box-shadow 120ms ease, border-color 120ms ease, background 120ms ease;
            user-select: none;
            min-width: 0;
        }

        .wb-acc-item:hover {
            background: linear-gradient(180deg, #ffffff, #f7fbfa);
            transform: translateY(-1px);
        }

        .wb-acc-item.is-active {
            border-color: rgba(74, 92, 255, 0.22);
            background: linear-gradient(180deg, rgba(74, 92, 255, 0.08), rgba(74, 92, 255, 0.03));
            box-shadow: 0 8px 20px rgba(74, 92, 255, 0.10);
        }

        .wb-acc-avatar {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            font-weight: 900;
            color: var(--wb-green-dark);
            background: rgba(74, 92, 255, 0.10);
            letter-spacing: 0.5px;
            flex: 0 0 auto;
        }

        .wb-acc-body {
            min-width: 0;
            flex: 1 1 auto;
        }

        .wb-acc-name {
            font-weight: 800;
            color: var(--wb-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.2;
        }

        .wb-acc-sub {
            margin-top: 4px;
            font-size: 12px;
            color: var(--wb-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .wb-acc-state {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            font-size: 11px;
            font-weight: 700;
            color: rgba(0, 0, 0, 0.6);
            background: rgba(0, 0, 0, 0.03);
            padding: 4px 8px;
            border-radius: 999px;
            width: fit-content;
        }

        .wb-acc-status {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #adb5bd;
            flex: 0 0 auto;
        }

        .wb-acc-status.is-online {
            background: #22c55e;
        }

        .wb-current-account {
            padding: 10px 12px;
            border-bottom: 1px solid var(--wb-border);
            background: linear-gradient(180deg, rgba(74, 92, 255, 0.07), rgba(74, 92, 255, 0.02));
        }

        .wb-current-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 900;
            color: rgba(0, 0, 0, 0.72);
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(0, 0, 0, 0.06);
        }

        .wb-current-row {
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .wb-current-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-weight: 900;
            background: rgba(74, 92, 255, 0.12);
            color: var(--wb-green-dark);
            flex: 0 0 auto;
        }

        .wb-current-meta {
            min-width: 0;
        }

        .wb-current-name {
            font-weight: 900;
            color: rgba(0, 0, 0, 0.86);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 220px;
        }

        .wb-current-sub {
            margin-top: 2px;
            font-size: 12px;
            color: rgba(0, 0, 0, 0.55);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 220px;
        }

        @media (max-width: 991px) {
            .wb-sidebar {
                width: 320px;
                min-width: 260px;
            }
        }

        @media (max-width: 768px) {
            #whats-chat-root {
                min-height: 0;
                --wb-mobile-viewport-height: 100dvh;
                --wb-mobile-inbox-top: 0px;
                --wb-mobile-bottom-clearance: env(safe-area-inset-bottom, 0px);
            }

            .wb-account-tabs {
                display: grid;
                grid-template-columns: auto auto;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 10px;
                z-index: 60;
                padding: 4px
            }

            .wb-inbox {
                position: relative;
                height: calc(var(--wb-mobile-viewport-height, 100dvh) - var(--wb-mobile-inbox-top, 0px) - var(--wb-mobile-bottom-clearance, env(safe-area-inset-bottom, 0px)) - 4px);
                min-height: 0;
                border-radius: 10px;
                isolation: isolate;
            }

            .wb-sidebar {
                position: absolute;
                inset-block: 0;
                inset-inline-start: 0;
                z-index: 50;
                width: min(400px, 88vw);
                max-width: 88vw;
                min-width: 300px;
                border-inline-end: 1px solid var(--wb-border);
                box-shadow: 14px 0 42px rgba(17, 27, 33, 0.2);
                transform: translate3d(-110%, 0, 0);
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: transform 0.24s ease, opacity 0.18s ease, visibility 0.24s ease;
                will-change: transform;
            }

            [dir="rtl"] .wb-sidebar {
                transform: translate3d(110%, 0, 0);
                box-shadow: -14px 0 42px rgba(17, 27, 33, 0.2);
            }

            #whats-chat-root.wb-mobile-mode--list .wb-sidebar {
                transform: translate3d(0, 0, 0);
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }

            .wb-chat {
                display: flex;
                width: 100%;
                min-width: 0;
            }

            .wb-sidebar-backdrop {
                position: absolute;
                inset: 0;
                z-index: 40;
                display: block;
                border: 0;
                padding: 0;
                background: rgba(17, 27, 33, 0.42);
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity 0.2s ease, visibility 0.2s ease;
            }

            #whats-chat-root.wb-mobile-mode--list .wb-sidebar-backdrop {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }

            .wb-sidebar-close {
                display: grid !important;
            }

            .wb-sidebar-header>.wb-header-actions {
                display: none;
            }

            .wb-sidebar-tools {
                display: grid;
            }

            .wb-mobile-back {
                display: grid;
            }

            .wb-chat-header {
                flex: 0 0 64px;
            }

            .wb-quick-actions,
            .wb-composer {
                flex: 0 0 auto;
            }

            .wb-messages {
                min-height: 0;
                max-height: none;
            }

            .wb-account-tabs-list {
                position: absolute;
                inset-block-start: calc(100% + 6px);
                inset-inline-end: 0;
                z-index: 70;
                display: none;
                grid-template-columns: 1fr;
                gap: 6px;
                width: min(340px, 90vw);
                padding: 6px;
                border: 1px solid var(--wb-border);
                border-radius: 10px;
                background: #fff;
                box-shadow: 0 18px 40px rgba(17, 27, 33, 0.18);
            }

            .wb-account-tabs.is-open .wb-account-tabs-list {
                display: grid;
            }

            .wb-acc-item {
                min-width: 0;
            }
        }

        @media (max-width: 768px) {
            .wb-inbox {
                height: calc(var(--wb-mobile-viewport-height, 100dvh) - var(--wb-mobile-inbox-top, 0px) - var(--wb-mobile-bottom-clearance, env(safe-area-inset-bottom, 0px)) - 4px);
                min-height: 0;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .wb-account-tabs-head {
                align-items: center;
                flex-direction: row;
                padding: 0;
                min-width: 0;
            }

            .wb-account-tabs-title {
                gap: 6px;
                white-space: nowrap;
                font-size: 13px;
            }

            .wb-account-tabs-title .wb-wa-badge {
                width: 30px;
                height: 30px;
                border-radius: 8px;
            }

            .wb-account-tabs-sub {
                display: none;
            }

            .wb-account-mobile-toggle {
                width: fit-content;
                max-width: min(220px, 52vw);
                height: 38px;
                padding: 0 10px;
                border: 1px solid rgba(0, 0, 0, 0.1);
                border-radius: 8px;
                background: #fff;
                color: var(--wb-text);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                font-size: 12px;
                font-weight: 700;
                text-align: start;
            }

            .wb-account-mobile-toggle span {
                min-width: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .wb-account-mobile-toggle .fa-angle-down {
                flex: 0 0 auto;
                transition: transform 0.16s ease;
            }

            .wb-account-tabs.is-open .wb-account-mobile-toggle {
                border-color: rgba(74, 92, 255, 0.35);
                box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.1);
            }

            .wb-account-tabs.is-open .wb-account-mobile-toggle .fa-angle-down {
                transform: rotate(180deg);
            }

            .wb-account-tabs-list {
                grid-template-columns: 1fr;
            }

            .wb-acc-item {
                min-height: 72px;
                padding: 10px 12px;
                border-radius: 10px;
                justify-content: flex-start;
            }

            .wb-acc-avatar {
                display: grid;
                width: 42px;
                height: 42px;
                border-radius: 10px;
            }

            .wb-acc-body {
                flex: 1 1 auto;
                text-align: start;
            }

            .wb-acc-name {
                font-size: 13px;
                line-height: 1.25;
            }

            .wb-acc-sub {
                display: block;
                margin-top: 3px;
                font-size: 11px;
            }

            .wb-acc-state {
                display: inline-flex;
                margin-top: 5px;
                padding: 2px 7px;
                font-size: 10px;
            }

            .wb-sidebar {
                width: min(360px, 92vw);
                max-width: 92vw;
                min-width: 0;
            }

            .wb-sidebar-header,
            .wb-chat-header {
                height: 58px;
                padding: 8px 10px;
            }

            .wb-sidebar-tools {
                padding: 8px 10px;
            }

            .wb-conversation-tabs {
                padding: 8px 10px;
                scrollbar-width: none;
            }

            .wb-conversation-tabs::-webkit-scrollbar {
                display: none;
            }

            .wb-conversation-tab {
                min-height: 32px;
                padding: 0 10px;
                font-size: 11px;
            }

            .wb-chat-head-left {
                gap: 8px;
            }

            .wb-chat-header .wb-avatar {
                width: 38px;
                height: 38px;
            }

            .wb-contact-name {
                max-width: 38vw;
                font-size: 14px;
            }

            .wb-contact-status {
                max-width: 38vw;
                font-size: 11px;
            }

            .wb-chat-header>.wb-header-actions {
                gap: 4px;
            }

            .wb-chat-header>.wb-header-actions .wb-pill {
                display: none;
            }

            .wb-chat-header .wb-icon-btn {
                width: 36px;
                height: 36px;
                border: 0;
                background: transparent;
            }

            .wb-quick-actions {
                min-height: 44px;
                padding: 5px 10px;
            }

            .wb-action-menu-toggle {
                height: 32px;
            }

            .wb-pills {
                flex-wrap: nowrap;
                overflow-x: auto;
                scrollbar-width: none;
            }

            .wb-pills::-webkit-scrollbar {
                display: none;
            }

            .wb-pill {
                flex: 0 0 auto;
            }

            .wb-messages {
                padding: 10px;
            }

            .wb-bubble {
                max-width: 90%;
            }

            .wb-text {
                font-size: 14px;
            }

            .wb-composer-inner {
                gap: 4px;
                padding: 0;
            }

            .wb-composer .wb-icon-btn,
            .wb-send-btn {
                flex: 0 0 auto;
            }

            .wb-composer .wb-icon-btn {
                width: 36px;
                height: 36px;
            }

            .wb-send-btn {
                width: 40px;
                height: 40px;
            }

            .wb-composer-input {
                padding: 6px 12px;
            }

            .wb-composer-tools-menu {
                inset-inline: 8px auto;
                bottom: 58px;
                width: min(230px, calc(100vw - 24px));
            }

            .wb-emoji-picker {
                inset-inline: 8px auto;
                bottom: 58px;
                width: min(272px, calc(100vw - 24px));
            }

            .wb-customer-info-grid {
                grid-template-columns: 1fr;
            }

            .wb-customer-info-item {
                min-height: 68px;
            }
        }

        /* ================= Chat redesign (mockup match) ================= */
        #whats-chat-root .wb-account-tabs.is-single {
            display: none;
        }

        #whats-chat-root .wb-inbox {
            background: #f7f8fb;
            border: 1px solid #e9edf4;
            border-radius: 18px;
            box-shadow: 0 20px 60px rgba(23, 32, 51, 0.08);
        }

        @media (min-width: 993px) {
            #whats-chat-root .wb-inbox {
                height: 84vh;
            }
            #whats-chat-root .wb-sidebar {
                width: 372px;
                max-width: 40%;
                min-width: 330px;
            }
        }

        #whats-chat-root .wb-sidebar {
            background: #fff;
            border-inline-end: 1px solid #eef1f6;
        }

        #whats-chat-root .wb-sidebar-header {
            height: auto;
            padding: 18px 18px 16px;
            background: #fff;
            border-bottom: 1px solid #eef1f6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        #whats-chat-root .wb-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        #whats-chat-root .wb-profile-avatar {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4a5cff, #7aa7ff);
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 700;
            font-size: 16px;
            flex: 0 0 auto;
        }

        #whats-chat-root .wb-profile-avatar-img {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            object-fit: cover;
            flex: 0 0 auto;
            box-shadow: 0 0 0 2px rgba(74, 92, 255, 0.18);
        }

        #whats-chat-root .wb-profile-meta {
            min-width: 0;
        }

        #whats-chat-root .wb-profile-name {
            font-weight: 700;
            font-size: 15px;
            color: #1f2a3d;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        #whats-chat-root .wb-profile-mail {
            font-size: 12px;
            color: #8a95a8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        #whats-chat-root .wb-sidebar-header .wb-icon-btn {
            width: 38px;
            height: 38px;
            border: 0;
            border-radius: 12px;
            background: #f4f6fa;
            color: #5c6b82;
        }

        #whats-chat-root .wb-sidebar-header .wb-icon-btn:hover {
            background: #eef3ff;
            color: #4a5cff;
        }

        #whats-chat-root .wb-search {
            padding: 0 18px 12px;
            border-bottom: 0;
            background: #fff;
        }

        #whats-chat-root .wb-search-box {
            background: #f4f6fa;
            border: 0;
            border-radius: 12px;
            padding: 9px 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        #whats-chat-root .wb-search-box i {
            color: #9aa5b8;
        }

        #whats-chat-root .wb-search-input {
            background: transparent;
            border: 0;
            box-shadow: none;
            padding: 0;
            font-size: 13px;
        }

        #whats-chat-root .wb-search-input:focus {
            background: transparent;
            box-shadow: none;
        }

        #whats-chat-root .wb-conversation-tabs {
            gap: 20px;
            padding: 0 18px;
            border-bottom: 1px solid #eef1f6;
            background: #fff;
            scrollbar-width: none;
        }

        #whats-chat-root .wb-conversation-tabs::-webkit-scrollbar {
            display: none;
        }

        #whats-chat-root .wb-conversation-tab {
            background: transparent;
            border: 0;
            border-radius: 0;
            padding: 10px 0 12px;
            font-size: 13px;
            font-weight: 600;
            color: #8a95a8;
            position: relative;
            display: inline-flex;
            align-items: center;
        }

        #whats-chat-root .wb-conversation-tab i {
            display: none;
        }

        #whats-chat-root .wb-conversation-tab:hover {
            background: transparent;
            color: #4a5cff;
        }

        #whats-chat-root .wb-conversation-tab.is-active {
            background: transparent;
            color: #4a5cff;
        }

        #whats-chat-root .wb-conversation-tab.is-active::after {
            content: '';
            position: absolute;
            inset-inline: 0;
            bottom: 0;
            height: 2px;
            border-radius: 2px;
            background: #4a5cff;
        }

        #whats-chat-root .wb-contact-tag-tab {
            gap: 10px;
        }

        #whats-chat-root .wb-contact-tag-tab i {
            display: inline-block;
            flex: 0 0 auto;
            color: #9aa5b8;
            font-size: 11px;
        }

        #whats-chat-root .wb-contact-tag-tab span {
            min-width: 0;
            max-width: 132px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        @media (min-width: 769px) {
            #whats-chat-root .wb-conversation-tabs {
                scrollbar-width: thin;
                scrollbar-color: rgba(74, 92, 255, 0.35) transparent;
            }

            #whats-chat-root .wb-conversation-tabs::-webkit-scrollbar {
                display: block;
                height: 4px;
            }

            #whats-chat-root .wb-conversation-tabs::-webkit-scrollbar-track {
                background: transparent;
            }

            #whats-chat-root .wb-conversation-tabs::-webkit-scrollbar-thumb {
                border-radius: 4px;
                background: rgba(74, 92, 255, 0.35);
            }
        }

        #whats-chat-root .wb-conv-list {
            padding: 6px 10px 14px;
            margin-top: 0;
        }

        #whats-chat-root .wb-conv-item {
            position: relative;
            padding: 12px;
            border-radius: 14px;
            border: 1px solid transparent;
            gap: 12px;
        }

        #whats-chat-root .wb-conv-item:hover {
            background: #f5f7fb;
        }

        #whats-chat-root .wb-conv-item.is-active {
            background: #eef3ff;
            border-color: transparent;
        }

        #whats-chat-root .wb-conv-item.is-active::before {
            content: '';
            position: absolute;
            inset-inline-start: -10px;
            top: 14px;
            bottom: 14px;
            width: 3px;
            border-radius: 3px;
            background: #4a5cff;
        }

        #whats-chat-root .wb-avatar {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            position: relative;
            background: #e8eefc;
            color: #4a5cff;
            font-size: 14px;
        }

        #whats-chat-root .wb-avatar-dot {
            position: absolute;
            inset-block-end: 0;
            inset-inline-end: 0;
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background: #22c55e;
            border: 2px solid #fff;
        }

        #whats-chat-root .wb-conv-name {
            font-size: 14px;
            font-weight: 700;
            color: #1f2a3d;
        }

        #whats-chat-root .wb-conv-time {
            font-size: 11px;
            font-weight: 500;
            color: #9aa5b8;
        }

        #whats-chat-root .wb-conv-snippet {
            font-size: 12.5px;
            color: #8a95a8;
        }

        #whats-chat-root .wb-unread {
            min-width: 18px;
            height: 18px;
            border-radius: 999px;
            background: #4a5cff;
            font-size: 10.5px;
            font-weight: 700;
        }

        #whats-chat-root .wb-chat {
            background: #f7f8fb;
        }

        #whats-chat-root .wb-chat-header {
            min-height: 72px;
            height: auto;
            padding: 12px 20px;
            background: #fff;
            border-bottom: 1px solid #e9edf4;
        }

        #whats-chat-root .wb-chat-header .wb-avatar {
            width: 42px;
            height: 42px;
        }

        #whats-chat-root .wb-contact-name {
            font-size: 15px;
            font-weight: 700;
            color: #1f2a3d;
        }

        #whats-chat-root .wb-contact-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 2px;
            font-size: 12px;
            font-weight: 500;
            color: #22c55e;
        }

        #whats-chat-root .wb-online-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            display: inline-block;
        }

        #whats-chat-root .wb-chat-header .wb-icon-btn {
            width: 38px;
            height: 38px;
            border: 0;
            border-radius: 12px;
            background: #f4f6fa;
            color: #5c6b82;
        }

        #whats-chat-root .wb-chat-header .wb-icon-btn:hover {
            background: #eef3ff;
            color: #4a5cff;
        }

        #whats-chat-root .wb-messages {
            background-color: #f7f8fb;
            background-image: none;
            padding: 22px 26px;
        }

        #whats-chat-root .wb-msg {
            align-items: flex-start;
            gap: 10px;
            margin: 14px 0;
        }

        #whats-chat-root .wb-msg--out {
            justify-content: flex-end;
        }

        #whats-chat-root .wb-msg-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #e8eefc;
            color: #4a5cff;
            display: grid;
            place-items: center;
            font-weight: 700;
            font-size: 13px;
            flex: 0 0 auto;
            overflow: hidden;
        }

        #whats-chat-root .wb-msg-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        #whats-chat-root .wb-msg-body {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            min-width: 0;
            max-width: min(72%, 760px);
        }

        #whats-chat-root .wb-msg--out .wb-msg-avatar {
            order: 2;
        }

        #whats-chat-root .wb-msg--out .wb-msg-body {
            order: 1;
            align-items: flex-end;
        }

        #whats-chat-root .wb-msg-head {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 6px 6px;
            flex-wrap: nowrap;
            max-width: 100%;
        }

        #whats-chat-root .wb-msg--out .wb-msg-head {
            flex-direction: row-reverse;
        }

        #whats-chat-root .wb-msg-sender {
            max-width: none;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 13px;
            font-weight: 700;
            color: #1f2a3d;
        }

        #whats-chat-root .wb-msg-time {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11.5px;
            font-weight: 500;
            color: #94a0b4;
            direction: ltr;
        }

        #whats-chat-root .wb-msg-time::before {
            content: '\f017';
            font-family: FontAwesome;
            font-size: 10px;
            opacity: 0.8;
        }

        #whats-chat-root .wb-bubble {
            width: fit-content;
            max-width: 100%;
            padding: 12px 16px;
            border: 0;
            border-radius: 14px;
            box-shadow: 0 6px 18px rgba(23, 32, 51, 0.05);
        }

        #whats-chat-root .wb-msg--in .wb-bubble {
            background: #fff;
            border-start-start-radius: 4px;
        }

        #whats-chat-root .wb-msg--out .wb-bubble {
            background: #4a5cff;
            border-start-end-radius: 4px;
            color: #fff;
        }

        #whats-chat-root .wb-text {
            font-size: 14px;
            line-height: 1.55;
            color: #334155;
        }

        #whats-chat-root .wb-msg--out .wb-text {
            color: #fff;
        }

        #whats-chat-root .wb-meta {
            margin-top: 6px;
            color: #9aa5b8;
        }

        #whats-chat-root .wb-msg--out .wb-meta {
            color: rgba(255, 255, 255, 0.75);
        }

        #whats-chat-root .wb-msg .wb-bubble .wb-meta > span:first-child {
            display: none;
        }


        #whats-chat-root .wb-msg .wb-bubble:has(.wb-audio-row) {
            background: #fff;
            color: #334155;
            border: 1px solid #eef1f6;
        }

        #whats-chat-root .wb-msg--out .wb-bubble:has(.wb-audio-row) .wb-text {
            color: #334155;
        }

        #whats-chat-root .wb-composer {
            padding: 14px 18px 18px;
            background: #f7f8fb;
            border-top: 0;
        }

        #whats-chat-root .wb-composer-inner {
            gap: 10px;
            align-items: flex-end;
        }

        #whats-chat-root .wb-composer .wb-icon-btn {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            border: 1px solid #e9edf4;
            background: #fff;
            color: #64748b;
            font-size: 17px;
        }

        #whats-chat-root .wb-composer .wb-icon-btn:hover,
        #whats-chat-root .wb-composer .wb-icon-btn.is-open {
            background: #eef3ff;
            color: #4a5cff;
        }

        #whats-chat-root .wb-composer .wb-ai-btn {
            background: #111318;
            color: #fff;
        }

        #whats-chat-root .wb-composer .wb-ai-btn .wb-ai-icon {
            display: block;
            width: 20px;
            height: 20px;
            object-fit: contain;
        }

        #whats-chat-root .wb-composer .wb-ai-btn:hover {
            background: #000;
            color: #fff;
        }

        #whats-chat-root .wb-composer .wb-ai-btn.is-loading {
            background: #111318;
            color: #fff;
            cursor: progress;
        }

        #whats-chat-root .wb-composer .wb-ai-btn.is-loading .wb-ai-icon {
            display: inline-block;
            animation: wb-ai-spin 0.8s linear infinite;
        }

        @keyframes wb-ai-spin {
            to { transform: rotate(360deg); }
        }

        #whats-chat-root .wb-composer-input {
            min-height: 48px;
            height: 48px;
            max-height: 140px;
            border-radius: 14px;
            border: 1px solid #e2e8f2;
            background: #fff;
            padding: 12px 18px;
            line-height: 1.5;
            font-size: 14px;
            resize: none;
            overflow-y: auto;
            box-shadow: 0 4px 14px rgba(23, 32, 51, 0.04);
        }

        #whats-chat-root .wb-composer-input:focus {
            border-color: #4a5cff;
            box-shadow: 0 0 0 3px rgba(74, 92, 255, 0.12);
        }

        #whats-chat-root .wb-send-btn {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #4a5cff;
            color: #fff;
            border: 0;
        }

        #whats-chat-root .wb-send-btn:hover {
            background: #3a49d9;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-inbox,
        [data-pc-theme="dark"] #whats-chat-root .wb-chat,
        [data-pc-theme="dark"] #whats-chat-root .wb-messages {
            background: #1b1e2a;
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-composer {
            background: #20232f;
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-sidebar,
        [data-pc-theme="dark"] #whats-chat-root .wb-sidebar-header,
        [data-pc-theme="dark"] #whats-chat-root .wb-search,
        [data-pc-theme="dark"] #whats-chat-root .wb-conversation-tabs,
        [data-pc-theme="dark"] #whats-chat-root .wb-chat-header {
            background: #20232f;
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-profile-name,
        [data-pc-theme="dark"] #whats-chat-root .wb-profile-mail,
        [data-pc-theme="dark"] #whats-chat-root .wb-conv-name,
        [data-pc-theme="dark"] #whats-chat-root .wb-msg-sender,
        [data-pc-theme="dark"] #whats-chat-root .wb-contact-name {
            color: rgba(255, 255, 255, 0.92);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-conv-snippet,
        [data-pc-theme="dark"] #whats-chat-root .wb-conv-time,
        [data-pc-theme="dark"] #whats-chat-root .wb-contact-status,
        [data-pc-theme="dark"] #whats-chat-root .wb-msg-time,
        [data-pc-theme="dark"] #whats-chat-root .wb-meta {
            color: #9aa5b8;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-contact-status {
            color: #22c55e;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-conv-item:hover {
            background: rgba(255, 255, 255, 0.04);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-conv-item.is-active {
            background: rgba(58, 109, 240, 0.14);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-conv-item.is-active::before {
            background: #3a6df0;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-unread {
            background: #f59e0b;
            color: #1b1e2a;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-conversation-tab.is-active {
            color: #6b8dff;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-conversation-tab.is-active::after {
            background: #3a6df0;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-search-box {
            background: #262a38;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-search-input {
            background: transparent;
            color: rgba(255, 255, 255, 0.85);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-search-box i {
            color: #9aa5b8;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-msg--in .wb-bubble,
        [data-pc-theme="dark"] #whats-chat-root .wb-msg .wb-bubble:has(.wb-audio-row) {
            background: #262a38;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-msg--out .wb-bubble {
            background: #3a6df0;
            color: #fff;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-text,
        [data-pc-theme="dark"] #whats-chat-root .wb-msg--out .wb-bubble:has(.wb-audio-row) .wb-text {
            color: rgba(255, 255, 255, 0.9);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-msg--out .wb-text {
            color: #fff;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-composer-input,
        [data-pc-theme="dark"] #whats-chat-root .wb-composer .wb-icon-btn {
            background: #262a38;
            border-color: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.8);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-composer-input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-composer-input:focus {
            border-color: #3a6df0;
            box-shadow: 0 0 0 3px rgba(58, 109, 240, 0.15);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-composer .wb-icon-btn:hover {
            background: rgba(58, 109, 240, 0.18);
            color: #6b8dff;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-ai-btn,
        [data-pc-theme="dark"] #whats-chat-root .wb-ai-btn:hover {
            background: #262a38;
            border-color: rgba(255, 255, 255, 0.1);
            color: #6b8dff;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-send-btn {
            background: #3a6df0;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-send-btn:hover {
            background: #2f5cd6;
        }

        @media (max-width: 576px) {
            #whats-chat-root .wb-composer {
                padding: 10px 10px 12px;
            }
            #whats-chat-root .wb-composer .wb-icon-btn {
                width: 38px;
                height: 38px;
            }
            #whats-chat-root .wb-composer-input {
                min-height: 42px;
                height: 42px;
                padding: 9px 12px;
            }
            #whats-chat-root .wb-send-btn {
                width: 42px;
                height: 42px;
            }
            #whats-chat-root .wb-msg-body {
                max-width: 84%;
            }
            #whats-chat-root .wb-messages {
                padding: 14px 12px;
            }
        }

        #whats-chat-root .wb-chat.is-empty .wb-chat-header,
        #whats-chat-root .wb-chat.is-empty .wb-quick-actions,
        #whats-chat-root .wb-chat.is-empty .wb-composer {
            display: none;
        }

        #whats-chat-root .wb-chat.is-empty .wb-messages {
            display: grid;
            place-items: center;
            padding: clamp(24px, 5vw, 72px);
            background-color: #f7f8fb;
            background-image: none;
        }

        #whats-chat-root .wb-empty-state {
            width: min(100%, 390px);
            color: #64748b;
            text-align: center;
        }

        #whats-chat-root .wb-empty-state__art {
            position: relative;
            width: 212px;
            height: 176px;
            margin: 0 auto 22px;
        }

        #whats-chat-root .wb-empty-state__halo {
            position: absolute;
            top: 18px;
            left: 50%;
            display: grid;
            width: 112px;
            height: 112px;
            place-items: center;
            border: 1px solid rgba(37, 211, 102, 0.18);
            border-radius: 50%;
            background: rgba(37, 211, 102, 0.08);
            transform: translateX(-50%);
        }

        #whats-chat-root .wb-empty-state__icon {
            display: grid;
            width: 72px;
            height: 72px;
            place-items: center;
            border-radius: 50%;
            background: #25d366;
            color: #fff;
            font-size: 38px;
            animation: wb-empty-state-float 3s ease-in-out infinite;
        }

        #whats-chat-root .wb-empty-state__message {
            position: absolute;
            top: 50px;
            display: flex;
            width: 62px;
            height: 46px;
            align-items: center;
            justify-content: center;
            gap: 4px;
            border: 1px solid #e7ebf1;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 5px 14px rgba(23, 32, 51, 0.06);
        }

        #whats-chat-root .wb-empty-state__message--left {
            left: 2px;
            animation: wb-empty-state-float 3.4s ease-in-out 0.2s infinite;
        }

        #whats-chat-root .wb-empty-state__message--right {
            right: 2px;
            top: 94px;
            width: 72px;
            height: 42px;
            background: #f0fbf4;
            animation: wb-empty-state-float 3.4s ease-in-out 0.7s infinite;
        }

        #whats-chat-root .wb-empty-state__message span {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #a8b2c2;
        }

        #whats-chat-root .wb-empty-state__message--right span {
            background: #25d366;
        }

        #whats-chat-root .wb-empty-state__title {
            margin: 0 0 8px;
            color: #1f2a3d;
            font-size: 20px;
            font-weight: 700;
            text-wrap: balance;
        }

        #whats-chat-root .wb-empty-state__hint {
            margin: 0;
            font-size: 14px;
            line-height: 1.7;
            text-wrap: pretty;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-chat.is-empty .wb-messages {
            background-color: #1b1e2a;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-empty-state {
            color: rgba(255, 255, 255, 0.58);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-empty-state__title {
            color: rgba(255, 255, 255, 0.92);
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-empty-state__message {
            border-color: rgba(255, 255, 255, 0.1);
            background: #262a38;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-empty-state__message--right {
            background: #20382d;
        }

        @keyframes wb-empty-state-float {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-5px);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            #whats-chat-root .wb-empty-state__icon,
            #whats-chat-root .wb-empty-state__message {
                animation: none;
            }
        }

        #whats-chat-root .wb-bubble:has(.wb-image-trigger) {
            width: 280px;
            max-width: 100%;
            padding: 4px;
            border-radius: 10px;
            overflow: hidden;
        }

        #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) {
            width: fit-content;
            max-width: min(280px, 100%);
            padding: 4px;
            background: #fff;
            border: 1px solid #e2e8f0;
            box-shadow: none;
        }

        #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) .wb-image-trigger {
            width: fit-content;
            max-width: 100%;
            margin-inline: auto;
        }

        #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) .wb-media-img {
            width: auto;
            max-width: 100%;
            max-height: 360px;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) {
            background: #262a38;
            border-color: #394150;
        }

        #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) .wb-text {
            color: #334155;
        }

        #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) .wb-meta {
            color: #64748b;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) .wb-text {
            color: #e2e8f0;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) .wb-meta {
            color: #94a3b8;
        }

        #whats-chat-root .wb-msg.wb-msg--out .wb-bubble:has(.wb-image-trigger) {
            background: #4a5cff;
            border-color: transparent;
        }

        [data-pc-theme="dark"] #whats-chat-root .wb-msg.wb-msg--out .wb-bubble:has(.wb-image-trigger) {
            background: #3a6df0;
        }

        #whats-chat-root .wb-msg.wb-msg--out .wb-bubble:has(.wb-image-trigger) .wb-text {
            color: #fff;
        }

        #whats-chat-root .wb-msg.wb-msg--out .wb-bubble:has(.wb-image-trigger) .wb-meta {
            color: rgba(255, 255, 255, 0.75);
        }

        #whats-chat-root .wb-bubble:has(.wb-image-trigger) .wb-media-label,
        #whats-chat-root .wb-msg:has(.wb-image-trigger) .wb-msg-head .wb-msg-time {
            display: none;
        }

        #whats-chat-root .wb-bubble .wb-image-trigger {
            width: 100%;
            border-radius: 7px;
            overflow: hidden;
        }

        #whats-chat-root .wb-bubble .wb-media-img {
            display: block;
            width: 100%;
            max-width: 100%;
            max-height: 360px;
            height: auto;
            object-fit: contain;
            border-radius: 7px;
            margin: 0;
        }

        #whats-chat-root .wb-bubble:has(.wb-image-trigger) .wb-text {
            padding: 6px 6px 0;
            text-align: start;
            overflow-wrap: anywhere;
        }

        #whats-chat-root .wb-bubble:has(.wb-image-trigger) .wb-meta {
            padding: 0 6px 3px;
            margin-top: 3px;
            gap: 5px;
            direction: ltr;
            justify-content: flex-end;
            font-size: 10px;
            line-height: 1.4;
        }

        #whats-chat-root .wb-msg .wb-bubble:has(.wb-image-trigger) .wb-meta > span:first-child {
            display: inline;
        }

        #whats-chat-root .wb-bubble:has(.wb-image-trigger) .wb-status-label {
            display: none;
        }

        #whats-chat-root .wb-message-reply {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 30px;
            width: 30px;
            height: 30px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: var(--wb-in-msg, #f1f3f5);
            color: #64748b;
            cursor: pointer;
        }

        #whats-chat-root .wb-message-reply:hover,
        #whats-chat-root .wb-message-reply:focus-visible {
            color: #4a5cff;
            background: #e8edff;
        }

        @media (hover: hover) and (pointer: fine) {
            #whats-chat-root .wb-message-reply {
                opacity: 0;
            }
            #whats-chat-root .wb-msg:hover .wb-message-reply,
            #whats-chat-root .wb-msg:focus-within .wb-message-reply {
                opacity: 1;
            }
        }

        /* Touch screens: the reply control is not in the layout at all until the
           message is long-pressed, so it can never push a message row open. */
        @media (hover: none), (pointer: coarse) {
            #whats-chat-root .wb-message-reply {
                display: none;
            }
            #whats-chat-root .wb-msg.is-actions-open .wb-message-reply {
                display: inline-flex;
            }
        }

        /* Phones: iOS Safari zooms the whole page when the focused field is
           smaller than 16px, which throws the composer layout off. */
        @media (max-width: 768px) {
            #whats-chat-root .wb-composer-input,
            #whats-chat-root .wb-search-input,
            #whats-chat-root .wb-qr-search,
            #whats-chat-root .wb-input,
            #whats-chat-root .wb-textarea,
            #whats-chat-root .wb-file-confirm-caption,
            #whats-chat-root input[type="text"],
            #whats-chat-root input[type="search"],
            #whats-chat-root input[type="tel"],
            #whats-chat-root textarea {
                font-size: 16px;
            }
        }

        /* Keyboard open on a phone: the page footer has no business sitting
           between the composer and the keyboard. */
        body.wb-chat-keyboard-open .crm-footer {
            display: none !important;
        }

        /* Keyboard open on a phone: the chat shell is pinned to the visual
           viewport. Its height is what is actually visible and its top is where
           that visible area starts, so the composer lands on the keyboard instead
           of floating over the page footer. Measuring the page is what iOS gets
           wrong while it lifts the keyboard. */
        @media (max-width: 768px) {
            body.wb-chat-keyboard-open #whats-chat-root .wb-inbox {
                position: fixed;
                inset-inline: 0;
                top: var(--wb-vv-top, 0px);
                height: var(--wb-vv-height, 100dvh);
                width: 100%;
                max-width: none;
                margin: 0;
                border: 0;
                border-radius: 0;
                z-index: 1040;
            }

            body.wb-chat-keyboard-open #whats-chat-root .wb-chat {
                height: 100%;
                min-height: 0;
            }

            body.wb-chat-keyboard-open #whats-chat-root .wb-messages {
                flex: 1 1 auto;
                min-height: 0;
                overflow-y: auto;
                overscroll-behavior: contain;
                -webkit-overflow-scrolling: touch;
            }
        }

        /* Offers sheet open on a phone: lift the chat shell over the bottom tab bar so
           the full-screen picker really covers the screen. */
        @media (max-width: 768px) {
            body.wb-offers-sheet-open #whats-chat-root .wb-inbox {
                z-index: 1300;
            }
        }
    </style>
@endsection

@section('content')
    @php
        $accounts = $accounts ?? collect();
        $selectedAccount = $selectedAccountId ? $accounts->firstWhere('id', $selectedAccountId) : null;
        $activeContact = $activeContact ?? null;
        $allowedAccounts = $accounts;
        $allowedAccountsCount = $accounts->count();
        $accountTabsColumns = max(1, min($allowedAccountsCount, 3));
        $snoozeUiEnabled = false;
        $crmUser = auth('crm')->user();
        $crmUserName = $crmUser && $crmUser->name ? $crmUser->name : __('whatsapp_inbox');
        $crmUserEmail = $crmUser && $crmUser->email ? $crmUser->email : ($selectedAccount ? ($selectedAccount->phone_number_id ?: '') : '');
        $crmUserInitial = mb_strtoupper(mb_substr($crmUserName, 0, 2));
        $crmUserAvatar = showFile($crmUser?->image, 'admin');
        $activeName = null;
        if (isset($activeConversation) && $activeConversation) {
            $activeName = $activeConversation->display_name ?: ($activeContact && $activeContact->name ? $activeContact->name : $activeConversation->wa_id);
        }
        $selectedAccountName = $selectedAccount
            ? ($selectedAccount->name ?: (__('whatsapp_account') . ' #' . $selectedAccount->id))
            : __('whatsapp_no_account');
        $selectedAccountAvatar = $selectedAccount
            ? mb_strtoupper(mb_substr($selectedAccountName, 0, 2))
            : '--';
        $selectedAccountSub = $selectedAccount
            ? ($selectedAccount->phone_number_id ?: __('whatsapp_no_phone_number_id'))
            : __('whatsapp_no_allowed_accounts');
        $activeConversationFilter = request()->query('filter');
        if (!in_array($activeConversationFilter, ['all', 'unread', 'open', 'closed'], true)) {
            $activeConversationFilter = ($statusFilter ?? null) === 'open'
                ? 'open'
                : ((($statusFilter ?? null) === 'resolved') ? 'closed' : 'all');
        }
    @endphp
    <div id="whats-chat-root"
        data-active-conversation-id="{{ isset($activeConversation) && $activeConversation ? $activeConversation->id : '' }}"
        data-initial-messages-has-more="{{ !empty($messagesHasMore) ? '1' : '0' }}"
        data-initial-messages-before-id="{{ $messagesNextBeforeId ?? '' }}"
        data-selected-account-id="{{ isset($selectedAccount) && $selectedAccount ? $selectedAccount->id : '' }}"
        data-current-status-filter="{{ $statusFilter ?? '' }}" data-current-tag-filter="{{ $tagFilterId ?? '' }}"
        data-current-assignee-filter="{{ $assigneeFilter }}"
        data-locale="{{ str_replace('_', '-', app()->getLocale()) }}"
        data-chat-index-url="{{ route('crm.whatsapp_chat', [], false) }}"
        data-conversations-url="{{ route('crm.whatsapp_chat.conversations', [], false) }}"
        data-assignment-url-template="{{ route('crm.whatsapp_chat.assignment.update', ['conversationId' => '__ID__'], false) }}"
        data-assignment-events-url-template="{{ route('crm.whatsapp_chat.assignments', ['conversationId' => '__ID__'], false) }}"
        data-window-messages="{{ json_encode(__('whatsapp_window')) }}"
        data-templates-url-template="{{ route('crm.whatsapp_chat.templates.index', ['conversationId' => '__ID__'], false) }}"
        data-messages-url-template="{{ route('crm.whatsapp_chat.messages', ['conversationId' => '__ID__'], false) }}"
        data-suggest-reply-url-template="{{ route('crm.whatsapp_chat.suggestReply', ['conversationId' => '__ID__'], false) }}"
        data-message-search-url-template="{{ route('crm.whatsapp_chat.messages.search', ['conversationId' => '__ID__'], false) }}"
        data-csrf-token="{{ csrf_token() }}"
        data-save-contact-url-template="{{ route('crm.whatsapp_chat.contact.store', ['conversationId' => '__ID__'], false) }}"
        data-meta-url-template="{{ route('crm.whatsapp_chat.meta', ['conversationId' => '__ID__'], false) }}"
        data-tags-url="{{ route('crm.whatsapp_chat.tags.index', [], false) }}"
        data-tags-store-url="{{ route('crm.whatsapp_chat.tags.store', [], false) }}"
        data-set-tags-url-template="{{ route('crm.whatsapp_chat.tags.set', ['conversationId' => '__ID__'], false) }}"
        data-add-note-url-template="{{ route('crm.whatsapp_chat.notes.store', ['conversationId' => '__ID__'], false) }}"
        data-resolve-url-template="{{ route('crm.whatsapp_chat.resolve', ['conversationId' => '__ID__'], false) }}"
        data-contact-notes-index-url-template="{{ route('crm.whatsapp_contacts.notes.index', ['id' => '__ID__'], false) }}"
        data-contact-notes-update-url-template="{{ route('crm.whatsapp_contacts.notes.update', ['id' => '__ID__', 'noteId' => '__NID__'], false) }}"
        data-contact-notes-destroy-url-template="{{ route('crm.whatsapp_contacts.notes.destroy', ['id' => '__ID__', 'noteId' => '__NID__'], false) }}"
        data-active-contact-id="{{ isset($activeContact) && $activeContact ? $activeContact->id : '' }}"
        data-active-contact-name="{{ isset($activeName) && $activeName ? $activeName : '' }}"
        data-active-contact-avatar="{{ isset($activeContact) && $activeContact && $activeContact->profile_pic ? $activeContact->profile_pic : '' }}"
        data-crm-user-avatar="{{ $crmUser?->image ? $crmUserAvatar : '' }}"
        data-crm-user-name="{{ $crmUserName }}" data-crm-user-initial="{{ $crmUserInitial }}"
        data-send-message-url="{{ route('crm.whatsapp_chat.store', [], false) }}"
        data-quick-replies-url="{{ route('crm.whatsapp_chat.quickReplies', [], false) }}"
        data-offers-url="{{ route('crm.crm_offers.index', [], false) }}"
        data-media-url="{{ route('crm.whatsapp_chat.media', [], false) }}"
        data-message-media-url-template="{{ route('crm.whatsapp_chat.messageMedia', ['messageId' => '__ID__'], false) }}"
        data-delete-message-url-template="{{ route('crm.whatsapp_chat.messages.delete', ['messageId' => '__ID__'], false) }}"
        data-t-contacts-api-unavailable="{{ __('whatsapp_contacts_api_unavailable') }}"
        data-t-load-contacts-error="{{ __('whatsapp_load_contacts_error') }}"
        data-t-no-tags-available="{{ __('whatsapp_no_tags_available') }}"
        data-t-tags-api-unavailable="{{ __('whatsapp_tags_api_unavailable') }}"
        data-t-load-tags-error="{{ __('whatsapp_load_tags_error') }}" data-t-no-notes="{{ __('whatsapp_no_notes') }}"
        data-t-system="{{ __('whatsapp_system') }}" data-t-open="{{ __('whatsapp_open') }}"
        data-t-resolved="{{ __('whatsapp_resolved') }}"
        data-t-snoozed="{{ __('whatsapp_snoozed') }}"
        data-t-unassigned="{{ __('whatsapp_unassigned') }}" data-t-loading="{{ __('whatsapp_loading') }}"
        data-t-assignment-failed="{{ __('whatsapp_assignment_failed') }}"
        data-t-assignment-assignee="{{ __('whatsapp_assignment_assignee') }}"
        data-t-no-results="{{ __('whatsapp_no_results') }}"
        data-t-search-hint="{{ __('whatsapp_search_hint') }}"
        data-t-search-no-results="{{ __('whatsapp_search_no_results') }}"
        data-t-search-loading="{{ __('whatsapp_search_loading') }}"
        data-t-message-not-visible="{{ __('whatsapp_search_message_not_visible') }}"
        data-t-settings-notes-empty="{{ __('whatsapp_notes_empty') }}"
        data-can-update-tags="1">
        <div class="wb-account-tabs {{ $allowedAccountsCount <= 1 ? 'is-single' : '' }}" style="--wb-accounts-columns: {{ $accountTabsColumns }};">
            <div class="wb-account-tabs-head">
                <div class="wb-account-tabs-title">
                    <span class="wb-wa-badge">
                        <i class="fab fa-whatsapp"></i>
                    </span>
                    <span>{{ __('whatsapp_accounts_title') }}</span>
                </div>
                <div class="wb-account-tabs-sub">{{ __('whatsapp_accounts_subtitle') }}</div>
            </div>
            <button class="wb-account-mobile-toggle" type="button" id="wb-account-mobile-toggle" aria-expanded="false"
                aria-controls="wb-account-tabs-list">
                <span>{{ $selectedAccountName }}</span>
                <i class="fal fa-angle-down"></i>
            </button>
            <div class="wb-account-tabs-list" id="wb-account-tabs-list">
                @forelse($allowedAccounts as $account)
                    @php
                        $accountName = $account->name ?: (__('whatsapp_account') . ' #' . $account->id);
                        $accountAvatar = mb_strtoupper(mb_substr($accountName, 0, 2));
                    @endphp
                    <a class="wb-acc-item {{ isset($selectedAccount) && $selectedAccount && $selectedAccount->id === $account->id ? 'is-active' : '' }}"
                        href="{{ route('crm.whatsapp_chat', array_filter(['account_id' => $account->id, 'filter' => request()->query('filter'), 'status' => $statusFilter ?? null, 'assigned_to' => $assigneeFilter ?: null], fn($value) => $value !== null && $value !== '')) }}"
                        title="{{ $accountName }}">
                        <span class="wb-acc-avatar">{{ $accountAvatar }}</span>
                        <span class="wb-acc-body">
                            <span class="wb-acc-name">{{ $accountName }}</span>
                            <span class="wb-acc-sub">{{ $account->phone_number_id ?: __('whatsapp_no_phone_number_id') }}</span>
                            <span class="wb-acc-state">
                                <span class="wb-acc-status {{ $account->is_active ? 'is-online' : '' }}"></span>
                                {{ $account->is_active ? __('active') : __('inactive') }}
                            </span>
                        </span>
                    </a>
                @empty
                    <div class="wb-empty" style="padding:10px 4px;font-size:12px;">{{ __('whatsapp_no_allowed_accounts') }}</div>
                @endforelse
            </div>
        </div>

        <div class="wb-inbox">
            <div class="wb-sidebar">
                <div class="wb-sidebar-header">
                    <div class="wb-profile">
                        <img src="{{ $crmUserAvatar }}" alt="{{ $crmUserName }}" class="wb-profile-avatar-img">
                        <div class="wb-profile-meta">
                            <div class="wb-profile-name">{{ $crmUserName }}</div>
                            <div class="wb-profile-mail">{{ $crmUserEmail }}</div>
                        </div>
                    </div>
                    <div class="wb-header-actions">
                        <button class="wb-icon-btn" type="button" id="wb-new-message-btn"
                            title="{{ app()->getLocale() === 'ar' ? 'رسالة جديدة' : 'New Message' }}">
                            <i class="fal fa-comment-plus"></i>
                        </button>
                    </div>
                    <button class="wb-icon-btn wb-sidebar-close" type="button" id="wb-sidebar-close"
                        title="{{ __('close') }}">
                        <i class="fal fa-times"></i>
                    </button>
                </div>

                <div class="wb-sidebar-tools">
                    <a class="wb-sidebar-tool" href="{{ route('crm.whatsapp_contacts') }}">
                        <i class="fal fa-address-book"></i>
                        <span>{{ __('whatsapp_contacts') }}</span>
                    </a>
                    <button class="wb-sidebar-tool" type="button" id="wb-new-message-mobile-btn"
                        aria-label="{{ app()->getLocale() === 'ar' ? 'محادثة جديدة' : 'New conversation' }}"
                        title="{{ app()->getLocale() === 'ar' ? 'محادثة جديدة' : 'New conversation' }}">
                        <i class="fal fa-comment-plus" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="wb-search">
                    <div class="wb-search-box">
                        <i class="fal fa-search"></i>
                        <input type="text" class="wb-search-input" id="wb-chat-search" placeholder="{{ __('whatsapp_search_conversations') }}">
                    </div>
                </div>

                <div class="wb-conversation-tabs" id="wb-conversation-tabs" role="group"
                    aria-label="{{ __('whatsapp_filter_conversations') }}">
                    <button class="wb-conversation-tab {{ $activeConversationFilter === 'all' ? 'is-active' : '' }}"
                        type="button"
                        aria-pressed="{{ $activeConversationFilter === 'all' ? 'true' : 'false' }}"
                        data-conversation-filter="all">
                        <i class="fal fa-comments"></i>
                        <span>{{ __('whatsapp_all') }}</span>
                    </button>
                    <button class="wb-conversation-tab {{ $activeConversationFilter === 'unread' ? 'is-active' : '' }}"
                        type="button"
                        aria-pressed="{{ $activeConversationFilter === 'unread' ? 'true' : 'false' }}"
                        data-conversation-filter="unread">
                        <i class="fal fa-envelope"></i>
                        <span>{{ __('whatsapp_filter_unread') }}</span>
                    </button>
                    <button class="wb-conversation-tab {{ $activeConversationFilter === 'open' ? 'is-active' : '' }}"
                        type="button"
                        aria-pressed="{{ $activeConversationFilter === 'open' ? 'true' : 'false' }}"
                        data-conversation-filter="open">
                        <i class="fal fa-circle"></i>
                        <span>{{ __('whatsapp_filter_open') }}</span>
                    </button>
                    <button class="wb-conversation-tab {{ $activeConversationFilter === 'closed' ? 'is-active' : '' }}"
                        type="button"
                        aria-pressed="{{ $activeConversationFilter === 'closed' ? 'true' : 'false' }}"
                        data-conversation-filter="closed">
                        <i class="fal fa-check-circle"></i>
                        <span>{{ __('whatsapp_filter_closed') }}</span>
                    </button>
                    @if($chatTags->isNotEmpty())
                        @foreach($chatTags as $chatTag)
                            @php
                                $isChatTagActive = (string) $tagFilterId === (string) $chatTag->id;
                            @endphp
                            <button class="wb-conversation-tab wb-contact-tag-tab wb-chat-tag-tab {{ $isChatTagActive ? 'is-active' : '' }}"
                                type="button"
                                aria-pressed="{{ $isChatTagActive ? 'true' : 'false' }}"
                                data-tag-filter="{{ $chatTag->id }}"
                                title="{{ $chatTag->name }}">
                                <i class="fal fa-tag" aria-hidden="true" @if($chatTag->color) style="color: {{ $chatTag->color }}" @endif></i>
                                <span>{{ $chatTag->name }}</span>
                            </button>
                        @endforeach
                    @endif
                </div>

                <div class="wb-assignee-filter">
                    <label for="wb-assignee-filter">{{ __('whatsapp_filter_assignee') }}</label>
                    <select id="wb-assignee-filter" aria-label="{{ __('whatsapp_filter_assignee') }}">
                        <option value="" @selected($assigneeFilter === '')>{{ __('whatsapp_filter_all_assignees') }}</option>
                        <option value="unassigned" @selected($assigneeFilter === 'unassigned')>{{ __('whatsapp_assignment_unassigned') }}</option>
                        @foreach($assignableUsers as $assignableUser)
                            <option value="{{ $assignableUser->id }}" @selected((string) $assigneeFilter === (string) $assignableUser->id)>{{ $assignableUser->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="wb-conv-list">
                    @php
                        $selectedId = isset($activeConversation) && $activeConversation ? $activeConversation->id : null;
                    @endphp
                    @if(isset($conversations) && $conversations->count() > 0)
                        @foreach($conversations as $conv)
                            @php
                                $name = $conv->display_name ?: $conv->wa_id;
                                $initial = mb_substr($name, 0, 1);
                                $lastMessage = $conv->lastMessage;
                                $lastBody = $lastMessage ? (string) $lastMessage->body : '';
                                $lastType = $lastMessage && $lastMessage->type ? strtolower(trim((string) $lastMessage->type)) : 'text';
                                $preview = $lastType !== 'text'
                                    ? match ($lastType) {
                                        'image'    => __('whatsapp_image'),
                                        'video'    => __('whatsapp_video'),
                                        'audio'    => __('whatsapp_voice'),
                                        'document' => ($lastBody ?: __('whatsapp_file')),
                                        'sticker'  => __('whatsapp_sticker'),
                                        default    => ($lastBody ?: __('whatsapp_message')),
                                    }
                                    : ($lastBody ?: '');
                            @endphp
                            <a href="{{ route('crm.whatsapp_chat', array_filter(['account_id' => $selectedAccount ? $selectedAccount->id : null, 'conversation_id' => $conv->id, 'filter' => request()->query('filter'), 'status' => $statusFilter ?? null, 'assigned_to' => $assigneeFilter ?: null], fn($value) => $value !== null && $value !== '')) }}"
                                class="wb-conv-item {{ $selectedId === $conv->id ? 'is-active' : '' }}"
                                data-conversation-id="{{ $conv->id }}" data-wa-id="{{ $conv->wa_id }}"
                                data-display-name="{{ $conv->display_name }}" data-profile-pic="{{ $conv->profile_pic }}">
                                @if(!empty($conv->profile_pic))
                                    <div class="wb-avatar">
                                        <img src="{{ $conv->profile_pic }}" alt="avatar">
                                        <span class="wb-avatar-dot"></span>
                                    </div>
                                @else
                                    <div class="wb-avatar">{{ $initial }}<span class="wb-avatar-dot"></span></div>
                                @endif
                                <div class="wb-conv-main">
                                    <div class="wb-conv-top">
                                        <div class="wb-conv-name">{{ $name }}</div>
                                        <div class="wb-conv-time">
                                            {{ $conv->last_message_at ? $conv->last_message_at->locale(app()->getLocale())->isoFormat('hh:mm A') : '' }}
                                        </div>
                                    </div>
                                    <div class="wb-conv-preview">
                                        <div class="wb-conv-snippet">{{ $preview }}</div>
                                        @if(($conv->unread_count ?? 0) > 0)
                                            <div class="wb-unread">{{ $conv->unread_count }}</div>
                                        @endif
                                    </div>
                                    <div class="wb-conv-assignee">{{ __('whatsapp_assignment_assignee') }}: {{ $conv->assignedTo?->name ?? __('whatsapp_assignment_unassigned') }}</div>
                                </div>
                            </a>
                        @endforeach
                    @else
                        <div class="wb-empty">{{ __('whatsapp_no_conversations_yet') }}</div>
                    @endif
                </div>
            </div>

            <button class="wb-sidebar-backdrop" type="button" id="wb-sidebar-backdrop"
                aria-label="{{ __('close') }}"></button>

            <div class="wb-chat {{ isset($activeConversation) && $activeConversation ? '' : 'is-empty' }}">
                <div class="wb-chat-header">
                    <div class="wb-chat-head-left">
                        <button class="wb-icon-btn wb-mobile-back" type="button" id="wb-mobile-back"
                            title="{{ __('whatsapp_back_to_conversations') }}">
                            <i class="fa-solid fa-bars"></i>
                        </button>
                        @php
                            $activeName = null;
                            if (isset($activeConversation) && $activeConversation) {
                                $activeName = $activeConversation->display_name ?: ($activeContact && $activeContact->name ? $activeContact->name : $activeConversation->wa_id);
                            }
                            $activeInitial = $activeName ? mb_substr($activeName, 0, 1) : '';
                        @endphp

                        @if(isset($activeContact) && $activeContact && $activeContact->profile_pic)
                            <div class="wb-avatar">
                                <img src="{{ $activeContact->profile_pic }}" alt="avatar">
                            </div>
                        @else
                            <div class="wb-avatar">{{ $activeInitial }}</div>
                        @endif

                        <div class="wb-contact-meta">
                            <div class="wb-contact-name">
                                @if(isset($activeConversation) && $activeConversation)
                                    {{ $activeName }}
                                @else
                                    {{ __('whatsapp_select_conversation') }}
                                @endif
                            </div>
                            <div class="wb-window-summary" id="wb-window-bar" aria-label="{{ __('whatsapp_window.title') }}">
                                <span id="wb-window-status" role="status">{{ __('whatsapp_window.loading') }}</span>
                                <span id="wb-window-timer" role="timer" aria-live="off" dir="ltr"></span>
                            </div>
                            @if(isset($activeConversation) && $activeConversation)
                                <div class="wb-contact-status"><span class="wb-online-dot"></span>{{ __('whatsapp_online') }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="wb-header-actions">
                        @if(isset($selectedAccount) && $selectedAccount)
                            <span class="wb-pill">
                                <i class="fal fa-id-badge"></i>
                                {{ $selectedAccountName }}
                            </span>
                        @endif
                        <button class="wb-icon-btn" type="button" id="wb-message-search-btn" title="{{ __('search') }}" {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                            <i class="fal fa-search"></i>
                        </button>
                        <button class="wb-icon-btn wb-chat-resize-btn" type="button" id="wb-chat-resize-btn"
                            title="{{ __('whatsapp_expand_chat') }}"
                            aria-label="{{ __('whatsapp_expand_chat') }}"
                            aria-pressed="false">
                            <i class="fal fa-expand"></i>
                            <i class="fal fa-compress"></i>
                        </button>
                    </div>
                </div>

                <div class="wb-quick-actions">
                    <label class="wb-assignment-control" for="wb-assignee-select">
                        <i class="fal fa-user-check" aria-hidden="true"></i>
                        <span>{{ __('whatsapp_assignment_assignee') }}</span>
                        <select id="wb-assignee-select" class="wb-assignment-select" aria-label="{{ __('whatsapp_assignment_assignee') }}" {{ $activeConversation ? '' : 'disabled' }}>
                            <option value="" @selected(!$activeConversation || !$activeConversation->assigned_crm_user_id)>{{ __('whatsapp_assignment_unassigned') }}</option>
                            @foreach($assignableUsers as $assignableUser)
                                <option value="{{ $assignableUser->id }}" @selected($activeConversation && (int) $activeConversation->assigned_crm_user_id === (int) $assignableUser->id)>{{ $assignableUser->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if (auth('crm')->user()->canAccess('whatsapp_contacts'))
                        <button class="wb-qa-btn" type="button" id="wb-save-contact-btn" hidden {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                            <i class="fal fa-user-plus" aria-hidden="true"></i>
                            <span>{{ __('whatsapp_window.contact_save') }}</span>
                        </button>
                    @endif
                    <button class="wb-qa-btn" type="button" id="wb-tag-btn"><i class="fal fa-tag"></i>
                        {{ __('whatsapp_tag') }}</button>
                    <button class="wb-qa-btn" type="button" id="wb-note-btn"><i class="fal fa-circle-info" aria-hidden="true"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'الملاحظات' : 'Notes' }}</span>
                        <span class="wb-note-count" id="wb-note-count" style="display:none;">0</span></button>
                    <button class="wb-qa-btn" type="button" id="wb-resolve-btn"><i class="fal fa-check-circle"></i>
                        {{ __('whatsapp_resolve') }}</button>
                    @if($snoozeUiEnabled)
                        <button class="wb-qa-btn" type="button" disabled><i class="fal fa-clock"></i>
                            {{ __('whatsapp_snooze') }}</button>
                    @endif
                    @php
                        $initConvStatus = (isset($activeConversation) && $activeConversation) ? ($activeConversation->status ?? 'open') : null;
                        $initStatusResolved = $initConvStatus === 'resolved';
                        $initStatusSnoozed = $initConvStatus === 'snoozed';
                    @endphp
                    <div class="wb-pills" style="margin-inline-start:auto;">
                        @if($initConvStatus !== null)
                            <span class="wb-pill {{ $initStatusResolved ? 'is-resolved' : 'is-open' }}" id="wb-status-pill"
                                style="display:inline-flex;">
                                <i
                                    class="fa {{ $initStatusResolved ? 'fa-check-circle' : ($initStatusSnoozed ? 'fa-clock' : 'fa-circle') }}"></i>
                                {{ $initStatusResolved ? __('whatsapp_resolved') : ($initStatusSnoozed ? __('whatsapp_snoozed') : __('whatsapp_open')) }}
                            </span>
                        @else
                            <span class="wb-pill" id="wb-status-pill" style="display:none;"></span>
                        @endif
                        <span id="wb-tags-pills" style="display:none;"></span>
                    </div>
                </div>

                <button class="wb-contact-notes-banner" type="button" id="wb-contact-notes-banner">
                    <i class="fal fa-sticky-note"></i>
                    <span class="wb-contact-notes-banner-text" id="wb-contact-notes-banner-text"></span>
                    <span class="wb-contact-notes-banner-count" id="wb-contact-notes-banner-count" style="display:none;"></span>
                </button>

                <div class="wb-messages">
                    @if(isset($activeConversation) && $activeConversation)
                        @foreach($assignmentEvents as $assignmentEvent)
                            <div class="wb-assignment-event" data-assignment-event-id="{{ $assignmentEvent['id'] }}">
                                <span>{{ $assignmentEvent['message'] }}</span>
                                <time>{{ \Illuminate\Support\Carbon::parse($assignmentEvent['created_at'])->locale(app()->getLocale())->isoFormat('lll') }}</time>
                            </div>
                        @endforeach
                        @if(isset($messages) && $messages->count() > 0)
                            @foreach($messages as $msg)
                                @php
                                    $isOut = $msg->direction === 'out';
                                    $time = $msg->wa_timestamp
                                        ? $msg->wa_timestamp->locale(app()->getLocale())->isoFormat('hh:mm A')
                                        : ($msg->created_at ? $msg->created_at->locale(app()->getLocale())->isoFormat('hh:mm A') : '');
                                    $recordedSender = $msg->sender ?: $msg->crmUser;
                                    $messageSender = $isOut
                                        ? ($recordedSender?->name ?: $crmUserName)
                                        : (isset($activeName) && $activeName ? $activeName : (isset($activeContact) && $activeContact ? ($activeContact->name ?: $activeContact->wa_id) : ''));
                                    $messageSenderInitial = mb_substr((string) $messageSender, 0, 1);
                                    $messageAvatar = $isOut ? ($recordedSender?->image ? $recordedSender->image_url : null) : ($activeContact && $activeContact->profile_pic ? $activeContact->profile_pic : null);
                                    $messageType = (string) $msg->type;
                                    $mediaLabel = match ($messageType) {
                                        'image' => __('whatsapp_image'),
                                        'video' => __('whatsapp_video'),
                                        'audio' => null,
                                        'document' => null,
                                        'sticker' => __('whatsapp_sticker'),
                                        default => null,
                                    };
                                    $rawFilename = trim((string) (data_get($msg->raw, 'document.filename') ?: data_get($msg->raw, 'uploaded_media_name') ?: ''));
                                    $docFilename = $rawFilename !== '' ? $rawFilename : trim((string) ($msg->body ?? ''));
                                    if ($docFilename === '') {
                                        $docFilename = __('whatsapp_file');
                                    }
                                    $docExt = strtoupper((string) pathinfo($docFilename, PATHINFO_EXTENSION));
                                    if ($docExt === '') {
                                        $docExt = 'FILE';
                                    }
                                    $docExt = mb_substr($docExt, 0, 8);
                                    $docMime = (string) (data_get($msg->raw, 'document.mime_type') ?: data_get($msg->raw, 'uploaded_media_mime') ?: '');
                                    $docCaptionCandidate = trim((string) ($msg->body ?? ''));
                                    $docCaption = ($messageType === 'document' && $rawFilename !== '' && $docCaptionCandidate !== '' && $docCaptionCandidate !== $rawFilename)
                                        ? $docCaptionCandidate
                                        : null;
                                    $messageBody = $messageType === 'document' ? $docCaption : $msg->body;
                                    if (
                                        $mediaLabel
                                        && $messageType !== 'document'
                                        && preg_match('/^[^\\\\\\/]+\\.[A-Za-z0-9]{2,8}$/', trim((string) $messageBody))
                                    ) {
                                        $messageBody = null;
                                    }
                                    $voicePlaceholder = app()->getLocale() === 'ar' ? 'رسالة صوتية' : 'Voice message';
                                    $voicePlayerTitle = trim($voicePlaceholder . ($activeName ? ' - ' . $activeName : ''));
                                    $mediaContentUrl = $messageType !== 'text'
                                        ? route('crm.whatsapp_chat.messageMedia', ['messageId' => $msg->id], false)
                                        : null;
                                    $docDownloadUrl = ($messageType === 'document' && $mediaContentUrl) ? ($mediaContentUrl . '?download=1') : null;
                                @endphp
                                <div class="wb-msg {{ $isOut ? 'wb-msg--out' : 'wb-msg--in' }}" data-message-id="{{ $msg->id }}">
                                    <div class="wb-msg-avatar">
                                        @if($messageAvatar)
                                            <img src="{{ $messageAvatar }}" alt="avatar">
                                        @else
                                            {{ $isOut ? $crmUserInitial : $messageSenderInitial }}
                                        @endif
                                    </div>
                                    <div class="wb-msg-body">
                                        <div class="wb-msg-head">
                                            <span class="wb-msg-sender">{{ $messageSender }}</span>
                                            <span class="wb-msg-time">{{ $time }}</span>
                                            @if($msg->wamid && !$msg->deleted_at)
                                                <button type="button" class="wb-message-reply" data-action="reply"
                                                    data-message-id="{{ $msg->id }}" data-wamid="{{ $msg->wamid }}"
                                                    data-message-type="{{ $messageType }}" data-message-body="{{ $msg->body }}"
                                                    data-direction="{{ $msg->direction }}"
                                                    title="{{ app()->getLocale() === 'ar' ? 'رد على الرسالة' : 'Reply to message' }}"
                                                    aria-label="{{ app()->getLocale() === 'ar' ? 'رد على الرسالة' : 'Reply to message' }}">
                                                    <i class="fal fa-reply" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                        </div>
                                    <div class="wb-bubble">
                                        @if($mediaLabel)
                                            <div class="wb-media-label">{{ $mediaLabel }}</div>
                                        @endif
                                        @if($messageType === 'image' && $mediaContentUrl)
                                            <button type="button" class="wb-image-trigger" data-action="view-image" aria-label="{{ app()->getLocale() === 'ar' ? 'فتح الصورة' : 'Open image' }}">
                                                <img class="wb-media-img" src="{{ $mediaContentUrl }}" loading="lazy" alt="{{ app()->getLocale() === 'ar' ? 'صورة المحادثة' : 'Chat image' }}">
                                            </button>
                                        @endif
                                        @if($messageType === 'video' && $mediaContentUrl)
                                            @php($hasVideoFile = (bool) data_get($msg->raw, 'local_public_path') || !data_get($msg->raw, 'seeded'))
                                            @if($hasVideoFile)
                                                <video class="wb-media-video" controls preload="metadata" playsinline>
                                                    <source src="{{ $mediaContentUrl }}">
                                                </video>
                                            @else
                                                <div class="wb-video-placeholder">
                                                    <i class="fal fa-film"></i>
                                                    <span>{{ app()->getLocale() === 'ar' ? 'فيديو' : 'Video' }}</span>
                                                </div>
                                            @endif
                                        @endif
                                        @if($messageType === 'audio' && $mediaContentUrl)
                                            <div class="wb-audio-row">
                                                <button class="wb-audio-message-btn" type="button" data-action="play-audio"
                                                    data-message-id="{{ $msg->id }}" data-audio-src="{{ $mediaContentUrl }}"
                                                    data-audio-title="{{ $voicePlayerTitle }}">
                                                    <i class="fal fa-play"></i>
                                                    <span>{{ $voicePlaceholder }}</span>
                                                </button>
                                                <a class="wb-audio-dl-btn" href="{{ $mediaContentUrl }}?download=1" download
                                                    title="{{ app()->getLocale() === 'ar' ? 'تحميل' : 'Download' }}">
                                                    <i class="fal fa-download"></i>
                                                </a>
                                            </div>
                                        @endif
                                        @if($messageType === 'document')
                                            <div class="wb-doc">
                                                <div class="wb-doc-icon">{{ $docExt }}</div>
                                                <div class="wb-doc-info">
                                                    @if($docDownloadUrl)
                                                        <a class="wb-doc-name" href="{{ $docDownloadUrl }}" target="_blank"
                                                            rel="noopener">{{ $docFilename }}</a>
                                                    @else
                                                        <div class="wb-doc-name">{{ $docFilename }}</div>
                                                    @endif
                                                    <div class="wb-doc-meta">{{ $docMime !== '' ? $docMime : $docExt }}</div>
                                                </div>
                                                @if($docDownloadUrl)
                                                    <a class="wb-doc-action" href="{{ $docDownloadUrl }}" target="_blank" rel="noopener"
                                                        title="{{ app()->getLocale() === 'ar' ? 'تحميل' : 'Download' }}">
                                                        <i class="fal fa-download"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                        @if($messageType === 'text' || ($messageBody !== null && trim((string) $messageBody) !== '') || $messageType === 'audio')
                                                <div class="wb-text">
                                                    {{ $messageType === 'text'
                                            ? $msg->body
                                            : ($messageType === 'audio' && ($messageBody === null || trim((string) $messageBody) === '') ? $voicePlaceholder : $messageBody) }}
                                                </div>
                                        @endif
                                        <div class="wb-meta">
                                            <span>{{ $time }}</span>
                                            @if($isOut)
                                                @include('crm.whatsapp._message-status', [
                                                    'status' => $msg->message_status,
                                                    'contactAvatar' => $activeContact?->profile_pic,
                                                    'contactInitial' => $activeInitial,
                                                ])
                                            @endif
                                        </div>
                                    </div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="wb-empty">{{ __('whatsapp_no_messages') }}</div>
                        @endif
                    @else
                        <div class="wb-empty-state" role="status" aria-live="polite">
                            <div class="wb-empty-state__art" aria-hidden="true">
                                <div class="wb-empty-state__halo">
                                    <div class="wb-empty-state__icon"><i class="fab fa-whatsapp"></i></div>
                                </div>
                                <div class="wb-empty-state__message wb-empty-state__message--left"><span></span><span></span><span></span></div>
                                <div class="wb-empty-state__message wb-empty-state__message--right"><span></span><span></span><span></span></div>
                            </div>
                            <h2 class="wb-empty-state__title">{{ __('whatsapp_inbox') }}</h2>
                            <p class="wb-empty-state__hint">{{ __('whatsapp_choose_conversation') }}</p>
                        </div>
                    @endif
                </div>

                <div class="wb-composer">
                    <div class="px-3 py-2" id="wb-template-opening" hidden>
                        <button type="button" class="btn btn-sm btn-outline-warning w-100" id="wb-template-open"
                            aria-expanded="false" aria-controls="wb-template-panel">{{ __('whatsapp_window.templates') }}</button>
                    </div>
                    <section id="wb-template-panel" class="p-3 border-bottom" hidden aria-labelledby="wb-template-heading" style="max-height:340px;overflow:auto;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 id="wb-template-heading" class="h6">{{ __('whatsapp_window.choose') }}</h3>
                            <button type="button" id="wb-template-close" class="btn btn-sm btn-light">{{ __('whatsapp_window.close') }}</button>
                        </div>
                        <p id="wb-template-notice" class="small mb-2">{{ __('whatsapp_window.notice') }}
                            <a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing" target="_blank" rel="noopener noreferrer">{{ __('whatsapp_window.pricing') }}</a>
                        </p>
                        <div class="d-flex gap-2 flex-wrap mb-2">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('crm.whatsapp_chat.templates.manage') }}">{{ __('whatsapp_window.manage_title') }}</a>
                            <button type="button" id="wb-template-refresh" class="btn btn-sm btn-outline-secondary">{{ __('whatsapp_window.refresh') }}</button>
                        </div>
                        <form id="wb-template-form">
                            <label for="wb-template-select" class="form-label">{{ __('whatsapp_window.choose') }}</label>
                            <select id="wb-template-select" class="form-select" required aria-describedby="wb-template-notice wb-template-result"></select>
                            <p id="wb-template-preview" class="small mt-2" style="white-space:pre-wrap;"></p>
                            <div id="wb-template-fields"></div>
                            <label class="d-flex gap-2 my-2"><input type="checkbox" id="wb-template-confirm" required> <span>{{ __('whatsapp_window.confirm') }}</span></label>
                            <button type="submit" id="wb-template-send" class="btn btn-warning" disabled>{{ __('whatsapp_window.send') }}</button>
                        </form>
                        <p id="wb-template-result" role="status" class="small mt-2 mb-0"></p>
                    </section>
                    <form class="wb-composer-form" hidden method="post" action="{{ route('crm.whatsapp_chat.store') }}">
                        @csrf
                        <input type="hidden" name="account_id"
                            value="{{ isset($selectedAccount) && $selectedAccount ? $selectedAccount->id : '' }}">
                        <input type="hidden" name="to"
                            value="{{ isset($activeConversation) && $activeConversation ? $activeConversation->wa_id : '' }}">
                        <input type="hidden" name="reply_to_wamid" value="">
                        <div class="wb-reply-bar" id="wb-reply-bar" style="display:none;">
                            <div class="wb-reply-side"></div>
                            <div class="wb-reply-content">
                                <div class="wb-reply-title" id="wb-reply-title"></div>
                                <div class="wb-reply-snippet" id="wb-reply-snippet"></div>
                            </div>
                            <button class="wb-reply-close" type="button" id="wb-reply-close" title="{{ __('close') }}">
                                <i class="fal fa-times"></i>
                            </button>
                        </div>
                        <div class="wb-offer-bar" id="wb-offer-bar" style="display:none;">
                            <img class="wb-offer-bar-img" id="wb-offer-bar-img" src="" alt="" width="44" height="44">
                            <div class="wb-offer-bar-info">
                                <div class="wb-offer-bar-name" id="wb-offer-bar-name"></div>
                                <div class="wb-offer-bar-date" id="wb-offer-bar-date"></div>
                            </div>
                            <div class="wb-offer-bar-hint" id="wb-offer-bar-hint"></div>
                            <button class="wb-reply-close" type="button" id="wb-offer-clear" title="{{ __('close') }}">
                                <i class="fal fa-times"></i>
                            </button>
                        </div>
                        <div class="wb-composer-inner">
                            <button class="wb-icon-btn" type="button" id="wb-composer-tools-btn"
                                title="{{ __('whatsapp_add_attachment') }}" aria-expanded="false"
                                aria-controls="wb-composer-tools-menu" {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                                <i class="fal fa-paperclip"></i>
                            </button>
                            <button class="wb-icon-btn wb-emoji-btn" type="button" id="wb-emoji-btn"
                                title="{{ __('whatsapp_emoji') }}" aria-label="{{ __('whatsapp_emoji') }}"
                                aria-expanded="false" aria-controls="wb-emoji-picker"
                                {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                                <i class="fal fa-face-smile"></i>
                            </button>
                            @if($assistantEnabled ?? true)
                            <button class="wb-icon-btn wb-ai-btn" type="button" id="wb-ai-suggest-btn"
                                title="{{ __('whatsapp_ai_suggest_reply') }}" aria-label="{{ __('whatsapp_ai_suggest_reply') }}"
                                {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                                <img src="{{ asset('brand/ai-icon.png') }}" alt="" class="wb-ai-icon">
                            </button>
                            @endif
                            <textarea name="message" rows="1" class="wb-composer-input" id="wb-composer-input"
                                placeholder="{{ __('whatsapp_type_message') }}" autocomplete="off" {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}></textarea>
                            <div class="wb-recording-indicator" id="wb-recording-indicator" style="display:none;">
                                <button class="wb-icon-btn wb-recording-cancel-btn" type="button"
                                    id="wb-recording-cancel-btn"
                                    title="{{ __('whatsapp_cancel_recording') }}">
                                    <i class="fal fa-trash-alt"></i>
                                </button>
                                <div class="wb-recording-status">
                                    <span class="wb-recording-dot"></span>
                                    <span class="wb-recording-timer" id="wb-recording-timer">00:00</span>
                                    <span class="wb-recording-waves">
                                        <span></span><span></span><span></span><span></span><span></span>
                                    </span>
                                    <span
                                        class="wb-recording-text">{{ app()->getLocale() === 'ar' ? 'جاري التسجيل...' : 'Recording...' }}</span>
                                </div>
                            </div>
                            <button class="wb-icon-btn" type="button" id="wb-audio-btn" title="{{ __('whatsapp_voice') }}"
                                {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                                <i class="fal fa-microphone"></i>
                            </button>
                            <button class="wb-send-btn" aria-label="{{ app()->getLocale() === 'ar' ? 'إرسال الرسالة' : 'Send message' }}" type="submit" {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                                <i class="fal fa-paper-plane"></i>
                            </button>
                        </div>
                        <div id="wb-upload-status" role="status" hidden>
                            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                            {{ app()->getLocale() === 'ar' ? 'جارٍ رفع المرفق وإرساله…' : 'Uploading and sending attachment…' }}
                        </div>
                        <div class="wb-composer-error" id="wb-composer-error"></div>
                    </form>
                    <input type="file" id="wb-file-input" style="display:none;">
                    <div class="wb-composer-tools-menu" id="wb-composer-tools-menu" aria-hidden="true">
                        <button class="wb-composer-tool" type="button" id="wb-attach-btn" {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                            <span class="wb-composer-tool-icon is-document"><i class="fal fa-paperclip"></i></span>
                            <span>{{ app()->getLocale() === 'ar' ? 'الصور والملفات' : 'Photos & Files' }}</span>
                        </button>
                        <button class="wb-composer-tool" type="button" id="wb-qr-btn" {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                            <span class="wb-composer-tool-icon is-quick"><i class="fal fa-bolt"></i></span>
                            <span>{{ __('whatsapp_quick_replies') }}</span>
                        </button>
                        <button class="wb-composer-tool" type="button" id="wb-offers-btn" {{ isset($activeConversation) && $activeConversation ? '' : 'disabled' }}>
                            <span class="wb-composer-tool-icon is-offer"><i class="fal fa-gift"></i></span>
                            <span>{{ app()->getLocale() === 'ar' ? 'المنتجات والعروض' : 'Products and offers' }}</span>
                        </button>
                    </div>
                    <div class="wb-emoji-picker" id="wb-emoji-picker" aria-hidden="true">
                        <div class="wb-emoji-picker-grid">
                            @foreach (['😀','😁','😂','🤣','😊','😍','😘','😜','🤔','😎','😢','😭','😡','😱','😴','🙄','🤗','🤝','👍','👎','👏','🙏','💪','👌','✌️','🤞','👋','💯','🔥','✨','🎉','❤️','🧡','💛','💚','💙','💜','🖤','🤍','💔','😇','🤩','😏','😅','😳','🥳','😤','🙂','🤤'] as $emoji)
                                <button class="wb-emoji-option" type="button">{{ $emoji }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="wb-qr-panel" id="wb-qr-panel" style="display:none;">
                        <div class="wb-qr-head">
                            <input type="text" class="wb-qr-search" id="wb-qr-search"
                                placeholder="{{ app()->getLocale() === 'ar' ? 'ابحث في الردود السريعة...' : 'Search quick replies...' }}">
                            <button class="wb-icon-btn" type="button" id="wb-qr-close" title="{{ __('close') }}">
                                <i class="fal fa-times"></i>
                            </button>
                        </div>
                        <div class="wb-qr-list" id="wb-qr-list"></div>
                    </div>
                    <div class="wb-offers-panel" id="wb-offers-panel" style="display:none;" role="dialog"
                        aria-label="{{ app()->getLocale() === 'ar' ? 'المنتجات والعروض' : 'Products and offers' }}">
                        <div class="wb-qr-head wb-offers-head">
                            <span class="wb-offers-sheet-title">{{ app()->getLocale() === 'ar' ? 'المنتجات والعروض' : 'Products and offers' }}</span>
                            <div class="wb-offers-head-tools">
                                <input type="text" class="wb-qr-search wb-offers-search" id="wb-offers-search"
                                    placeholder="{{ app()->getLocale() === 'ar' ? 'ابحث في المنتجات والعروض...' : 'Search products and offers...' }}">
                                <button class="wb-icon-btn" type="button" id="wb-offers-close" title="{{ __('close') }}"
                                    aria-label="{{ __('close') }}">
                                    <i class="fal fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <div class="wb-offers-list" id="wb-offers-list"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="wb-audio-player" id="wb-audio-player" aria-live="polite">
            <div class="wb-audio-player-main">
                <div class="wb-audio-player-title" id="wb-audio-player-title">
                    {{ app()->getLocale() === 'ar' ? 'رسالة صوتية' : 'Voice message' }}</div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <audio id="wb-global-audio" controls preload="metadata" style="flex:1;"></audio>
                    <div class="wb-audio-speed" style="display:flex; gap:4px; flex-shrink:0;">
                        <button type="button" class="wb-audio-speed-btn" data-speed="1" title="{{ app()->getLocale() === 'ar' ? 'سرعة عادية' : 'Normal speed' }}">x1</button>
                        <button type="button" class="wb-audio-speed-btn" data-speed="1.5" title="{{ app()->getLocale() === 'ar' ? 'سرعة 1.5x' : 'Speed 1.5x' }}">x1.5</button>
                        <button type="button" class="wb-audio-speed-btn" data-speed="2" title="{{ app()->getLocale() === 'ar' ? 'سرعة مضاعفة' : 'Speed 2x' }}">x2</button>
                    </div>
                </div>
            </div>
            <button class="wb-audio-player-close" type="button" id="wb-audio-player-close" title="{{ __('close') }}">
                <i class="fal fa-times"></i>
            </button>
        </div>

        <div class="wb-modal" id="wb-tags-modal" aria-hidden="true">
            <div class="wb-modal-backdrop" id="wb-tags-backdrop"></div>
            <div class="wb-modal-card" role="dialog" aria-modal="true">
                <div class="wb-modal-header">
                    <div class="wb-modal-title">{{ __('whatsapp_chat_tags') }}</div>
                    <button class="wb-icon-btn" type="button" id="wb-tags-close" title="{{ __('close') }}">
                        <i class="fal fa-times"></i>
                    </button>
                </div>
                <div class="wb-modal-body">
                    <div class="wb-search-box">
                        <i class="fal fa-search"></i>
                        <input type="text" class="wb-search-input" id="wb-tags-search" placeholder="{{ app()->getLocale() === 'ar' ? 'ابحث في الوسوم...' : 'Search tags...' }}">
                    </div>

                    <div class="wb-contact-list" id="wb-tags-list">
                        <div class="wb-empty">{{ __('whatsapp_loading') }}</div>
                    </div>

                    <div class="wb-form-row" style="margin-top: 12px;">
                        <input type="text" class="wb-input" id="wb-new-tag-name"
                            placeholder="{{ __('whatsapp_new_tag_placeholder') }}">
                        <input type="color" class="wb-input wb-color-picker" id="wb-new-tag-color-picker" value="#6c757d">
                        <input type="text" class="wb-input" id="wb-new-tag-color" placeholder="{{ app()->getLocale() === 'ar' ? 'لون (مثال: #ffcc00)' : 'Color (e.g. #ffcc00)' }}">
                        <button class="wb-secondary" type="button" id="wb-create-tag-btn">{{ app()->getLocale() === 'ar' ? 'إضافة' : 'Add' }}</button>
                    </div>

                    <div class="wb-form-row" style="margin-top: 12px;">
                        <button class="wb-primary" type="button"
                            id="wb-save-tags-btn">{{ app()->getLocale() === 'ar' ? 'حفظ الوسوم' : 'Save tags' }}</button>
                        <button class="wb-secondary" type="button"
                            id="wb-clear-tags-btn">{{ app()->getLocale() === 'ar' ? 'إزالة كل الوسوم' : 'Remove all tags' }}</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="wb-modal" id="wb-notes-modal" aria-hidden="true">
            <div class="wb-modal-backdrop" id="wb-notes-backdrop"></div>
            <div class="wb-modal-card" role="dialog" aria-modal="true">
                <div class="wb-modal-header">
                    <div class="wb-modal-title">{{ app()->getLocale() === 'ar' ? 'ملاحظات المحادثة' : 'Conversation Notes' }}</div>
                    <button class="wb-icon-btn" type="button" id="wb-notes-close" title="{{ __('close') }}">
                        <i class="fal fa-times"></i>
                    </button>
                </div>
                <div class="wb-modal-body">
                    <textarea class="wb-textarea" id="wb-note-body"
                        placeholder="{{ app()->getLocale() === 'ar' ? 'اكتب ملاحظة داخلية (العميل لا يراها)...' : 'Write an internal note (the customer cannot see it)...' }}"></textarea>
                    <div class="wb-form-row" style="margin-top: 10px;">
                        <button class="wb-primary" type="button" id="wb-add-note-btn">{{ app()->getLocale() === 'ar' ? 'حفظ الملاحظة' : 'Save note' }}</button>
                    </div>
                    <div style="margin-top: 12px; font-weight: 800; color: var(--wb-text);">{{ app()->getLocale() === 'ar' ? 'كل الملاحظات' : 'All notes' }}</div>
                    <div class="wb-contact-list" id="wb-notes-list" style="margin-top: 10px;">
                        <div class="wb-empty">{{ app()->getLocale() === 'ar' ? 'لا توجد ملاحظات' : 'No notes yet' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="wb-modal" id="wb-message-search-modal" aria-hidden="true">
            <div class="wb-modal-backdrop" id="wb-message-search-backdrop"></div>
            <div class="wb-modal-card" role="dialog" aria-modal="true">
                <div class="wb-modal-header">
                    <div class="wb-modal-title">
                        {{ app()->getLocale() === 'ar' ? 'البحث داخل المحادثة' : 'Search Conversation' }}</div>
                    <button class="wb-icon-btn" type="button" id="wb-message-search-close" title="{{ __('close') }}">
                        <i class="fal fa-times"></i>
                    </button>
                </div>
                <div class="wb-modal-body">
                    <div class="wb-search-box">
                        <i class="fal fa-search"></i>
                        <input type="text" class="wb-search-input" id="wb-message-search-input"
                            placeholder="{{ app()->getLocale() === 'ar' ? 'ابحث داخل الرسائل...' : 'Search messages...' }}">
                    </div>
                    <div class="wb-search-results" id="wb-message-search-results">
                        <div class="wb-empty">
                            {{ app()->getLocale() === 'ar' ? 'اكتب كلمة للبحث داخل هذه المحادثة' : 'Type to search inside this conversation' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="wb-modal" id="wb-chat-settings-modal" aria-hidden="true">
            <div class="wb-modal-backdrop" id="wb-chat-settings-backdrop"></div>
            <div class="wb-modal-card" role="dialog" aria-modal="true">
                <div class="wb-modal-header">
                    <div class="wb-modal-title">{{ app()->getLocale() === 'ar' ? 'إعدادات الشات' : 'Chat Settings' }}</div>
                    <button class="wb-icon-btn" type="button" id="wb-chat-settings-close" title="{{ __('close') }}">
                        <i class="fal fa-times"></i>
                    </button>
                </div>
                <div class="wb-modal-body">
                    <div class="wb-settings-grid" id="wb-chat-settings-summary">
                        <div class="wb-empty">{{ __('whatsapp_loading') }}</div>
                    </div>
                    <div class="wb-settings-actions">
                        <button class="wb-secondary" type="button"
                            id="wb-settings-tags-btn">{{ __('whatsapp_tag') }}</button>
                        <button class="wb-secondary" type="button"
                            id="wb-settings-notes-btn">{{ __('whatsapp_note') }}</button>
                        <button class="wb-primary" type="button"
                            id="wb-settings-resolve-btn">{{ __('whatsapp_resolve') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="wb-modal" id="wb-new-message-modal" aria-hidden="true">
            <div class="wb-modal-backdrop" id="wb-new-message-backdrop"></div>
            <div class="wb-modal-card" role="dialog" aria-modal="true" style="max-width:380px;">
                <div class="wb-modal-header">
                    <div class="wb-modal-title">{{ app()->getLocale() === 'ar' ? 'رسالة جديدة' : 'New Message' }}</div>
                    <button class="wb-icon-btn" type="button" id="wb-new-message-close" title="{{ __('close') }}">
                        <i class="fal fa-times"></i>
                    </button>
                </div>
                <div class="wb-modal-body">
                    <p style="font-size:13px;color:var(--wb-muted);margin-bottom:12px;">
                        {{ app()->getLocale() === 'ar' ? 'أدخل رقم واتساب مع رمز الدولة لبدء محادثة جديدة.' : 'Enter a WhatsApp number with country code to start a new conversation.' }}
                    </p>
                    <input type="tel" id="wb-new-message-phone" class="wb-input" dir="ltr"
                        placeholder="+966500000000" autocomplete="off" style="margin-bottom:12px;">
                    <div id="wb-new-message-error" style="font-size:12px;color:#dc2626;display:none;margin-bottom:8px;"></div>
                    <button class="wb-primary" type="button" id="wb-new-message-submit" style="width:100%;">
                        {{ app()->getLocale() === 'ar' ? 'بدء المحادثة' : 'Start Conversation' }}
                    </button>
                </div>
            </div>
        </div>

        <div class="wb-contact-meta-panel" id="wb-contact-meta-panel" aria-hidden="true">
            <div class="wb-contact-meta-backdrop" id="wb-contact-meta-backdrop"></div>
            <div class="wb-contact-meta-card" role="dialog" aria-modal="true">
                <div class="wb-contact-meta-header">
                    <div class="wb-contact-meta-title">
                        <i class="fal fa-user"></i>
                        <span>{{ app()->getLocale() === 'ar' ? 'بيانات العميل' : 'Customer info' }}</span>
                    </div>
                    <button class="wb-icon-btn" type="button" id="wb-contact-meta-close" title="{{ __('close') }}">
                        <i class="fal fa-times"></i>
                    </button>
                </div>
                <div class="wb-contact-meta-body">
                    <div class="wb-customer-snapshot" id="wb-contact-meta-snapshot">
                        <div class="wb-empty">{{ __('whatsapp_loading') }}</div>
                    </div>
                    <div class="wb-settings-section-divider"></div>
                    <div class="wb-notes-section">
                        <div class="wb-notes-section-head">
                            <div class="wb-notes-section-title">
                                <i class="fal fa-sticky-note"></i>
                                <span>{{ app()->getLocale() === 'ar' ? 'ملاحظات' : 'Notes' }}</span>
                            </div>
                            <span class="wb-notes-section-count" id="wb-contact-notes-count">0</span>
                        </div>
                        <textarea class="wb-textarea" id="wb-contact-note-body"
                            placeholder="{{ app()->getLocale() === 'ar' ? 'أضف ملاحظة على العميل...' : 'Add a note about this customer...' }}"
                            {{ isset($activeContact) && $activeContact ? '' : 'disabled' }}></textarea>
                        <div class="wb-form-row" style="margin-top: 8px;">
                            <button class="wb-primary" type="button" id="wb-contact-note-save"
                                {{ isset($activeContact) && $activeContact ? '' : 'disabled' }}>
                                {{ app()->getLocale() === 'ar' ? 'حفظ الملاحظة' : 'Save note' }}
                            </button>
                        </div>
                        <div class="wb-contact-notes-list" id="wb-contact-notes-list" style="margin-top: 10px;">
                            <div class="wb-empty">{{ app()->getLocale() === 'ar' ? 'لا توجد ملاحظات' : 'No notes yet' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <dialog id="wb-image-viewer" class="wb-image-viewer" aria-label="{{ app()->getLocale() === 'ar' ? 'معاينة الصورة' : 'Image preview' }}">
            <form method="dialog">
                <button type="submit" class="wb-image-viewer-close" autofocus aria-label="{{ app()->getLocale() === 'ar' ? 'إغلاق الصورة' : 'Close image' }}"><span aria-hidden="true">×</span></button>
            </form>
            <img id="wb-image-viewer-image" alt="">
        </dialog>
        <dialog id="wb-file-confirm" class="wb-file-confirm" aria-labelledby="wb-file-confirm-title">
            <h3 id="wb-file-confirm-title" class="wb-file-confirm-title">{{ app()->getLocale() === 'ar' ? 'إرسال مرفق' : 'Send attachment' }}</h3>
            <img id="wb-file-confirm-image" class="wb-file-confirm-image" alt="" hidden>
            <div id="wb-file-confirm-name" class="wb-file-confirm-name"></div>
            <textarea id="wb-file-confirm-caption" class="wb-file-confirm-caption" rows="2" placeholder="{{ app()->getLocale() === 'ar' ? 'أضف تعليقاً (اختياري)' : 'Add a caption (optional)' }}"></textarea>
            <div class="wb-file-confirm-actions">
                <button type="button" id="wb-file-confirm-cancel" class="btn btn-secondary">{{ app()->getLocale() === 'ar' ? 'إلغاء' : 'Cancel' }}</button>
                <button type="button" id="wb-file-confirm-send" class="btn btn-primary">{{ app()->getLocale() === 'ar' ? 'إرسال' : 'Send' }}</button>
            </div>
        </dialog>
        <div class="modal fade" id="wb-contact-notes-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header bg-warning text-white">
                        <h5 class="modal-title"><i class="fal fa-info-circle me-2"></i>{{ app()->getLocale() === 'ar' ? 'ملاحظات العميل' : 'Customer Notes' }}</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="wb-contact-notes-modal-body">
                        <div class="text-muted text-center">{{ app()->getLocale() === 'ar' ? 'لا توجد ملاحظات' : 'No notes' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('crm.partials.help-modal', [
        'title' => __('crm_help_inbox_title'),
        'description' => __('crm_help_inbox_desc'),
    ])
@endsection

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lamejs/1.2.1/lame.min.js" crossorigin="anonymous"
        referrerpolicy="no-referrer"></script>
    <script>
        (function () {
            let isLoading = false;
            const root = document.getElementById('whats-chat-root');
            if (!root) return;
            let activeConversationId = root && root.dataset.activeConversationId ? Number(root.dataset.activeConversationId) : null;
            const selectedAccountId = root && root.dataset.selectedAccountId ? Number(root.dataset.selectedAccountId) : null;
            let currentStatusFilter = root && root.dataset.currentStatusFilter ? String(root.dataset.currentStatusFilter) : '';
            let currentTagFilter = root && root.dataset.currentTagFilter ? String(root.dataset.currentTagFilter) : '';
            let currentAssigneeFilter = root && root.dataset.currentAssigneeFilter ? String(root.dataset.currentAssigneeFilter) : '';
            let currentConversationFilter = (function () {
                let requested = '';
                try {
                    requested = new URLSearchParams(window.location.search || '').get('filter') || '';
                } catch (e) {
                    requested = '';
                }
                if (['all', 'unread', 'open', 'closed', 'assigned'].indexOf(requested) !== -1) {
                    return requested;
                }
                if (currentStatusFilter === 'open') return 'open';
                if (currentStatusFilter === 'resolved') return 'closed';
                return 'all';
            })();
            const currentLocale = root && root.dataset.locale ? root.dataset.locale : (document.documentElement.lang || 'en');
            const chatOutgoingName = root && root.dataset.crmUserName ? root.dataset.crmUserName : '';
            const chatOutgoingAvatar = root && root.dataset.crmUserAvatar ? root.dataset.crmUserAvatar : '';
            const chatOutgoingInitial = root && root.dataset.crmUserInitial ? root.dataset.crmUserInitial : '';
            let chatIncomingName = root && root.dataset.activeContactName ? root.dataset.activeContactName : '';
            let chatIncomingAvatar = root && root.dataset.activeContactAvatar ? root.dataset.activeContactAvatar : '';
            const chatIndexUrl = root ? root.dataset.chatIndexUrl : '';
            const convUrl = root ? root.dataset.conversationsUrl : '';
            const assignmentUrlTemplate = root ? root.dataset.assignmentUrlTemplate : '';
            const assignmentEventsUrlTemplate = root ? root.dataset.assignmentEventsUrlTemplate : '';
            const msgUrlTemplate = root ? root.dataset.messagesUrlTemplate : '';
            const suggestReplyUrlTemplate = root ? root.dataset.suggestReplyUrlTemplate : '';
            const messageSearchUrlTemplate = root ? root.dataset.messageSearchUrlTemplate : '';
            const csrfToken = root ? root.dataset.csrfToken : '';
            const metaUrlTemplate = root ? root.dataset.metaUrlTemplate : '';
            const tagsUrl = root ? root.dataset.tagsUrl : '';
            const tagsStoreUrl = root ? root.dataset.tagsStoreUrl : '';
            const setTagsUrlTemplate = root ? root.dataset.setTagsUrlTemplate : '';
            const addNoteUrlTemplate = root ? root.dataset.addNoteUrlTemplate : '';
            const resolveUrlTemplate = root ? root.dataset.resolveUrlTemplate : '';
            const sendMessageUrl = root ? root.dataset.sendMessageUrl : '';
            const quickRepliesUrl = root ? root.dataset.quickRepliesUrl : '';
            const offersUrl = root ? root.dataset.offersUrl : '';
            const mediaUrl = root ? root.dataset.mediaUrl : '';
            const messageMediaUrlTemplate = root ? root.dataset.messageMediaUrlTemplate : '';
            const deleteMessageUrlTemplate = root ? root.dataset.deleteMessageUrlTemplate : '';
            const canUpdateTags = true;
            const t = {
                contactsApiUnavailable: root ? root.dataset.tContactsApiUnavailable : '',
                loadContactsError: root ? root.dataset.tLoadContactsError : '',
                noAgents: root ? root.dataset.tNoAgents : '',
                adminsApiUnavailable: root ? root.dataset.tAdminsApiUnavailable : '',
                loadAgentsError: root ? root.dataset.tLoadAgentsError : '',
                noTagsAvailable: root ? root.dataset.tNoTagsAvailable : '',
                tagsApiUnavailable: root ? root.dataset.tTagsApiUnavailable : '',
                loadTagsError: root ? root.dataset.tLoadTagsError : '',
                noNotes: root ? root.dataset.tNoNotes : '',
                system: root ? root.dataset.tSystem : '',
                open: root ? root.dataset.tOpen : '',
                resolved: root ? root.dataset.tResolved : '',
                snoozed: root ? root.dataset.tSnoozed : '',
                unassigned: root ? root.dataset.tUnassigned : '',
                assignmentFailed: root ? root.dataset.tAssignmentFailed : '',
                assignmentAssignee: root ? root.dataset.tAssignmentAssignee : '',
                loading: root ? root.dataset.tLoading : '',
                noResults: root ? root.dataset.tNoResults : '',
                searchHint: root ? root.dataset.tSearchHint : '',
                searchNoResults: root ? root.dataset.tSearchNoResults : '',
                searchLoading: root ? root.dataset.tSearchLoading : '',
                messageNotVisible: root ? root.dataset.tMessageNotVisible : '',
                settingsNotesEmpty: root ? root.dataset.tSettingsNotesEmpty : ''
            };
            // Scroll to bottom of server-rendered messages immediately before first AJAX tick
            (function () {
                var box = document.querySelector('.wb-messages');
                if (box) box.scrollTop = box.scrollHeight;
            })();

            let conversationsCache = [];
            let assignmentEventsCache = @json($assignmentEvents ?? []);
            let assignmentEventsSignature = JSON.stringify(assignmentEventsCache);
            let assignmentSavingConversationId = null;
            let conversationSearchTerm = '';
            let conversationsNextOffset = 0;
            let conversationsHasMore = true;
            let conversationsLoadingMore = false;
            let conversationsSignature = '';
            let conversationsPolling = false;
            let messagesPolling = false;
            let hasLoadedOnce = false;
            let lastSlowRefreshAt = 0;
            let messagesAutoFillBudget = 3;
            let messagesCache = [];
            let messagesSignature = '';
            let messagesHasMore = root.dataset.initialMessagesHasMore === '1';
            let messagesNextBeforeId = root.dataset.initialMessagesBeforeId ? Number(root.dataset.initialMessagesBeforeId) : null;
            let messagesLoadingOlder = false;
            let isFirstMessagesRender = true;
            let currentReplyToWamid = '';
            let metaCache = null;
            let metaLoadingConversationId = null;
            let quickRepliesCache = [];
            let quickRepliesLoaded = false;
            let offersCache = [];
            let offersLoaded = false;
            let pendingOffer = null;
            let messageSearchTimer = null;

            function setConversationControlsEnabled(enabled) {
                [
                    'wb-message-search-btn',
                    'wb-composer-tools-btn',
                    'wb-attach-btn',
                    'wb-qr-btn',
                    'wb-offers-btn',
                    'wb-save-contact-btn',
                    'wb-audio-btn',
                    'wb-ai-suggest-btn'
                ].forEach(function (id) {
                    const element = document.getElementById(id);
                    if (!element) return;
                    if (enabled) {
                        element.removeAttribute('disabled');
                    } else {
                        element.setAttribute('disabled', 'disabled');
                    }
                });

                updateSaveContactVisibility(enabled ? metaCache : null);

                const input = document.getElementById('wb-composer-input');
                const sendButton = document.querySelector('form.wb-composer-form button[type="submit"]');
                if (input) enabled ? input.removeAttribute('disabled') : input.setAttribute('disabled', 'disabled');
                if (sendButton) enabled ? sendButton.removeAttribute('disabled') : sendButton.setAttribute('disabled', 'disabled');
            }

            function updateActiveConversationUi(conversation) {
                const name = conversation && (conversation.display_name || conversation.wa_id)
                    ? (conversation.display_name || conversation.wa_id)
                    : '';
                const header = document.querySelector('.wb-chat-header .wb-chat-head-left');
                const currentAvatar = header ? header.querySelector('.wb-avatar') : null;
                if (currentAvatar) {
                    currentAvatar.outerHTML = avatarHtml(conversation ? conversation.profile_pic : '', name);
                }

                chatIncomingName = name;
                chatIncomingAvatar = conversation && conversation.profile_pic ? conversation.profile_pic : '';
                const nameEl = document.querySelector('.wb-chat-header .wb-contact-name');
                const statusEl = document.querySelector('.wb-chat-header .wb-contact-status');
                if (nameEl) nameEl.textContent = name;
                if (statusEl) statusEl.textContent = formatContactStatus(conversation && conversation.last_activity);

                const form = document.querySelector('form.wb-composer-form');
                const toInput = form ? form.querySelector('input[name="to"]') : null;
                const accountInput = form ? form.querySelector('input[name="account_id"]') : null;
                if (toInput) toInput.value = conversation && conversation.wa_id ? conversation.wa_id : '';
                if (accountInput && selectedAccountId !== null) accountInput.value = String(selectedAccountId);

                const assigneeSelect = document.getElementById('wb-assignee-select');
                if (assigneeSelect && assignmentSavingConversationId !== activeConversationId) {
                    assigneeSelect.value = conversation && conversation.assigned_crm_user_id
                        ? String(conversation.assigned_crm_user_id)
                        : '';
                    assigneeSelect.disabled = !conversation || !conversation.id;
                }

                setConversationControlsEnabled(!!conversation);
            }

            function markActiveConversationOnline() {
                const statusEl = document.querySelector('.wb-chat-header .wb-contact-status');
                if (statusEl) statusEl.textContent = currentLocale.indexOf('ar') === 0 ? 'متصل الآن' : 'Online now';
            }

            function formatContactStatus(value) {
                if (!value) return '';
                const timestamp = new Date(value).getTime();
                if (!isNaN(timestamp) && Math.abs(Date.now() - timestamp) <= 60000) {
                    return currentLocale.indexOf('ar') === 0 ? 'متصل الآن' : 'Online now';
                }
                const seconds = Math.max(1, Math.floor(Math.abs(Date.now() - timestamp) / 1000));
                const units = currentLocale.indexOf('ar') === 0
                    ? (seconds < 3600 ? [Math.floor(seconds / 60), 'دقيقة'] : seconds < 86400 ? [Math.floor(seconds / 3600), 'ساعة'] : [Math.floor(seconds / 86400), 'يوم'])
                    : (seconds < 3600 ? [Math.floor(seconds / 60), 'minute'] : seconds < 86400 ? [Math.floor(seconds / 3600), 'hour'] : [Math.floor(seconds / 86400), 'day']);
                const count = Math.max(1, units[0]);
                let label = units[1];
                if (currentLocale.indexOf('ar') !== 0 && count !== 1) label += 's';
                if (currentLocale.indexOf('ar') === 0 && count === 2) label = units[1] === 'دقيقة' ? 'دقيقتين' : units[1] === 'ساعة' ? 'ساعتين' : 'يومين';
                if (currentLocale.indexOf('ar') === 0 && count > 2 && count < 11) label = units[1] === 'دقيقة' ? 'دقائق' : units[1] === 'ساعة' ? 'ساعات' : 'أيام';
                return (currentLocale.indexOf('ar') === 0 ? 'نشط منذ ' : 'Active ') + count + ' ' + label;
            }

            function selectConversation(conversationId, conversation, pushHistory) {
                const nextId = Number(conversationId);
                if (!nextId || nextId === activeConversationId) return;

                if (typeof window.__cancelAudioRecording === 'function') {
                    window.__cancelAudioRecording();
                }

                activeConversationId = nextId;
                root.dataset.activeConversationId = String(nextId);
                ['wb-tag-btn', 'wb-note-btn', 'wb-resolve-btn', 'wb-emoji-btn', 'wb-ai-suggest-btn'].forEach(function (id) {
                    const el = document.getElementById(id);
                    if (el) el.removeAttribute('disabled');
                });
                metaCache = null;
                updateServiceWindow(null);
                templateCatalogRequest++;
                document.getElementById('wb-template-panel').hidden = true;
                document.getElementById('wb-template-open').setAttribute('aria-expanded', 'false');
                messagesCache = [];
                messagesSignature = '';
                assignmentEventsCache = [];
                assignmentEventsSignature = JSON.stringify(assignmentEventsCache);
                messagesHasMore = true;
                messagesNextBeforeId = null;
                messagesLoadingOlder = false;
                messagesAutoFillBudget = 3;
                isFirstMessagesRender = true;
                clearReplyToMessage();
                updateActiveConversationUi(conversation || {});

                const chatPane = document.querySelector('.wb-chat');
                if (chatPane) chatPane.classList.remove('is-empty');

                const messagesBox = document.querySelector('.wb-messages');
                if (messagesBox) {
                    messagesBox.innerHTML = '<div class="wb-empty">' + escapeHtml(t.loading) + '</div>';
                }
                const statusPill = document.getElementById('wb-status-pill');
                const tagsPills = document.getElementById('wb-tags-pills');
                [statusPill, tagsPills].forEach(function (element) {
                    if (!element) return;
                    element.style.display = 'none';
                    element.innerHTML = '';
                });
                const notesBanner = document.getElementById('wb-contact-notes-banner');
                if (notesBanner) {
                    notesBanner.classList.remove('is-visible');
                    notesBanner.setAttribute('aria-hidden', 'true');
                }

                renderConversations(conversationsCache, $('#wb-chat-search').val());
                if (pushHistory && chatIndexUrl && window.history && typeof window.history.pushState === 'function') {
                    window.history.pushState(null, '', buildChatIndexUrl({ conversation_id: nextId, wa_id: null }));
                }
                if (isMobileView()) setMobileMode('chat');

                $.when(loadMessages(), loadMeta(), loadConversations(), loadAssignmentEvents()).always(function () {
                    // Each loader verifies the selected ID before rendering, so a late response
                    // from the previously opened conversation cannot replace this chat.
                });
            }

            function isMobileView() {
                if (window.matchMedia) {
                    return window.matchMedia('(max-width: 768px)').matches;
                }
                return window.innerWidth <= 768;
            }

            // Focus the composer after an explicit user action (send/reply/attach).
            // On mobile the keyboard should stay open between messages, just like WhatsApp.
            // Page-load auto-focus is prevented separately by blurComposerOnMobile().
            function focusComposerIfDesktop(input) {
                const el = input || document.getElementById('wb-composer-input');
                if (el) el.focus();
            }

            // Make sure the composer isn't focused when the page (re)appears on mobile —
            // covers both a fresh load and a back/forward-cache (bfcache) restore, where
            // the browser would otherwise restore focus and re-open the keyboard.
            function blurComposerOnMobile() {
                if (!isMobileView()) return;
                var composerEl = document.getElementById('wb-composer-input');
                if (composerEl && !composerEl.disabled) {
                    composerEl.setAttribute('tabindex', '-1');
                    document.addEventListener('touchstart', function mobileGuard() {
                        if (composerEl) composerEl.removeAttribute('tabindex');
                        document.removeEventListener('touchstart', mobileGuard);
                    }, { once: true, passive: true });
                }
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        if (document.activeElement && !document.activeElement.closest('.wb-sidebar')) {
                            document.activeElement.blur();
                        }
                    });
                });
            }

            function setMobileMode(mode) {
                root.classList.remove('wb-mobile-mode--list', 'wb-mobile-mode--chat');
                if (mode === 'chat') {
                    root.classList.add('wb-mobile-mode--chat');
                } else {
                    root.classList.add('wb-mobile-mode--list');
                }
            }

            function getUrlConversationId() {
                try {
                    const params = new URLSearchParams(window.location.search || '');
                    const id = params.get('conversation_id');
                    return id !== null && String(id).trim() !== '' ? String(id).trim() : null;
                } catch (e) {
                    return null;
                }
            }

            function buildChatIndexUrl(params) {
                const search = new URLSearchParams();
                if (selectedAccountId !== null && !isNaN(selectedAccountId)) {
                    search.set('account_id', String(selectedAccountId));
                }
                if (currentStatusFilter) {
                    search.set('status', String(currentStatusFilter));
                }
                if (currentTagFilter) {
                    search.set('tag_id', String(currentTagFilter));
                }
                if (currentAssigneeFilter) {
                    search.set('assigned_to', String(currentAssigneeFilter));
                }
                if (currentConversationFilter && currentConversationFilter !== 'all') {
                    search.set('filter', currentConversationFilter);
                }
                Object.keys(params || {}).forEach(function (key) {
                    const value = params[key];
                    if (value === null || value === undefined || value === '') {
                        search.delete(key);
                        return;
                    }
                    search.set(key, String(value));
                });

                const query = search.toString();
                return chatIndexUrl + (query ? '?' + query : '');
            }

            (function initMobileLayout() {
                const tabletQuery = window.matchMedia
                    ? window.matchMedia('(max-width: 768px)')
                    : null;

                function isCompactView() {
                    return tabletQuery ? tabletQuery.matches : window.innerWidth <= 768;
                }

                const backBtn = document.getElementById('wb-mobile-back');
                const closeBtn = document.getElementById('wb-sidebar-close');
                const backdrop = document.getElementById('wb-sidebar-backdrop');
                const accountTabs = document.querySelector('.wb-account-tabs');
                const accountToggle = document.getElementById('wb-account-mobile-toggle');
                const inbox = root.querySelector('.wb-inbox');
                const bottomNavigation = document.querySelector('.mobile-bottom-nav');
                let viewportUpdateFrame = null;

                function updateMobileInboxHeight() {
                    if (!isCompactView() || !inbox) {
                        root.style.removeProperty('--wb-vv-height');
                        root.style.removeProperty('--wb-vv-top');
                        root.style.removeProperty('--wb-mobile-viewport-height');
                        root.style.removeProperty('--wb-mobile-inbox-top');
                        root.style.removeProperty('--wb-mobile-bottom-clearance');
                        document.body.classList.remove('wb-chat-keyboard-open');
                        return;
                    }

                    const visualViewport = window.visualViewport || null;
                    const viewportHeight = Math.round(visualViewport ? visualViewport.height : window.innerHeight);
                    const viewportOffsetTop = Math.round(visualViewport ? visualViewport.offsetTop : 0);
                    const keyboardHeight = Math.max(0, Math.round(window.innerHeight - viewportHeight - viewportOffsetTop));
                    const keyboardOpen = isChatTextField(document.activeElement) || keyboardHeight > 120;

                    root.style.setProperty('--wb-vv-height', viewportHeight + 'px');
                    root.style.setProperty('--wb-vv-top', viewportOffsetTop + 'px');
                    document.body.classList.toggle('wb-chat-keyboard-open', keyboardOpen);

                    if (keyboardOpen) {
                        // The shell is pinned to the visual viewport while the keyboard is
                        // up; the in-flow height below would fight it.
                        return;
                    }

                    const inboxTop = Math.max(0, Math.min(inbox.getBoundingClientRect().top - viewportOffsetTop, Math.max(0, viewportHeight - 220)));
                    let bottomClearance = 0;

                    if (bottomNavigation && window.getComputedStyle(bottomNavigation).display !== 'none') {
                        const navTop = bottomNavigation.getBoundingClientRect().top - viewportOffsetTop;
                        bottomClearance = Math.max(0, viewportHeight - navTop + 4);
                    }

                    root.style.setProperty('--wb-mobile-viewport-height', viewportHeight + 'px');
                    root.style.setProperty('--wb-mobile-inbox-top', Math.round(inboxTop) + 'px');
                    if (bottomClearance > 0) {
                        root.style.setProperty('--wb-mobile-bottom-clearance', Math.round(bottomClearance) + 'px');
                    } else {
                        root.style.removeProperty('--wb-mobile-bottom-clearance');
                    }
                }

                function scheduleMobileInboxHeight() {
                    if (viewportUpdateFrame) {
                        window.cancelAnimationFrame(viewportUpdateFrame);
                    }
                    viewportUpdateFrame = window.requestAnimationFrame(function () {
                        viewportUpdateFrame = null;
                        updateMobileInboxHeight();
                        // After the inbox resizes (keyboard open/close), re-pin the
                        // messages to the bottom so the latest message stays visible
                        // above the keyboard — matches WhatsApp scroll behaviour.
                        var msgBox = document.querySelector('.wb-messages');
                        if (msgBox) {
                            requestAnimationFrame(function () {
                                msgBox.scrollTop = msgBox.scrollHeight;
                            });
                        }
                    });
                }

                function syncResponsiveMode() {
                    if (isCompactView()) {
                        const explicitConversationId = getUrlConversationId();
                        setMobileMode(explicitConversationId || activeConversationId ? 'chat' : 'list');
                        scheduleMobileInboxHeight();
                        return;
                    }

                    root.classList.remove('wb-mobile-mode--list', 'wb-mobile-mode--chat');
                    setAccountMenuOpen(false);
                    updateMobileInboxHeight();
                }

                function openConversationDrawer() {
                    if (!isCompactView()) return;
                    setMobileMode('list');
                }

                function closeConversationDrawer() {
                    if (!isCompactView()) return;
                    setMobileMode('chat');
                }

                function setAccountMenuOpen(open) {
                    if (!accountTabs || !accountToggle) return;
                    accountTabs.classList.toggle('is-open', open);
                    accountToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                }

                if (accountToggle) {
                    accountToggle.addEventListener('click', function (event) {
                        event.preventDefault();
                        event.stopPropagation();
                        setAccountMenuOpen(!accountTabs.classList.contains('is-open'));
                    });
                }

                if (backBtn) {
                    backBtn.addEventListener('click', openConversationDrawer);
                }

                if (closeBtn) closeBtn.addEventListener('click', closeConversationDrawer);
                if (backdrop) backdrop.addEventListener('click', closeConversationDrawer);

                if (tabletQuery) {
                    if (typeof tabletQuery.addEventListener === 'function') {
                        tabletQuery.addEventListener('change', syncResponsiveMode);
                    } else if (typeof tabletQuery.addListener === 'function') {
                        tabletQuery.addListener(syncResponsiveMode);
                    }
                }

                window.addEventListener('resize', scheduleMobileInboxHeight);
                window.addEventListener('orientationchange', scheduleMobileInboxHeight);
                if (window.visualViewport) {
                    window.visualViewport.addEventListener('resize', scheduleMobileInboxHeight);
                    window.visualViewport.addEventListener('scroll', scheduleMobileInboxHeight);
                }
                if (bottomNavigation && typeof ResizeObserver !== 'undefined') {
                    const bottomNavigationObserver = new ResizeObserver(scheduleMobileInboxHeight);
                    bottomNavigationObserver.observe(bottomNavigation);
                }

                // Keyboard on a phone: hide the page footer as soon as a chat field takes
                // focus, so the composer sits right above the keyboard instead of
                // floating over the footer, and re-measure once the keyboard settles.
                function isChatTextField(target) {
                    if (!target || !target.closest) return false;
                    return !!target.closest('#whats-chat-root input[type="text"], #whats-chat-root input[type="search"], #whats-chat-root input[type="tel"], #whats-chat-root textarea');
                }

                document.addEventListener('focusin', function (event) {
                    if (!isCompactView() || !isChatTextField(event.target)) return;
                    document.body.classList.add('wb-chat-keyboard-open');
                    scheduleMobileInboxHeight();
                    window.setTimeout(scheduleMobileInboxHeight, 320);
                });

                document.addEventListener('focusout', function (event) {
                    if (!isCompactView() || !isChatTextField(event.target)) return;
                    document.body.classList.remove('wb-chat-keyboard-open');
                    scheduleMobileInboxHeight();
                    window.setTimeout(scheduleMobileInboxHeight, 320);
                });

                document.addEventListener('click', function (event) {
                    if (!accountTabs || !accountTabs.classList.contains('is-open')) return;
                    const inside = event.target && event.target.closest
                        ? event.target.closest('.wb-account-tabs')
                        : null;
                    if (!inside) setAccountMenuOpen(false);
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        setAccountMenuOpen(false);
                        if (root.classList.contains('wb-mobile-mode--list')) {
                            closeConversationDrawer();
                        }
                    }
                });

                syncResponsiveMode();
                window.setTimeout(scheduleMobileInboxHeight, 100);
            })();

            if (csrfToken) {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
            }

            function escapeHtml(value) {
                if (value === null || value === undefined) return '';
                return String(value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function formatLocalizedDateTime(value) {
                if (!value) return '';
                const d = new Date(value);
                if (isNaN(d.getTime())) return '';

                try {
                    return new Intl.DateTimeFormat(currentLocale, {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: true
                    }).format(d);
                } catch (error) {
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    const day = String(d.getDate()).padStart(2, '0');
                    const month = months[d.getMonth()] || '';
                    const year = d.getFullYear();
                    let hours = d.getHours();
                    const minutes = String(d.getMinutes()).padStart(2, '0');
                    const meridiem = hours >= 12 ? 'PM' : 'AM';
                    hours = hours % 12 || 12;
                    return day + ' ' + month + ' ' + year + ', ' + String(hours).padStart(2, '0') + ':' + minutes + ' ' + meridiem;
                }
            }

            function formatTime(value) {
                if (!value) return '';
                const d = new Date(value);
                if (isNaN(d.getTime())) return '';
                try {
                    return new Intl.DateTimeFormat(currentLocale, { hour: '2-digit', minute: '2-digit', hour12: true }).format(d);
                } catch (error) {
                    let hours = d.getHours();
                    const minutes = String(d.getMinutes()).padStart(2, '0');
                    const meridiem = hours >= 12 ? 'PM' : 'AM';
                    hours = hours % 12 || 12;
                    return String(hours).padStart(2, '0') + ':' + minutes + ' ' + meridiem;
                }
            }

            function outgoingStatusHtml(status) {
                const value = status ? String(status).trim().toLowerCase() : '';
                const state = ['uploading', 'sending', 'failed', 'deleted', 'read', 'delivered', 'sent'].includes(value) ? value : 'unknown';
                const label = windowText['receipt_' + state];
                const className = 'wb-status is-' + state;
                let icon = '';
                if (state === 'read') {
                    const avatar = document.querySelector('.wb-chat-head-left .wb-avatar img');
                    icon = avatar
                        ? '<img src="' + escapeHtml(avatar.getAttribute('src')) + '" alt="">'
                        : '<svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M2 10s3-5 8-5 8 5 8 5-3 5-8 5-8-5-8-5Z" stroke="currentColor" stroke-width="1.5"/><circle cx="10" cy="10" r="2.5" stroke="currentColor" stroke-width="1.5"/></svg>';
                } else if (state === 'uploading' || state === 'sending') {
                    icon = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';
                } else if (state === 'failed') {
                    icon = '<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="8" cy="8" r="6.5" stroke="currentColor"/><path d="M8 4.5v4M8 11h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
                } else {
                    icon = '<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="8" cy="8" r="6.5" stroke="currentColor"/>';
                    if (state === 'sent' || state === 'delivered') {
                        icon += '<path d="m4.5 8 2.2 2.2 4.8-4.6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>';
                    }
                    icon += '</svg>';
                }
                return '<span class="' + className + '" title="' + escapeHtml(label) + '"><span class="wb-status-icon" aria-hidden="true">' + icon + '</span><span class="wb-status-label">' + escapeHtml(label) + '</span></span>';
            }

            // What the quoted block shows for the original: its text, a media label or
            // caption, or the deleted marker.
            function replyPreviewText(msg) {
                const ar = currentLocale.indexOf('ar') === 0;
                if (!msg) return ar ? 'الرسالة الأصلية غير متاحة' : 'Original message is not available';
                const status = msg.message_status ? String(msg.message_status).trim().toLowerCase() : '';
                if (status === 'deleted') return ar ? 'تم حذف هذه الرسالة' : 'This message was deleted';
                const type = msg.type ? String(msg.type).trim().toLowerCase() : 'text';
                const body = msg.body ? String(msg.body).trim() : '';
                if (type === 'text' || type === '') return body || (ar ? 'رسالة' : 'Message');
                return body || mediaPreviewLabel(type);
            }

            function isDeletedMessage(msg) {
                return !!msg && msg.message_status && String(msg.message_status).trim().toLowerCase() === 'deleted';
            }

            function mediaPreviewLabel(type) {
                const v = type ? String(type).trim().toLowerCase() : 'text';
                if (v === 'image') return currentLocale.indexOf('ar') === 0 ? 'صورة' : 'Image';
                if (v === 'video') return currentLocale.indexOf('ar') === 0 ? 'فيديو' : 'Video';
                if (v === 'audio') return currentLocale.indexOf('ar') === 0 ? 'رسالة صوتية' : 'Voice message';
                if (v === 'document') return currentLocale.indexOf('ar') === 0 ? 'ملف' : 'File';
                if (v === 'sticker') return currentLocale.indexOf('ar') === 0 ? 'ملصق' : 'Sticker';
                return currentLocale.indexOf('ar') === 0 ? 'رسالة' : 'Message';
            }

            function currentConversationDisplayName() {
                const nameEl = document.querySelector('.wb-chat-header .wb-contact-name');
                return nameEl ? String(nameEl.textContent || '').trim() : '';
            }

            function audioPlayerTitleForCurrentConversation() {
                const label = currentLocale.indexOf('ar') === 0 ? 'رسالة صوتية' : 'Voice message';
                const name = currentConversationDisplayName();
                return name ? (label + ' - ' + name) : label;
            }

            function pickPreview(conv) {
                const last = conv && conv.last_message ? conv.last_message : null;
                const type = last && last.type ? String(last.type) : 'text';
                const normalized = type ? String(type).trim().toLowerCase() : 'text';
                const body = last && last.body ? String(last.body) : '';
                if (normalized && normalized !== 'text') {
                    if (normalized === 'document') {
                        return body || mediaPreviewLabel(normalized);
                    }
                    return mediaPreviewLabel(normalized);
                }
                return body;
            }

            function initials(name) {
                if (!name) return '';
                const s = String(name).trim();
                if (!s) return '';
                return s.slice(0, 1);
            }

            function avatarHtml(profilePic, name) {
                const pic = profilePic ? String(profilePic).trim() : '';
                if (pic) {
                    return '<div class="wb-avatar"><img src="' + escapeHtml(pic) + '" alt="avatar"><span class="wb-avatar-dot"></span></div>';
                }
                return '<div class="wb-avatar">' + escapeHtml(initials(name)) + '<span class="wb-avatar-dot"></span></div>';
            }

            function getConversationStatusDotClass(status) {
                return String(status || 'open') === 'open' ? 'is-open' : 'is-closed';
            }

            function highlightSearchMatch(value) {
                const text = value === null || value === undefined ? '' : String(value);
                const query = String(conversationSearchTerm || '').trim();
                if (!text || !query) return escapeHtml(text);

                const lowerText = text.toLocaleLowerCase();
                const lowerQuery = query.toLocaleLowerCase();
                let offset = 0;
                let html = '';
                let matchAt = lowerText.indexOf(lowerQuery, offset);
                while (matchAt !== -1) {
                    html += escapeHtml(text.slice(offset, matchAt));
                    html += '<mark>' + escapeHtml(text.slice(matchAt, matchAt + query.length)) + '</mark>';
                    offset = matchAt + query.length;
                    matchAt = lowerText.indexOf(lowerQuery, offset);
                }
                return html + escapeHtml(text.slice(offset));
            }

            function conversationSignature(items) {
                return (items || []).map(function (conversation) {
                    return [
                        conversation.id,
                        conversation.last_message_at,
                        conversation.unread_count,
                        conversation.status,
                        conversation.assigned_crm_user_id,
                        conversation.display_name,
                        conversation.profile_pic
                    ].join('|');
                }).join('||');
            }

            function sortConversations(items) {
                return (items || []).slice().sort(function (a, b) {
                    const aTime = a && a.last_message_at ? new Date(a.last_message_at).getTime() : 0;
                    const bTime = b && b.last_message_at ? new Date(b.last_message_at).getTime() : 0;
                    if (aTime !== bTime) return bTime - aTime;
                    return Number(b && b.id ? b.id : 0) - Number(a && a.id ? a.id : 0);
                });
            }

            function messagesSignatureOf(items) {
                return (items || []).map(function (message) {
                    return [
                        message.id,
                        message.wamid,
                        message.type,
                        message.body,
                        message.message_status,
                        message.updated_at,
                        message.wa_timestamp
                    ].join('|');
                }).join('||');
            }

            function renderConversations(items, query) {
                const selectedId = activeConversationId;
                let html = '';
                const q = query ? String(query).trim().toLowerCase() : '';
                const filtered = (items || []).filter(function (conv) {
                    if (currentConversationFilter === 'unread' && Number(conv.unread_count || 0) <= 0) {
                        return false;
                    }
                    // The server searches all messages in a conversation, not just its preview.
                    // Do not filter its results again on the client.
                    if (conversationSearchTerm) return true;
                    if (!q) return true;
                    const name = (conv.display_name ? String(conv.display_name) : '') + ' ' + (conv.wa_id ? String(conv.wa_id) : '');
                    const preview = pickPreview(conv);
                    return (name + ' ' + preview).toLowerCase().indexOf(q) !== -1;
                });

                if (!filtered || filtered.length === 0) {
                    html = '<div class="wb-empty">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'لا توجد محادثات بهذه الحالة' : 'No conversations for this status') + '</div>';
                } else {
                    filtered.forEach(function (conv) {
                        const isSelected = selectedId !== null && Number(conv.id) === Number(selectedId);
                        const name = conv.display_name ? conv.display_name : conv.wa_id;
                        const href = buildChatIndexUrl({ conversation_id: conv.id });
                        const time = formatTime(conv.last_message_at);
                        const preview = pickPreview(conv);
                        const unread = conv.unread_count ? Number(conv.unread_count) : 0;
                        const matchedMessage = conv.search_match_body ? String(conv.search_match_body) : '';

                        html += '<a href="' + href + '" class="wb-conv-item ' + (isSelected ? 'is-active' : '') + '" data-conversation-id="' + escapeHtml(conv.id) + '" data-wa-id="' + escapeHtml(conv.wa_id || '') + '" data-display-name="' + escapeHtml(conv.display_name || '') + '" data-profile-pic="' + escapeHtml(conv.profile_pic || '') + '">';
                        html += avatarHtml(conv.profile_pic, name);
                        html += '<div class="wb-conv-main">';
                        html += '<div class="wb-conv-top">';
                        html += '<div class="wb-conv-name">' + escapeHtml(name) + '</div>';
                        html += '<div class="wb-conv-time">' + escapeHtml(time) + '</div>';
                        html += '</div>';
                        html += '<div class="wb-conv-preview">';
                        html += '<div class="wb-conv-snippet">' + escapeHtml(preview) + '</div>';
                        if (unread > 0) {
                            html += '<div class="wb-unread">' + escapeHtml(unread) + '</div>';
                        }
                        html += '</div>';
                        const assignedUser = conv.assigned_to || conv.assignedTo || null;
                        html += '<div class="wb-conv-assignee">' + escapeHtml(t.assignmentAssignee) + ': ' + escapeHtml(assignedUser && assignedUser.name ? assignedUser.name : t.unassigned) + '</div>';
                        if (conversationSearchTerm && matchedMessage) {
                            html += '<div class="wb-conv-search-match">' + highlightSearchMatch(matchedMessage) + '</div>';
                        }
                        html += '</div>';
                        html += '</a>';
                    });
                }
                const list = document.querySelector('.wb-conv-list');
                if (!list) return;
                const previousScrollTop = list.scrollTop;
                list.innerHTML = html;
                // A background refresh must not throw the reader back to the top of the list.
                if (previousScrollTop > 0) list.scrollTop = previousScrollTop;
            }

            function renderMessages(items) {
                function mediaTypeLabel(type) {
                    const value = type ? String(type) : 'text';
                    const ar = currentLocale.indexOf('ar') === 0;
                    if (value === 'image') return ar ? 'صورة' : 'Image';
                    if (value === 'video') return ar ? 'فيديو' : 'Video';
                    if (value === 'audio') return ar ? 'صوت' : 'Voice';
                    if (value === 'document') return '';
                    if (value === 'sticker') return ar ? 'ملصق' : 'Sticker';
                    return '';
                }

                function looksLikeFileName(value) {
                    const text = value ? String(value).trim() : '';
                    if (!text) return false;
                    return /^[^\\\/]+?\.[a-z0-9]{2,8}$/i.test(text);
                }

                let html = '';
                (assignmentEventsCache || []).forEach(function (event) {
                    html += '<div class="wb-assignment-event" data-assignment-event-id="' + escapeHtml(event.id) + '">';
                    html += '<span>' + escapeHtml(event.message || '') + '</span>';
                    html += '<time>' + escapeHtml(formatLocalizedDateTime(event.created_at)) + '</time>';
                    html += '</div>';
                });
                if (!items || items.length === 0) {
                    html += '<div class="wb-empty">' + (currentLocale.indexOf('ar') === 0 ? 'لا توجد رسائل' : 'No messages yet') + '</div>';
                } else {
                    const byWamid = {};
                    (items || []).forEach(function (m) {
                        if (m && m.wamid) {
                            byWamid[String(m.wamid)] = m;
                        }
                    });

                    function docFileName(msg) {
                        const raw = msg && msg.raw ? msg.raw : null;
                        const fromRaw = raw && raw.document && raw.document.filename ? String(raw.document.filename).trim() : '';
                        const fromUploaded = raw && raw.uploaded_media_name ? String(raw.uploaded_media_name).trim() : '';
                        const fromBody = msg && msg.body ? String(msg.body).trim() : '';
                        return fromRaw || fromUploaded || fromBody || (currentLocale.indexOf('ar') === 0 ? 'ملف' : 'File');
                    }

                    function fileExt(name) {
                        const text = name ? String(name) : '';
                        const idx = text.lastIndexOf('.');
                        if (idx < 0) return '';
                        const ext = text.slice(idx + 1).trim();
                        if (!ext) return '';
                        return ext.toUpperCase().slice(0, 8);
                    }

                    items.slice().reverse().forEach(function (msg) {
                        const isOut = msg.direction === 'out';
                        const time = formatTime(msg.wa_timestamp || msg.created_at);
                        const type = msg && msg.type ? String(msg.type) : 'text';
                        const normalizedType = String(type).trim().toLowerCase();
                        const label = (normalizedType === 'audio' || normalizedType === 'document') ? '' : mediaTypeLabel(type);
                        const originalBody = msg && msg.body ? String(msg.body) : '';
                        let body = originalBody;
                        const voicePlaceholder = currentLocale.indexOf('ar') === 0 ? 'رسالة صوتية' : 'Voice message';
                        const mediaSrc = messageMediaUrlTemplate && msg && !msg.__temp && msg.id !== undefined && msg.id !== null
                            ? String(messageMediaUrlTemplate).replace('__ID__', String(msg.id))
                            : '';
                        if (normalizedType !== 'document' && label && looksLikeFileName(body)) {
                            body = '';
                        }
                        if (normalizedType === 'document') {
                            const name = docFileName(msg);
                            const captionCandidate = originalBody ? String(originalBody).trim() : '';
                            body = (captionCandidate && captionCandidate !== name) ? captionCandidate : '';
                        }
                        if (normalizedType === 'audio' && !body) {
                            body = voicePlaceholder;
                        }
                        const raw = msg && msg.raw ? msg.raw : null;
                        const replyToWamid =
                            raw && raw.reply_to_message_id ? String(raw.reply_to_message_id) :
                                (raw && raw.context && raw.context.id ? String(raw.context.id) :
                                    (raw && raw.context && raw.context.message_id ? String(raw.context.message_id) : ''));
                        const replied = replyToWamid ? (byWamid[replyToWamid] || null) : null;
                        const isDeleted = msg && msg.message_status ? String(msg.message_status).trim().toLowerCase() === 'deleted' : false;
                        const recordedSender = msg.sender || msg.crm_user || null;
                        const msgSender = isOut ? (recordedSender ? recordedSender.name : chatOutgoingName) : chatIncomingName;
                        const msgSenderInitial = initials(msgSender);
                        const msgAvatar = isOut
                            ? (recordedSender ? (recordedSender.image ? recordedSender.image_url : '') : chatOutgoingAvatar)
                            : chatIncomingAvatar;
                        html += '<div class="wb-msg ' + (isOut ? 'wb-msg--out' : 'wb-msg--in') + '" data-message-id="' + escapeHtml(msg.id) + '">';
                        html += '<div class="wb-msg-avatar">' + (msgAvatar ? '<img src="' + escapeHtml(msgAvatar) + '" alt="avatar">' : escapeHtml(msgSenderInitial)) + '</div>';
                        html += '<div class="wb-msg-body">';
                        html += '<div class="wb-msg-head"><span class="wb-msg-sender">' + escapeHtml(msgSender) + '</span><span class="wb-msg-time">' + escapeHtml(time) + '</span>';
                        if (msg.wamid && !msg.__temp && !isDeleted) {
                            const replyLabel = currentLocale.indexOf('ar') === 0 ? 'رد على الرسالة' : 'Reply to message';
                            html += '<button type="button" class="wb-message-reply" data-action="reply" data-message-id="' + escapeHtml(msg.id) + '" title="' + replyLabel + '" aria-label="' + replyLabel + '"><i class="fal fa-reply" aria-hidden="true"></i></button>';
                        }
                        html += '</div>';
                        html += '<div class="wb-bubble">';
                        if (replyToWamid) {
                            const title = replied
                                ? (replied.direction === 'out'
                                    ? (currentLocale.indexOf('ar') === 0 ? 'أنت' : 'You')
                                    : (currentLocale.indexOf('ar') === 0 ? 'العميل' : 'Customer'))
                                : (currentLocale.indexOf('ar') === 0 ? 'رسالة' : 'Message');
                            const preview = replyPreviewText(replied);
                            html += '<div class="wb-reply-quote" data-action="jump" data-target-wamid="' + escapeHtml(replyToWamid) + '" role="button" tabindex="0">';
                            html += '<div class="wb-reply-quote-title">' + escapeHtml(title) + '</div>';
                            html += '<div class="wb-reply-quote-body' + (isDeletedMessage(replied) ? ' is-deleted' : '') + '">' + escapeHtml(preview) + '</div>';
                            html += '</div>';
                        }
                        if (label) {
                            html += '<div class="wb-media-label">' + escapeHtml(label) + '</div>';
                        }
                        if (normalizedType === 'image' && mediaSrc) {
                            html += '<button type="button" class="wb-image-trigger" data-action="view-image" aria-label="' + (currentLocale.indexOf('ar') === 0 ? 'فتح الصورة' : 'Open image') + '"><img class="wb-media-img" loading="lazy" src="' + escapeHtml(mediaSrc) + '" alt="' + (currentLocale.indexOf('ar') === 0 ? 'صورة المحادثة' : 'Chat image') + '"></button>';
                        }
                        if (normalizedType === 'video' && mediaSrc) {
                            html += '<video class="wb-media-video" controls preload="metadata" playsinline><source src="' + escapeHtml(mediaSrc) + '"></video>';
                        }
                        if (normalizedType === 'audio' && mediaSrc) {
                            html += '<div class="wb-audio-row">';
                            html += '<button class="wb-audio-message-btn" type="button" data-action="play-audio" data-message-id="' + escapeHtml(msg.id) + '" data-audio-src="' + escapeHtml(mediaSrc) + '" data-audio-title="' + escapeHtml(audioPlayerTitleForCurrentConversation()) + '"><i class="fal fa-play"></i><span>' + escapeHtml(voicePlaceholder) + '</span></button>';
                            html += '<a class="wb-audio-dl-btn" href="' + escapeHtml(mediaSrc) + '?download=1" download title="' + (currentLocale.indexOf('ar') === 0 ? 'تحميل' : 'Download') + '"><i class="fal fa-download"></i></a>';
                            html += '</div>';
                        }
                        if (normalizedType === 'document') {
                            const name = docFileName(msg);
                            const ext = fileExt(name) || 'FILE';
                            const dl = mediaSrc ? (String(mediaSrc) + '?download=1') : '';
                            const mime = raw && raw.document && raw.document.mime_type ? String(raw.document.mime_type).trim() : (raw && raw.uploaded_media_mime ? String(raw.uploaded_media_mime).trim() : '');
                            html += '<div class="wb-doc">';
                            html += '<div class="wb-doc-icon">' + escapeHtml(ext) + '</div>';
                            html += '<div class="wb-doc-info">';
                            if (dl) {
                                html += '<a class="wb-doc-name" href="' + escapeHtml(dl) + '" target="_blank" rel="noopener">' + escapeHtml(name) + '</a>';
                            } else {
                                html += '<div class="wb-doc-name">' + escapeHtml(name) + '</div>';
                            }
                            html += '<div class="wb-doc-meta">' + escapeHtml(mime || ext) + '</div>';
                            html += '</div>';
                            if (dl) {
                                html += '<a class="wb-doc-action" href="' + escapeHtml(dl) + '" target="_blank" rel="noopener"><i class="fal fa-download"></i></a>';
                            }
                            html += '</div>';
                        }
                        if (isDeleted) {
                            html += '<div class="wb-text">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'تم حذف هذه الرسالة' : 'This message was deleted') + '</div>';
                        } else if (normalizedType === 'text' || body) {
                            html += '<div class="wb-text">' + escapeHtml(body) + '</div>';
                        }
                        html += '<div class="wb-meta">';
                        html += '<span>' + escapeHtml(time) + '</span>';
                        if (isOut) {
                            html += outgoingStatusHtml(msg && msg.message_status ? msg.message_status : '');
                        }
                        html += '</div>';
                        html += '</div>';
                        html += '</div>';
                        html += '</div>';
                    });
                }
                const box = $('.wb-messages');
                const atBottom = isFirstMessagesRender || (box[0].scrollHeight - box.scrollTop() - box.outerHeight()) < 60;
                box.html(html);
                syncGlobalAudioMessageButtons();
                ensureOlderLoader();
                if (atBottom) {
                    box.scrollTop(box[0].scrollHeight);
                    isFirstMessagesRender = false;
                }
            }

            function resetConversationsPagination() {
                conversationsNextOffset = 0;
                conversationsHasMore = true;
                conversationsLoadingMore = false;
            }

            function mergeConversations(existing, incoming) {
                const seen = {};
                const merged = [];
                (existing || []).concat(incoming || []).forEach(function (item) {
                    if (!item || item.id === undefined || item.id === null) return;
                    const key = String(item.id);
                    if (seen[key]) {
                        const idx = merged.findIndex(function (row) { return row && String(row.id) === key; });
                        if (idx !== -1) merged[idx] = item;
                        return;
                    }
                    seen[key] = true;
                    merged.push(item);
                });
                return merged;
            }

            function loadConversations(loadMore) {
                if (loadMore && (conversationsLoadingMore || !conversationsHasMore)) {
                    return $.Deferred().resolve().promise();
                }
                if (loadMore === false) {
                    resetConversationsPagination();
                }

                const requestedSearch = conversationSearchTerm;
                const requestedAssigneeFilter = currentAssigneeFilter;
                const requestedOffset = loadMore ? conversationsNextOffset : 0;
                const requestedLimit = loadMore ? 50 : Math.max(50, conversationsCache.length || 50);
                let continueSearchLoading = false;
                conversationsLoadingMore = true;
                return $.get(convUrl, { limit: requestedLimit, offset: requestedOffset, account_id: selectedAccountId, conversation_id: activeConversationId || '', status: currentStatusFilter || '', tag_id: currentTagFilter || '', assigned_to: currentAssigneeFilter || '', search: requestedSearch })
                    .done(function (res) {
                        if (requestedSearch !== conversationSearchTerm || requestedAssigneeFilter !== currentAssigneeFilter) return;
                        if (res && res.data && res.data.items) {
                            conversationsCache = loadMore
                                ? mergeConversations(conversationsCache, res.data.items)
                                : res.data.items;
                            const pagination = res.data.pagination || {};
                            conversationsHasMore = !!pagination.has_more;
                            conversationsNextOffset = pagination.next_offset !== null && pagination.next_offset !== undefined
                                ? Number(pagination.next_offset)
                                : conversationsCache.length;
                            conversationsSignature = conversationSignature(conversationsCache);
                            continueSearchLoading = requestedSearch !== '' && conversationsHasMore;
                            const q = $('#wb-chat-search').val();
                            renderConversations(conversationsCache, q);
                        }
                    })
                    .always(function () {
                        conversationsLoadingMore = false;
                        if (continueSearchLoading && requestedSearch === conversationSearchTerm) {
                            window.setTimeout(function () {
                                loadConversations(true);
                            }, 0);
                        }
                    });
            }

            // Background refresh of the conversation list: only the first page is fetched,
            // merged into what is already loaded, and the list is re-rendered only when
            // something actually changed.
            function pollConversations() {
                if (conversationsPolling) return $.Deferred().resolve().promise();
                conversationsPolling = true;
                const requestedSearch = conversationSearchTerm;
                const requestedAssignee = currentAssigneeFilter;
                const requestedStatus = currentStatusFilter;
                const requestedTag = currentTagFilter;
                return $.get(convUrl, { limit: 50, offset: 0, account_id: selectedAccountId, conversation_id: activeConversationId || '', status: requestedStatus || '', tag_id: requestedTag || '', assigned_to: requestedAssignee || '', search: requestedSearch })
                    .done(function (res) {
                        if (requestedSearch !== conversationSearchTerm || requestedAssignee !== currentAssigneeFilter || requestedStatus !== currentStatusFilter || requestedTag !== currentTagFilter) return;
                        if (!res || !res.data || !Array.isArray(res.data.items)) return;
                        const merged = sortConversations(mergeConversations(conversationsCache, res.data.items));
                        const nextSignature = conversationSignature(merged);
                        if (nextSignature === conversationsSignature) return;
                        conversationsSignature = nextSignature;
                        conversationsCache = merged;
                        renderConversations(conversationsCache, $('#wb-chat-search').val());
                    })
                    .always(function () {
                        conversationsPolling = false;
                    });
            }

            function newestCachedMessageId() {
                let newest = 0;
                (messagesCache || []).forEach(function (message) {
                    if (!message || message.__temp) return;
                    const id = Number(message.id);
                    if (!isNaN(id) && id > newest) newest = id;
                });
                return newest;
            }

            // Background refresh of the open thread: asks only for messages newer than the
            // last one on screen, so the poll payload stays tiny and the DOM is rebuilt only
            // when something new arrived.
            function pollMessages() {
                if (activeConversationId === null || messagesPolling) return $.Deferred().resolve().promise();
                const afterId = newestCachedMessageId();
                if (!afterId) return $.Deferred().resolve().promise();
                const requestedConversationId = activeConversationId;
                const url = msgUrlTemplate.replace('__ID__', requestedConversationId);
                messagesPolling = true;
                return $.get(url, { limit: 50, after_id: afterId })
                    .done(function (res) {
                        if (activeConversationId !== requestedConversationId) return;
                        const items = res && res.data && Array.isArray(res.data.items) ? res.data.items : [];
                        if (items.length === 0) return;
                        const nextMessages = mergeMessages(messagesCache, items);
                        settleReconciledSends(nextMessages);
                        const nextSignature = messagesSignatureOf(nextMessages);
                        if (nextSignature === messagesSignature) return;
                        messagesSignature = nextSignature;
                        messagesCache = nextMessages;
                        renderMessages(messagesCache);
                    })
                    .always(function () {
                        messagesPolling = false;
                    });
            }

            function messageClientId(item) {
                if (!item) return '';
                const raw = item.raw;
                if (raw && typeof raw === 'object' && raw.client_id) return String(raw.client_id);
                return item.client_id ? String(item.client_id) : '';
            }

            function mergeMessages(existing, incoming) {
                const byId = {};
                (existing || []).concat(incoming || []).forEach(function (item) {
                    if (!item || item.id === undefined || item.id === null) return;
                    byId[String(item.id)] = item;
                });
                const items = Object.keys(byId).map(function (key) { return byId[key]; });
                const confirmedWamids = new Set(items.filter(function (item) {
                    return !item.__temp && item.wamid;
                }).map(function (item) { return String(item.wamid); }));
                // The server keeps the client id we sent with the message, so a message
                // it has already saved replaces the optimistic copy even when the send
                // response is still in flight (the 3s poll can beat it).
                const confirmedClientIds = new Set(items.filter(function (item) {
                    return !item.__temp;
                }).map(messageClientId).filter(Boolean));
                return items.filter(function (item) {
                    if (item.__temp && item.wamid && confirmedWamids.has(String(item.wamid))) return false;
                    if (item.__temp && item.client_id && confirmedClientIds.has(String(item.client_id))) return false;
                    return true;
                }).sort(function (a, b) {
                    if (!!a.__temp !== !!b.__temp) return a.__temp ? -1 : 1;
                    if (a.__temp && b.__temp) return new Date(b.created_at) - new Date(a.created_at);
                    return Number(b.id) - Number(a.id);
                });
            }

            function loadAssignmentEvents() {
                if (activeConversationId === null || !assignmentEventsUrlTemplate) {
                    assignmentEventsCache = [];
                    return $.Deferred().resolve().promise();
                }

                const requestedConversationId = activeConversationId;
                const url = assignmentEventsUrlTemplate.replace('__ID__', requestedConversationId);
                return $.get(url).done(function (res) {
                    if (activeConversationId !== requestedConversationId) return;
                    const nextEvents = res && res.data && Array.isArray(res.data.events) ? res.data.events : [];
                    const nextSignature = JSON.stringify(nextEvents);
                    if (nextSignature === assignmentEventsSignature) return;
                    assignmentEventsCache = nextEvents;
                    assignmentEventsSignature = nextSignature;
                    renderMessages(messagesCache);
                });
            }

            function bindAssignmentControls() {
                const filter = document.getElementById('wb-assignee-filter');
                if (filter) {
                    filter.addEventListener('change', function () {
                        currentAssigneeFilter = String(filter.value || '');
                        root.dataset.currentAssigneeFilter = currentAssigneeFilter;
                        if (chatIndexUrl && window.history && typeof window.history.replaceState === 'function') {
                            const nextUrl = buildChatIndexUrl({ assigned_to: currentAssigneeFilter || null, conversation_id: activeConversationId });
                            window.history.replaceState(null, '', nextUrl);
                        }
                        loadConversations(false);
                    });
                }

                const assignee = document.getElementById('wb-assignee-select');
                if (!assignee) return;
                assignee.addEventListener('change', function () {
                    if (activeConversationId === null || !assignmentUrlTemplate) return;

                    const requestedConversationId = activeConversationId;
                    const currentConversation = conversationsCache.find(function (conversation) {
                        return Number(conversation.id) === Number(requestedConversationId);
                    });
                    const previousAssigneeId = currentConversation ? currentConversation.assigned_crm_user_id : metaCache && metaCache.conversation ? metaCache.conversation.assigned_crm_user_id : null;
                    const previousValue = previousAssigneeId
                        ? String(previousAssigneeId)
                        : '';
                    const requestedAssigneeId = assignee.value;
                    assignmentSavingConversationId = requestedConversationId;
                    assignee.disabled = true;
                    $.ajax({
                        url: assignmentUrlTemplate.replace('__ID__', requestedConversationId),
                        method: 'PUT',
                        data: { assigned_crm_user_id: requestedAssigneeId || null }
                    }).done(function (res) {
                        if (activeConversationId !== requestedConversationId) return;
                        const selectedOption = assignee.options[assignee.selectedIndex];
                        const assignedUser = assignee.value
                            ? { id: Number(assignee.value), name: selectedOption.textContent }
                            : null;
                        conversationsCache = conversationsCache.map(function (conversation) {
                            if (Number(conversation.id) !== Number(requestedConversationId)) return conversation;
                            conversation.assigned_crm_user_id = assignedUser ? assignedUser.id : null;
                            conversation.assigned_to = assignedUser;
                            return conversation;
                        });
                        assignmentEventsCache = res && res.data && Array.isArray(res.data.events) ? res.data.events : assignmentEventsCache;
                        assignmentEventsSignature = JSON.stringify(assignmentEventsCache);
                        renderConversations(conversationsCache, $('#wb-chat-search').val());
                        renderMessages(messagesCache);
                        loadConversations(false);
                    }).fail(function () {
                        if (activeConversationId === requestedConversationId) {
                            assignee.value = previousValue;
                            showErrorDialog(t.assignmentFailed);
                        }
                    }).always(function () {
                        if (assignmentSavingConversationId === requestedConversationId) assignmentSavingConversationId = null;
                        if (activeConversationId === requestedConversationId) assignee.disabled = false;
                    });
                });
            }

            function loadMessages(loadOlder) {
                if (activeConversationId === null) return $.Deferred().resolve().promise();
                if (loadOlder && (messagesLoadingOlder || !messagesHasMore || !messagesNextBeforeId)) {
                    return $.Deferred().resolve().promise();
                }
                const requestedConversationId = activeConversationId;
                const url = msgUrlTemplate.replace('__ID__', requestedConversationId);
                const requestedBeforeId = loadOlder ? messagesNextBeforeId : null;
                if (loadOlder) {
                    messagesLoadingOlder = true;
                    ensureOlderLoader();
                }
                const box = document.querySelector('.wb-messages');
                const oldScrollHeight = box ? box.scrollHeight : 0;
                const oldScrollTop = box ? box.scrollTop : 0;
                return $.get(url, { limit: 50, before_id: requestedBeforeId || undefined })
                    .done(function (res) {
                        if (activeConversationId !== requestedConversationId) return;
                        if (res && res.data && res.data.items) {
                            const nextMessages = mergeMessages(messagesCache, res.data.items);
                            settleReconciledSends(nextMessages);
                            messagesHasMore = !!res.data.has_more;
                            messagesNextBeforeId = res.data.next_before_id ? Number(res.data.next_before_id) : null;
                            const nextSignature = messagesSignatureOf(nextMessages);

                            // Polling continues to fetch new messages, but does not recreate the
                            // message DOM when nothing changed. This keeps a manually played video
                            // in its current state instead of stopping it every few seconds.
                            if (nextSignature === messagesSignature) return;
                            messagesSignature = nextSignature;
                            messagesCache = nextMessages;
                            renderMessages(messagesCache);
                            if (loadOlder && box) {
                                box.scrollTop = oldScrollTop + (box.scrollHeight - oldScrollHeight);
                            }
                        }
                    })
                    .always(function () {
                        messagesLoadingOlder = false;
                        ensureOlderLoader();
                        if (!loadOlder) fillMessagesViewport();
                    });
            }

            function olderLoaderElement() {
                return document.getElementById('wb-msg-older');
            }

            // The loading indicator and the "start of the conversation" marker live at the
            // top of the thread, above the oldest message on screen.
            function ensureOlderLoader() {
                const box = document.querySelector('.wb-messages');
                if (!box) return null;
                let loader = olderLoaderElement();
                if (!loader) {
                    loader = document.createElement('div');
                    loader.id = 'wb-msg-older';
                    loader.className = 'wb-msg-older';
                    loader.setAttribute('aria-live', 'polite');
                }
                if (box.firstChild !== loader) {
                    box.insertBefore(loader, box.firstChild);
                }
                const ar = currentLocale.indexOf('ar') === 0;
                if (messagesLoadingOlder) {
                    loader.className = 'wb-msg-older is-loading';
                    loader.innerHTML = '<span class="wb-msg-older-spinner" aria-hidden="true"></span><span>'
                        + escapeHtml(ar ? 'بيتم تحميل رسائل أقدم…' : 'Loading older messages…') + '</span>';
                    return loader;
                }
                if (messagesHasMore) {
                    loader.className = 'wb-msg-older';
                    loader.innerHTML = '<span>'
                        + escapeHtml(ar ? 'اسحب لفوق لتحميل رسائل أقدم' : 'Scroll up to load older messages') + '</span>';
                    return loader;
                }
                if ((messagesCache || []).length > 0) {
                    loader.className = 'wb-msg-older is-start';
                    loader.innerHTML = '<span>'
                        + escapeHtml(ar ? 'بداية المحادثة' : 'Start of the conversation') + '</span>';
                    return loader;
                }
                if (loader.parentNode) loader.parentNode.removeChild(loader);
                return null;
            }

            // A short thread does not fill the screen, so there is nothing to scroll and the
            // reader would never reach older messages. Fill the view a couple of pages deep.
            function fillMessagesViewport() {
                const box = document.querySelector('.wb-messages');
                if (!box || !messagesHasMore || messagesLoadingOlder || messagesAutoFillBudget <= 0) return;
                if (box.scrollHeight - box.clientHeight > 120) return;
                messagesAutoFillBudget--;
                loadMessages(true);
            }

            function bindMessagesPagination() {
                const box = document.querySelector('.wb-messages');
                if (!box) return;
                box.addEventListener('scroll', function () {
                    if (box.scrollTop > 160 || !messagesHasMore || messagesLoadingOlder) return;
                    loadMessages(true);
                }, { passive: true });
            }

            function tick() {
                if (isLoading || document.hidden) return;
                isLoading = true;
                const firstLoad = !hasLoadedOnce;
                hasLoadedOnce = true;
                // The list and the open thread refresh every few seconds, but only for what
                // changed: the first page of conversations and messages newer than the last
                // one on screen. Metadata and assignment history change rarely, so they keep
                // a slower cadence instead of loading with every tick.
                const slowRefreshDue = firstLoad || (Date.now() - lastSlowRefreshAt) > 15000;
                if (slowRefreshDue) lastSlowRefreshAt = Date.now();
                $.when(
                    firstLoad ? loadConversations() : pollConversations(),
                    firstLoad ? loadMessages() : pollMessages(),
                    slowRefreshDue ? loadMeta() : $.Deferred().resolve(),
                    slowRefreshDue ? loadAssignmentEvents() : $.Deferred().resolve()
                ).always(function () {
                    isLoading = false;
                });
            }

            function bindSearch() {
                const input = document.getElementById('wb-chat-search');
                if (!input) return;
                let searchTimer = null;
                input.addEventListener('input', function () {
                    conversationSearchTerm = String(input.value || '').trim();
                    if (searchTimer) window.clearTimeout(searchTimer);
                    searchTimer = window.setTimeout(function () {
                        loadConversations(false);
                    }, 250);
                });
            }

            function bindConversationsPagination() {
                const list = document.querySelector('.wb-conv-list');
                if (!list) return;
                list.addEventListener('scroll', function () {
                    if (!conversationsHasMore || conversationsLoadingMore) return;
                    const remaining = list.scrollHeight - list.scrollTop - list.clientHeight;
                    if (remaining > 160) return;
                    loadConversations(true);
                }, { passive: true });
            }

            function bindConversationSelection() {
                const list = document.querySelector('.wb-conv-list');
                if (!list) return;

                list.addEventListener('click', function (event) {
                    const link = event.target && event.target.closest ? event.target.closest('a.wb-conv-item') : null;
                    if (!link || !list.contains(link)) return;

                    let conversationId = null;
                    try {
                        conversationId = new URL(link.href, window.location.origin).searchParams.get('conversation_id');
                    } catch (e) {
                        conversationId = null;
                    }
                    if (!conversationId) return;

                    event.preventDefault();
                    const selected = (conversationsCache || []).find(function (item) {
                        return item && Number(item.id) === Number(conversationId);
                    }) || {
                        id: conversationId,
                        wa_id: link.dataset.waId || '',
                        display_name: link.dataset.displayName || '',
                        profile_pic: link.dataset.profilePic || ''
                    };
                    selectConversation(conversationId, selected, true);
                });

                window.addEventListener('popstate', function () {
                    const conversationId = getUrlConversationId();
                    if (!conversationId || Number(conversationId) === activeConversationId) return;
                    const selected = (conversationsCache || []).find(function (item) {
                        return item && Number(item.id) === Number(conversationId);
                    });
                    selectConversation(conversationId, selected || {}, false);
                });
            }

            function bindConversationTabs() {
                const tabsContainer = document.getElementById('wb-conversation-tabs');
                const tabs = Array.from(document.querySelectorAll('[data-conversation-filter]'));
                const chatTagTabs = Array.from(document.querySelectorAll('[data-tag-filter]'));
                if (!tabs.length) return;

                if (tabsContainer) {
                    tabsContainer.addEventListener('wheel', function (event) {
                        if (tabsContainer.scrollWidth <= tabsContainer.clientWidth) return;
                        const movement = Math.abs(event.deltaX) > Math.abs(event.deltaY)
                            ? event.deltaX
                            : event.deltaY;
                        if (!movement) return;
                        event.preventDefault();
                        tabsContainer.scrollLeft += movement;
                    }, { passive: false });
                }

                function updateTabs() {
                    tabs.forEach(function (tab) {
                        const active = tab.getAttribute('data-conversation-filter') === currentConversationFilter;
                        tab.classList.toggle('is-active', active);
                        tab.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });

                    chatTagTabs.forEach(function (tab) {
                        const active = tab.getAttribute('data-tag-filter') === currentTagFilter;
                        tab.classList.toggle('is-active', active);
                        tab.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });

                }

                updateTabs();

                tabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        const nextFilter = tab.getAttribute('data-conversation-filter') || 'all';
                        if (nextFilter === currentConversationFilter) return;

                        currentConversationFilter = nextFilter;
                        currentStatusFilter = nextFilter === 'open'
                            ? 'open'
                            : (nextFilter === 'closed' ? 'resolved' : '');
                        currentTagFilter = '';
                        root.dataset.currentStatusFilter = currentStatusFilter;
                        root.dataset.currentTagFilter = '';
                        updateTabs();

                        const list = document.querySelector('.wb-conv-list');
                        if (list) {
                            list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.loading) + '</div>';
                        }

                        if (chatIndexUrl && window.history && typeof window.history.replaceState === 'function') {
                            const nextUrl = buildChatIndexUrl({
                                filter: currentConversationFilter === 'all' ? null : currentConversationFilter,
                                status: currentStatusFilter || null,
                                tag_id: null,
                                conversation_id: null,
                                wa_id: null
                            });
                            window.history.replaceState(null, '', nextUrl);
                        }

                        loadConversations(false);
                    });
                });

                chatTagTabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        const nextTagId = tab.getAttribute('data-tag-filter') || '';
                        currentTagFilter = nextTagId === currentTagFilter ? '' : nextTagId;
                        root.dataset.currentTagFilter = currentTagFilter;
                        updateTabs();

                        const list = document.querySelector('.wb-conv-list');
                        if (list) {
                            list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.loading) + '</div>';
                        }

                        if (chatIndexUrl && window.history && typeof window.history.replaceState === 'function') {
                            const nextUrl = buildChatIndexUrl({
                                tag_id: currentTagFilter || null,
                                conversation_id: null,
                                wa_id: null
                            });
                            window.history.replaceState(null, '', nextUrl);
                        }

                        loadConversations(false);
                    });
                });

                const activeChatTagTab = chatTagTabs.find(function (tab) {
                    return tab.getAttribute('data-tag-filter') === currentTagFilter;
                });
                if (activeChatTagTab) {
                    activeChatTagTab.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                }

            }

            function openQuickRepliesPanel() {
                const panel = document.getElementById('wb-qr-panel');
                if (!panel) return;
                panel.style.display = '';
                const search = document.getElementById('wb-qr-search');
                if (search) {
                    search.value = '';
                    search.focus();
                }
                renderQuickRepliesList(quickRepliesCache, '');
                loadQuickReplies(false);
            }

            function closeQuickRepliesPanel() {
                const panel = document.getElementById('wb-qr-panel');
                if (!panel) return;
                panel.style.display = 'none';
            }

            function renderQuickRepliesList(items, query) {
                const list = document.getElementById('wb-qr-list');
                if (!list) return;
                const q = query ? String(query).trim().toLowerCase() : '';
                const filtered = (items || []).filter(function (it) {
                    if (!q) return true;
                    const t = (it.title ? String(it.title) : '') + ' ' + (it.shortcut ? String(it.shortcut) : '') + ' ' + (it.body ? String(it.body) : '');
                    return t.toLowerCase().indexOf(q) !== -1;
                }).slice(0, 20);

                if (!filtered || filtered.length === 0) {
                    list.innerHTML = '<div class="wb-empty">' + (currentLocale.indexOf('ar') === 0 ? 'لا توجد ردود سريعة' : 'No quick replies') + '</div>';
                    return;
                }

                let html = '';
                filtered.forEach(function (it) {
                    const id = Number(it.id);
                    const title = it && it.title ? String(it.title) : '';
                    const shortcut = it && it.shortcut ? String(it.shortcut) : '';
                    const body = it && it.body ? String(it.body) : '';
                    html += '<div class="wb-qr-item" data-qr-id="' + escapeHtml(id) + '">';
                    html += '<div class="wb-qr-title">';
                    if (shortcut) {
                        html += '<span class="wb-qr-shortcut">' + escapeHtml(shortcut) + '</span>';
                    }
                    html += '<span>' + escapeHtml(title) + '</span>';
                    html += '</div>';
                    html += '<div class="wb-qr-body">' + escapeHtml(body) + '</div>';
                    html += '</div>';
                });
                list.innerHTML = html;
            }

            function loadQuickReplies(force) {
                if (!quickRepliesUrl) return;
                if (quickRepliesLoaded && !force) return;
                $.get(quickRepliesUrl, { limit: 200 })
                    .done(function (res) {
                        quickRepliesCache = res && res.data && res.data.items ? res.data.items : [];
                        quickRepliesLoaded = true;
                        const search = document.getElementById('wb-qr-search');
                        renderQuickRepliesList(quickRepliesCache, search ? search.value : '');
                    })
                    .fail(function () {
                        const list = document.getElementById('wb-qr-list');
                        if (list) list.innerHTML = '<div class="wb-empty">' + (currentLocale.indexOf('ar') === 0 ? 'حصل خطأ أثناء تحميل الردود السريعة' : 'Failed to load quick replies') + '</div>';
                    });
            }

            function isTouchUi() {
                if (window.matchMedia && window.matchMedia('(hover: none), (pointer: coarse)').matches) return true;
                return window.innerWidth <= 768;
            }

            function openOffersPanel() {
                const panel = document.getElementById('wb-offers-panel');
                if (!panel) return;
                panel.style.display = '';
                document.body.classList.add('wb-offers-sheet-open');
                const search = document.getElementById('wb-offers-search');
                if (search) {
                    search.value = '';
                    // On a phone, focusing the search field throws the keyboard over the
                    // list before the user has even seen it.
                    if (!isTouchUi()) search.focus();
                }
                renderOffersList(offersCache, '');
                loadOffers(true);
            }

            function closeOffersPanel() {
                const panel = document.getElementById('wb-offers-panel');
                if (panel) panel.style.display = 'none';
                document.body.classList.remove('wb-offers-sheet-open');
            }

            function renderOffersList(items, query) {
                const list = document.getElementById('wb-offers-list');
                if (!list) return;
                const q = query ? String(query).trim().toLowerCase() : '';
                const filtered = (items || []).filter(function (it) {
                    if (!q) return true;
                    const s = (it.name || '') + ' ' + (it.description || '');
                    return s.toLowerCase().indexOf(q) !== -1;
                });
                if (!filtered.length) {
                    if (!q && !offersLoaded) {
                        list.innerHTML = '<div class="wb-offers-loading" role="status">' +
                            '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' +
                            '<span>' + (currentLocale.indexOf('ar') === 0 ? 'جارٍ تحميل المنتجات والعروض…' : 'Loading products and offers…') + '</span>' +
                            '</div>';
                        return;
                    }
                    list.innerHTML = '<div class="wb-empty">' + (currentLocale.indexOf('ar') === 0 ? 'لا توجد منتجات أو عروض متاحة' : 'No available products or offers') + '</div>';
                    return;
                }
                list.innerHTML = filtered.map(function (offer) {
                    const desc = offer.description ? (offer.description.length > 60 ? offer.description.slice(0, 60) + '…' : offer.description) : '';
                    return '<button type="button" class="wb-offer-item" data-offer-id="' + Number(offer.id) + '" aria-label="' + escapeHtml(offer.name || '') + '">' +
                        '<img class="wb-offer-item-img" src="' + escapeHtml(offer.image_url || '') + '" alt="" loading="lazy">' +
                        '<div class="wb-offer-item-info">' +
                        '<div class="wb-offer-item-name">' + escapeHtml(offer.name || '') + '</div>' +
                        '<div class="wb-offer-item-price">' + offerPriceHtml(offer) + '</div>' +
                        (offer.ends_at ? '<div class="wb-offer-item-date">' + escapeHtml(offer.ends_at) + '</div>' : '') +
                        (desc ? '<div class="wb-offer-item-desc">' + escapeHtml(desc) + '</div>' : '') +
                        '</div>' +
                        '<span class="wb-offer-item-pick" aria-hidden="true"><i class="fal fa-plus"></i></span>' +
                        '</button>';
                }).join('');
            }

            function offerAmountText(offer, value, formatted) {
                if (formatted) return formatted;
                if (value === null || value === undefined) return '';
                const symbol = offer.currency_symbol ? ' ' + offer.currency_symbol : '';
                return Number(value).toLocaleString(currentLocale, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + symbol;
            }

            function offerPriceText(offer) {
                const label = currentLocale.indexOf('ar') === 0 ? 'السعر: ' : 'Price: ';
                if (offer.price === null || offer.price === undefined) return currentLocale.indexOf('ar') === 0 ? 'السعر غير محدد' : 'Price unavailable';
                const amount = offer.has_active_discount
                    ? offerAmountText(offer, offer.final_price, offer.final_price_formatted)
                    : offerAmountText(offer, offer.price, offer.price_formatted);
                return label + amount;
            }

            function offerPriceHtml(offer) {
                const original = offer.has_active_discount
                    ? '<del>' + escapeHtml(offerAmountText(offer, offer.price, offer.price_formatted)) + '</del> ' : '';
                return original + '<span>' + escapeHtml(offerPriceText(offer)) + '</span>';
            }

            let offersLoading = false;
            function loadOffers(force) {
                if (!offersUrl || offersLoading || (offersLoaded && !force)) return;
                offersLoading = true;
                offersCache = [];
                function loadPage(page) {
                    $.get(offersUrl, { available_only: 1, page: page }, null, 'json')
                        .done(function (res) {
                            const data = res && res.data ? res.data : {};
                            offersCache = offersCache.concat(data.items || []);
                            if (data.pagination && page < data.pagination.last_page) {
                                loadPage(page + 1);
                                return;
                            }
                            offersLoaded = true;
                            offersLoading = false;
                            const search = document.getElementById('wb-offers-search');
                            renderOffersList(offersCache, search ? search.value : '');
                        })
                        .fail(function () {
                            offersLoading = false;
                            offersLoaded = false;
                            const list = document.getElementById('wb-offers-list');
                            if (list) list.innerHTML = '<div class="wb-empty" role="alert">' + (currentLocale.indexOf('ar') === 0 ? 'فشل تحميل المنتجات والعروض' : 'Failed to load products and offers') + '</div>';
                        });
                }
                loadPage(1);
            }

            function setPendingOffer(offer) {
                pendingOffer = offer;
                const bar = document.getElementById('wb-offer-bar');
                const img = document.getElementById('wb-offer-bar-img');
                const name = document.getElementById('wb-offer-bar-name');
                const date = document.getElementById('wb-offer-bar-date');
                if (!bar) return;
                if (img) { img.src = offer.image_url || ''; img.alt = offer.name || ''; }
                if (name) name.textContent = offer.name || '';
                if (date) date.textContent = [offerPriceText(offer), offer.is_offer ? offer.ends_at : ''].filter(Boolean).join(' · ');
                const hint = document.getElementById('wb-offer-bar-hint');
                if (hint) hint.textContent = currentLocale.indexOf('ar') === 0
                    ? 'تم اختيار العرض — اضغط إرسال'
                    : 'Offer selected - tap send';
                bar.style.display = '';
            }

            function clearPendingOffer() {
                pendingOffer = null;
                const bar = document.getElementById('wb-offer-bar');
                if (bar) bar.style.display = 'none';
                const hint = document.getElementById('wb-offer-bar-hint');
                if (hint) hint.textContent = '';
                const img = document.getElementById('wb-offer-bar-img');
                if (img) img.src = '';
            }

            const windowText = JSON.parse(root.dataset.windowMessages || '{}');
            let serviceWindow = null;
            let serviceWindowOffset = 0;
            let templateItems = [];
            let templatesConversationId = null;
            let templateSending = false;
            let templateCatalogRequest = 0;

            function updateServiceWindow(windowState) {
                serviceWindow = windowState || null;
                serviceWindowOffset = serviceWindow ? new Date(serviceWindow.server_now).getTime() - Date.now() : 0;
                renderServiceWindow();
            }

            function isReplyWindowOpen() {
                return !!serviceWindow && serviceWindow.is_open && new Date(serviceWindow.expires_at).getTime() > Date.now() + serviceWindowOffset;
            }

            function renderServiceWindow() {
                const status = document.getElementById('wb-window-status');
                const timer = document.getElementById('wb-window-timer');
                const open = document.getElementById('wb-template-open');
                if (!status || !timer) return;
                let label = windowText.loading;
                timer.textContent = '';
                if (serviceWindow) {
                    if (isReplyWindowOpen()) {
                        const expiry = new Date(serviceWindow.expires_at);
                        label = windowText.open;
                        const remaining = Math.max(0, Math.floor((expiry.getTime() - Date.now() - serviceWindowOffset) / 1000));
                        timer.textContent = [Math.floor(remaining / 3600), Math.floor(remaining / 60) % 60, remaining % 60].map(function (part) { return String(part).padStart(2, '0'); }).join(':');
                    } else {
                        label = windowText.closed;
                    }
                }
                if (status.textContent !== label) status.textContent = label;
                const replyAvailable = !!activeConversationId && isReplyWindowOpen();
                const windowClosed = !!activeConversationId && !!serviceWindow && !replyAvailable;
                const form = document.querySelector('form.wb-composer-form');
                const opening = document.getElementById('wb-template-opening');
                const panel = document.getElementById('wb-template-panel');
                if (form) form.hidden = !replyAvailable;
                if (opening) opening.hidden = !windowClosed;
                if (!windowClosed && panel && !panel.hidden) {
                    const restoreFocus = panel.contains(document.activeElement);
                    panel.hidden = true;
                    if (open) open.setAttribute('aria-expanded', 'false');
                    if (restoreFocus && replyAvailable) document.getElementById('wb-composer-input').focus();
                }
                if (!replyAvailable) {
                    ['wb-emoji-picker', 'wb-composer-tools-menu'].forEach(function (id) {
                        const menu = document.getElementById(id);
                        if (menu) {
                            menu.classList.remove('is-open');
                            menu.setAttribute('aria-hidden', 'true');
                        }
                    });
                    ['wb-emoji-btn', 'wb-composer-tools-btn'].forEach(function (id) {
                        const button = document.getElementById(id);
                        if (button) button.setAttribute('aria-expanded', 'false');
                    });
                }
                if (open) open.disabled = !windowClosed;
            }

            function ensureReplyWindow() {
                if (isReplyWindowOpen()) return true;
                if (serviceWindow) openTemplatePanel();
                else loadMeta();
                return false;
            }

            function renderTemplateFields() {
                const select = document.getElementById('wb-template-select');
                const template = templateItems[Number(select.value)];
                const fields = document.getElementById('wb-template-fields');
                fields.innerHTML = '';
                document.getElementById('wb-template-confirm').checked = false;
                document.getElementById('wb-template-preview').textContent = template ? template.text : '';
                document.getElementById('wb-template-send').disabled = !template || templateSending;
                if (!template) return;
                template.fields.forEach(function (field, index) {
                    const label = document.createElement('label');
                    label.className = 'form-label';
                    label.htmlFor = 'wb-template-param-' + index;
                    label.textContent = windowText.variable + ' (' + field.component + ': ' + field.key + ')';
                    const input = document.createElement('input');
                    input.id = label.htmlFor;
                    input.className = 'form-control mb-2';
                    input.required = true;
                    input.maxLength = 1024;
                    input.setAttribute('aria-describedby', 'wb-template-preview');
                    fields.append(label, input);
                });
            }

            function openTemplatePanel() {
                if (!activeConversationId || !serviceWindow || isReplyWindowOpen() || templateSending) return;
                const requestedId = activeConversationId;
                const requestId = ++templateCatalogRequest;
                const panel = document.getElementById('wb-template-panel');
                const result = document.getElementById('wb-template-result');
                panel.hidden = false;
                panel.setAttribute('aria-busy', 'true');
                document.getElementById('wb-template-open').setAttribute('aria-expanded', 'true');
                result.textContent = windowText.loading;
                document.getElementById('wb-template-send').disabled = true;
                templateItems = [];
                templatesConversationId = null;
                document.getElementById('wb-template-select').innerHTML = '';
                renderTemplateFields();
                $.get(root.dataset.templatesUrlTemplate.replace('__ID__', requestedId))
                    .done(function (res) {
                        if (activeConversationId !== requestedId || requestId !== templateCatalogRequest) return;
                        templateItems = res && res.data && Array.isArray(res.data.items) ? res.data.items : [];
                        templatesConversationId = requestedId;
                        const select = document.getElementById('wb-template-select');
                        templateItems.forEach(function (item, index) {
                            const option = document.createElement('option');
                            option.value = String(index);
                            option.textContent = item.name + ' · ' + item.language + ' · ' + item.category;
                            select.append(option);
                        });
                        result.textContent = templateItems.length ? '' : windowText.empty;
                        renderTemplateFields();
                        select.focus();
                    }).fail(function (xhr) {
                        if (activeConversationId === requestedId && requestId === templateCatalogRequest) result.textContent = getAjaxErrorMessage(xhr);
                    }).always(function () {
                        if (activeConversationId === requestedId && requestId === templateCatalogRequest) panel.removeAttribute('aria-busy');
                    });
            }

            function closeTemplatePanel() {
                if (templateSending) return;
                document.getElementById('wb-template-panel').hidden = true;
                document.getElementById('wb-template-open').setAttribute('aria-expanded', 'false');
                document.getElementById('wb-template-open').focus();
            }

            document.getElementById('wb-template-refresh').addEventListener('click', openTemplatePanel);

            document.getElementById('wb-template-open').addEventListener('click', openTemplatePanel);
            document.getElementById('wb-template-close').addEventListener('click', closeTemplatePanel);
            document.getElementById('wb-template-select').addEventListener('change', renderTemplateFields);
            document.getElementById('wb-template-panel').addEventListener('keydown', function (event) {
                if (event.key === 'Escape') closeTemplatePanel();
            });
            document.getElementById('wb-template-form').addEventListener('submit', function (event) {
                event.preventDefault();
                if (templateSending || templatesConversationId !== activeConversationId) return;
                const selected = document.getElementById('wb-template-select');
                const template = templateItems[Number(selected.value)];
                if (!template || !document.getElementById('wb-template-confirm').checked) return;
                const requestedId = activeConversationId;
                const parameters = template.fields.map(function (_, index) { return document.getElementById('wb-template-param-' + index).value; });
                templateSending = true;
                document.getElementById('wb-template-send').disabled = true;
                const result = document.getElementById('wb-template-result');
                result.textContent = windowText.loading;
                $.post(root.dataset.templatesUrlTemplate.replace('__ID__', requestedId), {
                    template_name: template.name, language: template.language, parameters: parameters, confirm_charges: 1
                }).done(function () {
                    if (activeConversationId !== requestedId) return;
                    result.textContent = windowText.sent;
                    document.getElementById('wb-template-confirm').checked = false;
                    tick();
                }).fail(function (xhr) {
                    if (activeConversationId === requestedId) result.textContent = getAjaxErrorMessage(xhr);
                }).always(function () {
                    templateSending = false;
                    if (activeConversationId === requestedId) document.getElementById('wb-template-send').disabled = false;
                });
            });
            window.setInterval(renderServiceWindow, 1000);

            function sendMessageAjax(text, quickReplyId = null, clientId = null) {
                if (!ensureReplyWindow()) return $.Deferred().reject({ responseJSON: { message: serviceWindow ? windowText.closed_error : windowText.checking } }).promise();
                if (!sendMessageUrl || activeConversationId === null) return $.Deferred().reject().promise();
                const toInput = document.querySelector('form.wb-composer-form input[name="to"]');
                const to = toInput ? String(toInput.value || '').trim() : '';
                const body = String(text || '').trim();
                if (!to || !body) return $.Deferred().reject().promise();
                const replyToInput = document.querySelector('form.wb-composer-form input[name="reply_to_wamid"]');
                const replyTo = replyToInput ? String(replyToInput.value || '').trim() : '';
                return $.ajax({
                    url: sendMessageUrl,
                    type: 'POST',
                    data: { account_id: selectedAccountId, to: to, message: body, reply_to_wamid: replyTo, quick_reply_id: quickReplyId, client_id: clientId || undefined }
                });
            }

            let sendsInProgress = 0;

            function setSendButtonLoading(busy) {
                sendsInProgress = Math.max(0, sendsInProgress + (busy ? 1 : -1));
                const button = document.querySelector('.wb-send-btn');
                if (!button) return;
                const loading = sendsInProgress > 0;
                button.setAttribute('aria-busy', String(loading));
                button.setAttribute('aria-disabled', String(loading));
                button.setAttribute('aria-label', currentLocale.indexOf('ar') === 0
                    ? (loading ? 'جارٍ الإرسال' : 'إرسال الرسالة')
                    : (loading ? 'Sending' : 'Send message'));
                button.innerHTML = loading
                    ? '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>'
                    : '<i class="fal fa-paper-plane" aria-hidden="true"></i>';
            }

            // A send stays pending until the message is known to be saved — the send
            // response, the message list, or the timeout guard can tell us first, and
            // whichever gets there releases the button and the upload state.
            let composerSending = false;
            const pendingSends = {};

            function newClientId() {
                return 'c_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
            }

            function registerPendingSend(clientId, onSettle) {
                if (clientId) {
                    pendingSends[clientId] = { onSettle: typeof onSettle === 'function' ? onSettle : null };
                }
                composerSending = true;
            }

            function settlePendingSend(clientId) {
                const entry = clientId ? pendingSends[clientId] : null;
                if (!entry) return false;
                delete pendingSends[clientId];
                if (entry.onSettle) {
                    try { entry.onSettle(); } catch (error) { }
                }
                composerSending = Object.keys(pendingSends).length > 0;
                return true;
            }

            function settleReconciledSends(items) {
                const pending = Object.keys(pendingSends);
                if (!pending.length) return;
                const confirmed = new Set((items || []).filter(function (item) {
                    return item && !item.__temp;
                }).map(messageClientId).filter(Boolean));
                pending.forEach(function (clientId) {
                    if (confirmed.has(String(clientId))) settlePendingSend(clientId);
                });
            }

            let mediaUploadsInProgress = 0;

            function setMediaUploadStatus(busy) {
                setSendButtonLoading(busy);
                mediaUploadsInProgress = Math.max(0, mediaUploadsInProgress + (busy ? 1 : -1));
                const status = document.getElementById('wb-upload-status');
                if (status) status.hidden = mediaUploadsInProgress === 0;
            }

            async function prepareOfferImage(imageUrl) {
                const response = await fetch(imageUrl);
                if (!response.ok) {
                    throw new Error(currentLocale.indexOf('ar') === 0 ? 'تعذر تحميل صورة المنتج' : 'Could not load the product image');
                }
                const blob = await response.blob();
                const objectUrl = URL.createObjectURL(blob);
                try {
                    const image = new Image();
                    await new Promise(function (resolve, reject) {
                        image.onload = resolve;
                        image.onerror = function () {
                            reject(new Error(currentLocale.indexOf('ar') === 0 ? 'تعذر قراءة صورة المنتج' : 'Could not read the product image'));
                        };
                        image.src = objectUrl;
                    });
                    const canvas = document.createElement('canvas');
                    const scale = Math.min(1, 2048 / Math.max(image.naturalWidth, image.naturalHeight));
                    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
                    canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
                    const context = canvas.getContext('2d');
                    context.fillStyle = '#ffffff';
                    context.fillRect(0, 0, canvas.width, canvas.height);
                    context.drawImage(image, 0, 0, canvas.width, canvas.height);
                    const jpeg = await new Promise(function (resolve) {
                        canvas.toBlob(resolve, 'image/jpeg', 0.9);
                    });
                    if (!jpeg) {
                        throw new Error(currentLocale.indexOf('ar') === 0 ? 'تعذر تجهيز صورة المنتج' : 'Could not prepare the product image');
                    }
                    return new File([jpeg], 'product.jpg', { type: 'image/jpeg' });
                } finally {
                    URL.revokeObjectURL(objectUrl);
                }
            }

            function sendMediaAjax(file, caption, forceType, clientId = null) {
                if (!ensureReplyWindow()) return $.Deferred().reject({ responseJSON: { message: serviceWindow ? windowText.closed_error : windowText.checking } }).promise();
                if (!mediaUrl || activeConversationId === null) return $.Deferred().reject().promise();
                const toInput = document.querySelector('form.wb-composer-form input[name="to"]');
                const to = toInput ? String(toInput.value || '').trim() : '';
                if (!to || !file) return $.Deferred().reject().promise();
                const replyToInput = document.querySelector('form.wb-composer-form input[name="reply_to_wamid"]');
                const replyTo = replyToInput ? String(replyToInput.value || '').trim() : '';

                const fd = new FormData();
                if (Number.isInteger(selectedAccountId) && selectedAccountId > 0) {
                    fd.append('account_id', String(selectedAccountId));
                }
                fd.append('to', to);
                fd.append('file', file);
                if (caption && String(caption).trim()) {
                    fd.append('caption', String(caption).trim());
                }
                if (forceType) {
                    fd.append('force_type', String(forceType));
                }
                if (replyTo) {
                    fd.append('reply_to_wamid', replyTo);
                }
                if (clientId) {
                    fd.append('client_id', String(clientId));
                }

                return $.ajax({
                    url: mediaUrl,
                    type: 'POST',
                    data: fd,
                    contentType: false,
                    processData: false
                });
            }

            function buildOptimisticMediaMessage(file, caption, forceType, clientId = null) {
                const normalizedType = forceType
                    ? String(forceType).trim().toLowerCase()
                    : (file && file.type ? String(file.type).toLowerCase() : '');
                let type = 'document';
                if (normalizedType === 'audio' || normalizedType.indexOf('audio/') === 0) {
                    type = 'audio';
                } else if (normalizedType === 'image' || normalizedType.indexOf('image/') === 0) {
                    type = 'image';
                } else if (normalizedType === 'video' || normalizedType.indexOf('video/') === 0) {
                    type = 'video';
                }

                const trimmedCaption = caption && String(caption).trim() ? String(caption).trim() : '';
                let body = trimmedCaption || null;
                if (type === 'document' && !body && file && file.name) {
                    body = String(file.name);
                }

                return {
                    id: 'temp_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8),
                    client_id: clientId,
                    conversation_id: activeConversationId,
                    direction: 'out',
                    type: type,
                    message_status: 'uploading',
                    body: body,
                    created_at: new Date().toISOString(),
                    wa_timestamp: null,
                    sender_admin_name: '',
                    raw: (function () {
                        const replyToInput = document.querySelector('form.wb-composer-form input[name="reply_to_wamid"]');
                        const replyTo = replyToInput ? String(replyToInput.value || '').trim() : '';
                        return replyTo ? { reply_to_message_id: replyTo } : null;
                    })(),
                    __temp: true,
                };
            }

            function setReplyToMessage(msg) {
                if (!msg) return;
                const wamid = msg && msg.wamid ? String(msg.wamid).trim() : '';
                if (!wamid) {
                    showInfoDialog(currentLocale.indexOf('ar') === 0
                        ? 'لا يمكن الرد على هذه الرسالة — معرّف الرسالة غير متوفر.'
                        : 'Cannot reply to this message — message ID is not available.');
                    return;
                }

                currentReplyToWamid = wamid;
                const input = document.querySelector('form.wb-composer-form input[name="reply_to_wamid"]');
                if (input) input.value = currentReplyToWamid;

                const bar = document.getElementById('wb-reply-bar');
                const titleEl = document.getElementById('wb-reply-title');
                const snippetEl = document.getElementById('wb-reply-snippet');
                if (titleEl) {
                    titleEl.textContent = msg.direction === 'out'
                        ? (currentLocale.indexOf('ar') === 0 ? 'رد على: أنت' : 'Reply to: You')
                        : (currentLocale.indexOf('ar') === 0 ? 'رد على: العميل' : 'Reply to: Customer');
                }
                if (snippetEl) {
                    const preview = msg.type && String(msg.type).trim().toLowerCase() !== 'text'
                        ? mediaPreviewLabel(msg.type)
                        : (msg.body ? String(msg.body) : '');
                    snippetEl.textContent = preview || (currentLocale.indexOf('ar') === 0 ? 'رسالة' : 'Message');
                }
                if (bar) bar.style.display = '';

                focusComposerIfDesktop();
            }

            function clearReplyToMessage() {
                currentReplyToWamid = '';
                const input = document.querySelector('form.wb-composer-form input[name="reply_to_wamid"]');
                if (input) input.value = '';
                const bar = document.getElementById('wb-reply-bar');
                if (bar) bar.style.display = 'none';
            }

            function bindReplyBar() {
                const closeBtn = document.getElementById('wb-reply-close');
                if (closeBtn) closeBtn.addEventListener('click', clearReplyToMessage);
            }

            function getGlobalAudioElements() {
                return {
                    wrap: document.getElementById('wb-audio-player'),
                    audio: document.getElementById('wb-global-audio'),
                    title: document.getElementById('wb-audio-player-title'),
                    close: document.getElementById('wb-audio-player-close'),
                    speedBtns: document.querySelectorAll('.wb-audio-speed-btn')
                };
            }

            function syncGlobalAudioMessageButtons() {
                const els = getGlobalAudioElements();
                const activeMessageId = els.audio ? els.audio.dataset.messageId || '' : '';
                const isPlaying = els.audio ? !els.audio.paused && !els.audio.ended : false;
                document.querySelectorAll('.wb-audio-message-btn[data-message-id]').forEach(function (button) {
                    const active = activeMessageId && button.getAttribute('data-message-id') === activeMessageId;
                    button.classList.toggle('is-active', !!active);
                    const icon = button.querySelector('i');
                    if (icon) {
                        icon.classList.toggle('fa-play', !(active && isPlaying));
                        icon.classList.toggle('fa-pause', active && isPlaying);
                    }
                });
            }

            function playAudioInGlobalPlayer(messageId, src, title) {
                const els = getGlobalAudioElements();
                if (!els.wrap || !els.audio || !src) return;
                const nextMessageId = String(messageId || '');
                const nextSrc = String(src || '');
                const isSameAudio = els.audio.dataset.messageId === nextMessageId && els.audio.getAttribute('src') === nextSrc;

                els.wrap.classList.add('is-visible');
                if (els.title) {
                    els.title.textContent = title || audioPlayerTitleForCurrentConversation();
                }

                if (isSameAudio) {
                    if (els.audio.paused || els.audio.ended) {
                        const promise = els.audio.play();
                        if (promise && typeof promise.catch === 'function') promise.catch(function () { });
                    } else {
                        els.audio.pause();
                    }
                    syncGlobalAudioMessageButtons();
                    return;
                }

                els.audio.dataset.messageId = nextMessageId;
                els.audio.setAttribute('src', nextSrc);
                els.audio.playbackRate = parseFloat(localStorage.getItem('wb_audio_speed') || '1') || 1;
                if (els.speedBtns) {
                    els.speedBtns.forEach(function (btn) {
                        btn.classList.toggle('is-active', parseFloat(btn.getAttribute('data-speed')) === els.audio.playbackRate);
                    });
                }
                els.audio.load();
                const promise = els.audio.play();
                if (promise && typeof promise.catch === 'function') promise.catch(function () { });
                syncGlobalAudioMessageButtons();
            }

            function closeGlobalAudioPlayer() {
                const els = getGlobalAudioElements();
                if (!els.wrap || !els.audio) return;
                els.audio.pause();
                els.audio.removeAttribute('src');
                els.audio.dataset.messageId = '';
                els.audio.load();
                els.wrap.classList.remove('is-visible');
                syncGlobalAudioMessageButtons();
            }

            function bindGlobalAudioPlayer() {
                const els = getGlobalAudioElements();
                if (!els.audio) return;
                ['play', 'pause', 'ended'].forEach(function (eventName) {
                    els.audio.addEventListener(eventName, syncGlobalAudioMessageButtons);
                });
                if (els.close) {
                    els.close.addEventListener('click', closeGlobalAudioPlayer);
                }
                if (els.speedBtns && els.speedBtns.length) {
                    els.speedBtns.forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            const speed = parseFloat(btn.getAttribute('data-speed')) || 1;
                            els.audio.playbackRate = speed;
                            localStorage.setItem('wb_audio_speed', String(speed));
                            els.speedBtns.forEach(function (b) {
                                b.classList.toggle('is-active', parseFloat(b.getAttribute('data-speed')) === speed);
                            });
                        });
                    });
                    const saved = parseFloat(localStorage.getItem('wb_audio_speed') || '1') || 1;
                    els.audio.playbackRate = saved;
                    els.speedBtns.forEach(function (b) {
                        b.classList.toggle('is-active', parseFloat(b.getAttribute('data-speed')) === saved);
                    });
                }
            }

            function showShareDialog(message) {
                showInfoDialog(currentLocale.indexOf('ar') === 0 ? 'مشاركة الرسالة: ' + (message.body || message.mediaCaption || message.docFilename || '') : 'Share message: ' + (message.body || message.mediaCaption || message.docFilename || ''));
            }

            function showForwardDialog(message) {
                showInfoDialog(currentLocale.indexOf('ar') === 0 ? 'إعادة توجيه الرسالة: ' + (message.body || message.mediaCaption || message.docFilename || '') : 'Forward message: ' + (message.body || message.mediaCaption || message.docFilename || ''));
            }

            function copyMessage(message) {
                const textToCopy = message.body || message.mediaCaption || message.docFilename || '';
                if (textToCopy) {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(textToCopy);
                    } else {
                        const textArea = document.createElement('textarea');
                        textArea.value = textToCopy;
                        textArea.style.position = 'absolute';
                        textArea.style.left = '-999999px';
                        document.body.appendChild(textArea);
                        textArea.focus();
                        textArea.select();
                        try {
                            document.execCommand('copy');
                        } catch (err) {
                            console.error('Failed to copy text:', err);
                        }
                        document.body.removeChild(textArea);
                    }
                    showInfoDialog(currentLocale.indexOf('ar') === 0 ? 'تم نسخ الرسالة' : 'Message copied');
                }
            }

            function editMessage(message) {
                showInfoDialog(currentLocale.indexOf('ar') === 0 ? 'تعديل الرسالة: ' + (message.body || message.mediaCaption || message.docFilename || '') : 'Edit message: ' + (message.body || message.mediaCaption || message.docFilename || ''));
            }

            function showMessageOptions(messageId) {
                showInfoDialog(currentLocale.indexOf('ar') === 0 ? 'خيارات إضافية للرسالة: ' + messageId : 'Additional options for message: ' + messageId);
            }

            function bindMessageActions() {
                const box = document.querySelector('.wb-messages');
                if (!box) return;
                box.addEventListener('click', function (e) {
                    const target = e.target && e.target.closest ? e.target.closest('[data-action]') : null;
                    if (!target) {
                        closeMessageActions();
                        return;
                    }
                    const action = target.getAttribute('data-action');
                    if (action === 'view-image') {
                        const image = target.querySelector('img');
                        const viewer = document.getElementById('wb-image-viewer');
                        const preview = document.getElementById('wb-image-viewer-image');
                        if (!image || !viewer || !preview) return;
                        preview.src = image.currentSrc || image.src;
                        preview.alt = image.alt;
                        viewer.showModal();
                        return;
                    }
                    if (action === 'play-audio') {
                        playAudioInGlobalPlayer(
                            target.getAttribute('data-message-id'),
                            target.getAttribute('data-audio-src'),
                            target.getAttribute('data-audio-title')
                        );
                        return;
                    }
                    if (action === 'reply') {
                        if (target.disabled || target.hasAttribute('disabled')) return;
                        const messageId = target.getAttribute('data-message-id');
                        if (!messageId) return;
                        const msg = (messagesCache || []).find(function (m) { return m && String(m.id) === String(messageId); }) || (target.dataset.wamid ? {
                            id: messageId,
                            wamid: target.dataset.wamid,
                            type: target.dataset.messageType,
                            body: target.dataset.messageBody,
                            direction: target.dataset.direction,
                        } : null);
                        if (!msg) return;
                        setReplyToMessage(msg);
                        closeMessageActions();
                        return;
                    }
                    if (action === 'share') {
                        const messageId = target.getAttribute('data-message-id');
                        const msg = (messagesCache || []).find(function (m) { return m && String(m.id) === String(messageId); });
                        if (!msg) return;
                        showShareDialog(msg);
                        return;
                    }
                    if (action === 'forward') {
                        const messageId = target.getAttribute('data-message-id');
                        const msg = (messagesCache || []).find(function (m) { return m && String(m.id) === String(messageId); });
                        if (!msg) return;
                        showForwardDialog(msg);
                        return;
                    }
                    if (action === 'copy') {
                        const messageId = target.getAttribute('data-message-id');
                        const msg = (messagesCache || []).find(function (m) { return m && String(m.id) === String(messageId); });
                        if (!msg) return;
                        copyMessage(msg);
                        return;
                    }
                    if (action === 'edit') {
                        const messageId = target.getAttribute('data-message-id');
                        const msg = (messagesCache || []).find(function (m) { return m && String(m.id) === String(messageId); });
                        if (!msg) return;
                        editMessage(msg);
                        return;
                    }
                    if (action === 'more') {
                        const messageId = target.getAttribute('data-message-id');
                        if (!messageId) return;
                        showMessageOptions(messageId);
                        return;
                    }
                    if (action === 'jump') {
                        const wamid = target.getAttribute('data-target-wamid');
                        if (!wamid) return;
                        const msg = (messagesCache || []).find(function (m) { return m && m.wamid && String(m.wamid) === String(wamid); });
                        if (msg && msg.id !== undefined && msg.id !== null) {
                            highlightMessageById(msg.id);
                        } else {
                            showInfoDialog(currentLocale.indexOf('ar') === 0 ? 'الرسالة الأصلية غير متاحة ضمن الرسائل المعروضة.' : 'Original message is not available in the loaded messages.');
                        }
                        return;
                    }
                    if (action === 'delete') {
                        const messageId = target.getAttribute('data-message-id');
                        if (!messageId || !deleteMessageUrlTemplate) return;
                        const confirmText = currentLocale.indexOf('ar') === 0 ? 'هل تريد حذف هذه الرسالة؟' : 'Delete this message?';
                        if (!confirm(confirmText)) return;
                        const url = String(deleteMessageUrlTemplate).replace('__ID__', String(messageId));
                        $.ajax({ url: url, type: 'DELETE' })
                            .done(function (res) {
                                const idx = (messagesCache || []).findIndex(function (m) { return m && String(m.id) === String(messageId); });
                                if (idx !== -1) {
                                    const next = $.extend({}, messagesCache[idx], { message_status: 'deleted' });
                                    messagesCache = messagesCache.slice();
                                    messagesCache[idx] = next;
                                    renderMessages(messagesCache);
                                } else {
                                    tick();
                                }

                                const remoteDeleted = !!(res && res.data && res.data.remote_deleted);
                                if (!remoteDeleted) {
                                    showInfoDialog(currentLocale.indexOf('ar') === 0
                                        ? 'تم حذف الرسالة من لوحة التحكم فقط. WhatsApp Cloud API لا يدعم حذف الرسالة عند العميل.'
                                        : 'Message deleted in dashboard only. WhatsApp Cloud API does not support deleting it for the customer.');
                                }
                            })
                            .fail(function (xhr) {
                                const msg = getAjaxErrorMessage(xhr);
                                showErrorDialog(msg);
                            });
                    }
                });

                // The quoted block is a div, so give it the keyboard behaviour a
                // button would have.
                box.addEventListener('keydown', function (e) {
                    if (e.key !== 'Enter' && e.key !== ' ' && e.key !== 'Spacebar') return;
                    const target = e.target && e.target.closest ? e.target.closest('[data-action="jump"]') : null;
                    if (!target) return;
                    e.preventDefault();
                    target.click();
                });

                // Touch: a long press reveals that message's reply control. It is out
                // of the layout until then, so no message row is ever pushed open.
                let longPressTimer = null;
                let longPressRow = null;

                function closeMessageActions() {
                    const open = box.querySelectorAll('.wb-msg.is-actions-open');
                    for (let i = 0; i < open.length; i++) open[i].classList.remove('is-actions-open');
                }

                function cancelLongPress() {
                    if (longPressTimer) {
                        window.clearTimeout(longPressTimer);
                        longPressTimer = null;
                    }
                    longPressRow = null;
                }

                box.addEventListener('touchstart', function (e) {
                    const row = e.target && e.target.closest ? e.target.closest('.wb-msg') : null;
                    if (!row) return;
                    cancelLongPress();
                    closeMessageActions();
                    longPressRow = row;
                    longPressTimer = window.setTimeout(function () {
                        longPressTimer = null;
                        if (longPressRow === row) row.classList.add('is-actions-open');
                    }, 420);
                }, { passive: true });

                box.addEventListener('touchmove', cancelLongPress, { passive: true });
                box.addEventListener('touchcancel', cancelLongPress, { passive: true });
                box.addEventListener('touchend', function () {
                    // A short tap cancels; a press that already opened the control keeps it.
                    if (longPressTimer) cancelLongPress();
                }, { passive: true });
            }

            function upsertOptimisticMessage(message) {
                const items = Array.isArray(messagesCache) ? messagesCache.slice() : [];
                const existingIndex = items.findIndex(function (item) {
                    return item && String(item.id) === String(message.id);
                });

                if (existingIndex === -1) {
                    items.unshift(message);
                } else {
                    items[existingIndex] = $.extend({}, items[existingIndex], message);
                }

                messagesCache = mergeMessages(items, []);
                settleReconciledSends(messagesCache);
                renderMessages(messagesCache);
            }

            function removeOptimisticMessage(messageId) {
                if (!Array.isArray(messagesCache) || !messagesCache.length) {
                    return;
                }

                messagesCache = messagesCache.filter(function (item) {
                    return item && String(item.id) !== String(messageId);
                });
                renderMessages(messagesCache);
            }

            function getAjaxErrorMessage(xhr) {
                if (!xhr) return currentLocale.indexOf('ar') === 0 ? 'حدث خطأ' : 'Something went wrong';

                const res = xhr.responseJSON;
                if (res) {
                    if (res.message) return String(res.message);
                    if (res.errors && typeof res.errors === 'object') {
                        const keys = Object.keys(res.errors);
                        if (keys.length > 0 && Array.isArray(res.errors[keys[0]]) && res.errors[keys[0]][0]) {
                            return String(res.errors[keys[0]][0]);
                        }
                    }
                    if (res.data && typeof res.data === 'object') {
                        const keys = Object.keys(res.data);
                        if (keys.length > 0 && Array.isArray(res.data[keys[0]]) && res.data[keys[0]][0]) {
                            return String(res.data[keys[0]][0]);
                        }
                    }
                }

                const text = xhr.responseText ? String(xhr.responseText) : '';
                if (text) {
                    try {
                        const parsed = JSON.parse(text);
                        if (parsed && parsed.message) return String(parsed.message);
                    } catch (e) {
                    }
                }

                return currentLocale.indexOf('ar') === 0 ? 'تعذر إرسال الرسالة. حاول مرة أخرى.' : 'Could not send the message. Please try again.';
            }

            function showComposerError(msg) {
                const el = document.getElementById('wb-composer-error');
                if (!el) return;
                const text = String(msg || '').trim();
                if (!text) {
                    el.textContent = '';
                    el.style.display = 'none';
                    return;
                }
                el.textContent = text;
                el.style.display = '';
            }

            function showErrorDialog(msg) {
                const text = String(msg || '').trim() || (currentLocale.indexOf('ar') === 0 ? 'حدث خطأ' : 'Something went wrong');
                if (typeof Swal !== 'undefined' && Swal && typeof Swal.fire === 'function') {
                    Swal.fire({
                        icon: 'error',
                        title: currentLocale.indexOf('ar') === 0 ? 'خطأ' : 'Error',
                        text: text,
                        confirmButtonText: currentLocale.indexOf('ar') === 0 ? 'حسنا' : 'OK',
                    });
                    return;
                }
                if (typeof errorToster === 'function') {
                    errorToster(currentLocale.indexOf('ar') === 0 ? 'خطأ' : 'Error', text);
                }
            }

            function bindComposerEmoji() {
                const emojiBtn = document.getElementById('wb-emoji-btn');
                const picker = document.getElementById('wb-emoji-picker');
                const input = document.getElementById('wb-composer-input');
                if (!emojiBtn || !picker || !input) return;

                function setOpen(open) {
                    picker.classList.toggle('is-open', open);
                    picker.setAttribute('aria-hidden', open ? 'false' : 'true');
                    emojiBtn.classList.toggle('is-open', open);
                    emojiBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                }

                emojiBtn.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (emojiBtn.disabled) return;
                    const willOpen = !picker.classList.contains('is-open');
                    if (willOpen) {
                        const toolsMenu = document.getElementById('wb-composer-tools-menu');
                        const toolsBtn = document.getElementById('wb-composer-tools-btn');
                        if (toolsMenu) { toolsMenu.classList.remove('is-open'); toolsMenu.setAttribute('aria-hidden', 'true'); }
                        if (toolsBtn) { toolsBtn.classList.remove('is-open'); toolsBtn.setAttribute('aria-expanded', 'false'); }
                    }
                    setOpen(willOpen);
                });

                picker.addEventListener('click', function (event) {
                    const option = event.target && event.target.closest ? event.target.closest('.wb-emoji-option') : null;
                    if (!option || input.disabled) return;
                    input.value = (input.value || '') + option.textContent.trim();
                    input.focus();
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                });

                document.addEventListener('click', function (event) {
                    if (!picker.classList.contains('is-open')) return;
                    const inside = event.target && event.target.closest
                        ? event.target.closest('#wb-emoji-btn, #wb-emoji-picker')
                        : null;
                    if (!inside) setOpen(false);
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') setOpen(false);
                });
            }

            function bindComposerAiSuggest() {
                const btn = document.getElementById('wb-ai-suggest-btn');
                const input = document.getElementById('wb-composer-input');
                if (!btn || !input) return;

                btn.addEventListener('click', function (event) {
                    event.preventDefault();
                    if (btn.disabled || btn.classList.contains('is-loading')) return;
                    if (!activeConversationId || !suggestReplyUrlTemplate) {
                        warningToster(
                            currentLocale.indexOf('ar') === 0 ? 'تنبيه' : 'Notice',
                            currentLocale.indexOf('ar') === 0 ? 'اختر محادثة أولاً' : 'Select a conversation first'
                        );
                        return;
                    }

                    const requestedConversationId = activeConversationId;
                    const originalDraft = input.value;
                    const url = String(suggestReplyUrlTemplate).replace('__ID__', String(requestedConversationId));
                    const icon = btn.querySelector('.wb-ai-icon');
                    btn.classList.add('is-loading');
                    btn.setAttribute('disabled', 'disabled');
                    if (icon) icon.classList.add('fa-spinner');

                    $.ajax({ url: url, type: 'POST' })
                        .done(function (res) {
                            if (activeConversationId !== requestedConversationId || input.value !== originalDraft) return;
                            const suggestion = res && res.data && res.data.reply
                                ? String(res.data.reply).trim()
                                : '';
                            if (suggestion) {
                                input.value = suggestion;
                                input.dispatchEvent(new Event('input', { bubbles: true }));
                                input.focus();
                                focusComposerIfDesktop(input);
                            } else {
                                warningToster(
                                    currentLocale.indexOf('ar') === 0 ? 'تنبيه' : 'Notice',
                                    currentLocale.indexOf('ar') === 0 ? 'تعذر توليد اقتراح للرد' : 'Could not generate a suggested reply'
                                );
                            }
                        })
                        .fail(function (xhr) {
                            const msg = getAjaxErrorMessage(xhr);
                            warningToster(
                                currentLocale.indexOf('ar') === 0 ? 'خطأ' : 'Error',
                                msg || (currentLocale.indexOf('ar') === 0 ? 'تعذر توليد اقتراح للرد' : 'Could not generate a suggested reply')
                            );
                        })
                        .always(function () {
                            btn.classList.remove('is-loading');
                            if (icon) icon.classList.remove('fa-spinner');
                            // Only re-enable if a conversation is still selected.
                            if (activeConversationId) btn.removeAttribute('disabled');
                        });
                });
            }

            function bindComposerTools() {
                const button = document.getElementById('wb-composer-tools-btn');
                const menu = document.getElementById('wb-composer-tools-menu');
                const imageBtn = document.getElementById('wb-image-btn');
                const fileInput = document.getElementById('wb-file-input');
                if (!button || !menu) return;

                function setOpen(open) {
                    menu.classList.toggle('is-open', open);
                    menu.setAttribute('aria-hidden', open ? 'false' : 'true');
                    button.classList.toggle('is-open', open);
                    button.setAttribute('aria-expanded', open ? 'true' : 'false');
                }

                button.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (button.disabled) return;
                    const willOpen = !menu.classList.contains('is-open');
                    if (willOpen) {
                        const emojiPicker = document.getElementById('wb-emoji-picker');
                        const emojiBtn = document.getElementById('wb-emoji-btn');
                        if (emojiPicker) { emojiPicker.classList.remove('is-open'); emojiPicker.setAttribute('aria-hidden', 'true'); }
                        if (emojiBtn) { emojiBtn.classList.remove('is-open'); emojiBtn.setAttribute('aria-expanded', 'false'); }
                    }
                    setOpen(willOpen);
                });

                if (imageBtn && fileInput) {
                    imageBtn.addEventListener('click', function () {
                        if (imageBtn.disabled) return;
                        fileInput.value = '';
                        fileInput.setAttribute('accept', 'image/*,video/*');
                        fileInput.click();
                    });
                }

                menu.addEventListener('click', function (event) {
                    if (event.target && event.target.closest && event.target.closest('.wb-composer-tool')) {
                        setOpen(false);
                    }
                });

                document.addEventListener('click', function (event) {
                    if (!menu.classList.contains('is-open')) return;
                    const inside = event.target && event.target.closest
                        ? event.target.closest('#wb-composer-tools-btn, #wb-composer-tools-menu')
                        : null;
                    if (!inside) setOpen(false);
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') setOpen(false);
                });
            }

            function bindAttachments() {
                const attachBtn = document.getElementById('wb-attach-btn');
                const imageBtn = document.getElementById('wb-image-btn');
                const toolsBtn = document.getElementById('wb-composer-tools-btn');
                const audioBtn = document.getElementById('wb-audio-btn');
                const fileInput = document.getElementById('wb-file-input');
                const input = document.getElementById('wb-composer-input');
                const recordingIndicator = document.getElementById('wb-recording-indicator');
                const cancelRecordBtn = document.getElementById('wb-recording-cancel-btn');

                const qrBtn = document.getElementById('wb-qr-btn');
                const sendBtn = document.querySelector('form.wb-composer-form button[type="submit"]');
                const audioIcon = audioBtn ? audioBtn.querySelector('i') : null;
                let uploadBusy = false;
                let isRecordingAudio = false;
                let audioRecorder = null;
                let audioStream = null;
                let audioChunks = [];
                let audioMimeType = '';
                // lamejs MP3 state
                let audioCtx = null;
                let audioScriptNode = null;
                let audioSourceNode = null;
                let mp3Encoder = null;
                let mp3Chunks = [];
                let recordingStartTime = 0;
                let recordingTimerInterval = null;

                function formatRecordingDuration(seconds) {
                    const mins = Math.floor(seconds / 60);
                    const secs = Math.floor(seconds % 60);
                    return (mins < 10 ? '0' + mins : mins) + ':' + (secs < 10 ? '0' + secs : secs);
                }

                function startRecordingTimer() {
                    recordingStartTime = Date.now();
                    const timerEl = document.getElementById('wb-recording-timer');
                    if (timerEl) timerEl.textContent = '00:00';
                    if (recordingTimerInterval) {
                        clearInterval(recordingTimerInterval);
                    }
                    recordingTimerInterval = setInterval(function () {
                        const elapsed = Math.floor((Date.now() - recordingStartTime) / 1000);
                        if (timerEl) timerEl.textContent = formatRecordingDuration(elapsed);
                    }, 500);
                }

                function stopRecordingTimer() {
                    if (recordingTimerInterval) {
                        clearInterval(recordingTimerInterval);
                        recordingTimerInterval = null;
                    }
                    const timerEl = document.getElementById('wb-recording-timer');
                    if (timerEl) timerEl.textContent = '00:00';
                }

                function setBusy(busy) {
                    if (uploadBusy !== !!busy) setMediaUploadStatus(busy);
                    uploadBusy = !!busy;
                    const disableInputs = uploadBusy || isRecordingAudio;

                    if (disableInputs) {
                        if (input) input.setAttribute('disabled', 'disabled');
                        if (attachBtn) attachBtn.setAttribute('disabled', 'disabled');
                        if (imageBtn) imageBtn.setAttribute('disabled', 'disabled');
                        if (toolsBtn) toolsBtn.setAttribute('disabled', 'disabled');
                    } else {
                        if (input) input.removeAttribute('disabled');
                        if (attachBtn && activeConversationId !== null) attachBtn.removeAttribute('disabled');
                        if (imageBtn && activeConversationId !== null) imageBtn.removeAttribute('disabled');
                        if (toolsBtn && activeConversationId !== null) toolsBtn.removeAttribute('disabled');
                    }

                    if (qrBtn) {
                        if (disableInputs || activeConversationId === null) {
                            qrBtn.setAttribute('disabled', 'disabled');
                        } else {
                            qrBtn.removeAttribute('disabled');
                        }
                    }

                    if (sendBtn) {
                        if (disableInputs || activeConversationId === null) {
                            sendBtn.setAttribute('disabled', 'disabled');
                        } else {
                            sendBtn.removeAttribute('disabled');
                        }
                    }

                    if (audioBtn) {
                        if (activeConversationId === null || uploadBusy) {
                            audioBtn.setAttribute('disabled', 'disabled');
                        } else {
                            audioBtn.removeAttribute('disabled');
                        }
                    }
                }

                function updateAudioButtonUi() {
                    if (!audioBtn) return;
                    const indicator = document.getElementById('wb-recording-indicator');
                    if (isRecordingAudio) {
                        audioBtn.classList.add('is-recording');
                        audioBtn.setAttribute('title', currentLocale.indexOf('ar') === 0 ? 'إيقاف وإرسال التسجيل' : 'Stop & send recording');
                        if (audioIcon) {
                            audioIcon.className = 'fal fa-paper-plane';
                        }
                        if (input) input.style.display = 'none';
                        if (toolsBtn) toolsBtn.style.display = 'none';
                        if (sendBtn) sendBtn.style.display = 'none';
                        if (indicator) {
                            indicator.style.display = 'flex';
                            indicator.classList.add('is-visible');
                        }
                        return;
                    }

                    audioBtn.classList.remove('is-recording');
                    audioBtn.setAttribute('title', currentLocale.indexOf('ar') === 0 ? 'تسجيل صوتي' : 'Voice record');
                    if (audioIcon) {
                        audioIcon.className = 'fal fa-microphone';
                    }
                    if (input) input.style.display = '';
                    if (toolsBtn) toolsBtn.style.display = '';
                    if (sendBtn) sendBtn.style.display = '';
                    if (indicator) {
                        indicator.style.display = 'none';
                        indicator.classList.remove('is-visible');
                    }
                }

                function stopAudioTracks() {
                    if (!audioStream) return;
                    audioStream.getTracks().forEach(function (track) {
                        try {
                            track.stop();
                        } catch (e) {
                        }
                    });
                    audioStream = null;
                }

                function finishRecordedAudioUpload(blob) {
                    if (!blob || !blob.size) {
                        const msg = currentLocale.indexOf('ar') === 0 ? 'لم يتم تسجيل أي صوت. حاول مرة أخرى.' : 'No audio was recorded.';
                        showComposerError(msg);
                        showErrorDialog(msg);
                        return;
                    }

                    const file = new File([blob], 'voice_' + Date.now() + '.mp3', { type: 'audio/mpeg' });
                    const clientId = newClientId();
                    const optimisticMessage = buildOptimisticMediaMessage(file, null, 'audio', clientId);
                    showComposerError('');
                    setBusy(true);
                    registerPendingSend(clientId, function () { setBusy(false); });
                    window.setTimeout(function () { settlePendingSend(clientId); }, 120000);
                    upsertOptimisticMessage(optimisticMessage);

                    sendMediaAjax(file, null, 'audio', clientId)
                        .done(function (res) {
                            upsertOptimisticMessage($.extend({}, optimisticMessage, {
                                wamid: res?.data?.messages?.[0]?.id || null,
                                message_status: 'sent',
                            }));
                            clearReplyToMessage();
                            tick();
                        })
                        .fail(function (xhr) {
                            removeOptimisticMessage(optimisticMessage.id);
                            const msg = getAjaxErrorMessage(xhr);
                            showComposerError(msg);
                            showErrorDialog(msg);
                        })
                        .always(function () {
                            settlePendingSend(clientId);
                            focusComposerIfDesktop(input);
                        });
                }

                function cancelAudioRecording() {
                    if (!isRecordingAudio) return;
                    if (audioScriptNode) {
                        try { audioScriptNode.disconnect(); } catch (e) { }
                        audioScriptNode = null;
                    }
                    if (audioSourceNode) {
                        try { audioSourceNode.disconnect(); } catch (e) { }
                        audioSourceNode = null;
                    }
                    if (audioCtx) {
                        try { audioCtx.close(); } catch (e) { }
                        audioCtx = null;
                    }
                    mp3Encoder = null;
                    mp3Chunks = [];
                    stopRecordingTimer();
                    isRecordingAudio = false;
                    stopAudioTracks();
                    updateAudioButtonUi();
                    setBusy(uploadBusy);
                }
                window.__cancelAudioRecording = cancelAudioRecording;

                function stopAudioRecording() {
                    if (audioScriptNode) {
                        try { audioScriptNode.disconnect(); } catch (e) { }
                        audioScriptNode = null;
                    }
                    if (audioSourceNode) {
                        try { audioSourceNode.disconnect(); } catch (e) { }
                        audioSourceNode = null;
                    }

                    var blob = null;
                    if (mp3Encoder) {
                        var endBuf = mp3Encoder.flush();
                        if (endBuf && endBuf.length > 0) mp3Chunks.push(new Uint8Array(endBuf));
                        var totalLen = mp3Chunks.reduce(function (a, c) { return a + c.length; }, 0);
                        if (totalLen > 0) {
                            var mp3Data = new Uint8Array(totalLen);
                            var off = 0;
                            for (var i = 0; i < mp3Chunks.length; i++) {
                                mp3Data.set(mp3Chunks[i], off);
                                off += mp3Chunks[i].length;
                            }
                            blob = new Blob([mp3Data], { type: 'audio/mpeg' });
                        }
                        mp3Encoder = null;
                        mp3Chunks = [];
                    }

                    if (audioCtx) {
                        try { audioCtx.close(); } catch (e) { }
                        audioCtx = null;
                    }

                    stopRecordingTimer();
                    isRecordingAudio = false;
                    updateAudioButtonUi();
                    setBusy(uploadBusy);
                    stopAudioTracks();

                    if (blob && blob.size > 0) {
                        finishRecordedAudioUpload(blob);
                    } else {
                        const noAudioMsg = currentLocale.indexOf('ar') === 0 ? 'لم يتم تسجيل أي صوت.' : 'No audio was recorded.';
                        showComposerError(noAudioMsg);
                    }
                }

                function startAudioRecording() {
                    if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                        const msg = currentLocale.indexOf('ar') === 0
                            ? 'المتصفح لا يدعم التسجيل المباشر من الميكروفون.'
                            : 'This browser does not support direct microphone recording.';
                        showComposerError(msg);
                        showErrorDialog(msg);
                        return;
                    }

                    if (typeof window.lamejs === 'undefined') {
                        const msg = currentLocale.indexOf('ar') === 0
                            ? 'مكتبة تسجيل الصوت لم تُحمَّل. تحقق من اتصالك بالإنترنت وأعد تحميل الصفحة.'
                            : 'Audio encoding library not loaded. Check your internet connection and reload.';
                        showComposerError(msg);
                        showErrorDialog(msg);
                        return;
                    }

                    showComposerError('');
                    navigator.mediaDevices.getUserMedia({ audio: true, video: false })
                        .then(function (stream) {
                            audioStream = stream;
                            mp3Chunks = [];

                            var AC = window.AudioContext || window.webkitAudioContext;
                            if (!AC) {
                                stopAudioTracks();
                                const msg = currentLocale.indexOf('ar') === 0
                                    ? 'المتصفح لا يدعم معالجة الصوت.'
                                    : 'Browser does not support audio processing.';
                                showComposerError(msg);
                                showErrorDialog(msg);
                                return;
                            }

                            try {
                                audioCtx = new AC();
                                audioSourceNode = audioCtx.createMediaStreamSource(stream);
                                audioScriptNode = audioCtx.createScriptProcessor(4096, 1, 1);
                                mp3Encoder = new lamejs.Mp3Encoder(1, audioCtx.sampleRate, 64);

                                audioScriptNode.onaudioprocess = function (e) {
                                    if (!mp3Encoder) return;
                                    var floats = e.inputBuffer.getChannelData(0);
                                    var int16 = new Int16Array(floats.length);
                                    for (var j = 0; j < floats.length; j++) {
                                        var s = Math.max(-1, Math.min(1, floats[j]));
                                        int16[j] = s < 0 ? s * 32768 : s * 32767;
                                    }
                                    var buf = mp3Encoder.encodeBuffer(int16);
                                    if (buf && buf.length > 0) mp3Chunks.push(new Uint8Array(buf));
                                };

                                audioSourceNode.connect(audioScriptNode);
                                audioScriptNode.connect(audioCtx.destination);
                            } catch (err) {
                                stopAudioTracks();
                                if (audioCtx) { try { audioCtx.close(); } catch (e) { } audioCtx = null; }
                                audioScriptNode = null; audioSourceNode = null; mp3Encoder = null; mp3Chunks = [];
                                stopRecordingTimer();
                                const msg = currentLocale.indexOf('ar') === 0
                                    ? 'تعذر بدء تسجيل الصوت من المتصفح.'
                                    : 'Unable to start audio recording.';
                                showComposerError(msg);
                                showErrorDialog(msg);
                                return;
                            }

                            isRecordingAudio = true;
                            startRecordingTimer();
                            updateAudioButtonUi();
                            setBusy(uploadBusy);
                        })
                        .catch(function () {
                            stopRecordingTimer();
                            isRecordingAudio = false;
                            updateAudioButtonUi();
                            const msg = currentLocale.indexOf('ar') === 0
                                ? 'يجب السماح بالوصول إلى الميكروفون لبدء التسجيل.'
                                : 'Microphone permission is required to start recording.';
                            showComposerError(msg);
                            showErrorDialog(msg);
                        });
                }

                updateAudioButtonUi();
                setBusy(false);

                window.addEventListener('beforeunload', function () {
                    cancelAudioRecording();
                });

                if (cancelRecordBtn) {
                    cancelRecordBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        cancelAudioRecording();
                    });
                }

                if (attachBtn && fileInput) {
                    attachBtn.addEventListener('click', function () {
                        fileInput.value = '';
                        fileInput.removeAttribute('accept');
                        fileInput.click();
                    });
                    const confirmDialog = document.getElementById('wb-file-confirm');
                    const confirmImage = document.getElementById('wb-file-confirm-image');
                    const confirmName = document.getElementById('wb-file-confirm-name');
                    const confirmCaption = document.getElementById('wb-file-confirm-caption');
                    const confirmSendBtn = document.getElementById('wb-file-confirm-send');
                    const confirmCancelBtn = document.getElementById('wb-file-confirm-cancel');
                    let pendingUploadFile = null;
                    let pendingPreviewUrl = null;

                    function resetPendingUpload() {
                        if (pendingPreviewUrl) {
                            URL.revokeObjectURL(pendingPreviewUrl);
                            pendingPreviewUrl = null;
                        }
                        pendingUploadFile = null;
                        confirmImage.removeAttribute('src');
                        confirmImage.hidden = true;
                        confirmName.textContent = '';
                        confirmCaption.value = '';
                        fileInput.value = '';
                    }

                    function sendPickedFile(file, caption) {
                        const clientId = newClientId();
                        const optimisticMessage = buildOptimisticMediaMessage(file, caption, null, clientId);
                        showComposerError('');
                        setBusy(true);
                        registerPendingSend(clientId, function () { setBusy(false); });
                        window.setTimeout(function () { settlePendingSend(clientId); }, 120000);
                        upsertOptimisticMessage(optimisticMessage);
                        sendMediaAjax(file, caption, null, clientId)
                            .done(function (res) {
                                upsertOptimisticMessage($.extend({}, optimisticMessage, {
                                    wamid: res?.data?.messages?.[0]?.id || null,
                                    message_status: 'sent',
                                }));
                                if (input) input.value = '';
                                clearReplyToMessage();
                                markActiveConversationOnline();
                                tick();
                            })
                            .fail(function (xhr) {
                                removeOptimisticMessage(optimisticMessage.id);
                                const msg = getAjaxErrorMessage(xhr);
                                showComposerError(msg);
                                showErrorDialog(msg);
                            })
                            .always(function () {
                                settlePendingSend(clientId);
                                focusComposerIfDesktop(input);
                            });
                    }

                    if (confirmDialog && confirmImage && confirmName && confirmCaption && confirmSendBtn && confirmCancelBtn) {
                        confirmDialog.addEventListener('close', resetPendingUpload);

                        confirmCancelBtn.addEventListener('click', function () {
                            confirmDialog.close();
                        });

                        confirmSendBtn.addEventListener('click', function () {
                            const file = pendingUploadFile;
                            if (!file) return;
                            const caption = String(confirmCaption.value || '').trim();
                            pendingUploadFile = null;
                            confirmDialog.close();
                            sendPickedFile(file, caption);
                        });

                        fileInput.addEventListener('change', function () {
                            const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
                            if (!file) return;
                            pendingUploadFile = file;
                            confirmCaption.value = input ? String(input.value || '') : '';
                            confirmName.textContent = file.name;
                            if (file.type && file.type.indexOf('image/') === 0) {
                                pendingPreviewUrl = URL.createObjectURL(file);
                                confirmImage.src = pendingPreviewUrl;
                                confirmImage.hidden = false;
                            } else {
                                confirmImage.hidden = true;
                            }
                            confirmDialog.showModal();
                        });
                    }
                }

                if (audioBtn) {
                    audioBtn.addEventListener('click', function () {
                        if (uploadBusy) return;
                        if (isRecordingAudio) {
                            stopAudioRecording();
                            return;
                        }
                        startAudioRecording();
                    });
                }
            }

            function bindOffers() {
                const btn = document.getElementById('wb-offers-btn');
                const closeBtn = document.getElementById('wb-offers-close');
                const panel = document.getElementById('wb-offers-panel');
                const list = document.getElementById('wb-offers-list');
                const search = document.getElementById('wb-offers-search');
                const clearBtn = document.getElementById('wb-offer-clear');

                if (btn) btn.addEventListener('click', openOffersPanel);
                if (closeBtn) closeBtn.addEventListener('click', closeOffersPanel);
                if (clearBtn) clearBtn.addEventListener('click', clearPendingOffer);

                // A finger drag meant to scroll the list must never count as a pick.
                let touchStart = null;
                let touchMoved = false;
                if (list) {
                    list.addEventListener('touchstart', function (e) {
                        const touch = e.touches && e.touches[0];
                        if (!touch) return;
                        touchStart = { x: touch.clientX, y: touch.clientY };
                        touchMoved = false;
                    }, { passive: true });
                    list.addEventListener('touchmove', function (e) {
                        const touch = e.touches && e.touches[0];
                        if (!touch || !touchStart) return;
                        if (Math.abs(touch.clientX - touchStart.x) > 10 || Math.abs(touch.clientY - touchStart.y) > 10) {
                            touchMoved = true;
                        }
                    }, { passive: true });
                }

                function chooseOffer(offer) {
                    closeOffersPanel();
                    setPendingOffer(offer);
                }

                if (panel) {
                    panel.addEventListener('click', function (e) {
                        if (touchMoved) {
                            touchMoved = false;
                            return;
                        }
                        const item = e.target && e.target.closest ? e.target.closest('.wb-offer-item') : null;
                        if (!item) return;
                        const id = Number(item.getAttribute('data-offer-id'));
                        const offer = (offersCache || []).find(function (x) { return Number(x.id) === id; });
                        if (!offer) return;
                        // On a phone the tap is the pick: the offer bar right above the
                        // composer is the confirmation, and sending stays a separate tap.
                        if (isTouchUi()) {
                            chooseOffer(offer);
                            return;
                        }
                        const isAr = currentLocale.indexOf('ar') === 0;
                        const confirmTitle = isAr ? 'هل انت متأكد من الارسال؟' : 'Are you sure you want to send this?';
                        const confirmText = offer.name || '';
                        const confirmLabel = isAr ? 'إرسال' : 'Send';
                        const cancelLabel = isAr ? 'إلغاء' : 'Cancel';
                        if (typeof Swal !== 'undefined' && Swal && typeof Swal.fire === 'function') {
                            Swal.fire({
                                icon: 'question',
                                title: confirmTitle,
                                text: confirmText,
                                showCancelButton: true,
                                confirmButtonText: confirmLabel,
                                cancelButtonText: cancelLabel,
                            }).then(function (result) {
                                if (!result.isConfirmed) return;
                                chooseOffer(offer);
                            });
                            return;
                        }
                        if (!window.confirm(confirmTitle + (confirmText ? ' - ' + confirmText : ''))) return;
                        chooseOffer(offer);
                    });
                }

                if (search) {
                    search.addEventListener('input', function () {
                        renderOffersList(offersCache, search.value);
                    });
                }

                document.addEventListener('click', function (e) {
                    if (!panel || panel.style.display === 'none') return;
                    const inside = e.target && e.target.closest ? e.target.closest('#wb-offers-panel, #wb-offers-btn') : null;
                    if (!inside) closeOffersPanel();
                });
            }

            function bindComposerSubmit() {
                const form = document.querySelector('form.wb-composer-form');
                const input = document.getElementById('wb-composer-input');
                if (!form || !input) return;
                const sendBtn = form.querySelector('.wb-send-btn') || form.querySelector('button[type="submit"]');

                function autoResizeComposer() {
                    const computed = window.getComputedStyle(input);
                    const minHeight = parseFloat(computed.minHeight) || 0;
                    const maxHeight = parseFloat(computed.maxHeight) || 140;
                    input.style.height = 'auto';
                    const nextHeight = Math.max(minHeight, Math.min(input.scrollHeight, maxHeight));
                    input.style.height = nextHeight + 'px';
                    input.style.overflowY = input.scrollHeight > maxHeight ? 'auto' : 'hidden';
                }

                autoResizeComposer();
                input.addEventListener('input', function () {
                    showComposerError('');
                    autoResizeComposer();
                });
                input.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                        event.preventDefault();
                        submitComposer();
                    }
                });

                function submitComposer() {
                    if (sendsInProgress > 0 || !ensureReplyWindow()) return;
                    if (pendingOffer && !composerSending) {
                        composerSending = true;
                        setMediaUploadStatus(true);
                        const offer = pendingOffer;
                        const caption = [offer.name, offerPriceText(offer), offer.is_offer ? offer.ends_at : '', offer.description].filter(Boolean).join('\n');
                        prepareOfferImage(offer.image_url)
                            .then(function (file) {
                                return sendMediaAjax(file, caption, 'image').promise();
                            })
                            .then(function () {
                                clearPendingOffer();
                                clearReplyToMessage();
                                markActiveConversationOnline();
                                tick();
                            })
                            .catch(function (error) {
                                const msg = error instanceof Error ? error.message : getAjaxErrorMessage(error);
                                showComposerError(msg);
                                showErrorDialog(msg);
                            })
                            .finally(function () {
                                setMediaUploadStatus(false);
                                composerSending = false;
                                focusComposerIfDesktop(input);
                            });
                        return;
                    }
                    const text = String(input.value || '').trim();
                    if (!text || composerSending) return;
                    showComposerError('');
                    // Use a flag instead of disabled so the keyboard stays open on mobile.
                    const requestedConversationId = activeConversationId;
                    const sentReplyToWamid = currentReplyToWamid;
                    const clientId = newClientId();
                    registerPendingSend(clientId, function () { setSendButtonLoading(false); });
                    setSendButtonLoading(true);
                    // If the response never comes back, still release the button.
                    window.setTimeout(function () { settlePendingSend(clientId); }, 20000);
                    const optimisticMessage = {
                        id: 'temp_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8),
                        client_id: clientId,
                        conversation_id: requestedConversationId,
                        direction: 'out',
                        type: 'text',
                        body: text,
                        message_status: 'sending',
                        created_at: new Date().toISOString(),
                        raw: sentReplyToWamid ? { reply_to_message_id: sentReplyToWamid } : null,
                        __temp: true,
                    };
                    upsertOptimisticMessage(optimisticMessage);
                    const box = document.querySelector('.wb-messages');
                    if (box) box.scrollTop = box.scrollHeight;
                    const request = sendMessageAjax(text, null, clientId);
                    input.value = '';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    request
                        .done(function (res) {
                            if (activeConversationId !== requestedConversationId) return;
                            const wamid = res && res.data && res.data.messages && res.data.messages[0]
                                ? res.data.messages[0].id : null;
                            upsertOptimisticMessage($.extend({}, optimisticMessage, {
                                wamid: wamid,
                                message_status: 'sent',
                            }));
                            if (currentReplyToWamid === sentReplyToWamid) clearReplyToMessage();
                            markActiveConversationOnline();
                            tick();
                        })
                        .fail(function (xhr) {
                            if (activeConversationId !== requestedConversationId) return;
                            removeOptimisticMessage(optimisticMessage.id);
                            if (!input.value) {
                                input.value = text;
                                input.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                            const msg = getAjaxErrorMessage(xhr);
                            showComposerError(msg);
                            showErrorDialog(msg);
                        })
                        .always(function () {
                            settlePendingSend(clientId);
                            if (activeConversationId !== requestedConversationId) return;
                            focusComposerIfDesktop(input);
                            // Re-pin messages after keyboard animation settles.
                            var msgBox = document.querySelector('.wb-messages');
                            if (msgBox) {
                                setTimeout(function () {
                                    if (activeConversationId === requestedConversationId) msgBox.scrollTop = msgBox.scrollHeight;
                                }, 350);
                            }
                        });
                }

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    submitComposer();
                });

                if (sendBtn) {
                    // Keep the on-screen keyboard open when tapping send on mobile.
                    // Desktop: preventing the mousedown default stops the button from
                    // stealing focus from the input, without cancelling the click, so the
                    // native form submit still runs.
                    sendBtn.addEventListener('mousedown', function (e) {
                        if (document.activeElement === input) e.preventDefault();
                    });
                    // Mobile: preventing the touchstart default keeps the input focused
                    // (keyboard stays up) but also cancels the synthesized click, so we
                    // fire the send explicitly on touchend. The composerSending flag makes
                    // any duplicate trigger harmless.
                    sendBtn.addEventListener('touchstart', function (e) {
                        if (document.activeElement === input) e.preventDefault();
                    }, { passive: false });
                    sendBtn.addEventListener('touchend', function (e) {
                        if (document.activeElement === input) {
                            e.preventDefault();
                            submitComposer();
                        }
                    }, { passive: false });
                }
            }

            function bindNewMessageModal() {
                const buttons = document.querySelectorAll('#wb-new-message-btn, #wb-new-message-mobile-btn');
                const modal = document.getElementById('wb-new-message-modal');
                const backdrop = document.getElementById('wb-new-message-backdrop');
                const closeBtn = document.getElementById('wb-new-message-close');
                const phoneInput = document.getElementById('wb-new-message-phone');
                const submitBtn = document.getElementById('wb-new-message-submit');
                const errorEl = document.getElementById('wb-new-message-error');
                if (!buttons.length || !modal) return;

                function openModal() {
                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                    if (phoneInput) { phoneInput.value = ''; phoneInput.focus(); }
                    if (errorEl) errorEl.style.display = 'none';
                }
                function closeModal() {
                    modal.classList.remove('is-open');
                    modal.setAttribute('aria-hidden', 'true');
                }
                function submit() {
                    const phone = phoneInput ? String(phoneInput.value || '').trim() : '';
                    if (!phone) {
                        if (errorEl) { errorEl.textContent = currentLocale.indexOf('ar') === 0 ? 'أدخل رقم الهاتف' : 'Enter a phone number'; errorEl.style.display = ''; }
                        if (phoneInput) phoneInput.focus();
                        return;
                    }
                    window.location.href = buildChatIndexUrl({ wa_id: phone, conversation_id: null });
                }

                buttons.forEach(function (button) { button.addEventListener('click', openModal); });
                if (closeBtn) closeBtn.addEventListener('click', closeModal);
                if (backdrop) backdrop.addEventListener('click', closeModal);
                if (submitBtn) submitBtn.addEventListener('click', submit);
                if (phoneInput) {
                    phoneInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') submit(); });
                    phoneInput.addEventListener('input', function () { if (errorEl) errorEl.style.display = 'none'; });
                }
            }

            function bindQuickReplies() {
                const btn = document.getElementById('wb-qr-btn');
                const closeBtn = document.getElementById('wb-qr-close');
                const panel = document.getElementById('wb-qr-panel');
                const list = document.getElementById('wb-qr-list');
                const search = document.getElementById('wb-qr-search');
                const input = document.getElementById('wb-composer-input');
                if (btn) btn.addEventListener('click', openQuickRepliesPanel);
                if (closeBtn) closeBtn.addEventListener('click', closeQuickRepliesPanel);
                if (panel) {
                    panel.addEventListener('click', function (e) {
                        const item = e.target && e.target.closest ? e.target.closest('.wb-qr-item') : null;
                        if (!item) return;
                        const id = Number(item.getAttribute('data-qr-id'));
                        const qr = (quickRepliesCache || []).find(function (x) { return Number(x.id) === id; });
                        if (!qr) return;
                        const body = qr && qr.body ? String(qr.body) : '';
                        if (!body) return;
                        closeQuickRepliesPanel();
                        showComposerError('');
                        sendMessageAjax(body, id)
                            .done(function () {
                                clearReplyToMessage();
                                markActiveConversationOnline();
                                tick();
                            })
                            .fail(function (xhr) {
                                const msg = getAjaxErrorMessage(xhr);
                                showComposerError(msg);
                                showErrorDialog(msg);
                            })
                            .always(function () {
                                focusComposerIfDesktop(input);
                            });
                    });
                }
                if (search) {
                    search.addEventListener('input', function () {
                        renderQuickRepliesList(quickRepliesCache, search.value);
                    });
                }
                if (input) {
                    input.addEventListener('input', function () {
                        const v = String(input.value || '');
                        const idx = v.lastIndexOf('/');
                        if (idx === -1) return;
                        const before = idx > 0 ? v[idx - 1] : ' ';
                        if (before && !/\s/.test(before)) return;
                        const q = v.slice(idx + 1);
                        if (q.indexOf(' ') !== -1) return;
                        openQuickRepliesPanel();
                        if (search) {
                            search.value = q;
                            renderQuickRepliesList(quickRepliesCache, q);
                        }
                    });
                }
                document.addEventListener('click', function (e) {
                    if (!panel || panel.style.display === 'none') return;
                    const inside = e.target && e.target.closest ? e.target.closest('#wb-qr-panel, #wb-qr-btn') : null;
                    if (!inside) closeQuickRepliesPanel();
                });
            }

            function highlightMessageById(messageId) {
                const box = document.querySelector('.wb-messages');
                if (!box || !messageId) return false;
                const item = box.querySelector('[data-message-id="' + String(messageId) + '"]');
                if (!item) return false;
                box.scrollTop = Math.max(0, item.offsetTop - Math.round(box.clientHeight / 3));
                item.classList.add('is-highlighted');
                setTimeout(function () {
                    item.classList.remove('is-highlighted');
                }, 2200);
                return true;
            }

            function showInfoDialog(msg) {
                const text = String(msg || '').trim();
                if (!text) return;
                if (typeof Swal !== 'undefined' && Swal && typeof Swal.fire === 'function') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        text: text,
                        confirmButtonText: 'OK',
                    });
                    return;
                }
                alert(text);
            }

            function setModalOpenById(id, open) {
                const modal = document.getElementById(id);
                if (!modal) return;
                if (open) {
                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';
                } else {
                    modal.classList.remove('is-open');
                    modal.setAttribute('aria-hidden', 'true');
                    document.body.style.overflow = '';
                }
            }

            function formatDateTime(value) {
                return formatLocalizedDateTime(value);
            }

            function updateSaveContactVisibility(meta) {
                const button = document.getElementById('wb-save-contact-btn');
                if (button) button.hidden = !activeConversationId || !meta || !!meta.contact_id;
            }

            function renderMeta(meta) {
                updateSaveContactVisibility(meta);
                updateServiceWindow(meta ? meta.service_window : null);
                const statusEl = document.getElementById('wb-status-pill');
                const tagsWrap = document.getElementById('wb-tags-pills');

                if (statusEl) {
                    const status = meta && meta.conversation && meta.conversation.status ? String(meta.conversation.status) : 'open';
                    statusEl.style.display = 'inline-flex';
                    statusEl.classList.remove('is-open', 'is-resolved');
                    if (status === 'resolved') {
                        statusEl.classList.add('is-resolved');
                        statusEl.innerHTML = '<i class="fal fa-check-circle"></i> ' + escapeHtml(t.resolved);
                    } else if (status === 'snoozed') {
                        statusEl.classList.add('is-open');
                        statusEl.innerHTML = '<i class="fal fa-clock"></i> ' + escapeHtml(t.snoozed);
                    } else {
                        statusEl.classList.add('is-open');
                        statusEl.innerHTML = '<i class="fal fa-circle"></i> ' + escapeHtml(t.open);
                    }
                }

                if (tagsWrap) {
                    const tags = meta && meta.tags ? meta.tags : [];
                    if (!tags || tags.length === 0) {
                        tagsWrap.style.display = 'none';
                        tagsWrap.innerHTML = '';
                    } else {
                        tagsWrap.style.display = 'inline-flex';
                        tagsWrap.style.gap = '8px';
                        let html = '';
                        tags.forEach(function (t) {
                            const color = t.color ? String(t.color) : '';
                            const style = color ? ' style="background:' + escapeHtml(color) + '22;border-color:' + escapeHtml(color) + '55;color:' + escapeHtml(color) + ';"' : '';
                            html += '<span class="wb-tag-pill"' + style + ' data-tag-id="' + escapeHtml(t.id) + '"><i class="fal fa-tag"></i> ' + escapeHtml(t.name);
                            if (canUpdateTags) {
                                html += ' <button type="button" class="wb-tag-remove" data-tag-id="' + escapeHtml(t.id) + '" title="' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'إزالة' : 'Remove') + '"><i class="fal fa-times"></i></button>';
                            }
                            html += '</span>';
                        });
                        tagsWrap.innerHTML = html;
                    }
                }

                const notesBanner = document.getElementById('wb-contact-notes-banner');
                const notesBannerText = document.getElementById('wb-contact-notes-banner-text');
                const notesBannerCount = document.getElementById('wb-contact-notes-banner-count');
                if (notesBanner) {
                    const contactNotes = meta && Array.isArray(meta.contact_notes) ? meta.contact_notes : [];
                    if (contactNotes.length === 0) {
                        notesBanner.classList.remove('is-visible');
                        notesBanner.setAttribute('aria-hidden', 'true');
                        if (notesBannerText) notesBannerText.textContent = '';
                        if (notesBannerCount) {
                            notesBannerCount.textContent = '';
                            notesBannerCount.style.display = 'none';
                        }
                    } else {
                        const firstNote = contactNotes[0] && contactNotes[0].note ? String(contactNotes[0].note) : '';
                        const label = currentLocale.indexOf('ar') === 0 ? 'ملاحظات العميل' : 'Customer notes';
                        if (notesBannerText) notesBannerText.textContent = label + (firstNote ? ': ' + firstNote : '');
                        if (notesBannerCount) {
                            notesBannerCount.textContent = String(contactNotes.length);
                            notesBannerCount.style.display = contactNotes.length > 1 ? 'inline-flex' : 'none';
                        }
                        notesBanner.classList.add('is-visible');
                        notesBanner.setAttribute('aria-hidden', 'false');
                    }
                }

                const noteBtnEl = document.getElementById('wb-note-btn');
                const noteCountEl = document.getElementById('wb-note-count');
                const conversationNotes = meta && Array.isArray(meta.notes) ? meta.notes : [];
                if (noteBtnEl) {
                    if (meta && meta.conversation) {
                        noteBtnEl.removeAttribute('disabled');
                    } else {
                        noteBtnEl.setAttribute('disabled', 'disabled');
                    }
                }
                if (noteCountEl) {
                    if (conversationNotes.length > 0) {
                        noteCountEl.textContent = String(conversationNotes.length);
                        noteCountEl.style.display = 'inline-flex';
                    } else {
                        noteCountEl.textContent = '';
                        noteCountEl.style.display = 'none';
                    }
                }

                const metaBtnEl = document.getElementById('wb-contact-meta-btn');
                if (metaBtnEl) {
                    const contactNotes = meta && Array.isArray(meta.contact_notes) ? meta.contact_notes : [];
                    if (contactNotes.length === 0) {
                        metaBtnEl.setAttribute('disabled', 'disabled');
                        metaBtnEl.style.opacity = '0.4';
                    } else {
                        metaBtnEl.removeAttribute('disabled');
                        metaBtnEl.style.opacity = '1';
                    }
                }
            }

            function renderMessageSearchResults(items, query) {
                const list = document.getElementById('wb-message-search-results');
                if (!list) return;
                const q = query ? String(query).trim() : '';
                if (!q) {
                    list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.searchHint) + '</div>';
                    return;
                }
                if (!items || items.length === 0) {
                    list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.searchNoResults) + '</div>';
                    return;
                }

                let html = '';
                items.forEach(function (msg) {
                    const body = msg && msg.body ? String(msg.body) : '';
                    const type = msg && msg.type ? String(msg.type) : 'text';
                    const when = formatTime(msg && (msg.wa_timestamp || msg.created_at));
                    const direction = msg && msg.direction === 'out'
                        ? (currentLocale.indexOf('ar') === 0 ? 'صادرة' : 'Outgoing')
                        : (currentLocale.indexOf('ar') === 0 ? 'واردة' : 'Incoming');
                    const preview = body || '[' + type + ']';
                    html += '<div class="wb-search-result" data-message-id="' + escapeHtml(msg.id) + '">';
                    html += '<div class="wb-search-result-meta"><span>' + escapeHtml(direction) + '</span><span>' + escapeHtml(when) + '</span></div>';
                    html += '<div class="wb-search-result-body">' + escapeHtml(preview) + '</div>';
                    html += '</div>';
                });
                list.innerHTML = html;
            }

            function searchMessagesInConversation(query) {
                const list = document.getElementById('wb-message-search-results');
                const q = query ? String(query).trim() : '';
                if (!list) return;
                if (!activeConversationId || !messageSearchUrlTemplate) {
                    list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.noResults) + '</div>';
                    return;
                }
                if (!q) {
                    renderMessageSearchResults([], '');
                    return;
                }

                list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.searchLoading) + '</div>';
                $.get(messageSearchUrlTemplate.replace('__ID__', activeConversationId), { q: q, limit: 50 })
                    .done(function (res) {
                        const items = res && res.data && res.data.items ? res.data.items : [];
                        renderMessageSearchResults(items, q);
                    })
                    .fail(function () {
                        list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.searchNoResults) + '</div>';
                    });
            }

            function renderChatSettings(meta) {
                const summary = document.getElementById('wb-chat-settings-summary');
                if (!summary) return;
                if (!meta || !meta.conversation) {
                    summary.innerHTML = '<div class="wb-empty">' + escapeHtml(t.noResults) + '</div>';
                    return;
                }

                const contactNameEl = document.querySelector('.wb-chat-header .wb-contact-name');
                const contactStatusEl = document.querySelector('.wb-chat-header .wb-contact-status');
                const conversation = meta.conversation || {};
                const account = meta.account || null;
                const tags = meta.tags || [];
                const notes = meta.notes || [];
                const conversationStatus = String(conversation.status || 'open');
                const statusText = conversationStatus === 'resolved'
                    ? t.resolved
                    : (conversationStatus === 'snoozed' ? t.snoozed : t.open);
                const tagsText = tags.length
                    ? tags.map(function (tag) { return tag.name; }).join(currentLocale.indexOf('ar') === 0 ? '، ' : ', ')
                    : t.noResults;
                const notesText = notes.length
                    ? notes.slice(0, 3).map(function (note) { return note.body; }).join('\n\n')
                    : t.settingsNotesEmpty;
                let html = '';
                html += '<div class="wb-settings-item"><div class="wb-settings-label">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'الاسم' : 'Name') + '</div><div class="wb-settings-value">' + escapeHtml(contactNameEl ? contactNameEl.textContent : (conversation.display_name || conversation.wa_id || '')) + '</div></div>';
                html += '<div class="wb-settings-item"><div class="wb-settings-label">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'رقم واتساب' : 'WhatsApp ID') + '</div><div class="wb-settings-value">' + escapeHtml(conversation.wa_id || '') + '</div></div>';
                html += '<div class="wb-settings-item"><div class="wb-settings-label">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'الحالة' : 'Status') + '</div><div class="wb-settings-value">' + escapeHtml(statusText) + '</div></div>';
                html += '<div class="wb-settings-item"><div class="wb-settings-label">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'الحساب' : 'Account') + '</div><div class="wb-settings-value">' + escapeHtml(account ? account.name : '') + '</div></div>';
                html += '<div class="wb-settings-item"><div class="wb-settings-label">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'الوصف المختصر' : 'Subtitle') + '</div><div class="wb-settings-value">' + escapeHtml(contactStatusEl ? contactStatusEl.textContent : '') + '</div></div>';
                html += '<div class="wb-settings-item"><div class="wb-settings-label">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'الوسوم' : 'Tags') + '</div><div class="wb-settings-value">' + escapeHtml(tagsText) + '</div></div>';
                html += '<div class="wb-settings-item"><div class="wb-settings-label">' + escapeHtml(currentLocale.indexOf('ar') === 0 ? 'آخر الملاحظات' : 'Recent Notes') + '</div><div class="wb-settings-value" style="white-space:pre-wrap;">' + escapeHtml(notesText) + '</div></div>';
                summary.innerHTML = html;
            }

            function bindHeaderActions() {
                const searchBtn = document.getElementById('wb-message-search-btn');
                const settingsBtn = document.getElementById('wb-chat-settings-btn');
                const searchCloseBtn = document.getElementById('wb-message-search-close');
                const searchBackdrop = document.getElementById('wb-message-search-backdrop');
                const searchInput = document.getElementById('wb-message-search-input');
                const searchResults = document.getElementById('wb-message-search-results');
                const settingsCloseBtn = document.getElementById('wb-chat-settings-close');
                const settingsBackdrop = document.getElementById('wb-chat-settings-backdrop');
                const settingsTagsBtn = document.getElementById('wb-settings-tags-btn');
                const settingsNotesBtn = document.getElementById('wb-settings-notes-btn');
                const settingsResolveBtn = document.getElementById('wb-settings-resolve-btn');

                function closeSearch() {
                    setModalOpenById('wb-message-search-modal', false);
                }

                function openSearch() {
                    if (!activeConversationId) return;
                    setModalOpenById('wb-message-search-modal', true);
                    renderMessageSearchResults([], '');
                    if (searchInput) {
                        searchInput.value = '';
                        searchInput.focus();
                    }
                }

                function closeSettings() {
                    setModalOpenById('wb-chat-settings-modal', false);
                }

                function openSettings() {
                    if (!activeConversationId) return;
                    setModalOpenById('wb-chat-settings-modal', true);
                    renderChatSettings(metaCache);
                    $.when(loadMeta()).always(function () {
                        renderChatSettings(metaCache);
                    });
                }

                if (searchBtn) searchBtn.addEventListener('click', openSearch);
                if (settingsBtn) settingsBtn.addEventListener('click', openSettings);
                if (searchCloseBtn) searchCloseBtn.addEventListener('click', closeSearch);
                if (searchBackdrop) searchBackdrop.addEventListener('click', closeSearch);
                if (settingsCloseBtn) settingsCloseBtn.addEventListener('click', closeSettings);
                if (settingsBackdrop) settingsBackdrop.addEventListener('click', closeSettings);
                if (searchInput) {
                    searchInput.addEventListener('input', function () {
                        if (messageSearchTimer) clearTimeout(messageSearchTimer);
                        messageSearchTimer = setTimeout(function () {
                            searchMessagesInConversation(searchInput.value);
                        }, 250);
                    });
                }
                if (searchResults) {
                    searchResults.addEventListener('click', function (e) {
                        const item = e.target && e.target.closest ? e.target.closest('.wb-search-result') : null;
                        if (!item) return;
                        const messageId = item.getAttribute('data-message-id');
                        if (!messageId) return;
                        const visible = highlightMessageById(messageId);
                        if (visible) {
                            closeSearch();
                            return;
                        }
                        showInfoDialog(t.messageNotVisible);
                    });
                }
                if (settingsTagsBtn) {
                    settingsTagsBtn.addEventListener('click', function () {
                        closeSettings();
                        const btn = document.getElementById('wb-tag-btn');
                        if (btn) btn.click();
                    });
                }
                if (settingsNotesBtn) {
                    settingsNotesBtn.addEventListener('click', function () {
                        closeSettings();
                        const btn = document.getElementById('wb-note-btn');
                        if (btn) btn.click();
                    });
                }
                if (settingsResolveBtn) {
                    settingsResolveBtn.addEventListener('click', function () {
                        closeSettings();
                        const btn = document.getElementById('wb-resolve-btn');
                        if (btn) btn.click();
                    });
                }
            }

            function loadMeta() {
                if (!activeConversationId || !metaUrlTemplate) return $.Deferred().resolve().promise();
                const requestedConversationId = activeConversationId;
                if (metaLoadingConversationId === requestedConversationId) return $.Deferred().resolve().promise();
                metaLoadingConversationId = requestedConversationId;
                const url = metaUrlTemplate.replace('__ID__', requestedConversationId);
                return $.get(url)
                    .done(function (res) {
                        if (activeConversationId !== requestedConversationId) return;
                        if (res && res.data) {
                            metaCache = res.data;
                            updateActiveConversationUi({
                                id: metaCache.conversation ? metaCache.conversation.id : null,
                                assigned_crm_user_id: metaCache.conversation ? metaCache.conversation.assigned_crm_user_id : null,
                                wa_id: metaCache.conversation ? metaCache.conversation.wa_id : '',
                                display_name: metaCache.conversation ? metaCache.conversation.display_name : '',
                                last_activity: metaCache.conversation ? metaCache.conversation.last_activity : null,
                                profile_pic: metaCache.conversation ? metaCache.conversation.profile_pic : null
                            });
                            renderMeta(metaCache);
                        }
                    })
                    .always(function () {
                        if (metaLoadingConversationId === requestedConversationId) {
                            metaLoadingConversationId = null;
                        }
                    });
            }

            function bindActionMenu() {
                const menu = document.getElementById('wb-action-menu');
                const toggle = document.getElementById('wb-action-menu-toggle');
                const panel = document.getElementById('wb-action-menu-panel');
                if (!menu || !toggle || !panel) return;

                function setOpen(open) {
                    menu.classList.toggle('is-open', open);
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                }

                toggle.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    setOpen(!menu.classList.contains('is-open'));
                });

                panel.addEventListener('click', function (e) {
                    if (e.target && e.target.closest && e.target.closest('.wb-qa-btn')) {
                        setOpen(false);
                    }
                });

                document.addEventListener('click', function (e) {
                    if (!menu.classList.contains('is-open')) return;
                    const inside = e.target && e.target.closest ? e.target.closest('#wb-action-menu') : null;
                    if (!inside) setOpen(false);
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        setOpen(false);
                    }
                });
            }

            function renderTagsPicker(items, selectedIds) {
                const list = document.getElementById('wb-tags-list');
                if (!list) return;
                if (!items || items.length === 0) {
                    list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.noTagsAvailable) + '</div>';
                    return;
                }
                const selected = new Set((selectedIds || []).map(function (x) { return Number(x); }));
                let html = '';
                items.forEach(function (t) {
                    const id = Number(t.id);
                    const name = t && t.name ? String(t.name) : '';
                    const color = t && t.color ? String(t.color) : '';
                    const checked = selected.has(id) ? ' checked' : '';
                    const style = color ? ' style="background:' + escapeHtml(color) + '22;border-color:' + escapeHtml(color) + '55;"' : '';
                    html += '<label class="wb-contact-item" style="cursor:pointer;"' + style + '>';
                    html += '<input type="checkbox" class="wb-tag-check" value="' + escapeHtml(id) + '"' + checked + ' style="width:18px;height:18px;">';
                    html += '<div class="wb-contact-main" style="display:flex;align-items:center;gap:8px;">';
                    if (color) {
                        html += '<span style="width:12px;height:12px;border-radius:50%;background:' + escapeHtml(color) + ';flex-shrink:0;display:inline-block;"></span>';
                    }
                    html += '<div class="wb-contact-name">' + escapeHtml(name) + '</div>';
                    html += '</div>';
                    html += '</label>';
                });
                list.innerHTML = html;
            }

            function setConversationTags(tagIds) {
                if (!activeConversationId || !setTagsUrlTemplate) return $.Deferred().reject().promise();
                const url = setTagsUrlTemplate.replace('__ID__', activeConversationId);
                const ids = (tagIds || []).map(function (x) { return Number(x); }).filter(function (x) { return !isNaN(x); });
                return $.ajax({
                    url: url,
                    type: 'PUT',
                    contentType: 'application/json',
                    data: JSON.stringify({ tag_ids: ids }),
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                });
            }

            function loadTags(search) {
                const list = document.getElementById('wb-tags-list');
                if (!list) return;
                if (!tagsUrl) {
                    list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.tagsApiUnavailable) + '</div>';
                    return;
                }
                list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.loading) + '</div>';
                $.get(tagsUrl, { search: search || '' })
                    .done(function (res) {
                        const items = res && res.data && res.data.items ? res.data.items : [];
                        const selectedIds = metaCache && metaCache.tags ? metaCache.tags.map(function (t) { return t.id; }) : [];
                        renderTagsPicker(items, selectedIds);
                    })
                    .fail(function () {
                        list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.loadTagsError) + '</div>';
                    });
            }

            function saveTags() {
                const checks = Array.from(document.querySelectorAll('.wb-tag-check:checked'));
                const ids = checks.map(function (c) { return Number(c.value); }).filter(function (x) { return !isNaN(x); });
                setConversationTags(ids)
                    .done(function () {
                        loadMeta();
                        loadConversations();
                        setModalOpenById('wb-tags-modal', false);
                    })
                    .fail(function (xhr) {
                        const json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                        const errors = json.errors ? Object.values(json.errors) : [];
                        const firstError = errors.length && errors[0] && errors[0][0] ? errors[0][0] : null;
                        const msg = firstError || json.message || (currentLocale.indexOf('ar') === 0 ? 'حدث خطأ أثناء حفظ الوسوم.' : 'An error occurred while saving tags.');
                        if (window.errorToster) { errorToster(msg); } else { showInfoDialog(msg); }
                    });
            }

            function normalizeHex(val) {
                if (!val) return null;
                let v = String(val).trim();
                if (!v) return null;
                if (v[0] !== '#') v = '#' + v;
                if (/^#[0-9a-fA-F]{3}$/.test(v)) {
                    v = '#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3];
                }
                if (!/^#[0-9a-fA-F]{6}$/.test(v)) return null;
                return v.toLowerCase();
            }

            function createTag() {
                const nameEl = document.getElementById('wb-new-tag-name');
                const colorEl = document.getElementById('wb-new-tag-color');
                const colorPickerEl = document.getElementById('wb-new-tag-color-picker');
                if (!nameEl || !tagsStoreUrl) return;
                const name = nameEl.value ? String(nameEl.value).trim() : '';
                const color = colorEl && colorEl.value ? String(colorEl.value).trim() : '';
                if (!name) return;
                const normalizedColor = normalizeHex(color);
                $.post(tagsStoreUrl, { name: name, color: normalizedColor || (color || null) })
                    .done(function () {
                        nameEl.value = '';
                        if (colorEl) colorEl.value = '';
                        if (colorPickerEl) colorPickerEl.value = '#6c757d';
                        loadTags(document.getElementById('wb-tags-search') ? document.getElementById('wb-tags-search').value : '');
                    });
            }

            function bindTags() {
                const btn = document.getElementById('wb-tag-btn');
                const closeBtn = document.getElementById('wb-tags-close');
                const backdrop = document.getElementById('wb-tags-backdrop');
                const search = document.getElementById('wb-tags-search');
                const saveBtn = document.getElementById('wb-save-tags-btn');
                const clearBtn = document.getElementById('wb-clear-tags-btn');
                const createBtn = document.getElementById('wb-create-tag-btn');
                const colorPicker = document.getElementById('wb-new-tag-color-picker');
                const colorText = document.getElementById('wb-new-tag-color');

                function close() {
                    setModalOpenById('wb-tags-modal', false);
                }

                function open() {
                    if (!activeConversationId) return;
                    setModalOpenById('wb-tags-modal', true);
                    if (search) {
                        search.value = '';
                        search.focus();
                    }
                    if (colorPicker && colorText) {
                        const normalized = normalizeHex(colorText.value);
                        if (normalized) colorPicker.value = normalized;
                    }
                    $.when(loadMeta()).always(function () {
                        loadTags('');
                    });
                }

                if (btn) {
                    btn.addEventListener('click', open);
                    if (!activeConversationId) btn.setAttribute('disabled', 'disabled');
                }
                if (closeBtn) closeBtn.addEventListener('click', close);
                if (backdrop) backdrop.addEventListener('click', close);
                if (saveBtn) saveBtn.addEventListener('click', saveTags);
                if (clearBtn) {
                    clearBtn.addEventListener('click', function () {
                        setConversationTags([])
                            .done(function () {
                                loadMeta();
                                loadConversations();
                                setModalOpenById('wb-tags-modal', false);
                            })
                            .fail(function () {
                                showInfoDialog(currentLocale.indexOf('ar') === 0 ? 'لا تملك الصلاحية لإزالة الوسوم.' : 'You do not have permission to remove tags.');
                            });
                    });
                }
                if (createBtn) createBtn.addEventListener('click', createTag);
                if (colorPicker && colorText) {
                    colorPicker.addEventListener('input', function () {
                        colorText.value = colorPicker.value || '';
                    });
                    colorText.addEventListener('input', function () {
                        const normalized = normalizeHex(colorText.value);
                        if (normalized) colorPicker.value = normalized;
                    });
                }
                if (search) {
                    let t = null;
                    search.addEventListener('input', function () {
                        if (t) clearTimeout(t);
                        t = setTimeout(function () {
                            loadTags(search.value);
                        }, 250);
                    });
                }
            }

            function bindTagPills() {
                if (!canUpdateTags) return;
                const tagsWrap = document.getElementById('wb-tags-pills');
                if (!tagsWrap) return;
                tagsWrap.addEventListener('click', function (e) {
                    const btn = e.target && e.target.closest ? e.target.closest('.wb-tag-remove') : null;
                    if (!btn) return;
                    e.preventDefault();
                    e.stopPropagation();
                    const id = btn.getAttribute('data-tag-id');
                    const tagId = id ? Number(id) : NaN;
                    if (isNaN(tagId) || !metaCache || !metaCache.tags) return;
                    const remaining = metaCache.tags
                        .map(function (t) { return Number(t.id); })
                        .filter(function (x) { return !isNaN(x) && x !== tagId; });
                    setConversationTags(remaining)
                        .done(function () {
                            loadMeta();
                            loadConversations();
                        })
                        .fail(function () {
                            showInfoDialog(currentLocale.indexOf('ar') === 0 ? 'تعذر إزالة الوسم.' : 'Failed to remove tag.');
                        });
                });
            }

            function renderNotesList(notes) {
                const list = document.getElementById('wb-notes-list');
                if (!list) return;
                if (!notes || notes.length === 0) {
                    list.innerHTML = '<div class="wb-empty">' + escapeHtml(t.noNotes) + '</div>';
                    return;
                }
                let html = '';
                notes.forEach(function (n) {
                    const adminName = n && n.user && n.user.name ? String(n.user.name) : t.system;
                    const when = formatDateTime(n.created_at);
                    html += '<div class="wb-note-item">';
                    html += '<div class="wb-note-meta"><span>' + escapeHtml(adminName) + '</span><span>' + escapeHtml(when) + '</span></div>';
                    html += '<div style="white-space:pre-wrap;color:var(--wb-text);">' + escapeHtml(n.body || '') + '</div>';
                    html += '</div>';
                });
                list.innerHTML = html;
            }

            function addNote() {
                const bodyEl = document.getElementById('wb-note-body');
                if (!bodyEl || !activeConversationId || !addNoteUrlTemplate) return;
                const body = bodyEl.value ? String(bodyEl.value).trim() : '';
                if (!body) return;
                const url = addNoteUrlTemplate.replace('__ID__', activeConversationId);
                $.post(url, { body: body })
                    .done(function () {
                        bodyEl.value = '';
                        loadMeta().done(function () {
                            renderNotesList(metaCache && metaCache.notes ? metaCache.notes : []);
                        });
                    });
            }

            function bindNotes() {
                const btn = document.getElementById('wb-note-btn');
                const closeBtn = document.getElementById('wb-notes-close');
                const backdrop = document.getElementById('wb-notes-backdrop');
                const addBtn = document.getElementById('wb-add-note-btn');

                function close() {
                    setModalOpenById('wb-notes-modal', false);
                }

                function open() {
                    if (!activeConversationId) return;
                    setModalOpenById('wb-notes-modal', true);
                    loadMeta().done(function () {
                        renderNotesList(metaCache && metaCache.notes ? metaCache.notes : []);
                    });
                }

                if (btn) {
                    btn.addEventListener('click', open);
                    if (!activeConversationId) btn.setAttribute('disabled', 'disabled');
                }
                if (closeBtn) closeBtn.addEventListener('click', close);
                if (backdrop) backdrop.addEventListener('click', close);
                if (addBtn) addBtn.addEventListener('click', addNote);
            }

            function resolveToggle() {
                if (!activeConversationId || !resolveUrlTemplate) return;
                const url = resolveUrlTemplate.replace('__ID__', activeConversationId);
                $.ajax({ url: url, type: 'PUT', data: {} })
                    .done(function () {
                        loadMeta();
                        loadConversations();
                    });
            }

            function bindResolve() {
                const btn = document.getElementById('wb-resolve-btn');
                if (!btn) return;
                btn.addEventListener('click', resolveToggle);
                if (!activeConversationId) btn.setAttribute('disabled', 'disabled');
            }

            function bindChatResize() {
                const inbox = document.querySelector('.wb-inbox');
                const button = document.getElementById('wb-chat-resize-btn');
                if (!inbox || !button) return;

                const expandLabel = currentLocale.indexOf('ar') === 0 ? 'تكبير المحادثة' : 'Expand chat';
                const restoreLabel = currentLocale.indexOf('ar') === 0 ? 'العودة للحجم الطبيعي' : 'Restore chat size';

                function setExpanded(expanded) {
                    inbox.classList.toggle('is-expanded', expanded);
                    button.classList.toggle('is-expanded', expanded);
                    document.body.classList.toggle('wb-chat-expanded', expanded);
                    button.setAttribute('aria-pressed', expanded ? 'true' : 'false');
                    button.setAttribute('aria-label', expanded ? restoreLabel : expandLabel);
                    button.setAttribute('title', expanded ? restoreLabel : expandLabel);
                }

                button.addEventListener('click', function () {
                    setExpanded(!inbox.classList.contains('is-expanded'));
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && inbox.classList.contains('is-expanded')) {
                        setExpanded(false);
                        button.focus();
                    }
                });

                window.addEventListener('pagehide', function () {
                    document.body.classList.remove('wb-chat-expanded');
                });
            }

            function bindSaveConversationContact() {
                const button = document.getElementById('wb-save-contact-btn');
                if (!button) return;
                let saving = false;
                button.addEventListener('click', async function () {
                    if (!activeConversationId || saving) return;
                    const conversationId = activeConversationId;
                    const nameElement = document.querySelector('.wb-chat-header .wb-contact-name');
                    const initialName = nameElement ? nameElement.textContent.trim() : '';
                    const save = function (name) {
                        return $.ajax({
                            url: root.dataset.saveContactUrlTemplate.replace('__ID__', conversationId),
                            type: 'POST',
                            headers: { 'X-CSRF-TOKEN': root.dataset.csrfToken, 'Accept': 'application/json' },
                            data: { name: name },
                        });
                    };
                    saving = true;
                    button.disabled = true;
                    try {
                        if (window.Swal) {
                            const result = await Swal.fire({
                                title: windowText.contact_save,
                                input: 'text', inputLabel: windowText.contact_name,
                                inputValue: initialName, inputAttributes: { maxlength: 255, autocomplete: 'name' },
                                showCancelButton: true, confirmButtonText: windowText.contact_confirm,
                                cancelButtonText: windowText.close,
                                showLoaderOnConfirm: true,
                                allowOutsideClick: () => !Swal.isLoading(),
                                preConfirm: async function (value) {
                                    const name = value.trim();
                                    if (!name) { Swal.showValidationMessage(windowText.contact_name_required); return false; }
                                    try { return await save(name); }
                                    catch (xhr) { Swal.showValidationMessage(getAjaxErrorMessage(xhr)); return false; }
                                },
                            });
                            if (!result.isConfirmed) return;
                        } else {
                            const name = window.prompt(windowText.contact_name, initialName);
                            if (name === null) return;
                            if (!name.trim()) { showInfoDialog(windowText.contact_name_required); return; }
                            await save(name.trim());
                        }
                        if (activeConversationId === conversationId) {
                            button.hidden = true;
                            loadMeta();
                        }
                        loadConversations(false);
                        showInfoDialog(windowText.contact_saved);
                    } catch (xhr) {
                        showInfoDialog(getAjaxErrorMessage(xhr));
                    } finally {
                        saving = false;
                        button.disabled = !activeConversationId;
                    }
                });
            }

            function bindContactNotesBanner() {
                const banner = document.getElementById('wb-contact-notes-banner');
                const panel = document.getElementById('wb-contact-meta-panel');
                if (!banner || !panel) return;

                banner.addEventListener('click', function () {
                    if (!activeConversationId) return;
                    setModalOpenById('wb-contact-meta-panel', true);
                });

                const metaBtn = document.getElementById('wb-contact-meta-btn');
                if (metaBtn) {
                    metaBtn.addEventListener('click', function () {
                        if (!activeConversationId) return;
                        const notes = metaCache && Array.isArray(metaCache.contact_notes) ? metaCache.contact_notes : [];
                        if (notes.length === 0) return;
                        const modalBody = document.getElementById('wb-contact-notes-modal-body');
                        if (modalBody) {
                            modalBody.innerHTML = notes.map(function (n) {
                                const noteText = n.note ? String(n.note) : '';
                                const dateStr = n.created_at ? String(n.created_at).substring(0, 10) : '';
                                return '<div class="border rounded p-3 mb-2"><p class="mb-1">' + escapeHtml(noteText) + '</p>'
                                    + (dateStr ? '<small class="text-muted">' + escapeHtml(dateStr) + '</small>' : '') + '</div>';
                            }).join('');
                        }
                        const modalEl = document.getElementById('wb-contact-notes-modal');
                        if (modalEl && window.bootstrap) {
                            const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
                            bsModal.show();
                        }
                    });
                }

                const closeBtn = document.getElementById('wb-contact-meta-close');
                const backdrop = document.getElementById('wb-contact-meta-backdrop');
                if (closeBtn) {
                    closeBtn.addEventListener('click', function () {
                        setModalOpenById('wb-contact-meta-panel', false);
                    });
                }
                if (backdrop) {
                    backdrop.addEventListener('click', function () {
                        setModalOpenById('wb-contact-meta-panel', false);
                    });
                }
            }

            setTimeout(function () {
                bindSearch();
                bindAssignmentControls();
                bindConversationSelection();
                bindConversationsPagination();
                bindMessagesPagination();
                bindConversationTabs();
                bindComposerSubmit();
                bindReplyBar();
                bindComposerTools();
                bindComposerEmoji();
                bindComposerAiSuggest();
                bindAttachments();
                bindQuickReplies();
                bindOffers();
                bindNewMessageModal();
                bindHeaderActions();
                bindActionMenu();
                bindTags();
                bindNotes();
                bindResolve();
                bindChatResize();
                bindTagPills();
                bindGlobalAudioPlayer();
                bindMessageActions();
                bindContactNotesBanner();
                bindSaveConversationContact();

                // Prevent the mobile keyboard from popping up and covering the chat on
                // load. `pageshow` also fires on a back/forward-cache (bfcache) restore —
                // this setTimeout does not run again then, but the listener persists and
                // re-applies the guard so reopening the page keeps the keyboard closed.
                blurComposerOnMobile();
                window.addEventListener('pageshow', function () {
                    blurComposerOnMobile();
                });

                tick();
                setInterval(tick, 3000);
                // Nothing needs refreshing while the tab is in the background.
                document.addEventListener('visibilitychange', function () {
                    if (!document.hidden) tick();
                });
            }, 500);
        })();

    </script>
@endsection
