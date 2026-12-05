<script>
        (function () {
            const root = document.getElementById('whatsapp-analytics-root');
            if (!root) {
                return;
            }

            const url = root.dataset.url || '';
            const currentUrl = root.dataset.currentUrl || url;
            const tNoData = root.dataset.tNoData || '';
            const tNoResponder = root.dataset.tNoResponder || tNoData;
            const tError = root.dataset.tError || '';
            const feedback = document.getElementById('wa-feedback');
            const trendEl = document.getElementById('wa-trend');
            const sourcesEl = document.getElementById('wa-sources');
            const sourceLabels = {
                organic: @json(__('whatsapp_source_organic')),
                broadcast: @json(__('whatsapp_source_broadcast')),
                ads: @json(__('whatsapp_source_ads')),
                other: @json(__('whatsapp_source_other')),
            };

            function escapeHtml(value) {
                return String(value === null || value === undefined ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function formatNumber(value) {
                return new Intl.NumberFormat(document.documentElement.lang || undefined).format(value || 0);
            }

            function setText(id, value) {
                const el = document.getElementById(id);
                if (el) {
                    el.textContent = value;
                }
            }

            function showError(message) {
                if (!feedback) {
                    return;
                }
                feedback.textContent = message || tError;
                feedback.classList.remove('d-none');
            }

            function clearError() {
                if (!feedback) {
                    return;
                }
                feedback.textContent = '';
                feedback.classList.add('d-none');
            }

            function renderTrend(trend) {
                const labels = (trend && trend.labels) || [];
                const counts = (trend && trend.counts) || [];
                const max = Math.max.apply(null, counts.concat([0]));

                if (!counts.length || max <= 0) {
                    trendEl.innerHTML = '<div class="wa-rp-empty" role="status">' + escapeHtml(tNoData) + '</div>';
                    return;
                }

                trendEl.innerHTML = counts.map(function (count, index) {
                    const height = count > 0 ? Math.max(4, Math.round((count / max) * 100)) : 0;
                    return '<div class="wa-trend-col" role="listitem">' +
                        '<span class="wa-trend-value">' + escapeHtml(formatNumber(count)) + '</span>' +
                        '<div class="wa-trend-bar" style="height:' + height + '%"></div>' +
                        '<span class="wa-trend-label">' + escapeHtml(labels[index] || '') + '</span>' +
                        '</div>';
                }).join('');
            }

            function renderSources(sources, sourcesPct) {
                const keys = ['organic', 'broadcast', 'ads', 'other'];
                const hasData = keys.some(function (key) {
                    return (sources && sources[key]) > 0;
                });

                if (!hasData) {
                    sourcesEl.innerHTML = '<div class="wa-rp-empty" role="status">' + escapeHtml(tNoData) + '</div>';
                    return;
                }

                sourcesEl.innerHTML = keys.map(function (key) {
                    const count = (sources && sources[key]) || 0;
                    const pct = (sourcesPct && sourcesPct[key]) || 0;
                    return '<div class="wa-source-row">' +
                        '<div class="wa-source-head">' +
                        '<span>' + escapeHtml(sourceLabels[key] || key) + '</span>' +
                        '<span class="wa-source-count">' + escapeHtml(formatNumber(count)) + ' · ' + pct + '%</span>' +
                        '</div>' +
                        '<div class="wa-source-track" role="progressbar" aria-valuenow="' + pct + '" aria-valuemin="0" aria-valuemax="100">' +
                        '<div class="wa-source-fill" style="width:' + pct + '%"></div>' +
                        '</div>' +
                        '</div>';
                }).join('');
            }

            let lastData = null;

            function render(data) {
                lastData = data;
                setText('wa-total-messages', formatNumber(data.totalMessages));
                setText('wa-inbound-messages', formatNumber(data.inboundMessages));
                setText('wa-outbound-messages', formatNumber(data.outboundMessages));
                setText('wa-total-conversations', formatNumber(data.totalConversations));
                setText('wa-new-conversations', formatNumber(data.newConversations));
                setText('wa-response-rate', data.responseRate === null ? '—' : data.responseRate + '%');
                setText('wa-avg-response', data.avgResponseHuman || '—');
                setText('wa-top-responder', data.topResponder ? data.topResponder.name : tNoResponder);
                setText('wa-top-responder-replies', data.topResponder ? formatNumber(data.topResponder.replies) : '0');

                renderTrend(data.trend);
                renderSources(data.sources, data.sourcesPct);
            }

            function setActiveDays(days) {
                root.querySelectorAll('.wa-days-btn').forEach(function (button) {
                    const isActive = Number(button.dataset.days) === Number(days);
                    button.classList.toggle('is-active', isActive);
                    if (isActive) {
                        root.querySelectorAll('.wa-period-chip').forEach(function (chip) {
                            chip.textContent = button.dataset.label || '';
                        });
                    }
                    button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
                root.dataset.days = String(days);
            }

            function load(days) {
                clearError();
                root.setAttribute('aria-busy', 'true');
                root.querySelectorAll('.wa-days-btn').forEach(function (button) {
                    button.disabled = true;
                });

                fetch(url + '?days=' + encodeURIComponent(days), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('request failed');
                        }
                        return response.json();
                    })
                    .then(function (payload) {
                        render(payload.data || {});
                        setActiveDays(days);

                        if (window.history && window.history.replaceState) {
                            window.history.replaceState(null, '', currentUrl + '?days=' + encodeURIComponent(days));
                        }
                    })
                    .catch(function () {
                        showError(tError);
                    })
                    .finally(function () {
                        root.setAttribute('aria-busy', 'false');
                        root.querySelectorAll('.wa-days-btn').forEach(function (button) {
                            button.disabled = false;
                        });
                    });
            }

            root.querySelectorAll('.wa-days-btn').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (button.classList.contains('is-active')) {
                        return;
                    }
                    load(button.dataset.days);
                });
            });

            function csvCell(value) {
                return '"' + String(value === null || value === undefined ? '' : value).replace(/"/g, '""') + '"';
            }

            function exportCsv() {
                const data = lastData || {};
                const rows = [
                    [@json(__('whatsapp_total_messages')), data.totalMessages],
                    [@json(__('whatsapp_messages_in')), data.inboundMessages],
                    [@json(__('whatsapp_messages_out')), data.outboundMessages],
                    [@json(__('whatsapp_total_conversations')), data.totalConversations],
                    [@json(__('whatsapp_new_conversations')), data.newConversations],
                    [@json(__('whatsapp_response_rate')), data.responseRate === null ? '' : data.responseRate + '%'],
                    [@json(__('whatsapp_avg_response')), data.avgResponseHuman || ''],
                    [@json(__('crm_dashboard.top_responder')), data.topResponder ? data.topResponder.name : ''],
                    [@json(__('crm_dashboard.reply_count')), data.topResponder ? data.topResponder.replies : 0],
                    [],
                    [@json(__('whatsapp_conversations_over_time'))],
                ];
                const trend = data.trend || {};
                (trend.labels || []).forEach(function (label, index) {
                    rows.push([label, (trend.counts || [])[index] || 0]);
                });
                rows.push([], [@json(__('whatsapp_conversation_sources'))]);
                ['organic', 'broadcast', 'ads', 'other'].forEach(function (key) {
                    rows.push([sourceLabels[key] || key, (data.sources || {})[key] || 0, ((data.sourcesPct || {})[key] || 0) + '%']);
                });

                const csv = '\ufeff' + rows.map(function (row) {
                    return row.map(csvCell).join(',');
                }).join('\r\n');
                const link = document.createElement('a');
                link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
                link.download = 'whatsapp-report-' + (root.dataset.days || '') + 'd.csv';
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function () {
                    URL.revokeObjectURL(link.href);
                }, 1000);
            }

            const exportBtn = document.getElementById('wa-export-btn');
            if (exportBtn) {
                exportBtn.addEventListener('click', exportCsv);
            }

            render({
                totalMessages: @json($totalMessages),
                inboundMessages: @json($inboundMessages),
                outboundMessages: @json($outboundMessages),
                totalConversations: @json($totalConversations),
                newConversations: @json($newConversations),
                responseRate: @json($responseRate),
                avgResponseHuman: @json($avgResponseHuman),
                topResponder: @json($topResponder),
                trend: @json($trend),
                sources: @json($sources),
                sourcesPct: @json($sourcesPct),
            });
        })();
    </script>
