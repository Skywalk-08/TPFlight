(function () {
    'use strict';

    var container = document.getElementById('dashboardChart');
    if (!container) {
        return;
    }

    var raw = container.getAttribute('data-chart');
    if (!raw) {
        return;
    }

    var payload;
    try {
        payload = JSON.parse(raw);
    } catch (e) {
        return;
    }

    var points = Array.isArray(payload.points) ? payload.points : [];
    var tooltip = document.getElementById('dashboardChartTooltip');
    var modeButtons = document.querySelectorAll('[data-chart-mode]');
    var legendItems = document.querySelectorAll('[data-legend-mode]');
    var currentMode = 'revenue';

    function formatCurrency(value) {
        return new Intl.NumberFormat('fr-FR', {
            maximumFractionDigits: 0
        }).format(Math.round(value)) + ' Ar';
    }

    function formatCompactAxis(value, isCurrency) {
        if (!isCurrency) {
            return String(Math.round(value));
        }
        if (value >= 1000000) {
            var m = value / 1000000;
            return (m % 1 === 0 ? m.toFixed(0) : m.toFixed(1).replace('.', ',')) + ' M';
        }
        if (value >= 1000) {
            var k = value / 1000;
            return (k % 1 === 0 ? k.toFixed(0) : k.toFixed(1).replace('.', ',')) + ' k';
        }
        return String(Math.round(value));
    }

    function niceMax(rawMax, isCurrency) {
        if (rawMax <= 0) {
            return isCurrency ? 100000 : 4;
        }
        if (!isCurrency && rawMax <= 4) {
            return 4;
        }
        var magnitude = Math.pow(10, Math.floor(Math.log10(rawMax)));
        var residual = rawMax / magnitude;
        var niceResidual = 10;
        if (residual <= 1.2) {
            niceResidual = 1.2;
        } else if (residual <= 1.5) {
            niceResidual = 1.5;
        } else if (residual <= 2) {
            niceResidual = 2;
        } else if (residual <= 2.5) {
            niceResidual = 2.5;
        } else if (residual <= 3) {
            niceResidual = 3;
        } else if (residual <= 4) {
            niceResidual = 4;
        } else if (residual <= 5) {
            niceResidual = 5;
        } else if (residual <= 6) {
            niceResidual = 6;
        } else if (residual <= 8) {
            niceResidual = 8;
        }
        return Math.ceil(niceResidual * magnitude);
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function showTooltip(point, clientX, clientY) {
        if (!tooltip) {
            return;
        }
        tooltip.innerHTML =
            '<strong>' + escapeHtml(point.fullLabel) + '</strong>' +
            '<span>CA réalisé (Terminé) : <b>' + escapeHtml(formatCurrency(point.revenueRealized)) + '</b></span>' +
            '<span>CA prévu (Confirmé / Planifié) : <b>' + escapeHtml(formatCurrency(point.revenuePlanned)) + '</b></span>' +
            '<span>Rendez-vous : <b>' + escapeHtml(String(point.appointmentsCount)) + '</b> (' + escapeHtml(String(point.activeCount)) + ' actifs)</span>';
        tooltip.hidden = false;

        var stage = container.parentElement;
        if (!stage) {
            return;
        }
        var stageRect = stage.getBoundingClientRect();
        var relX = clientX - stageRect.left;
        var relY = clientY - stageRect.top;
        var tipWidth = tooltip.offsetWidth || 210;
        var left = relX + 14;
        if (left + tipWidth > stageRect.width - 8) {
            left = Math.max(8, relX - tipWidth - 14);
        }
        var top = Math.max(8, relY - tooltip.offsetHeight - 10);
        tooltip.style.left = left + 'px';
        tooltip.style.top = top + 'px';
    }

    function hideTooltip() {
        if (tooltip) {
            tooltip.hidden = true;
        }
    }

    function createSvgEl(tag, attrs) {
        var el = document.createElementNS('http://www.w3.org/2000/svg', tag);
        if (attrs) {
            Object.keys(attrs).forEach(function (k) {
                el.setAttribute(k, String(attrs[k]));
            });
        }
        return el;
    }

    function render() {
        container.innerHTML = '';
        hideTooltip();

        if (points.length === 0) {
            var emptyMsg = document.createElement('p');
            emptyMsg.className = 'chart-empty';
            emptyMsg.textContent = 'Aucune donnée disponible pour la période sélectionnée.';
            container.appendChild(emptyMsg);
            return;
        }

        var isCurrency = currentMode === 'revenue';
        var rawMax = 0;
        var hasData = false;

        points.forEach(function (pt) {
            var val = isCurrency
                ? (Number(pt.revenueRealized || 0) + Number(pt.revenuePlanned || 0))
                : Number(pt.appointmentsCount || 0);
            if (val > 0) {
                hasData = true;
            }
            if (val > rawMax) {
                rawMax = val;
            }
        });

        var maxVal = niceMax(rawMax, isCurrency);
        var width = 760;
        var height = 270;
        var padLeft = isCurrency ? 58 : 38;
        var padRight = 16;
        var padTop = 18;
        var padBottom = 38;
        var plotW = width - padLeft - padRight;
        var plotH = height - padTop - padBottom;

        var svg = createSvgEl('svg', {
            viewBox: '0 0 ' + width + ' ' + height,
            class: 'dashboard-svg-chart',
            role: 'img',
            'aria-label': isCurrency
                ? 'Graphique d’évolution du chiffre d’affaires sur la période'
                : 'Graphique d’évolution du nombre de rendez-vous sur la période'
        });

        // Horizontal grid lines & Y axis labels (4 steps)
        var ticks = 4;
        for (var t = 0; t <= ticks; t++) {
            var ratio = t / ticks;
            var y = padTop + plotH - ratio * plotH;
            var tickVal = maxVal * ratio;

            svg.appendChild(createSvgEl('line', {
                x1: padLeft,
                y1: y,
                x2: width - padRight,
                y2: y,
                stroke: t === 0 ? '#c3d7d4' : '#e8f0ef',
                'stroke-width': 1
            }));

            var labelText = createSvgEl('text', {
                x: padLeft - 8,
                y: y + 4,
                'text-anchor': 'end',
                fill: '#687b7d',
                'font-size': '11',
                'font-family': 'inherit'
            });
            labelText.textContent = formatCompactAxis(tickVal, isCurrency);
            svg.appendChild(labelText);
        }

        var count = points.length;
        var slotW = plotW / count;
        var barW = Math.max(4, Math.min(34, slotW * 0.62));
        var labelStep = count <= 12 ? 1 : Math.ceil(count / 8);

        points.forEach(function (pt, idx) {
            var xCenter = padLeft + slotW * idx + slotW / 2;
            var barX = xCenter - barW / 2;

            var hitRect = createSvgEl('rect', {
                x: padLeft + slotW * idx,
                y: padTop,
                width: slotW,
                height: plotH,
                fill: 'transparent',
                class: 'chart-hit-area',
                tabindex: '0'
            });

            if (isCurrency) {
                var realized = Number(pt.revenueRealized || 0);
                var planned = Number(pt.revenuePlanned || 0);
                var realizedH = (realized / maxVal) * plotH;
                var plannedH = (planned / maxVal) * plotH;

                if (planned > 0) {
                    var plannedY = padTop + plotH - realizedH - plannedH;
                    svg.appendChild(createSvgEl('rect', {
                        x: barX,
                        y: plannedY,
                        width: barW,
                        height: Math.max(2, plannedH),
                        rx: realized > 0 ? 0 : 4,
                        fill: '#89c7c0'
                    }));
                }

                if (realized > 0) {
                    var realizedY = padTop + plotH - realizedH;
                    svg.appendChild(createSvgEl('rect', {
                        x: barX,
                        y: realizedY,
                        width: barW,
                        height: Math.max(2, realizedH),
                        rx: 4,
                        fill: '#08777b'
                    }));
                }
            } else {
                var totalAppts = Number(pt.appointmentsCount || 0);
                var activeAppts = Number(pt.activeCount || 0);
                var inactiveAppts = Math.max(0, totalAppts - activeAppts);
                var activeH = (activeAppts / maxVal) * plotH;
                var inactiveH = (inactiveAppts / maxVal) * plotH;

                if (inactiveAppts > 0) {
                    svg.appendChild(createSvgEl('rect', {
                        x: barX,
                        y: padTop + plotH - activeH - inactiveH,
                        width: barW,
                        height: Math.max(2, inactiveH),
                        rx: activeAppts > 0 ? 0 : 4,
                        fill: '#c8dad7'
                    }));
                }

                if (activeAppts > 0) {
                    svg.appendChild(createSvgEl('rect', {
                        x: barX,
                        y: padTop + plotH - activeH,
                        width: barW,
                        height: Math.max(2, activeH),
                        rx: 4,
                        fill: '#08777b'
                    }));
                }
            }

            hitRect.addEventListener('mouseenter', function (evt) {
                showTooltip(pt, evt.clientX, evt.clientY);
            });
            hitRect.addEventListener('mousemove', function (evt) {
                showTooltip(pt, evt.clientX, evt.clientY);
            });
            hitRect.addEventListener('mouseleave', hideTooltip);
            hitRect.addEventListener('focus', function () {
                var rect = hitRect.getBoundingClientRect();
                showTooltip(pt, rect.left + rect.width / 2, rect.top + 20);
            });
            hitRect.addEventListener('blur', hideTooltip);

            svg.appendChild(hitRect);

            if (idx % labelStep === 0 || idx === count - 1) {
                var xLabel = createSvgEl('text', {
                    x: xCenter,
                    y: height - 12,
                    'text-anchor': 'middle',
                    fill: '#687b7d',
                    'font-size': '11',
                    'font-family': 'inherit'
                });
                xLabel.textContent = pt.label;
                svg.appendChild(xLabel);
            }
        });

        if (!hasData) {
            var noDataNote = createSvgEl('text', {
                x: padLeft + plotW / 2,
                y: padTop + plotH / 2,
                'text-anchor': 'middle',
                fill: '#687b7d',
                'font-size': '13',
                'font-family': 'inherit'
            });
            noDataNote.textContent = 'Aucune activité enregistrée sur cette période.';
            svg.appendChild(noDataNote);
        }

        container.appendChild(svg);
    }

    modeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-chart-mode');
            if (!mode || mode === currentMode) {
                return;
            }
            currentMode = mode;
            modeButtons.forEach(function (other) {
                var active = other === btn;
                other.classList.toggle('is-active', active);
                other.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            legendItems.forEach(function (item) {
                item.hidden = item.getAttribute('data-legend-mode') !== currentMode;
            });
            render();
        });
    });

    render();
})();
