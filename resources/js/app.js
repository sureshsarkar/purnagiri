import './bootstrap';
import Alpine from 'alpinejs';
import {
    createIcons, Menu, X, Phone, MessageCircle, Calendar, Clock, MapPin, Ticket, Search, ChevronDown, ChevronRight,
    LayoutDashboard, Users, CheckCircle, Hourglass, XCircle, IndianRupee, FileText, Image, Settings, ScrollText,
    LogOut, UserCircle, Printer, Download, Plus, Pencil, Trash2, Eye, Archive, Mail, Shield, BarChart3, Landmark,
    Mountain, Flower2, ArrowRight, Wallet, Receipt, Folder, FileSpreadsheet, Languages, Lock, Info, Home, Filter,
    RotateCcw, ListChecks, Key, Link,
} from 'lucide';

window.Alpine = Alpine;

/* Countdown: <div x-data="countdown('2027-03-13T16:00:00+05:30')"> */
Alpine.data('countdown', (target) => ({
    d: 0, h: 0, m: 0, s: 0, over: false, t: null,
    init() { this.tick(); this.t = setInterval(() => this.tick(), 1000); },
    tick() {
        const diff = new Date(target).getTime() - Date.now();
        if (diff <= 0) { this.over = true; clearInterval(this.t); return; }
        this.d = Math.floor(diff / 864e5);
        this.h = Math.floor(diff / 36e5) % 24;
        this.m = Math.floor(diff / 6e4) % 60;
        this.s = Math.floor(diff / 1e3) % 60;
    },
}));

Alpine.start();

const icons = {
    Menu, X, Phone, MessageCircle, Calendar, Clock, MapPin, Ticket, Search, ChevronDown, ChevronRight, LayoutDashboard, Users,
    CheckCircle, Hourglass, XCircle, IndianRupee, FileText, Image, Settings, ScrollText, LogOut, UserCircle, Printer, Download,
    Plus, Pencil, Trash2, Eye, Archive, Mail, Shield, BarChart3, Landmark, Mountain, Flower2, ArrowRight, Wallet, Receipt, Folder,
    FileSpreadsheet, Languages, Lock, Info, Home, Filter, RotateCcw, ListChecks, Key, Link,
};
const paint = () => createIcons({ icons, attrs: { 'stroke-width': 2 } });
document.addEventListener('DOMContentLoaded', () => {
    paint();
    // scroll reveal
    const io = 'IntersectionObserver' in window
        ? new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: 0.12 })
        : null;
    document.querySelectorAll('.reveal').forEach((el) => (io ? io.observe(el) : el.classList.add('in')));
});

/* Admin charts (Chart.js loaded only on the dashboard). */
window.renderDashboardCharts = async (c) => {
    const { Chart, registerables } = await import('chart.js');
    Chart.register(...registerables);
    const orange = '#ea580c', maroon = '#8a1c1c', gold = '#e6a817';
    const mk = (id, type, labels, data, colors, extra = {}) => {
        const el = document.getElementById(id);
        if (!el) return;
        new Chart(el, {
            type, data: { labels, datasets: [{ data, backgroundColor: colors, borderColor: type === 'line' ? colors : '#fff', borderWidth: type === 'line' ? 2 : 1, tension: .3, fill: false }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: type === 'doughnut', position: 'bottom' } }, scales: type === 'doughnut' ? {} : { y: { beginAtZero: true, ticks: { precision: 0 } } }, ...extra },
        });
    };
    if (c.daily) mk('chDaily', 'bar', c.daily.labels, c.daily.data, orange);
    if (c.weekly) mk('chWeekly', 'bar', c.weekly.labels, c.weekly.data, maroon);
    if (c.payments) mk('chPay', 'line', c.payments.labels, c.payments.data, gold);
    if (c.gender) mk('chGender', 'doughnut', c.gender.labels, c.gender.data, [orange, maroon, gold]);
    if (c.status) mk('chStatus', 'doughnut', c.status.labels, c.status.data, ['#f59e0b', '#16a34a', '#dc2626', '#2563eb']);
};
