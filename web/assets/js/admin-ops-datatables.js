/*
 * Shared server-side DataTables initializer for the Operations lists.
 * Columns come from PHP as data definitions; HTML cells are pre-rendered
 * server-side so no page-specific render functions are needed here.
 */
(function (window, $) {
    'use strict';

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[character];
        });
    }

    function formatNumber(value, options) {
        var number = Number(value || 0);
        if (!isFinite(number)) return '0';
        try {
            return number.toLocaleString('id-ID', options || {});
        } catch (error) {
            return String(Math.round(number));
        }
    }

    function renderCell(column, value) {
        if (value === null || value === undefined || value === '') {
            return column.type === 'html' ? '' : '';
        }
        if (column.type === 'html') return value;
        if (column.type === 'km') return formatNumber(Number(value) / 1000, {minimumFractionDigits: 1, maximumFractionDigits: 1}) + ' km';
        if (column.type === 'money') return 'IDR ' + formatNumber(value);
        if (column.type === 'kb') return formatNumber(value) + ' KB';
        return escapeHtml(value);
    }

    window.adminOpsTable = function (selector, config) {
        var table = $(selector);
        if (!table.length || !$.fn || !$.fn.DataTable || !config) return null;
        var language = window.adminDataTableLanguage
            ? window.adminDataTableLanguage(config.language || {})
            : (config.language || {});
        var columns = (config.columns || []).map(function (column) {
            return {
                data: column.data,
                name: column.name || column.data,
                orderable: column.orderable !== false,
                className: column.className || '',
                render: function (value, type) {
                    if (type !== 'display') return value;
                    return renderCell(column, value);
                }
            };
        });
        var instance = table.DataTable({
            processing: true,
            serverSide: true,
            deferRender: true,
            autoWidth: false,
            pageLength: config.pageLength || 50,
            lengthMenu: [[50, 100, 200], [50, 100, 200]],
            displayStart: 0,
            order: config.order || [[0, 'desc']],
            searchDelay: 300,
            language: language,
            ajax: {url: config.ajax, type: 'GET', dataSrc: 'data'},
            columns: columns
        });
        var container = table.closest('.dt-container');
        container.find('.dt-layout-row').has('.dt-search, .dt-length').hide();
        return instance;
    };
})(window, window.jQuery);
