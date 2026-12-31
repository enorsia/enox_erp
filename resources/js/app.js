// ── Alpine.js ──
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import './pages/sales-analytics-report';
import './pages/ads-performance-report-export';
import './pages/ecom-tracker-filters';

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();

// ── jQuery (global) ──
import $ from 'jquery';
window.$ = window.jQuery = $;

import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';
window.TomSelect = TomSelect;


// ── SweetAlert2 ──
import Swal from 'sweetalert2';
window.Swal = Swal.mixin({
    buttonsStyling: true,
    reverseButtons: true,
    confirmButtonColor: '#1D9E75',
    cancelButtonColor: '#ffffff',
    confirmButtonText: 'OK',
    cancelButtonText: 'No',
});

// ── iziToast ──
import iziToast from 'izitoast';
import 'izitoast/dist/css/iziToast.min.css';
iziToast.settings({
    position: 'topRight',
    transitionIn: 'fadeInDown',
    transitionOut: 'fadeOutUp',
});
window.iziToast = iziToast;

import './common';

const has = (sel, byId = false) => byId ? !!document.getElementById(sel) : !!document.querySelector(sel);

if (has('#user-page-content'))                import('./pages/users');
if (has('#chart-account-page-content'))       import('./pages/chart-accounts');
if (has('#chart-expense-page-content'))       import('./pages/chart-expenses');
if (has('#discounts-page-content'))           import('./pages/discounts');
if (has('#forecasting-page-content'))         import('./pages/forecasting');
if (has('#chart-page-content'))               import('./pages/selling-chart');
if (has('#selling-chart-form-content'))       import('./pages/selling-chart');
if (has('#return-reason-type-page-content'))  import('./pages/reason-type');
if (has('#sale-platform-page-content'))       import('./pages/sale-platform');
if (has('#daily-sales-page-content'))         import('./pages/daily-sales');
if (has('#daily-returns-page-content'))       import('./pages/daily-returns');
if (has('#monthly-budget-page-content'))      import('./pages/monthly-budgets');
if (has('#analytics-dashboard-content'))      import('./pages/analytics-dashboard');
if (has('#accounting-dashboard-content'))     import('./pages/accounting-dashboard');
const loadEcomTrackerPage = (selector, loader) => {
    const run = () => {
        if (has(selector)) {
            loader();
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }
};

loadEcomTrackerPage('#ecom-tracker-dashboard-content', () => import('./pages/ecom-tracker-dashboard'));
loadEcomTrackerPage('#ecom-tracker-dashboard-content.etd-page--style-profit', () => import('./pages/style-profit'));
loadEcomTrackerPage('#ecom-tracker-compare-content', () => import('./pages/ecom-tracker-compare'));
loadEcomTrackerPage('#ecom-tracker-dashboard-content, #ecom-tracker-compare-content, .etd-tip-trigger', () => import('./lib/etd-tip-position'));
if (has('#ranking-products-page'))                 import('./pages/ranking-products');
if (has('#ecom-activity-page-content'))       import('./pages/ecom-activity-table');
if (has('#sale-tracking-page'))               import('./pages/sale-tracking');
if (has('#ads-performance-report-content'))  import('./pages/ads-performance-report');


if (has('#enox_style_stock_report'))  import('./pages/style-stock-report');
if (has('#enox_home'))                import('./pages/dashboard-home');
